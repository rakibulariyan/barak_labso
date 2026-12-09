@props([
    'title',
    'value' => '0',
    'valueId' => null,
    'deltaId' => null,
    'periodLabel' => 'Today',
    'icon' => 'fas fa-chart-bar',
    'scheme' => 'blue',
    'href' => '#',
    'baseHref' => null,
])

<a href="{{ $href }}"
   @if($baseHref) data-base-href="{{ $baseHref }}" @endif
   class="saas-kpi-card saas-kpi-{{ $scheme }} h-100 text-decoration-none {{ $baseHref ? 'js-dash-link' : '' }}">
    <div class="d-flex justify-content-between align-items-start" style="gap: 12px;">
        <div class="min-w-0 flex-grow-1">
            <div class="saas-kpi-label">{{ $title }}</div>
            <div class="saas-kpi-value" @if($valueId) id="{{ $valueId }}" @endif>{{ $value }}</div>
        </div>
        <div class="saas-kpi-icon-box" aria-hidden="true">
            <i class="{{ $icon }}"></i>
        </div>
    </div>
    <div class="saas-kpi-footer d-flex justify-content-between align-items-center mt-2">
        <div class="saas-kpi-meta text-truncate">
            <span class="js-dash-period-label">{{ $periodLabel }}</span>
            @if($deltaId)
                <span id="{{ $deltaId }}" class="ml-1"></span>
            @endif
        </div>
        <span class="saas-kpi-arrow" aria-hidden="true">
            <i class="fas fa-arrow-right"></i>
        </span>
    </div>
</a>
