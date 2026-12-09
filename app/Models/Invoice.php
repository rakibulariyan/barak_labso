<?php

namespace App\Models;

use App\Models\Concerns\HasDateRangeScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasDateRangeScope;
    protected static function booted(): void
    {
        static::addGlobalScope('collection_centre_access', function ($query) {
            if (\App\Services\CollectionCentreAccess::isCcUser()) {
                $query->whereHas('labOrder', fn($orders) => $orders->where('collection_centre_id', \App\Services\CollectionCentreAccess::id()));
            }
        });
    }
    protected $fillable = [
        'invoice_number',
        'lab_order_id',
        'patient_id',
        'subtotal',
        'discount_amount',
        'discount_type',
        'tax_amount',
        'total',
        'payment_status',
        'amount_paid',
        'amount_due',
        'lab_copy_path',
        'patient_copy_path',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'amount_due' => 'decimal:2',
        ];
    }

    public function labOrder(): BelongsTo
    {
        return $this->belongsTo(LabOrder::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withDefault([
            'name' => 'Unknown Patient',
            'gender' => 'other',
            'patient_id' => 'N/A',
        ]);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function completedPayments(): HasMany
    {
        return $this->hasMany(Payment::class)->where('status', 'completed');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function discountLogs(): HasMany
    {
        return $this->hasMany(DiscountLog::class)->latest();
    }

    public function getCalculatedPaidAmountAttribute(): float
    {
        $paid = round((float) $this->completedPayments()->sum('amount'), 2);
        $refunded = round((float) $this->refunds()->sum('amount'), 2);
        return max(0.0, round($paid - $refunded, 2));
    }

    public function getCalculatedDueAmountAttribute(): float
    {
        return max(0.0, round((float) $this->total - $this->calculated_paid_amount, 2));
    }

    public function getCalculatedStatusAttribute(): string
    {
        $paid = $this->calculated_paid_amount;
        $total = max(0.0, round((float) $this->total, 2));

        if ($this->calculated_due_amount <= 0.0 && ($paid > 0.0 || $total <= 0.0)) {
            return 'paid';
        } elseif ($paid > 0.0) {
            return 'partial';
        }
        return 'pending';
    }
}
