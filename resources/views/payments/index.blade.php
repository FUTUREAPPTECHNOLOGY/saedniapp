@extends('layouts.app')
@section('title', __('admin.payments'))
@section('page-title', __('admin.payments'))

@section('content')

    <div class="page-header">
        <h1 class="page-title">{{ __('admin.payments') }}</h1>
        <p class="page-subtitle">{{ __('admin.manage_payments') }}</p>
    </div>

    {{-- Stats --}}
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:1.75rem;">
        <div class="card" style="padding:1.25rem 1.5rem;">
            <p style="font-size:.75rem;color:var(--color-text-muted);margin:0 0 .35rem;font-weight:500;">{{ __('common.all') }}</p>
            <p style="font-size:1.5rem;font-weight:800;color:var(--color-dark);margin:0;">{{ number_format($stats['total']) }}</p>
        </div>
        <div class="card" style="padding:1.25rem 1.5rem;border-right:3px solid var(--color-success);">
            <p style="font-size:.75rem;color:var(--color-text-muted);margin:0 0 .35rem;font-weight:500;">{{ __('payment.paid') }}</p>
            <p style="font-size:1.5rem;font-weight:800;color:var(--color-success);margin:0;">{{ number_format($stats['paid']) }}</p>
        </div>
        <div class="card" style="padding:1.25rem 1.5rem;border-right:3px solid var(--color-warning);">
            <p style="font-size:.75rem;color:var(--color-text-muted);margin:0 0 .35rem;font-weight:500;">{{ __('payment.pending') }}</p>
            <p style="font-size:1.5rem;font-weight:800;color:var(--color-warning);margin:0;">{{ number_format($stats['pending']) }}</p>
        </div>
        <div class="card" style="padding:1.25rem 1.5rem;border-right:3px solid var(--color-danger);">
            <p style="font-size:.75rem;color:var(--color-text-muted);margin:0 0 .35rem;font-weight:500;">{{ __('payment.failed') }}</p>
            <p style="font-size:1.5rem;font-weight:800;color:var(--color-danger);margin:0;">{{ number_format($stats['failed']) }}</p>
        </div>
    </div>

    {{-- Filters --}}
    <form id="filter-form" method="GET" action="{{ route('payments.index') }}" style="margin-bottom:1.25rem;">

        {{-- Row 1: Status tabs + Date picker --}}
        <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:nowrap;margin-bottom:.75rem;">

            {{-- Status tabs --}}
            <div style="display:flex;gap:.5rem;align-items:center;overflow-x:auto;flex-shrink:1;min-width:0;padding-bottom:2px;">
                @foreach(['' => __('common.all'), 'paid' => __('payment.paid'), 'pending' => __('payment.pending'), 'failed' => __('payment.failed')] as $val => $lbl)
                    @php $params = array_filter(['status' => $val, 'purpose' => request('purpose'), 'date_from' => request('date_from'), 'date_to' => request('date_to')]); @endphp
                    <a href="{{ route('payments.index', $params) }}"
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
                    route="payments.index"
                    form-id="filter-form"
                    :date-from="request('date_from', '')"
                    :date-to="request('date_to', '')"
                    :status="request('status', '')"
                    :extra="request('purpose') ? ['purpose' => request('purpose')] : []"
                />
            </div>

        </div>

        {{-- Row 2: Purpose dropdown + Reset --}}
        <div style="display:flex;align-items:center;gap:.75rem;flex-wrap:wrap;">

            {{-- Purpose dropdown --}}
            <select name="purpose" class="form-input" style="width:auto;min-width:160px;height:38px;" onchange="this.form.submit()">
                <option value="">{{ __('payment.purpose') }}: {{ __('common.all') }}</option>
                @foreach(\App\Enums\PaymentPurpose::cases() as $p)
                    <option value="{{ $p->value }}" {{ request('purpose') === $p->value ? 'selected' : '' }}>
                        {{ $p->label() }}
                    </option>
                @endforeach
            </select>

            {{-- Reset --}}
            @if(request()->hasAny(['status','purpose','date_from','date_to']))
                <a href="{{ route('payments.index') }}"
                   style="display:inline-flex;align-items:center;height:38px;padding:0 .875rem;border-radius:10px;
                          border:1.5px solid var(--color-border);background:var(--color-surface);
                          color:var(--color-text-muted);font-size:.8125rem;font-weight:600;text-decoration:none;
                          transition:border-color .15s,color .15s;"
                   onmouseover="this.style.borderColor='#BABABA';this.style.color='var(--color-text)'"
                   onmouseout="this.style.borderColor='var(--color-border)';this.style.color='var(--color-text-muted)'">
                    {{ __('common.reset') }}
                </a>
            @endif

        </div>

        {{-- preserve status across purpose/date filter submissions --}}
        @if(request('status'))
            <input type="hidden" name="status" value="{{ request('status') }}">
        @endif

    </form>

    <div class="card">
        <div style="overflow-x:auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('admin.users') }}</th>
                        <th>{{ __('payment.purpose') }}</th>
                        <th>{{ __('common.amount') }}</th>
                        <th>{{ __('common.status') }}</th>
                        <th>{{ __('payment.invoice_id') }}</th>
                        <th>{{ __('common.date') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                        <tr>
                            <td>
                                @if($payment->user)
                                    <a href="{{ route('users.show', $payment->user) }}" style="text-decoration:none;">
                                        <div style="font-weight:600;color:var(--color-dark);">{{ $payment->user->name ?: '—' }}</div>
                                        <div style="font-size:.775rem;color:var(--color-text-muted);direction:ltr;text-align:start;">{{ $payment->user->phone }}</div>
                                    </a>
                                @else
                                    <span style="color:var(--color-text-muted);">—</span>
                                @endif
                                <div style="font-size:.725rem;color:var(--color-text-muted);margin-top:.2rem;">#{{ $payment->id }}</div>
                            </td>
                            <td>
                                <x-badge type="{{ match($payment->purpose?->value) {
                                    'subscription','renewal' => 'primary',
                                    'inspection_fee'         => 'info',
                                    'booking_towing'         => 'secondary',
                                    'rental'                 => 'warning',
                                    default                  => 'gray',
                                } }}">
                                    {{ $payment->purpose?->label() ?? '—' }}
                                </x-badge>
                            </td>
                            <td style="font-weight:700;color:var(--color-dark);">
                                {{ number_format($payment->amount, 2) }}
                                <span style="font-size:.75rem;color:var(--color-text-muted);">{{ $payment->currency }}</span>
                            </td>
                            <td>
                                <x-badge :type="$payment->status?->color()" dot>
                                    {{ $payment->status?->label() ?? '—' }}
                                </x-badge>
                            </td>
                            <td style="font-size:.775rem;color:var(--color-text-muted);direction:ltr;text-align:start;font-family:monospace;">
                                {{ $payment->invoice_id }}
                            </td>
                            <td style="font-size:.8125rem;color:var(--color-text-muted);">
                                <div>{{ $payment->created_at->format('Y/m/d H:i') }}</div>
                                @if($payment->paid_at)
                                    <div style="font-size:.725rem;margin-top:.2rem;">
                                        <span style="color:var(--color-success);">✓</span> {{ $payment->paid_at->format('Y/m/d H:i') }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('payments.show', $payment) }}" class="btn btn-secondary btn-sm">{{ __('common.view') }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center;padding:3rem;color:var(--color-text-muted);">
                                {{ __('payment.no_payments') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($payments->hasPages())
            <div style="padding:1rem 1.5rem;border-top:1px solid var(--color-border);">
                {{ $payments->links() }}
            </div>
        @endif
    </div>

@endsection
