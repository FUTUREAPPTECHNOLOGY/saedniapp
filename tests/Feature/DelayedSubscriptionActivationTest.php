<?php

namespace Tests\Feature;

use App\Actions\Subscription\ActivatePendingSubscriptions;
use App\Enums\ActivationType;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Payment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Tests\TestCase;

class DelayedSubscriptionActivationTest extends TestCase
{
    use RefreshDatabase;

    public function test_delayed_subscriptions_activate_after_sixty_days_only(): void
    {
        $plan = SubscriptionPlan::factory()->create();

        $ready = UserSubscription::factory()
            ->for(User::factory())
            ->for($plan, 'plan')
            ->create([
                'status' => SubscriptionStatus::PENDING,
                'activation_type' => ActivationType::DELAYED,
                'starts_at' => now()->subDays(61),
                'activated_at' => null,
                'expires_at' => null,
            ]);

        Payment::create([
            'payable_type' => $ready->getMorphClass(),
            'payable_id' => $ready->id,
            'user_id' => $ready->user_id,
            'customer_reference' => 'subscription-' . $ready->id,
            'amount' => $ready->total_price,
            'currency' => 'SAR',
            'status' => PaymentStatus::PAID,
            'purpose' => PaymentPurpose::SUBSCRIPTION,
            'paid_at' => now()->subDays(60),
        ]);

        $notReady = UserSubscription::factory()
            ->for(User::factory())
            ->for($plan, 'plan')
            ->create([
                'status' => SubscriptionStatus::PENDING,
                'activation_type' => ActivationType::DELAYED,
                'starts_at' => now()->subDays(59),
                'activated_at' => null,
                'expires_at' => null,
            ]);

        $unpaidOld = UserSubscription::factory()
            ->for(User::factory())
            ->for($plan, 'plan')
            ->create([
                'status' => SubscriptionStatus::PENDING,
                'activation_type' => ActivationType::DELAYED,
                'starts_at' => now()->subDays(61),
                'activated_at' => null,
                'expires_at' => null,
            ]);

        $this->mock(NotificationService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('sendPush')->once();
        });

        $count = app(ActivatePendingSubscriptions::class)->execute();

        $this->assertSame(1, $count);
        $this->assertSame(SubscriptionStatus::ACTIVE, $ready->fresh()->status);
        $this->assertSame(SubscriptionStatus::PENDING, $notReady->fresh()->status);
        $this->assertSame(SubscriptionStatus::PENDING, $unpaidOld->fresh()->status);
    }
}
