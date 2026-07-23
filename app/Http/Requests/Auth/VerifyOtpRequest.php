<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class VerifyOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone'       => ['required', 'string', 'regex:/^(\+?966)?5[0-9]{8}$/'],
            'code'        => ['required', 'string', 'size:6'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => __('validation.required', ['attribute' => __('common.phone')]),
            'phone.regex'    => __('validation.phone_format'),
            'code.required'  => __('validation.required', ['attribute' => __('common.code')]),
            'code.size'      => __('validation.digits', ['attribute' => __('common.code'), 'digits' => 6]),
        ];
    }
}
