<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Payment\HandleCallback;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Resources\BookingPaymentIntentResource;
use App\Http\Resources\BookingResource;
use App\Http\Resources\CarRentalResource;
use App\Http\Resources\UserSubscriptionResource;
use App\Models\BookingPaymentIntent;
use App\Models\CarRental;
use App\Models\Payment;
use App\Models\UserSubscription;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentController extends BaseApiController
{
    public function callback(Request $request, HandleCallback $handler): JsonResponse
    {
        $paymentId = $request->query('paymentId');

        Log::info('[Callback] received', ['payment_id' => $paymentId, 'ip' => $request->ip()]);

        if (!$paymentId || !is_string($paymentId)) {
            Log::warning('[Callback] missing paymentId');
            return $this->error(__('messages.payment_id_required'), 400);
        }

        try {
            $payment = $handler->execute($paymentId);
        } catch (ModelNotFoundException) {
            Log::warning('[Callback] payment not found in DB', ['payment_id' => $paymentId]);
            return $this->error(__('messages.payment_not_found'), 404);
        } catch (\Throwable $e) {
            Log::error('[Callback] exception', [
                'payment_id' => $paymentId,
                'error'      => $e->getMessage(),
                'trace'      => $e->getTraceAsString(),
            ]);
            return $this->error(__('messages.payment_verification_failed'), 502);
        }

        Log::info('[Callback] done', [
            'payment_id'     => $paymentId,
            'db_payment_id'  => $payment->id,
            'status'         => $payment->status->value,
            'purpose'        => $payment->purpose->value,
            'amount'         => $payment->amount,
        ]);

        $data = [
            'payment_status' => $payment->status->value,
            'purpose'        => $payment->purpose->value,
            'amount'         => $payment->amount,
        ];

        $payable = $payment->payable;

        if ($payable instanceof UserSubscription) {
            $data['subscription'] = new UserSubscriptionResource(
                $payable->fresh()->load(['plan.originPrices', 'vehicle.brand', 'vehicle.carModel', 'payments'])
            );
        }

        if ($payable instanceof BookingPaymentIntent) {
            $intent = $payable->fresh(['booking']);
            $data['booking_payment_intent'] = new BookingPaymentIntentResource($intent);

            if ($intent->booking) {
                $data['booking'] = new BookingResource($intent->booking);
            }
        }

        if ($payable instanceof CarRental) {
            $rental = $payable->fresh(['payments', 'replacementCar', 'booking.subscription', 'booking.rental.payments', 'booking.rental.replacementCar']);
            $data['rental'] = new CarRentalResource($rental);

            if ($rental->booking) {
                $data['booking'] = new BookingResource($rental->booking);
            }
        }

        return $this->success($data, $payment->isPaid()
            ? __('messages.payment_success')
            : __('messages.payment_failed')
        );
    }

    public function paymentError(Request $request, HandleCallback $handler): JsonResponse
    {
        $paymentId = $request->query('paymentId');

        Log::info('[PaymentError] received', ['payment_id' => $paymentId, 'ip' => $request->ip()]);

        if (!$paymentId || !is_string($paymentId)) {
            return response()->json(['status' => 'error', 'message' => __('messages.payment_failed')]);
        }

        try {
            $payment = $handler->execute($paymentId);
            Log::info('[PaymentError] verified', [
                'payment_id' => $paymentId,
                'status'     => $payment->status->value,
            ]);
        } catch (\Throwable $e) {
            Log::warning('[PaymentError] verification failed', [
                'payment_id' => $paymentId,
                'error'      => $e->getMessage(),
            ]);
        }

        return response()->json(['status' => 'error', 'message' => __('messages.payment_failed')]);
    }

    public function webhook(Request $request, HandleCallback $handler): JsonResponse
    {
        Log::info('[Webhook] received', [
            'ip'      => $request->ip(),
            'payload' => $request->json()->all(),
        ]);

        $expectedSecret = config('myfatoorah.webhook_secret');

        if (!$expectedSecret) {
            Log::error('[Webhook] MYFATOORAH_WEBHOOK_SECRET not configured');
            return response()->json(['status' => 'misconfigured'], 500);
        }

        $providedSecret = $request->header('MyFatoorah-Signature')
            ?? $request->header('X-MyFatoorah-Secret');

        Log::info('[Webhook] signature check', [
            'provided' => $providedSecret ? substr($providedSecret, 0, 10) . '...' : null,
            'match'    => is_string($providedSecret) && hash_equals($expectedSecret, $providedSecret),
        ]);

        if (!is_string($providedSecret) || !hash_equals($expectedSecret, $providedSecret)) {
            Log::warning('[Webhook] rejected — invalid signature', ['ip' => $request->ip()]);
            return response()->json(['status' => 'unauthorized'], 401);
        }

        $payload = $request->json()->all();
        $data    = $payload['Data'] ?? $payload['data'] ?? $payload;

        $invoiceId = $data['InvoiceId']     ?? $data['invoice_id']     ?? null;
        $paymentId = $data['PaymentId']     ?? $data['payment_id']     ?? null;
        $txnId     = $data['TransactionId'] ?? $data['transaction_id'] ?? null;

        $key     = $paymentId ?? $txnId ?? $invoiceId;
        $keyType = $paymentId ? 'PaymentId' : ($invoiceId ? 'InvoiceId' : 'PaymentId');

        Log::info('[Webhook] identifiers', [
            'invoice_id' => $invoiceId,
            'payment_id' => $paymentId,
            'txn_id'     => $txnId,
            'key'        => $key,
            'key_type'   => $keyType,
        ]);

        if (!$key) {
            Log::warning('[Webhook] payload missing identifiers', ['payload' => $payload]);
            return response()->json(['status' => 'ignored'], 200);
        }

        try {
            $payment = $handler->execute((string) $key, $keyType);
            Log::info('[Webhook] processed successfully', [
                'key'           => $key,
                'db_payment_id' => $payment->id,
                'status'        => $payment->status->value,
            ]);
        } catch (ModelNotFoundException) {
            Log::warning('[Webhook] payment not found in DB', ['key' => $key, 'key_type' => $keyType]);
            return response()->json(['status' => 'unknown_invoice'], 200);
        } catch (\Throwable $e) {
            Log::error('[Webhook] processing error', [
                'key'   => $key,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json(['status' => 'retry'], 500);
        }

        return response()->json(['status' => 'ok']);
    }

    public function verify(Request $request, Payment $payment, HandleCallback $handler): JsonResponse
    {
        Log::info('[Verify] manual payment verify requested', [
            'user_id'    => $request->user()->id,
            'payment_id' => $payment->id,
            'status'     => $payment->status->value,
        ]);

        if ($payment->user_id !== $request->user()->id) {
            Log::warning('[Verify] unauthorized', [
                'user_id'    => $request->user()->id,
                'payment_id' => $payment->id,
            ]);
            return $this->error(__('messages.unauthorized'), 403);
        }

        $gatewayPaymentId = $request->input('gateway_payment_id') ?? $request->input('payment_id');
        $invoiceId        = $request->input('invoice_id');
        $identifier       = $gatewayPaymentId ?? $invoiceId ?? $payment->invoice_id ?? $payment->payment_id;
        $keyType          = $gatewayPaymentId
            ? 'PaymentId'
            : ($invoiceId || $payment->invoice_id ? 'InvoiceId' : 'PaymentId');

        Log::info('[Verify] identifier', [
            'payment_id'         => $payment->id,
            'gateway_payment_id' => $gatewayPaymentId,
            'invoice_id'         => $invoiceId,
            'db_payment_id'      => $payment->payment_id,
            'db_invoice_id'      => $payment->invoice_id,
            'identifier'         => $identifier,
            'key_type'           => $keyType,
        ]);

        if (!$identifier) {
            Log::warning('[Verify] no gateway identifier found', ['payment_id' => $payment->id]);
            return $this->error(__('messages.payment_not_initiated'), 422);
        }

        try {
            $payment = $handler->execute((string) $identifier, $keyType, $payment);
        } catch (ModelNotFoundException) {
            Log::warning('[Verify] payment not found in DB', ['identifier' => $identifier]);
            return $this->error(__('messages.payment_not_found'), 404);
        } catch (\Throwable $e) {
            Log::error('[Verify] exception', [
                'payment_id' => $payment->id,
                'error'      => $e->getMessage(),
                'trace'      => $e->getTraceAsString(),
            ]);
            return $this->error(__('messages.payment_verification_failed'), 502);
        }

        Log::info('[Verify] done', [
            'payment_id' => $payment->id,
            'status'     => $payment->status->value,
        ]);

        $payment = $payment->fresh();

        $data = [
            'payment_status' => $payment->status->value,
            'purpose'        => $payment->purpose->value,
            'amount'         => $payment->amount,
        ];

        $payable = $payment->payable;

        if ($payable instanceof UserSubscription) {
            $data['subscription'] = new UserSubscriptionResource(
                $payable->fresh()->load(['plan.originPrices', 'vehicle.brand', 'vehicle.carModel', 'payments'])
            );
        }

        if ($payable instanceof BookingPaymentIntent) {
            $intent = $payable->fresh(['booking']);
            $data['booking_payment_intent'] = new BookingPaymentIntentResource($intent);

            if ($intent->booking) {
                $data['booking'] = new BookingResource($intent->booking);
            }
        }

        if ($payable instanceof CarRental) {
            $rental = $payable->fresh(['payments', 'replacementCar', 'booking.subscription', 'booking.rental.payments', 'booking.rental.replacementCar']);
            $data['rental'] = new CarRentalResource($rental);

            if ($rental->booking) {
                $data['booking'] = new BookingResource($rental->booking);
            }
        }

        return $this->success($data, $payment->isPaid()
            ? __('messages.payment_success')
            : __('messages.payment_failed')
        );
    }
}
