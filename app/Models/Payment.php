<?php

namespace App\Models;

use App\Models\Concerns\HasDateRangeScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasDateRangeScope;
    protected static function booted(): void
    {
        static::addGlobalScope('collection_centre_access', function ($query) {
            if (\App\Services\CollectionCentreAccess::isCcUser()) {
                $query->whereHas('invoice.labOrder', fn($orders) => $orders->where('collection_centre_id', \App\Services\CollectionCentreAccess::id()));
            }
        });
    }
    protected $fillable = ['invoice_id', 'amount', 'payment_method', 'status', 'reference_number', 'payment_date', 'notes', 'received_by'];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }
}
