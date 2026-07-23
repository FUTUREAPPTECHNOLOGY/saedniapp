<?php

namespace App\Support;

use App\Models\Payment;

class PaymentInfo
{
    public static function fromPayment(?Payment $payment): ?array
    {
        if (!$payment) {
            return null;
        }

        return [
            'payment_id'         => $payment->id,
            'session_id'         => $payment->session_id,
            'amount'             => (float) $payment->amount,
            'currency'           => $payment->currency,
            'customer_reference' => $payment->customer_reference,
            'purpose'            => $payment->purpose->value,
            'status'             => $payment->status->value,
            'paid'               => $payment->isPaid(),
        ];
    }

    /**
     * @param  array{payment?: Payment, payment_id: int, session_id?: string|null, amount: float|int|string, currency: string, customer_reference: string}  $payment
     */
    public static function fromInitiation(array $payment): array
    {
        if (($payment['payment'] ?? null) instanceof Payment) {
            return self::fromPayment($payment['payment']);
        }

        return [
            'payment_id'         => $payment['payment_id'],
            'session_id'         => $payment['session_id'] ?? null,
            'amount'             => (float) $payment['amount'],
            'currency'           => $payment['currency'],
            'customer_reference' => $payment['customer_reference'],
        ];
    }
}
