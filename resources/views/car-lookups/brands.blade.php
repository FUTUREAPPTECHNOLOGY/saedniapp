@extends('layouts.app')
@section('title', __('admin.brands'))
@section('page-title', __('admin.car_data'))

@section('content')

    <div style="max-width:720px;">

        <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.5rem;">
            <a href="{{ route('car-lookups.origins') }}" style="color:var(--color-text-muted);display:flex;align-items:center;">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
            </a>
            <div>
                <h1 class="page-title" style="margin:0;">{{ __('admin.brands_for', ['name' => $origin->name]) }}</h1>
                <p class="page-subtitle" style="margin:.25rem 0 0;">{{ trans_choice('admin.registered_brands_count', $brands->count(), ['count' => $brands->count()]) }}</p>
            </div>
        </div>

        {{-- Add form --}}
        <div class="card" style="padding:1.5rem;margin-bottom:1.25rem;">
            <h3 style="font-size:.875rem;font-weight:700;color:var(--color-dark);margin:0 0 1rem;">{{ __('admin.add_brand') }}</h3>
            <form method="POST" action="{{ route('car-lookups.brands.store', $origin) }}"
                  style="display:grid;grid-template-columns:1fr 1fr auto;gap:.75rem;align-items:end;">
                @csrf
                <div>
                    <label class="form-label">{{ __('admin.name_ar') }}</label>
                    <input type="text" name="name_ar" class="form-input" placeholder="{{ __('admin.brand_name_ar_placeholder') }}" required>
                </div>
                <div>
                    <label class="form-label">{{ __('admin.name_en') }}</label>
                    <input type="text" name="name_en" class="form-input" placeholder="{{ __('admin.brand_name_en_placeholder') }}" required>
                </div>
                <button type="submit" class="btn btn-primary">{{ __('common.add') }}</button>
            </form>
        </div>

        <div class="card">
            <div style="overflow-x:auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('admin.brand') }}</th>
                            <th>{{ __('admin.models_count') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($brands as $brand)
                            <tr>
                                <td style="font-weight:600;">{{ $brand->name }}</td>
                                <td>
                                    <a href="{{ route('car-lookups.models', $brand) }}"
                                       style="color:var(--color-primary);font-weight:600;font-size:.8125rem;">
                                        {{ trans_choice('admin.models_count_value', $brand->models_count, ['count' => $brand->models_count]) }}
                                    </a>
                                </td>
                                <td>
                                    <div style="display:flex;gap:.5rem;">
                                        <a href="{{ route('car-lookups.models', $brand) }}" class="btn btn-secondary btn-sm">{{ __('admin.models') }}</a>
                                        <form method="POST" action="{{ route('car-lookups.brands.destroy', $brand) }}"
                                              onsubmit="return confirm('{{ __('admin.confirm_delete_brand') }}')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">{{ __('common.delete') }}</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" style="text-align:center;padding:2rem;color:var(--color-text-muted);">{{ __('admin.no_brands') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

@endsection
