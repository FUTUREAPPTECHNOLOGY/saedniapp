<?php

namespace App\Http\Requests\Subscription;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubscribeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('activation_type')) {
            $this->merge([
                'activation_type' => strtolower((string) $this->input('activation_type')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'vehicle_id'          => ['required', 'integer', Rule::exists('vehicles', 'id')->where('user_id', $this->user()->id)],
            'plan_id'             => ['required', 'integer', Rule::exists('subscription_plans', 'id')->where('is_active', true)],
            'activation_type'     => ['required', Rule::in(['immediate', 'delayed'])],
            'includes_towing'     => ['nullable', 'boolean'],
            'includes_rental_car' => ['nullable', 'boolean'],
        ];
    }
}
