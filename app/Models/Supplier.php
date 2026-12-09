<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Supplier extends Model
{
    use SoftDeletes;

    public const CATEGORIES = [
        'Laboratory Reagents',
        'Laboratory Consumables',
        'Laboratory Equipment',
        'Diagnostic Kits',
        'Chemicals',
        'Medical Supplies',
        'General Supplies',
        'Others',
    ];

    protected $fillable = [
        'supplier_code',
        'name',
        'supplier_category',
        'categories',
        'contact_person',
        'mobile',
        'alternate_mobile',
        'email',
        'address',
        'street_address',
        'state',
        'district',
        'city',
        'pin_code',
        'gstin',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'categories' => 'array',
        ];
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(InventoryBatch::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public static function generateNextCode(): string
    {
        return DB::transaction(function () {
            $codes = static::withTrashed()
                ->whereNotNull('supplier_code')
                ->where('supplier_code', 'like', 'SUP-%')
                ->lockForUpdate()
                ->pluck('supplier_code');

            $max = 0;
            foreach ($codes as $code) {
                if (preg_match('/^SUP-(\d+)$/', (string) $code, $m)) {
                    $num = (int) $m[1];
                    if ($num > $max) {
                        $max = $num;
                    }
                }
            }

            $next = $max + 1;
            do {
                $candidate = 'SUP-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
                $next++;
            } while (static::withTrashed()->where('supplier_code', $candidate)->exists());

            return $candidate;
        });
    }

    public function getCategoryListAttribute(): array
    {
        $cats = is_array($this->categories) ? array_values(array_filter($this->categories)) : [];
        if (! empty($cats)) {
            return $cats;
        }

        return $this->supplier_category ? [$this->supplier_category] : [];
    }

    public function getLocationDisplayAttribute(): string
    {
        $parts = array_filter([$this->city, $this->state]);

        return ! empty($parts) ? implode(', ', $parts) : ($this->address ?: '—');
    }
}
