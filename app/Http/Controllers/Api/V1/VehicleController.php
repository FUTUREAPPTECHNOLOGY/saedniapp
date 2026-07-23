<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Vehicle\StoreVehicle;
use App\Actions\Vehicle\UpdateVehicle;
use App\DTOs\Vehicle\VehicleDTO;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Vehicle\StoreVehicleRequest;
use App\Http\Requests\Vehicle\UpdateVehicleRequest;
use App\Http\Resources\VehicleResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VehicleController extends BaseApiController
{
    public function __construct(
        private readonly StoreVehicle  $storeVehicle,
        private readonly UpdateVehicle $updateVehicle,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $vehicles = $request->user()
            ->vehicles()
            ->with(['origin', 'brand', 'carModel', 'activeSubscription.plan'])
            ->get();

        return $this->success(VehicleResource::collection($vehicles));
    }

    public function show(Request $request, int $vehicle): JsonResponse
    {
        $vehicle = $request->user()
            ->vehicles()
            ->with(['origin', 'brand', 'carModel', 'activeSubscription.plan'])
            ->findOrFail($vehicle);

        return $this->success(new VehicleResource($vehicle));
    }

    public function store(StoreVehicleRequest $request): JsonResponse
    {
        $vehicle = $this->storeVehicle->execute(
            $request->user(),
            VehicleDTO::fromRequest($request),
        );

        return $this->success(
            new VehicleResource($vehicle->load(['origin', 'brand', 'carModel'])),
            __('messages.vehicle_created'),
            201
        );
    }

    public function update(UpdateVehicleRequest $request, int $vehicle): JsonResponse
    {
        $vehicle = $request->user()->vehicles()->findOrFail($vehicle);

        $vehicle = $this->updateVehicle->execute($vehicle, VehicleDTO::fromRequest($request));

        return $this->success(
            new VehicleResource($vehicle->load(['origin', 'brand', 'carModel'])),
            __('messages.vehicle_updated')
        );
    }

    public function destroy(Request $request, int $vehicle): JsonResponse
    {
        $vehicle = $request->user()->vehicles()->findOrFail($vehicle);

        // Prevent deletion if vehicle has an active/pending subscription
        $hasActiveSubscription = $vehicle->subscriptions()
            ->whereIn('status', [
                SubscriptionStatus::PENDING->value,
                SubscriptionStatus::PENDING_INSPECTION->value,
                SubscriptionStatus::INSPECTED->value,
                SubscriptionStatus::ACTIVE->value,
            ])
            ->exists();

        if ($hasActiveSubscription) {
            return $this->error(__('messages.vehicle_has_active_subscription'), 422);
        }

        $vehicle->delete();

        return $this->noContent();
    }
}
