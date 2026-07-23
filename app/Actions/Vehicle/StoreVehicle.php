<?php

namespace App\Actions\Vehicle;

use App\DTOs\Vehicle\VehicleDTO;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StoreVehicle
{
    private const MAX_VEHICLES_PER_USER = 2;

    public function execute(User $user, VehicleDTO $dto): Vehicle
    {
        return DB::transaction(function () use ($user, $dto) {
            $count = $user->vehicles()->lockForUpdate()->count();

            if ($count >= self::MAX_VEHICLES_PER_USER) {
                throw ValidationException::withMessages([
                    'vehicle' => [__('messages.max_vehicles_reached', ['max' => self::MAX_VEHICLES_PER_USER])],
                ]);
            }

            return Vehicle::create([
                'user_id'                => $user->id,
                'manufacturer_origin_id' => $dto->manufacturerOriginId,
                'car_brand_id'           => $dto->carBrandId,
                'car_model_id'           => $dto->carModelId,
                'year'                   => $dto->year,
                'vehicle_type'           => $dto->vehicleType,
                'vin'                    => $dto->vin,
                'plate_number'           => $dto->plateNumber,
            ]);
        });
    }
}
