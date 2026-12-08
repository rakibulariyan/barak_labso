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
        if (method_exists($range, 'getDisplayAgeOrCategoryAttribute') || isset($range->display_age_or_category)) {
            return (string) $range->display_age_or_category;
        }

        if (!empty($range->age_group_label)) {
            return (string) $range->age_group_label;
        }

        $min = $range->age_min ?? null;
        $max = $range->age_max ?? null;

        if ($min !== null && $max !== null) {
            return "{$min}–{$max} years";
        }
        if ($min !== null) {
            return "≥ {$min} years";
        }
        if ($max !== null) {
            return "≤ {$max} years";
        }

        return 'All Ages';
    }

    /**
     * Prepare structured inline reference range data for a result row.
     */
    public static function prepare($res, ?string $fallbackRange = null): array
    {
        $ranges = self::extractRanges($res);

        if ($ranges->isEmpty()) {
            $text = ($fallbackRange !== null && $fallbackRange !== '') ? $fallbackRange : '—';
            return [
                'mode' => 'plain',
                'text' => $text,
                'groups' => [],
                'line_count' => max(1, (int) ceil(mb_strlen($text) / 34)),
            ];
        }

        $genderWeight = function ($g) {
            return match (strtolower(trim((string) $g))) {
                'male' => 1,
                'female' => 2,
                default => 3,
            };
        };

        $sorted = $ranges->sort(function ($a, $b) use ($genderWeight) {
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

        // Single reference range: display normally without unnecessary grouping
        if ($sorted->count() === 1) {
            $only = $sorted->first();
            $g = strtolower(trim((string) ($only->gender ?? 'all')));
            $hasSpecificMeta = $g !== 'all'
                || !empty($only->age_group_label)
                || ($only->age_min ?? null) !== null
                || ($only->age_max ?? null) !== null;

            $formatted = self::formatRangeValue($only);

            if (!$hasSpecificMeta) {
                return [
                    'mode' => 'plain',
                    'text' => $formatted,
                    'groups' => [],
                    'line_count' => max(1, (int) ceil(mb_strlen($formatted) / 34)),
                ];
            }

            $heading = self::formatGender($only);
            $label = self::formatAgeOrCategory($only);
            $displayLabel = ($g !== 'all' && $label !== 'All Ages')
                ? "{$heading} ({$label})"
                : ($g !== 'all' ? $heading : $label);

            return [
                'mode' => 'inline_groups',
                'text' => $formatted,
                'groups' => [
                    [
                        'heading' => $displayLabel,
                        'single_line' => true,
                        'entries' => [
                            ['label' => $displayLabel, 'range' => $formatted],
                        ],
                    ],
                ],
                'line_count' => 1,
            ];
        }

        // Multiple reference ranges: group by gender/category
        $groupedByGender = [];
        foreach ($sorted as $range) {
            $gHeading = self::formatGender($range);
            $groupedByGender[$gHeading][] = [
                'label' => self::formatAgeOrCategory($range),
                'range' => self::formatRangeValue($range),
            ];
        }

        $groups = [];
        $lineCount = 0;

        foreach ($groupedByGender as $heading => $entries) {
            if (count($entries) === 1 && $entries[0]['label'] === 'All Ages') {
                $groups[] = [
                    'heading' => $heading,
                    'single_line' => true,
                    'entries' => $entries,
                ];
                $lineCount += 1;
            } else {
                $groups[] = [
                    'heading' => $heading,
                    'single_line' => false,
                    'entries' => $entries,
                ];
                $lineCount += 1 + count($entries);
            }
        }

        return [
            'mode' => 'inline_groups',
            'text' => '',
            'groups' => $groups,
            'line_count' => max(1, $lineCount),
        ];
    }
}
