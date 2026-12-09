<?php

namespace App\Services;

use App\Models\ReferenceRange;
use App\Models\Result;
use Illuminate\Support\Collection;

class InterpretationService
{
    public const VALID_MIN_OPERATORS = ['>=', '>'];
    public const VALID_MAX_OPERATORS = ['<=', '<'];
    public const VALID_FLAGS = ['normal', 'low', 'high', 'critical_low', 'critical_high', 'abnormal'];

    /**
     * Format a numeric bound cleanly without trailing zeros.
     */
    public static function formatNumber($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $num = (float) $value;
        // Handle -0.0
        if ($num == 0.0) {
            return '0';
        }

        $formatted = number_format($num, 3, '.', '');
        $formatted = rtrim(rtrim($formatted, '0'), '.');

        return $formatted;
    }

    /**
     * Format an interpretation range row into compact plain text.
     * Example: "≥4 to <6: Excellent", "<4: Low", "≥14: Action Suggested"
     */
    public static function formatInterval($row): string
    {
        $min = is_array($row) ? ($row['normal_min'] ?? null) : $row->normal_min;
        $max = is_array($row) ? ($row['normal_max'] ?? null) : $row->normal_max;
        $minOp = is_array($row) ? ($row['min_operator'] ?? '>=') : ($row->min_operator ?: '>=');
        $maxOp = is_array($row) ? ($row['max_operator'] ?? '<=') : ($row->max_operator ?: '<=');
        $label = trim((string) (is_array($row) ? ($row['interpretation_label'] ?? '') : ($row->interpretation_label ?? '')));

        $hasMin = $min !== null && $min !== '';
        $hasMax = $max !== null && $max !== '';

        $minSymbol = $minOp === '>' ? '>' : '≥';
        $maxSymbol = $maxOp === '<' ? '<' : '≤';

        $intervalPart = '';
        if ($hasMin && $hasMax) {
            $intervalPart = $minSymbol . self::formatNumber($min) . ' to ' . $maxSymbol . self::formatNumber($max);
        } elseif ($hasMin) {
            $intervalPart = $minSymbol . self::formatNumber($min);
        } elseif ($hasMax) {
            $intervalPart = $maxSymbol . self::formatNumber($max);
        } else {
            $intervalPart = 'Any';
        }

        return $label !== '' ? "{$intervalPart}: {$label}" : $intervalPart;
    }

    /**
     * Normalize a row array for interval math.
     */
    protected static function normalizeInterval(array $row): array
    {
        $hasMin = isset($row['normal_min']) && $row['normal_min'] !== '' && $row['normal_min'] !== null;
        $hasMax = isset($row['normal_max']) && $row['normal_max'] !== '' && $row['normal_max'] !== null;

        return [
            'min' => $hasMin ? (float) $row['normal_min'] : null,
            'min_op' => $hasMin ? (($row['min_operator'] ?? '>=') === '>' ? '>' : '>=') : null,
            'max' => $hasMax ? (float) $row['normal_max'] : null,
            'max_op' => $hasMax ? (($row['max_operator'] ?? '<=') === '<' ? '<' : '<=') : null,
            'label' => trim((string) ($row['interpretation_label'] ?? '')),
            'flag' => isset($row['interpretation_flag']) && $row['interpretation_flag'] !== '' ? $row['interpretation_flag'] : null,
        ];
    }

    /**
     * Determine whether two numeric intervals overlap (share at least one real number).
     */
    public static function intervalsOverlap(array $rowA, array $rowB): bool
    {
        $a = self::normalizeInterval($rowA);
        $b = self::normalizeInterval($rowB);

        // Effective lower bound of intersection: max(a.min, b.min)
        $lVal = null;
        $lInc = true;
        if ($a['min'] !== null && $b['min'] !== null) {
            if ($a['min'] > $b['min']) {
                $lVal = $a['min'];
                $lInc = ($a['min_op'] === '>=');
            } elseif ($b['min'] > $a['min']) {
                $lVal = $b['min'];
                $lInc = ($b['min_op'] === '>=');
            } else {
                $lVal = $a['min'];
                $lInc = ($a['min_op'] === '>=') && ($b['min_op'] === '>=');
            }
        } elseif ($a['min'] !== null) {
            $lVal = $a['min'];
            $lInc = ($a['min_op'] === '>=');
        } elseif ($b['min'] !== null) {
            $lVal = $b['min'];
            $lInc = ($b['min_op'] === '>=');
        }

        // Effective upper bound of intersection: min(a.max, b.max)
        $uVal = null;
        $uInc = true;
        if ($a['max'] !== null && $b['max'] !== null) {
            if ($a['max'] < $b['max']) {
                $uVal = $a['max'];
                $uInc = ($a['max_op'] === '<=');
            } elseif ($b['max'] < $a['max']) {
                $uVal = $b['max'];
                $uInc = ($b['max_op'] === '<=');
            } else {
                $uVal = $a['max'];
                $uInc = ($a['max_op'] === '<=') && ($b['max_op'] === '<=');
            }
        } elseif ($a['max'] !== null) {
            $uVal = $a['max'];
            $uInc = ($a['max_op'] === '<=');
        } elseif ($b['max'] !== null) {
            $uVal = $b['max'];
            $uInc = ($b['max_op'] === '<=');
        }

        if ($lVal === null || $uVal === null) {
            return true;
        }

        if ($lVal < $uVal) {
            return true;
        }

        if ($lVal == $uVal) {
            return $lInc && $uInc;
        }

        return false;
    }

