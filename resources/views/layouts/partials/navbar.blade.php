<header id="navbar" style="justify-content: space-between;">

    {{-- Left: Hamburger + Page title --}}
    <div style="display: flex; align-items: center; gap: 1rem;">
        <button @click="sidebarOpen = !sidebarOpen"
            style="background: none; border: none; cursor: pointer; color: var(--color-text-muted); padding: .25rem; border-radius: var(--radius-sm);">
            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <line x1="3" y1="6" x2="21" y2="6"/>
                <line x1="3" y1="12" x2="21" y2="12"/>
                <line x1="3" y1="18" x2="21" y2="18"/>
            </svg>
        </button>
        <h2 style="font-size: .9375rem; font-weight: 600; color: var(--color-dark);">
            @yield('page-title', 'لوحة التحكم')
        </h2>
    </div>

    {{-- Right: Lang switcher + notifications --}}
    <div style="display: flex; align-items: center; gap: .75rem;">

        {{-- Lang switcher --}}
        <div x-data="{ open: false }" style="position: relative;">
            <button @click="open = !open"
                style="display: flex; align-items: center; gap: .375rem; background: none; border: 1px solid var(--color-border); border-radius: var(--radius-md); padding: .375rem .75rem; font-size: .8125rem; font-weight: 500; color: var(--color-text-muted); cursor: pointer;">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="2" y1="12" x2="22" y2="12"/>
                    <path d="M12 2a15.3 15.3 0 010 20M12 2a15.3 15.3 0 000 20"/>
                </svg>
                {{ app()->getLocale() === 'ar' ? 'عربي' : 'English' }}
            </button>
            <div x-show="open" x-cloak @click.outside="open = false"
                style="position: absolute; top: calc(100% + .5rem); inset-inline-end: 0; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: var(--radius-md); box-shadow: var(--shadow-md); min-width: 120px; z-index: 50; overflow: hidden;">
                <a href="{{ route('locale.switch', 'ar') }}"
                   style="display: block; padding: .625rem 1rem; font-size: .8125rem; color: var(--color-text); text-decoration: none; transition: background .1s;"
                   onmouseover="this.style.background='var(--color-bg)'" onmouseout="this.style.background='transparent'">
                    🇸🇦 عربي
                </a>
                <a href="{{ route('locale.switch', 'en') }}"
                   style="display: block; padding: .625rem 1rem; font-size: .8125rem; color: var(--color-text); text-decoration: none; transition: background .1s;"
                   onmouseover="this.style.background='var(--color-bg)'" onmouseout="this.style.background='transparent'">
                    🇬🇧 English
                </a>
            </div>
        </div>

        {{-- Avatar --}}
        <div style="width: 34px; height: 34px; border-radius: 50%; background: var(--gradient-brand); display: flex; align-items: center; justify-content: center; font-size: .875rem; font-weight: 700; color: #fff; cursor: default;">
            {{ mb_substr(auth()->user()->name ?? 'A', 0, 1) }}
        </div>

    </div>
</header>
