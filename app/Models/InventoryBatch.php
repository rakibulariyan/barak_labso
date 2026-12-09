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
            ->where(fn ($q) => $q->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', today()));
    }

    public static function usableStockQuery()
    {
        return static::usable()->selectRaw('COALESCE(SUM(quantity), 0)')
            ->whereColumn('inventory_item_id', 'inventory_items.id');
    }

    public function expiryStatus(int $nearMonths = 6, int $criticalDays = 30): string
    {
        if ($this->quantity <= 0) {
            return 'Depleted';
        }
        if (! $this->expiry_date) {
            return 'No expiry';
        }
        if ($this->expiry_date->lt(today())) {
            return 'Expired';
        }
        if ($this->expiry_date->lte(today()->addDays($criticalDays))) {
            return 'Critical Expiry';
        }

        return $this->expiry_date->lte(today()->addMonths($nearMonths)) ? 'Near Expiry' : 'Normal';
    }
}