    /**
     * Validate a list of interpretation interval rows for boundary errors, overlaps, duplicates, and gaps.
     *
     * @return array{errors: string[], warnings: string[]}
     */
    public static function validateIntervals(array $rows): array
    {
        $errors = [];
        $warnings = [];

        if (empty($rows)) {
            $errors[] = 'At least one interpretation range row is required.';
            return ['errors' => $errors, 'warnings' => $warnings];
        }

        $normalized = [];

        foreach ($rows as $idx => $row) {
            $rowNum = $idx + 1;
            $hasMin = isset($row['normal_min']) && $row['normal_min'] !== '' && $row['normal_min'] !== null;
            $hasMax = isset($row['normal_max']) && $row['normal_max'] !== '' && $row['normal_max'] !== null;
            $label = trim((string) ($row['interpretation_label'] ?? ''));

            if ($label === '') {
                $errors[] = "Row #{$rowNum}: Interpretation label is required.";
            }

            if (!$hasMin && !$hasMax) {
                $errors[] = "Row #{$rowNum}: Specify at least a minimum value or a maximum value.";
                continue;
            }

            if ($hasMin && !is_numeric($row['normal_min'])) {
                $errors[] = "Row #{$rowNum}: Minimum value must be numeric.";
                continue;
            }
            if ($hasMax && !is_numeric($row['normal_max'])) {
                $errors[] = "Row #{$rowNum}: Maximum value must be numeric.";
                continue;
            }

            $minOp = $row['min_operator'] ?? '>=';
            $maxOp = $row['max_operator'] ?? '<=';
            if ($hasMin && !in_array($minOp, self::VALID_MIN_OPERATORS, true)) {
                $errors[] = "Row #{$rowNum}: Invalid minimum boundary operator.";
            }
            if ($hasMax && !in_array($maxOp, self::VALID_MAX_OPERATORS, true)) {
                $errors[] = "Row #{$rowNum}: Invalid maximum boundary operator.";
            }

            $flag = $row['interpretation_flag'] ?? null;
            if ($flag !== null && $flag !== '' && !in_array($flag, self::VALID_FLAGS, true)) {
                $errors[] = "Row #{$rowNum}: Invalid optional clinical flag.";
            }

            $norm = self::normalizeInterval($row);
            if ($norm['min'] !== null && $norm['max'] !== null) {
                if ($norm['min'] > $norm['max']) {
                    $errors[] = "Row #{$rowNum} ({$label}): Minimum value cannot exceed maximum value.";
                } elseif ($norm['min'] == $norm['max'] && !($norm['min_op'] === '>=' && $norm['max_op'] === '<=')) {
                    $errors[] = "Row #{$rowNum} ({$label}): Equal min and max bounds require ≥ and ≤ operators; otherwise the interval is empty.";
                }
            }

            $norm['_row_num'] = $rowNum;
            $norm['_formatted'] = self::formatInterval($row);
            $normalized[] = $norm;
        }

        if (!empty($errors)) {
            return ['errors' => $errors, 'warnings' => $warnings];
        }

        // Check pairwise overlaps and duplicates
        $count = count($normalized);
        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $a = $normalized[$i];
                $b = $normalized[$j];

                if (
                    $a['min'] === $b['min'] && $a['min_op'] === $b['min_op'] &&
                    $a['max'] === $b['max'] && $a['max_op'] === $b['max_op']
                ) {
                    $errors[] = "Duplicate interval detected between Row #{$a['_row_num']} ({$a['_formatted']}) and Row #{$b['_row_num']} ({$b['_formatted']}).";
                    continue;
                }

                if (self::intervalsOverlap($rows[$i], $rows[$j])) {
                    $errors[] = "Overlapping intervals detected between Row #{$a['_row_num']} ({$a['_formatted']}) and Row #{$b['_row_num']} ({$b['_formatted']}).";
                }
            }
        }

        // Sort intervals by lower bound to detect uncovered gaps
        if (empty($errors)) {
            $sorted = $normalized;
            usort($sorted, function ($a, $b) {
                if ($a['min'] === null && $b['min'] === null) {
                    return 0;
                }
                if ($a['min'] === null) {
                    return -1;
                }
                if ($b['min'] === null) {
                    return 1;
                }
                if ($a['min'] == $b['min']) {
                    return ($a['min_op'] === '>=' ? 0 : 1) <=> ($b['min_op'] === '>=' ? 0 : 1);
                }
                return $a['min'] <=> $b['min'];
            });

            $first = $sorted[0];
            if ($first['min'] !== null) {
                $boundStr = ($first['min_op'] === '>=' ? '< ' : '≤ ') . self::formatNumber($first['min']);
                $warnings[] = "Uncovered lower interval: values {$boundStr} have no interpretation.";
            }

            for ($i = 0; $i < count($sorted) - 1; $i++) {
                $curr = $sorted[$i];
                $next = $sorted[$i + 1];
                if ($curr['max'] === null || $next['min'] === null) {
                    continue;
                }

                if ($curr['max'] < $next['min']) {
                    $warnings[] = 'Uncovered gap between ' . self::formatNumber($curr['max']) . ' and ' . self::formatNumber($next['min']) . '.';
                } elseif ($curr['max'] == $next['min'] && $curr['max_op'] === '<' && $next['min_op'] === '>') {
                    $warnings[] = 'Uncovered boundary value: exact value ' . self::formatNumber($curr['max']) . ' is not covered by either adjacent interval.';
                }
            }

            $last = $sorted[count($sorted) - 1];
            if ($last['max'] !== null) {
                $boundStr = ($last['max_op'] === '<=' ? '> ' : '≥ ') . self::formatNumber($last['max']);
                $warnings[] = "Uncovered upper interval: values {$boundStr} have no interpretation.";
            }
        }

        return [
            'errors' => $errors,
            'warnings' => $warnings,
        ];
    }

    /**
     * Check whether a numeric value falls within an interpretation range row.
     */
    public static function valueMatchesRow(float $val, $row): bool
    {
        $min = is_array($row) ? ($row['normal_min'] ?? null) : $row->normal_min;
        $max = is_array($row) ? ($row['normal_max'] ?? null) : $row->normal_max;
        $minOp = is_array($row) ? ($row['min_operator'] ?? '>=') : ($row->min_operator ?: '>=');
        $maxOp = is_array($row) ? ($row['max_operator'] ?? '<=') : ($row->max_operator ?: '<=');

        if ($min !== null && $min !== '') {
            $minFloat = (float) $min;
            if ($minOp === '>') {
                if (!($val > $minFloat)) {
                    return false;
                }
            } else {
                if (!($val >= $minFloat)) {
                    return false;
                }
            }
        }

        if ($max !== null && $max !== '') {
            $maxFloat = (float) $max;
            if ($maxOp === '<') {
                if (!($val < $maxFloat)) {
                    return false;
                }
            } else {
                if (!($val <= $maxFloat)) {
                    return false;
                }
            }
        }

        return ($min !== null && $min !== '') || ($max !== null && $max !== '');
    }

    /**
     * Select the most specific demographic group of interpretation ranges for a patient.
     *
     * @param Collection|array $ranges
     */
    public static function filterApplicableRanges($ranges, string $gender = 'all', ?int $age = null): Collection
    {
        $gender = strtolower(trim($gender ?: 'all'));
        $collection = $ranges instanceof Collection ? $ranges : collect($ranges);

        $eligible = $collection->filter(function ($r) use ($gender, $age) {
            if (($r->reference_type ?? null) !== 'interpretation') {
                return false;
            }

            $rGender = strtolower(trim($r->gender ?: 'all'));
            if ($gender !== 'all') {
                if ($rGender !== $gender && $rGender !== 'all') {
                    return false;
                }
            } elseif ($rGender !== 'all') {
                return false;
            }

            if ($age !== null) {
                if ($r->age_min !== null && $age < (int) $r->age_min) {
                    return false;
                }
                if ($r->age_max !== null && $age > (int) $r->age_max) {
                    return false;
                }
            } else {
                if ($r->age_min !== null || $r->age_max !== null) {
                    return false;
                }
            }

            return true;
        });

        if ($eligible->isEmpty()) {
            return collect();
        }

        // Compute specificity score matching Result::matchingRange()
        $scored = $eligible->map(function ($r) use ($gender) {
            $gScore = (strtolower((string) $r->gender) === $gender) ? 2 : 1;
            $aScore = ($r->age_min !== null && $r->age_max !== null)
                ? 3
                : (($r->age_min !== null || $r->age_max !== null) ? 2 : 1);
            $span = ($r->age_min !== null && $r->age_max !== null)
                ? ((int) $r->age_max - (int) $r->age_min)
                : 9999;

            return [
                'range' => $r,
                'key' => sprintf('%d-%d-%05d-%s', $gScore, $aScore, 99999 - $span, (string) ($r->age_group_label ?? '')),
                'rank' => [$gScore, $aScore, -$span],
            ];
        });

        // Find highest specificity rank
        $bestRank = $scored->sort(function ($a, $b) {
            return [$b['rank'][0], $b['rank'][1], $b['rank'][2]]
                <=> [$a['rank'][0], $a['rank'][1], $a['rank'][2]];
        })->first()['rank'];

        return $scored
            ->filter(fn ($item) => $item['rank'] === $bestRank)
            ->map(fn ($item) => $item['range'])
            ->sortBy('sort_order')
            ->values();
    }

    /**
     * Match a numeric value against applicable interpretation ranges.
     * Never arbitrarily picks one when multiple ranges match; returns null when unmatched or disabled.
     *
     * @return array{matched: bool, status: string, label: ?string, flag: ?string, range: ?ReferenceRange, matches: array}
     */
    public static function matchResultValue(
        $value,
        $ranges,
        string $gender = 'all',
        ?int $age = null,
        bool $autoEnabled = true
    ): array {
        if (!$autoEnabled) {
            return [
                'matched' => false,
                'status' => 'disabled',
                'label' => null,
                'flag' => null,
                'range' => null,
                'matches' => [],
            ];
        }

        if ($value === null || $value === '' || !is_numeric($value)) {
            return [
                'matched' => false,
                'status' => 'non_numeric',
                'label' => null,
                'flag' => null,
                'range' => null,
                'matches' => [],
            ];
        }

        $applicable = self::filterApplicableRanges($ranges, $gender, $age);
        if ($applicable->isEmpty()) {
            return [
                'matched' => false,
                'status' => 'no_ranges',
                'label' => null,
                'flag' => null,
                'range' => null,
                'matches' => [],
            ];
        }

        $val = (float) $value;
        $matchedRows = $applicable->filter(fn ($r) => self::valueMatchesRow($val, $r))->values();

        if ($matchedRows->isEmpty()) {
            return [
                'matched' => false,
                'status' => 'unmatched',
                'label' => null,
                'flag' => null,
                'range' => null,
                'matches' => [],
            ];
        }

        if ($matchedRows->count() > 1) {
            return [
                'matched' => false,
                'status' => 'conflict',
                'label' => null,
                'flag' => null,
                'range' => null,
                'matches' => $matchedRows->map(fn ($r) => $r->interpretation_label)->filter()->values()->all(),
            ];
        }

        $winner = $matchedRows->first();

        return [
            'matched' => true,
            'status' => 'matched',
            'label' => $winner->interpretation_label,
            'flag' => $winner->interpretation_flag ?: null,
            'range' => $winner,
            'matches' => [$winner->interpretation_label],
        ];
    }

    /**
     * Evaluate interpretation for a Result model instance.
     */
    public static function evaluateForResult(
        Result $result,
        $value = null,
        ?string $gender = null,
        ?int $age = null
    ): array {
        $val = $value ?? $result->value;

        // Determine if automatic interpretation is enabled on this test/parameter
        $autoEnabled = true;
        if ($result->test_parameter_id && $result->parameter) {
            if ($result->parameter->parameter_test_id && $result->parameter->parameterTest) {
                $autoEnabled = (bool) ($result->parameter->parameterTest->auto_interpretation_enabled ?? true);
            } else {
                $autoEnabled = (bool) ($result->parameter->auto_interpretation_enabled ?? true);
            }
        } elseif ($result->orderTest && $result->orderTest->test) {
            $autoEnabled = (bool) ($result->orderTest->test->auto_interpretation_enabled ?? true);
        }

        // Resolve patient demographics if omitted
        if ($gender === null || $age === null) {
            $patient = $result->orderTest?->labOrder?->patient;
            if ($patient) {
                $gender = $gender ?? ($patient->gender ?: 'all');
                if ($age === null) {
                    if (method_exists($patient, 'getAgeDetailOn')) {
                        $orderDate = $result->orderTest?->labOrder?->created_at ?? now();
                        $age = $patient->getAgeDetailOn($orderDate)['years'] ?? 0;
                    } elseif (isset($patient->age)) {
                        $age = (int) $patient->age;
                    }
                }
            } else {
                $gender = $gender ?? 'all';
            }
        }

        $ranges = $result->configured_ranges;

        return self::matchResultValue($val, $ranges, $gender, $age, $autoEnabled);
    }
}
