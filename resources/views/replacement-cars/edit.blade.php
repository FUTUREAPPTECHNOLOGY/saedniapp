@extends('layouts.app')

@section('title', __('admin.edit_replacement_car'))
@section('page-title', __('admin.replacement_cars'))

@section('content')
    <a href="{{ route('replacement-cars.index') }}" class="back-link">
        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
        {{ __('common.back') }}
    </a>

    <div class="form-page">
        <div class="form-card">
            <div class="form-card-header">
                <div class="form-card-icon">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/>
                    </svg>
                </div>
                <div>
                    <h2 class="form-card-title">{{ __('admin.edit_replacement_car') }}</h2>
                    <p class="form-card-subtitle">
                        {{ $replacementCar->displayName() }} — {{ $replacementCar->plate_number }}
                    </p>
                </div>
            </div>

            <form method="POST" action="{{ route('replacement-cars.update', $replacementCar) }}">
                @method('PUT')
                @include('replacement-cars._form')

                <div class="form-card-footer">
                    <button type="submit" class="btn btn-primary">
                        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                        {{ __('common.save') }}
                    </button>
                    <a href="{{ route('replacement-cars.index') }}" class="btn btn-secondary">{{ __('common.cancel') }}</a>
                </div>
            </form>
        </div>
    </div>
@endsection
