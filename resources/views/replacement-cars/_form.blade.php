@csrf

@php
    $car = $replacementCar ?? null;
    $selectedBrandId = old('car_brand_id', $car?->car_brand_id);
    $selectedModelId = old('car_model_id', $car?->car_model_id);
@endphp

<div class="form-card-body">
    <div>
        <div class="section-divider">{{ __('admin.vehicle_identity') }}</div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:1rem;">
            <x-forms.select name="car_brand_id" :label="__('admin.brand_name')" required>
                <option value="">{{ __('admin.select_brand') }}</option>
                @foreach($brands as $brand)
                    <option value="{{ $brand->id }}" @selected((int) $selectedBrandId === $brand->id)>
                        {{ $brand->name }}
                    </option>
                @endforeach
            </x-forms.select>

            <x-forms.select name="car_model_id" :label="__('admin.model_name')" required>
                <option value="">{{ __('admin.select_model') }}</option>
                @foreach($models as $model)
                    <option
                        value="{{ $model->id }}"
                        data-brand-id="{{ $model->car_brand_id }}"
                        @selected((int) $selectedModelId === $model->id)
                    >
                        {{ $model->name }}
                    </option>
                @endforeach
            </x-forms.select>

            <x-forms.input name="year" type="number" :label="__('admin.year')" :value="$car?->year" min="1990" :max="now()->year + 1" />
            <x-forms.input name="plate_number" :label="__('admin.plate_number')" :value="$car?->plate_number" required />
            <x-forms.input name="vin" :label="__('admin.vin')" :value="$car?->vin" />
            <x-forms.input name="color" :label="__('admin.color')" :value="$car?->color" />
        </div>
    </div>

    <div>
        <div class="section-divider">{{ __('admin.pricing_and_status') }}</div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem;">
            <x-forms.input
                name="daily_rate"
                type="number"
                :label="__('admin.rental_daily_price')"
                :value="$car?->daily_rate"
                :hint="__('admin.replacement_car_daily_rate_hint')"
                min="0"
                step="0.01"
            />

            <x-forms.select name="status" :label="__('common.status')" required>
                @foreach($statuses as $status)
                    <option value="{{ $status->value }}" @selected(old('status', $car?->status?->value ?? \App\Enums\ReplacementCarStatus::AVAILABLE->value) === $status->value)>
                        {{ $status->label() }}
                    </option>
                @endforeach
            </x-forms.select>
        </div>
    </div>

    <div>
        <div class="section-divider">{{ __('common.notes') }}</div>
        <x-forms.textarea name="notes" :label="__('common.notes')" :value="$car?->notes" rows="4" />
    </div>
</div>

@push('scripts')
    <script>
        (() => {
            const brandSelect = document.getElementById('car_brand_id');
            const modelSelect = document.getElementById('car_model_id');

            if (!brandSelect || !modelSelect) {
                return;
            }

            const syncModels = () => {
                const brandId = brandSelect.value;

                Array.from(modelSelect.options).forEach((option) => {
                    if (!option.value) {
                        option.hidden = false;
                        return;
                    }

                    const visible = option.dataset.brandId === brandId;
                    option.hidden = !visible;

                    if (!visible && option.selected) {
                        modelSelect.value = '';
                    }
                });
            };

            brandSelect.addEventListener('change', syncModels);
            syncModels();
        })();
    </script>
@endpush
