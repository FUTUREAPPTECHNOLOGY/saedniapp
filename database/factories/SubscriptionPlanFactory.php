<?php

namespace Database\Factories;

use App\Enums\PlanType;
use App\Models\ManufacturerOrigin;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionPlanOriginPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

class SubscriptionPlanFactory extends Factory
{
    protected $model = SubscriptionPlan::class;

    public function configure(): static
    {
        return $this->afterCreating(function (SubscriptionPlan $plan): void {
            ManufacturerOrigin::query()->each(function (ManufacturerOrigin $origin) use ($plan): void {
                SubscriptionPlanOriginPrice::firstOrCreate(
                    [
                        'subscription_plan_id'   => $plan->id,
                        'manufacturer_origin_id' => $origin->id,
                    ],
                    [
                        'base_price' => fake()->randomElement([1500, 2000, 2500, 3000, 3500]),
                        'is_active'  => true,
                    ]
                );
            });
        });
    }

    public function definition(): array
    {
        $type = fake()->randomElement(PlanType::cases());

        return [
            'type'             => $type->value,
            'name'             => ['ar' => $type->label() . ' ' . fake()->word(), 'en' => $type->value . ' ' . fake()->word()],
            'towing_price'     => fake()->randomElement([0, 200, 300, 500]),
            'rental_car_price' => fake()->randomElement([0, 150, 200, 300]),
            'is_active'        => true,
        ];
    }
}
