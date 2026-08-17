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
        'comment',
        'entered_by',
        'entered_at',
    ];

    protected function casts(): array
    {
        return [
            'entered_at' => 'datetime',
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

        return $query->where(function($q) use ($gender) {
                $q->where('gender', $gender)->orWhere('gender', 'all');
            })
            ->where(function($q) use ($age) {
                $q->where(function($sq) use ($age) {
                    $sq->where('age_min', '<=', $age)->where('age_max', '>=', $age);
                })->orWhere(function($sq) {
                    $sq->whereNull('age_min')->whereNull('age_max');
                });
            })
            ->first();
    }
}
