<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferenceRange extends Model
{
    protected $fillable = [
        'test_id',
        'test_parameter_id',
        'gender',
        'age_min',
        'age_max',
        'reference_type',
        'normal_min',
        'normal_max',
        'critical_low',
        'critical_high',
        'text_reference',
    ];

    protected function casts(): array
    {
        return [
            'normal_min' => 'decimal:3',
            'normal_max' => 'decimal:3',
            'critical_low' => 'decimal:3',
            'critical_high' => 'decimal:3',
        ];
    }

    public function getFormattedRangeAttribute(): string
    {
        $type = $this->reference_type ?: 'between';

        if ($type === 'less_than') {
            return '< ' . floatval($this->normal_max);
        } elseif ($type === 'less_than_equal') {
            return '≤ ' . floatval($this->normal_max);
        } elseif ($type === 'greater_than') {
            return '> ' . floatval($this->normal_min);
        } elseif ($type === 'greater_than_equal') {
            return '≥ ' . floatval($this->normal_min);
        } elseif ($type === 'text') {
            return $this->text_reference ?? '—';
        } else {
            // between
            if ($this->normal_min !== null && $this->normal_max !== null) {
                return floatval($this->normal_min) . '–' . floatval($this->normal_max);
            }
            return $this->text_reference ?: '—';
        }
    }

    public function parameter(): BelongsTo
    {
        return $this->belongsTo(TestParameter::class, 'test_parameter_id');
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(Test::class, 'test_id');
    }
}
