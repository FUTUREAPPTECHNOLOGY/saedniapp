<?php

namespace Tests\Feature;

use App\Enums\ActivationType;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\CarBrand;
use App\Models\CarModel;
use App\Models\ManufacturerOrigin;
use App\Models\Payment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;
use App\Models\Vehicle;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Mockery\MockInterface;
use Tests\TestCase;

class SubscriptionShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_latest_pending_subscription(): void
    {
        $user = User::factory()->create();
        $plan = SubscriptionPlan::factory()->create();
        $vehicle = $this->vehicleFor($user);

        $subscription = UserSubscription::factory()
            ->for($user)
            ->for($plan, 'plan')
            ->create([
                'vehicle_id'       => $vehicle->id,
                'status'          => SubscriptionStatus::PENDING,
                'activation_type' => ActivationType::DELAYED,
                'starts_at'       => now()->subDay(),
                'created_at'      => now(),
            ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/subscriptions')
            ->assertOk()
            ->assertJsonPath('data.0.status.value', SubscriptionStatus::PENDING->value)
            ->assertJsonPath('data.0.activation_type.value', ActivationType::DELAYED->value)
            ->assertJsonPath('data.0.waiting_started_at', $subscription->starts_at->toIso8601String())
            ->assertJsonPath('data.0.starts_at', $subscription->starts_at->copy()->addDays(60)->toIso8601String())
            ->assertJsonPath('data.0.activation_due_at', $subscription->starts_at->copy()->addDays(60)->toIso8601String());
    }

    public function test_due_delayed_subscription_activates_before_subscription_response(): void
    {
        $user = User::factory()->create();
        $plan = SubscriptionPlan::factory()->create();
        $vehicle = $this->vehicleFor($user);

        $subscription = UserSubscription::factory()
            ->for($user)
            ->for($plan, 'plan')
            ->create([
                'vehicle_id'       => $vehicle->id,
                'status'          => SubscriptionStatus::PENDING,
                'activation_type' => ActivationType::DELAYED,
                'starts_at'       => now()->subDays(61),
                'activated_at'    => null,
                'expires_at'      => null,
                'created_at'      => now(),
            ]);

        Payment::create([
            'payable_type' => $subscription->getMorphClass(),
            'payable_id' => $subscription->id,
            'user_id' => $user->id,
            'customer_reference' => 'subscription-' . $subscription->id,
            'amount' => $subscription->total_price,
            'currency' => 'SAR',
            'status' => PaymentStatus::PAID,
            'purpose' => PaymentPurpose::SUBSCRIPTION,
            'paid_at' => now()->subDays(60),
        ]);

        $this->mock(NotificationService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('sendPush')->once();
        });

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/subscriptions')
            ->assertOk()
            ->assertJsonPath('data.0.status.value', SubscriptionStatus::ACTIVE->value);

        $this->assertSame(SubscriptionStatus::ACTIVE, $subscription->fresh()->status);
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
