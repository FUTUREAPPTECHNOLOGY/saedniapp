<?php

namespace App\Actions\Subscription;

use App\Actions\Payment\GetOrInitiatePayment;
use App\Enums\ActivationType;
use App\Enums\PaymentPurpose;
use App\Enums\SubscriptionStatus;
use App\Models\UserSubscription;
use App\Services\NotificationService;
use Illuminate\Validation\ValidationException;

class CompleteInspection
{
    public function __construct(
        private readonly NotificationService   $notifications,
        private readonly GetOrInitiatePayment  $getOrInitiatePayment,
    ) {}

    /**
     * Admin marks vehicle inspection as complete.
     * Status: PENDING_INSPECTION → INSPECTED
     * Sends notification to user to complete subscription payment.
     */
    public function execute(UserSubscription $subscription): UserSubscription
    {
        if (!$subscription->isPendingInspection()) {
            throw ValidationException::withMessages([
                'subscription' => [__('messages.inspection_not_pending')],
            ]);
        }

        // Block inspection completion if inspection fee hasn't been paid yet
        $isInspectionFeePaid = $subscription->inspection_fee_paid
            || $subscription->inspection_fee <= 0
            || \App\Models\Payment::where('payable_type', UserSubscription::class)
                ->where('payable_id', $subscription->id)
                ->where('purpose', \App\Enums\PaymentPurpose::INSPECTION_FEE)
                ->where('status', \App\Enums\PaymentStatus::PAID)
                ->exists();

        if (!$isInspectionFeePaid) {
            throw ValidationException::withMessages([
                'subscription' => [__('messages.inspection_fee_not_paid')],
            ]);
        }

        $isSubscriptionPaid = \App\Models\Payment::where('payable_type', UserSubscription::class)
            ->where('payable_id', $subscription->id)
            ->where('purpose', \App\Enums\PaymentPurpose::SUBSCRIPTION)
            ->where('status', \App\Enums\PaymentStatus::PAID)
            ->exists();

        $isDelayed = $subscription->activation_type === ActivationType::DELAYED;

        // Delayed subscriptions must always wait for ActivatePendingSubscriptions job (or admin manual activation).
        // They never jump straight to ACTIVE here, even if payment is already done.
        if (!$isDelayed && ($isSubscriptionPaid || $subscription->total_price <= 0)) {
            $subscription->update([
                'status'                  => SubscriptionStatus::ACTIVE,
                'inspection_completed_at' => now(),
                'activated_at'            => now(),
                'expires_at'              => now()->addYear(),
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
        } elseif ($isDelayed && $isSubscriptionPaid) {
            // Delayed + already paid: inspection done, move to pending (awaiting activation date/admin).
            $subscription->update([
                'status'                  => SubscriptionStatus::PENDING,
                'inspection_completed_at' => now(),
            ]);

            $this->notifications->sendPush(
                $subscription->user,
                __('notifications.inspection_completed_title'),
                __('notifications.inspection_completed_body'),
                [
                    'type'            => 'inspection_completed',
                    'subscription_id' => (string) $subscription->id,
                    'vehicle_id'      => (string) $subscription->vehicle_id,
                ],
            );
        } else {
            $subscription->update([
                'status'                  => SubscriptionStatus::INSPECTED,
                'inspection_completed_at' => now(),
            ]);

            $user = $subscription->user;

            $paymentResult = $this->getOrInitiatePayment->execute(
                payable: $subscription,
                purpose: PaymentPurpose::SUBSCRIPTION,
                amount: (float) $subscription->total_price,
                userId: $user->id,
                customerName: $user->name ?: $user->phone,
                customerEmail: $user->email,
            );

            $this->notifications->sendPush(
                $user,
                __('notifications.inspection_completed_title'),
                __('notifications.inspection_completed_body'),
                [
                    'type'            => 'inspection_completed',
                    'subscription_id' => (string) $subscription->id,
                    'vehicle_id'      => (string) $subscription->vehicle_id,
                    'payment_info'    => [
                        'payment_id'         => $paymentResult['payment_id'] ?? null,
                        'session_id'         => $paymentResult['session_id'] ?? null,
                        'amount'             => $paymentResult['amount'] ?? null,
                        'currency'           => $paymentResult['currency'] ?? null,
                        'customer_reference' => $paymentResult['customer_reference'] ?? null,
                    ],
                ],
            );
        }

        return $subscription->fresh();
    }
}
