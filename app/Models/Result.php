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
        'interpretation',
        'interpretation_conflict',
        'result_format_mode',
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
            'interpretation_conflict' => 'boolean',
            'result_format_mode' => 'string',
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
            $unit = $this->parameter?->unit ?: ($this->parameter?->parameterTest?->unit ?: $this->unit);
        } else {
            $unit = $this->orderTest?->test?->unit ?: $this->unit;
        }

        return ($unit !== null && $unit !== '') ? $unit : null;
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

    public function getNormalRangeAttribute($value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        // Clean UTF-8 mojibake (e.g. double-encoded 'â€“' representing en dash '–')
        if (str_contains($value, 'â€“') || str_contains($value, "\xC3\xA2\xE2\x82\xAC\xE2\x80\x9C")) {
            $converted = @mb_convert_encoding($value, 'Windows-1252', 'UTF-8');
            if ($converted && mb_check_encoding($converted, 'UTF-8')) {
                return $converted;
            }
            return str_replace(['â€“', "\xC3\xA2\xE2\x82\xAC\xE2\x80\x9C"], '–', $value);
        }

        return $value;
    }

    public function getResultTypeAttribute(): string
    {
        if ($this->test_parameter_id) {
            return $this->parameter->result_type ?? 'numeric';
        }
        return $this->orderTest->test->result_type ?? 'numeric';
    }

    public function getConfiguredRangesAttribute()
    {
        if ($this->test_parameter_id && $this->parameter) {
            return $this->parameter->ranges;
        }

        if ($this->orderTest && $this->orderTest->test) {
            return $this->orderTest->test->referenceRanges;
        }

        return collect();
    }

    public function matchingRange($gender, $age)
    {
        $gender = strtolower(trim($gender ?: 'all'));
        $age = ($age !== null && $age !== '') ? (int)$age : null;

        // Fast path: filter eager-loaded referenceRanges in memory to avoid N+1 queries
        $loadedRanges = null;
        if ($this->test_parameter_id && $this->relationLoaded('parameter') && $this->parameter) {
            if ($this->parameter->parameter_test_id) {
                if ($this->parameter->relationLoaded('parameterTest') && $this->parameter->parameterTest?->relationLoaded('referenceRanges')) {
                    $loadedRanges = $this->parameter->parameterTest->referenceRanges;
                }
            } elseif ($this->parameter->relationLoaded('referenceRanges')) {
                $loadedRanges = $this->parameter->referenceRanges;
            }
        } elseif (!$this->test_parameter_id && $this->relationLoaded('orderTest') && $this->orderTest?->relationLoaded('test') && $this->orderTest->test?->relationLoaded('referenceRanges')) {
            $loadedRanges = $this->orderTest->test->referenceRanges;
        }

        if ($loadedRanges !== null) {
            return $loadedRanges
                ->filter(function ($r) use ($gender, $age) {
                    $rg = strtolower(trim($r->gender ?: 'all'));
                    if ($gender !== 'all') {
                        if ($rg !== $gender && $rg !== 'all') {
                            return false;
                        }
                    } elseif ($rg !== 'all') {
                        return false;
                    }

                    if ($age !== null) {
                        if ($r->age_min !== null && $age < (int) $r->age_min) {
                            return false;
                        }
                        if ($r->age_max !== null && $age > (int) $r->age_max) {
                            return false;
                        }
                    } elseif ($r->age_min !== null || $r->age_max !== null) {
                        return false;
                    }

                    return true;
                })
                ->sort(function ($a, $b) use ($gender) {
                    $gA = strtolower(trim($a->gender ?: 'all')) === $gender ? 2 : 1;
                    $gB = strtolower(trim($b->gender ?: 'all')) === $gender ? 2 : 1;
                    if ($gA !== $gB) {
                        return $gB <=> $gA;
                    }

                    $aA = ($a->age_min !== null && $a->age_max !== null) ? 3 : (($a->age_min !== null || $a->age_max !== null) ? 2 : 1);
                    $aB = ($b->age_min !== null && $b->age_max !== null) ? 3 : (($b->age_min !== null || $b->age_max !== null) ? 2 : 1);
                    if ($aA !== $aB) {
                        return $aB <=> $aA;
                    }

                    $spanA = ($a->age_min !== null && $a->age_max !== null) ? ((int) $a->age_max - (int) $a->age_min) : 9999;
                    $spanB = ($b->age_min !== null && $b->age_max !== null) ? ((int) $b->age_max - (int) $b->age_min) : 9999;
                    if ($spanA !== $spanB) {
                        return $spanA <=> $spanB;
                    }

                    return ($a->id ?? 0) <=> ($b->id ?? 0);
                })
                ->first();
        }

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

    /**
     * Get active predefined options configured for this result's parameter or test.
     */
    public function getPredefinedOptions()
    {
        if ($this->test_parameter_id && $this->parameter) {
            if ($this->parameter->has_predefined_options) {
                return $this->parameter->getActiveOptions();
            }
            return collect();
        }

        if ($this->orderTest && $this->orderTest->test && $this->orderTest->test->has_predefined_options) {
            return $this->orderTest->test->activeResultOptions;
        }

        return collect();
    }

    /**
     * Check whether this result's parameter or test allows custom free-text fallback.
     */
    public function allowsCustomText(): bool
    {
        if ($this->test_parameter_id && $this->parameter) {
            return (bool) $this->parameter->allow_custom_text;
        }
        if ($this->orderTest && $this->orderTest->test) {
            return (bool) $this->orderTest->test->allow_custom_text;
        }
        return true;
    }

    /**
     * Determine if this result is automatically abnormal based on authoritative result value and applicable reference range.
     */
    public function isAutomaticAbnormal(?string $gender = null, ?int $age = null): bool
    {
        if ($this->value === null || $this->value === '') {
            return false;
        }

        if ($gender === null || $age === null) {
            $patient = $this->orderTest?->labOrder?->patient;
            if ($patient) {
                $gender = $gender ?? ($patient->gender ?: 'all');
                if ($age === null) {
                    if (method_exists($patient, 'getAgeDetailOn')) {
                        $orderDate = $this->orderTest?->labOrder?->created_at ?? now();
                        $ageDetail = $patient->getAgeDetailOn($orderDate);
                        $age = $ageDetail['years'] ?? 0;
                    } elseif (isset($patient->age)) {
                        $age = (int)$patient->age;
                    } else {
                        $age = 0;
                    }
                }
            } else {
                $gender = $gender ?? 'all';
                $age = $age ?? 0;
            }
        }

        $range = $this->matchingRange($gender, $age);

        if (!$range) {
            return in_array($this->flag ?? 'normal', ['low', 'high', 'critical_low', 'critical_high', 'abnormal'], true);
        }

        // Text / categorical reference range check
        if ($range->reference_type === 'text') {
            if (!empty($range->text_reference)) {
                return strcasecmp(trim((string)$this->value), trim($range->text_reference)) !== 0;
            }
            return false;
        }

        if (!is_numeric($this->value)) {
            return false;
        }

        $val = floatval($this->value);

        if ($range->critical_low !== null && $val <= floatval($range->critical_low)) {
            return true;
        }
        if ($range->critical_high !== null && $val >= floatval($range->critical_high)) {
            return true;
        }

        $refType = $range->reference_type ?: 'between';
        if ($refType === 'interpretation') {
            $eval = \App\Services\InterpretationService::evaluateForResult($this, $this->value, $gender, $age);
            if ($eval['matched'] && !empty($eval['flag'])) {
                return in_array($eval['flag'], ['low', 'high', 'critical_low', 'critical_high', 'abnormal'], true);
            }
            return false;
        } elseif ($refType === 'less_than') {
            return $range->normal_max !== null && $val >= floatval($range->normal_max);
        } elseif ($refType === 'less_than_equal') {
            return $range->normal_max !== null && $val > floatval($range->normal_max);
        } elseif ($refType === 'greater_than') {
            return $range->normal_min !== null && $val <= floatval($range->normal_min);
        } elseif ($refType === 'greater_than_equal') {
            return $range->normal_min !== null && $val < floatval($range->normal_min);
        } elseif ($refType === 'between') {
            if ($range->normal_min !== null && $val < floatval($range->normal_min)) {
                return true;
            }
            if ($range->normal_max !== null && $val > floatval($range->normal_max)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Calculate effective bold formatting decision:
     * force_bold -> bold (true)
     * force_regular -> regular (false)
     * auto -> bold only when global setting enabled AND result is abnormal according to applicable reference range
     */
    public function isEffectivelyBold(?bool $globalSettingEnabled = null, ?string $gender = null, ?int $age = null): bool
    {
        $mode = $this->result_format_mode ?: 'auto';

        if ($mode === 'force_bold') {
            return true;
        }

        if ($mode === 'force_regular') {
            return false;
        }

        $setting = $globalSettingEnabled ?? (\App\Models\Setting::get('report_bold_abnormal', '1') == '1');
        if (!$setting) {
            return false;
        }

        return $this->isAutomaticAbnormal($gender, $age);
    }
}
