<?php

namespace App\Actions\Payment;

use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\MyFatoorahService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class GetOrInitiatePayment
{
    public function __construct(
        private readonly InitiatePayment   $initiatePayment,
        private readonly HandleCallback    $handleCallback,
        private readonly MyFatoorahService $myfatoorah,
    ) {}

    /**
     * @return array{payment: Payment, payment_id: int, amount: float, customer_reference: string, currency: string, session_id: ?string, reused: bool, paid: bool}
     */
    public function execute(
        Model $payable,
        PaymentPurpose $purpose,
        float $amount,
        int $userId,
        string $customerName,
        ?string $customerEmail = null,
    ): array {
        $cacheKey = InitiatePayment::cacheKey($payable->getMorphClass(), $payable->getKey());
        $cached   = Cache::get($cacheKey);

        if ($cached) {
            $reused = $this->tryReuseCached($cached, $purpose, $amount);

            if ($reused !== null) {
                return $reused;
            }

            Cache::forget($cacheKey);
        }

        $existing = $this->tryReuseExistingPending($payable, $purpose, $amount);
        if ($existing !== null) {
            return $existing;
        }

        $this->expireStalePendingPayments($payable);

        $fresh = $this->initiatePayment->execute(
            payable: $payable,
            purpose: $purpose,
            amount: $amount,
            userId: $userId,
            customerName: $customerName,
            customerEmail: $customerEmail,
        );

        return [
            'payment'            => $fresh['payment'],
            'payment_id'         => $fresh['payment_id'],
            'amount'             => $fresh['amount'],
            'customer_reference' => $fresh['customer_reference'],
            'currency'           => $fresh['currency'],
            'session_id'         => $fresh['session_id'],
            'reused'             => false,
            'paid'               => false,
        ];
    }

    /**
     * @param  array{payment_id: int, customer_reference: string, amount: float, currency?: string, session_id?: string|null, purpose?: string}  $cached
     * @return array{payment: Payment, payment_id: int, amount: float, customer_reference: string, currency: string, session_id: ?string, reused: bool, paid: bool}|null
     */
    private function tryReuseCached(array $cached, PaymentPurpose $purpose, float $amount): ?array
    {
        $payment = Payment::find($cached['payment_id']);

        if (!$payment || $payment->status !== PaymentStatus::PENDING) {
            return null;
        }

        if ($payment->purpose !== $purpose || abs((float) $payment->amount - $amount) > 0.01) {
            return null;
        }

        if (($cached['purpose'] ?? $payment->purpose->value) !== $purpose->value) {
            return null;
        }

        if ($payment->expires_at && $payment->expires_at->isPast()) {
            return null;
        }

        // If invoice_id exists (Flutter already executed payment), check gateway status.
        if ($payment->invoice_id) {
            try {
                $status = $this->myfatoorah->getPaymentStatus($payment->invoice_id, 'InvoiceId');
            } catch (Throwable $e) {
                Log::warning('MyFatoorah status probe failed; reusing cached payment data', [
                    'payment_id' => $payment->id,
                    'error'      => $e->getMessage(),
                ]);

                return $this->buildResponse($payment, $cached, reused: true, paid: false);
            }

            if ($status['paid']) {
                try {
                    $this->handleCallback->execute($payment->invoice_id, 'InvoiceId', $payment);
                } catch (Throwable $e) {
                    Log::error('Failed to fulfill paid invoice during retry probe', [
                        'payment_id' => $payment->id,
                        'error'      => $e->getMessage(),
                    ]);
                }

                return $this->buildResponse($payment->fresh(), $cached, reused: true, paid: true);
            }

            $gatewayStatus = strtolower($status['status'] ?? '');

            if (in_array($gatewayStatus, ['failed', 'expired', 'cancelled', 'canceled'], true)) {
                $payment->update([
                    'status'         => $gatewayStatus === 'failed' ? PaymentStatus::FAILED : PaymentStatus::EXPIRED,
                    'failure_reason' => 'gateway_status:' . $status['status'],
                ]);
                return null;
            }
        }

        return $this->buildResponse($payment, $cached, reused: true, paid: false);
    }

    private function buildResponse(Payment $payment, array $cached, bool $reused, bool $paid): array
    {
        return [
            'payment'            => $payment,
            'payment_id'         => $payment->id,
            'amount'             => $cached['amount'],
            'customer_reference' => $cached['customer_reference'],
            'currency'           => $cached['currency'] ?? config('myfatoorah.currency', 'SAR'),
            'session_id'         => $cached['session_id'] ?? $payment->session_id,
            'reused'             => $reused,
            'paid'               => $paid,
        ];
    }

    /**
     * @return array{payment: Payment, payment_id: int, amount: float, customer_reference: string, currency: string, session_id: ?string, reused: bool, paid: bool}|null
     */
    private function tryReuseExistingPending(Model $payable, PaymentPurpose $purpose, float $amount): ?array
    {
        $payment = Payment::where('payable_type', $payable->getMorphClass())
            ->where('payable_id', $payable->getKey())
            ->where('purpose', $purpose)
            ->where('status', PaymentStatus::PENDING)
            ->where('amount', $amount)
            ->where(function ($query): void {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->latest('id')
            ->first();

        if (!$payment) {
            return null;
        }

        return $this->buildResponse($payment, [
            'amount'             => (float) $payment->amount,
            'customer_reference' => $payment->customer_reference,
            'currency'           => $payment->currency,
            'session_id'         => $payment->session_id,
        ], reused: true, paid: false);
    }

    private function expireStalePendingPayments(Model $payable): void
    {
        Payment::where('payable_type', $payable->getMorphClass())
            ->where('payable_id', $payable->getKey())
            ->where('status', PaymentStatus::PENDING)
            ->update([
                'status'         => PaymentStatus::EXPIRED,
                'failure_reason' => 'link_ttl_elapsed',
            ]);
    }
}
