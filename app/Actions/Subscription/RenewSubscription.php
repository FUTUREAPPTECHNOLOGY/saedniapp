<?php

namespace App\Actions\Subscription;

use App\Enums\ActivationType;
use App\DTOs\Subscription\RenewDTO;
use App\Enums\SubscriptionStatus;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;
use App\Services\SubscriptionPlanPricingService;
use Illuminate\Validation\ValidationException;

class RenewSubscription
{
    public function __construct(
        private readonly SubscriptionPlanPricingService $pricingService,
    ) {}

    public function execute(User $user, RenewDTO $dto): UserSubscription
    {
        // Find current subscription for this specific vehicle
        $current = UserSubscription::where('vehicle_id', $dto->vehicleId)
            ->where('user_id', $user->id)
            ->whereIn('status', [SubscriptionStatus::ACTIVE->value, SubscriptionStatus::EXPIRED->value])
            ->latest()
            ->first();

        if (!$current) {
            throw ValidationException::withMessages([
                'subscription' => [__('messages.no_subscription_to_renew')],
            ]);
        }

        $planId = $dto->newPlanId ?? $current->subscription_plan_id;
        $vehicle = $user->vehicles()
            ->whereKey($dto->vehicleId)
            ->firstOrFail();

        $plan = SubscriptionPlan::active()
            ->with(['originPrices' => fn ($query) => $query->active()
                ->where('manufacturer_origin_id', $vehicle->manufacturer_origin_id)])
            ->findOrFail($planId);

        $basePrice = $this->pricingService->basePriceForVehicle($plan, $vehicle);

        $totalPrice = $basePrice
            + ($dto->includesTowingService ? $plan->towing_price : 0)
            + ($dto->includesRentalCar ? $plan->rental_car_price : 0);

        // Renewal becomes active only after payment callback confirms it.
        $startsAt  = ($current->isActive() && $current->expires_at) ? $current->expires_at : now();
        $expiresAt = $startsAt->copy()->addYear();

        return UserSubscription::create([
            'user_id'              => $user->id,
            'vehicle_id'           => $dto->vehicleId,
            'subscription_plan_id' => $plan->id,
            'status'               => SubscriptionStatus::PENDING,
            'activation_type'      => ActivationType::IMMEDIATE,
            'includes_towing'      => $dto->includesTowingService,
            'includes_rental_car'  => $dto->includesRentalCar,
            'towing_uses_remaining' => 0,
            'total_price'          => $totalPrice,
            'inspection_fee_paid'  => false,
            'starts_at'            => $startsAt,
            'expires_at'           => $expiresAt,
            'renewed_from_id'      => $current->id,
        ]);
    }
}
