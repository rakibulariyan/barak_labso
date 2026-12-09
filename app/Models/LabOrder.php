<?php

namespace App\Models;

use App\Models\Concerns\HasDateRangeScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LabOrder extends Model
{
    use HasDateRangeScope;
    protected static function booted(): void
    {
        static::addGlobalScope('collection_centre_access', function ($query) {
            if (\App\Services\CollectionCentreAccess::isCcUser()) {
                $query->where($query->getModel()->getTable() . '.collection_centre_id', \App\Services\CollectionCentreAccess::id());
            }
        });
        static::updated(function (LabOrder $order) {
            if ($order->wasChanged('status') && $order->getOriginal('status') === 'released' && $order->status !== 'released') {
                ReportShare::where('lab_order_id', $order->id)
                    ->whereNull('revoked_at')
                    ->update([
                        'status' => ReportShare::STATUS_REVOKED,
                        'revoked_at' => now(),
                        'revoke_reason' => 'Order status changed to ' . $order->status,
                    ]);
            }
        });
    }

    protected $fillable = [
        'order_number',
        'patient_id',
        'referral_partner_id',
        'secondary_referral_partner_id',
        'collection_centre_id',
        'registered_at',
        'sample_collected_at',
        'status',
        'total_amount',
        'discount_amount',
        'discount_type',
        'net_amount',
        'notes',
        'qr_token',
        'qr_token_hash',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'registered_at' => 'datetime',
            'sample_collected_at' => 'datetime',
            'total_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'qr_token' => 'encrypted',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withDefault([
            'name' => 'Unknown Patient',
            'gender' => 'other',
            'patient_id' => 'N/A',
        ]);
    }

    public function referralPartner(): BelongsTo
    {
        return $this->belongsTo(ReferralPartner::class, 'referral_partner_id');
    }

    public function secondaryReferralPartner(): BelongsTo
    {
        return $this->belongsTo(ReferralPartner::class, 'secondary_referral_partner_id');
    }

    public function collectionCentre(): BelongsTo
    {
        return $this->belongsTo(CollectionCentre::class, 'collection_centre_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function orderTests(): HasMany
    {
        return $this->hasMany(OrderTest::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class)->orderByDesc('version');
    }

    public function currentReport(): HasOne
    {
        return $this->hasOne(Report::class)->where('status', 'released')->orderByDesc('version');
    }

    public function shares(): HasMany
    {
        return $this->hasMany(ReportShare::class)->latest();
    }

    public function referral(): HasOne
    {
        return $this->hasOne(Referral::class);
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class);
    }

    public function discountLogs(): HasMany
    {
        return $this->hasMany(DiscountLog::class)->latest();
    }
}
