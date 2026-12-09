<?php

namespace App\Support;

use App\Services\PaymentService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class DateRangeFilter
{
    public const DEFAULT_PRESET = 'last_3_days';

    public const PRESETS = [
        'today' => 'Today',
        'yesterday' => 'Yesterday',
        'last_3_days' => 'Last 3 Days',
        'last_7_days' => 'Last 7 Days',
        'last_30_days' => 'Last 30 Days',
        'this_month' => 'This Month',
        'last_month' => 'Last Month',
        'all' => 'All Time',
        'custom' => 'Custom Date Range',
    ];

    /**
     * Resolve inclusive UTC boundaries and normalized filter metadata for a preset or custom range.
     */
    public static function resolve(?string $preset, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $tz = PaymentService::getTimezone();
        $now = Carbon::now($tz);

        $preset = $preset ?: self::DEFAULT_PRESET;
        if (!array_key_exists($preset, self::PRESETS)) {
            $preset = self::DEFAULT_PRESET;
        }

        $localStart = null;
        $localEnd = null;

        switch ($preset) {
            case 'today':
                $localStart = $now->copy()->startOfDay();
                $localEnd = $now->copy()->endOfDay();
                break;
            case 'yesterday':
                $localStart = $now->copy()->subDay()->startOfDay();
                $localEnd = $now->copy()->subDay()->endOfDay();
                break;
            case 'last_3_days':
                $localStart = $now->copy()->subDays(2)->startOfDay();
                $localEnd = $now->copy()->endOfDay();
                break;
            case 'last_7_days':
                $localStart = $now->copy()->subDays(6)->startOfDay();
                $localEnd = $now->copy()->endOfDay();
                break;
            case 'last_30_days':
                $localStart = $now->copy()->subDays(29)->startOfDay();
                $localEnd = $now->copy()->endOfDay();
                break;
            case 'this_month':
                $localStart = $now->copy()->startOfMonth();
                $localEnd = $now->copy()->endOfMonth();
                break;
            case 'last_month':
                $localStart = $now->copy()->subMonth()->startOfMonth();
                $localEnd = $now->copy()->subMonth()->endOfMonth();
                break;
            case 'custom':
                if (!empty($dateFrom)) {
                    try {
                        $localStart = Carbon::parse($dateFrom, $tz)->startOfDay();
                    } catch (\Throwable $e) {
                        $localStart = null;
                    }
                }
                if (!empty($dateTo)) {
                    try {
                        $localEnd = Carbon::parse($dateTo, $tz)->endOfDay();
                    } catch (\Throwable $e) {
                        $localEnd = null;
                    }
                }
                if ($localStart && $localEnd && $localStart->gt($localEnd)) {
                    [$localStart, $localEnd] = [$localEnd->copy()->startOfDay(), $localStart->copy()->endOfDay()];
                }
                break;
            case 'all':
            default:
                $preset = 'all';
                break;
        }

        return [
            'preset' => $preset,
            'label' => self::PRESETS[$preset],
            'timezone' => $tz,
            'local_start' => $localStart,
            'local_end' => $localEnd,
            'utc_start' => $localStart ? $localStart->copy()->utc() : null,
            'utc_end' => $localEnd ? $localEnd->copy()->utc() : null,
            'date_from' => $localStart ? $localStart->toDateString() : ($dateFrom ?: ''),
            'date_to' => $localEnd ? $localEnd->toDateString() : ($dateTo ?: ''),
        ];
    }

    /**
     * Apply resolved inclusive UTC date-range boundaries to an Eloquent query.
     */
    public static function apply(Builder $query, string $column, ?string $preset, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $resolved = self::resolve($preset, $dateFrom, $dateTo);

        if ($resolved['utc_start'] && $resolved['utc_end']) {
            $query->whereBetween($column, [$resolved['utc_start'], $resolved['utc_end']]);
        } elseif ($resolved['utc_start']) {
            $query->where($column, '>=', $resolved['utc_start']);
        } elseif ($resolved['utc_end']) {
            $query->where($column, '<=', $resolved['utc_end']);
        }

        return $resolved;
    }

    /**
     * Build a human-readable summary segment for PDF/Excel exports.
     */
    public static function summaryLabel(array $resolved): ?string
    {
        if (($resolved['preset'] ?? 'all') === 'all') {
            return 'Date: All Time';
        }

        $label = $resolved['label'] ?? self::PRESETS[self::DEFAULT_PRESET];
        if (!empty($resolved['date_from']) || !empty($resolved['date_to'])) {
            $label .= ' (' . ($resolved['date_from'] ?: '...') . ' to ' . ($resolved['date_to'] ?: '...') . ')';
        }

        return 'Date: ' . $label;
    }
}
