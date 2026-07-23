<?php

namespace App\Http\Resources;

use App\Enums\PaymentStatus;
use App\Support\PaymentInfo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CarRentalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $payment = $this->relationLoaded('payments')
            ? $this->payments
                ->where('status', PaymentStatus::PENDING)
                ->sortByDesc('created_at')
                ->first()
            : null;

        return [
            'id'           => $this->id,
            'booking_id'   => $this->booking_id,
            'status'       => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
                'color' => $this->status->color(),
            ],
            'replacement_car' => $this->whenLoaded(
                'replacementCar',
                fn () => $this->replacementCar ? new ReplacementCarResource($this->replacementCar) : null,
            ),
            'daily_rate'   => $this->daily_rate,
            'started_at'   => $this->started_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'returned_at'  => $this->returned_at?->toIso8601String(),
            'total_days'   => $this->total_days,
            'total_amount' => $this->total_amount,
            'delivery_notes' => $this->delivery_notes,
            'return_notes' => $this->return_notes,
            'payment_info' => PaymentInfo::fromPayment($payment),
            'created_at'   => $this->created_at?->toIso8601String(),
        ];
    }
}
