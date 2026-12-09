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
        // Directory queries pre-aggregate this value. Keep the relationship sum as
        // the fallback so all existing inventory workflows retain their source of truth.
        if (array_key_exists('available_stock', $this->attributes)) {
            return (int) $this->attributes['available_stock'];
        }

        return (int) $this->batches()->sum('quantity');
    }

    // Alias for current stock
    public function getCurrentStockAttribute(): int
    {
        return $this->stock;
    }

    /**
     * Authoritative check for low stock condition.
     * True when minimum_stock is defined (> 0) and current stock is <= minimum_stock.
     */
    public function getIsLowStockAttribute(): bool
    {
        if ($this->minimum_stock === null || (int) $this->minimum_stock <= 0) {
            return false;
        }

        return $this->stock <= (int) $this->minimum_stock;
    }

    // Backward-compatibility alias
    public function getLowStockAttribute(): bool
    {
        return $this->is_low_stock;
    }
}
