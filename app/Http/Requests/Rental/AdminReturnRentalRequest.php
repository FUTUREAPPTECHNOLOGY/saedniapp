<?php

namespace App\Http\Requests\Rental;

use Illuminate\Foundation\Http\FormRequest;

class AdminReturnRentalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') === true;
    }

    public function rules(): array
    {
        return [
            'total_days' => ['required', 'integer', 'min:1', 'max:365'],
            'return_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
