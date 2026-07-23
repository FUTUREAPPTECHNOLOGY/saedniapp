<?php

namespace App\Http\Requests\Booking;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'vehicle_id'           => [
                'required',
                'integer',
                Rule::exists('vehicles', 'id')->where('user_id', $this->user()->id),
            ],
            'scheduled_date'       => ['required', 'date', 'after_or_equal:today'],
            'scheduled_time'       => ['nullable', 'date_format:H:i'],
            'time_period'          => ['required', Rule::in(['morning', 'evening'])],
            'notes'                => ['nullable', 'string', 'max:1000'],
            'towing_requested'     => ['nullable', 'boolean'],
            'rental_car_requested' => ['nullable', 'boolean'],
            'pickup_location'      => ['nullable', 'required_if:towing_requested,true', 'string', 'max:500'],
        ];
    }
}
