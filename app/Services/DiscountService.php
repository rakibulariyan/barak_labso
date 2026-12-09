<?php

namespace App\Services;

use App\Models\DiscountLog;
use App\Models\Invoice;
use App\Models\LabOrder;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DiscountService
{
    /**
     * Calculate discount amount and grand total with strict validation.
     * Guarantees discount never exceeds subtotal and is never negative.
     *
     * @param float $subtotal Total test charges before discount
     * @param string|null $discountType 'flat' or 'percentage'
     * @param float $discountValue The discount rate (e.g., 50 for 50%) or flat amount (e.g., 300)
     * @return array
     */
    public static function calculate(float $subtotal, ?string $discountType, float $discountValue): array
    {
        $subtotal = max(0, round($subtotal, 2));
        $discountValue = max(0, round($discountValue, 2));
        $discountType = strtolower(trim((string)$discountType)) ?: 'flat';
        if (!in_array($discountType, ['flat', 'percentage'], true)) {
            $discountType = 'flat';
        }

        if ($discountType === 'percentage') {
            // Percent must be between 0 and 100
            $percent = min(100, max(0, $discountValue));
            $calculatedDiscount = round(($subtotal * $percent) / 100, 2);
        } else {
            // Flat amount
            $calculatedDiscount = $discountValue;
        }

        // Financial Integrity: Discount can NEVER exceed subtotal and can NEVER be negative
        $calculatedDiscount = min($calculatedDiscount, $subtotal);
        $calculatedDiscount = max(0, $calculatedDiscount);

        $netAmount = max(0, round($subtotal - $calculatedDiscount, 2));

        return [
            'subtotal' => $subtotal,
            'discount_type' => $discountType,
            'discount_value' => $discountValue,
            'discount_amount' => $calculatedDiscount,
            'net_amount' => $netAmount,
        ];
    }

    /**
     * Atomically apply or modify discount on an existing order and its invoice.
     * Recalculates payable amounts and balances immediately, logs audit records,
     * and optionally handles refunds for overpayment.
     *
     * @param LabOrder $order
     * @param float $discountValue Discount rate (e.g. 50%) or flat amount (e.g. ₹300)
     * @param string $discountType 'flat' or 'percentage'
     * @param string $reason Reason for discount adjustment
     * @param int|null $userId User authorizing the discount change
     * @param bool $issueRefundIfOverpaid Automatically issue refund if previous payments exceed new total
     * @param string $refundMethod Payment method for refund ('cash' or 'online')
     * @param string|null $refundRef Transaction reference for refund
     * @return array
     */
    public static function applyDiscountToOrderAndInvoice(
        LabOrder $order,
        float $discountValue,
        string $discountType,
        string $reason,
        ?int $userId = null,
        bool $issueRefundIfOverpaid = false,
        string $refundMethod = 'cash',
        ?string $refundRef = null
    ): array {
        $userId = $userId ?: (Auth::id() ?: $order->created_by);
        $reason = trim($reason);
        if (empty($reason)) {
            throw new InvalidArgumentException('A reason must be provided when applying or modifying a discount.');
        }

        return DB::transaction(function () use (
            $order,
            $discountValue,
            $discountType,
            $reason,
            $userId,
            $issueRefundIfOverpaid,
            $refundMethod,
            $refundRef
        ) {
            // 1. Lock rows for update
            /** @var LabOrder $lockedOrder */
            $lockedOrder = LabOrder::where('id', $order->id)->lockForUpdate()->firstOrFail();
            if ($lockedOrder->status === 'cancelled') {
                throw new InvalidArgumentException('Cannot apply or modify a discount on a cancelled test request.');
            }
            /** @var Invoice|null $lockedInvoice */
            $lockedInvoice = Invoice::where('lab_order_id', $lockedOrder->id)->lockForUpdate()->first();

            // 2. Calculate current active test subtotal using historical OrderTest prices
            $activeTests = $lockedOrder->orderTests()
                ->where('result_status', '!=', 'cancelled')
                ->get();

            $subtotal = round((float) $activeTests->sum(function ($ot) {
                return (float) $ot->price;
            }), 2);

            if ($subtotal <= 0 && $lockedOrder->orderTests()->exists()) {
                $subtotal = (float) $lockedOrder->orderTests()->sum('price');
            }
            if ($subtotal <= 0 && $lockedInvoice) {
                $subtotal = (float) $lockedInvoice->subtotal;
            }

            // 3. Compute new discount and grand total
            $calc = self::calculate($subtotal, $discountType, $discountValue);
            $newDiscountAmount = $calc['discount_amount'];
            $newNetAmount = $calc['net_amount'];

            // 4. Capture old states for audit logging
            $oldSubtotal = (float) $lockedOrder->total_amount;
            $oldDiscountAmount = (float) $lockedOrder->discount_amount;
            $oldDiscountType = (string) $lockedOrder->discount_type;
            $oldTotal = (float) $lockedOrder->net_amount;
            $oldAmountDue = $lockedInvoice ? (float) $lockedInvoice->amount_due : $oldTotal;

            // 5. Update Lab Order
            $lockedOrder->update([
                'total_amount' => $subtotal,
                'discount_amount' => $newDiscountAmount,
                'discount_type' => $calc['discount_type'],
                'net_amount' => $newNetAmount,
            ]);

            $refundRecord = null;
            $excessPaid = 0.0;

            // 6. Update Invoice & Reconcile Balances
            if ($lockedInvoice) {
                $lockedInvoice->update([
                    'subtotal' => $subtotal,
                    'discount_amount' => $newDiscountAmount,
                    'discount_type' => $calc['discount_type'],
                    'total' => $newNetAmount,
                ]);

                // Initial reconciliation to get authoritative paid amount
                PaymentService::reconcileInvoice($lockedInvoice);
                $netPaid = PaymentService::getNetPaidAmount($lockedInvoice);

                if ($netPaid > $newNetAmount) {
                    $excessPaid = round($netPaid - $newNetAmount, 2);

                    if ($issueRefundIfOverpaid && $excessPaid > 0) {
                        $refundRecord = PaymentService::recordRefund(
                            $lockedInvoice,
                            $excessPaid,
                            'Refund due to discount adjustment: ' . $reason,
                            $refundMethod,
                            $refundRef,
                            $userId
                        );
                    }
                }

                // Final reconciliation after potential refund
                PaymentService::reconcileInvoice($lockedInvoice);
            }

            // 7. Write to dedicated Discount Audit Log
            $log = null;
            if ($lockedInvoice) {
                $log = DiscountLog::create([
                    'invoice_id' => $lockedInvoice->id,
                    'lab_order_id' => $lockedOrder->id,
                    'old_subtotal' => $oldSubtotal,
                    'new_subtotal' => $subtotal,
                    'old_discount_amount' => $oldDiscountAmount,
                    'new_discount_amount' => $newDiscountAmount,
                    'old_discount_type' => $oldDiscountType,
                    'new_discount_type' => $calc['discount_type'],
                    'discount_input_value' => $discountValue,
                    'old_total' => $oldTotal,
                    'new_total' => $newNetAmount,
                    'old_amount_due' => $oldAmountDue,
                    'new_amount_due' => $lockedInvoice->amount_due,
                    'reason' => $reason,
                    'changed_by' => $userId,
                ]);
            }

            // 8. Write to Spatie Activity Log
            $causer = $userId ? User::find($userId) : Auth::user();
            if ($lockedInvoice) {
                activity('billing')
                    ->performedOn($lockedInvoice)
                    ->causedBy($causer)
                    ->withProperties([
                        'order_number' => $lockedOrder->order_number,
                        'invoice_number' => $lockedInvoice->invoice_number,
                        'old_subtotal' => $oldSubtotal,
                        'new_subtotal' => $subtotal,
                        'old_discount' => $oldDiscountAmount,
                        'new_discount' => $newDiscountAmount,
                        'discount_type' => $calc['discount_type'],
                        'discount_value' => $discountValue,
                        'old_total' => $oldTotal,
                        'new_total' => $newNetAmount,
                        'excess_paid' => $excessPaid,
                        'refunded' => $refundRecord ? $refundRecord->amount : 0,
                        'reason' => $reason,
                    ])
                    ->log("Discount updated for {$lockedOrder->order_number} ({$lockedInvoice->invoice_number}) to ₹" . number_format($newDiscountAmount, 2) . " [Reason: {$reason}]");
            }

            return [
                'order' => $lockedOrder->fresh(['invoice.payments', 'invoice.refunds', 'discountLogs']),
                'invoice' => $lockedInvoice ? $lockedInvoice->fresh(['payments', 'refunds', 'discountLogs']) : null,
                'log' => $log,
                'excessPaid' => $excessPaid,
                'refund' => $refundRecord,
            ];
        });
    }
}
