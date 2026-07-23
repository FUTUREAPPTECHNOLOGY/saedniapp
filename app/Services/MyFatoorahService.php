<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use MyFatoorah\Library\API\Payment\MyFatoorahPayment;
use MyFatoorah\Library\API\Payment\MyFatoorahPaymentStatus;
use RuntimeException;
use Throwable;

class MyFatoorahService
{
    private const MAX_ATTEMPTS = 3;
    private const BASE_BACKOFF_MS = 200;

    private array $config;

    public function __construct()
    {
        $this->config = [
            'apiKey' => config('myfatoorah.api_key'),
            'vcCode' => config('myfatoorah.country_code'),
            'isTest' => config('myfatoorah.is_test'),
        ];
    }

    /**
     * Initiate a payment and get the payment URL.
     *
     * @return array{invoice_id: string, payment_url: string}
     */
    public function initiatePayment(
        float $amount,
        string $customerName,
        string $callbackUrl,
        string $errorUrl,
        ?string $customerEmail = null,
        ?string $customerReference = null,
    ): array {
        $postFields = [
            'InvoiceValue'       => $amount,
            'CustomerName'       => $customerName,
            'DisplayCurrencyIso' => config('myfatoorah.currency'),
            'CallBackUrl'        => $callbackUrl,
            'ErrorUrl'           => $errorUrl,
            'NotificationOption' => 'LNK',
        ];

        if ($customerEmail) {
            $postFields['CustomerEmail'] = $customerEmail;
        }

        if ($customerReference) {
            $postFields['CustomerReference'] = $customerReference;
        }

        $paymentMethodId = config('myfatoorah.payment_method_id', 0);

        Log::info('[MF] initiatePayment request', [
            'customer_reference' => $customerReference,
            'amount'             => $amount,
            'currency'           => config('myfatoorah.currency'),
            'is_test'            => config('myfatoorah.is_test'),
        ]);

        $data = $this->retry(
            operation: 'initiatePayment',
            context: ['customer_reference' => $customerReference, 'amount' => $amount],
            call: fn () => (new MyFatoorahPayment($this->config))
                ->getInvoiceURL($postFields, $paymentMethodId),
        );

        Log::info('[MF] initiatePayment success', [
            'invoice_id'  => $data['invoiceId'],
            'payment_url' => $data['invoiceURL'],
        ]);

        return [
            'invoice_id'  => (string) $data['invoiceId'],
            'payment_url' => $data['invoiceURL'],
        ];
    }

    /**
     * Initiate an embedded session for the MyFatoorah Flutter SDK.
     * Returns a session_id the SDK uses to open native checkout.
     */
    public function initiateSession(string $customerReference): string
    {
        $data = $this->retry(
            operation: 'initiateSession',
            context: ['customer_reference' => $customerReference],
            call: fn () => (new MyFatoorahPayment($this->config))
                ->getEmbeddedSession($customerReference),
        );

        return (string) $data->SessionId;
    }

    /**
     * Get the payment status from MyFatoorah.
     *
     * @return array{paid: bool, invoice_id: string, amount: float, currency: string, status: string, transaction_id: ?string, raw: array}
     */
    public function getPaymentStatus(string $paymentId, string $keyType = 'PaymentId'): array
    {
        Log::info('[MF] getPaymentStatus request', [
            'payment_id' => $paymentId,
            'key_type'   => $keyType,
            'is_test'    => config('myfatoorah.is_test'),
        ]);

        $data = $this->retry(
            operation: 'getPaymentStatus',
            context: ['payment_id' => $paymentId, 'key_type' => $keyType],
            call: fn () => (new MyFatoorahPaymentStatus($this->config))
                ->getPaymentStatus($paymentId, $keyType),
        );

        Log::info('[MF] getPaymentStatus response', [
            'invoice_id'     => $data->InvoiceId ?? null,
            'invoice_status' => $data->InvoiceStatus ?? null,
            'invoice_value'  => $data->InvoiceValue ?? null,
        ]);

        $txId = null;
        if (!empty($data->InvoiceTransactions) && is_array($data->InvoiceTransactions)) {
            $first = $data->InvoiceTransactions[0] ?? null;
            $txId = $first->TransactionId ?? null;
        }

        return [
            'paid'               => $data->InvoiceStatus === 'Paid',
            'invoice_id'         => (string) $data->InvoiceId,
            'customer_reference' => (string) ($data->CustomerReference ?? ''),
            'amount'             => (float) $data->InvoiceValue,
            'currency'           => (string) ($data->InvoiceDisplayValue ?? config('myfatoorah.currency')),
            'status'             => (string) $data->InvoiceStatus,
            'transaction_id'     => $txId ? (string) $txId : null,
            'raw'                => json_decode(json_encode($data), true) ?? [],
        ];
    }

    /**
     * Call an SDK operation with bounded retries + exponential backoff.
     * Retries only on transient failures (network/5xx); propagates others immediately.
     *
     * @template T
     * @param  callable(): T  $call
     * @return T
     */
    private function retry(string $operation, array $context, callable $call): mixed
    {
        $lastException = null;

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            try {
                return $call();
            } catch (Throwable $e) {
                $lastException = $e;

                if (!$this->isRetryable($e) || $attempt === self::MAX_ATTEMPTS) {
                    Log::error("MyFatoorah {$operation} failed", [
                        'attempt' => $attempt,
                        'error'   => $e->getMessage(),
                        ...$context,
                    ]);
                    break;
                }

                $delayMs = self::BASE_BACKOFF_MS * (2 ** ($attempt - 1));

                Log::warning("MyFatoorah {$operation} retrying", [
                    'attempt'  => $attempt,
                    'delay_ms' => $delayMs,
                    'error'    => $e->getMessage(),
                    ...$context,
                ]);

                usleep($delayMs * 1000);
            }
        }

        throw new RuntimeException(
            "myfatoorah_{$operation}_failed",
            0,
            $lastException,
        );
    }

    /**
     * Transient failures worth retrying: network timeouts, connection resets,
     * and gateway 5xx responses. Business errors (4xx, validation) are not retried.
     */
    private function isRetryable(Throwable $e): bool
    {
        $message = strtolower($e->getMessage());

        $retryableSignals = [
            'timed out',
            'timeout',
            'could not resolve host',
            'connection reset',
            'connection refused',
            'ssl connect error',
            'curl error',
            'failed to connect',
            'service unavailable',
            'bad gateway',
            'gateway timeout',
            'internal server error',
        ];

        foreach ($retryableSignals as $signal) {
            if (str_contains($message, $signal)) {
                return true;
            }
        }

        return false;
    }
}
