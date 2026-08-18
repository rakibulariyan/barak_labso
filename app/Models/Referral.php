<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Referral extends Model
{
    protected $fillable = ['lab_order_id', 'partner_id', 'commission_amount', 'settlement_status'];

    protected function casts(): array
    {
        return [
            'commission_amount' => 'decimal:2',
        ];
    }

    public function labOrder(): BelongsTo
    {
        return $this->belongsTo(LabOrder::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(ReferralPartner::class, 'partner_id');
    }

    public function settlementItems(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ReferralSettlementItem::class, 'referral_id');
    }

    public function activeSettlementItems(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ReferralSettlementItem::class, 'referral_id')
            ->whereHas('settlement', function ($q) {
                $q->where('status', 'posted');
            });
    }

    public function settlements(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(ReferralSettlement::class, 'referral_settlement_items', 'referral_id', 'referral_settlement_id')
            ->withPivot('allocated_amount')
            ->withTimestamps();
    }

    /**
     * Authoritative derived settled amount based on active posted allocations.
     */
    public function getSettledAmountAttribute(): float
    {
        return (float) $this->activeSettlementItems()->sum('allocated_amount');
    }

    /**
     * Authoritative derived remaining payable balance.
     */
    public function getRemainingAmountAttribute(): float
    {
        return max(0, (float) $this->commission_amount - $this->settled_amount);
    }

    /**
     * Re-calculate and synchronize status based on active allocations.
     */
    public function recalculateStatus(): string
    {
        if ($this->settlement_status === 'cancelled') {
            return 'cancelled';
        }

        $settled = $this->settled_amount;
        $total = (float) $this->commission_amount;

        if ($settled >= $total && $total > 0) {
            $newStatus = 'settled';
        } elseif ($settled > 0) {
            $newStatus = 'partially_settled';
        } else {
            $newStatus = 'pending';
        }

        if ($this->settlement_status !== $newStatus) {
            $this->update(['settlement_status' => $newStatus]);
        }

        return $newStatus;
    }
}
