<?php

namespace App\Http\Requests\Vehicle;

use App\Enums\VehicleType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $vehicleId = $this->route('vehicle');

        return [
            'manufacturer_origin_id' => ['required', 'integer', 'exists:manufacturer_origins,id'],
            'car_brand_id'           => ['required', 'integer', 'exists:car_brands,id'],
            'car_model_id'           => ['required', 'integer', 'exists:car_models,id'],
            'year'                   => ['required', 'integer', 'min:1990', 'max:' . (date('Y') + 1)],
            'vehicle_type'           => ['required', 'string', Rule::in(VehicleType::values())],
            'vin'                    => ['required', 'string', 'max:17', Rule::unique('vehicles', 'vin')->ignore($vehicleId)],
            'plate_number'           => ['nullable', 'string', 'max:20'],
        ];
    }
}
