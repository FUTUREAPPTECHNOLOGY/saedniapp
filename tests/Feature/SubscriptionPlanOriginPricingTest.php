<?php

namespace Tests\Feature;

use App\Enums\ActivationType;
use App\Enums\SubscriptionStatus;
use App\Models\CarBrand;
use App\Models\CarModel;
use App\Models\ManufacturerOrigin;
use App\Models\Setting;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionPlanOriginPrice;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SubscriptionPlanOriginPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_plans_for_vehicle_only_include_origin_priced_plans(): void
    {
        $user = User::factory()->create();
        $vehicle = $this->vehicleFor($user);
        Setting::set('towing_full_price', 410, 'decimal');
        Setting::set('rental_daily_rate', 175, 'decimal');

        $availablePlan = SubscriptionPlan::factory()->create([
            'towing_price' => 190,
            'rental_car_price' => 90,
        ]);
        $hiddenPlan = SubscriptionPlan::factory()->create();

        $hiddenPlan->originPrices()->delete();
        SubscriptionPlanOriginPrice::updateOrCreate(
            [
                'subscription_plan_id' => $availablePlan->id,
                'manufacturer_origin_id' => $vehicle->manufacturer_origin_id,
            ],
            [
                'base_price' => 2222,
                'is_active' => true,
            ]
        );

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/subscription-plans?vehicle_id=' . $vehicle->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $availablePlan->id)
            ->assertJsonPath('data.0.base_price', 2222)
            ->assertJsonPath('data.0.towing_price', 190)
            ->assertJsonPath('data.0.rental_car_price', 90)
            ->assertJsonPath('data.0.service_prices.towing.without_subscription', 410)
            ->assertJsonPath('data.0.service_prices.towing.with_subscription', 190)
            ->assertJsonPath('data.0.service_prices.rental_car.without_subscription', 175)
            ->assertJsonPath('data.0.service_prices.rental_car.with_subscription', 90)
            ->assertJsonPath('data.0.service_prices.rental_car.unit', 'day');
    }

    public function test_subscribe_uses_vehicle_origin_price_not_plan_base_price(): void
    {
        $user = User::factory()->create();
        $vehicle = $this->vehicleFor($user);
        $plan = SubscriptionPlan::factory()->create([
            'towing_price' => 300,
            'rental_car_price' => 200,
            'inspection_fee' => 0,
        ]);

        SubscriptionPlanOriginPrice::updateOrCreate(
            [
                'subscription_plan_id' => $plan->id,
                'manufacturer_origin_id' => $vehicle->manufacturer_origin_id,
            ],
            [
                'base_price' => 2222,
                'is_active' => true,
            ]
        );

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/subscriptions', [
            'vehicle_id' => $vehicle->id,
            'plan_id' => $plan->id,
            'activation_type' => ActivationType::IMMEDIATE->value,
            'includes_towing' => true,
            'includes_rental_car' => false,
        ], [
            'Idempotency-Key' => 'origin-priced-subscription-001',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.subscription.status.value', SubscriptionStatus::PENDING_INSPECTION->value)
            ->assertJsonPath('data.subscription.total_price', '2522.00');
    }

    private function vehicleFor(User $user): Vehicle
    {
        $origin = ManufacturerOrigin::create(['name' => ['ar' => 'أمريكي', 'en' => 'American']]);
        $brand = CarBrand::create([
            'manufacturer_origin_id' => $origin->id,
            'name' => ['ar' => 'فورد', 'en' => 'Ford'],
        ]);
        $model = CarModel::create([
            'car_brand_id' => $brand->id,
            'name' => ['ar' => 'إكسبلورر', 'en' => 'Explorer'],
        ]);

        return Vehicle::factory()->for($user)->create([
            'manufacturer_origin_id' => $origin->id,
            'car_brand_id' => $brand->id,
            'car_model_id' => $model->id,
        ]);
    }
}
