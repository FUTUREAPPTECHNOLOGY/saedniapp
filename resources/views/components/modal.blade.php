@props(['id', 'title', 'size' => 'md'])

@php
    $maxWidth = match($size) {
        'sm' => '400px',
        'lg' => '700px',
        'xl' => '900px',
        default => '540px',
    };
@endphp

<div
    x-data="{ open: false }"
    x-on:open-modal.window="if ($event.detail.id === '{{ $id }}') open = true"
    x-on:close-modal.window="if ($event.detail.id === '{{ $id }}') open = false"
    x-show="open" x-cloak
    style="position:fixed;inset:0;z-index:50;display:flex;align-items:center;justify-content:center;padding:1rem;"
    x-transition:enter="transition duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
>
    {{-- Backdrop --}}
    <div @click="open = false"
         style="position:absolute;inset:0;background:rgba(0,0,0,.45);"
         x-transition:enter="transition duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100">
    </div>

    {{-- Panel --}}
    <div class="card"
         style="position:relative;width:100%;max-width:{{ $maxWidth }};max-height:90vh;overflow-y:auto;"
         x-transition:enter="transition duration-200"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         @click.stop>

        {{-- Header --}}
        <div style="display:flex;align-items:center;justify-content:space-between;padding:1.25rem 1.5rem;border-bottom:1px solid var(--color-border);">
            <h3 style="font-size:1rem;font-weight:700;color:var(--color-dark);">{{ $title }}</h3>
            <button @click="open = false"
                style="background:none;border:none;cursor:pointer;color:var(--color-text-muted);padding:.25rem;border-radius:var(--radius-sm);">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        {{-- Body --}}
        <div style="padding:1.5rem;">
            {{ $slot }}
        </div>

    </div>
</div>
