<?php

namespace App\Actions\Payment;

use App\Actions\Subscription\ActivateAfterPayment;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Enums\BookingStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\RentalStatus;
use App\Enums\ActivationType;
use App\Enums\ReportStatus;
use App\Models\Booking;
use App\Models\BookingPaymentIntent;
use App\Models\CarRental;
use App\Models\Payment;
use App\Models\Report;
use App\Models\UserSubscription;
use App\Notifications\PaymentProcessedNotification;
use App\Services\MyFatoorahService;
use App\Services\NotificationService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class HandleCallback
{
    /**
     * Tolerance for amount comparison as a fraction of the expected amount.
     * MyFatoorah deducts gateway service charges from the received amount,
     * so we allow up to 2% difference to cover these fees.
     */
    private const AMOUNT_TOLERANCE_PCT = 0.02;

    public function __construct(
        private readonly MyFatoorahService $myfatoorah,
        private readonly ActivateAfterPayment $activateAfterPayment,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * Verify payment with MyFatoorah and apply fulfillment atomically.
     * Safe to call multiple times (idempotent) and concurrently (row-locked).
     */
    public function execute(string $paymentId, string $keyType = 'PaymentId', ?Payment $expectedPayment = null): Payment
    {
        Log::info('[HandleCallback] querying gateway', [
            'key'                 => $paymentId,
            'key_type'            => $keyType,
            'expected_payment_id' => $expectedPayment?->id,
        ]);

        $status = $this->myfatoorah->getPaymentStatus($paymentId, $keyType);

        Log::info('[HandleCallback] gateway response', [
            'paid'               => $status['paid'],
            'invoice_id'         => $status['invoice_id'],
            'customer_reference' => $status['customer_reference'] ?? null,
            'amount'             => $status['amount'],
            'gateway_status'     => $status['status'],
        ]);

        /** @var array{payment: Payment, transitioned: bool, outcome: ?string} $result */
        $result = DB::transaction(function () use ($status, $paymentId, $keyType, $expectedPayment) {
            /** @var Payment|null $payment */
            if ($expectedPayment) {
                $payment = Payment::whereKey($expectedPayment->id)
                    ->lockForUpdate()
                    ->first();

                if (!$payment) {
                    throw (new ModelNotFoundException)->setModel(Payment::class);
                }

                if ($payment->invoice_id && (string) $payment->invoice_id !== (string) $status['invoice_id']) {
                    Log::critical('[HandleCallback] invoice mismatch for expected payment', [
                        'payment_id'         => $payment->id,
                        'expected_invoice_id' => $payment->invoice_id,
                        'gateway_invoice_id'  => $status['invoice_id'],
                    ]);
                    throw new RuntimeException('payment_invoice_mismatch');
                }

                if (!empty($status['customer_reference'])
                    && (string) $payment->customer_reference !== (string) $status['customer_reference']
                ) {
                    Log::critical('[HandleCallback] customer reference mismatch for expected payment', [
                        'payment_id'                 => $payment->id,
                        'expected_customer_reference' => $payment->customer_reference,
                        'gateway_customer_reference'  => $status['customer_reference'],
                        'gateway_invoice_id'          => $status['invoice_id'],
                    ]);
                    throw new RuntimeException('payment_customer_reference_mismatch');
                }

                if (!$payment->invoice_id) {
                    $payment->forceFill(['invoice_id' => $status['invoice_id']])->save();
                }
            } else {
                $payment = Payment::where('invoice_id', $status['invoice_id'])
                    ->lockForUpdate()
                    ->first();

                // Fallback: SDK flow stores customer_reference, not invoice_id upfront.
                // Prefer the latest pending row for legacy duplicate references.
                if (!$payment && !empty($status['customer_reference'])) {
                    $payment = Payment::where('customer_reference', $status['customer_reference'])
                        ->whereIn('status', ['pending'])
                        ->orderByDesc('id')
                        ->lockForUpdate()
                        ->first();

                    if ($payment) {
                        $payment->update(['invoice_id' => $status['invoice_id']]);
                    }
                }
            }

            if (!$payment) {
                Log::warning('Payment callback for unknown invoice', [
                    'invoice_id'         => $status['invoice_id'],
                    'customer_reference' => $status['customer_reference'] ?? null,
                    'payment_id'         => $paymentId,
                ]);
                throw (new ModelNotFoundException)->setModel(Payment::class);
            }

            $payment->forceFill([
                'last_webhook_at'  => now(),
                'gateway_response' => $status['raw'],
            ])->save();

            if ($payment->isPaid()) {
                $this->ensureFulfilled($payment->fresh());

                return ['payment' => $payment, 'transitioned' => false, 'outcome' => null];
            }

            if ($payment->isFailed()) {
                return ['payment' => $payment, 'transitioned' => false, 'outcome' => null];
            }

            if (!$status['paid']) {
                $failedUpdate = [
                    'status'         => PaymentStatus::FAILED,
                    'failure_reason' => 'gateway_status:' . $status['status'],
                ];

                if ($keyType === 'PaymentId') {
                    $failedUpdate['payment_id'] = $paymentId;
                }

                $payment->update($failedUpdate);

                Log::info('Payment marked failed', [
                    'payment_id'     => $payment->id,
                    'gateway_status' => $status['status'],
                ]);

                return ['payment' => $payment->fresh(), 'transitioned' => true, 'outcome' => 'failed'];
            }

            if (!$this->amountsMatch((float) $payment->amount, $status['amount'])) {
                $failedUpdate = [
                    'status'         => PaymentStatus::FAILED,
                    'failure_reason' => sprintf(
                        'amount_mismatch: expected=%.2f received=%.2f',
                        $payment->amount,
                        $status['amount']
                    ),
                ];

                if ($keyType === 'PaymentId') {
                    $failedUpdate['payment_id'] = $paymentId;
                }

                $payment->update($failedUpdate);

                Log::critical('Payment amount mismatch — possible tampering', [
                    'payment_id'      => $payment->id,
                    'expected_amount' => $payment->amount,
                    'received_amount' => $status['amount'],
                    'invoice_id'      => $status['invoice_id'],
                ]);

                return ['payment' => $payment->fresh(), 'transitioned' => true, 'outcome' => 'failed'];
            }

            $paidUpdate = [
                'status'     => PaymentStatus::PAID,
                'paid_at'    => now(),
            ];

            if ($keyType === 'PaymentId') {
                $paidUpdate['payment_id'] = $paymentId;
            }

            $payment->update($paidUpdate);

            Log::info('[HandleCallback] payment marked PAID, running fulfill', [
                'db_payment_id' => $payment->id,
                'purpose'       => $payment->purpose->value,
            ]);

            $this->fulfill($payment->fresh());

            Log::info('[HandleCallback] fulfill done', ['db_payment_id' => $payment->id]);

            return ['payment' => $payment->fresh(), 'transitioned' => true, 'outcome' => 'paid'];
        });

        if ($result['transitioned'] && $result['outcome'] !== null) {
            // Link is no longer reusable — invalidate the cache so the next
            // retry-payment call doesn't hand out a stale URL.
            Cache::forget(InitiatePayment::cacheKey(
                $result['payment']->payable_type,
                $result['payment']->payable_id,
            ));

            $this->notify($result['payment'], $result['outcome'] === 'paid');
        }

        return $result['payment'];
    }

    private function ensureFulfilled(Payment $payment): void
    {
        $payable = $payment->payable;

        if (!$payable) {
            return;
        }

        if ($payment->purpose === PaymentPurpose::SUBSCRIPTION
            && $payable instanceof UserSubscription
            && $payable->isInspected()
            && $payable->isImmediateActivation()
        ) {
            Log::info('[HandleCallback] paid subscription missing activation; fulfilling again', [
                'payment_id'      => $payment->id,
                'subscription_id' => $payable->id,
                'status_before'   => $payable->status?->value,
            ]);

            $this->fulfillSubscription($payable);
        }

        if ($payment->purpose === PaymentPurpose::RENTAL
            && $payable instanceof CarRental
            && $payable->status !== RentalStatus::PAID
        ) {
            Log::info('[HandleCallback] paid rental missing fulfillment; fulfilling again', [
                'payment_id' => $payment->id,
                'rental_id'  => $payable->id,
                'status'     => $payable->status?->value,
            ]);

            $this->fulfillRental($payable);
        }
    }

    private function notify(Payment $payment, bool $success): void
    {
        try {
            $user = $payment->user;

            if (!$user) {
                return;
            }

            $notification = new PaymentProcessedNotification($payment, $success);

            $user->notify($notification);
            $notification->pushViaFcm($this->notifications);
        } catch (\Throwable $e) {
            Log::warning('Failed to dispatch payment notification', [
                'payment_id' => $payment->id,
                'error'      => $e->getMessage(),
            ]);
        }
    }

    private function amountsMatch(float $expected, float $actual): bool
    {
        // Reject if received is MORE than expected — no legitimate reason for that.
        if ($actual > $expected) {
            return false;
        }

        // Allow up to 2% less than expected to cover gateway service charge deductions.
        $tolerance = $expected * self::AMOUNT_TOLERANCE_PCT;
        return ($expected - $actual) <= $tolerance;
    }

    private function fulfill(Payment $payment): void
    {
        $payable = $payment->payable;

        if (!$payable) {
            Log::error('Payment has no payable — cannot fulfill', [
                'payment_id' => $payment->id,
            ]);
            return;
        }

        match ($payment->purpose) {
            PaymentPurpose::INSPECTION_FEE => $this->fulfillInspectionFee($payable),
            PaymentPurpose::SUBSCRIPTION   => $this->fulfillSubscription($payable),
            PaymentPurpose::RENEWAL        => $this->fulfillRenewal($payable),
            PaymentPurpose::BOOKING_TOWING => $this->fulfillBookingTowing($payable),
            PaymentPurpose::RENTAL         => $this->fulfillRental($payable),
            PaymentPurpose::REPAIR_COST    => $this->fulfillRepairCost($payable),
        };
    }

    private function fulfillInspectionFee($subscription): void
    {
        Log::info('[HandleCallback] fulfilling inspection fee', [
            'subscription_id'            => $subscription->id,
            'status_before'              => $subscription->status?->value,
            'inspection_fee_paid_before' => $subscription->inspection_fee_paid,
        ]);

        $subscription->update(['inspection_fee_paid' => true]);

        Log::info('[HandleCallback] inspection fee fulfilled', [
            'subscription_id'           => $subscription->id,
            'status_after'              => $subscription->fresh()->status?->value,
            'inspection_fee_paid_after' => $subscription->fresh()->inspection_fee_paid,
        ]);
    }

    private function fulfillSubscription(UserSubscription $subscription): void
    {
        Log::info('[HandleCallback] fulfilling subscription payment', [
            'subscription_id'            => $subscription->id,
            'status_before'              => $subscription->status?->value,
            'activation_type'            => $subscription->activation_type?->value,
            'inspection_fee_paid_before' => $subscription->inspection_fee_paid,
        ]);

        if ($subscription->isCancelled() || $subscription->isExpired()) {
            Log::warning('Skipping fulfillment — subscription is cancelled/expired', [
                'subscription_id' => $subscription->id,
                'status'          => $subscription->status->value,
            ]);
            return;
        }

        if ($subscription->isInspected()) {
            if ($subscription->isDelayedActivation()) {
                // Delayed: inspection was done before payment. Now paid → move to pending, job will activate later.
                $subscription->update([
                    'status' => SubscriptionStatus::PENDING,
                ]);
                Log::info('[HandleCallback] delayed inspected subscription paid; moved to pending', [
                    'subscription_id' => $subscription->id,
                    'starts_at'       => $subscription->starts_at,
                ]);
            } else {
                $this->activateAfterPayment->execute($subscription);
                Log::info('[HandleCallback] immediate inspected subscription activated after payment', [
                    'subscription_id' => $subscription->id,
                    'status_after'    => $subscription->fresh()->status?->value,
                ]);
            }
            return;
        }

        if ($subscription->isImmediateActivation() && $subscription->isPendingInspection()) {
            $subscription->update(['inspection_fee_paid' => true]);
            Log::info('[HandleCallback] immediate subscription inspection fee marked paid via subscription purpose', [
                'subscription_id'           => $subscription->id,
                'status_after'              => $subscription->fresh()->status?->value,
                'inspection_fee_paid_after' => $subscription->fresh()->inspection_fee_paid,
            ]);
            return;
        }

        // DELAYED: payment confirms the subscription, but activation still waits
        // for ActivatePendingSubscriptions after the configured delayed period.
        if ($subscription->isPending()) {
            Log::info('[HandleCallback] delayed subscription payment confirmed; activation remains pending', [
                'subscription_id' => $subscription->id,
                'status_after'    => $subscription->status?->value,
                'activation_type' => $subscription->activation_type?->value,
                'starts_at'       => $subscription->starts_at,
            ]);
            return;
        }
    }

    private function fulfillRenewal(UserSubscription $subscription): void
    {
        if ($subscription->isCancelled() || $subscription->isExpired()) {
            Log::warning('Skipping renewal fulfillment — subscription is cancelled/expired', [
                'subscription_id' => $subscription->id,
                'status'          => $subscription->status->value,
            ]);
            return;
        }

        $subscription->update([
            'status'       => SubscriptionStatus::ACTIVE,
            'activated_at' => now(),
            'starts_at'    => $subscription->starts_at ?? now(),
            'expires_at'   => $subscription->expires_at ?? now()->addYear(),
        ]);
    }

    private function fulfillBookingTowing(Booking|BookingPaymentIntent $payable): void
    {
        if ($payable instanceof Booking) {
            $payable->update(['towing_paid' => true]);
            return;
        }

        if ($payable->booking_id) {
            $payable->update([
                'status'  => 'paid',
                'paid_at' => $payable->paid_at ?? now(),
            ]);
            return;
        }

        $booking = Booking::create([
            'user_id'              => $payable->user_id,
            'user_subscription_id' => $payable->user_subscription_id,
            'status'               => BookingStatus::PENDING,
            'scheduled_date'       => $payable->scheduled_date,
            'scheduled_time'       => $payable->scheduled_time,
            'time_period'          => $payable->time_period,
            'notes'                => $payable->notes,
            'towing_requested'     => $payable->towing_requested,
            'towing_cost'          => $payable->towing_cost,
            'towing_paid'          => true,
            'rental_car_requested' => $payable->rental_car_requested,
            'pickup_location'      => $payable->pickup_location,
        ]);

        $payable->update([
            'status'     => 'paid',
            'paid_at'    => now(),
            'booking_id' => $booking->id,
        ]);
    }

    private function fulfillRental(CarRental $rental): void
    {
        $rental->update([
            'status'  => RentalStatus::PAID,
            'paid_at' => now(),
        ]);

        $rental->booking?->update([
            'status'       => BookingStatus::COMPLETED,
            'completed_at' => now(),
        ]);
    }

    private function fulfillRepairCost(Report $report): void
    {
        $report->update([
            'status'      => ReportStatus::APPROVED,
            'approved_at' => $report->approved_at ?? now(),
            'paid_at'     => now(),
        ]);
    }
}
