@extends('layouts.app')
@section('title', __('admin.subscription_details'))
@section('page-title', __('admin.subscription_details'))

@section('content')

<style>
    .sub-hero {
        background: var(--gradient-brand);
        border-radius: 1.25rem;
        padding: 2rem;
        margin-bottom: 1.5rem;
        position: relative;
        overflow: hidden;
        color: #fff;
    }
    .sub-hero::before {
        content: '';
        position: absolute;
        inset: 0;
        background: url("data:image/svg+xml,%3Csvg width='400' height='200' xmlns='http://www.w3.org/2000/svg'%3E%3Ccircle cx='350' cy='-20' r='140' fill='rgba(255,255,255,.06)'/%3E%3Ccircle cx='380' cy='160' r='90' fill='rgba(255,255,255,.04)'/%3E%3C/svg%3E") no-repeat right center / cover;
        pointer-events: none;
    }
    .sub-hero-back {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        font-size: .8125rem;
        font-weight: 500;
        color: rgba(255,255,255,.75);
        text-decoration: none;
        margin-bottom: 1.25rem;
        transition: color .15s;
    }
    .sub-hero-back:hover { color: #fff; }
    .sub-hero-body {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
    }
    .sub-hero-left { display: flex; align-items: center; gap: 1rem; }
    .sub-avatar {
        width: 56px; height: 56px; border-radius: 50%;
        background: rgba(255,255,255,.2);
        backdrop-filter: blur(8px);
        border: 2px solid rgba(255,255,255,.35);
        display: flex; align-items: center; justify-content: center;
        font-size: 1.25rem; font-weight: 800; color: #fff; flex-shrink: 0;
    }
    .sub-hero-title { font-size: 1.25rem; font-weight: 800; margin: 0 0 .25rem; }
    .sub-hero-sub { font-size: .8rem; opacity: .75; margin: 0; }
    .sub-hero-badge {
        display: inline-flex; align-items: center; gap: .35rem;
        background: rgba(255,255,255,.18);
        border: 1px solid rgba(255,255,255,.3);
        border-radius: 99px; padding: .2rem .75rem;
        font-size: .75rem; font-weight: 600;
        backdrop-filter: blur(4px);
        margin-top: .4rem;
    }
    .sub-hero-badge .dot {
        width: 7px; height: 7px; border-radius: 50%; background: #fff; flex-shrink: 0;
    }
    .sub-actions { display: flex; gap: .5rem; flex-wrap: wrap; align-items: center; }

    .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; margin-bottom: 1.25rem; }
    @media (max-width: 640px) { .info-grid { grid-template-columns: 1fr; } }

    .detail-card { background: var(--color-card, #fff); border-radius: 1rem; border: 1px solid var(--color-border); overflow: hidden; }
    .detail-card-header {
        padding: 1rem 1.25rem;
        border-bottom: 1px solid var(--color-border);
        display: flex; align-items: center; gap: .625rem;
    }
    .detail-card-header-icon {
        width: 32px; height: 32px; border-radius: .5rem;
        background: var(--color-bg-subtle, #f5f5f7);
        display: flex; align-items: center; justify-content: center;
        flex-shrink: 0;
    }
    .detail-card-header h3 {
        font-size: .875rem; font-weight: 700; color: var(--color-dark); margin: 0;
    }
    .detail-card-body { padding: 1.25rem; }

    .info-row { display: flex; flex-direction: column; gap: .2rem; }
    .info-row + .info-row { margin-top: .875rem; }
    .info-label { font-size: .75rem; color: var(--color-text-muted); font-weight: 500; }
    .info-value { font-size: .875rem; font-weight: 600; color: var(--color-dark); }

    .spec-row {
        display: flex; justify-content: space-between; align-items: center;
        padding: .5rem 0;
        border-bottom: 1px solid var(--color-border);
    }
    .spec-row:last-child { border-bottom: none; }
    .spec-row .label { font-size: .8125rem; color: var(--color-text-muted); }

    .divider-label {
        font-size: .6875rem; font-weight: 700; text-transform: uppercase;
        letter-spacing: .07em; color: var(--color-text-muted);
        display: flex; align-items: center; gap: .5rem;
        margin: .75rem 0 .5rem;
    }
    .divider-label::before, .divider-label::after {
        content: ''; flex: 1; height: 1px; background: var(--color-border);
    }

    .price-highlight {
        background: var(--color-bg-subtle, #f5f5f7);
        border-radius: .75rem; padding: .875rem 1rem;
        display: flex; align-items: center; justify-content: space-between;
        margin-bottom: .75rem;
    }
    .price-highlight .amount { font-size: 1.25rem; font-weight: 800; color: var(--color-dark); }
    .price-highlight .currency { font-size: .875rem; font-weight: 500; color: var(--color-text-muted); }

    .bookings-card { background: var(--color-card, #fff); border-radius: 1rem; border: 1px solid var(--color-border); overflow: hidden; }
    .bookings-card-header {
        padding: 1rem 1.25rem;
        border-bottom: 1px solid var(--color-border);
        display: flex; align-items: center; justify-content: space-between;
    }
    .bookings-card-header h3 { font-size: .875rem; font-weight: 700; color: var(--color-dark); margin: 0; }
    .count-chip {
        font-size: .75rem; font-weight: 700;
        background: var(--color-bg-subtle, #f5f5f7);
        color: var(--color-text-muted);
        border-radius: 99px; padding: .15rem .6rem;
    }

    .empty-state {
        display: flex; flex-direction: column; align-items: center;
        padding: 3rem 2rem; gap: .75rem;
    }
    .empty-state-icon {
        width: 48px; height: 48px; border-radius: 50%;
        background: var(--color-bg-subtle, #f5f5f7);
        display: flex; align-items: center; justify-content: center;
    }
    .empty-state p { margin: 0; font-size: .875rem; color: var(--color-text-muted); }

    .date-timeline {
        display: flex; gap: .5rem;
        background: var(--color-bg-subtle, #f5f5f7);
        border-radius: .75rem; padding: .75rem 1rem;
        flex-wrap: wrap;
    }
    .date-timeline-item { flex: 1; min-width: 80px; }
    .date-timeline-item .dt-label { font-size: .6875rem; color: var(--color-text-muted); font-weight: 500; margin-bottom: .2rem; }
    .date-timeline-item .dt-val { font-size: .8125rem; font-weight: 700; color: var(--color-dark); }
    .date-timeline-sep { width: 1px; background: var(--color-border); align-self: stretch; }
</style>

<div style="max-width:860px;">

    {{-- Hero Header --}}
    <div class="sub-hero">
        <a href="{{ route('subscriptions.index') }}" class="sub-hero-back">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
            {{ __('admin.subscriptions') }}
        </a>
        <div class="sub-hero-body">
            <div class="sub-hero-left">
                <div class="sub-avatar">
                    {{ mb_substr($subscription->user?->name ?: $subscription->user?->phone ?? '?', 0, 1) }}
                </div>
                <div>
                    <h2 class="sub-hero-title">{{ $subscription->plan?->name }}</h2>
                    <p class="sub-hero-sub">#{{ $subscription->id }} &nbsp;·&nbsp; {{ $subscription->user?->name ?: $subscription->user?->phone }}</p>
                    <div class="sub-hero-badge">
                        <span class="dot"></span>
                        {{ $subscription->status?->label() }}
                    </div>
                </div>
            </div>

            {{-- Admin Action Buttons --}}
            <div class="sub-actions">
                @if($subscription->isPendingInspection())
                    <form action="{{ route('subscriptions.complete-inspection', $subscription) }}" method="POST">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn btn-sm" style="background:#2563eb;color:#fff;border:none;display:inline-flex;align-items:center;gap:.4rem;font-weight:600;box-shadow:0 2px 8px rgba(37,99,235,.35);" onclick="return confirm('{{ __('admin.confirm_complete_inspection') }}')">
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4"/><circle cx="12" cy="12" r="9"/></svg>
                            {{ __('admin.complete_inspection') }}
                        </button>
                    </form>
                    <form action="{{ route('subscriptions.reject-inspection', $subscription) }}" method="POST"
                          x-data="{ open: false, reason: '' }" @submit.prevent="if(reason.trim()) { $el.submit() } else { open = true }">
                        @csrf @method('PATCH')
                        <input type="hidden" name="reason" x-model="reason">
                        <button type="button" class="btn btn-sm btn-danger"
                                style="display:inline-flex;align-items:center;gap:.4rem;font-weight:600;"
                                @click="open = true">
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                            {{ __('admin.reject_inspection') }}
                        </button>
                        <div x-show="open" x-cloak style="position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:50;display:flex;align-items:center;justify-content:center;">
                            <div style="background:#fff;border-radius:var(--radius-lg);padding:1.5rem;width:400px;max-width:90vw;">
                                <div style="font-weight:700;font-size:1rem;margin-bottom:1rem;">{{ __('admin.reject_inspection') }}</div>
                                <label style="font-size:.8125rem;font-weight:600;display:block;margin-bottom:.375rem;">{{ __('admin.rejection_reason') }} <span style="color:var(--color-text-muted)">({{ __('admin.optional') }})</span></label>
                                <textarea x-model="reason" rows="3"
                                    style="width:100%;padding:.6rem .875rem;border:1.5px solid var(--color-border);border-radius:var(--radius-md);font-size:.875rem;outline:none;resize:none;"
                                    placeholder="{{ __('admin.rejection_reason_placeholder') }}"></textarea>
                                <div style="display:flex;gap:.75rem;margin-top:1rem;justify-content:flex-end;">
                                    <button type="button" class="btn btn-secondary btn-sm" @click="open = false">{{ __('admin.cancel') }}</button>
                                    <button type="submit" class="btn btn-danger btn-sm" @click="open = false; $nextTick(() => $el.closest('form').submit())">{{ __('admin.confirm_reject') }}</button>
                                </div>
                            </div>
                        </div>
                    </form>
                @endif
                @if(!$subscription->isPendingInspection() && !$subscription->isActive() && !$subscription->isExpired() && !$subscription->isCancelled())
                    <form action="{{ route('subscriptions.activate', $subscription) }}" method="POST">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn btn-sm" style="background:#16a34a;color:#fff;border:none;display:inline-flex;align-items:center;gap:.4rem;font-weight:600;box-shadow:0 2px 8px rgba(22,163,74,.35);" onclick="return confirm('{{ __('admin.confirm_activate') }}')">
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                            {{ __('admin.activate') }}
                        </button>
                    </form>
                @endif
                @if($subscription->isPending())
                    <form action="{{ route('subscriptions.send-payment-reminder', $subscription) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-sm" style="background:#f59e0b;color:#fff;border:none;display:inline-flex;align-items:center;gap:.4rem;font-weight:600;box-shadow:0 2px 8px rgba(245,158,11,.35);" onclick="return confirm('{{ __('admin.send_payment_reminder') }}؟')">
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                            {{ __('admin.send_payment_reminder') }}
                        </button>
                    </form>
                @endif
                @if(!$subscription->isExpired() && !$subscription->isCancelled())
                    <form action="{{ route('subscriptions.cancel', $subscription) }}" method="POST">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn btn-sm" style="background:#dc2626;color:#fff;border:none;display:inline-flex;align-items:center;gap:.4rem;font-weight:600;box-shadow:0 2px 8px rgba(220,38,38,.35);" onclick="return confirm('{{ __('admin.confirm_cancel') }}')">
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                            {{ __('admin.cancel_subscription') }}
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    {{-- Info Grid --}}
    <div class="info-grid">

        {{-- User Card --}}
        <div class="detail-card">
            <div class="detail-card-header">
                <div class="detail-card-header-icon">
                    <svg width="16" height="16" fill="none" stroke="var(--color-text-muted)" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
                </div>
                <h3>{{ __('admin.users') }}</h3>
            </div>
            <div class="detail-card-body">
                <div class="info-row">
                    <span class="info-label">{{ __('common.name') }}</span>
                    <span class="info-value">{{ $subscription->user?->name ?: '—' }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">{{ __('common.phone') }}</span>
                    <span class="info-value" style="direction:ltr;display:inline-block;">{{ $subscription->user?->phone }}</span>
                </div>
                @if($subscription->vehicle)
                    <div class="info-row">
                        <span class="info-label">{{ __('admin.user_vehicle') }}</span>
                        <span class="info-value">
                            {{ $subscription->vehicle->brand?->name }}
                            {{ $subscription->vehicle->carModel?->name }}
                            ({{ $subscription->vehicle->year }})
                        </span>
                    </div>
                @endif
                <div style="margin-top:1.25rem;">
                    <a href="{{ route('users.show', $subscription->user) }}" class="btn btn-secondary btn-sm" style="width:100%;justify-content:center;display:flex;align-items:center;">
                        {{ __('admin.user_details') }}
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="margin-inline-start:.35rem;"><polyline points="9 18 15 12 9 6"/></svg>
                    </a>
                </div>
            </div>
        </div>

        {{-- Plan Details Card --}}
        <div class="detail-card">
            <div class="detail-card-header">
                <div class="detail-card-header-icon">
                    <svg width="16" height="16" fill="none" stroke="var(--color-text-muted)" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="M8 12h8M8 8h8M8 16h5"/></svg>
                </div>
                <h3>{{ __('admin.subscription_details') }}</h3>
            </div>
            <div class="detail-card-body">

                {{-- Price highlight --}}
                <div class="price-highlight">
                    <span class="info-label" style="font-size:.8125rem;">{{ __('admin.total_price') }}</span>
                    <div style="display:flex;align-items:baseline;gap:.35rem;">
                        <span class="amount">{{ number_format($subscription->total_price, 0) }}</span>
                        <span class="currency">ر.س</span>
                    </div>
                </div>

                <div class="spec-row">
                    <span class="label">{{ __('common.type') }}</span>
                    <x-badge :type="$subscription->plan?->type?->color() ?? 'gray'">{{ $subscription->plan?->type?->label() }}</x-badge>
                </div>
                <div class="spec-row">
                    <span class="label">{{ __('admin.activation_type') }}</span>
                    <x-badge :type="$subscription->activation_type?->color() ?? 'gray'">{{ $subscription->activation_type?->label() ?? '—' }}</x-badge>
                </div>
                <div class="spec-row">
                    <span class="label">{{ __('admin.includes_towing') }}</span>
                    <x-badge :type="$subscription->includes_towing ? 'success' : 'gray'">{{ $subscription->includes_towing ? __('common.yes') : __('common.no') }}</x-badge>
                </div>
                <div class="spec-row">
                    <span class="label">{{ __('admin.includes_rental') }}</span>
                    <x-badge :type="$subscription->includes_rental_car ? 'success' : 'gray'">{{ $subscription->includes_rental_car ? __('common.yes') : __('common.no') }}</x-badge>
                </div>
                @if($subscription->inspection_completed_at)
                <div class="spec-row">
                    <span class="label">{{ __('admin.inspection_completed_at') }}</span>
                    <span style="font-size:.8125rem;font-weight:600;">{{ $subscription->inspection_completed_at->format('Y/m/d H:i') }}</span>
                </div>
                @endif

                {{-- Date Timeline --}}
                <div class="divider-label">{{ __('admin.dates') ?? 'Dates' }}</div>
                <div class="date-timeline">
                    <div class="date-timeline-item">
                        <div class="dt-label">{{ __('admin.starts_at') }}</div>
                        <div class="dt-val">{{ $subscription->starts_at?->format('Y/m/d') ?? '—' }}</div>
                    </div>
                    <div class="date-timeline-sep"></div>
                    <div class="date-timeline-item">
                        <div class="dt-label">{{ __('admin.activated_at') }}</div>
                        <div class="dt-val">{{ $subscription->activated_at?->format('Y/m/d') ?? '—' }}</div>
                    </div>
                    <div class="date-timeline-sep"></div>
                    <div class="date-timeline-item">
                        <div class="dt-label">{{ __('admin.expires_at') }}</div>
                        <div class="dt-val">{{ $subscription->expires_at?->format('Y/m/d') ?? '—' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Payments --}}
    @php $payments = $subscription->payments()->latest()->get(); @endphp
    @if($payments->count())
    <div class="bookings-card" style="margin-bottom:1.25rem;">
        <div class="bookings-card-header">
            <div style="display:flex;align-items:center;gap:.625rem;">
                <div class="detail-card-header-icon">
                    <svg width="16" height="16" fill="none" stroke="var(--color-text-muted)" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                </div>
                <h3>بيانات الدفع</h3>
            </div>
            <span class="count-chip">{{ $payments->count() }}</span>
        </div>
        @foreach($payments as $payment)
        @php
            $gw = $payment->gateway_response ?? [];
            $txn = collect($gw['InvoiceTransactions'] ?? [])->first();
            $pColor = match($payment->status?->value) {
                'paid'    => 'success',
                'pending' => 'warning',
                'failed'  => 'danger',
                default   => 'gray',
            };
        @endphp
        <div style="padding:1.25rem;{{ !$loop->last ? 'border-bottom:1px solid var(--color-border);' : '' }}">

            {{-- Header row --}}
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;flex-wrap:wrap;gap:.5rem;">
                <div style="display:flex;align-items:center;gap:.625rem;">
                    <x-badge :type="$pColor" dot>{{ $payment->status?->label() }}</x-badge>
                    <span style="font-size:.75rem;color:var(--color-text-muted);">{{ $payment->purpose?->label() }}</span>
                </div>
                <span style="font-size:.75rem;color:var(--color-text-muted);">{{ $payment->created_at->format('Y/m/d H:i') }}</span>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">

                {{-- بياناتنا --}}
                <div>
                    <div class="divider-label">بياناتنا</div>
                    <div class="spec-row">
                        <span class="label">المبلغ</span>
                        <span style="font-weight:600;">{{ number_format($payment->amount, 2) }} {{ $payment->currency }}</span>
                    </div>
                    <div class="spec-row">
                        <span class="label">Invoice ID</span>
                        <span style="font-family:monospace;font-size:.8rem;">{{ $payment->invoice_id ?? '—' }}</span>
                    </div>
                    <div class="spec-row">
                        <span class="label">Payment ID</span>
                        <span style="font-family:monospace;font-size:.75rem;word-break:break-all;">{{ $payment->payment_id ?? '—' }}</span>
                    </div>
                    <div class="spec-row">
                        <span class="label">Customer Ref</span>
                        <span style="font-family:monospace;font-size:.75rem;">{{ $payment->customer_reference ?? '—' }}</span>
                    </div>
                    @if($payment->paid_at)
                    <div class="spec-row">
                        <span class="label">وقت الدفع</span>
                        <span style="font-size:.8125rem;font-weight:600;">{{ $payment->paid_at->format('Y/m/d H:i') }}</span>
                    </div>
                    @endif
                    @if($payment->failure_reason)
                    <div class="spec-row">
                        <span class="label">سبب الفشل</span>
                        <span style="font-size:.75rem;color:#dc2626;word-break:break-all;">{{ $payment->failure_reason }}</span>
                    </div>
                    @endif
                    @if($payment->last_webhook_at)
                    <div class="spec-row">
                        <span class="label">آخر Webhook</span>
                        <span style="font-size:.8125rem;">{{ $payment->last_webhook_at->format('Y/m/d H:i') }}</span>
                    </div>
                    @endif
                </div>

                {{-- بيانات البوابة --}}
                <div>
                    <div class="divider-label">بيانات MyFatoorah</div>
                    @if($txn)
                    <div class="spec-row">
                        <span class="label">حالة البوابة</span>
                        <span style="font-size:.8125rem;font-weight:600;">{{ $gw['InvoiceStatus'] ?? '—' }}</span>
                    </div>
                    <div class="spec-row">
                        <span class="label">المبلغ المدفوع</span>
                        <span style="font-weight:600;">{{ $txn['DueValue'] ?? '—' }} {{ $txn['PaidCurrency'] ?? '' }}</span>
                    </div>
                    <div class="spec-row">
                        <span class="label">رسوم البوابة</span>
                        <span style="font-size:.8125rem;">{{ $txn['TotalServiceCharge'] ?? '—' }}</span>
                    </div>
                    <div class="spec-row">
                        <span class="label">بوابة الدفع</span>
                        <span style="font-size:.8125rem;">{{ $txn['PaymentGateway'] ?? '—' }}</span>
                    </div>
                    <div class="spec-row">
                        <span class="label">رقم البطاقة</span>
                        <span style="font-family:monospace;font-size:.8rem;direction:ltr;">{{ $txn['CardNumber'] ?? '—' }}</span>
                    </div>
                    <div class="spec-row">
                        <span class="label">Transaction ID</span>
                        <span style="font-family:monospace;font-size:.8rem;">{{ $txn['TransactionId'] ?? '—' }}</span>
                    </div>
                    <div class="spec-row">
                        <span class="label">الدولة</span>
                        <span style="font-size:.8125rem;">{{ $txn['Country'] ?? '—' }}</span>
                    </div>
                    @else
                    <div style="padding:1rem 0;font-size:.8125rem;color:var(--color-text-muted);">لا توجد بيانات من البوابة بعد.</div>
                    @endif
                </div>

            </div>
        </div>
        @endforeach
    </div>
    @endif

    {{-- Bookings --}}
    <div class="bookings-card">
        <div class="bookings-card-header">
            <div style="display:flex;align-items:center;gap:.625rem;">
                <div class="detail-card-header-icon">
                    <svg width="16" height="16" fill="none" stroke="var(--color-text-muted)" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                </div>
                <h3>{{ __('admin.linked_bookings') }}</h3>
            </div>
            <span class="count-chip">{{ $subscription->bookings->count() }}</span>
        </div>

        @if($subscription->bookings->count())
            <div style="overflow-x:auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('common.id') }}</th>
                            <th>{{ __('common.date') }}</th>
                            <th>{{ __('common.status') }}</th>
                            <th>{{ __('admin.reports') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($subscription->bookings as $booking)
                            <tr>
                                <td>
                                    <span style="font-family:monospace;font-size:.8rem;color:var(--color-text-muted);background:var(--color-bg-subtle,#f5f5f7);padding:.15rem .4rem;border-radius:.35rem;">#{{ $booking->id }}</span>
                                </td>
                                <td style="font-size:.8125rem;font-weight:500;">{{ $booking->scheduled_date?->format('Y/m/d') }}</td>
                                <td><x-badge :type="$booking->status->color()" dot>{{ $booking->status->label() }}</x-badge></td>
                                <td>
                                    @if($booking->report)
                                        <x-badge :type="$booking->report->status->color()">{{ $booking->report->status->label() }}</x-badge>
                                    @else
                                        <span style="color:var(--color-text-muted);font-size:.8rem;">—</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('bookings.show', $booking) }}" class="btn btn-secondary btn-sm">{{ __('common.view') }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="empty-state">
                <div class="empty-state-icon">
                    <svg width="22" height="22" fill="none" stroke="var(--color-text-muted)" stroke-width="1.5" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                </div>
                <p>{{ __('admin.no_bookings') }}</p>
            </div>
        @endif
    </div>

</div>

@endsection
