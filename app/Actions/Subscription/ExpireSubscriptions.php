<?php

namespace App\Actions\Subscription;

use App\Enums\SubscriptionStatus;
use App\Models\UserSubscription;
use App\Services\NotificationService;

class ExpireSubscriptions
{
    public function __construct(
        private readonly NotificationService $notificationService,
    ) {}

    public function execute(): int
    {
        $subscriptions = UserSubscription::with('user')
            ->where('status', SubscriptionStatus::ACTIVE)
            ->where('expires_at', '<', now())
            ->get();

        foreach ($subscriptions as $subscription) {
            $subscription->update(['status' => SubscriptionStatus::EXPIRED]);

            $this->notificationService->sendPush(
                user: $subscription->user,
                title: __('notifications.subscription_expired_title'),
                body: __('notifications.subscription_expired_body'),
                data: ['type' => 'subscription_expired', 'subscription_id' => (string) $subscription->id],
            );
        }

        return $subscriptions->count();
    }
}
