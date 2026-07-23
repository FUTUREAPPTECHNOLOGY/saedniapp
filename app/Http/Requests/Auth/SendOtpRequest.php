<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class SendOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone'  => ['required', 'string', 'regex:/^(\+?966)?5[0-9]{8}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => __('validation.required', ['attribute' => __('common.phone')]),
            'phone.regex'    => __('validation.phone_format'),
        ];
    }
}
