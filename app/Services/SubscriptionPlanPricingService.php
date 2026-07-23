<?php

namespace App\Services;

use App\Models\SubscriptionPlan;
use App\Models\SubscriptionPlanOriginPrice;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class SubscriptionPlanPricingService
{
    public function availablePlansForVehicle(Vehicle $vehicle): Builder
    {
        return SubscriptionPlan::active()
            ->whereHas('originPrices', function (Builder $query) use ($vehicle): void {
                $query->active()
                    ->where('manufacturer_origin_id', $vehicle->manufacturer_origin_id);
            })
            ->with(['originPrices' => function ($query) use ($vehicle): void {
                $query->active()
                    ->where('manufacturer_origin_id', $vehicle->manufacturer_origin_id);
            }]);
    }

    public function basePriceForVehicle(SubscriptionPlan $plan, Vehicle $vehicle): float
    {
        $price = $this->originPriceForVehicle($plan, $vehicle);

        if (!$price) {
            throw ValidationException::withMessages([
                'plan_id' => [__('messages.plan_not_available_for_vehicle_origin')],
            ]);
        }

        return (float) $price->base_price;
    }

    public function applyEffectivePrice(SubscriptionPlan $plan, Vehicle $vehicle): SubscriptionPlan
    {
        $price = $this->originPriceForVehicle($plan, $vehicle);

        if ($price) {
            $plan->setAttribute('effective_base_price', $price->base_price);
            $plan->setAttribute('effective_origin_id', $price->manufacturer_origin_id);
        }

        return $plan;
    }

    private function originPriceForVehicle(SubscriptionPlan $plan, Vehicle $vehicle): ?SubscriptionPlanOriginPrice
    {
        if (!$vehicle->manufacturer_origin_id) {
            return null;
        }

        if ($plan->relationLoaded('originPrices')) {
            return $plan->originPrices
                ->firstWhere('manufacturer_origin_id', $vehicle->manufacturer_origin_id);
        }

        return $plan->originPrices()
            ->active()
            ->where('manufacturer_origin_id', $vehicle->manufacturer_origin_id)
            ->first();
    }
}
