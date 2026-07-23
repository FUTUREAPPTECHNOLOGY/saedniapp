@extends('layouts.app')
@section('title', __('admin.bookings'))
@section('page-title', __('admin.bookings'))

@section('content')

    <div class="page-header" style="display:flex;align-items:center;justify-content:space-between;">
        <div>
            <h1 class="page-title">{{ __('admin.bookings') }}</h1>
            <p class="page-subtitle">{{ __('admin.manage_bookings') }}</p>
        </div>
    </div>

    <form id="filter-form" method="GET" action="{{ route('bookings.index') }}" style="margin-bottom:1.25rem;">

        <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:nowrap;">

            {{-- Status tabs --}}
            @php $dates = array_filter(['date_from' => request('date_from'), 'date_to' => request('date_to')]); @endphp
            <div style="display:flex;gap:.5rem;align-items:center;overflow-x:auto;flex-shrink:1;min-width:0;padding-bottom:2px;">
                <a href="{{ route('bookings.index', $dates) }}"
                   style="padding:.4rem 1rem;border-radius:99px;font-size:.8125rem;font-weight:600;text-decoration:none;white-space:nowrap;flex-shrink:0;
                          border:1.5px solid {{ !request('status') ? 'var(--color-primary)' : 'var(--color-border)' }};
                          color:{{ !request('status') ? 'var(--color-primary)' : 'var(--color-text-muted)' }};
                          background:{{ !request('status') ? 'rgba(231,49,21,.07)' : 'var(--color-surface)' }};">
                    {{ __('common.all') }}
                </a>
                @foreach($statuses as $s)
                    <a href="{{ route('bookings.index', array_merge($dates, ['status' => $s->value])) }}"
                       style="padding:.4rem 1rem;border-radius:99px;font-size:.8125rem;font-weight:600;text-decoration:none;white-space:nowrap;flex-shrink:0;
                              border:1.5px solid {{ request('status') === $s->value ? 'var(--color-primary)' : 'var(--color-border)' }};
                              color:{{ request('status') === $s->value ? 'var(--color-primary)' : 'var(--color-text-muted)' }};
                              background:{{ request('status') === $s->value ? 'rgba(231,49,21,.07)' : 'var(--color-surface)' }};">
                        {{ $s->label() }}
                    </a>
                @endforeach
            </div>

            {{-- Date range picker --}}
            <div style="flex-shrink:0;">
                <x-date-range-picker
                    route="bookings.index"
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
                        <th>{{ __('common.date') }}</th>
                        <th>{{ __('common.status') }}</th>
                        <th>{{ __('admin.booking_type') }}</th>
                        <th>{{ __('common.payment') }}</th>
                        <th>{{ __('common.created_at') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bookings as $booking)
                        <tr>
                            <td>
                                <div style="font-weight:600;">{{ $booking->user?->name ?: '—' }}</div>
                                <div style="font-size:.775rem;color:var(--color-text-muted);direction:ltr;text-align:start;">{{ $booking->user?->phone }}</div>
                            </td>
                            <td>
                                <div style="display:flex;align-items:center;gap:.375rem;">
                                    <span style="font-weight:500;">{{ $booking->scheduled_date?->format('Y/m/d') ?? '—' }}</span>
                                    @if($booking->isRescheduled())
                                        <span title="تم تغيير الموعد {{ $booking->reschedule_count }}×"
                                              style="display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;border-radius:50%;background:#fef3c7;flex-shrink:0;">
                                            <svg width="10" height="10" fill="none" stroke="#d97706" stroke-width="2.5" viewBox="0 0 24 24">
                                                <path d="M12 9v4l2.5 2.5M12 3a9 9 0 100 18A9 9 0 0012 3z"/>
                                            </svg>
                                        </span>
                                    @endif
                                </div>
                                <div style="font-size:.775rem;color:var(--color-text-muted);">{{ $booking->scheduled_time ?? '' }}</div>
                            </td>
                            <td>
                                <x-badge :type="$booking->status->color()" dot>
                                    {{ $booking->status->label() }}
                                </x-badge>
                            </td>
                            <td>
                                @php
                                    $types = [];
                                    if (!$booking->towing_requested && !$booking->rental_car_requested)
                                        $types[] = ['label' => __('admin.booking_type_maintenance'), 'icon' => '<path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/>', 'color' => '#6366f1'];
                                    if ($booking->towing_requested)
                                        $types[] = ['label' => __('admin.booking_type_towing'), 'icon' => '<rect x="1" y="3" width="15" height="13" rx="2"/><path d="M16 8h4l3 5v3h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>', 'color' => '#f59e0b'];
                                    if ($booking->rental_car_requested)
                                        $types[] = ['label' => __('admin.booking_type_rental'), 'icon' => '<rect x="1" y="3" width="15" height="13" rx="2"/><path d="M16 8h4l3 5v3h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>', 'color' => '#3b82f6'];
                                @endphp
                                <div style="display:flex;flex-direction:column;gap:.3rem;">
                                    @foreach($types as $t)
                                        <div style="display:flex;align-items:center;gap:.35rem;">
                                            <svg width="13" height="13" fill="none" stroke="{{ $t['color'] }}" stroke-width="2" viewBox="0 0 24 24" style="flex-shrink:0;">{!! $t['icon'] !!}</svg>
                                            <span style="font-size:.775rem;font-weight:600;color:{{ $t['color'] }};">{{ $t['label'] }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                            <td>
                                @php
                                    // Collect all payment rows related to this booking across all payable types
                                    $allPayments = collect();

                                    // Direct payments on booking (booking_towing via BookingPaymentIntent)
                                    foreach ($booking->payments as $p) {
                                        $allPayments->push(['payment' => $p, 'label' => $p->purpose?->label()]);
                                    }

                                    // Rental car payment
                                    if ($booking->rental && $booking->rental->payments->isNotEmpty()) {
                                        $rentalPayment = $booking->rental->payments->sortByDesc('id')->first();
                                        $allPayments->push(['payment' => $rentalPayment, 'label' => $rentalPayment->purpose?->label()]);
                                    }

                                    // Repair cost payment on report
                                    if ($booking->report && $booking->report->payments->isNotEmpty()) {
                                        $reportPayment = $booking->report->payments->sortByDesc('id')->first();
                                        $allPayments->push(['payment' => $reportPayment, 'label' => $reportPayment->purpose?->label()]);
                                    }

                                    $colorMap = ['paid' => 'success', 'pending' => 'warning', 'failed' => 'danger'];
                                @endphp

                                @if($allPayments->isNotEmpty())
                                    <div style="display:flex;flex-direction:column;gap:.3rem;">
                                        @foreach($allPayments as $row)
                                            @php $pColor = $colorMap[$row['payment']->status?->value] ?? 'gray'; @endphp
                                            <div>
                                                <x-badge :type="$pColor" dot>{{ $row['payment']->status?->label() }}</x-badge>
                                                <div style="font-size:.7rem;color:var(--color-text-muted);margin-top:.1rem;">{{ $row['label'] }}</div>
                                            </div>
                                        @endforeach
                                    </div>
                                @elseif($booking->towing_requested)
                                    <x-badge :type="$booking->towing_paid ? 'success' : 'warning'" dot>
                                        {{ $booking->towing_paid ? __('payment.paid') : __('payment.pending') }}
                                    </x-badge>
                                    <div style="font-size:.7rem;color:var(--color-text-muted);margin-top:.1rem;">{{ __('payment.purposes.booking_towing') }}</div>
                                @else
                                    <span style="color:var(--color-text-muted);font-size:.8rem;">—</span>
                                @endif
                            </td>
                            <td style="font-size:.8125rem;color:var(--color-text-muted);">{{ $booking->created_at->format('Y/m/d') }}</td>
                            <td>
                                <a href="{{ route('bookings.show', $booking) }}" class="btn btn-secondary btn-sm">{{ __('common.view') }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align:center;padding:3rem;color:var(--color-text-muted);">
                                {{ __('admin.no_bookings') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($bookings->hasPages())
            <div style="padding:1rem 1.5rem;border-top:1px solid var(--color-border);">
                {{ $bookings->links() }}
            </div>
        @endif
    </div>

@endsection
