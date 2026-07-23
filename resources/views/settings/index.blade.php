@extends('layouts.app')
@section('title', __('admin.settings'))
@section('page-title', __('admin.settings'))

@section('content')

<div style="max-width: 760px; margin: 0 auto;">
    <form action="{{ route('settings.update') }}" method="POST">
        @csrf
        @method('PUT')

        {{-- Booking Capacity --}}
        <div class="card" style="margin-bottom: 1.25rem; overflow: hidden;">
            <div style="padding: 1.125rem 1.5rem; border-bottom: 1px solid var(--color-border); display: flex; align-items: center; gap: .75rem;">
                <div style="width: 36px; height: 36px; border-radius: var(--radius-md); background: rgba(231,49,21,.1); display: flex; align-items: center; justify-content: center; color: var(--color-primary); flex-shrink: 0;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/>
                        <line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                </div>
                <div>
                    <div style="font-weight: 700; font-size: .9375rem; color: var(--color-dark);">{{ __('admin.daily_booking_capacity') }}</div>
                    <div style="font-size: .8rem; color: var(--color-text-muted); margin-top: 1px;">{{ __('admin.daily_booking_capacity_hint') }}</div>
                </div>
            </div>
            <div style="padding: 1.375rem 1.5rem;">
                @php
                    $dayNames = [
                        0 => ['ar' => 'الأحد',     'en' => 'Sun'],
                        1 => ['ar' => 'الاثنين',   'en' => 'Mon'],
                        2 => ['ar' => 'الثلاثاء',  'en' => 'Tue'],
                        3 => ['ar' => 'الأربعاء',  'en' => 'Wed'],
                        4 => ['ar' => 'الخميس',    'en' => 'Thu'],
                        5 => ['ar' => 'الجمعة',    'en' => 'Fri'],
                        6 => ['ar' => 'السبت',     'en' => 'Sat'],
                    ];
                @endphp

                <div style="display: grid; grid-template-columns: repeat(7, 1fr); gap: .75rem;">
                    @foreach($dayNames as $dow => $day)
                        @php $val = old("daily_booking_capacity.{$dow}", $settings['daily_booking_capacities'][$dow]); @endphp
                        <div style="text-align: center;">
                            <div style="font-size: .7rem; font-weight: 700; color: var(--color-text-muted); margin-bottom: .5rem; text-transform: uppercase; letter-spacing: .04em;">
                                {{ $day['en'] }}
                            </div>
                            <div style="font-size: .8125rem; font-weight: 600; color: var(--color-text); margin-bottom: .5rem;">
                                {{ $day['ar'] }}
                            </div>
                            <input
                                type="number"
                                id="capacity_{{ $dow }}"
                                name="daily_booking_capacity[{{ $dow }}]"
                                value="{{ $val }}"
                                min="0" max="100" required
                                style="width: 100%; text-align: center; padding: .5rem .25rem; border: 1.5px solid {{ $val == 0 ? 'var(--color-border)' : 'var(--color-border)' }}; border-radius: var(--radius-md); font-size: .9375rem; font-weight: 700; color: {{ $val == 0 ? 'var(--color-text-muted)' : 'var(--color-dark)' }}; background: {{ $val == 0 ? '#F9FAFB' : 'var(--color-surface)' }}; outline: none; transition: border-color .15s, box-shadow .15s;"
                                onfocus="this.style.borderColor='var(--color-primary)';this.style.boxShadow='0 0 0 3px rgba(231,49,21,.12)'"
                                onblur="this.style.borderColor='var(--color-border)';this.style.boxShadow='none';this.style.background=this.value==0?'#F9FAFB':'var(--color-surface)';this.style.color=this.value==0?'var(--color-text-muted)':'var(--color-dark)'"
                            >
                            @error("daily_booking_capacity.{$dow}")
                                <span style="font-size: .7rem; color: var(--color-danger);">{{ $message }}</span>
                            @enderror
                        </div>
                    @endforeach
                </div>

                <div style="margin-top: 1rem; padding: .75rem 1rem; background: #F9FAFB; border-radius: var(--radius-md); font-size: .8125rem; color: var(--color-text-muted); display: flex; align-items: center; gap: .5rem;">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="flex-shrink:0;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    {{ __('admin.capacity_zero_hint') }}
                </div>
            </div>
        </div>

        {{-- Towing Prices --}}
        <div class="card" style="margin-bottom: 1.25rem; overflow: hidden;">
            <div style="padding: 1.125rem 1.5rem; border-bottom: 1px solid var(--color-border); display: flex; align-items: center; gap: .75rem;">
                <div style="width: 36px; height: 36px; border-radius: var(--radius-md); background: rgba(239,144,25,.12); display: flex; align-items: center; justify-content: center; color: var(--color-secondary); flex-shrink: 0;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M5 17H3a2 2 0 01-2-2V5a2 2 0 012-2h11a2 2 0 012 2v3"/><rect x="9" y="11" width="14" height="10" rx="2"/>
                        <circle cx="12" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                    </svg>
                </div>
                <div>
                    <div style="font-weight: 700; font-size: .9375rem; color: var(--color-dark);">{{ __('admin.towing_prices') }}</div>
                    <div style="font-size: .8rem; color: var(--color-text-muted); margin-top: 1px;">{{ __('admin.towing_prices_hint') }}</div>
                </div>
            </div>
            <div style="padding: 1.375rem 1.5rem;">
                <div style="display: grid; grid-template-columns: 1fr; gap: 1rem;">
                    <div>
                        <label for="towing_full_price" style="display: block; font-size: .8125rem; font-weight: 600; color: var(--color-text); margin-bottom: .375rem;">{{ __('admin.towing_full_price') }}</label>
                        <div style="display: flex; align-items: center; border: 1.5px solid var(--color-border); border-radius: var(--radius-md); overflow: hidden; transition: border-color .15s, box-shadow .15s;" onfocusin="this.style.borderColor='var(--color-primary)';this.style.boxShadow='0 0 0 3px rgba(231,49,21,.12)'" onfocusout="this.style.borderColor='var(--color-border)';this.style.boxShadow='none'">
                            <span style="padding: .6rem .875rem; background: #F9FAFB; color: var(--color-text-muted); font-size: .8125rem; font-weight: 600; border-inline-end: 1.5px solid var(--color-border); white-space: nowrap;">ر.س</span>
                            <input type="number" id="towing_full_price" name="towing_full_price"
                                value="{{ old('towing_full_price', $settings['towing_full_price']) }}"
                                step="0.01" min="0" required
                                style="flex: 1; padding: .6rem .875rem; border: none; outline: none; font-size: .875rem; color: var(--color-text); background: transparent;">
                        </div>
                        @error('towing_full_price') <span style="font-size: .75rem; color: var(--color-danger);">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Rental Prices --}}
        <div class="card" style="margin-bottom: 1.5rem; overflow: hidden;">
            <div style="padding: 1.125rem 1.5rem; border-bottom: 1px solid var(--color-border); display: flex; align-items: center; gap: .75rem;">
                <div style="width: 36px; height: 36px; border-radius: var(--radius-md); background: #DBEAFE; display: flex; align-items: center; justify-content: center; color: var(--color-info); flex-shrink: 0;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <rect x="1" y="3" width="15" height="13" rx="2"/><path d="M16 8h4l3 5v3h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
                    </svg>
                </div>
                <div>
                    <div style="font-weight: 700; font-size: .9375rem; color: var(--color-dark);">{{ __('admin.rental_prices') }}</div>
                    <div style="font-size: .8rem; color: var(--color-text-muted); margin-top: 1px;">{{ __('admin.rental_prices_hint') }}</div>
                </div>
            </div>
            <div style="padding: 1.375rem 1.5rem;">
                <div style="display: grid; grid-template-columns: 1fr; gap: 1rem;">
                    <div>
                        <label for="rental_daily_rate" style="display: block; font-size: .8125rem; font-weight: 600; color: var(--color-text); margin-bottom: .375rem;">{{ __('admin.rental_daily_rate') }}</label>
                        <div style="display: flex; align-items: center; border: 1.5px solid var(--color-border); border-radius: var(--radius-md); overflow: hidden;" onfocusin="this.style.borderColor='var(--color-primary)';this.style.boxShadow='0 0 0 3px rgba(231,49,21,.12)'" onfocusout="this.style.borderColor='var(--color-border)';this.style.boxShadow='none'">
                            <span style="padding: .6rem .875rem; background: #F9FAFB; color: var(--color-text-muted); font-size: .8125rem; font-weight: 600; border-inline-end: 1.5px solid var(--color-border); white-space: nowrap;">ر.س</span>
                            <input type="number" id="rental_daily_rate" name="rental_daily_rate"
                                value="{{ old('rental_daily_rate', $settings['rental_daily_rate']) }}"
                                step="0.01" min="0" required
                                style="flex: 1; padding: .6rem .875rem; border: none; outline: none; font-size: .875rem; color: var(--color-text); background: transparent;">
                        </div>
                        @error('rental_daily_rate') <span style="font-size: .75rem; color: var(--color-danger);">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div style="display: flex; justify-content: flex-end;">
            <button type="submit" class="btn btn-primary btn-lg">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/>
                    <polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/>
                </svg>
                {{ __('admin.save_settings') }}
            </button>
        </div>

    </form>
</div>

@endsection
