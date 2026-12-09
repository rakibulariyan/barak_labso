<?php

namespace App\Services;

use App\Models\Result;
use Illuminate\Support\Collection;

class ReferenceRangeFormatter
{
    public static function extractRanges($res): Collection
    {
        if ($res instanceof Result) {
            return $res->configured_ranges;
        }

        if (isset($res->configured_ranges) && is_iterable($res->configured_ranges)) {
            return collect($res->configured_ranges);
        }

        return collect();
    }

    public static function formatRangeValue($range): string
    {
        if (method_exists($range, 'getFormattedRangeAttribute') || isset($range->formatted_range)) {
            return (string) $range->formatted_range;
        }

        return (string) ($range->normal_range ?? '—');
    }

    public static function formatGender($range): string
    {
        if (method_exists($range, 'getDisplayGenderAttribute') || isset($range->display_gender)) {
            return (string) $range->display_gender;
        }

        $g = strtolower(trim((string) ($range->gender ?? 'all')));
        return $g === 'all' ? 'All' : ucfirst($g);
    }

    public static function formatAgeOrCategory($range): string
    {
        if (!empty($range->age_group_label)) {
            $label = trim((string) $range->age_group_label);
            if (strcasecmp($label, 'All Ages') === 0) {
                return '';
            }
            $label = preg_replace('/\b(years?|yrs?)\b/i', 'Y', $label);
            $label = preg_replace('/\b(months?|mos?)\b/i', 'M', $label);
            $label = preg_replace('/\b(days?)\b/i', 'D', $label);
            return trim((string) $label);
        }

        $min = $range->age_min ?? null;
        $max = $range->age_max ?? null;

        if ($min !== null && $max !== null) {
            return "{$min}–{$max} Y";
        }
        if ($min !== null) {
            return "≥ {$min} Y";
        }
        if ($max !== null) {
            return "≤ {$max} Y";
        }

        return '';
    }

    /**
     * Prepare compact inline reference range lines for a result row.
     */
    public static function prepare($res, ?string $fallbackRange = null): array
    {
        $ranges = self::extractRanges($res);

        if ($ranges->isEmpty()) {
            $text = ($fallbackRange !== null && $fallbackRange !== '') ? $fallbackRange : '—';
            return [
                'mode' => 'plain',
                'text' => $text,
                'lines' => [$text],
                'groups' => [],
                'line_count' => max(1, (int) ceil(mb_strlen($text) / 36)),
            ];
        }

        $interpRanges = $ranges->filter(fn ($r) => ($r->reference_type ?? null) === 'interpretation')->values();
        $standardRanges = $ranges->filter(fn ($r) => ($r->reference_type ?? null) !== 'interpretation')->values();

        if ($standardRanges->isEmpty() && $interpRanges->isNotEmpty()) {
            $lines = self::formatInterpretationLines($interpRanges);
            $lineCount = 0;
            foreach ($lines as $ln) {
                $lineCount += max(1, (int) ceil(mb_strlen($ln) / 33));
            }
            return [
                'mode' => count($lines) === 1 ? 'plain' : 'inline_lines',
                'text' => implode("\n", $lines),
                'lines' => $lines,
                'groups' => [],
                'line_count' => max(1, $lineCount),
            ];
        }

        $genderWeight = function ($g) {
            return match (strtolower(trim((string) $g))) {
                'male' => 1,
                'female' => 2,
                default => 3,
            };
        };

        $sorted = $standardRanges->sort(function ($a, $b) use ($genderWeight) {
            $gwA = $genderWeight($a->gender ?? 'all');
            $gwB = $genderWeight($b->gender ?? 'all');
            if ($gwA !== $gwB) {
                return $gwA <=> $gwB;
            }

            $minA = $a->age_min ?? -1;
            $minB = $b->age_min ?? -1;
            if ($minA !== $minB) {
                return $minA <=> $minB;
            }

            return ($a->id ?? 0) <=> ($b->id ?? 0);
        })->values();

        // Single reference range
        if ($sorted->count() === 1 && $interpRanges->isEmpty()) {
            $only = $sorted->first();
            $g = strtolower(trim((string) ($only->gender ?? 'all')));
            $catLabel = self::formatAgeOrCategory($only);
            $val = self::formatRangeValue($only);

            if ($g === 'all' && $catLabel === '') {
                $line = $val;
            } elseif ($g !== 'all' && $catLabel === '') {
                $line = ucfirst($g) . ': ' . $val;
            } elseif ($g === 'all' && $catLabel !== '') {
                $line = "{$catLabel}: {$val}";
            } else {
                $line = ucfirst($g) . ": {$catLabel}: {$val}";
            }

            return [
                'mode' => 'plain',
                'text' => $line,
                'lines' => [$line],
                'groups' => [],
                'line_count' => max(1, (int) ceil(mb_strlen($line) / 36)),
            ];
        }

        // Multiple reference ranges: group by gender ('male', 'female', 'all')
        $grouped = [];
        foreach ($sorted as $range) {
            $gKey = strtolower(trim((string) ($range->gender ?? 'all')));
            if (!in_array($gKey, ['male', 'female'], true)) {
                $gKey = 'all';
            }
            $grouped[$gKey][] = [
                'label' => self::formatAgeOrCategory($range),
                'range' => self::formatRangeValue($range),
            ];
        }

        $hasSpecificGenderGroups = isset($grouped['male']) || isset($grouped['female']);
        $lines = [];

        foreach ($grouped as $gKey => $entries) {
            $parts = [];
            $hasMultipleInGroup = count($entries) > 1;

            foreach ($entries as $entry) {
                if ($entry['label'] !== '') {
                    $parts[] = $entry['label'] . ': ' . $entry['range'];
                } elseif ($hasMultipleInGroup) {
                    $parts[] = 'General: ' . $entry['range'];
                } else {
                    $parts[] = $entry['range'];
                }
            }

            $joined = implode(', ', $parts);

            if ($gKey === 'male') {
                $lines[] = 'Male: ' . $joined;
            } elseif ($gKey === 'female') {
                $lines[] = 'Female: ' . $joined;
            } else {
                $lines[] = $hasSpecificGenderGroups ? ('General: ' . $joined) : $joined;
            }
        }

        if ($interpRanges->isNotEmpty()) {
            $lines = array_merge($lines, self::formatInterpretationLines($interpRanges));
        }

        $lineCount = 0;
        foreach ($lines as $ln) {
            $lineCount += max(1, (int) ceil(mb_strlen($ln) / 36));
        }

        return [
            'mode' => 'inline_lines',
            'text' => implode("\n", $lines),
            'lines' => $lines,
            'groups' => [],
            'line_count' => max(1, $lineCount),
        ];
    }

