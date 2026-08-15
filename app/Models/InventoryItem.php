<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    protected $fillable = ['item_code', 'name', 'inventory_category_id', 'unit', 'minimum_stock', 'maximum_stock', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(InventoryCategory::class, 'inventory_category_id');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(InventoryBatch::class);
    }

    public function purchaseItems(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function consumptions(): HasMany
    {
        return $this->hasMany(StockConsumption::class);
    }

    // Get current aggregate stock across all batches
    public function getStockAttribute(): int
    {
        return $this->batches()->sum('quantity');
    }
}
