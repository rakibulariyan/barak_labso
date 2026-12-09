<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Report extends Model
{
    protected static function booted(): void
    {
        static::addGlobalScope('collection_centre_access', function ($query) {
            if (\App\Services\CollectionCentreAccess::isCcUser()) {
                $query->whereHas('labOrder', fn($orders) => $orders->where('collection_centre_id', \App\Services\CollectionCentreAccess::id()));
            }
        });
        static::created(function (Report $report) {
            ReportShare::where('lab_order_id', $report->lab_order_id)
                ->where('report_id', '!=', $report->id)
                ->whereNull('revoked_at')
                ->update([
                    'status' => ReportShare::STATUS_REVOKED,
                    'revoked_at' => now(),
                    'revoke_reason' => 'Superseded by report version ' . $report->version,
                ]);
        });

        static::updated(function (Report $report) {
            if ($report->wasChanged('status') && $report->status !== 'released') {
                ReportShare::where('report_id', $report->id)
                    ->whereNull('revoked_at')
                    ->update([
                        'status' => ReportShare::STATUS_REVOKED,
                        'revoked_at' => now(),
                        'revoke_reason' => 'Report status changed to ' . $report->status,
                    ]);
            }
        });
    }
    protected $fillable = [
        'lab_order_id',
        'version',
        'status',
        'file_path',
        'qr_token',
        'verified_by',
        'verified_at',
        'released_by',
        'released_at',
        'pathologist_comment',
    ];

    protected function casts(): array
    {
        return [
            'qr_token' => 'encrypted',
            'verified_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    public function labOrder(): BelongsTo
    {
        return $this->belongsTo(LabOrder::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function releaser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }

    public function shares(): HasMany
    {
        return $this->hasMany(ReportShare::class)->latest();
    }
}
