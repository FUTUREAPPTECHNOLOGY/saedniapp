@extends('layouts.app')
@section('title', __('admin.origins'))
@section('page-title', __('admin.car_data'))

@section('content')

    <div style="max-width:720px;">

        <div class="page-header">
            <h1 class="page-title">{{ __('admin.origins') }}</h1>
            <p class="page-subtitle">{{ __('admin.origins_subtitle') }}</p>
        </div>

        {{-- Add form --}}
        <div class="card" style="padding:1.5rem;margin-bottom:1.25rem;">
            <h3 style="font-size:.875rem;font-weight:700;color:var(--color-dark);margin:0 0 1rem;">{{ __('admin.add_origin') }}</h3>
            <form method="POST" action="{{ route('car-lookups.origins.store') }}"
                  style="display:grid;grid-template-columns:1fr 1fr auto;gap:.75rem;align-items:end;">
                @csrf
                <div>
                    <label class="form-label">{{ __('admin.name_ar') }}</label>
                    <input type="text" name="name_ar" class="form-input" placeholder="{{ __('admin.origin_name_ar_placeholder') }}" required>
                </div>
                <div>
                    <label class="form-label">{{ __('admin.name_en') }}</label>
                    <input type="text" name="name_en" class="form-input" placeholder="{{ __('admin.origin_name_en_placeholder') }}" required>
                </div>
                <button type="submit" class="btn btn-primary">{{ __('common.add') }}</button>
            </form>
        </div>

        <div class="card">
            <div style="overflow-x:auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('common.name') }}</th>
                            <th>{{ __('admin.brands_count') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($origins as $origin)
                            <tr>
                                <td style="font-weight:600;">{{ $origin->name }}</td>
                                <td>
                                    <a href="{{ route('car-lookups.brands', $origin) }}"
                                       style="color:var(--color-primary);font-weight:600;font-size:.8125rem;">
                                        {{ trans_choice('admin.brands_count_value', $origin->brands_count, ['count' => $origin->brands_count]) }}
                                    </a>
                                </td>
                                <td>
                                    <div style="display:flex;gap:.5rem;">
                                        <a href="{{ route('car-lookups.brands', $origin) }}" class="btn btn-secondary btn-sm">{{ __('admin.brands') }}</a>
                                        <form method="POST" action="{{ route('car-lookups.origins.destroy', $origin) }}"
                                              onsubmit="return confirm('{{ __('admin.confirm_delete_origin') }}')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">{{ __('common.delete') }}</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" style="text-align:center;padding:2rem;color:var(--color-text-muted);">{{ __('admin.no_origins') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

@endsection
