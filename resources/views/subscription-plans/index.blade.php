@extends('layouts.app')
@section('title', __('admin.subscription_plans'))
@section('page-title', __('admin.subscription_plans'))

@section('content')

    <div class="page-header" style="display:flex;align-items:center;justify-content:space-between;">
        <div>
            <h1 class="page-title">{{ __('admin.subscription_plans') }}</h1>
            <p class="page-subtitle">إدارة باقات الاشتراك</p>
        </div>
        <a href="{{ route('subscription-plans.create') }}" class="btn btn-primary">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
            {{ __('admin.add_plan') }}
        </a>
    </div>

    <div class="card">
        <div style="overflow-x:auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('admin.plan_name') }}</th>
                        <th>{{ __('admin.plan_type') }}</th>
                        <th>{{ __('admin.origin_prices') }}</th>
                        <th>{{ __('admin.towing_price') }}</th>
                        <th>{{ __('admin.rental_car_price') }}</th>
                        <th>{{ __('common.status') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($plans as $plan)
                        <tr>
                            <td style="font-weight:600;">{{ $plan->name }}</td>
                            <td>
                                <x-badge :type="$plan->type->color()">
                                    {{ $plan->type->label() }}
                                </x-badge>
                            </td>
                            <td>
                                @php
                                    $activeOriginPrices = $plan->originPrices->where('is_active', true)->sortBy('manufacturer_origin_id');
                                @endphp
                                @if($activeOriginPrices->isNotEmpty())
                                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:.35rem;min-width:280px;">
                                        @foreach($activeOriginPrices as $originPrice)
                                            <div style="padding:.35rem .5rem;border:1px solid var(--color-border);border-radius:var(--radius-sm);background:var(--color-bg-muted);">
                                                <div style="font-size:.75rem;color:var(--color-text-muted);">{{ $originPrice->origin?->name }}</div>
                                                <div style="font-weight:700;">{{ number_format($originPrice->base_price, 0) }} ر.س</div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <span style="color:var(--color-danger);">{{ __('admin.no_origin_prices') }}</span>
                                @endif
                            </td>
                            <td>{{ number_format($plan->towing_price, 0) }} ر.س</td>
                            <td>{{ number_format($plan->rental_car_price, 0) }} ر.س</td>
                            <td>
                                <x-badge :type="$plan->is_active ? 'success' : 'gray'" dot>
                                    {{ $plan->is_active ? __('common.active') : __('common.inactive') }}
                                </x-badge>
                            </td>
                            <td>
                                <div style="display:flex;gap:.5rem;">
                                    <a href="{{ route('subscription-plans.edit', $plan) }}" class="btn btn-secondary btn-sm">{{ __('common.edit') }}</a>
                                    <form method="POST" action="{{ route('subscription-plans.destroy', $plan) }}"
                                          onsubmit="return confirm('{{ __('common.are_you_sure') }}')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">{{ __('common.delete') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center;padding:3rem;color:var(--color-text-muted);">
                                {{ __('common.no_data') }} — <a href="{{ route('subscription-plans.create') }}" style="color:var(--color-primary);">{{ __('admin.add_plan') }}</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@endsection
