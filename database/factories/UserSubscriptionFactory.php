<?php

namespace Database\Factories;

use App\Enums\SubscriptionStatus;
use App\Models\SubscriptionPlan;
use App\Models\UserSubscription;
use Illuminate\Database\Eloquent\Factories\Factory;

class UserSubscriptionFactory extends Factory
{
    protected $model = UserSubscription::class;

    public function definition(): array
    {
        $plan     = SubscriptionPlan::inRandomOrder()->first();
        $status   = fake()->randomElement(SubscriptionStatus::cases());
        $startsAt = fake()->dateTimeBetween('-1 year', 'now');

        $towing      = fake()->boolean(40);
        $rental      = fake()->boolean(30);
        $basePrice   = (float) ($plan?->originPrices()->active()->value('base_price') ?? 2000);
        $totalPrice  = $basePrice
                     + ($towing ? ($plan?->towing_price ?? 0) : 0)
                     + ($rental ? ($plan?->rental_car_price ?? 0) : 0);

        return [
            'subscription_plan_id' => $plan?->id,
            'status'               => $status->value,
            'includes_towing'      => $towing,
            'includes_rental_car'  => $rental,
            'total_price'          => $totalPrice,
            'starts_at'            => $startsAt,
            'activated_at'         => in_array($status, [SubscriptionStatus::ACTIVE, SubscriptionStatus::EXPIRED])
                                        ? $startsAt
                                        : null,
            'expires_at'           => $status === SubscriptionStatus::EXPIRED
                                        ? fake()->dateTimeBetween('-3 months', '-1 day')
                                        : ($status === SubscriptionStatus::ACTIVE
                                            ? fake()->dateTimeBetween('+1 day', '+1 year')
                                            : null),
            'cancelled_at'         => $status === SubscriptionStatus::CANCELLED ? now() : null,
        ];
    }

    public function active(): static
    {
        return $this->state(fn() => [
            'status'       => SubscriptionStatus::ACTIVE->value,
            'activated_at' => now()->subDays(10),
            'expires_at'   => now()->addYear(),
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn() => [
            'status'       => SubscriptionStatus::PENDING->value,
            'activated_at' => null,
            'expires_at'   => null,
        ]);
    }
}
