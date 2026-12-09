<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TestParameter extends Model
{
    protected $fillable = [
        'test_id',
        'report_section_id',
        'parameter_test_id',
        'section_name',
        'parameter_name',
        'unit',
        'result_type',
        'display_style',
        'sort_order',
        'is_active',
        'has_predefined_options',
        'allow_custom_text',
        'auto_interpretation_enabled',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'has_predefined_options' => 'boolean',
            'allow_custom_text' => 'boolean',
            'auto_interpretation_enabled' => 'boolean',
        ];
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(Test::class, 'test_id');
    }

    public function reportSection(): BelongsTo
    {
        return $this->belongsTo(ReportSection::class, 'report_section_id');
    }

    public function parameterTest(): BelongsTo
    {
        return $this->belongsTo(Test::class, 'parameter_test_id');
    }

    public function referenceRanges(): HasMany
    {
        return $this->hasMany(ReferenceRange::class, 'test_parameter_id');
    }

    public function calculator(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(LabCalculator::class, 'target_parameter_id');
    }

    public function isCalculated(): bool
    {
        return $this->calculator()->where('is_active', true)->exists();
    }

    public function getParameterNameAttribute($value)
    {
        if ($this->parameter_test_id) {
            return $this->parameterTest ? $this->parameterTest->test_name : $value;
        }
        return $value;
    }

    public function getResultTypeAttribute($value)
    {
        if ($this->parameter_test_id) {
            return $this->parameterTest ? $this->parameterTest->result_type : $value;
        }
        return $value;
    }

    public function getUnitAttribute($value)
    {
        if ($this->parameter_test_id) {
            return $this->parameterTest ? $this->parameterTest->unit : $value;
        }
        return $value;
    }

    public function getRangesAttribute()
    {
        if ($this->parameter_test_id) {
            return $this->parameterTest ? $this->parameterTest->referenceRanges : collect();
        }
        return $this->referenceRanges;
    }

    public function resultOptions(): HasMany
    {
        return $this->hasMany(TestResultOption::class, 'test_parameter_id')->orderBy('sort_order')->orderBy('id');
    }

    public function getHasPredefinedOptionsAttribute($value): bool
    {
        if ($this->parameter_test_id && !$value) {
            return (bool) ($this->parameterTest ? $this->parameterTest->has_predefined_options : false);
        }
        return (bool) $value;
    }

    public function getAllowCustomTextAttribute($value): bool
    {
        if ($this->parameter_test_id && $value === null) {
            return (bool) ($this->parameterTest ? $this->parameterTest->allow_custom_text : true);
        }
        return $value === null ? true : (bool) $value;
    }

    /**
     * Get active options for this parameter, falling back to linked test options if available.
     */
    public function getActiveOptions()
    {
        $options = $this->resultOptions()->where('is_active', true)->get();
        if ($options->isNotEmpty()) {
            return $options;
        }
        if ($this->parameter_test_id && $this->parameterTest) {
            return $this->parameterTest->activeResultOptions;
        }
        return collect();
    }
}
