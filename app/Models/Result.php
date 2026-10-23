<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Result extends Model
{
    protected $fillable = [
        'order_test_id',
        'test_parameter_id',
        'matrix_column_id',
        'value',
        'unit',
        'flag',
        'normal_range',
        'is_calculated',
        'calculation_status',
        'calculator_id',
        'comment',
        'entered_by',
        'entered_at',
    ];

    protected function casts(): array
    {
        return [
            'entered_at' => 'datetime',
            'is_calculated' => 'boolean',
        ];
    }

    public function orderTest(): BelongsTo
    {
        return $this->belongsTo(OrderTest::class);
    }

    public function parameter(): BelongsTo
    {
        return $this->belongsTo(TestParameter::class, 'test_parameter_id');
    }

    public function matrixColumn(): BelongsTo
    {
        return $this->belongsTo(MatrixColumn::class, 'matrix_column_id');
    }

    public function calculator(): BelongsTo
    {
        return $this->belongsTo(LabCalculator::class, 'calculator_id');
    }

    public function provenances(): HasMany
    {
        return $this->hasMany(CalculationProvenance::class, 'result_id')->latest();
    }

    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ResultVersion::class)->orderByDesc('created_at');
    }

    public function getDisplayNameAttribute(): string
    {
        if ($this->test_parameter_id) {
            return $this->parameter->parameter_name ?? '—';
        }
        return $this->orderTest->test->test_name ?? '—';
    }

    public function getDisplayUnitAttribute(): ?string
    {
        if ($this->test_parameter_id) {
            return $this->parameter->unit ?? $this->unit;
        }
        return $this->orderTest->test->unit ?? $this->unit;
    }

    public function getDisplaySectionAttribute(): ?string
    {
        if ($this->test_parameter_id && $this->parameter) {
            if ($this->parameter->reportSection) {
                return $this->parameter->reportSection->name;
            }
            return $this->parameter->section_name ?? '';
        }
        return '';
    }

    public function getResultTypeAttribute(): string
    {
        if ($this->test_parameter_id) {
            return $this->parameter->result_type ?? 'numeric';
        }
        return $this->orderTest->test->result_type ?? 'numeric';
    }

    public function matchingRange($gender, $age)
    {
        $gender = strtolower(trim($gender ?: 'all'));
        $age = ($age !== null && $age !== '') ? (int)$age : null;

        $query = ReferenceRange::query();

        if ($this->test_parameter_id) {
            if ($this->parameter && $this->parameter->parameter_test_id) {
                $query->where('test_id', $this->parameter->parameter_test_id);
            } else {
                $query->where('test_parameter_id', $this->test_parameter_id);
            }
        } else {
            $query->where('test_id', $this->orderTest->test_id);
        }

        // 1. Gender Eligibility Filter
        $query->where(function ($q) use ($gender) {
            if ($gender !== 'all') {
                $q->where('gender', $gender)->orWhere('gender', 'all');
            } else {
                $q->where('gender', 'all');
            }
        });

        // 2. Age Eligibility Filter
        $query->where(function ($q) use ($age) {
            if ($age !== null) {
                $q->where(function ($sq) use ($age) {
                    // Both bounds specified
                    $sq->whereNotNull('age_min')
                       ->whereNotNull('age_max')
                       ->where('age_min', '<=', $age)
                       ->where('age_max', '>=', $age);
                })->orWhere(function ($sq) use ($age) {
                    // Min bound only
                    $sq->whereNotNull('age_min')
                       ->whereNull('age_max')
                       ->where('age_min', '<=', $age);
                })->orWhere(function ($sq) use ($age) {
                    // Max bound only
                    $sq->whereNull('age_min')
                       ->whereNotNull('age_max')
                       ->where('age_max', '>=', $age);
                })->orWhere(function ($sq) {
                    // Unbounded age
                    $sq->whereNull('age_min')
                       ->whereNull('age_max');
                });
            } else {
                // Patient age unknown: match unbounded age rows only
                $q->whereNull('age_min')->whereNull('age_max');
            }
        });

        // 3. Deterministic Specificity Ordering
        // Tier 1: Gender exactness (2 for exact gender, 1 for 'all')
        // Tier 2: Age exactness (3 for both bounds, 2 for single bound, 1 for unbounded)
        // Tier 3: Narrowest age bracket span (smaller span = more specific)
        // Tier 4: Id tie-breaker
        return $query
            ->orderByRaw('CASE WHEN gender = ? THEN 2 ELSE 1 END DESC', [$gender])
            ->orderByRaw('CASE 
                WHEN age_min IS NOT NULL AND age_max IS NOT NULL THEN 3
                WHEN age_min IS NOT NULL OR age_max IS NOT NULL THEN 2
                ELSE 1 
            END DESC')
            ->orderByRaw('CASE 
                WHEN age_min IS NOT NULL AND age_max IS NOT NULL THEN (age_max - age_min)
                ELSE 9999 
            END ASC')
            ->orderBy('id', 'asc')
            ->first();
    }
}
