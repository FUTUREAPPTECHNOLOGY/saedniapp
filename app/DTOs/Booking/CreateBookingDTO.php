<?php

namespace App\DTOs\Booking;

use App\DTOs\BaseDTO;
use Illuminate\Foundation\Http\FormRequest;

final class CreateBookingDTO extends BaseDTO
{
    public function __construct(
        public readonly int     $vehicleId,
        public readonly string  $scheduledDate,
        public readonly ?string $scheduledTime,
        public readonly ?string $timePeriod,
        public readonly ?string $notes,
        public readonly bool    $towingRequested,
        public readonly bool    $rentalCarRequested,
        public readonly ?string $pickupLocation,
    ) {}

    public static function fromRequest(FormRequest $request): static
    {
        return new self(
            vehicleId:          (int) $request->validated('vehicle_id'),
            scheduledDate:      $request->validated('scheduled_date'),
            scheduledTime:      $request->validated('scheduled_time'),
            timePeriod:         $request->validated('time_period'),
            notes:              $request->validated('notes'),
            towingRequested:    (bool) $request->validated('towing_requested', false),
            rentalCarRequested: (bool) $request->validated('rental_car_requested', false),
            pickupLocation:     $request->validated('pickup_location'),
        );
    }
}
