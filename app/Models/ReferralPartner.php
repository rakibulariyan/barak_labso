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

    public function incentiveRules(): HasMany
    {
        return $this->hasMany(IncentiveRule::class, 'partner_id');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class, 'partner_id');
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(ReferralSettlement::class, 'partner_id');
    }
}
