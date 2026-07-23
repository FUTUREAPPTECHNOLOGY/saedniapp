<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingPaymentIntentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                   => $this->id,
            'scheduled_date'       => $this->scheduled_date?->toDateString(),
            'scheduled_time'       => $this->scheduled_time,
            'time_period'          => $this->time_period,
            'towing_requested'     => $this->towing_requested,
            'towing_cost'          => $this->towing_cost,
            'rental_car_requested' => $this->rental_car_requested,
            'pickup_location'      => $this->pickup_location,
            'notes'                => $this->notes,
            'status'               => $this->status,
            'expires_at'           => $this->expires_at?->toIso8601String(),
            'created_at'           => $this->created_at?->toIso8601String(),
        ];
    }
}
