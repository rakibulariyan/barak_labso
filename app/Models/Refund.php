<?php

namespace App\Models;

use App\Models\Concerns\HasDateRangeScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    protected static function booted(): void
    {
        static::addGlobalScope('collection_centre_access', function ($query) {
            if (\App\Services\CollectionCentreAccess::isCcUser()) {
                $query->whereHas('invoice.labOrder', fn($orders) => $orders->where('collection_centre_id', \App\Services\CollectionCentreAccess::id()));
            }
        });
    }
    use HasDateRangeScope;
    protected $fillable = ['invoice_id', 'amount', 'reason', 'payment_method', 'reference_number', 'refund_date', 'processed_by'];

    protected function casts(): array
    {
        return [
            'refund_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function getRefundCodeAttribute(): string
    {
        return 'REF-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function getRefundTypeAttribute(): string
    {
        $completedPaid = round((float) ($this->invoice?->completedPayments?->sum('amount') ?? 0), 2);
        if ($completedPaid > 0 && round((float) $this->amount, 2) >= $completedPaid) {
            return 'full';
        }
        return 'partial';
    }
}
