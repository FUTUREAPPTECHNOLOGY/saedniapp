<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class SendRegisterOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'  => ['nullable', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^(\+?966)?5[0-9]{8}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'  => __('validation.required', ['attribute' => __('common.name')]),
            'phone.required' => __('validation.required', ['attribute' => __('common.phone')]),
            'phone.regex'    => __('validation.phone_format'),
        ];
    }
}
