<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                   => $this->id,
            'vehicle_id'           => $this->subscription?->vehicle_id,
            'user_subscription_id'  => $this->user_subscription_id,
            'status'               => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
                'color' => $this->status->color(),
            ],
            'scheduled_date'       => $this->scheduled_date?->toDateString(),
            'scheduled_time'       => $this->scheduled_time,
            'time_period'          => $this->time_period ? [
                'value' => $this->time_period->value,
                'label' => $this->time_period->label(),
            ] : null,
            'towing_requested'     => $this->towing_requested,
            'towing_cost'          => $this->towing_cost,
            'towing_paid'          => $this->towing_paid,
            'rental_car_requested' => $this->rental_car_requested,
            'pickup_location'      => $this->pickup_location,
            'notes'                => $this->notes,
            'admin_notes'          => $this->when(auth()->user()?->hasRole('admin'), $this->admin_notes),
            'confirmed_at'         => $this->confirmed_at?->toIso8601String(),
            'completed_at'         => $this->completed_at?->toIso8601String(),
            'cancelled_at'         => $this->cancelled_at?->toIso8601String(),
            'rental'               => $this->rental_car_requested
                ? $this->whenLoaded('rental', fn () => $this->rental ? new CarRentalResource($this->rental) : null)
                : null,
            'report'               => $this->whenLoaded('report', fn() => new ReportResource($this->report)),
            'created_at'           => $this->created_at?->toIso8601String(),
        ];
    }
}
