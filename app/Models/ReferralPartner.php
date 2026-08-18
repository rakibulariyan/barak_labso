<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReferralPartner extends Model
{
    protected $fillable = [
        'partner_id',
        'partner_type_id',
        'name',
        'contact_person',
        'mobile',
        'email',
        'address',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(ReferralPartnerType::class, 'partner_type_id');
    }

    public function labOrders(): HasMany
    {
        return $this->hasMany(LabOrder::class, 'referral_partner_id');
    }

    public function secondaryLabOrders(): HasMany
    {
        return $this->hasMany(LabOrder::class, 'secondary_referral_partner_id');
    }

    public function incentiveRules(): HasMany
    {
        return $this->hasMany(IncentiveRule::class, 'partner_id');
    }

    public function activeIncentiveRule(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(IncentiveRule::class, 'partner_id')->where('is_active', true)->latestOfMany();
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class, 'partner_id');
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(ReferralSettlement::class, 'partner_id');
    }

    public function activeSettlements(): HasMany
    {
        return $this->hasMany(ReferralSettlement::class, 'partner_id')->where('status', 'posted');
    }

    /**
     * Human-readable current active commission rate display (e.g. '10%' or '₹100').
     */
    public function getCommissionRateDisplayAttribute(): ?string
    {
        $rule = $this->relationLoaded('activeIncentiveRule')
            ? $this->activeIncentiveRule
            : $this->incentiveRules()->where('is_active', true)->latest('id')->first();

        if ($rule) {
            if ($rule->incentive_type === 'percentage') {
                return rtrim(rtrim(number_format((float)$rule->incentive_value, 2), '0'), '.') . '%';
            } else {
                return '₹' . number_format((float)$rule->incentive_value, 2);
            }
        }

        return null;
    }

    /**
     * Determine if commission tracking/incentive rules are actively configured for this partner.
     */
    public function getHasCommissionConfiguredAttribute(): bool
    {
        if ($this->relationLoaded('incentiveRules')) {
            $hasRules = $this->incentiveRules->where('is_active', true)->isNotEmpty();
        } else {
            $hasRules = $this->incentiveRules()->where('is_active', true)->exists();
        }

        if ($hasRules) {
            return true;
        }

        if ($this->relationLoaded('referrals')) {
            return $this->referrals->where('commission_amount', '>', 0)->isNotEmpty();
        }

        return $this->referrals()->where('commission_amount', '>', 0)->exists();
    }

    /**
     * Unique patients count having non-cancelled lab orders attributed to this partner.
     */
    public function getPatientsReferredCountAttribute(): int
    {
        return (int) LabOrder::where(function ($q) {
            $q->where('referral_partner_id', $this->id)
              ->orWhere('secondary_referral_partner_id', $this->id);
        })
        ->where('status', '!=', 'cancelled')
        ->distinct('patient_id')
        ->count('patient_id');
    }

    /**
     * Total test/order monetary volume attributed to this referral partner.
     */
    public function getTotalTestAmountAttribute(): float
    {
        return (float) LabOrder::where(function ($q) {
            $q->where('referral_partner_id', $this->id)
              ->orWhere('secondary_referral_partner_id', $this->id);
        })
        ->where('status', '!=', 'cancelled')
        ->sum('net_amount');
    }

    /**
     * Authoritative total accrued commission from valid orders.
     */
    public function getTotalAccruedCommissionAttribute(): float
    {
        return (float) $this->referrals()->where('settlement_status', '!=', 'cancelled')->sum('commission_amount');
    }

    /**
     * Authoritative total settled payouts from posted settlements.
     */
    public function getTotalSettledCommissionAttribute(): float
    {
        return (float) $this->activeSettlements()->sum('amount');
    }

    /**
     * Authoritative outstanding payable due.
     */
    public function getTotalOutstandingDueAttribute(): float
    {
        return max(0, $this->total_accrued_commission - $this->total_settled_commission);
    }
}
