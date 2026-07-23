<?php

namespace App\DTOs\Subscription;

use App\DTOs\BaseDTO;
use Illuminate\Foundation\Http\FormRequest;

final class RenewDTO extends BaseDTO
{
    public function __construct(
        public readonly int  $vehicleId,
        public readonly ?int $newPlanId,
        public readonly bool $includesTowingService,
        public readonly bool $includesRentalCar,
    ) {}

    public static function fromRequest(FormRequest $request): static
    {
        return new self(
            vehicleId:             $request->validated('vehicle_id'),
            newPlanId:             $request->validated('plan_id'),
            includesTowingService: (bool) $request->validated('includes_towing', false),
            includesRentalCar:     (bool) $request->validated('includes_rental_car', false),
        );
    }
}
