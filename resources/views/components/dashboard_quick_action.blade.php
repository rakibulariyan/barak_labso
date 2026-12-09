@props([
    'title',
    'description' => '',
    'icon' => 'fas fa-bolt',
    'scheme' => 'blue',
    'href' => '#',
])

<a href="{{ $href }}" class="saas-quick-tile saas-tile-{{ $scheme }} h-100 text-decoration-none">
    <div class="saas-quick-icon" aria-hidden="true">
        <i class="{{ $icon }}"></i>
    </div>
    <div class="saas-quick-title">{{ $title }}</div>
    @if($description)
        <div class="saas-quick-desc">{{ $description }}</div>
    @endif
</a>
