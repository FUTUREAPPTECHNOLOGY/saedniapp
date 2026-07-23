@extends('layouts.app')

@section('title', __('admin.replacement_cars'))
@section('page-title', __('admin.replacement_cars'))

@section('content')
    <div class="page-header" style="display:flex;align-items:center;justify-content:space-between;">
        <div>
            <h1 class="page-title">{{ __('admin.replacement_cars') }}</h1>
            <p class="page-subtitle">{{ __('admin.manage_replacement_cars') }}</p>
        </div>
        <a href="{{ route('replacement-cars.create') }}" class="btn btn-primary">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
            {{ __('admin.add_replacement_car') }}
        </a>
    </div>

    <div class="card">
        <div style="overflow-x:auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('admin.car') }}</th>
                        <th>{{ __('admin.plate_number') }}</th>
                        <th>{{ __('admin.vin') }}</th>
                        <th>{{ __('admin.rental_daily_price') }}</th>
                        <th>{{ __('common.status') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($replacementCars as $car)
                        <tr>
                            <td>
                                <strong>{{ $car->displayName() }}</strong>
                                <div style="font-size:.8125rem;color:var(--color-text-muted);">
                                    {{ $car->brand?->name ?? $car->brand_name }}
                                    @if($car->color) · {{ $car->color }} @endif
                                </div>
                            </td>
                            <td style="font-weight:700;">{{ $car->plate_number }}</td>
                            <td>{{ $car->vin ?? '—' }}</td>
                            <td>
                                {{ $car->daily_rate ? number_format((float) $car->daily_rate, 2) . ' ' . __('admin.sar_per_day') : '—' }}
                            </td>
                            <td><x-badge :type="$car->status->color()" dot>{{ $car->status->label() }}</x-badge></td>
                            <td>
                                <div style="display:flex;gap:.5rem;justify-content:flex-end;">
                                    <a href="{{ route('replacement-cars.edit', $car) }}" class="btn btn-secondary btn-sm">{{ __('common.edit') }}</a>
                                    <form method="POST" action="{{ route('replacement-cars.destroy', $car) }}" onsubmit="return confirm('{{ __('common.are_you_sure') }}')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">{{ __('common.delete') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align:center;padding:3rem;color:var(--color-text-muted);">
                                {{ __('admin.no_replacement_cars') }} — <a href="{{ route('replacement-cars.create') }}" style="color:var(--color-primary);">{{ __('admin.add_replacement_car') }}</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($replacementCars->hasPages())
        <div style="margin-top:1rem;">{{ $replacementCars->links() }}</div>
    @endif
@endsection
