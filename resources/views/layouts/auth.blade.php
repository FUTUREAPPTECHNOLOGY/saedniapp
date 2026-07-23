<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'تسجيل الدخول') — ساعدني</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('logo/saadny-logo.svg') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Kufi+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">

    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>

    @stack('styles')
</head>
<body style="background: var(--gradient-brand); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem;">

    <div style="width: 100%; max-width: 420px;">

        {{-- Logo --}}
        <div style="text-align: center; margin-bottom: 2rem;">
            <img src="{{ asset('logo/saadny-logo-white.svg') }}" alt="ساعدني" style="height: 64px; width: auto; display: block; margin: 0 auto;">
            <p style="color: rgba(255,255,255,.8); font-size: .875rem; margin-top: .5rem;">لوحة تحكم ساعدني</p>
        </div>

        {{-- Card --}}
        <div class="card" style="padding: 2rem;">
            @include('layouts.partials.alerts')
            @yield('content')
        </div>

    </div>

    @stack('scripts')
</body>
</html>
