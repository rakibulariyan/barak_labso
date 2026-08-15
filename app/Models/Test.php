<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Test extends Model
{
    protected $fillable = [
        'test_category_id',
        'department_id',
        'test_code',
        'test_name',
        'sample_type',
        'tat_hours',
        'price',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function prices(): HasMany
    {
        return $this->hasMany(TestPrice::class);
    }

    public function currentPrice(): HasOne
    {
        return $this->hasOne(TestPrice::class)->where('is_current', true);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TestCategory::class, 'test_category_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function parameters(): HasMany
    {
        return $this->hasMany(TestParameter::class)->orderBy('sort_order');
    }

    public function orderTests(): HasMany
    {
        return $this->hasMany(OrderTest::class);
    }
}
