<?php

namespace App\Actions\Subscription;

use App\Enums\ActivationType;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\UserSubscription;
use App\Services\NotificationService;

class ActivatePendingSubscriptions
{
    public function __construct(
        private readonly NotificationService $notifications
    ) {}

    public function execute(?int $userId = null): int
    {
        // Only auto-activate delayed subscriptions — immediate ones are activated after inspection/payment.
        $subscriptions = UserSubscription::where('status', SubscriptionStatus::PENDING)
            ->when($userId !== null, fn ($query) => $query->where('user_id', $userId))
            ->where('activation_type', ActivationType::DELAYED)
            ->where('starts_at', '<=', now()->subDays(60))
            ->whereHas('payments', function ($query): void {
                $query->where('purpose', PaymentPurpose::SUBSCRIPTION)
                    ->where('status', PaymentStatus::PAID);
            })
            ->with('user')
            ->get();

        foreach ($subscriptions as $subscription) {
            $activatedAt = $subscription->starts_at->addDays(60);
            $expiresAt   = $activatedAt->copy()->addYear();

            $subscription->update([
                'status'       => SubscriptionStatus::ACTIVE,
                'activated_at' => $activatedAt,
                'expires_at'   => $expiresAt,
            ]);

            $this->notifications->sendPush(
                $subscription->user,
                __('notifications.subscription_activated_title'),
                __('notifications.subscription_activated_body'),
            );
        }

        return $subscriptions->count();
    }
}
