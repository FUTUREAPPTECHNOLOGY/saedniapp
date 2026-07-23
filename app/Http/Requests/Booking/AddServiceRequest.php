<?php

namespace App\Http\Requests\Booking;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'service'         => ['required', Rule::in(['towing', 'rental_car'])],
            'pickup_location' => ['nullable', 'string', 'max:500'],
        ];
    }
}
