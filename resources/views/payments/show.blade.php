@extends('layouts.app')
@section('title', __('payment.invoice') . ' #' . $payment->id)
@section('page-title', __('payment.invoice'))

@section('content')

    <div style="max-width:820px;">

        {{-- Back + header --}}
        <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.5rem;">
            <a href="{{ route('payments.index') }}" style="color:var(--color-text-muted);display:flex;align-items:center;">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
            </a>
            <div style="flex:1;">
                <div style="display:flex;align-items:center;gap:.75rem;">
                    <h2 style="font-size:1.125rem;font-weight:700;color:var(--color-dark);margin:0;">
                        {{ __('payment.invoice') }} #{{ $payment->id }}
                    </h2>
                    <x-badge :type="$payment->status?->color()" dot>{{ $payment->status?->label() }}</x-badge>
                </div>
                <p style="font-size:.8125rem;color:var(--color-text-muted);margin:.25rem 0 0;">
                    {{ $payment->created_at->translatedFormat('d F Y — H:i') }}
                </p>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;margin-bottom:1.25rem;">

            {{-- Payment details --}}
            <div class="card" style="padding:1.5rem;">
                <h3 style="font-size:.875rem;font-weight:700;color:var(--color-dark);margin:0 0 1.25rem;">{{ __('payment.details') }}</h3>
                <div style="display:flex;flex-direction:column;gap:.875rem;">
                    <div>
                        <p style="font-size:.75rem;color:var(--color-text-muted);margin:0 0 .2rem;">{{ __('common.amount') }}</p>
                        <p style="font-size:1.375rem;font-weight:800;color:var(--color-dark);margin:0;">
                            {{ number_format($payment->amount, 2) }}
                            <span style="font-size:.875rem;font-weight:500;color:var(--color-text-muted);">{{ $payment->currency }}</span>
                        </p>
                    </div>
                    <div>
                        <p style="font-size:.75rem;color:var(--color-text-muted);margin:0 0 .2rem;">{{ __('payment.purpose') }}</p>
                        <x-badge type="{{ match($payment->purpose?->value) {
                            'subscription','renewal' => 'primary',
                            'inspection_fee'         => 'info',
                            'booking_towing'         => 'secondary',
                            'rental'                 => 'warning',
                            default                  => 'gray',
                        } }}">
                            {{ $payment->purpose?->label() ?? '—' }}
                        </x-badge>
                    </div>
                    <div>
                        <p style="font-size:.75rem;color:var(--color-text-muted);margin:0 0 .2rem;">{{ __('payment.invoice_id') }}</p>
                        <p style="font-size:.875rem;font-weight:600;margin:0;direction:ltr;text-align:start;font-family:monospace;">{{ $payment->invoice_id }}</p>
                    </div>
                    @if($payment->payment_id)
                        <div>
                            <p style="font-size:.75rem;color:var(--color-text-muted);margin:0 0 .2rem;">{{ __('payment.payment_id') }}</p>
                            <p style="font-size:.875rem;font-weight:600;margin:0;direction:ltr;text-align:start;font-family:monospace;">{{ $payment->payment_id }}</p>
                        </div>
                    @endif
                    @if($payment->paid_at)
                        <div>
                            <p style="font-size:.75rem;color:var(--color-text-muted);margin:0 0 .2rem;">{{ __('payment.paid_at') }}</p>
                            <p style="font-size:.875rem;font-weight:600;margin:0;color:var(--color-success);">
                                {{ $payment->paid_at->translatedFormat('d F Y — H:i') }}
                            </p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Customer --}}
            <div class="card" style="padding:1.5rem;">
                <h3 style="font-size:.875rem;font-weight:700;color:var(--color-dark);margin:0 0 1.25rem;">{{ __('admin.users') }}</h3>
                @if($payment->user)
                    <div style="display:flex;flex-direction:column;gap:.75rem;">
                        <div>
                            <p style="font-size:.75rem;color:var(--color-text-muted);margin:0 0 .2rem;">{{ __('common.name') }}</p>
                            <a href="{{ route('users.show', $payment->user) }}" style="font-size:.875rem;font-weight:600;color:var(--color-primary);">
                                {{ $payment->user->name ?: '—' }}
                            </a>
                        </div>
                        <div>
                            <p style="font-size:.75rem;color:var(--color-text-muted);margin:0 0 .2rem;">{{ __('common.phone') }}</p>
                            <p style="font-size:.875rem;font-weight:600;margin:0;direction:ltr;text-align:start;">{{ $payment->user->phone }}</p>
                        </div>
                        @if($payment->user->email)
                            <div>
                                <p style="font-size:.75rem;color:var(--color-text-muted);margin:0 0 .2rem;">{{ __('common.email') }}</p>
                                <p style="font-size:.875rem;font-weight:600;margin:0;direction:ltr;text-align:start;">{{ $payment->user->email }}</p>
                            </div>
                        @endif
                    </div>
                @else
                    <p style="color:var(--color-text-muted);font-size:.875rem;">—</p>
                @endif
            </div>

        </div>

        {{-- Related record --}}
        @if($payment->payable)
            <div class="card" style="padding:1.5rem;">
                <h3 style="font-size:.875rem;font-weight:700;color:var(--color-dark);margin:0 0 1.25rem;">{{ __('payment.related_to') }}</h3>

                @php $payable = $payment->payable; @endphp

                @if($payable instanceof \App\Models\UserSubscription)
                    <div style="display:flex;align-items:center;justify-content:space-between;">
                        <div style="display:flex;flex-direction:column;gap:.5rem;">
                            <div style="display:flex;align-items:center;gap:.75rem;">
                                <span style="font-size:.8125rem;font-weight:500;color:var(--color-text-muted);">{{ __('admin.subscriptions') }} #{{ $payable->id }}</span>
                                <x-badge :type="$payable->status?->color()" dot>{{ $payable->status?->label() }}</x-badge>
                            </div>
                            <p style="font-size:.875rem;font-weight:600;margin:0;">{{ $payable->plan?->name }}</p>
                            <p style="font-size:.8125rem;color:var(--color-text-muted);margin:0;">
                                {{ __('common.price') }}: {{ number_format($payable->total_price, 2) }} ر.س
                            </p>
                        </div>
                        <a href="{{ route('subscriptions.show', $payable) }}" class="btn btn-secondary btn-sm">{{ __('common.view') }}</a>
                    </div>

                @elseif($payable instanceof \App\Models\Booking)
                    <div style="display:flex;align-items:center;justify-content:space-between;">
                        <div style="display:flex;flex-direction:column;gap:.5rem;">
                            <div style="display:flex;align-items:center;gap:.75rem;">
                                <span style="font-size:.8125rem;font-weight:500;color:var(--color-text-muted);">{{ __('admin.bookings') }} #{{ $payable->id }}</span>
                                <x-badge :type="$payable->status?->color()" dot>{{ $payable->status?->label() }}</x-badge>
                            </div>
                            <p style="font-size:.875rem;font-weight:600;margin:0;">
                                {{ $payable->scheduled_date?->format('Y/m/d') }}
                                {{ $payable->scheduled_time ? ' — ' . $payable->scheduled_time : '' }}
                            </p>
                            @if($payable->towing_cost > 0)
                                <p style="font-size:.8125rem;color:var(--color-text-muted);margin:0;">
                                    {{ __('payment.towing_cost') }}: {{ number_format($payable->towing_cost, 2) }} ر.س
                                </p>
                            @endif
                        </div>
                        <a href="{{ route('bookings.show', $payable) }}" class="btn btn-secondary btn-sm">{{ __('common.view') }}</a>
                    </div>

                @elseif($payable instanceof \App\Models\BookingPaymentIntent)
                    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;">
                        <div style="display:flex;flex-direction:column;gap:.5rem;">
                            <div style="display:flex;align-items:center;gap:.75rem;flex-wrap:wrap;">
                                <span style="font-size:.8125rem;font-weight:500;color:var(--color-text-muted);">طلب حجز سحب #{{ $payable->id }}</span>
                                <x-badge :type="$payable->status === 'paid' ? 'success' : 'warning'" dot>
                                    {{ $payable->status === 'paid' ? __('payment.paid') : __('payment.pending') }}
                                </x-badge>
                            </div>
                            <p style="font-size:.875rem;font-weight:600;margin:0;">
                                {{ $payable->scheduled_date?->format('Y/m/d') }}
                                {{ $payable->scheduled_time ? ' — ' . $payable->scheduled_time : '' }}
                            </p>
                            @if($payable->subscription?->vehicle)
                                <p style="font-size:.8125rem;color:var(--color-text-muted);margin:0;">
                                    {{ $payable->subscription->vehicle->brand?->name }}
                                    {{ $payable->subscription->vehicle->carModel?->name }}
                                    @if($payable->subscription->vehicle->plate_number)
                                        — {{ $payable->subscription->vehicle->plate_number }}
                                    @endif
                                </p>
                            @endif
                            @if($payable->pickup_location)
                                <p style="font-size:.8125rem;color:var(--color-text-muted);margin:0;">
                                    {{ $payable->pickup_location }}
                                </p>
                            @endif
                            @if($payable->towing_cost > 0)
                                <p style="font-size:.8125rem;color:var(--color-text-muted);margin:0;">
                                    {{ __('payment.towing_cost') }}: {{ number_format($payable->towing_cost, 2) }} ر.س
                                </p>
                            @endif
                            @if(!$payable->booking)
                                <p style="font-size:.75rem;color:var(--color-warning);margin:0;">
                                    لن يظهر هذا الطلب في الحجوزات إلا بعد نجاح الدفع.
                                </p>
                            @endif
                        </div>
                        @if($payable->booking)
                            <a href="{{ route('bookings.show', $payable->booking) }}" class="btn btn-secondary btn-sm">{{ __('common.view') }}</a>
                        @endif
                    </div>

                @elseif($payable instanceof \App\Models\CarRental)
                    <div style="display:flex;align-items:center;justify-content:space-between;">
                        <div style="display:flex;flex-direction:column;gap:.5rem;">
                            <div style="display:flex;align-items:center;gap:.75rem;">
                                <span style="font-size:.8125rem;font-weight:500;color:var(--color-text-muted);">{{ __('admin.rentals') }} #{{ $payable->id }}</span>
                                <x-badge :type="$payable->status?->color()" dot>{{ $payable->status?->label() }}</x-badge>
                            </div>
                            <p style="font-size:.875rem;font-weight:600;margin:0;">
                                {{ __('payment.rental_days') }}: {{ $payable->total_days }}
                                — {{ number_format($payable->total_amount, 2) }} ر.س
                            </p>
                        </div>
                        <a href="{{ route('bookings.show', $payable->booking_id) }}" class="btn btn-secondary btn-sm">{{ __('common.view') }}</a>
                    </div>
                @endif

            </div>
        @endif

    </div>

@endsection
