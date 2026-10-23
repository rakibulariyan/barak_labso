<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class LabCalculator extends Model
{
    protected $fillable = [
        'test_id',
        'target_parameter_id',
        'name',
        'description',
        'formula_expression',
        'display_expression',
        'decimal_precision',
        'rounding_mode',
        'calculation_priority',
        'is_active',
        'version',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'decimal_precision' => 'integer',
            'calculation_priority' => 'integer',
            'is_active' => 'boolean',
            'version' => 'integer',
        ];
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(Test::class, 'test_id');
    }

    public function targetParameter(): BelongsTo
    {
        return $this->belongsTo(TestParameter::class, 'target_parameter_id');
    }

    public function sources(): HasMany
    {
        return $this->hasMany(LabCalculatorSource::class, 'calculator_id');
    }

    public function sourceParameters(): BelongsToMany
    {
        return $this->belongsToMany(TestParameter::class, 'lab_calculator_sources', 'calculator_id', 'source_parameter_id')
                    ->withPivot('parameter_token')
                    ->withTimestamps();
    }

    public function versions(): HasMany
    {
        return $this->hasMany(LabCalculatorVersion::class, 'calculator_id')->orderByDesc('version');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function provenances(): HasMany
    {
        return $this->hasMany(CalculationProvenance::class, 'calculator_id');
    }

    /**
     * Get a human-readable display formula, falling back to display_expression.
     */
    public function getFormattedFormulaAttribute(): string
    {
        return $this->display_expression ?: $this->formula_expression;
    }

    /**
     * Round a numeric value according to this calculator's precision and rounding mode.
     */
    public function applyRounding(float $value): float
    {
        $precision = max(0, min(6, (int) $this->decimal_precision));
        $mode = strtolower($this->rounding_mode ?: 'half_up');

        switch ($mode) {
            case 'half_even':
                return round($value, $precision, PHP_ROUND_HALF_EVEN);
            case 'floor':
                $factor = pow(10, $precision);
                return floor($value * $factor) / $factor;
            case 'ceil':
                $factor = pow(10, $precision);
                return ceil($value * $factor) / $factor;
            case 'half_up':
            default:
                return round($value, $precision, PHP_ROUND_HALF_UP);
        }
    }
}
