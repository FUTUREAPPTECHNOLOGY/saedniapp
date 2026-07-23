@extends('layouts.app')
@section('title', __('admin.dashboard_guide'))
@section('page-title', __('admin.dashboard_guide'))

@section('content')
    @php
        $sections = __('admin.dashboard_guide_sections');
    @endphp

    <div class="page-header" style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;">
        <div>
            <h1 class="page-title">{{ __('admin.dashboard_guide') }}</h1>
            <p class="page-subtitle">{{ __('admin.dashboard_guide_subtitle') }}</p>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:minmax(0,1fr);gap:1rem;">
        @foreach($sections as $section)
            <section class="card" style="padding:1.25rem 1.5rem;">
                <div style="display:flex;align-items:flex-start;gap:.875rem;">
                    <div style="width:34px;height:34px;border-radius:var(--radius-md);background:var(--color-bg);border:1px solid var(--color-border);display:flex;align-items:center;justify-content:center;color:var(--color-primary);font-weight:800;flex-shrink:0;">
                        {{ $loop->iteration }}
                    </div>
                    <div style="min-width:0;flex:1;">
                        <h2 style="font-size:1rem;font-weight:800;color:var(--color-dark);margin:0 0 .35rem;">{{ $section['title'] }}</h2>
                        <p style="font-size:.85rem;color:var(--color-text-muted);line-height:1.8;margin:0 0 .875rem;">{{ $section['body'] }}</p>
                        <ul style="margin:0;padding-inline-start:1.2rem;color:var(--color-dark);font-size:.85rem;line-height:1.9;">
                            @foreach($section['items'] as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </section>
        @endforeach
    </div>
@endsection
