<?php

namespace App\DTOs\Subscription;

use App\DTOs\BaseDTO;
use App\Enums\ActivationType;
use Illuminate\Foundation\Http\FormRequest;

final class SubscribeDTO extends BaseDTO
{
    public function __construct(
        public readonly int            $vehicleId,
        public readonly int            $planId,
        public readonly ActivationType $activationType,
        public readonly bool           $includesTowingService,
        public readonly bool           $includesRentalCar,
    ) {}

    public static function fromRequest(FormRequest $request): static
    {
        return new self(
            vehicleId:             $request->validated('vehicle_id'),
            planId:                $request->validated('plan_id'),
            activationType:        ActivationType::from($request->validated('activation_type', 'delayed')),
            includesTowingService: (bool) $request->validated('includes_towing', false),
            includesRentalCar:     (bool) $request->validated('includes_rental_car', false),
        );
    }
}
