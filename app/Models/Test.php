<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Test extends Model
{
    protected $fillable = [
        'test_department_id',
        'test_code',
        'test_name',
        'test_type',
        'report_type',
        'result_type',
        'unit',
        'sample_type',
        'tat_hours',
        'price',
        'is_active',
        'has_predefined_options',
        'allow_custom_text',
        'auto_interpretation_enabled',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
            'has_predefined_options' => 'boolean',
            'allow_custom_text' => 'boolean',
            'auto_interpretation_enabled' => 'boolean',
        ];
    }

    public function referenceRanges(): HasMany
    {
        return $this->hasMany(ReferenceRange::class, 'test_id');
    }

    public function prices(): HasMany
    {
        return $this->hasMany(TestPrice::class);
    }

    public function currentPrice(): HasOne
    {
        return $this->hasOne(TestPrice::class)->where('is_current', true);
    }

    public function testDepartment(): BelongsTo
    {
        return $this->belongsTo(TestDepartment::class, 'test_department_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(TestDepartment::class, 'test_department_id');
    }

    public function reportSections(): HasMany
    {
        return $this->hasMany(ReportSection::class)->orderBy('display_order');
    }

    public function matrixColumns(): HasMany
    {
        return $this->hasMany(MatrixColumn::class)->orderBy('display_order');
    }

    public function parameters(): HasMany
    {
        return $this->hasMany(TestParameter::class)->orderBy('sort_order');
    }

    public function orderTests(): HasMany
    {
        return $this->hasMany(OrderTest::class);
    }

    public function calculators(): HasMany
    {
        return $this->hasMany(LabCalculator::class)->orderBy('calculation_priority');
    }

    public function resultOptions(): HasMany
    {
        return $this->hasMany(TestResultOption::class)->orderBy('sort_order')->orderBy('id');
    }

    public function activeResultOptions(): HasMany
    {
        return $this->hasMany(TestResultOption::class)->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }
}
