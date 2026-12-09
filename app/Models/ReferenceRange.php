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
        'age_group_label',
        'age_min',
        'age_max',
        'reference_type',
        'normal_min',
        'min_operator',
        'normal_max',
        'max_operator',
        'critical_low',
        'critical_high',
        'text_reference',
        'interpretation_label',
        'interpretation_flag',
        'sort_order',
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

        if ($type === 'interpretation') {
            return \App\Services\InterpretationService::formatInterval($this);
        } elseif ($type === 'less_than') {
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

    public function getDisplayAgeOrCategoryAttribute(): string
    {
        if (!empty($this->age_group_label)) {
            return $this->age_group_label;
        }

        if ($this->age_min !== null && $this->age_max !== null) {
            return "{$this->age_min}–{$this->age_max} years";
        } elseif ($this->age_min !== null) {
            return "≥ {$this->age_min} years";
        } elseif ($this->age_max !== null) {
            return "≤ {$this->age_max} years";
        }

        return 'All Ages';
    }

    public function getDisplayGenderAttribute(): string
    {
        if ($this->gender === 'all') {
            return 'All';
        }
        return ucfirst($this->gender);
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
