<?php

namespace App\Http\Requests\Report;

use Illuminate\Foundation\Http\FormRequest;

class RespondToReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'approved'         => ['required', 'boolean'],
            'rejection_reason' => ['required_if:approved,false', 'nullable', 'string', 'max:500'],
        ];
    }
}
