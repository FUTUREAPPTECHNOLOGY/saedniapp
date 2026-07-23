@extends('layouts.app')
@section('title', __('admin.dashboard'))
@section('page-title', __('admin.dashboard'))

@section('content')

    {{-- Welcome bar --}}
    <div class="welcome-bar" style="background:var(--gradient-brand);border-radius:var(--radius-lg);padding:1.5rem 2rem;margin-bottom:1.75rem;display:flex;align-items:center;justify-content:space-between;overflow:hidden;position:relative;">
        <div style="position:absolute;inset-inline-end:-40px;top:-40px;width:180px;height:180px;border-radius:50%;background:rgba(255,255,255,.06);pointer-events:none;"></div>
        <div style="position:absolute;inset-inline-end:60px;bottom:-60px;width:220px;height:220px;border-radius:50%;background:rgba(255,255,255,.04);pointer-events:none;"></div>
        <div>
            <p style="color:rgba(255,255,255,.75);font-size:.875rem;margin:0 0 .25rem;">{{ __('dashboard.welcome') }}, {{ auth()->user()->name ?? 'Admin' }}</p>
            <h2 style="color:#fff;font-size:1.375rem;font-weight:800;margin:0;">{{ __('dashboard.title') }}</h2>
            <p style="color:rgba(255,255,255,.65);font-size:.8125rem;margin:.375rem 0 0;">
                {{ now()->translatedFormat('l، d F Y') }}
            </p>
        </div>
    </div>

    {{-- 4 key stats --}}
    <div class="stats-grid" style="display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:1.75rem;">

        <x-stat-card
            label="{{ __('dashboard.total_users') }}"
            value="{{ $stats['total_users'] }}"
            color="primary"
            href="{{ route('users.index') }}"
            icon='<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>'
        />

        <x-stat-card
            label="{{ __('common.active') }} — {{ __('admin.subscriptions') }}"
            value="{{ $stats['active_subscriptions'] }}"
            color="success"
            href="{{ route('subscriptions.index') }}"
            icon='<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>'
        />

        <x-stat-card
            label="{{ __('dashboard.pending_bookings') }}"
            value="{{ $stats['pending_bookings'] }}"
            color="secondary"
            href="{{ route('bookings.index') }}"
            icon='<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>'
        />

        <x-stat-card
            label="{{ __('dashboard.awaiting_response') }}"
            value="{{ $stats['reports_awaiting'] }}"
            color="info"
            href="{{ route('reports.index') }}"
            icon='<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>'
        />

    </div>

    {{-- Two lists --}}
    <div class="dashboard-tables" style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;">

        {{-- Bookings needing action --}}
        <div class="card" style="display:flex;flex-direction:column;">
            <div style="padding:1rem 1.5rem;border-bottom:1px solid var(--color-border);display:flex;align-items:center;justify-content:space-between;">
                <div style="display:flex;align-items:center;gap:.5rem;">
                    <span style="width:8px;height:8px;border-radius:50%;background:var(--color-secondary);display:inline-block;"></span>
                    <h3 style="font-size:.875rem;font-weight:700;color:var(--color-dark);margin:0;">{{ __('admin.bookings') }}</h3>
                    @if($stats['pending_bookings'] > 0)
                        <span style="background:var(--color-secondary);color:#fff;font-size:.675rem;font-weight:700;padding:.125rem .5rem;border-radius:99px;line-height:1.4;">{{ $stats['pending_bookings'] }}</span>
                    @endif
                </div>
                <a href="{{ route('bookings.index') }}" style="font-size:.775rem;color:var(--color-text-muted);font-weight:500;display:flex;align-items:center;gap:.25rem;transition:color .15s;"
                   onmouseover="this.style.color='var(--color-primary)'" onmouseout="this.style.color='var(--color-text-muted)'">
                    {{ __('dashboard.view_all') }}
                    <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
            </div>
            <div style="flex:1;">
                @forelse($recentBookings as $booking)
                    <a href="{{ route('bookings.show', $booking) }}"
                       style="display:flex;align-items:center;gap:.875rem;padding:.75rem 1.5rem;transition:background .15s;text-decoration:none;border-bottom:1px solid var(--color-border);"
                       onmouseover="this.style.background='var(--color-bg)'" onmouseout="this.style.background='transparent'">
                        <div style="width:36px;height:36px;border-radius:var(--radius-md);background:var(--color-bg);border:1.5px solid var(--color-border);display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:700;color:var(--color-text-muted);flex-shrink:0;">
                            {{ mb_substr($booking->user?->name ?: ($booking->user?->phone ?? '?'), 0, 1) }}
                        </div>
                        <div style="flex:1;min-width:0;">
                            <p style="font-size:.8125rem;font-weight:600;color:var(--color-dark);margin:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                {{ $booking->user?->name ?: $booking->user?->phone }}
                            </p>
                            <p style="font-size:.725rem;color:var(--color-text-muted);margin:.125rem 0 0;">
                                {{ $booking->scheduled_date?->translatedFormat('d M Y') }}
                                @if($booking->scheduled_time) &middot; {{ $booking->scheduled_time }} @endif
                            </p>
                        </div>
                        <x-badge :type="$booking->status->color()" dot>
                            {{ $booking->status->label() }}
                        </x-badge>
                    </a>
                @empty
                    <div style="text-align:center;padding:3.5rem 1rem;color:var(--color-text-muted);">
                        <svg width="36" height="36" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" style="margin:0 auto .75rem;display:block;opacity:.3;"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        <p style="margin:0;font-size:.8125rem;">{{ __('dashboard.no_bookings') }}</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Recent subscriptions --}}
        <div class="card" style="display:flex;flex-direction:column;">
            <div style="padding:1rem 1.5rem;border-bottom:1px solid var(--color-border);display:flex;align-items:center;justify-content:space-between;">
                <div style="display:flex;align-items:center;gap:.5rem;">
                    <span style="width:8px;height:8px;border-radius:50%;background:var(--color-success);display:inline-block;"></span>
                    <h3 style="font-size:.875rem;font-weight:700;color:var(--color-dark);margin:0;">{{ __('admin.subscriptions') }}</h3>
                </div>
                <a href="{{ route('subscriptions.index') }}" style="font-size:.775rem;color:var(--color-text-muted);font-weight:500;display:flex;align-items:center;gap:.25rem;transition:color .15s;"
                   onmouseover="this.style.color='var(--color-primary)'" onmouseout="this.style.color='var(--color-text-muted)'">
                    {{ __('dashboard.view_all') }}
                    <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
            </div>
            <div style="flex:1;">
                @forelse($recentSubscriptions as $sub)
                    @php
                        $badgeType = match($sub->status?->value) {
                            'active'    => 'success',
                            'pending'   => 'warning',
                            'expired'   => 'danger',
                            'cancelled' => 'gray',
                            default     => 'gray',
                        };
                    @endphp
                    <div style="display:flex;align-items:center;gap:.875rem;padding:.75rem 1.5rem;border-bottom:1px solid var(--color-border);">
                        <div style="width:36px;height:36px;border-radius:var(--radius-md);background:var(--color-bg);border:1.5px solid var(--color-border);display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:700;color:var(--color-text-muted);flex-shrink:0;">
                            {{ mb_substr($sub->user?->name ?: ($sub->user?->phone ?? '?'), 0, 1) }}
                        </div>
                        <div style="flex:1;min-width:0;">
                            <p style="font-size:.8125rem;font-weight:600;color:var(--color-dark);margin:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                {{ $sub->user?->name ?: $sub->user?->phone }}
                            </p>
                            <p style="font-size:.725rem;color:var(--color-text-muted);margin:.125rem 0 0;">{{ $sub->plan?->name }}</p>
                        </div>
                        <div style="text-align:end;flex-shrink:0;">
                            <x-badge :type="$badgeType" dot>{{ $sub->status?->label() ?? '—' }}</x-badge>
                            <p style="font-size:.675rem;color:var(--color-text-muted);margin:.2rem 0 0;">{{ $sub->created_at->diffForHumans() }}</p>
                        </div>
                    </div>
                @empty
                    <div style="text-align:center;padding:3.5rem 1rem;color:var(--color-text-muted);">
                        <svg width="36" height="36" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" style="margin:0 auto .75rem;display:block;opacity:.3;"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                        <p style="margin:0;font-size:.8125rem;">{{ __('admin.no_subscriptions_found') }}</p>
                    </div>
                @endforelse
            </div>
        </div>

    </div>

@endsection
