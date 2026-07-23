<?php

namespace Database\Factories;

use App\Enums\VehicleType;
use App\Models\CarBrand;
use App\Models\CarModel;
use App\Models\ManufacturerOrigin;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

class VehicleFactory extends Factory
{
    protected $model = Vehicle::class;

    public function definition(): array
    {
        $brand = CarBrand::inRandomOrder()->first();
        $model = $brand
            ? CarModel::where('car_brand_id', $brand->id)->inRandomOrder()->first()
            : null;

        return [
            'manufacturer_origin_id' => $brand?->manufacturer_origin_id,
            'car_brand_id'           => $brand?->id,
            'car_model_id'           => $model?->id,
            'year'                   => fake()->numberBetween(2015, 2024),
            'vehicle_type'           => fake()->randomElement(VehicleType::values()),
            'vin'                    => strtoupper(fake()->bothify('?????##########??')),
            'plate_number'           => strtoupper(fake()->bothify('???-####')),
        ];
    }
}
