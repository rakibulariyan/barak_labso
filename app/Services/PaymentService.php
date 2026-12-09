<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Setting;
use Carbon\Carbon;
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
            $lockedInvoice = Invoice::where('id', $invoice->id)->lockForUpdate()->first();
            if (!$lockedInvoice) {
                throw new \RuntimeException('Invoice record not found for payment processing.');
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
            if ($amount > $currentNetPaid) {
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
     * Get aggregated collection dashboard metrics and filtered transactions log.
     */
    public static function getCollectionData(array $filters = []): array
    {
        $tz = self::getTimezone();
        $now = Carbon::now($tz);

        $dateRange = $filters['date_range'] ?? 'today';
        $localStart = null;
        $localEnd = null;

        switch ($dateRange) {
            case 'today':
                $localStart = $now->copy()->startOfDay();
                $localEnd = $now->copy()->endOfDay();
                break;
            case 'yesterday':
                $localStart = $now->copy()->subDay()->startOfDay();
                $localEnd = $now->copy()->subDay()->endOfDay();
                break;
            case 'this_week':
                $localStart = $now->copy()->startOfWeek();
                $localEnd = $now->copy()->endOfWeek();
                break;
            case 'this_month':
                $localStart = $now->copy()->startOfMonth();
                $localEnd = $now->copy()->endOfMonth();
                break;
            case 'last_month':
                $localStart = $now->copy()->subMonth()->startOfMonth();
                $localEnd = $now->copy()->subMonth()->endOfMonth();
                break;
            case 'custom':
                if (!empty($filters['date_from'])) {
                    $localStart = Carbon::parse($filters['date_from'], $tz)->startOfDay();
                }
                if (!empty($filters['date_to'])) {
                    $localEnd = Carbon::parse($filters['date_to'], $tz)->endOfDay();
                }
                break;
        }

        $utcStart = $localStart ? $localStart->copy()->utc() : null;
        $utcEnd = $localEnd ? $localEnd->copy()->utc() : null;
        $startDateStr = $localStart ? $localStart->toDateString() : null;
        $endDateStr = $localEnd ? $localEnd->toDateString() : null;

        // 1. Payment Query
        $paymentQuery = Payment::with(['invoice.patient', 'invoice.labOrder', 'receiver'])
            ->completed();

        if ($startDateStr && $endDateStr) {
            $paymentQuery->where(function ($q) use ($startDateStr, $endDateStr, $utcStart, $utcEnd) {
                $q->whereBetween('payment_date', [$startDateStr, $endDateStr])
                  ->orWhereBetween('created_at', [$utcStart, $utcEnd]);
            });
        }

        // 2. Refund Query
        $refundQuery = Refund::query();
        if ($startDateStr && $endDateStr) {
            $refundQuery->where(function ($q) use ($startDateStr, $endDateStr, $utcStart, $utcEnd) {
                $q->whereBetween('refund_date', [$startDateStr, $endDateStr])
                  ->orWhereBetween('created_at', [$utcStart, $utcEnd]);
            });
        }

        // Method Filter
        $method = $filters['payment_method'] ?? 'all';
        if ($method && $method !== 'all') {
            if ($method === 'cash') {
                $paymentQuery->whereRaw('LOWER(payment_method) = ?', ['cash']);
                $refundQuery->whereRaw('LOWER(payment_method) = ?', ['cash']);
            } elseif ($method === 'online') {
                $paymentQuery->whereRaw('LOWER(payment_method) != ?', ['cash']);
                $refundQuery->whereRaw('LOWER(payment_method) != ?', ['cash']);
            } else {
                $paymentQuery->whereRaw('LOWER(payment_method) = ?', [strtolower($method)]);
                $refundQuery->whereRaw('LOWER(payment_method) = ?', [strtolower($method)]);
            }
        }

        // Status Filter (Invoice Payment Status)
        $status = $filters['payment_status'] ?? 'all';
        if ($status && $status !== 'all') {
            $paymentQuery->whereHas('invoice', function ($q) use ($status) {
                $q->where('payment_status', $status);
            });
        }

        // Search Filter
        $search = $filters['search'] ?? null;
        if ($search) {
            $paymentQuery->where(function ($q) use ($search) {
                $q->where('reference_number', 'like', "%{$search}%")
                  ->orWhereHas('invoice', function ($invQ) use ($search) {
                      $invQ->where('invoice_number', 'like', "%{$search}%")
                           ->orWhereHas('patient', function ($patQ) use ($search) {
                               $patQ->where('name', 'like', "%{$search}%")
                                    ->orWhere('patient_id', 'like', "%{$search}%");
                           })
                           ->orWhereHas('labOrder', function ($ordQ) use ($search) {
                               $ordQ->where('order_number', 'like', "%{$search}%");
                           });
                  });
            });
        }

        $payments = $paymentQuery->latest()->get();
        $refunds = $refundQuery->get();

        // Financial KPIs Calculation
        $cashPaymentsSum = (float) $payments->filter(fn($p) => strtolower($p->payment_method) === 'cash')->sum('amount');
        $cashRefundsSum = (float) $refunds->filter(fn($r) => strtolower($r->payment_method) === 'cash')->sum('amount');
        $cashCollection = max(0, $cashPaymentsSum - $cashRefundsSum);

        $onlinePaymentsSum = (float) $payments->filter(fn($p) => strtolower($p->payment_method) !== 'cash')->sum('amount');
        $onlineRefundsSum = (float) $refunds->filter(fn($r) => strtolower($r->payment_method) !== 'cash')->sum('amount');
        $onlineCollection = max(0, $onlinePaymentsSum - $onlineRefundsSum);

        $totalCollection = $cashCollection + $onlineCollection;

        // Pending Balance of Invoices
        $invoiceQuery = Invoice::query();
        if ($startDateStr && $endDateStr) {
            $invoiceQuery->where(function ($q) use ($startDateStr, $endDateStr, $utcStart, $utcEnd) {
                $q->whereBetween(DB::raw('DATE(created_at)'), [$startDateStr, $endDateStr])
                  ->orWhereBetween('created_at', [$utcStart, $utcEnd]);
            });
        }
        if ($status && $status !== 'all') {
            $invoiceQuery->where('payment_status', $status);
        }
        if ($search) {
            $invoiceQuery->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhereHas('patient', function ($patQ) use ($search) {
                      $patQ->where('name', 'like', "%{$search}%")
                           ->orWhere('patient_id', 'like', "%{$search}%");
                  })
                  ->orWhereHas('labOrder', function ($ordQ) use ($search) {
                      $ordQ->where('order_number', 'like', "%{$search}%");
                  });
            });
        }
        $pendingBalance = (float) $invoiceQuery->sum('amount_due');

        return [
            'payments' => $payments,
            'totalCollection' => $totalCollection,
            'cashCollection' => $cashCollection,
            'onlineCollection' => $onlineCollection,
            'pendingBalance' => $pendingBalance,
            'dateRange' => $dateRange,
            'dateFromStr' => $startDateStr ?: '',
            'dateToStr' => $endDateStr ?: '',
            'method' => $method,
            'status' => $status,
            'search' => $search ?: '',
        ];
    }
}
