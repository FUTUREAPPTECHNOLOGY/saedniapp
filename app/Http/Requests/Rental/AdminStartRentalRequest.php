<?php

namespace App\Http\Requests\Rental;

use App\Enums\ReplacementCarStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminStartRentalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'replacement_car_id' => [
                'required',
                'integer',
                Rule::exists('replacement_cars', 'id')->where('status', ReplacementCarStatus::AVAILABLE->value),
            ],
            'delivery_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
