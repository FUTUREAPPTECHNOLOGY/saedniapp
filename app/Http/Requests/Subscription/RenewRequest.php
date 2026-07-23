<?php

namespace App\Http\Requests\Subscription;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RenewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'vehicle_id'          => ['required', 'integer', Rule::exists('vehicles', 'id')->where('user_id', $this->user()->id)],
            'plan_id'             => ['nullable', 'integer', 'exists:subscription_plans,id,is_active,1'],
            'includes_towing'     => ['nullable', 'boolean'],
            'includes_rental_car' => ['nullable', 'boolean'],
        ];
    }
}
