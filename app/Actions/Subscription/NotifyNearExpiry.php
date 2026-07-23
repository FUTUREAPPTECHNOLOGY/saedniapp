<?php

namespace App\Actions\Subscription;

use App\Enums\SubscriptionStatus;
use App\Models\UserSubscription;
use App\Services\NotificationService;

class NotifyNearExpiry
{
    public function __construct(
        private readonly NotificationService $notifications
    ) {}

    public function execute(): int
    {
        $subscriptions = UserSubscription::where('status', SubscriptionStatus::ACTIVE)
            ->whereBetween('expires_at', [now(), now()->addDays(30)])
            ->with('user')
            ->get();

        foreach ($subscriptions as $subscription) {
            $daysLeft = (int) now()->diffInDays($subscription->expires_at);

            $this->notifications->sendPush(
                $subscription->user,
                __('notifications.subscription_expiry_title'),
                __('notifications.subscription_expiry_body', ['days' => $daysLeft]),
                [
                    'type'            => 'subscription_expiry_warning',
                    'subscription_id' => (string) $subscription->id,
                    'vehicle_id'      => (string) $subscription->vehicle_id,
                    'days_left'       => (string) $daysLeft,
                ],
            );
        }

        return $subscriptions->count();
    }
}
