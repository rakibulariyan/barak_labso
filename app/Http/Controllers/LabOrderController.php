<?php

namespace App\Http\Controllers;

use App\Exports\OrdersExport;
use App\Models\DocumentSequence;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\ReferralPartner;
use App\Models\Setting;
use App\Models\Test;
use App\Models\Result;
use App\Models\User;
use App\Services\PaymentService;
use App\Support\DateRangeFilter;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class LabOrderController extends Controller
{
    protected function buildFilteredOrderQuery(Request $request): array
    {
        $search = trim((string) $request->input('search', ''));
        $dateRangeInput = $request->input('date_range', DateRangeFilter::DEFAULT_PRESET);
        $dateFromInput = $request->input('date_from');
        $dateToInput = $request->input('date_to');
        $status = $request->input('status', 'all');
        $paymentStatus = $request->input('payment_status', 'all');
        $referralPartnerId = $request->input('referral_partner_id', 'all');
        $createdBy = $request->input('created_by', 'all');

        $sortBy = $request->input('sort_by', 'created_at');
        if (!in_array($sortBy, ['order_number', 'patient_name', 'net_amount', 'status', 'created_at'], true)) {
            $sortBy = 'created_at';
        }
        $sortDir = strtolower((string) $request->input('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $resolvedDate = DateRangeFilter::resolve($dateRangeInput, $dateFromInput, $dateToInput);
        $query = LabOrder::with(['patient', 'referralPartner', 'creator', 'invoice', 'orderTests'])
            ->filterDateRange($resolvedDate['preset'], $dateFromInput, $dateToInput);

        if ($status && $status !== 'all' && in_array($status, ['pending', 'processing', 'resulted', 'verified', 'released', 'cancelled'], true)) {
            $query->where('lab_orders.status', $status);
        } else {
            $status = 'all';
        }

        if ($paymentStatus && $paymentStatus !== 'all' && in_array($paymentStatus, ['paid', 'partial', 'pending'], true)) {
            $query->whereHas('invoice', function (Builder $q) use ($paymentStatus) {
                $q->where('payment_status', $paymentStatus);
            });
        } else {
            $paymentStatus = 'all';
        }

        if ($referralPartnerId === 'direct') {
            $query->whereNull('lab_orders.referral_partner_id');
        } elseif ($referralPartnerId !== 'all' && is_numeric($referralPartnerId)) {
            $query->where('lab_orders.referral_partner_id', (int) $referralPartnerId);
        } else {
            $referralPartnerId = 'all';
        }

        if ($createdBy !== 'all' && is_numeric($createdBy)) {
            $query->where('lab_orders.created_by', (int) $createdBy);
        } else {
            $createdBy = 'all';
        }

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('lab_orders.order_number', 'like', "%{$search}%")
                    ->orWhereHas('patient', function (Builder $patQ) use ($search) {
                        $patQ->where('name', 'like', "%{$search}%")
                            ->orWhere('mobile', 'like', "%{$search}%")
                            ->orWhere('patient_id', 'like', "%{$search}%");
                    });
            });
        }

        $filters = [
            'search' => $search,
            'date_range' => $resolvedDate['preset'],
            'date_from' => $resolvedDate['date_from'],
            'date_to' => $resolvedDate['date_to'],
            'resolved_date' => $resolvedDate,
            'status' => $status,
            'payment_status' => $paymentStatus,
            'referral_partner_id' => $referralPartnerId,
            'created_by' => $createdBy,
        ];

        return [$query, $filters, $sortBy, $sortDir];
    }

    protected function applyOrderSorting(Builder $query, string $sortBy, string $sortDir): Builder
    {
        if ($sortBy === 'patient_name') {
            return $query->orderBy(
                Patient::select('name')->whereColumn('patients.id', 'lab_orders.patient_id')->limit(1),
                $sortDir
            );
        }

        return $query->orderBy('lab_orders.' . $sortBy, $sortDir);
    }

    protected function computeOrderKpis(Builder $query): array
    {
        $counts = (clone $query)
            ->selectRaw('lab_orders.status, COUNT(*) as cnt')
            ->groupBy('lab_orders.status')
            ->pluck('cnt', 'status');

        $registered = (int) ($counts['pending'] ?? 0);
        $processing = (int) ($counts['processing'] ?? 0);
        $pendingVerification = (int) ($counts['resulted'] ?? 0);
        $verified = (int) ($counts['verified'] ?? 0);
        $released = (int) ($counts['released'] ?? 0);
        $cancelled = (int) ($counts['cancelled'] ?? 0);

        return [
            'totalRequests' => $registered + $processing + $pendingVerification + $verified + $released + $cancelled,
            'registered' => $registered,
            'processing' => $processing,
            'pendingVerification' => $pendingVerification,
            'released' => $released,
            'cancelled' => $cancelled,
        ];
    }

    protected function buildOrderFilterSummary(array $filters): ?string
    {
        $parts = [];
        if (!empty($filters['resolved_date'])) {
            $parts[] = DateRangeFilter::summaryLabel($filters['resolved_date']);
        }
        if (($filters['status'] ?? 'all') !== 'all') {
            $statusMap = ['pending' => 'Registered', 'resulted' => 'Pending Verification'];
            $parts[] = 'Status: ' . ($statusMap[$filters['status']] ?? ucfirst($filters['status']));
        }
        if (($filters['payment_status'] ?? 'all') !== 'all') {
            $parts[] = 'Payment: ' . ucfirst($filters['payment_status']);
        }
        if (($filters['referral_partner_id'] ?? 'all') !== 'all') {
            $parts[] = $filters['referral_partner_id'] === 'direct' ? 'Referral: Direct' : 'Referral ID: ' . $filters['referral_partner_id'];
        }
        if (($filters['created_by'] ?? 'all') !== 'all') {
            $parts[] = 'Registered By ID: ' . $filters['created_by'];
        }
        if (!empty($filters['search'])) {
            $parts[] = 'Search: "' . $filters['search'] . '"';
        }

        return empty($parts) ? null : implode(' | ', $parts);
    }

    public function index(Request $request)
    {
        $this->authorize('orders.view');

        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, [15, 25, 50, 100], true)) {
            $perPage = 15;
        }

        [$query, $filters, $sortBy, $sortDir] = $this->buildFilteredOrderQuery($request);
        $kpis = $this->computeOrderKpis($query);

        $orders = $this->applyOrderSorting($query, $sortBy, $sortDir)
            ->paginate($perPage)
            ->withQueryString();

        if ($request->ajax() || $request->input('ajax') == 1) {
            $html = view('orders.partials.orders_table', compact('orders', 'sortBy', 'sortDir'))->render();
            return response()->json([
                'html' => $html,
                'kpis' => $kpis,
                'totalCount' => $orders->total(),
            ]);
        }

        $referralPartners = ReferralPartner::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $registeredByUsers = User::where('status', 'active')->orderBy('name')->get(['id', 'name']);

        return view('orders.index', compact(
            'orders',
            'kpis',
            'filters',
            'perPage',
            'sortBy',
            'sortDir',
            'referralPartners',
            'registeredByUsers'
        ));
    }

    public function exportPdf(Request $request)
    {
        $this->authorize('orders.view');

        [$query, $filters, $sortBy, $sortDir] = $this->buildFilteredOrderQuery($request);
        $kpis = $this->computeOrderKpis($query);
        $orders = $this->applyOrderSorting($query, $sortBy, $sortDir)->get();

        $labName = Setting::get('lab_name', 'Barak Lab');
        $exportDate = Carbon::now(PaymentService::getTimezone())->format('d M Y, h:i A');
        $filterSummary = $this->buildOrderFilterSummary($filters);

        $pdf = Pdf::loadView('orders.exports.orders_pdf', compact(
            'orders',
            'kpis',
            'labName',
            'exportDate',
            'filterSummary'
        ))->setPaper('a4', 'landscape');

        $filename = 'Test_Requests_' . Carbon::now(PaymentService::getTimezone())->format('Ymd_His') . '.pdf';
        return $pdf->download($filename);
    }

    public function exportExcel(Request $request)
    {
        $this->authorize('orders.view');

        [$query, $filters, $sortBy, $sortDir] = $this->buildFilteredOrderQuery($request);
        $orders = $this->applyOrderSorting($query, $sortBy, $sortDir)->get();

        $labName = Setting::get('lab_name', 'Barak Lab');
        $exportDate = Carbon::now(PaymentService::getTimezone())->format('d M Y, h:i A');
        $filterSummary = $this->buildOrderFilterSummary($filters);

        $filename = 'Test_Requests_' . Carbon::now(PaymentService::getTimezone())->format('Ymd_His') . '.xlsx';
        return Excel::download(
            new OrdersExport($orders, $labName, $exportDate, '₹', $filterSummary),
            $filename
        );
    }

    public function create(Request $request)
    {
        $this->authorize('orders.create');

        $patientId = $request->query('patient_id');
        $patient = null;
        if ($patientId) {
            $patient = Patient::findOrFail($patientId);
        }

        $patients = Patient::where('is_active', true)->get();
        $tests = Test::where('is_active', true)->get();
        $partners = ReferralPartner::where('is_active', true)->get();
        $centres = \App\Models\CollectionCentre::where('is_active', true)
            ->when(\App\Services\CollectionCentreAccess::isCcUser(), fn($q) => $q->whereKey(\App\Services\CollectionCentreAccess::id()))
            ->orderBy('name')->get();
        $partnerTypes = \App\Models\ReferralPartnerType::where('is_active', true)->get();

        return view('orders.create', compact('patients', 'tests', 'partners', 'centres', 'partnerTypes', 'patient'));
    }

    public function store(Request $request)
    {
        $this->authorize('orders.create');
        if (\App\Services\CollectionCentreAccess::isCcUser()) $request->merge(['collection_centre_id' => \App\Services\CollectionCentreAccess::id()]);

        $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'referral_partner_id' => 'nullable|exists:referral_partners,id',
            'secondary_referral_partner_id' => 'nullable|exists:referral_partners,id',
            'collection_centre_id' => 'required|exists:collection_centres,id',
            'registered_date' => 'nullable|date',
            'registered_time' => 'nullable',
            'sample_collected_date' => 'nullable|date',
            'sample_collected_time' => 'nullable',
            'test_ids' => 'required|array|min:1',
            'test_ids.*' => 'exists:tests,id',
            'discount_amount' => 'required|numeric|min:0',
            'discount_type' => 'nullable|in:flat,percentage',
            'notes' => 'nullable|string',
            'amount_paid' => 'required|numeric|min:0',
            'payment_method' => 'required|in:cash,online',
            'reference_number' => 'nullable|string|max:100',
        ]);

        return DB::transaction(function () use ($request) {
            $patient = Patient::findOrFail($request->patient_id);
            $tests = Test::whereIn('id', $request->test_ids)->get();

            // 1. Calculate Billing Amounts
            $totalAmount = (float) $tests->sum('price');
            $discountCalc = \App\Services\DiscountService::calculate(
                $totalAmount,
                $request->discount_type,
                (float) $request->discount_amount
            );
            $discountAmount = $discountCalc['discount_amount'];
            $discountType = $discountCalc['discount_type'];
            $netAmount = $discountCalc['net_amount'];

            // 2. Generate Sequence Numbers
            $orderNumber = \App\Services\LabOrderService::generateNextOrderNumber();
            $invoiceNumber = DocumentSequence::generateNext('invoice', 'INV');

            $appTimezone = config('app.timezone', 'Asia/Kolkata');
            $registeredAt = $request->filled('registered_date')
                ? \Carbon\Carbon::parse($request->registered_date . ' ' . ($request->registered_time ?: '00:00'), $appTimezone)
                : now($appTimezone);

            $sampleCollectedAt = $request->filled('sample_collected_date')
                ? \Carbon\Carbon::parse($request->sample_collected_date . ' ' . ($request->sample_collected_time ?: '00:00'), $appTimezone)
                : null;

            // 3. Create Lab Order
            $order = LabOrder::create([
                'order_number' => $orderNumber,
                'patient_id' => $request->patient_id,
                'referral_partner_id' => $request->referral_partner_id ?: null,
                'secondary_referral_partner_id' => $request->secondary_referral_partner_id ?: null,
                'collection_centre_id' => $request->collection_centre_id,
                'registered_at' => $registeredAt,
                'sample_collected_at' => $sampleCollectedAt,
                'status' => 'pending',
                'total_amount' => $totalAmount,
                'discount_amount' => $discountAmount,
                'discount_type' => $discountType,
                'net_amount' => $netAmount,
                'notes' => $request->notes,
                'created_by' => auth()->id(),
            ]);

            // 4. Create Order Test line items & empty results placeholders (via centralized LabOrderService)
            \App\Services\LabOrderService::provisionOrderTestsAndResults($order, $tests);

            // 5. Create Invoice
            $invoice = Invoice::create([
                'invoice_number' => $invoiceNumber,
                'lab_order_id' => $order->id,
                'patient_id' => $request->patient_id,
                'subtotal' => $totalAmount,
                'discount_amount' => $discountAmount,
                'discount_type' => $discountType,
                'tax_amount' => 0,
                'total' => $netAmount,
                'payment_status' => $netAmount <= 0 ? 'paid' : 'pending',
                'amount_paid' => 0,
                'amount_due' => $netAmount,
                'created_by' => auth()->id(),
            ]);

            // 6. Create Invoice Items
            foreach ($tests as $test) {
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'test_id' => $test->id,
                    'description' => $test->test_name,
                    'amount' => $test->price,
                ]);
            }

            // 7. Record Payment transaction
            $amountPaid = round((float) $request->amount_paid, 2);
            if ($amountPaid > $netAmount) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'amount_paid' => ['Amount paid (₹' . number_format($amountPaid, 2) . ') cannot exceed net payable amount (₹' . number_format($netAmount, 2) . ').'],
                ]);
            }
            if ($amountPaid > 0) {
                \App\Services\PaymentService::recordPayment(
                    $invoice,
                    $amountPaid,
                    $request->payment_method,
                    $request->reference_number,
                    'Test request initial payment',
                    auth()->id()
                );
            }

            // 8. Referral tracking (via centralized LabOrderService)
            \App\Services\LabOrderService::createReferralIncentives(
                $order,
                $tests,
                [$request->referral_partner_id, $request->secondary_referral_partner_id]
            );

            return redirect()->route('orders.show', $order->id)->with('success', 'Lab Order ' . $orderNumber . ' registered successfully with invoice.');
        });
    }

    public function show($id)
    {
        $this->authorize('orders.view');

        $order = LabOrder::with([
            'patient',
            'referralPartner',
            'secondaryReferralPartner',
            'collectionCentre',
            'creator',
            'orderTests.test.testDepartment',
            'orderTests.results.parameter',
            'invoice.payments',
            'reports'
        ])->findOrFail($id);

        return view('orders.show', compact('order'));
    }

    public function edit($id)
    {
        $this->authorize('orders.edit');

        $order = LabOrder::with([
            'patient',
            'referralPartner',
            'secondaryReferralPartner',
            'collectionCentre',
            'orderTests.test.testDepartment',
            'orderTests.results',
            'invoice.payments'
        ])->findOrFail($id);

        if (in_array($order->status, ['released', 'cancelled'])) {
            return redirect()->route('orders.show', $order->id)
                ->with('error', "Order {$order->order_number} is in '{$order->status}' status and cannot be edited.");
        }

        $tests = Test::where('is_active', true)->with('testDepartment')->orderBy('test_name')->get();
        $departments = \App\Models\TestDepartment::where('is_active', true)->orderBy('name')->get();
        $sampleTypes = Test::whereNotNull('sample_type')->where('sample_type', '!=', '')->distinct()->pluck('sample_type')->sort()->values();
        $partners = ReferralPartner::where('is_active', true)->with('type')->orderBy('name')->get();
        $centres = \App\Models\CollectionCentre::where('is_active', true)
            ->when(\App\Services\CollectionCentreAccess::isCcUser(), fn($q) => $q->whereKey(\App\Services\CollectionCentreAccess::id()))
            ->orderBy('name')->get();
        $partnerTypes = \App\Models\ReferralPartnerType::where('is_active', true)->get();

        return view('orders.edit', compact('order', 'tests', 'departments', 'sampleTypes', 'partners', 'centres', 'partnerTypes'));
    }

    public function update(Request $request, $id)
    {
        $this->authorize('orders.edit');
        if (\App\Services\CollectionCentreAccess::isCcUser()) $request->merge(['collection_centre_id' => \App\Services\CollectionCentreAccess::id()]);

        $order = LabOrder::with([
            'orderTests.test',
            'orderTests.results',
            'invoice.items',
            'invoice.payments',
            'referrals'
        ])->findOrFail($id);

        if (in_array($order->status, ['released', 'cancelled'])) {
            return redirect()->route('orders.show', $order->id)
                ->with('error', "Order {$order->order_number} is in '{$order->status}' status and cannot be edited.");
        }

        $request->validate([
            'registered_date' => 'required|date',
            'registered_time' => 'required',
            'sample_collected_date' => 'nullable|date',
            'sample_collected_time' => 'nullable',
            'referral_partner_id' => 'nullable|exists:referral_partners,id',
            'secondary_referral_partner_id' => 'nullable|exists:referral_partners,id',
            'collection_centre_id' => 'required|exists:collection_centres,id',
            'test_ids' => 'required|array|min:1',
            'test_ids.*' => 'exists:tests,id',
            'discount_amount' => 'required|numeric|min:0',
            'discount_type' => 'nullable|in:flat,percentage',
            'notes' => 'nullable|string',
        ]);

        return DB::transaction(function () use ($request, $order) {
            $appTimezone = config('app.timezone', 'Asia/Kolkata');
            $registeredAt = \Carbon\Carbon::parse($request->registered_date . ' ' . ($request->registered_time ?: '00:00'), $appTimezone);
            $sampleCollectedAt = $request->filled('sample_collected_date')
                ? \Carbon\Carbon::parse($request->sample_collected_date . ' ' . ($request->sample_collected_time ?: '00:00'), $appTimezone)
                : null;

            // Capture old values for audit logging
            $oldRegisteredAt = $order->registered_at ? $order->registered_at->format('d-M-Y h:i A') : $order->created_at->format('d-M-Y h:i A');
            $oldSampleCollectedAt = $order->sample_collected_at ? $order->sample_collected_at->format('d-M-Y h:i A') : null;
            $oldTestIds = $order->orderTests->pluck('test_id')->toArray();
            $oldTotalAmount = $order->total_amount;
            $oldNetAmount = $order->net_amount;

            $newTestIds = array_map('intval', $request->test_ids);
            $toAdd = array_diff($newTestIds, $oldTestIds);
            $toRemove = array_diff($oldTestIds, $newTestIds);

            // 1. Remove unselected tests with safeguard against deleting existing entered results
            if (!empty($toRemove)) {
                // Safeguard: Check if any of these order tests have non-empty results entered or verified
                $testsWithEnteredResults = $order->orderTests()
                    ->whereIn('test_id', $toRemove)
                    ->where(function ($q) {
                        $q->whereIn('result_status', ['entered', 'submitted', 'verified'])
                          ->orWhereHas('results', function ($rq) {
                              $rq->whereNotNull('value')->where('value', '!=', '');
                          });
                    })
                    ->with('test')
                    ->get();

                if ($testsWithEnteredResults->isNotEmpty()) {
                    $testNames = $testsWithEnteredResults->pluck('test.test_name')->filter()->implode(', ');
                    return redirect()->back()
                        ->with('error', "Test(s) [{$testNames}] already have diagnostic results entered and cannot be removed directly. Please use the clinical result correction/cancellation workflow.")
                        ->withInput();
                }

                OrderTest::where('lab_order_id', $order->id)->whereIn('test_id', $toRemove)->delete();
            }

            // 2. Add newly selected tests & provision empty result templates
            if (!empty($toAdd)) {
                $testsToAdd = Test::whereIn('id', $toAdd)->get();
                \App\Services\LabOrderService::provisionOrderTestsAndResults($order, $testsToAdd);
            }

            // 3. Recalculate totals from active tests using frozen historical OrderTest prices
            $currentOrderTests = $order->orderTests()->where('result_status', '!=', 'cancelled')->with('test')->get();
            $totalAmount = round((float) $currentOrderTests->sum(function ($ot) {
                return (float) $ot->price;
            }), 2);

            $oldSubtotal = (float) $order->total_amount;
            $oldDiscount = (float) $order->discount_amount;
            $oldDiscountType = (string) $order->discount_type;
            $oldTotal = (float) $order->net_amount;

            $discountCalc = \App\Services\DiscountService::calculate(
                $totalAmount,
                $request->discount_type,
                (float) $request->discount_amount
            );
            $discountAmount = $discountCalc['discount_amount'];
            $discountType = $discountCalc['discount_type'];
            $netAmount = $discountCalc['net_amount'];

            // 4. Update Lab Order
            $order->update([
                'referral_partner_id' => $request->referral_partner_id ?: null,
                'secondary_referral_partner_id' => $request->secondary_referral_partner_id ?: null,
                'collection_centre_id' => $request->collection_centre_id,
                'registered_at' => $registeredAt,
                'sample_collected_at' => $sampleCollectedAt,
                'total_amount' => $totalAmount,
                'discount_amount' => $discountAmount,
                'discount_type' => $discountType,
                'net_amount' => $netAmount,
                'notes' => $request->notes,
            ]);

            // 5. Synchronize Invoice & Invoice Items
            if ($order->invoice) {
                $invoice = $order->invoice;
                $oldAmountDue = (float) $invoice->amount_due;

                // Sync items
                if (!empty($toRemove)) {
                    $invoice->items()->whereIn('test_id', $toRemove)->delete();
                }

                if (!empty($toAdd)) {
                    $testsToAdd = Test::whereIn('id', $toAdd)->get();
                    foreach ($testsToAdd as $t) {
                        $invoice->items()->create([
                            'test_id' => $t->id,
                            'description' => $t->test_name,
                            'amount' => $t->price,
                        ]);
                    }
                }

                $invoice->update([
                    'subtotal' => $totalAmount,
                    'discount_amount' => $discountAmount,
                    'discount_type' => $discountType,
                    'total' => $netAmount,
                ]);

                \App\Services\PaymentService::reconcileInvoice($invoice);

                // Log discount change if modified
                if (abs($oldDiscount - $discountAmount) > 0.001 || $oldDiscountType !== $discountType) {
                    \App\Models\DiscountLog::create([
                        'invoice_id' => $invoice->id,
                        'lab_order_id' => $order->id,
                        'old_subtotal' => $oldSubtotal,
                        'new_subtotal' => $totalAmount,
                        'old_discount_amount' => $oldDiscount,
                        'new_discount_amount' => $discountAmount,
                        'old_discount_type' => $oldDiscountType,
                        'new_discount_type' => $discountType,
                        'discount_input_value' => (float) $request->discount_amount,
                        'old_total' => $oldTotal,
                        'new_total' => $netAmount,
                        'old_amount_due' => $oldAmountDue,
                        'new_amount_due' => $invoice->amount_due,
                        'reason' => 'Order details updated via edit form',
                        'changed_by' => auth()->id(),
                    ]);
                }
            }

            // 6. Synchronize Referral Incentives (only if no active settlements exist)
            $hasSettledReferral = $order->referrals()->whereHas('activeSettlementItems')->exists();
            if (!$hasSettledReferral) {
                $order->referrals()->delete();
                \App\Services\LabOrderService::createReferralIncentives(
                    $order,
                    $currentOrderTests,
                    [$request->referral_partner_id, $request->secondary_referral_partner_id]
                );
            }

            // 7. Audit Log
            $addedNames = !empty($toAdd) ? Test::whereIn('id', $toAdd)->pluck('test_name')->toArray() : [];
            $removedNames = !empty($toRemove) ? Test::whereIn('id', $toRemove)->pluck('test_name')->toArray() : [];

            activity('lab_orders')
                ->performedOn($order)
                ->causedBy(auth()->user())
                ->withProperties([
                    'old' => [
                        'registered_at' => $oldRegisteredAt,
                        'sample_collected_at' => $oldSampleCollectedAt,
                        'total_amount' => $oldTotalAmount,
                        'net_amount' => $oldNetAmount,
                    ],
                    'new' => [
                        'registered_at' => $registeredAt->format('d-M-Y h:i A'),
                        'sample_collected_at' => $sampleCollectedAt ? $sampleCollectedAt->format('d-M-Y h:i A') : null,
                        'total_amount' => $totalAmount,
                        'net_amount' => $netAmount,
                    ],
                    'tests_added' => $addedNames,
                    'tests_removed' => $removedNames,
                ])
                ->log("Lab Order {$order->order_number} details & test selection updated");

            return redirect()->route('orders.show', $order->id)
                ->with('success', "Lab Order {$order->order_number} updated successfully.");
        });
    }

    public function cancellationInfo($id)
    {
        $this->authorize('orders.cancel');
        $order = LabOrder::with(['patient', 'orderTests.test'])->findOrFail($id);

        return response()->json([
            'id' => $order->id,
            'order_number' => $order->order_number,
            'patient_name' => $order->patient->name,
            'patient_id' => $order->patient->patient_id,
            'status' => $order->status,
            'is_cancelled' => $order->status === 'cancelled',
            'is_released' => in_array($order->status, ['released', 'cancelled']),
            'tests' => $order->orderTests->map(function ($ot) {
                $isCancelled = $ot->result_status === 'cancelled';
                $isVerified = $ot->result_status === 'verified';
                return [
                    'id' => $ot->id,
                    'test_id' => $ot->test_id,
                    'test_code' => $ot->test->test_code,
                    'test_name' => $ot->test->test_name,
                    'price' => (float) $ot->price,
                    'result_status' => $ot->result_status,
                    'is_cancelled' => $isCancelled,
                    'is_verified' => $isVerified,
                    'can_cancel' => !$isCancelled && !$isVerified,
                ];
            }),
        ]);
    }

    public function cancel(Request $request, $id)
    {
        $this->authorize('orders.cancel');
        $order = LabOrder::with(['patient', 'orderTests.test', 'invoice'])->findOrFail($id);

        if ($order->status === 'cancelled') {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'This order is already cancelled.'], 422);
            }
            return redirect()->back()->with('error', 'This order is already cancelled.');
        }

        // If order_test_ids is not sent (e.g. legacy direct cancel), default to all active tests
        $rules = [
            'cancellation_reason' => 'required|string|max:191',
            'cancellation_details' => 'nullable|string|max:1000',
        ];
        if ($request->has('order_test_ids')) {
            $rules['order_test_ids'] = 'required|array|min:1';
            $rules['order_test_ids.*'] = 'integer|exists:order_tests,id';
        }

        $request->validate($rules);

        if ($request->cancellation_reason === 'Other' && empty(trim($request->cancellation_details ?? ''))) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please provide specific reason details when selecting "Other".',
                    'errors' => ['cancellation_details' => ['Reason details are required when "Other" is selected.']]
                ], 422);
            }
            return redirect()->back()->withErrors(['cancellation_details' => 'Reason details are required when "Other" is selected.'])->withInput();
        }

        return DB::transaction(function () use ($request, $order) {
            $now = now();
            $user = auth()->user();
            $reason = $request->cancellation_reason;
            $details = $request->cancellation_details;

            // Target test IDs (if array provided, otherwise all active order_tests)
            $targetTestIds = $request->input('order_test_ids');
            $query = $order->orderTests()->where('result_status', '!=', 'cancelled');
            if (!empty($targetTestIds)) {
                $query->whereIn('id', $targetTestIds);
            }
            $testsToCancel = $query->with('test')->get();

            if ($testsToCancel->isEmpty()) {
                if ($request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'No active tests selected for cancellation.'], 422);
                }
                return redirect()->back()->with('error', 'No active tests selected for cancellation.');
            }

            // Safeguard: do not allow cancelling verified tests
            $verifiedTests = $testsToCancel->where('result_status', 'verified');
            if ($verifiedTests->isNotEmpty()) {
                $verifiedNames = $verifiedTests->pluck('test.test_name')->implode(', ');
                if ($request->ajax()) {
                    return response()->json(['success' => false, 'message' => "Test(s) [{$verifiedNames}] have already been verified and cannot be cancelled."], 422);
                }
                return redirect()->back()->with('error', "Test(s) [{$verifiedNames}] have already been verified and cannot be cancelled.");
            }

            // 1. Mark selected order_tests as cancelled
            foreach ($testsToCancel as $ot) {
                $ot->update([
                    'result_status' => 'cancelled',
                    'cancellation_reason' => $reason,
                    'cancellation_details' => $details,
                    'cancelled_at' => $now,
                    'cancelled_by' => $user ? $user->id : null,
                ]);
            }

            // 2. Determine active vs cancelled tests
            $allOrderTests = $order->orderTests()->with('test')->get();
            $activeOrderTests = $allOrderTests->where('result_status', '!=', 'cancelled');
            $isAllCancelled = $activeOrderTests->isEmpty();

            // 3. Recalculate billing totals (preserving percentage rate from prior active subtotal)
            $previousSubtotal = round((float) $order->total_amount, 2);
            $newTotalAmount = round((float) $activeOrderTests->sum('price'), 2);
            $discountAmount = round((float) $order->discount_amount, 2);
            if ($order->discount_type === 'percentage') {
                $baseSubtotal = $previousSubtotal > 0 ? $previousSubtotal : round((float) $allOrderTests->sum('price'), 2);
                $percent = $baseSubtotal > 0 ? (($discountAmount / $baseSubtotal) * 100) : 0;
                $discountAmount = round(($newTotalAmount * $percent) / 100, 2);
                $discountAmount = min($discountAmount, $newTotalAmount);
            } else {
                $discountAmount = min($discountAmount, $newTotalAmount);
            }
            $newNetAmount = max(0.0, round($newTotalAmount - $discountAmount, 2));

            // 4. Update Lab Order
            $orderUpdatePayload = [
                'total_amount' => $newTotalAmount,
                'discount_amount' => $discountAmount,
                'net_amount' => $newNetAmount,
            ];

            if ($isAllCancelled) {
                $orderUpdatePayload['status'] = 'cancelled';
            } else {
                $activeStatuses = $activeOrderTests->pluck('result_status')->unique()->toArray();
                if (count($activeStatuses) === 1 && in_array('verified', $activeStatuses)) {
                    $orderUpdatePayload['status'] = 'verified';
                } elseif (in_array('submitted', $activeStatuses) || in_array('entered', $activeStatuses)) {
                    $orderUpdatePayload['status'] = 'resulted';
                }
            }

            $order->update($orderUpdatePayload);

            // 5. Update Invoice, remove cancelled test items, & reconcile balances
            if ($order->invoice) {
                $invoice = $order->invoice;
                $cancelledTestIds = $testsToCancel->pluck('test_id')->filter()->unique()->all();
                if (!empty($cancelledTestIds)) {
                    $invoice->items()->whereIn('test_id', $cancelledTestIds)->delete();
                }

                $invoice->update([
                    'subtotal' => $newTotalAmount,
                    'discount_amount' => $discountAmount,
                    'total' => $newNetAmount,
                ]);

                \App\Services\PaymentService::reconcileInvoice($invoice);
            }

            // 6. Synchronize Referral Commission for active tests (protecting settled referrals)
            $hasSettledReferral = $order->referrals()->whereHas('activeSettlementItems')->exists();
            if (!$hasSettledReferral) {
                if ($isAllCancelled) {
                    $order->referrals()->update(['settlement_status' => 'cancelled']);
                } else {
                    $order->referrals()->delete();
                    \App\Services\LabOrderService::createReferralIncentives(
                        $order,
                        $activeOrderTests,
                        [$order->referral_partner_id, $order->secondary_referral_partner_id]
                    );
                }
            }

            // 7. Audit Log Entry
            $cancelledTestNames = $testsToCancel->pluck('test.test_name')->filter()->values()->toArray();
            $cancelledCodes = $testsToCancel->pluck('test.test_code')->filter()->values()->toArray();

            activity('lab_orders')
                ->performedOn($order)
                ->causedBy($user)
                ->withProperties([
                    'order_number' => $order->order_number,
                    'patient_id' => $order->patient ? $order->patient->patient_id : null,
                    'patient_name' => $order->patient ? $order->patient->name : null,
                    'cancelled_tests' => $cancelledTestNames,
                    'cancelled_test_codes' => $cancelledCodes,
                    'cancellation_reason' => $reason,
                    'cancellation_details' => $details,
                    'is_all_cancelled' => $isAllCancelled,
                    'cancelled_at' => $now->toDateTimeString(),
                    'cancelled_by' => $user ? $user->name : 'System',
                ])
                ->log("Cancelled test(s): " . implode(', ', $cancelledTestNames) . " for Lab Order {$order->order_number}. Reason: {$reason}");

            $successMsg = $isAllCancelled 
                ? "Lab Order {$order->order_number} and all tests have been cancelled." 
                : "Selected test(s) (" . implode(', ', $cancelledTestNames) . ") cancelled successfully. Remaining tests remain active.";

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $successMsg,
                    'is_all_cancelled' => $isAllCancelled,
                    'redirect' => route('orders.index'),
                ]);
            }

            return redirect()->back()->with('success', $successMsg);
        });
    }

    public function bulkDelete(Request $request)
    {
        $user = auth()->user();
        if (!$user || (!$user->hasRole('admin') && !$user->hasPermission('orders.delete'))) {
            abort(403, 'Unauthorized action. You do not have permission to delete test requests.');
        }

        $request->validate([
            'order_ids' => 'required|array|min:1',
            'order_ids.*' => 'required|integer|exists:lab_orders,id',
            'deletion_reason' => 'required|string|max:191',
            'deletion_remarks' => 'nullable|string|max:1000',
        ]);

        if ($request->deletion_reason === 'Other' && empty(trim($request->deletion_remarks ?? ''))) {
            return response()->json([
                'success' => false,
                'message' => 'Please provide specific remarks when selecting "Other" as the deletion reason.',
                'errors' => ['deletion_remarks' => ['Remarks are mandatory when "Other" is selected.']],
            ], 422);
        }

        $result = \App\Services\LabOrderDeletionService::bulkDelete(
            $request->order_ids,
            $request->deletion_reason,
            $request->deletion_remarks,
            $user
        );

        if (!$result['success']) {
            return response()->json($result, 422);
        }

        return response()->json($result);
    }

    public function destroy(Request $request, $id)
    {
        $user = auth()->user();
        if (!$user || (!$user->hasRole('admin') && !$user->hasPermission('orders.delete'))) {
            abort(403, 'Unauthorized action. You do not have permission to delete test requests.');
        }

        $reason = $request->input('deletion_reason', 'Administrative deletion');
        $remarks = $request->input('deletion_remarks');

        if ($reason === 'Other' && empty(trim($remarks ?? ''))) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please provide specific remarks when selecting "Other" as the deletion reason.',
                    'errors' => ['deletion_remarks' => ['Remarks are mandatory when "Other" is selected.']],
                ], 422);
            }
            return redirect()->back()->withErrors(['deletion_remarks' => 'Remarks are mandatory when "Other" is selected.']);
        }

        $result = \App\Services\LabOrderDeletionService::bulkDelete([$id], $reason, $remarks, $user);

        if (!$result['success']) {
            if ($request->ajax()) {
                return response()->json($result, 422);
            }
            return redirect()->back()->with('error', $result['message']);
        }

        if ($request->ajax()) {
            return response()->json($result);
        }

        return redirect()->route('orders.index')->with('success', $result['message']);
    }
}