    /**
     * Format interpretation range rows with each interval on its own line.
     */
    public static function formatInterpretationLines(Collection $interpRanges): array
    {
        $genderWeight = function ($g) {
            return match (strtolower(trim((string) $g))) {
                'male' => 1,
                'female' => 2,
                default => 3,
            };
        };

        $sorted = $interpRanges->sort(function ($a, $b) use ($genderWeight) {
            $gwA = $genderWeight($a->gender ?? 'all');
            $gwB = $genderWeight($b->gender ?? 'all');
            if ($gwA !== $gwB) {
                return $gwA <=> $gwB;
            }
            $minA = $a->age_min ?? -1;
            $minB = $b->age_min ?? -1;
            if ($minA !== $minB) {
                return $minA <=> $minB;
            }
            $soA = $a->sort_order ?? 0;
            $soB = $b->sort_order ?? 0;
            if ($soA !== $soB) {
                return $soA <=> $soB;
            }
            return ($a->normal_min ?? -INF) <=> ($b->normal_min ?? -INF);
        })->values();

        // Group by (gender, ageOrCategory)
        $groups = [];
        foreach ($sorted as $range) {
            $gKey = strtolower(trim((string) ($range->gender ?? 'all')));
            if (!in_array($gKey, ['male', 'female'], true)) {
                $gKey = 'all';
            }
            $cat = self::formatAgeOrCategory($range);
            $groupKey = $gKey . '|' . $cat;
            if (!isset($groups[$groupKey])) {
                $groups[$groupKey] = [
                    'gender' => $gKey,
                    'cat' => $cat,
                    'rows' => [],
                ];
            }
            $groups[$groupKey]['rows'][] = InterpretationService::formatInterval($range);
        }

        $lines = [];
        $multipleGroups = count($groups) > 1;
        foreach ($groups as $grp) {
            $headerParts = [];
            if ($grp['gender'] !== 'all') {
                $headerParts[] = ucfirst($grp['gender']);
            }
            if ($grp['cat'] !== '') {
                $headerParts[] = $grp['cat'];
            }
            if (!empty($headerParts)) {
                $lines[] = implode(' ', $headerParts) . ':';
            } elseif ($multipleGroups) {
                $lines[] = 'General:';
            }

            foreach ($grp['rows'] as $intervalLine) {
                $lines[] = $intervalLine;
            }
        }

        return $lines;
    }
}
