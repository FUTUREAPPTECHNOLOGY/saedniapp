<?php

namespace App\Actions\Subscription;

use App\Enums\SubscriptionStatus;
use App\Models\UserSubscription;
use App\Services\NotificationService;
use Illuminate\Validation\ValidationException;

class ActivateAfterPayment
{
    public function __construct(
        private readonly NotificationService $notifications
    ) {}

    /**
     * User completes subscription payment after inspection.
     * Status: INSPECTED → ACTIVE (immediate activation, no delayed wait)
     */
    public function execute(UserSubscription $subscription): UserSubscription
    {
        if (!$subscription->isInspected()) {
            throw ValidationException::withMessages([
                'subscription' => [__('messages.subscription_not_inspected')],
            ]);
        }

        $subscription->update([
            'status'       => SubscriptionStatus::ACTIVE,
            'activated_at' => now(),
            'expires_at'   => now()->addYear(),
        ]);

        $this->notifications->sendPush(
            $subscription->user,
            __('notifications.subscription_activated_title'),
            __('notifications.subscription_activated_body'),
            [
                'type'            => 'subscription_activated',
                'subscription_id' => (string) $subscription->id,
                'vehicle_id'      => (string) $subscription->vehicle_id,
            ],
        );

        return $subscription->fresh();
    }
}
