<?php

namespace App\Actions\Vehicle;

use App\DTOs\Vehicle\VehicleDTO;
use App\Models\Vehicle;

class UpdateVehicle
{
    public function execute(Vehicle $vehicle, VehicleDTO $dto): Vehicle
    {
        $vehicle->update([
            'manufacturer_origin_id' => $dto->manufacturerOriginId,
            'car_brand_id'           => $dto->carBrandId,
            'car_model_id'           => $dto->carModelId,
            'year'                   => $dto->year,
            'vehicle_type'           => $dto->vehicleType,
            'vin'                    => $dto->vin,
            'plate_number'           => $dto->plateNumber,
        ]);

        return $vehicle->fresh(['origin', 'brand', 'carModel']);
    }
}
