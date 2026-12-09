@props([
    'dateRange' => \App\Support\DateRangeFilter::DEFAULT_PRESET,
    'dateFrom' => '',
    'dateTo' => '',
    'selectId' => 'filterDateRange',
    'fromId' => 'filterDateFrom',
    'toId' => 'filterDateTo',
    'customWrapId' => 'filterCustomDatesWrap',
    'colClass' => 'col-6 col-md-3 col-lg-2 mb-2',
    'customColClass' => 'col-12 col-md-6 col-lg-3 mb-2',
])

@php
    $presets = \App\Support\DateRangeFilter::PRESETS;
    $activeRange = array_key_exists($dateRange, $presets) ? $dateRange : \App\Support\DateRangeFilter::DEFAULT_PRESET;
@endphp

<div class="{{ $colClass }}">
    <label for="{{ $selectId }}" class="small text-muted font-weight-semibold mb-1 d-block">Date Range</label>
    <select name="date_range"
            id="{{ $selectId }}"
            class="custom-select js-date-range-select"
            data-custom-wrap="#{{ $customWrapId }}"
            aria-label="Filter by date range">
        @foreach($presets as $key => $label)
            <option value="{{ $key }}" {{ $activeRange === $key ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
    </select>
</div>

<div class="{{ $customColClass }} {{ $activeRange === 'custom' ? '' : 'd-none' }}" id="{{ $customWrapId }}">
    <div class="form-row">
        <div class="col-6">
            <label for="{{ $fromId }}" class="small text-muted font-weight-semibold mb-1 d-block">From</label>
            <input type="date"
                   name="date_from"
                   id="{{ $fromId }}"
                   class="form-control js-date-range-from"
                   value="{{ $dateFrom }}"
                   aria-label="Start date">
        </div>
        <div class="col-6">
            <label for="{{ $toId }}" class="small text-muted font-weight-semibold mb-1 d-block">To</label>
            <input type="date"
                   name="date_to"
                   id="{{ $toId }}"
                   class="form-control js-date-range-to"
                   value="{{ $dateTo }}"
                   aria-label="End date">
        </div>
    </div>
</div>
