@extends('layouts.app')
@section('title', __('admin.user_details'))
@section('page-title', __('admin.user_details'))

@section('content')

    <div style="max-width:760px;">

        {{-- Header --}}
        <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.5rem;">
            <a href="{{ route('users.index') }}" style="color:var(--color-text-muted);display:flex;align-items:center;">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <polyline points="15 18 9 12 15 6"/>
                </svg>
            </a>
            <div style="width:48px;height:48px;border-radius:50%;background:var(--gradient-brand);display:flex;align-items:center;justify-content:center;font-size:1.125rem;font-weight:700;color:#fff;flex-shrink:0;">
                {{ mb_substr($user->name ?: $user->phone, 0, 1) }}
            </div>
            <div>
                <h2 style="font-size:1.125rem;font-weight:700;color:var(--color-dark);margin:0;">
                    {{ $user->name ?: '—' }}
                </h2>
                <p style="font-size:.8125rem;color:var(--color-text-muted);margin:0;direction:ltr;">{{ $user->phone }}</p>
            </div>
            <div style="margin-inline-start:auto;display:flex;align-items:center;gap:.75rem;">
                @include('layouts.partials.notification-modal', ['user' => $user])
                <x-badge :type="$user->status?->value === 'active' ? 'success' : 'warning'" dot>
                    {{ $user->status?->label() ?? '—' }}
                </x-badge>
            </div>
        </div>

        {{-- Info card --}}
        <div class="card" style="padding:1.5rem;margin-bottom:1.25rem;">
            <h3 style="font-size:.9375rem;font-weight:700;color:var(--color-dark);margin:0 0 1.25rem;">{{ __('admin.user_details') }}</h3>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                <div>
                    <p style="font-size:.75rem;color:var(--color-text-muted);margin:0 0 .25rem;">{{ __('common.created_at') }}</p>
                    <p style="font-size:.9rem;font-weight:500;margin:0;">{{ $user->created_at->format('Y/m/d H:i') }}</p>
                </div>
                <div>
                    <p style="font-size:.75rem;color:var(--color-text-muted);margin:0 0 .25rem;">{{ __('common.phone') }}</p>
                    <p style="font-size:.9rem;font-weight:500;margin:0;">
                        {{ $user->phone_verified_at ? $user->phone_verified_at->format('Y/m/d') : '—' }}
                    </p>
                </div>
                <div>
                    <p style="font-size:.75rem;color:var(--color-text-muted);margin:0 0 .25rem;">{{ __('common.email') }}</p>
                    <p style="font-size:.9rem;font-weight:500;margin:0;">{{ $user->email ?: '—' }}</p>
                </div>
                <div>
                    <p style="font-size:.75rem;color:var(--color-text-muted);margin:0 0 .25rem;">{{ __('common.updated_at') }}</p>
                    <p style="font-size:.9rem;font-weight:500;margin:0;">{{ $user->updated_at->format('Y/m/d') }}</p>
                </div>
            </div>
        </div>

        {{-- Vehicles card --}}
        <div class="card" style="padding:1.5rem;margin-bottom:1.25rem;">
            <h3 style="font-size:.9375rem;font-weight:700;color:var(--color-dark);margin:0 0 1.25rem;">{{ __('admin.user_vehicles') }} ({{ $user->vehicles->count() }})</h3>
            @if($user->vehicles->count())
                @foreach($user->vehicles as $vehicle)
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1rem;{{ !$loop->last ? 'margin-bottom:1.25rem;padding-bottom:1.25rem;border-bottom:1px solid var(--color-border);' : '' }}">
                        <div>
                            <p style="font-size:.75rem;color:var(--color-text-muted);margin:0 0 .25rem;">{{ __('admin.brand') }}</p>
                            <p style="font-size:.9rem;font-weight:500;margin:0;">{{ $vehicle->brand?->name }}</p>
                        </div>
                        <div>
                            <p style="font-size:.75rem;color:var(--color-text-muted);margin:0 0 .25rem;">{{ __('admin.model') }}</p>
                            <p style="font-size:.9rem;font-weight:500;margin:0;">{{ $vehicle->carModel?->name }}</p>
                        </div>
                        <div>
                            <p style="font-size:.75rem;color:var(--color-text-muted);margin:0 0 .25rem;">{{ __('common.year') }}</p>
                            <p style="font-size:.9rem;font-weight:500;margin:0;">{{ $vehicle->year }}</p>
                        </div>
                        <div>
                            <p style="font-size:.75rem;color:var(--color-text-muted);margin:0 0 .25rem;">{{ __('admin.vehicle_type') }}</p>
                            <p style="font-size:.9rem;font-weight:500;margin:0;">{{ $vehicle->vehicle_type?->label() }}</p>
                        </div>
                        <div>
                            <p style="font-size:.75rem;color:var(--color-text-muted);margin:0 0 .25rem;">{{ __('admin.vin') }}</p>
                            <p style="font-size:.8rem;font-weight:500;margin:0;direction:ltr;">{{ $vehicle->vin }}</p>
                        </div>
                    </div>
                @endforeach
            @else
                <p style="color:var(--color-text-muted);margin:0;">{{ __('admin.no_vehicle') }}</p>
            @endif
        </div>

        {{-- Notification stats card --}}
        @php
            $totalNotifications  = $user->notifications()->count();
            $unreadNotifications = $user->unreadNotifications()->count();
        @endphp
        <div class="card" style="padding:1.5rem;margin-bottom:1.25rem;">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;">
                <h3 style="font-size:.9375rem;font-weight:700;color:var(--color-dark);margin:0;">{{ __('admin.notifications') }}</h3>
                <a href="{{ route('notifications.index') }}?search={{ $user->phone }}" class="btn btn-secondary btn-sm">
                    {{ __('common.view_all') }}
                </a>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1rem;">
                <div style="background:var(--color-bg-subtle,#f9fafb);border-radius:8px;padding:1rem;text-align:center;">
                    <p style="font-size:1.75rem;font-weight:700;color:var(--color-dark);margin:0;">{{ $totalNotifications }}</p>
                    <p style="font-size:.75rem;color:var(--color-text-muted);margin:.25rem 0 0;">إجمالي الإشعارات</p>
                </div>
                <div style="background:var(--color-bg-subtle,#f9fafb);border-radius:8px;padding:1rem;text-align:center;">
                    <p style="font-size:1.75rem;font-weight:700;color:#E73115;margin:0;">{{ $unreadNotifications }}</p>
                    <p style="font-size:.75rem;color:var(--color-text-muted);margin:.25rem 0 0;">غير مقروءة</p>
                </div>
                <div style="background:var(--color-bg-subtle,#f9fafb);border-radius:8px;padding:1rem;text-align:center;">
                    <p style="font-size:1.75rem;font-weight:700;color:#16a34a;margin:0;">{{ $totalNotifications - $unreadNotifications }}</p>
                    <p style="font-size:.75rem;color:var(--color-text-muted);margin:.25rem 0 0;">مقروءة</p>
                </div>
            </div>
        </div>

        {{-- Subscriptions card --}}
        <div class="card" style="padding:1.5rem;">
            <h3 style="font-size:.9375rem;font-weight:700;color:var(--color-dark);margin:0 0 1.25rem;">{{ __('admin.user_subscriptions') }}</h3>
            @if($user->subscriptions->count())
                <div style="overflow-x:auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>{{ __('admin.plan_name') }}</th>
                                <th>{{ __('common.status') }}</th>
                                <th>{{ __('common.price') }}</th>
                                <th>{{ __('admin.starts_at') }}</th>
                                <th>{{ __('admin.expires_at') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($user->subscriptions as $sub)
                                <tr>
                                    <td style="font-weight:500;">{{ $sub->plan?->name }}</td>
                                    <td>
                                        @php
                                            $badgeType = match($sub->status?->value) {
                                                'active'    => 'success',
                                                'pending'   => 'warning',
                                                'expired'   => 'danger',
                                                'cancelled' => 'gray',
                                                default     => 'gray',
                                            };
                                        @endphp
                                        <x-badge :type="$badgeType" dot>{{ $sub->status?->label() }}</x-badge>
                                    </td>
                                    <td>{{ number_format($sub->total_price, 0) }} ر.س</td>
                                    <td style="font-size:.8125rem;">{{ $sub->starts_at?->format('Y/m/d') ?? '—' }}</td>
                                    <td style="font-size:.8125rem;">{{ $sub->expires_at?->format('Y/m/d') ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p style="color:var(--color-text-muted);margin:0;">{{ __('admin.no_subscriptions') }}</p>
            @endif
        </div>

    </div>

@endsection
