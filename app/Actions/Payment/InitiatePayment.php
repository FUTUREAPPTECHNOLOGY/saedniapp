<?php

namespace App\Actions\Payment;

use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\MyFatoorahService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class InitiatePayment
{
    public function __construct(
        private readonly MyFatoorahService $myfatoorah,
    ) {}

    public static function cacheKey(string $morphClass, int|string $payableId): string
    {
        return sprintf('payment:%s:%s', str_replace('\\', '_', $morphClass), $payableId);
    }

    /**
     * Create a pending Payment record and embedded checkout session.
     *
     * @return array{payment: Payment, payment_id: int, amount: float, customer_reference: string, currency: string, session_id: string}
     */
    public function execute(
        Model $payable,
        PaymentPurpose $purpose,
        float $amount,
        int $userId,
        string $customerName,
        ?string $customerEmail = null,
    ): array {
        $customerReference = sprintf(
            '%s-%s-%s',
            $this->purposePrefix($purpose),
            $payable->getKey(),
            Str::lower(Str::random(12)),
        );

        $ttlMinutes = (int) config('myfatoorah.payment_link_ttl_minutes', 60);
        $expiresAt  = now()->addMinutes($ttlMinutes);
        $sessionId  = $this->myfatoorah->initiateSession($customerReference);

        $payment = Payment::create([
            'payable_type'       => $payable->getMorphClass(),
            'payable_id'         => $payable->getKey(),
            'user_id'            => $userId,
            'session_id'         => $sessionId,
            'invoice_id'         => null,
            'payment_url'        => null,
            'customer_reference' => $customerReference,
            'expires_at'         => $expiresAt,
            'amount'             => $amount,
            'currency'           => config('myfatoorah.currency', 'SAR'),
            'status'             => PaymentStatus::PENDING,
            'purpose'            => $purpose,
        ]);

        Log::info('[PaymentInitiate] pending payment created', [
            'payment_id'         => $payment->id,
            'payable_type'       => $payment->payable_type,
            'payable_id'         => $payment->payable_id,
            'user_id'            => $payment->user_id,
            'purpose'            => $payment->purpose->value,
            'amount'             => $payment->amount,
            'currency'           => $payment->currency,
            'customer_reference' => $payment->customer_reference,
            'session_id'         => $payment->session_id,
            'expires_at'         => $payment->expires_at?->toIso8601String(),
        ]);

        Cache::put(
            self::cacheKey($payable->getMorphClass(), $payable->getKey()),
            [
                'payment_id'         => $payment->id,
                'customer_reference' => $customerReference,
                'amount'             => $amount,
                'currency'           => config('myfatoorah.currency', 'SAR'),
                'session_id'         => $sessionId,
                'purpose'            => $purpose->value,
            ],
            $expiresAt,
        );

        return [
            'payment'            => $payment,
            'payment_id'         => $payment->id,
            'amount'             => $amount,
            'customer_reference' => $customerReference,
            'currency'           => config('myfatoorah.currency', 'SAR'),
            'session_id'         => $sessionId,
        ];
    }

    private function purposePrefix(PaymentPurpose $purpose): string
    {
        return match ($purpose) {
            PaymentPurpose::INSPECTION_FEE => 'insp',
            PaymentPurpose::SUBSCRIPTION => 'sub',
            PaymentPurpose::RENEWAL => 'ren',
            PaymentPurpose::BOOKING_TOWING => 'tow',
            PaymentPurpose::RENTAL => 'rent',
            PaymentPurpose::REPAIR_COST => 'repair',
        };
    }
}
