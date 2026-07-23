<aside id="sidebar" :class="sidebarOpen ? 'sidebar-open' : 'sidebar-hidden'">

    {{-- Logo area --}}
    <div style="display: flex; align-items: center; justify-content: center; padding: 1.5rem 1rem; border-bottom: 1px solid rgba(255,255,255,.07); text-align: center; direction: ltr;">
        <a href="{{ route('landing') }}" style="display: inline-flex; align-items: center; justify-content: center; width: fit-content; max-width: 100%; text-decoration: none;">
            <img src="{{ asset('landing_page/assets/car-logo.svg') }}" alt="ساعدني" style="width: 190px; max-width: calc(100% - 16px); height: auto; display: block;">
        </a>
    </div>

    {{-- Nav --}}
    <nav @click="if (isMobile) sidebarOpen = false" style="flex: 1; overflow-y: auto; padding: .75rem;">

        <div class="sidebar-section">{{ __('admin.dashboard') }}</div>

        <a href="{{ route('dashboard') }}"
           class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                <polyline points="9 22 9 12 15 12 15 22"/>
            </svg>
            {{ __('admin.dashboard') }}
        </a>

        <a href="{{ route('dashboard-guide.index') }}"
           class="sidebar-link {{ request()->routeIs('dashboard-guide.*') ? 'active' : '' }}">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M4 19.5A2.5 2.5 0 016.5 17H20"/>
                <path d="M4 4.5A2.5 2.5 0 016.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15z"/>
                <path d="M8 7h8M8 11h8M8 15h5"/>
            </svg>
            {{ __('admin.dashboard_guide') }}
        </a>

        <div class="sidebar-section">{{ __('admin.settings') }}</div>

        <a href="{{ route('users.index') }}"
           class="sidebar-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/>
                <circle cx="9" cy="7" r="4"/>
                <path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>
            </svg>
            {{ __('admin.users') }}
        </a>

        <a href="{{ route('subscriptions.index') }}"
           class="sidebar-link {{ request()->routeIs('subscriptions.index') || request()->routeIs('subscriptions.show') ? 'active' : '' }}">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M20 12V22H4V12"/><path d="M22 7H2v5h20V7z"/><path d="M12 22V7"/>
                <path d="M12 7H7.5a2.5 2.5 0 010-5C11 2 12 7 12 7z"/><path d="M12 7h4.5a2.5 2.5 0 000-5C13 2 12 7 12 7z"/>
            </svg>
            {{ __('admin.subscriptions') }}
        </a>

        <a href="{{ route('subscription-plans.index') }}"
           class="sidebar-link {{ request()->routeIs('subscription-plans.*') ? 'active' : '' }}">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/>
                <line x1="1" y1="10" x2="23" y2="10"/>
            </svg>
            {{ __('admin.subscription_plans') }}
        </a>

        <a href="{{ route('bookings.index') }}"
           class="sidebar-link {{ request()->routeIs('bookings.*') ? 'active' : '' }}">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/>
                <line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
            </svg>
            {{ __('admin.bookings') }}
        </a>

        <a href="{{ route('replacement-cars.index') }}"
           class="sidebar-link {{ request()->routeIs('replacement-cars.*') ? 'active' : '' }}">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <rect x="3" y="11" width="18" height="6" rx="2"/>
                <path d="M5 11l2-4h10l2 4"/>
                <circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>
            </svg>
            {{ __('admin.replacement_cars') }}
        </a>

        <a href="{{ route('payments.index') }}"
           class="sidebar-link {{ request()->routeIs('payments.*') ? 'active' : '' }}">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <rect x="1" y="4" width="22" height="16" rx="2"/>
                <line x1="1" y1="10" x2="23" y2="10"/>
            </svg>
            {{ __('admin.payments') }}
        </a>

        <a href="{{ route('reports.index') }}"
           class="sidebar-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
                <polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/>
                <line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/>
            </svg>
            {{ __('admin.reports') }}
        </a>

        <a href="{{ route('car-lookups.origins') }}"
           class="sidebar-link {{ request()->routeIs('car-lookups.*') ? 'active' : '' }}">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10"/>
                <path d="M12 8v4l3 3"/>
            </svg>
            {{ __('admin.car_data') }}
        </a>

        <a href="{{ route('notifications.index') }}"
           class="sidebar-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                <path d="M13.73 21a2 2 0 01-3.46 0"/>
            </svg>
            {{ __('admin.notifications') }}
        </a>

        <div class="sidebar-section">{{ __('admin.settings') }}</div>

        <a href="{{ route('profile.edit') }}"
           class="sidebar-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/>
                <circle cx="12" cy="7" r="4"/>
            </svg>
            {{ __('admin.profile') }}
        </a>

        <a href="{{ route('settings.index') }}"
           class="sidebar-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
            </svg>
            {{ __('admin.settings') }}
        </a>

        <a href="{{ route('legal.edit') }}"
           class="sidebar-link {{ request()->routeIs('legal.edit') ? 'active' : '' }}">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                <path d="M14 2v6h6"/>
                <line x1="9" y1="13" x2="15" y2="13"/>
                <line x1="9" y1="17" x2="13" y2="17"/>
            </svg>
            {{ __('admin.legal_pages') }}
        </a>

    </nav>

    {{-- User footer --}}
    <div style="padding: .875rem 1rem; border-top: 1px solid rgba(255,255,255,.07); flex-shrink: 0;">
        <div style="display: flex; align-items: center; gap: .75rem;">
            <div style="width: 34px; height: 34px; border-radius: 50%; background: var(--gradient-brand); display: flex; align-items: center; justify-content: center; font-size: .875rem; font-weight: 700; color: #fff; flex-shrink: 0;">
                {{ mb_substr(auth()->user()->name ?? 'A', 0, 1) }}
            </div>
            <div style="flex: 1; min-width: 0;">
                <div style="color: #F9FAFB; font-size: .8125rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                    {{ auth()->user()->name ?? 'Admin' }}
                </div>
                <div style="color: #6B7280; font-size: .7rem;">{{ __('admin.system_admin') }}</div>
            </div>
            <form method="POST" action="{{ route('auth.logout') }}">
                @csrf
                <button type="submit" title="{{ __('admin.logout') }}"
                    style="background: none; border: none; cursor: pointer; color: #6B7280; padding: .25rem; border-radius: var(--radius-sm); transition: color .15s;"
                    onmouseover="this.style.color='#EF4444'" onmouseout="this.style.color='#6B7280'">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/>
                    </svg>
                </button>
            </form>
        </div>
    </div>

</aside>
