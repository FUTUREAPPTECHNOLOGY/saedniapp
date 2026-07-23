@extends('layouts.app')
@section('title', __('admin.booking_details'))
@section('page-title', __('admin.booking_details'))

@section('content')
    @php
        $isReplacementCarOnly = $booking->isReplacementCarOnly();
        $showManualStatusControl = !$isReplacementCarOnly || $booking->hasMultipleRequestedServices();
        $headerStatusType = $booking->status->color();
        $headerStatusLabel = $booking->status->label();
        $requiresMaintenanceReport = $booking->requiresMaintenanceReport();

        if ($isReplacementCarOnly) {
            $headerStatusType = $booking->rental?->status?->color() ?? 'warning';
            $headerStatusLabel = $booking->rental?->status?->label() ?? __('admin.replacement_car_not_delivered');
        }
    @endphp

    <div style="max-width:820px;">

        {{-- Back + header --}}
        <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.5rem;">
            <a href="{{ route('bookings.index') }}" style="color:var(--color-text-muted);display:flex;align-items:center;">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
            </a>
            <div style="flex:1;">
                <div style="display:flex;align-items:center;gap:.75rem;">
                    <h2 style="font-size:1.125rem;font-weight:700;color:var(--color-dark);margin:0;">{{ __('admin.bookings') }} #{{ $booking->id }}</h2>
                    <x-badge :type="$headerStatusType" dot>{{ $headerStatusLabel }}</x-badge>
                </div>
                <p style="font-size:.8125rem;color:var(--color-text-muted);margin:.25rem 0 0;">
                    {{ $booking->scheduled_date?->format('Y/m/d') }}
                    {{ $booking->scheduled_time ? ' ' . $booking->scheduled_time : '' }}
                </p>
            </div>
            @if($booking->user)
                @include('layouts.partials.notification-modal', ['user' => $booking->user])
            @endif
        </div>

        {{-- Reschedule alert banner --}}
        @if($booking->isRescheduled())
        <div style="display:flex;align-items:flex-start;gap:.875rem;padding:1rem 1.25rem;margin-bottom:1.25rem;border-radius:var(--radius-md);background:rgba(245,158,11,.08);border:1px solid rgba(245,158,11,.3);">
            <div style="flex-shrink:0;width:36px;height:36px;border-radius:var(--radius-md);background:rgba(245,158,11,.15);display:flex;align-items:center;justify-content:center;">
                <svg width="18" height="18" fill="none" stroke="#f59e0b" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/>
                </svg>
            </div>
            <div style="flex:1;min-width:0;">
                <div style="display:flex;align-items:center;gap:.625rem;margin-bottom:.375rem;">
                    <p style="font-size:.875rem;font-weight:700;color:#b45309;margin:0;">تم تغيير موعد هذا الحجز</p>
                    @if($booking->reschedule_count > 1)
                        <span style="font-size:.6875rem;font-weight:700;color:#b45309;background:rgba(245,158,11,.2);padding:.125rem .5rem;border-radius:99px;">
                            {{ $booking->reschedule_count }}× تغيير
                        </span>
                    @endif
                </div>
                <div style="display:flex;align-items:center;gap:.5rem;font-size:.8125rem;color:#92400e;flex-wrap:wrap;">
                    <span style="text-decoration:line-through;opacity:.7;">
                        {{ $booking->original_scheduled_date?->format('Y/m/d') }}
                        @if($booking->original_scheduled_time) – {{ $booking->original_scheduled_time }} @endif
                    </span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="flex-shrink:0;"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                    <span style="font-weight:700;">
                        {{ $booking->scheduled_date?->format('Y/m/d') }}
                        @if($booking->scheduled_time) – {{ $booking->scheduled_time }} @endif
                    </span>
                </div>
                <p style="font-size:.75rem;color:#a16207;margin:.375rem 0 0;">
                    آخر تعديل {{ $booking->rescheduled_at->diffForHumans() }}
                </p>
            </div>
        </div>
        @endif

        <div style="display:grid;grid-template-columns:{{ $showManualStatusControl ? '1fr 1fr' : '1fr' }};gap:1.25rem;margin-bottom:1.25rem;">

            {{-- User & vehicle --}}
            <div class="card" style="padding:1.5rem;position:relative;overflow:hidden;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;">
                    <h3 style="font-size:.875rem;font-weight:700;color:var(--color-dark);margin:0;">{{ __('admin.users') }}</h3>
                    {{-- Booking type badge(s) --}}
                    <div style="display:flex;align-items:center;gap:.375rem;flex-wrap:wrap;justify-content:flex-end;">
                        @if(!$booking->towing_requested && !$booking->rental_car_requested)
                            <span style="display:inline-flex;align-items:center;gap:.3rem;padding:.25rem .625rem;border-radius:99px;font-size:.6875rem;font-weight:700;background:#ede9fe;color:#6d28d9;">
                                <svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/></svg>
                                {{ __('admin.booking_type_maintenance') }}
                            </span>
                        @endif
                        @if($booking->towing_requested)
                            <span style="display:inline-flex;align-items:center;gap:.3rem;padding:.25rem .625rem;border-radius:99px;font-size:.6875rem;font-weight:700;background:#fef3c7;color:#b45309;">
                                <svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="1" y="3" width="15" height="13" rx="2"/><path d="M16 8h4l3 5v3h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                                {{ __('admin.booking_type_towing') }}
                            </span>
                        @endif
                        @if($booking->rental_car_requested)
                            <span style="display:inline-flex;align-items:center;gap:.3rem;padding:.25rem .625rem;border-radius:99px;font-size:.6875rem;font-weight:700;background:#dbeafe;color:#1d4ed8;">
                                <svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="1" y="3" width="15" height="13" rx="2"/><path d="M16 8h4l3 5v3h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                                {{ __('admin.booking_type_rental') }}
                            </span>
                        @endif
                    </div>
                </div>
                <div style="display:flex;flex-direction:column;gap:.75rem;">
                    <div>
                        <p style="font-size:.75rem;color:var(--color-text-muted);margin:0 0 .2rem;">{{ __('common.name') }}</p>
                        <p style="font-size:.875rem;font-weight:600;margin:0;">{{ $booking->user?->name ?: '—' }}</p>
                    </div>
                    <div>
                        <p style="font-size:.75rem;color:var(--color-text-muted);margin:0 0 .2rem;">{{ __('common.phone') }}</p>
                        <p style="font-size:.875rem;font-weight:600;margin:0;direction:ltr;text-align:start;">{{ $booking->user?->phone }}</p>
                    </div>
                    @if($booking->subscription?->vehicle)
                        <div>
                            <p style="font-size:.75rem;color:var(--color-text-muted);margin:0 0 .2rem;">{{ __('admin.user_vehicle') }}</p>
                            <p style="font-size:.875rem;font-weight:600;margin:0;">
                                {{ $booking->subscription->vehicle->brand?->name }}
                                {{ $booking->subscription->vehicle->carModel?->name }}
                                ({{ $booking->subscription->vehicle->year }})
                            </p>
                        </div>
                    @endif
                    @if($booking->subscription?->plan)
                        <div>
                            <p style="font-size:.75rem;color:var(--color-text-muted);margin:0 0 .2rem;">{{ __('admin.plan_name') }}</p>
                            <p style="font-size:.875rem;font-weight:600;margin:0;">{{ $booking->subscription->plan->name }}</p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Update status --}}
            @if($showManualStatusControl)
            <div class="card" style="padding:1.5rem;">
                <h3 style="font-size:.875rem;font-weight:700;color:var(--color-dark);margin:0 0 1rem;">{{ __('admin.change_status') }}</h3>
                @if(!$booking->isCancelled() && !$booking->isCompleted())
                    <form method="POST" action="{{ route('bookings.status', $booking) }}" style="display:flex;flex-direction:column;gap:.875rem;">
                        @csrf @method('PATCH')
                        <div>
                            <label class="form-label">{{ __('common.status') }}</label>
                            <select name="status" class="form-input">
                                @foreach(\App\Enums\BookingStatus::cases() as $s)
                                    <option value="{{ $s->value }}" {{ $booking->status->value === $s->value ? 'selected' : '' }}>
                                        {{ $s->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label">{{ __('admin.admin_notes') }}</label>
                            <textarea name="admin_notes" class="form-input" rows="3" placeholder="{{ __('common.notes') }}...">{{ old('admin_notes', $booking->admin_notes) }}</textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">{{ __('common.save') }}</button>
                    </form>
                @else
                    <p style="color:var(--color-text-muted);font-size:.875rem;">
                        {{ $booking->isCompleted() ? __('admin.completed_at') : __('admin.cancelled_at') }}
                    </p>
                    @if($booking->admin_notes)
                        <p style="font-size:.875rem;margin:.75rem 0 0;"><strong>{{ __('admin.admin_notes') }}:</strong> {{ $booking->admin_notes }}</p>
                    @endif
                @endif
            </div>
            @endif

        </div>

        {{-- Notes --}}
        @if($booking->notes)
            <div class="card" style="padding:1.5rem;margin-bottom:1.25rem;">
                <h3 style="font-size:.875rem;font-weight:700;color:var(--color-dark);margin:0 0 .75rem;">{{ __('admin.user_notes') }}</h3>
                <p style="font-size:.875rem;color:var(--color-text);margin:0;line-height:1.6;">{{ $booking->notes }}</p>
            </div>
        @endif

        {{-- Car Rental section --}}
        @if($booking->rental_car_requested)
        <div class="card" style="padding:1.5rem;margin-bottom:1.25rem;">

            {{-- Header --}}
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;">
                <div style="display:flex;align-items:center;gap:.75rem;">
                    <div style="width:36px;height:36px;border-radius:var(--radius-md);background:rgba(59,130,246,.1);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <svg width="18" height="18" fill="none" stroke="#3B82F6" stroke-width="2" viewBox="0 0 24 24">
                            <rect x="1" y="3" width="15" height="13" rx="2"/><path d="M16 8h4l3 5v3h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
                        </svg>
                    </div>
                    <h3 style="font-size:.875rem;font-weight:700;color:var(--color-dark);margin:0;">{{ __('admin.replacement_car') }}</h3>
                </div>
                @if($booking->rental)
                    <x-badge :type="$booking->rental->status->color()" dot>{{ $booking->rental->status->label() }}</x-badge>
                @else
                    <x-badge type="warning" dot>{{ __('admin.replacement_car_not_delivered') }}</x-badge>
                @endif
            </div>

            @if($booking->rental && !$booking->rental->isPending())
                @php $rental = $booking->rental; @endphp

                @if($rental->replacementCar)
                    <div style="margin-bottom:1rem;padding:1rem;border-radius:var(--radius-md);border:1px solid var(--color-border);background:var(--color-bg);display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:.875rem;">
                        <div>
                            <p style="font-size:.6875rem;color:var(--color-text-muted);margin:0 0 .25rem;text-transform:uppercase;letter-spacing:.04em;">{{ __('admin.delivered_replacement_car') }}</p>
                            <p style="font-size:.95rem;font-weight:700;color:var(--color-dark);margin:0;">
                                {{ $rental->replacementCar->brand_name }} {{ $rental->replacementCar->model_name }}
                            </p>
                        </div>
                        <div>
                            <p style="font-size:.6875rem;color:var(--color-text-muted);margin:0 0 .25rem;text-transform:uppercase;letter-spacing:.04em;">{{ __('admin.plate_number') }}</p>
                            <p style="font-size:.95rem;font-weight:700;color:var(--color-dark);margin:0;">{{ $rental->replacementCar->plate_number }}</p>
                        </div>
                        <div>
                            <p style="font-size:.6875rem;color:var(--color-text-muted);margin:0 0 .25rem;text-transform:uppercase;letter-spacing:.04em;">{{ __('admin.color') }}</p>
                            <p style="font-size:.95rem;font-weight:700;color:var(--color-dark);margin:0;">{{ $rental->replacementCar->color ?? '—' }}</p>
                        </div>
                        <div>
                            <p style="font-size:.6875rem;color:var(--color-text-muted);margin:0 0 .25rem;text-transform:uppercase;letter-spacing:.04em;">{{ __('admin.vin') }}</p>
                            <p style="font-size:.95rem;font-weight:700;color:var(--color-dark);margin:0;">{{ $rental->replacementCar->vin ?? '—' }}</p>
                        </div>
                    </div>
                @endif

                {{-- Stats row --}}
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:.875rem;margin-bottom:1.25rem;">

                    <div style="background:var(--color-bg);border-radius:var(--radius-md);padding:.875rem 1rem;">
                        <p style="font-size:.6875rem;color:var(--color-text-muted);margin:0 0 .25rem;text-transform:uppercase;letter-spacing:.04em;">{{ __('admin.rental_daily_price') }}</p>
                        <p style="font-size:1.125rem;font-weight:700;color:var(--color-dark);margin:0;">
                            {{ number_format($rental->daily_rate, 0) }}
                            <span style="font-size:.75rem;font-weight:500;color:var(--color-text-muted);">{{ __('admin.sar_per_day') }}</span>
                        </p>
                    </div>

                    <div style="background:var(--color-bg);border-radius:var(--radius-md);padding:.875rem 1rem;">
                        <p style="font-size:.6875rem;color:var(--color-text-muted);margin:0 0 .25rem;text-transform:uppercase;letter-spacing:.04em;">{{ __('admin.delivered_at') }}</p>
                        <p style="font-size:.875rem;font-weight:600;color:var(--color-dark);margin:0;">
                            {{ $rental->started_at?->format('Y/m/d') ?? '—' }}
                        </p>
                        @if($rental->started_at)
                            <p style="font-size:.75rem;color:var(--color-text-muted);margin:.1rem 0 0;">{{ $rental->started_at->format('H:i') }}</p>
                        @endif
                    </div>

                    <div style="background:var(--color-bg);border-radius:var(--radius-md);padding:.875rem 1rem;">
                        <p style="font-size:.6875rem;color:var(--color-text-muted);margin:0 0 .25rem;text-transform:uppercase;letter-spacing:.04em;">{{ __('admin.returned_at') }}</p>
                        <p style="font-size:.875rem;font-weight:600;color:var(--color-dark);margin:0;">
                            {{ $rental->returned_at?->format('Y/m/d') ?? '—' }}
                        </p>
                        @if($rental->returned_at)
                            <p style="font-size:.75rem;color:var(--color-text-muted);margin:.1rem 0 0;">{{ $rental->returned_at->format('H:i') }}</p>
                        @endif
                    </div>

                    <div style="background:var(--color-bg);border-radius:var(--radius-md);padding:.875rem 1rem;">
                        <p style="font-size:.6875rem;color:var(--color-text-muted);margin:0 0 .25rem;text-transform:uppercase;letter-spacing:.04em;">{{ __('admin.rental_total_days') }}</p>
                        <p style="font-size:1.125rem;font-weight:700;color:var(--color-dark);margin:0;">
                            {{ $rental->total_days ?? ($rental->started_at ? max(1, (int) ceil($rental->started_at->diffInHours(now()) / 24)) : '—') }}
                            @if($rental->total_days || $rental->started_at)
                                <span style="font-size:.75rem;font-weight:500;color:var(--color-text-muted);">{{ __('admin.day') }}</span>
                            @endif
                        </p>
                        @if(!$rental->returned_at && $rental->started_at)
                            <p style="font-size:.6875rem;color:var(--color-warning);margin:.1rem 0 0;">{{ __('admin.rental_calculating') }}</p>
                        @endif
                    </div>

                </div>

                {{-- Total + payment status --}}
                <div style="display:flex;align-items:center;justify-content:space-between;padding:1rem 1.25rem;border-radius:var(--radius-md);
                    @if($rental->isReturned())
                        background:rgba(16,185,129,.07);border:1px solid rgba(16,185,129,.2);
                    @else
                        background:var(--color-bg);border:1px solid var(--color-border);
                    @endif
                ">
                    <div>
                        <p style="font-size:.75rem;color:var(--color-text-muted);margin:0 0 .2rem;">{{ __('admin.total_amount') }}</p>
                        <p style="font-size:1.25rem;font-weight:800;color:var(--color-dark);margin:0;">
                            @if($rental->total_amount)
                                {{ number_format($rental->total_amount, 2) }}
                                <span style="font-size:.8125rem;font-weight:500;color:var(--color-text-muted);">{{ __('admin.sar') }}</span>
                            @elseif($rental->started_at)
                                @php
                                    $liveAmount = max(1, (int) ceil($rental->started_at->diffInHours(now()) / 24)) * $rental->daily_rate;
                                @endphp
                                <span style="color:var(--color-text-muted);">≈ {{ number_format($liveAmount, 2) }}</span>
                                <span style="font-size:.8125rem;font-weight:500;color:var(--color-text-muted);">{{ __('admin.sar') }}</span>
                            @else
                                <span style="color:var(--color-text-muted);">—</span>
                            @endif
                        </p>
                    </div>

                    {{-- Payment status --}}
                    @php
                        $rentalPayment = $rental->payments->first();
                    @endphp
                    @if($rentalPayment)
                        <div style="text-align:end;">
                            <x-badge :type="$rentalPayment->status->color()">{{ $rentalPayment->status->label() }}</x-badge>
                            @if($rentalPayment->isPaid() && $rentalPayment->paid_at)
                                <p style="font-size:.6875rem;color:var(--color-text-muted);margin:.3rem 0 0;">
                                    {{ $rentalPayment->paid_at->format('Y/m/d H:i') }}
                                </p>
                            @endif
                        </div>
                    @elseif($rental->isReturned())
                        <x-badge type="warning">{{ __('admin.awaiting_payment') }}</x-badge>
                    @else
                        <x-badge type="info">{{ __('admin.payment_on_return') }}</x-badge>
                    @endif
                </div>

                {{-- Live ticker for active rentals --}}
                @if(($rental->isActive() || $rental->isReturnRequested()) && $rental->started_at)
                    @if($rental->isReturnRequested())
                        <div style="margin-top:1rem;padding:.875rem 1rem;border-radius:var(--radius-md);background:rgba(245,158,11,.08);border:1px solid rgba(245,158,11,.22);">
                            <p style="font-size:.8125rem;color:var(--color-warning);font-weight:700;margin:0 0 .25rem;">{{ __('admin.rental_return_approval_required') }}</p>
                            <p style="font-size:.75rem;color:var(--color-text-muted);margin:0;">{{ __('admin.rental_return_approval_hint') }}</p>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('bookings.rental.return', $booking) }}" style="margin-top:1rem;padding:1rem;border-radius:var(--radius-md);border:1px solid var(--color-border);background:var(--color-bg);display:grid;grid-template-columns:minmax(120px,1fr) auto;gap:.875rem;align-items:end;">
                        @csrf
                        <x-forms.input
                            name="total_days"
                            type="number"
                            :label="__('admin.rental_total_days')"
                            :value="max(1, (int) ceil($rental->started_at->diffInHours(now()) / 24))"
                            :hint="__('admin.rental_total_hint')"
                            min="1"
                            max="365"
                            step="1"
                            required
                        />
                        <div style="grid-column:1/-1;">
                            <x-forms.textarea name="return_notes" :label="__('admin.return_notes')" rows="3" />
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">
                            {{ $rental->isReturnRequested() ? __('admin.approve_return_and_send_invoice') : __('admin.return_replacement_car') }}
                        </button>
                    </form>

                    <div style="margin-top:.875rem;padding:.625rem 1rem;border-radius:var(--radius-md);background:rgba(59,130,246,.06);border:1px solid rgba(59,130,246,.15);display:flex;align-items:center;gap:.5rem;">
                        <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#3B82F6;animation:pulse 1.5s infinite;flex-shrink:0;"></span>
                        <p style="font-size:.8125rem;color:#3B82F6;margin:0;">
                            {{ __('admin.replacement_car_active_since', ['time' => $rental->started_at->diffForHumans()]) }}
                        </p>
                    </div>
                    <style>
                        @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.4} }
                    </style>
                @endif

            @else
                {{-- Not started yet --}}
                <div style="text-align:center;padding:1.5rem 1rem;">
                    <div style="width:48px;height:48px;border-radius:var(--radius-lg);background:var(--color-bg);display:flex;align-items:center;justify-content:center;margin:0 auto .875rem;">
                        <svg width="22" height="22" fill="none" stroke="var(--color-text-muted)" stroke-width="1.5" viewBox="0 0 24 24">
                            <rect x="1" y="3" width="15" height="13" rx="2"/><path d="M16 8h4l3 5v3h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
                        </svg>
                    </div>
                    <p style="font-size:.875rem;color:var(--color-text-muted);margin:0 0 1rem;">
                        {{ __('admin.replacement_car_requested_not_delivered') }}
                    </p>
                    <form method="POST" action="{{ route('bookings.rental.start', $booking) }}" style="max-width:680px;margin:0 auto;text-align:start;padding:1rem;border:1px solid var(--color-border);border-radius:var(--radius-md);background:var(--color-bg);">
                        @csrf
                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:1rem;align-items:end;">
                            <x-forms.select
                                name="replacement_car_id"
                                :label="__('admin.replacement_car')"
                                :hint="__('admin.replacement_car_select_hint')"
                                required
                            >
                                <option value="">{{ __('admin.select_replacement_car') }}</option>
                                @foreach($availableReplacementCars as $replacementCar)
                                    <option value="{{ $replacementCar->id }}" @selected(old('replacement_car_id') == $replacementCar->id)>
                                        {{ $replacementCar->displayName() }}
                                        — {{ $replacementCar->plate_number }}
                                        @if($replacementCar->daily_rate)
                                            — {{ number_format((float) $replacementCar->daily_rate, 2) }} {{ __('admin.sar_per_day') }}
                                        @endif
                                    </option>
                                @endforeach
                            </x-forms.select>

                            <button type="submit" class="btn btn-primary" style="min-height:44px;" @disabled($availableReplacementCars->isEmpty())>
                                {{ __('admin.deliver_replacement_car') }}
                            </button>
                        </div>

                        <div style="margin-top:1rem;">
                            <x-forms.textarea name="delivery_notes" :label="__('admin.delivery_notes')" rows="3" />
                        </div>

                        @if($availableReplacementCars->isEmpty())
                            <p style="font-size:.8125rem;color:var(--color-warning);margin:.75rem 0 0;">{{ __('admin.no_available_replacement_cars') }}</p>
                        @endif
                    </form>
                </div>
            @endif

        </div>
        @endif

        {{-- Report section --}}
        @if($requiresMaintenanceReport)
        <div class="card" style="padding:1.5rem;">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;">
                <h3 style="font-size:.875rem;font-weight:700;color:var(--color-dark);margin:0;">{{ __('admin.manage_reports') }}</h3>
                @if(!$booking->isCompleted() && !$booking->isCancelled() && !$booking->report)
                    <form method="POST" action="{{ route('bookings.create-report', $booking) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-sm">{{ __('admin.create_report') }}</button>
                    </form>
                @endif
            </div>
            @if($booking->report)
                <div style="display:flex;align-items:center;justify-content:space-between;padding:.875rem 1rem;background:var(--color-bg);border-radius:var(--radius-md);">
                    <div>
                        <x-badge :type="$booking->report->status->color()">{{ $booking->report->status->label() }}</x-badge>
                        <span style="font-size:.8125rem;color:var(--color-text-muted);margin-inline-start:.75rem;">
                            {{ $booking->report->items->count() }}
                        </span>
                    </div>
                    <a href="{{ route('reports.show', $booking->report) }}" class="btn btn-secondary btn-sm">{{ __('admin.report_details') }}</a>
                </div>
            @else
                <p style="color:var(--color-text-muted);font-size:.875rem;margin:0;">
                    {{ __('admin.no_reports') }}
                    @if(!$booking->isCompleted())
                        — {{ __('admin.manage_bookings') }}
                    @endif
                </p>
            @endif
        </div>
        @endif

    </div>

@endsection
