@if (session('success'))
    <div class="alert alert-success" x-data="{ show: true }" x-show="show" x-transition>
        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" style="flex-shrink:0;margin-top:1px">
            <path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
        </svg>
        <span>{{ session('success') }}</span>
        <button @click="show=false" style="margin-inline-start:auto;background:none;border:none;cursor:pointer;opacity:.6;">✕</button>
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger" x-data="{ show: true }" x-show="show" x-transition>
        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" style="flex-shrink:0;margin-top:1px">
            <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
        </svg>
        <span>{{ session('error') }}</span>
        <button @click="show=false" style="margin-inline-start:auto;background:none;border:none;cursor:pointer;opacity:.6;">✕</button>
    </div>
@endif

@if (isset($errors) && $errors->any())
    <div class="alert alert-danger" x-data="{ show: true }" x-show="show" x-transition>
        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" style="flex-shrink:0;margin-top:1px">
            <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
        </svg>
        <ul style="flex:1;margin:0;padding:0 0 0 1rem;list-style:disc;">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button @click="show=false" style="margin-inline-start:auto;background:none;border:none;cursor:pointer;opacity:.6;">✕</button>
    </div>
@endif
