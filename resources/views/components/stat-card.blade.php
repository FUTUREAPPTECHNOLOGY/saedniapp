@props(['label', 'value', 'icon', 'color' => 'primary', 'href' => null])

@php
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if($href) href="{{ $href }}" @endif class="stat-card stat-card-{{ $color }}">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.875rem;">
        <div class="stat-icon stat-icon-{{ $color }}">
            {!! $icon !!}
        </div>
        @if($href)
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="color:var(--color-text-muted);opacity:.4;"><polyline points="9 18 15 12 9 6"/></svg>
        @endif
    </div>
    <p class="stat-value">{{ $value }}</p>
    <p class="stat-label">{{ $label }}</p>
</{{ $tag }}>
