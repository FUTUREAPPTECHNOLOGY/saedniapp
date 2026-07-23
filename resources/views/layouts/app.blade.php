<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'لوحة التحكم') — ساعدني</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('logo/saadny-logo.svg') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Kufi+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">

    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>

    @stack('styles')
</head>
<body>
<div x-data="{
        sidebarOpen: window.innerWidth >= 1024,
        isMobile: window.innerWidth < 1024,
        init() {
            window.addEventListener('resize', () => {
                const wasMobile = this.isMobile;
                this.isMobile = window.innerWidth < 1024;
                if (wasMobile && !this.isMobile) this.sidebarOpen = true;
                if (!wasMobile && this.isMobile) this.sidebarOpen = false;
            });
        }
    }" class="layout-wrap">

    {{-- Mobile overlay --}}
    <div x-cloak x-show="sidebarOpen && isMobile"
         x-transition:enter="overlay-enter"
         x-transition:leave="overlay-leave"
         @click="sidebarOpen = false"
         class="sidebar-overlay"
         :class="sidebarOpen && isMobile ? 'show' : ''">
    </div>

    {{-- Sidebar --}}
    @include('layouts.partials.sidebar')

    {{-- Main --}}
    <div class="layout-main">

        @include('layouts.partials.navbar')

        <main class="layout-content" id="main-content">
            @include('layouts.partials.alerts')
            @yield('content')
        </main>

    </div>
</div>

@stack('scripts')
<script>
// Hide SSR placeholders once Alpine boots
document.addEventListener('alpine:init', () => document.body.classList.add('alpine-ready'));

// Smooth page transitions — fade out on navigate, fade in on load
document.addEventListener('click', function(e) {
    const a = e.target.closest('a[href]');
    if (!a) return;
    const href = a.getAttribute('href');
    // skip: external, hash-only, new-tab, js links
    if (!href || href.startsWith('#') || href.startsWith('javascript') || a.target === '_blank') return;
    try {
        const url = new URL(href, location.href);
        if (url.origin !== location.origin) return;
    } catch(e) { return; }
    document.body.classList.add('page-leaving');
});
</script>
</body>
</html>
