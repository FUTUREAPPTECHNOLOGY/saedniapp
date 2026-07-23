<?php

namespace App\Actions\Subscription;

use App\Enums\SubscriptionStatus;
use App\Models\UserSubscription;
use App\Services\NotificationService;
use Illuminate\Validation\ValidationException;

class RejectInspection
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    /**
     * Admin rejects vehicle inspection.
     * Status: PENDING_INSPECTION → CANCELLED
     * Inspection fee payment remains PAID in history.
     * User gets notified and must create a new subscription.
     */
    public function execute(UserSubscription $subscription, ?string $reason = null): UserSubscription
    {
        if (!$subscription->isPendingInspection()) {
            throw ValidationException::withMessages([
                'subscription' => [__('messages.inspection_not_pending')],
            ]);
        }

        $subscription->update([
            'status'       => SubscriptionStatus::CANCELLED,
            'cancelled_at' => now(),
        ]);

        $this->notifications->sendPush(
            $subscription->user,
            __('notifications.inspection_rejected_title'),
            $reason ? __('notifications.inspection_rejected_body_reason', ['reason' => $reason]) : __('notifications.inspection_rejected_body'),
            [
                'type'            => 'inspection_rejected',
                'subscription_id' => (string) $subscription->id,
                'vehicle_id'      => (string) $subscription->vehicle_id,
                'reason'          => $reason,
            ],
        );

        return $subscription->fresh();
    }
}
