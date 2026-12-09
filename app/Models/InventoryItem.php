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

        return (int) $this->batches()->usable()->sum('quantity');
    }

    // Alias for current stock
    public function getCurrentStockAttribute(): int
    {
        return $this->stock;
    }

    /**
     * Authoritative check for low stock condition.
     * Positive usable stock strictly below a valid minimum; zero is out of stock.
     */
    public function getIsLowStockAttribute(): bool
    {
        if ($this->minimum_stock === null || (int) $this->minimum_stock <= 0) {
            return false;
        }

        return $this->stock_health['key'] === 'low_stock';
    }

    // Backward-compatibility alias
    public function getLowStockAttribute(): bool
    {
        return $this->is_low_stock;
    }

    /** A display-safe health state for the Items Master. */
    public function getStockHealthAttribute(): array
    {
        $stock = $this->stock;
        $minimum = $this->minimum_stock;
        $maximum = $this->maximum_stock;

        if ($stock === 0) {
            return ['key' => 'out_of_stock', 'label' => 'Out of Stock'];
        }
        if ($minimum === null || $maximum === null || (int) $minimum < 0 || (int) $maximum < 0 || ((int) $maximum > 0 && (int) $maximum < (int) $minimum)) {
            return ['key' => 'configuration_needed', 'label' => 'Check thresholds'];
        }
        if ((int) $minimum > 0 && $stock < (int) $minimum) {
            return ['key' => 'low_stock', 'label' => 'Low Stock'];
        }
        if ((int) $maximum > 0 && $stock > (int) $maximum) {
            return ['key' => 'overstock', 'label' => 'Overstock'];
        }

        return ['key' => 'in_stock', 'label' => 'In Stock'];
    }

    public function getSuggestedReplenishmentAttribute(): ?int
    {
        if ($this->minimum_stock === null || $this->maximum_stock === null || $this->minimum_stock < 0 || $this->maximum_stock < 0 || ($this->maximum_stock > 0 && $this->maximum_stock < $this->minimum_stock)) {
            return null;
        }
        $target = $this->maximum_stock > 0 ? $this->maximum_stock : $this->minimum_stock;

        return $target > 0 ? max(0, $target - $this->stock) : null;
    }
}
