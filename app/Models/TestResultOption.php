<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TestResultOption extends Model
{
    use HasFactory;

    protected $fillable = [
        'test_id',
        'test_parameter_id',
        'result_option',
        'option_label',
        'option_value',
        'sort_order',
        'is_active',
    ];

    protected $appends = [
        'result_option',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Get the single unified Result Option attribute.
     */
    public function getResultOptionAttribute(): string
    {
        return (string)($this->attributes['option_label'] ?? $this->attributes['option_value'] ?? '');
    }

    /**
     * Set the single unified Result Option attribute.
     */
    public function setResultOptionAttribute($value): void
    {
        $val = trim((string)$value);
        $this->attributes['option_label'] = $val;
        $this->attributes['option_value'] = $val;
    }

    /**
     * Scope active options.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope ordered options.
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order', 'asc')->orderBy('id', 'asc');
    }

    /**
     * Parent test for single tests.
     */
    public function test(): BelongsTo
    {
        return $this->belongsTo(Test::class);
    }

    /**
     * Parent parameter for profile tests.
     */
    public function testParameter(): BelongsTo
    {
        return $this->belongsTo(TestParameter::class, 'test_parameter_id');
    }
}
