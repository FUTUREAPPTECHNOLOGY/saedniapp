@extends('layouts.app')
@section('title', __('admin.models'))
@section('page-title', __('admin.car_data'))

@section('content')

    <div style="max-width:720px;">

        <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.5rem;">
            <a href="{{ route('car-lookups.brands', $brand->manufacturer_origin_id) }}" style="color:var(--color-text-muted);display:flex;align-items:center;">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
            </a>
            <div>
                <h1 class="page-title" style="margin:0;">{{ __('admin.models_for', ['name' => $brand->name]) }}</h1>
                <p class="page-subtitle" style="margin:.25rem 0 0;">{{ trans_choice('admin.registered_models_count', $models->count(), ['count' => $models->count()]) }}</p>
            </div>
        </div>

        {{-- Add form --}}
        <div class="card" style="padding:1.5rem;margin-bottom:1.25rem;">
            <h3 style="font-size:.875rem;font-weight:700;color:var(--color-dark);margin:0 0 1rem;">{{ __('admin.add_model') }}</h3>
            <form method="POST" action="{{ route('car-lookups.models.store', $brand) }}"
                  style="display:grid;grid-template-columns:1fr 1fr auto;gap:.75rem;align-items:end;">
                @csrf
                <div>
                    <label class="form-label">{{ __('admin.name_ar') }}</label>
                    <input type="text" name="name_ar" class="form-input" placeholder="{{ __('admin.model_name_ar_placeholder') }}" required>
                </div>
                <div>
                    <label class="form-label">{{ __('admin.name_en') }}</label>
                    <input type="text" name="name_en" class="form-input" placeholder="{{ __('admin.model_name_en_placeholder') }}" required>
                </div>
                <button type="submit" class="btn btn-primary">{{ __('common.add') }}</button>
            </form>
        </div>

        <div class="card">
            <div style="overflow-x:auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('admin.model_ar') }}</th>
                            <th>{{ __('admin.model_en') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($models as $model)
                            <tr>
                                <td style="font-weight:600;">{{ $model->getTranslation('name','ar') }}</td>
                                <td style="color:var(--color-text-muted);">{{ $model->getTranslation('name','en') }}</td>
                                <td>
                                    <form method="POST" action="{{ route('car-lookups.models.destroy', $model) }}"
                                          onsubmit="return confirm('{{ __('admin.confirm_delete_model') }}')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">{{ __('common.delete') }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" style="text-align:center;padding:2rem;color:var(--color-text-muted);">{{ __('admin.no_models') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

@endsection
