<?php

namespace App\Services;

use App\Models\DocumentSequence;
use App\Models\Referral;
use App\Models\ReferralPartner;
use App\Models\ReferralSettlement;
use App\Models\ReferralSettlementItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ReferralSettlementService
{
    /**
     * Atomically execute a FIFO settlement payout for a referral partner.
     *
     * @throws InvalidArgumentException
     */
    public static function settlePartner(
        ReferralPartner $partner,
        float $amount,
        string $paymentMethod = 'cash',
        ?string $referenceNumber = null,
        ?string $notes = null,
        ?int $userId = null,
        ?string $settlementDate = null
    ): ReferralSettlement {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Settlement amount must be greater than zero.');
        }

        $paymentMethod = strtolower(trim($paymentMethod)) ?: 'cash';
        $settlementDate = $settlementDate ?: Carbon::now(PaymentService::getTimezone())->toDateString();

        return DB::transaction(function () use (
            $partner,
            $amount,
            $paymentMethod,
            $referenceNumber,
            $notes,
            $userId,
            $settlementDate
        ) {
            // 1. Lock and fetch eligible unpaid/partially-settled referrals in FIFO order (oldest first)
            $eligibleReferrals = Referral::where('partner_id', $partner->id)
                ->whereIn('settlement_status', ['pending', 'partially_settled'])
                ->orderBy('created_at', 'asc')
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->get();

            // 2. Compute total payable balance currently outstanding
            $totalPayable = 0.0;
            $unpaidBalances = [];
            foreach ($eligibleReferrals as $ref) {
                $unpaid = $ref->remaining_amount;
                if ($unpaid > 0) {
                    $totalPayable += $unpaid;
                    $unpaidBalances[$ref->id] = $unpaid;
                }
            }

            // Rounding safe comparison (2 decimal places)
            $totalPayableRounded = round($totalPayable, 2);
            $amountRounded = round($amount, 2);

            if ($amountRounded > $totalPayableRounded) {
                throw new InvalidArgumentException(
                    'Payout amount (₹' . number_format($amount, 2) . ') cannot exceed total outstanding payable commission (₹' . number_format($totalPayable, 2) . ').'
                );
            }

            // 3. Generate sequential settlement number (SET-YYYY-000001)
            $settlementNumber = DocumentSequence::generateNext('settlement', 'SET');

            // 4. Create the parent settlement record (status = posted)
            $settlement = ReferralSettlement::create([
                'settlement_number' => $settlementNumber,
                'partner_id' => $partner->id,
                'amount' => $amount,
                'status' => 'posted',
                'settlement_date' => $settlementDate,
                'payment_method' => $paymentMethod,
                'reference_number' => $referenceNumber,
                'notes' => $notes,
                'created_by' => $userId,
            ]);

            // 5. FIFO Allocation loop
            $remainingDisbursement = $amount;
            foreach ($eligibleReferrals as $ref) {
                if ($remainingDisbursement <= 0.0001) {
                    break;
                }

                $unpaid = $unpaidBalances[$ref->id] ?? 0.0;
                if ($unpaid <= 0.0001) {
                    continue;
                }

                $allocation = min($remainingDisbursement, $unpaid);
                $allocation = round($allocation, 2);

                // Create itemized allocation ledger record
                ReferralSettlementItem::create([
                    'referral_settlement_id' => $settlement->id,
                    'referral_id' => $ref->id,
                    'allocated_amount' => $allocation,
                ]);

                $remainingDisbursement = round($remainingDisbursement - $allocation, 2);

                // Synchronize referral status
                $ref->recalculateStatus();
            }

            return $settlement;
        });
    }

    /**
     * Atomically void a posted settlement and restore referral balances.
     *
     * @throws InvalidArgumentException
     */
    public static function voidSettlement(
        ReferralSettlement $settlement,
        string $reason,
        int $userId
    ): ReferralSettlement {
        if ($settlement->status === 'voided') {
            throw new InvalidArgumentException('Settlement #' . $settlement->settlement_number . ' is already voided.');
        }

        return DB::transaction(function () use ($settlement, $reason, $userId) {
            // Lock affected referrals
            $referralIds = $settlement->items()->pluck('referral_id')->toArray();
            $referrals = Referral::whereIn('id', $referralIds)->lockForUpdate()->get();

            // Mark settlement as voided
            $settlement->update([
                'status' => 'voided',
                'voided_by' => $userId,
                'voided_at' => Carbon::now(PaymentService::getTimezone()),
                'void_reason' => $reason,
            ]);

            // Re-evaluate affected referrals status
            foreach ($referrals as $ref) {
                $ref->recalculateStatus();
            }

            return $settlement;
        });
    }

    /**
     * Get authoritative financial summary for a partner.
     */
    public static function getPartnerLedgerSummary(ReferralPartner $partner): array
    {
        $totalAccrued = (float) Referral::where('partner_id', $partner->id)
            ->where('settlement_status', '!=', 'cancelled')
            ->sum('commission_amount');

        $totalSettled = (float) ReferralSettlement::where('partner_id', $partner->id)
            ->where('status', 'posted')
            ->sum('amount');

        $outstandingDue = max(0, $totalAccrued - $totalSettled);

        return [
            'totalAccrued' => $totalAccrued,
            'totalSettled' => $totalSettled,
            'outstandingDue' => $outstandingDue,
        ];
    }

    /**
     * Read-only diagnostic tool to audit and verify partner ledger integrity.
     */
    public static function auditPartnerLedger(ReferralPartner $partner): array
    {
        $summary = self::getPartnerLedgerSummary($partner);
        
        $totalAllocatedOnItems = (float) ReferralSettlementItem::whereHas('settlement', function ($q) use ($partner) {
            $q->where('partner_id', $partner->id)->where('status', 'posted');
        })->sum('allocated_amount');

        $isReconciled = (abs($summary['totalSettled'] - $totalAllocatedOnItems) < 0.01);

        return [
            'partnerId' => $partner->partner_id,
            'partnerName' => $partner->name,
            'totalAccrued' => $summary['totalAccrued'],
            'totalSettled' => $summary['totalSettled'],
            'totalAllocatedOnItems' => $totalAllocatedOnItems,
            'outstandingDue' => $summary['outstandingDue'],
            'isReconciled' => $isReconciled,
        ];
    }
}
