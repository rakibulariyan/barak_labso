<?php

namespace App\Http\Controllers;

use App\Exports\CollectionsExport;
use App\Exports\InvoicesExport;
use App\Exports\RefundsExport;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Setting;
use App\Models\User;
use App\Services\PaymentService;
use App\Support\DateRangeFilter;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;

class BillingController extends Controller
{
    protected function buildFilteredInvoiceQuery(Request $request): array
    {
        $search = trim((string) $request->input('search', ''));
        $dateRangeInput = $request->input('date_range', DateRangeFilter::DEFAULT_PRESET);
        $dateFromInput = $request->input('date_from');
        $dateToInput = $request->input('date_to');
        $paymentStatus = $request->input('payment_status', 'all');
        $paymentMethod = $request->input('payment_method', 'all');

        $resolvedDate = DateRangeFilter::resolve($dateRangeInput, $dateFromInput, $dateToInput);
        $query = Invoice::with(['patient', 'labOrder', 'completedPayments'])
            ->filterDateRange($resolvedDate['preset'], $dateFromInput, $dateToInput);

        if ($paymentStatus && $paymentStatus !== 'all' && in_array($paymentStatus, ['paid', 'partial', 'pending'], true)) {
            $query->where('payment_status', $paymentStatus);
        } else {
            $paymentStatus = 'all';
        }

        if ($paymentMethod && $paymentMethod !== 'all') {
            if ($paymentMethod === 'cash') {
                $query->whereHas('completedPayments', function (Builder $q) {
                    $q->whereRaw('LOWER(payment_method) = ?', ['cash']);
                });
            } elseif ($paymentMethod === 'online') {
                $query->whereHas('completedPayments', function (Builder $q) {
                    $q->whereRaw('LOWER(payment_method) != ?', ['cash']);
                });
            } else {
                $paymentMethod = 'all';
            }
        } else {
            $paymentMethod = 'all';
        }

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('patient', function (Builder $patQ) use ($search) {
                        $patQ->where('name', 'like', "%{$search}%")
                            ->orWhere('patient_id', 'like', "%{$search}%");
                    })
                    ->orWhereHas('labOrder', function (Builder $ordQ) use ($search) {
                        $ordQ->where('order_number', 'like', "%{$search}%");
                    });
            });
        }

        $filters = [
            'search' => $search,
            'date_range' => $resolvedDate['preset'],
            'date_from' => $resolvedDate['date_from'],
            'date_to' => $resolvedDate['date_to'],
            'resolved_date' => $resolvedDate,
            'payment_status' => $paymentStatus,
            'payment_method' => $paymentMethod,
        ];

        return [$query, $filters];
    }

    protected function buildFilterSummary(array $filters): ?string
    {
        $parts = [];
        if (!empty($filters['resolved_date'])) {
            $parts[] = DateRangeFilter::summaryLabel($filters['resolved_date']);
        }
        if (($filters['payment_status'] ?? 'all') !== 'all') {
            $parts[] = 'Status: ' . ucfirst($filters['payment_status']);
        }
        if (($filters['payment_method'] ?? 'all') !== 'all') {
            $parts[] = 'Method: ' . ucfirst($filters['payment_method']);
        }
        if (!empty($filters['search'])) {
            $parts[] = 'Search: "' . $filters['search'] . '"';
        }

        return empty($parts) ? null : implode(' | ', $parts);
    }

    public function invoiceIndex(Request $request)
    {
        $this->authorize('billing.view');

        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, [15, 25, 50, 100], true)) {
            $perPage = 15;
        }

        [$query, $filters] = $this->buildFilteredInvoiceQuery($request);

        $kpis = [
            'totalInvoices' => (clone $query)->count(),
            'totalBilled' => round((float) (clone $query)->sum('total'), 2),
            'totalReceived' => round((float) (clone $query)->sum('amount_paid'), 2),
            'outstandingBalance' => round((float) (clone $query)
                ->where(function (Builder $q) {
                    $q->whereDoesntHave('labOrder')
                        ->orWhereHas('labOrder', fn (Builder $oq) => $oq->where('status', '!=', 'cancelled'));
                })
                ->sum('amount_due'), 2),
        ];

        $invoices = $query->latest()->paginate($perPage)->withQueryString();

        if ($request->ajax() || $request->input('ajax') == 1) {
            $html = view('billing.partials.invoices_table', compact('invoices'))->render();
            return response()->json([
                'html' => $html,
                'kpis' => [
                    'totalInvoices' => $kpis['totalInvoices'],
                    'totalInvoicesFormatted' => number_format($kpis['totalInvoices']),
                    'totalBilled' => $kpis['totalBilled'],
                    'totalBilledFormatted' => number_format($kpis['totalBilled'], 2),
                    'totalReceived' => $kpis['totalReceived'],
                    'totalReceivedFormatted' => number_format($kpis['totalReceived'], 2),
                    'outstandingBalance' => $kpis['outstandingBalance'],
                    'outstandingBalanceFormatted' => number_format($kpis['outstandingBalance'], 2),
                ],
                'totalCount' => $invoices->total(),
            ]);
        }

        return view('billing.invoices_list', compact('invoices', 'kpis', 'filters', 'perPage'));
    }

    public function exportPdf(Request $request)
    {
        $this->authorize('billing.view');

        [$query, $filters] = $this->buildFilteredInvoiceQuery($request);
        $invoices = $query->latest()->get();

        $kpis = [
            'totalInvoices' => $invoices->count(),
            'totalBilled' => round((float) $invoices->sum('total'), 2),
            'totalReceived' => round((float) $invoices->sum('amount_paid'), 2),
            'outstandingBalance' => round((float) $invoices->sum('amount_due'), 2),
        ];

        $labName = Setting::get('lab_name', 'Barak Lab');
        $exportDate = Carbon::now(PaymentService::getTimezone())->format('d M Y, h:i A');
        $filterSummary = $this->buildFilterSummary($filters);

        $pdf = Pdf::loadView('billing.exports.invoices_pdf', compact(
            'invoices',
            'kpis',
            'labName',
            'exportDate',
            'filterSummary'
        ))->setPaper('a4', 'landscape');

        $filename = 'Invoices_Directory_' . Carbon::now(PaymentService::getTimezone())->format('Ymd_His') . '.pdf';
        return $pdf->download($filename);
    }

    public function exportExcel(Request $request)
    {
        $this->authorize('billing.view');

        [$query, $filters] = $this->buildFilteredInvoiceQuery($request);
        $invoices = $query->latest()->get();

        $labName = Setting::get('lab_name', 'Barak Lab');
        $exportDate = Carbon::now(PaymentService::getTimezone())->format('d M Y, h:i A');
        $filterSummary = $this->buildFilterSummary($filters);

        $filename = 'Invoices_Directory_' . Carbon::now(PaymentService::getTimezone())->format('Ymd_His') . '.xlsx';
        return Excel::download(
            new InvoicesExport($invoices, $labName, $exportDate, '₹', $filterSummary),
            $filename
        );
    }

    protected function buildCollectionFilters(Request $request, ?int $perPage = null): array
    {
        return [
            'date_range' => $request->input('date_range', DateRangeFilter::DEFAULT_PRESET),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'payment_method' => $request->input('payment_method', 'all'),
            'payment_status' => $request->input('payment_status', 'all'),
            'transaction_status' => $request->input('transaction_status', 'all'),
            'collected_by' => $request->input('collected_by', 'all'),
            'search' => $request->input('search'),
            'sort_by' => $request->input('sort_by', 'created_at'),
            'sort_dir' => $request->input('sort_dir', 'desc'),
            'per_page' => $perPage,
        ];
    }

    protected function buildCollectionFilterSummary(array $data): ?string
    {
        $parts = [];
        if (!empty($data['resolvedDate'])) {
            $parts[] = DateRangeFilter::summaryLabel($data['resolvedDate']);
        }
        if (($data['method'] ?? 'all') !== 'all') {
            $parts[] = 'Method: ' . ucfirst($data['method']);
        }
        if (($data['transactionStatus'] ?? 'all') !== 'all') {
            $parts[] = 'Tx Status: ' . ucfirst($data['transactionStatus']);
        }
        if (($data['collectedBy'] ?? 'all') !== 'all') {
            $parts[] = 'Collected By ID: ' . $data['collectedBy'];
        }
        if (!empty($data['search'])) {
            $parts[] = 'Search: "' . $data['search'] . '"';
        }

        return empty($parts) ? null : implode(' | ', $parts);
    }

    public function paymentsIndex(Request $request)
    {
        $this->authorize('billing.view');

        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, [15, 25, 50, 100], true)) {
            $perPage = 15;
        }

        $filters = $this->buildCollectionFilters($request, $perPage);
        $data = PaymentService::getCollectionData($filters);

        if ($request->ajax() || $request->input('ajax') == 1) {
            $html = view('billing.partials.payments_table', [
                'payments' => $data['payments'],
                'sortBy' => $data['sortBy'],
                'sortDir' => $data['sortDir'],
            ])->render();

            return response()->json([
                'html' => $html,
                'kpis' => [
                    'netCollection' => $data['netCollection'],
                    'netCollectionFormatted' => number_format($data['netCollection'], 2),
                    'cashCollection' => $data['cashCollection'],
                    'cashCollectionFormatted' => number_format($data['cashCollection'], 2),
                    'onlineCollection' => $data['onlineCollection'],
                    'onlineCollectionFormatted' => number_format($data['onlineCollection'], 2),
                    'totalRefunds' => $data['totalRefunds'],
                    'totalRefundsFormatted' => number_format($data['totalRefunds'], 2),
                ],
                'charts' => $data['charts'],
                'totalCount' => $data['payments']->total(),
            ]);
        }

        $data['perPage'] = $perPage;
        $data['staffUsers'] = User::where('status', 'active')->orderBy('name')->get(['id', 'name']);

        return view('billing.payments_list', $data);
    }

    public function exportPaymentsPdf(Request $request)
    {
        $this->authorize('billing.view');

        $filters = $this->buildCollectionFilters($request, null);
        $data = PaymentService::getCollectionData($filters);

        $kpis = [
            'netCollection' => $data['netCollection'],
            'cashCollection' => $data['cashCollection'],
            'onlineCollection' => $data['onlineCollection'],
            'totalRefunds' => $data['totalRefunds'],
        ];

        $labName = Setting::get('lab_name', 'Barak Lab');
        $exportDate = Carbon::now(PaymentService::getTimezone())->format('d M Y, h:i A');
        $filterSummary = $this->buildCollectionFilterSummary($data);

        $pdf = Pdf::loadView('billing.exports.collections_pdf', [
            'payments' => $data['payments'],
            'kpis' => $kpis,
            'labName' => $labName,
            'exportDate' => $exportDate,
            'filterSummary' => $filterSummary,
        ])->setPaper('a4', 'landscape');

        $filename = 'Collections_Report_' . Carbon::now(PaymentService::getTimezone())->format('Ymd_His') . '.pdf';
        return $pdf->download($filename);
    }

    public function exportPaymentsExcel(Request $request)
    {
        $this->authorize('billing.view');

        $filters = $this->buildCollectionFilters($request, null);
        $data = PaymentService::getCollectionData($filters);

        $kpis = [
            'netCollection' => $data['netCollection'],
            'cashCollection' => $data['cashCollection'],
            'onlineCollection' => $data['onlineCollection'],
            'totalRefunds' => $data['totalRefunds'],
        ];

        $labName = Setting::get('lab_name', 'Barak Lab');
        $exportDate = Carbon::now(PaymentService::getTimezone())->format('d M Y, h:i A');
        $filterSummary = $this->buildCollectionFilterSummary($data);

        $filename = 'Collections_Report_' . Carbon::now(PaymentService::getTimezone())->format('Ymd_His') . '.xlsx';
        return Excel::download(
            new CollectionsExport($data['payments'], $kpis, $labName, $exportDate, '₹', $filterSummary),
            $filename
        );
    }

    protected function buildFilteredRefundQuery(Request $request): array
    {
        $search = trim((string) $request->input('search', ''));
        $dateRangeInput = $request->input('date_range', DateRangeFilter::DEFAULT_PRESET);
        $dateFromInput = $request->input('date_from');
        $dateToInput = $request->input('date_to');
        $refundMode = strtolower(trim((string) $request->input('refund_mode', 'all')));
        if (!in_array($refundMode, ['all', 'cash', 'online'], true)) {
            $refundMode = 'all';
        }
        $refundType = strtolower(trim((string) $request->input('refund_type', 'all')));
        if (!in_array($refundType, ['all', 'full', 'partial'], true)) {
            $refundType = 'all';
        }
        $processedBy = $request->input('processed_by', 'all');
        if ($processedBy !== 'all' && !is_numeric($processedBy)) {
            $processedBy = 'all';
        }

        $sortBy = $request->input('sort_by', 'created_at');
        if (!in_array($sortBy, ['id', 'created_at', 'amount', 'payment_method'], true)) {
            $sortBy = 'created_at';
        }
        $sortDir = strtolower((string) $request->input('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $resolvedDate = DateRangeFilter::resolve($dateRangeInput, $dateFromInput, $dateToInput);
        $query = Refund::with([
            'invoice.patient',
            'invoice.labOrder',
            'invoice.completedPayments.receiver',
            'processor',
        ])->filterDateRange($resolvedDate['preset'], $dateFromInput, $dateToInput, 'refunds.created_at');

        if ($refundMode === 'cash') {
            $query->whereRaw('LOWER(payment_method) = ?', ['cash']);
        } elseif ($refundMode === 'online') {
            $query->whereRaw('LOWER(payment_method) != ?', ['cash']);
        }

        if ($refundType === 'full') {
            $query->whereRaw("refunds.amount >= COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.invoice_id = refunds.invoice_id AND p.status = 'completed'), 0)")
                ->whereRaw("COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.invoice_id = refunds.invoice_id AND p.status = 'completed'), 0) > 0");
        } elseif ($refundType === 'partial') {
            $query->whereRaw("refunds.amount < COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.invoice_id = refunds.invoice_id AND p.status = 'completed'), 0)");
        }

        if ($processedBy !== 'all') {
            $query->where('processed_by', (int) $processedBy);
        }

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('reference_number', 'like', "%{$search}%")
                    ->orWhereHas('invoice', function (Builder $invQ) use ($search) {
                        $invQ->where('invoice_number', 'like', "%{$search}%")
                            ->orWhereHas('patient', function (Builder $patQ) use ($search) {
                                $patQ->where('name', 'like', "%{$search}%")
                                    ->orWhere('patient_id', 'like', "%{$search}%");
                            });
                    });

                if (preg_match('/^(?:REF-)?0*(\d+)$/i', $search, $m)) {
                    $q->orWhere('refunds.id', (int) $m[1]);
                }
            });
        }

        $filters = [
            'search' => $search,
            'date_range' => $resolvedDate['preset'],
            'date_from' => $resolvedDate['date_from'],
            'date_to' => $resolvedDate['date_to'],
            'resolved_date' => $resolvedDate,
            'refund_mode' => $refundMode,
            'refund_type' => $refundType,
            'processed_by' => $processedBy,
        ];

        return [$query, $filters, $sortBy, $sortDir];
    }

    protected function computeRefundKpis(Builder $query): array
    {
        $rows = (clone $query)->get(['id', 'amount', 'payment_method']);
        $totalRefunded = round((float) $rows->sum('amount'), 2);
        $refundTransactions = $rows->count();
        $cashRefunds = round((float) $rows->filter(fn($r) => strtolower((string) $r->payment_method) === 'cash')->sum('amount'), 2);
        $onlineRefunds = round((float) $rows->filter(fn($r) => strtolower((string) $r->payment_method) !== 'cash')->sum('amount'), 2);

        return [
            'totalRefunded' => $totalRefunded,
            'refundTransactions' => $refundTransactions,
            'cashRefunds' => $cashRefunds,
            'onlineRefunds' => $onlineRefunds,
        ];
    }

    protected function buildRefundFilterSummary(array $filters): ?string
    {
        $parts = [];
        if (!empty($filters['resolved_date'])) {
            $parts[] = DateRangeFilter::summaryLabel($filters['resolved_date']);
        }
        if (($filters['refund_mode'] ?? 'all') !== 'all') {
            $parts[] = 'Mode: ' . ucfirst($filters['refund_mode']);
        }
        if (($filters['refund_type'] ?? 'all') !== 'all') {
            $parts[] = 'Type: ' . ucfirst($filters['refund_type']);
        }
        if (($filters['processed_by'] ?? 'all') !== 'all') {
            $parts[] = 'Processed By ID: ' . $filters['processed_by'];
        }
        if (!empty($filters['search'])) {
            $parts[] = 'Search: "' . $filters['search'] . '"';
        }

        return empty($parts) ? null : implode(' | ', $parts);
    }

    public function refundsIndex(Request $request)
    {
        $this->authorize('billing.refund');

        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, [15, 25, 50, 100], true)) {
            $perPage = 15;
        }

        [$query, $filters, $sortBy, $sortDir] = $this->buildFilteredRefundQuery($request);
        $kpis = $this->computeRefundKpis($query);

        $refunds = $query->orderBy('refunds.' . $sortBy, $sortDir)
            ->paginate($perPage)
            ->withQueryString();

        if ($request->ajax() || $request->input('ajax') == 1) {
            $html = view('billing.partials.refunds_table', compact('refunds', 'sortBy', 'sortDir'))->render();
            return response()->json([
                'html' => $html,
                'kpis' => [
                    'totalRefunded' => $kpis['totalRefunded'],
                    'totalRefundedFormatted' => number_format($kpis['totalRefunded'], 2),
                    'refundTransactions' => $kpis['refundTransactions'],
                    'refundTransactionsFormatted' => number_format($kpis['refundTransactions']),
                    'cashRefunds' => $kpis['cashRefunds'],
                    'cashRefundsFormatted' => number_format($kpis['cashRefunds'], 2),
                    'onlineRefunds' => $kpis['onlineRefunds'],
                    'onlineRefundsFormatted' => number_format($kpis['onlineRefunds'], 2),
                ],
                'totalCount' => $refunds->total(),
            ]);
        }

        $staffUsers = User::where('status', 'active')->orderBy('name')->get(['id', 'name']);

        return view('billing.refunds_list', compact(
            'refunds',
            'kpis',
            'filters',
            'perPage',
            'sortBy',
            'sortDir',
            'staffUsers'
        ));
    }

    public function exportRefundsPdf(Request $request)
    {
        $this->authorize('billing.refund');

        [$query, $filters, $sortBy, $sortDir] = $this->buildFilteredRefundQuery($request);
        $kpis = $this->computeRefundKpis($query);
        $refunds = $query->orderBy('refunds.' . $sortBy, $sortDir)->get();

        $labName = Setting::get('lab_name', 'Barak Lab');
        $exportDate = Carbon::now(PaymentService::getTimezone())->format('d M Y, h:i A');
        $filterSummary = $this->buildRefundFilterSummary($filters);

        $pdf = Pdf::loadView('billing.exports.refunds_pdf', compact(
            'refunds',
            'kpis',
            'labName',
            'exportDate',
            'filterSummary'
        ))->setPaper('a4', 'landscape');

        $filename = 'Refunds_Report_' . Carbon::now(PaymentService::getTimezone())->format('Ymd_His') . '.pdf';
        return $pdf->download($filename);
    }

    public function exportRefundsExcel(Request $request)
    {
        $this->authorize('billing.refund');

        [$query, $filters, $sortBy, $sortDir] = $this->buildFilteredRefundQuery($request);
        $kpis = $this->computeRefundKpis($query);
        $refunds = $query->orderBy('refunds.' . $sortBy, $sortDir)->get();

        $labName = Setting::get('lab_name', 'Barak Lab');
        $exportDate = Carbon::now(PaymentService::getTimezone())->format('d M Y, h:i A');
        $filterSummary = $this->buildRefundFilterSummary($filters);

        $filename = 'Refunds_Report_' . Carbon::now(PaymentService::getTimezone())->format('Ymd_His') . '.xlsx';
        return Excel::download(
            new RefundsExport($refunds, $kpis, $labName, $exportDate, '₹', $filterSummary),
            $filename
        );
    }

    public function refundReceipt(Request $request, $id)
    {
        $this->authorize('billing.refund');

        $refund = Refund::with([
            'invoice.patient',
            'invoice.labOrder',
            'invoice.completedPayments',
            'processor',
        ])->findOrFail($id);

        $pdf = Pdf::loadView('pdf.refund_receipt', compact('refund'))
            ->setPaper('a4', 'portrait');

        $filename = 'Refund_Receipt_' . $refund->refund_code . '.pdf';
        if ($request->query('action') === 'download' || $request->query('download') == 1) {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }

    // Collect additional payment for partial/pending invoices
    public function collectPayment(Request $request, $id)
    {
        $this->authorize('billing.create');

        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:cash,online',
            'reference_number' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'idempotency_key' => 'nullable|string|max:100',
        ]);

        $invoice = Invoice::with('labOrder')->findOrFail($id);

        if ($invoice->labOrder && $invoice->labOrder->status === 'cancelled') {
            return redirect()->back()->with('error', 'Cannot accept payment for a cancelled test request.');
        }

        if (round((float) $request->amount, 2) > round((float) $invoice->amount_due, 2)) {
            return redirect()->back()->with('error', 'Received amount cannot exceed outstanding balance.');
        }

        $idemKey = trim((string) $request->input('idempotency_key', ''));
        if ($idemKey !== '' && !Cache::add("payment_idem:{$invoice->id}:{$idemKey}", 1, 60)) {
            return redirect()->back()->with('error', 'Duplicate payment submission detected. Please refresh to verify the recorded payment.');
        }

        try {
            \App\Services\PaymentService::recordPayment(
                $invoice,
                (float) $request->amount,
                $request->payment_method,
                $request->reference_number,
                $request->notes,
                Auth::id()
            );
        } catch (\Exception $e) {
            if ($idemKey !== '') {
                Cache::forget("payment_idem:{$invoice->id}:{$idemKey}");
            }
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Payment collected and invoice updated successfully.');
    }

    // Issue refund
    public function refund(Request $request, $id)
    {
        $this->authorize('billing.refund');

        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'required|string|max:255',
            'payment_method' => 'required|in:cash,online',
            'reference_number' => 'nullable|string|max:100',
            'idempotency_key' => 'nullable|string|max:100',
        ]);

        $invoice = Invoice::findOrFail($id);

        $idemKey = trim((string) $request->input('idempotency_key', ''));
        if ($idemKey !== '' && !Cache::add("refund_idem:{$invoice->id}:{$idemKey}", 1, 60)) {
            return redirect()->back()->with('error', 'Duplicate refund submission detected. Please refresh to verify the recorded refund.');
        }

        try {
            \App\Services\PaymentService::recordRefund(
                $invoice,
                (float) $request->amount,
                $request->reason,
                $request->payment_method,
                $request->reference_number,
                Auth::id()
            );
        } catch (\Exception $e) {
            if ($idemKey !== '') {
                Cache::forget("refund_idem:{$invoice->id}:{$idemKey}");
            }
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Refund issued successfully.');
    }

    // Apply or modify discount on an existing invoice
    public function applyDiscount(Request $request, $id)
    {
        $this->authorize('billing.edit');

        $request->validate([
            'discount_amount' => 'required|numeric|min:0',
            'discount_type' => 'required|in:flat,percentage',
            'reason' => 'required|string|max:255',
            'issue_refund' => 'nullable|boolean',
            'refund_method' => 'nullable|in:cash,online',
            'refund_reference' => 'nullable|string|max:100',
        ]);

        $invoice = Invoice::with('labOrder')->findOrFail($id);
        $order = $invoice->labOrder;
        if (!$order) {
            return redirect()->back()->with('error', 'Associated test request order record not found.');
        }

        try {
            $result = \App\Services\DiscountService::applyDiscountToOrderAndInvoice(
                $order,
                (float) $request->discount_amount,
                $request->discount_type,
                $request->reason,
                Auth::id(),
                $request->boolean('issue_refund'),
                $request->input('refund_method', 'cash'),
                $request->input('refund_reference')
            );

            $msg = "Discount of ₹" . number_format($result['invoice']->discount_amount, 2) . " applied successfully.";
            if (!empty($result['refund'])) {
                $msg .= " An overpayment refund of ₹" . number_format($result['refund']->amount, 2) . " was automatically issued.";
            } elseif ($result['excessPaid'] > 0) {
                $msg .= " Note: An excess payment of ₹" . number_format($result['excessPaid'], 2) . " exists on this invoice.";
            }

            return redirect()->back()->with('success', $msg);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    // Apply discount directly via Order ID
    public function applyOrderDiscount(Request $request, $id)
    {
        $this->authorize('billing.edit');

        $order = \App\Models\LabOrder::with('invoice')->findOrFail($id);
        if (!$order->invoice) {
            return redirect()->back()->with('error', 'Invoice record not found for this test request order.');
        }

        return $this->applyDiscount($request, $order->invoice->id);
    }

    // Generate Plain Lab Copy (Half-A4 size, 2 copies per A4 portrait sheet)
    public function printLabCopy(Request $request, $id)
    {
        $this->authorize('billing.view');

        if ($request->filled('ids')) {
            $ids = array_filter(explode(',', $request->query('ids')));
            $invoices = Invoice::with(['patient', 'labOrder.orderTests.test', 'items'])
                ->whereIn('id', $ids)
                ->get();
            if ($invoices->isEmpty()) {
                $invoices = collect([Invoice::with(['patient', 'labOrder.orderTests.test', 'items'])->findOrFail($id)]);
            }
        } else {
            $invoice = Invoice::with(['patient', 'labOrder.orderTests.test', 'items'])->findOrFail($id);
            if ($invoice->labOrder && $invoice->labOrder->status === 'cancelled') {
                return redirect()->back()->with('error', 'Lab Copy is not available for a cancelled test request.');
            }
            $invoices = collect([$invoice]);
        }

        $pdf = Pdf::loadView('pdf.lab_copy', [
            'invoices' => $invoices,
            'invoice' => $invoices->first(),
        ])->setPaper('a4', 'portrait');

        $filename = 'LabCopy_' . str_replace('/', '_', $invoices->first()->labOrder->order_number ?? $invoices->first()->invoice_number) . '.pdf';
        return $pdf->stream($filename);
    }

    // Generate Detailed Patient Invoice / Receipt (Half-A4 size, 2 invoices per A4 portrait sheet)
    public function printPatientInvoice(Request $request, $id)
    {
        $this->authorize('billing.view');

        if ($request->filled('ids')) {
            $ids = array_filter(explode(',', $request->query('ids')));
            $invoices = Invoice::with(['patient', 'labOrder.orderTests.test', 'items', 'completedPayments'])
                ->whereIn('id', $ids)
                ->get();
            if ($invoices->isEmpty()) {
                $invoices = collect([Invoice::with(['patient', 'labOrder.orderTests.test', 'items', 'completedPayments'])->findOrFail($id)]);
            }
        } else {
            $invoices = collect([Invoice::with(['patient', 'labOrder.orderTests.test', 'items', 'completedPayments'])->findOrFail($id)]);
        }

        $pdf = Pdf::loadView('pdf.invoice', [
            'invoices' => $invoices,
            'invoice' => $invoices->first(),
        ])->setPaper('a4', 'portrait')->setOption('isPhpEnabled', true);

        $firstInv = $invoices->first();
        $isUnpaid = ($firstInv->amount_paid <= 0);
        $prefix = $isUnpaid ? 'Statement_' : 'Receipt_';
        $filename = $prefix . str_replace('/', '_', $firstInv->invoice_number) . '.pdf';

        if ($request->query('action') === 'download' || $request->query('download') == 1) {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }
}
