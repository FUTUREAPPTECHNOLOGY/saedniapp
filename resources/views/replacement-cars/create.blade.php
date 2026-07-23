@extends('layouts.app')

@section('title', __('admin.add_replacement_car'))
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
                        <rect x="1" y="3" width="15" height="13" rx="2"/><path d="M16 8h4l3 5v3h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
                    </svg>
                </div>
                <div>
                    <h2 class="form-card-title">{{ __('admin.add_replacement_car') }}</h2>
                    <p class="form-card-subtitle">{{ __('admin.replacement_cars') }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('replacement-cars.store') }}">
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
