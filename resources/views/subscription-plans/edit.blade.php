@extends('layouts.app')
@section('title', __('admin.edit_plan'))
@section('page-title', __('admin.subscription_plans'))
@section('content')
<a href="{{ route('subscription-plans.index') }}" class="back-link">
    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
    {{ __('common.back') }}
</a>
<div class="form-page">
    <div class="form-card">
        <div class="form-card-header">
            <div class="form-card-icon">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            </div>
            <div>
                <h2 class="form-card-title">{{ __('admin.edit_plan') }}</h2>
                <p class="form-card-subtitle">{{ $plan->name }}</p>
            </div>
        </div>
        <form method="POST" action="{{ route('subscription-plans.update', $plan) }}" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="form-card-body">
                <div>
                    <div class="section-divider">الاسم</div>
                    <div class="form-grid-2" style="margin-top:.75rem;">
                        <div class="form-group">
                            <label class="form-label">{{ __('admin.name_ar') }} <span style="color:var(--color-danger)">*</span></label>
                            <input type="text" name="name_ar" class="form-input {{ $errors->has('name_ar') ? 'error' : '' }}" value="{{ old('name_ar', $plan->getTranslation('name','ar')) }}" required>
                            @error('name_ar')<span class="form-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="form-group">
                            <label class="form-label">{{ __('admin.name_en') }} <span style="color:var(--color-danger)">*</span></label>
                            <input type="text" name="name_en" class="form-input {{ $errors->has('name_en') ? 'error' : '' }}" value="{{ old('name_en', $plan->getTranslation('name','en')) }}" required>
                            @error('name_en')<span class="form-error">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">{{ __('admin.plan_type') }} <span style="color:var(--color-danger)">*</span></label>
                    <select name="type" class="form-input" required>
                        @foreach($types as $type)
                            <option value="{{ $type->value }}" {{ old('type', $plan->type->value) === $type->value ? 'selected' : '' }}>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                    @error('type')<span class="form-error">{{ $message }}</span>@enderror
                </div>
                <div>
                    <div class="section-divider">التسعير</div>
                    <div class="form-group" style="margin-top:.75rem;">
                        <label class="form-label">{{ __('admin.origin_prices') }} <span style="color:var(--color-danger)">*</span></label>
                        <div style="overflow-x:auto;border:1px solid var(--color-border);border-radius:var(--radius-md);">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>{{ __('admin.origins') }}</th>
                                        <th>{{ __('admin.base_price') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($origins as $origin)
                                        @php
                                            $originPrice = $plan->originPrices->firstWhere('manufacturer_origin_id', $origin->id);
                                            $originPriceValue = $originPrice?->is_active ? $originPrice->base_price : null;
                                        @endphp
                                        <tr>
                                            <td style="font-weight:600;">{{ $origin->name }}</td>
                                            <td>
                                                <div class="input-addon-wrap">
                                                    <span class="input-addon">ر.س</span>
                                                    <input type="number" name="origin_prices[{{ $origin->id }}]" class="form-input" value="{{ old('origin_prices.' . $origin->id, $originPriceValue) }}" min="0" step="0.01">
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <span class="form-hint">{{ __('admin.origin_prices_hint') }}</span>
                        @error('origin_prices')<span class="form-error">{{ $message }}</span>@enderror
                        @error('origin_prices.*')<span class="form-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-grid-2" style="margin-top:.75rem;">
                        <div class="form-group">
                            <label class="form-label">{{ __('admin.towing_full_price') }}</label>
                            <div class="input-addon-wrap">
                                <span class="input-addon">ر.س</span>
                                <input type="number" class="form-input" value="{{ $towingFullPrice }}" disabled>
                            </div>
                            <span class="form-hint">{{ __('admin.full_price_readonly_hint') }}</span>
                        </div>
                        <div class="form-group">
                            <label class="form-label">{{ __('admin.towing_price') }}</label>
                            <div class="input-addon-wrap">
                                <span class="input-addon">ر.س</span>
                                <input type="number" name="towing_price" class="form-input" value="{{ old('towing_price', ((float) $plan->towing_price > 0 ? $plan->towing_price : $defaultTowingPrice)) }}" min="0" step="0.01">
                            </div>
                            <span class="form-hint">{{ __('admin.towing_price_settings_hint') }}</span>
                        </div>
                        <div class="form-group">
                            <label class="form-label">{{ __('admin.rental_daily_rate') }}</label>
                            <div class="input-addon-wrap">
                                <span class="input-addon">ر.س</span>
                                <input type="number" class="form-input" value="{{ $rentalDailyRate }}" disabled>
                            </div>
                            <span class="form-hint">{{ __('admin.full_price_readonly_hint') }}</span>
                        </div>
                        <div class="form-group">
                            <label class="form-label">{{ __('admin.rental_car_price') }}</label>
                            <div class="input-addon-wrap">
                                <span class="input-addon">ر.س</span>
                                <input type="number" name="rental_car_price" class="form-input" value="{{ old('rental_car_price', ((float) $plan->rental_car_price > 0 ? $plan->rental_car_price : $defaultRentalCarPrice)) }}" min="0" step="0.01">
                            </div>
                            <span class="form-hint">{{ __('admin.rental_price_settings_hint') }}</span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">{{ __('admin.inspection_fee') }}</label>
                        <div class="input-addon-wrap">
                            <span class="input-addon">ر.س</span>
                            <input type="number" name="inspection_fee" class="form-input" value="{{ old('inspection_fee', $plan->inspection_fee) }}" min="0" step="0.01">
                        </div>
                        <span class="form-hint">رسوم فحص السيارة للتفعيل الفوري</span>
                    </div>
                </div>
                <div>
                    <div class="section-divider">صور تفاصيل الباقة</div>
                    <div class="form-grid-2" style="margin-top:.75rem;">
                        <div class="form-group">
                            <label class="form-label">صورة التفاصيل (عربي)</label>
                            @if($plan->image_ar)
                                <div style="margin-bottom:.5rem;">
                                    <img src="{{ asset($plan->image_ar) }}" alt="صورة عربي" style="max-width:200px;border-radius:var(--radius-md);border:1px solid var(--color-border);">
                                </div>
                            @endif
                            <input type="file" name="image_ar" class="form-input" accept="image/jpeg,image/png,image/webp">
                            <span class="form-hint">اتركه فارغاً للإبقاء على الصورة الحالية</span>
                            @error('image_ar')<span class="form-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="form-group">
                            <label class="form-label">صورة التفاصيل (English)</label>
                            @if($plan->image_en)
                                <div style="margin-bottom:.5rem;">
                                    <img src="{{ asset($plan->image_en) }}" alt="English image" style="max-width:200px;border-radius:var(--radius-md);border:1px solid var(--color-border);">
                                </div>
                            @endif
                            <input type="file" name="image_en" class="form-input" accept="image/jpeg,image/png,image/webp">
                            <span class="form-hint">Leave empty to keep current image</span>
                            @error('image_en')<span class="form-error">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </div>
                <label class="toggle-row">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $plan->is_active) ? 'checked' : '' }}>
                    <div class="toggle-label">
                        <span class="toggle-label-title">{{ __('admin.plan_active') }}</span>
                        <span class="toggle-label-hint">الباقة ستظهر للمستخدمين في التطبيق</span>
                    </div>
                    <div class="toggle-switch"></div>
                </label>
            </div>
            <div class="form-card-footer">
                <button type="submit" class="btn btn-primary">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                    {{ __('common.save') }}
                </button>
                <a href="{{ route('subscription-plans.index') }}" class="btn btn-secondary">{{ __('common.cancel') }}</a>
            </div>
        </form>
    </div>
</div>
@endsection
