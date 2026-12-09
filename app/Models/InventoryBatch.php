<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryBatch extends Model
{
    protected $fillable = [
        'inventory_item_id',
        'batch_number',
        'expiry_date',
        'quantity',
        'cost',
        'supplier_id',
        'purchase_date',
        'storage_location',
    ];

    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
            'purchase_date' => 'date',
            'cost' => 'decimal:2',
        ];
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function consumptions(): HasMany
    {
        return $this->hasMany(StockConsumption::class);
    }

    /**
     * Batches that can be issued today.  A batch is still retained after expiry
     * for audit/history purposes, but it must never contribute to usable stock.
     */
    public function scopeUsable($query)
    {
        return $query->where('quantity', '>', 0)
            ->whereDate('expiry_date', '>=', today());
    }
}
