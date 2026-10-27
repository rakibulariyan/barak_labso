<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiscountLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_id',
        'lab_order_id',
        'old_subtotal',
        'new_subtotal',
        'old_discount_amount',
        'new_discount_amount',
        'old_discount_type',
        'new_discount_type',
        'discount_input_value',
        'old_total',
        'new_total',
        'old_amount_due',
        'new_amount_due',
        'reason',
        'changed_by',
    ];

    protected $casts = [
        'old_subtotal' => 'decimal:2',
        'new_subtotal' => 'decimal:2',
        'old_discount_amount' => 'decimal:2',
        'new_discount_amount' => 'decimal:2',
        'discount_input_value' => 'decimal:2',
        'old_total' => 'decimal:2',
        'new_total' => 'decimal:2',
        'old_amount_due' => 'decimal:2',
        'new_amount_due' => 'decimal:2',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function labOrder(): BelongsTo
    {
        return $this->belongsTo(LabOrder::class);
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
