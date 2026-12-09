<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Setting;
use App\Support\DateRangeFilter;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PaymentService
{
    /**
     * Get the application/lab operating timezone.
     */
    public static function getTimezone(): string
    {
        return Setting::get('timezone', 'Asia/Kolkata') ?: 'Asia/Kolkata';
    }

    /**
     * Atomically record a payment against an invoice and synchronize invoice balances.
     */
    public static function recordPayment(
        Invoice $invoice,
        float $amount,
        string $paymentMethod = 'cash',
        ?string $referenceNumber = null,
        ?string $notes = null,
        ?int $receivedBy = null,
        string $status = 'completed',
        ?string $paymentDate = null
    ): Payment {
        $status = strtolower(trim($status)) ?: 'completed';
        if ($status === 'completed' && round($amount, 2) <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }
        if ($amount < 0) {
            throw new InvalidArgumentException('Payment amount cannot be negative.');
        }

        $tz = self::getTimezone();
        $paymentDate = $paymentDate ?: Carbon::now($tz)->toDateString();
        $receivedBy = $receivedBy ?: (Auth::id() ?: $invoice->created_by);
        $paymentMethod = strtolower(trim($paymentMethod)) ?: 'cash';

        return DB::transaction(function () use (
            $invoice,
            $amount,
            $paymentMethod,
            $referenceNumber,
            $notes,
            $receivedBy,
            $status,
            $paymentDate
        ) {
            // Lock invoice row to prevent concurrent race conditions
            $lockedInvoice = Invoice::with('labOrder')->where('id', $invoice->id)->lockForUpdate()->first();
            if (!$lockedInvoice) {
                throw new \RuntimeException('Invoice record not found for payment processing.');
            }

            if ($lockedInvoice->labOrder && $lockedInvoice->labOrder->status === 'cancelled') {
                throw new InvalidArgumentException('Cannot record payment against a cancelled test request.');
            }

            if ($status === 'completed') {
                $currentDue = max(0.0, round((float) $lockedInvoice->total - self::getNetPaidAmount($lockedInvoice), 2));
                if ($currentDue <= 0.0) {
                    throw new InvalidArgumentException('This invoice is already fully settled.');
                }
                if (round($amount, 2) > $currentDue) {
                    throw new InvalidArgumentException('Received amount (₹' . number_format($amount, 2) . ') cannot exceed outstanding balance (₹' . number_format($currentDue, 2) . ').');
                }
            }

            $payment = Payment::create([
                'invoice_id' => $lockedInvoice->id,
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'status' => $status,
                'reference_number' => $referenceNumber,
                'payment_date' => $paymentDate,
                'notes' => $notes,
                'received_by' => $receivedBy,
            ]);

            // Re-sync invoice balance
            self::reconcileInvoice($lockedInvoice);

            return $payment;
        });
    }

    /**
     * Atomically issue a refund against an invoice and synchronize invoice balances.
     */
    public static function recordRefund(
        Invoice $invoice,
        float $amount,
        string $reason,
        string $paymentMethod = 'cash',
        ?string $referenceNumber = null,
        ?int $processedBy = null,
        ?string $refundDate = null
    ): Refund {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Refund amount must be greater than zero.');
        }

        $tz = self::getTimezone();
        $refundDate = $refundDate ?: Carbon::now($tz)->toDateString();
        $processedBy = $processedBy ?: (Auth::id() ?: $invoice->created_by);
        $paymentMethod = strtolower(trim($paymentMethod)) ?: 'cash';

        return DB::transaction(function () use (
            $invoice,
            $amount,
            $reason,
            $paymentMethod,
            $referenceNumber,
            $processedBy,
            $refundDate
        ) {
            // Lock invoice row for update
            $lockedInvoice = Invoice::where('id', $invoice->id)->lockForUpdate()->first();
            if (!$lockedInvoice) {
                throw new \RuntimeException('Invoice record not found for refund processing.');
            }

            // Check total currently paid
            $currentNetPaid = self::getNetPaidAmount($lockedInvoice);
            if (round($amount, 2) > round($currentNetPaid, 2)) {
                throw new InvalidArgumentException('Refund amount (₹' . number_format($amount, 2) . ') cannot exceed total payments received (₹' . number_format($currentNetPaid, 2) . ').');
            }

            $refund = Refund::create([
                'invoice_id' => $lockedInvoice->id,
                'amount' => $amount,
                'reason' => $reason,
                'payment_method' => $paymentMethod,
                'reference_number' => $referenceNumber,
                'refund_date' => $refundDate,
                'processed_by' => $processedBy,
            ]);

            // Re-sync invoice balance
            self::reconcileInvoice($lockedInvoice);

            return $refund;
        });
    }

    /**
     * Recompute and save an invoice's amount_paid, amount_due, and payment_status
     * strictly derived from its authoritative completed payments and refunds.
     */
    public static function reconcileInvoice(Invoice $invoice): Invoice
    {
        $totalCompletedPayments = round((float) Payment::where('invoice_id', $invoice->id)
            ->where('status', 'completed')
            ->sum('amount'), 2);

        $totalRefunds = round((float) Refund::where('invoice_id', $invoice->id)
            ->sum('amount'), 2);

        $netPaid = max(0.0, round($totalCompletedPayments - $totalRefunds, 2));
        $total = max(0.0, round((float) $invoice->total, 2));
        $netDue = max(0.0, round($total - $netPaid, 2));

        $status = 'pending';
        if ($netDue <= 0.0 && ($netPaid > 0.0 || $total <= 0.0)) {
            $status = 'paid';
        } elseif ($netPaid > 0.0) {
            $status = 'partial';
        }

        $invoice->update([
            'amount_paid' => $netPaid,
            'amount_due' => $netDue,
            'payment_status' => $status,
        ]);

        return $invoice;
    }

    /**
     * Reconcile all invoices in the system to ensure 100% financial integrity.
     */
    public static function reconcileAllInvoices(): int
    {
        $count = 0;
        $invoices = Invoice::all();
        foreach ($invoices as $invoice) {
            self::reconcileInvoice($invoice);
            $count++;
        }
        return $count;
    }

    /**
     * Get net paid amount for an invoice.
     */
    public static function getNetPaidAmount(Invoice $invoice): float
    {
        $totalPaid = (float) Payment::where('invoice_id', $invoice->id)
            ->where('status', 'completed')
            ->sum('amount');

        $totalRefunds = (float) Refund::where('invoice_id', $invoice->id)
            ->sum('amount');

        return max(0, $totalPaid - $totalRefunds);
    }

    /**
     * Get aggregated collection dashboard metrics, chart series, and filtered transactions log.
     */
    public static function getCollectionData(array $filters = []): array
    {
        $tz = self::getTimezone();
        $dateRangeInput = $filters['date_range'] ?? DateRangeFilter::DEFAULT_PRESET;
        $dateFromInput = $filters['date_from'] ?? null;
        $dateToInput = $filters['date_to'] ?? null;

        $resolvedDate = DateRangeFilter::resolve($dateRangeInput, $dateFromInput, $dateToInput);
        $utcStart = $resolvedDate['utc_start'];
        $utcEnd = $resolvedDate['utc_end'];

        $method = strtolower(trim((string) ($filters['payment_method'] ?? 'all')));
        if (!in_array($method, ['all', 'cash', 'online'], true)) {
            $method = 'all';
        }

        // Support both legacy 'payment_status' and explicit 'transaction_status'
        $txStatus = strtolower(trim((string) ($filters['transaction_status'] ?? 'all')));
        if (!in_array($txStatus, ['all', 'completed', 'pending', 'failed', 'cancelled', 'refunded'], true)) {
            $txStatus = 'all';
        }
        $invoiceStatus = strtolower(trim((string) ($filters['payment_status'] ?? 'all')));
        if (!in_array($invoiceStatus, ['all', 'paid', 'partial', 'pending'], true)) {
            $invoiceStatus = 'all';
        }

        $collectedBy = $filters['collected_by'] ?? 'all';
        if ($collectedBy !== 'all' && !is_numeric($collectedBy)) {
            $collectedBy = 'all';
        }

        $search = trim((string) ($filters['search'] ?? ''));

        // Base Payment Query (for table display)
        $paymentQuery = Payment::with(['invoice.patient', 'invoice.labOrder', 'invoice.payments.receiver', 'receiver'])
            ->filterDateRange($resolvedDate['preset'], $dateFromInput, $dateToInput, 'payments.created_at');

        // Base Refund Query (mirrors date, method, collected_by, and search filters for exact reconciliation)
        $refundQuery = Refund::query()
            ->filterDateRange($resolvedDate['preset'], $dateFromInput, $dateToInput, 'refunds.created_at');

        if ($method === 'cash') {
            $paymentQuery->whereRaw('LOWER(payment_method) = ?', ['cash']);
            $refundQuery->whereRaw('LOWER(payment_method) = ?', ['cash']);
        } elseif ($method === 'online') {
            $paymentQuery->whereRaw('LOWER(payment_method) != ?', ['cash']);
            $refundQuery->whereRaw('LOWER(payment_method) != ?', ['cash']);
        }

        if ($invoiceStatus !== 'all') {
            $paymentQuery->whereHas('invoice', fn(Builder $q) => $q->where('payment_status', $invoiceStatus));
            $refundQuery->whereHas('invoice', fn(Builder $q) => $q->where('payment_status', $invoiceStatus));
        }

        if ($collectedBy !== 'all') {
            $paymentQuery->where('received_by', (int) $collectedBy);
            $refundQuery->where('processed_by', (int) $collectedBy);
        }

        if ($search !== '') {
            $applySearch = function (Builder $q) use ($search) {
                $q->where('reference_number', 'like', "%{$search}%")
                    ->orWhereHas('invoice', function (Builder $invQ) use ($search) {
                        $invQ->where('invoice_number', 'like', "%{$search}%")
                            ->orWhereHas('patient', function (Builder $patQ) use ($search) {
                                $patQ->where('name', 'like', "%{$search}%")
                                    ->orWhere('patient_id', 'like', "%{$search}%");
                            })
                            ->orWhereHas('labOrder', function (Builder $ordQ) use ($search) {
                                $ordQ->where('order_number', 'like', "%{$search}%");
                            });
                    });
            };
            $paymentQuery->where($applySearch);
            $refundQuery->where($applySearch);
        }

        // Authoritative Completed Payments for Financial KPIs & Charts (never count failed/pending/voided/reversed)
        $kpiCompletedPayments = (clone $paymentQuery)->where('status', 'completed')->get(['id', 'amount', 'payment_method', 'created_at', 'payment_date']);
        $refunds = $refundQuery->get(['id', 'amount', 'payment_method', 'created_at', 'refund_date']);

        $cashCollection = round((float) $kpiCompletedPayments->filter(fn($p) => strtolower((string) $p->payment_method) === 'cash')->sum('amount'), 2);
        $onlineCollection = round((float) $kpiCompletedPayments->filter(fn($p) => strtolower((string) $p->payment_method) !== 'cash')->sum('amount'), 2);
        $grossCollection = round($cashCollection + $onlineCollection, 2);
        $totalRefunds = round((float) $refunds->sum('amount'), 2);
        $netCollection = max(0.0, round($grossCollection - $totalRefunds, 2));

        // Build Collection Trend Chart (Daily buckets in Lab Timezone)
        $dailyBuckets = [];
        foreach ($kpiCompletedPayments as $p) {
            $dayKey = $p->created_at ? $p->created_at->copy()->timezone($tz)->toDateString() : ($p->payment_date?->toDateString() ?? '');
            if ($dayKey === '') {
                continue;
            }
            if (!isset($dailyBuckets[$dayKey])) {
                $dailyBuckets[$dayKey] = ['gross' => 0.0, 'refunds' => 0.0];
            }
            $dailyBuckets[$dayKey]['gross'] += (float) $p->amount;
        }
        foreach ($refunds as $r) {
            $dayKey = $r->created_at ? $r->created_at->copy()->timezone($tz)->toDateString() : ($r->refund_date?->toDateString() ?? '');
            if ($dayKey === '') {
                continue;
            }
            if (!isset($dailyBuckets[$dayKey])) {
                $dailyBuckets[$dayKey] = ['gross' => 0.0, 'refunds' => 0.0];
            }
            $dailyBuckets[$dayKey]['refunds'] += (float) $r->amount;
        }
        ksort($dailyBuckets);

        $trendLabels = [];
        $trendGross = [];
        $trendRefunds = [];
        $trendNet = [];
        foreach ($dailyBuckets as $dayKey => $vals) {
            $trendLabels[] = Carbon::parse($dayKey, $tz)->format('d M');
            $g = round($vals['gross'], 2);
            $rf = round($vals['refunds'], 2);
            $trendGross[] = $g;
            $trendRefunds[] = $rf;
            $trendNet[] = max(0.0, round($g - $rf, 2));
        }

        // Apply transaction_status filter to table query
        if ($txStatus !== 'all') {
            $paymentQuery->where('status', $txStatus);
        }

        // Sorting
        $sortBy = $filters['sort_by'] ?? 'created_at';
        if (!in_array($sortBy, ['created_at', 'amount', 'payment_method', 'status'], true)) {
            $sortBy = 'created_at';
        }
        $sortDir = strtolower((string) ($filters['sort_dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $paymentQuery->orderBy('payments.' . $sortBy, $sortDir);

        $perPage = isset($filters['per_page']) ? (int) $filters['per_page'] : null;
        if ($perPage !== null) {
            if (!in_array($perPage, [15, 25, 50, 100], true)) {
                $perPage = 15;
            }
            $payments = $paymentQuery->paginate($perPage)->withQueryString();
        } else {
            $payments = $paymentQuery->get();
        }

        // Pending Balance of Invoices (kept strictly separate from payment collections, excluding cancelled orders)
        $invoiceQuery = Invoice::query()
            ->where(function (Builder $q) {
                $q->whereDoesntHave('labOrder')
                    ->orWhereHas('labOrder', fn(Builder $ordQ) => $ordQ->where('status', '!=', 'cancelled'));
            })
            ->filterDateRange($resolvedDate['preset'], $dateFromInput, $dateToInput, 'invoices.created_at');
        if ($invoiceStatus !== 'all') {
            $invoiceQuery->where('payment_status', $invoiceStatus);
        }
        if ($search !== '') {
            $invoiceQuery->where(function (Builder $q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('patient', fn(Builder $patQ) => $patQ->where('name', 'like', "%{$search}%")->orWhere('patient_id', 'like', "%{$search}%"))
                    ->orWhereHas('labOrder', fn(Builder $ordQ) => $ordQ->where('order_number', 'like', "%{$search}%"));
            });
        }
        $pendingBalance = round((float) $invoiceQuery->sum('amount_due'), 2);

        return [
            'payments' => $payments,
            'totalCollection' => $netCollection,
            'netCollection' => $netCollection,
            'grossCollection' => $grossCollection,
            'cashCollection' => $cashCollection,
            'onlineCollection' => $onlineCollection,
            'totalRefunds' => $totalRefunds,
            'pendingBalance' => $pendingBalance,
            'charts' => [
                'trend' => [
                    'labels' => $trendLabels,
                    'gross' => $trendGross,
                    'refunds' => $trendRefunds,
                    'net' => $trendNet,
                ],
                'breakdown' => [
                    'cash' => $cashCollection,
                    'online' => $onlineCollection,
                ],
            ],
            'dateRange' => $resolvedDate['preset'],
            'dateFromStr' => $resolvedDate['date_from'],
            'dateToStr' => $resolvedDate['date_to'],
            'resolvedDate' => $resolvedDate,
            'method' => $method,
            'status' => $invoiceStatus,
            'transactionStatus' => $txStatus,
            'collectedBy' => $collectedBy,
            'search' => $search,
            'sortBy' => $sortBy,
            'sortDir' => $sortDir,
        ];
    }
}
