<?php

namespace App\Actions\Subscription;

use App\DTOs\Subscription\SubscribeDTO;
use App\Enums\ActivationType;
use App\Enums\SubscriptionStatus;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;
use App\Services\SubscriptionPlanPricingService;
use Illuminate\Support\Facades\DB;

class Subscribe
{
    public function __construct(
        private readonly SubscriptionPlanPricingService $pricingService,
    ) {}

    public function execute(User $user, SubscribeDTO $dto): UserSubscription
    {
        return DB::transaction(function () use ($user, $dto) {
            $vehicle = $user->vehicles()
                ->whereKey($dto->vehicleId)
                ->firstOrFail();

            $plan = SubscriptionPlan::active()
                ->with(['originPrices' => fn ($query) => $query->active()
                    ->where('manufacturer_origin_id', $vehicle->manufacturer_origin_id)])
                ->findOrFail($dto->planId);

            $basePrice = $this->pricingService->basePriceForVehicle($plan, $vehicle);

            $totalPrice = $basePrice
                + ($dto->includesTowingService ? $plan->towing_price : 0)
                + ($dto->includesRentalCar ? $plan->rental_car_price : 0);

            if ($dto->activationType === ActivationType::IMMEDIATE) {
                // Immediate: user pays inspection fee first, visits center for inspection
                return UserSubscription::create([
                    'user_id'               => $user->id,
                    'vehicle_id'            => $dto->vehicleId,
                    'subscription_plan_id'  => $plan->id,
                    'status'                => SubscriptionStatus::PENDING_INSPECTION,
                    'activation_type'       => ActivationType::IMMEDIATE,
                    'includes_towing'       => $dto->includesTowingService,
                    'includes_rental_car'   => $dto->includesRentalCar,
                    'total_price'           => $totalPrice,
                    'towing_uses_remaining' => 0,
                    'starts_at'             => now(),
                ]);
            }

            // Delayed: user pays full subscription, waits 60 days for activation.
            return UserSubscription::create([
                'user_id'               => $user->id,
                'vehicle_id'            => $dto->vehicleId,
                'subscription_plan_id'  => $plan->id,
                'status'                => SubscriptionStatus::PENDING,
                'activation_type'       => ActivationType::DELAYED,
                'includes_towing'       => $dto->includesTowingService,
                'includes_rental_car'   => $dto->includesRentalCar,
                'total_price'           => $totalPrice,
                'towing_uses_remaining' => 0,
                'starts_at'             => now(),
            ]);
        });
    }
}
