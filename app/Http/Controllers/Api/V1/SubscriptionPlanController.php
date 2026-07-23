<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Resources\SubscriptionPlanResource;
use App\Models\SubscriptionPlan;
use App\Models\Vehicle;
use App\Services\SubscriptionPlanPricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionPlanController extends BaseApiController
{
    public function __construct(
        private readonly SubscriptionPlanPricingService $pricingService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
        ]);

        if ($request->filled('vehicle_id')) {
            $user = $request->user('sanctum');

            if (!$user) {
                return $this->error(__('messages.unauthenticated'), 401);
            }

            $vehicle = Vehicle::where('user_id', $user->id)
                ->findOrFail($request->integer('vehicle_id'));

            if (!$vehicle->manufacturer_origin_id) {
                return $this->success(SubscriptionPlanResource::collection(collect()));
            }

            $plans = $this->pricingService
                ->availablePlansForVehicle($vehicle)
                ->get()
                ->map(fn (SubscriptionPlan $plan) => $this->pricingService->applyEffectivePrice($plan, $vehicle));

            return $this->success(SubscriptionPlanResource::collection($plans));
        }

        $plans = SubscriptionPlan::active()->get();

        return $this->success(SubscriptionPlanResource::collection($plans));
    }
}
