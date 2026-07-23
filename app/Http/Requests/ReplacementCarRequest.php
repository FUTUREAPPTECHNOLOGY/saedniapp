<?php

namespace App\Http\Requests;

use App\Enums\ReplacementCarStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReplacementCarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $replacementCar = $this->route('replacement_car');

        return [
            'car_brand_id' => ['required', 'integer', 'exists:car_brands,id'],
            'car_model_id' => [
                'required',
                'integer',
                Rule::exists('car_models', 'id')->where('car_brand_id', (int) $this->input('car_brand_id')),
            ],
            'year'         => ['nullable', 'integer', 'min:1990', 'max:' . ((int) date('Y') + 1)],
            'plate_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('replacement_cars', 'plate_number')->ignore($replacementCar),
            ],
            'vin'          => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('replacement_cars', 'vin')->ignore($replacementCar),
            ],
            'color'        => ['nullable', 'string', 'max:50'],
            'daily_rate'   => ['nullable', 'numeric', 'min:0'],
            'status'       => ['required', Rule::enum(ReplacementCarStatus::class)],
            'notes'        => ['nullable', 'string', 'max:2000'],
        ];
    }
}
