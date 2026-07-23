<?php

namespace App\DTOs\Vehicle;

use App\DTOs\BaseDTO;
use Illuminate\Foundation\Http\FormRequest;

final class VehicleDTO extends BaseDTO
{
    public function __construct(
        public readonly int    $manufacturerOriginId,
        public readonly int    $carBrandId,
        public readonly int    $carModelId,
        public readonly int    $year,
        public readonly string $vehicleType,
        public readonly string $vin,
        public readonly ?string $plateNumber,
    ) {}

    public static function fromRequest(FormRequest $request): static
    {
        return new self(
            manufacturerOriginId: $request->validated('manufacturer_origin_id'),
            carBrandId:           $request->validated('car_brand_id'),
            carModelId:           $request->validated('car_model_id'),
            year:                 $request->validated('year'),
            vehicleType:          $request->validated('vehicle_type'),
            vin:                  $request->validated('vin'),
            plateNumber:          $request->validated('plate_number'),
        );
    }
}
