@extends('layouts.app')
@section('title', __('admin.subscriptions'))
@section('page-title', __('admin.subscriptions'))

@section('content')

    <div class="page-header">
        <h1 class="page-title">{{ __('admin.subscriptions') }}</h1>
        <p class="page-subtitle">{{ __('admin.manage_subscriptions') }}</p>
    </div>

    <form id="filter-form" method="GET" action="{{ route('subscriptions.index') }}" style="margin-bottom:1.25rem;">

        <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:nowrap;">

            {{-- Status tabs (scrollable on small screens) --}}
            <div style="display:flex;gap:.5rem;align-items:center;overflow-x:auto;flex-shrink:1;min-width:0;padding-bottom:2px;">
                @foreach(['' => __('common.all'), 'pending' => __('admin.waiting_period'), 'active' => __('common.active'), 'expired' => __('admin.expires_at'), 'cancelled' => __('common.cancel')] as $val => $lbl)
                    @php $params = array_filter(['status' => $val, 'date_from' => request('date_from'), 'date_to' => request('date_to')]); @endphp
                    <a href="{{ route('subscriptions.index', $params) }}"
                       style="padding:.4rem 1rem;border-radius:99px;font-size:.8125rem;font-weight:600;text-decoration:none;white-space:nowrap;flex-shrink:0;
                              border:1.5px solid {{ request('status','') === $val ? 'var(--color-primary)' : 'var(--color-border)' }};
                              color:{{ request('status','') === $val ? 'var(--color-primary)' : 'var(--color-text-muted)' }};
                              background:{{ request('status','') === $val ? 'rgba(231,49,21,.07)' : 'var(--color-surface)' }};">
                        {{ $lbl }}
                    </a>
                @endforeach
            </div>

            {{-- Date range picker --}}
            <div style="flex-shrink:0;">
                <x-date-range-picker
                    route="subscriptions.index"
                    form-id="filter-form"
                    :date-from="request('date_from', '')"
                    :date-to="request('date_to', '')"
                    :status="request('status', '')"
                />
            </div>

        </div>

    </form>

    <div class="card">
        <div style="overflow-x:auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('admin.users') }}</th>
                        <th>{{ __('admin.plan_name') }}</th>
                        <th>{{ __('common.price') }}</th>
                        <th>{{ __('admin.activation_type') }}</th>
                        <th>{{ __('common.status') }}</th>
                        <th>{{ __('admin.starts_at') }}</th>
                        <th>{{ __('admin.expires_at') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($subscriptions as $sub)
                        <tr>
                            <td>
                                <div style="font-weight:600;">{{ $sub->user?->name ?: '—' }}</div>
                                <div style="font-size:.775rem;color:var(--color-text-muted);direction:ltr;text-align:start;">{{ $sub->user?->phone }}</div>
                            </td>
                            <td>
                                <div style="font-weight:600;color:var(--color-dark);">{{ $sub->plan?->name ?? '—' }}</div>
                                <div style="margin-top:.25rem;">
                                    <x-badge :type="$sub->plan?->type?->color() ?? 'gray'">
                                        {{ $sub->plan?->type?->label() }}
                                    </x-badge>
                                </div>
                            </td>
                            <td style="font-weight:600;">{{ number_format($sub->total_price, 0) }} ر.س</td>
                            <td>
                                @if($sub->activation_type)
                                    <x-badge :type="$sub->activation_type->color()">{{ $sub->activation_type->label() }}</x-badge>
                                @else
                                    <span style="color:var(--color-text-muted);">—</span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $color = match($sub->status?->value) {
                                        'active'    => 'success',
                                        'pending'   => 'warning',
                                        'expired'   => 'danger',
                                        'cancelled' => 'gray',
                                        default     => 'gray',
                                    };
                                @endphp
                                <x-badge :type="$color" dot>{{ $sub->status?->label() }}</x-badge>
                            </td>
                            <td style="font-size:.8125rem;color:var(--color-text-muted);">{{ $sub->starts_at?->format('Y/m/d') ?? '—' }}</td>
                            <td style="font-size:.8125rem;color:var(--color-text-muted);">{{ $sub->expires_at?->format('Y/m/d') ?? '—' }}</td>
                            <td>
                                <a href="{{ route('subscriptions.show', $sub) }}" class="btn btn-secondary btn-sm">{{ __('common.view') }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align:center;padding:3rem;color:var(--color-text-muted);">
                                {{ __('admin.no_subscriptions_found') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($subscriptions->hasPages())
            <div style="padding:1rem 1.5rem;border-top:1px solid var(--color-border);">
                {{ $subscriptions->links() }}
            </div>
        @endif
    </div>

@endsection
