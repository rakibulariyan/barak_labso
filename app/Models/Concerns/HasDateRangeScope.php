<?php

namespace App\Models\Concerns;

use App\Support\DateRangeFilter;
use Illuminate\Database\Eloquent\Builder;

trait HasDateRangeScope
{
    /**
     * Scope a query to the configured laboratory-timezone date range preset or custom bounds.
     */
    public function scopeFilterDateRange(
        Builder $query,
        ?string $preset = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?string $column = null
    ): Builder {
        $targetColumn = $column ?: ($this->getTable() . '.created_at');
        DateRangeFilter::apply($query, $targetColumn, $preset, $dateFrom, $dateTo);

        return $query;
    }
}
