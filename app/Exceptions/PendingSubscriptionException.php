<?php

namespace App\Exceptions;

use App\Models\UserSubscription;
use Exception;
use Illuminate\Http\JsonResponse;

/**
 * Thrown when user tries to subscribe for a vehicle that already has
 * a subscription pending payment (PENDING / PENDING_INSPECTION / INSPECTED).
 *
 * Returns the existing subscription so the client can route to retry-payment.
 */
class PendingSubscriptionException extends Exception
{
    public function __construct(
        public readonly UserSubscription $subscription,
    ) {
        parent::__construct(__('messages.subscription_pending_payment'));
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'status'  => 'error',
            'code'    => 'subscription_pending_payment',
            'message' => $this->getMessage(),
            'data'    => [
                'subscription_id' => $this->subscription->id,
                'status'          => $this->subscription->status->value,
                'vehicle_id'      => $this->subscription->vehicle_id,
                'retry_url'       => route('api.v1.subscriptions.retry-payment', $this->subscription->id),
            ],
        ], 409);
    }
}
