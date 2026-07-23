<?php

namespace App\Actions\Subscription;

use App\Actions\Payment\InitiatePayment;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Payment;
use App\Models\UserSubscription;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelSubscription
{
    public function __construct(
        private readonly NotificationService $notificationService,
    ) {}

    public function execute(UserSubscription $subscription): UserSubscription
    {
        if ($subscription->isExpired() || $subscription->isCancelled()) {
            throw ValidationException::withMessages([
                'subscription' => [__('messages.subscription_cannot_be_cancelled')],
            ]);
        }

        return DB::transaction(function () use ($subscription) {
            $subscription->update([
                'status'       => SubscriptionStatus::CANCELLED,
                'cancelled_at' => now(),
            ]);

            // Invalidate any pending payment links — the user can no longer pay
            // for a cancelled subscription, and the cached MyFatoorah link should
            // not be reusable.
            Payment::where('payable_type', $subscription->getMorphClass())
                ->where('payable_id', $subscription->id)
                ->where('status', PaymentStatus::PENDING)
                ->update([
                    'status'         => PaymentStatus::FAILED,
                    'failure_reason' => 'subscription_cancelled',
                ]);

            Cache::forget(InitiatePayment::cacheKey($subscription->getMorphClass(), $subscription->id));

            $this->notificationService->sendPush(
                user: $subscription->user,
                title: __('notifications.subscription_cancelled_title'),
                body: __('notifications.subscription_cancelled_body'),
                data: ['type' => 'subscription_cancelled', 'subscription_id' => (string) $subscription->id],
            );

            return $subscription->fresh();
        });
    }
}
