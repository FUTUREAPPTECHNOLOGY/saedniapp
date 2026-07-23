<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Payment\GetOrInitiatePayment;
use App\Actions\Payment\InitiatePayment;
use App\Actions\Subscription\CancelSubscription;
use App\Actions\Subscription\ActivatePendingSubscriptions;
use App\Actions\Subscription\RenewSubscription;
use App\Actions\Subscription\Subscribe;
use App\DTOs\Subscription\RenewDTO;
use App\DTOs\Subscription\SubscribeDTO;
use App\Enums\ActivationType;
use App\Enums\PaymentPurpose;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Subscription\RenewRequest;
use App\Http\Requests\Subscription\SubscribeRequest;
use App\Http\Resources\UserSubscriptionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SubscriptionController extends BaseApiController
{
    public function __construct(
        private readonly Subscribe            $subscribe,
        private readonly RenewSubscription    $renewSubscription,
        private readonly CancelSubscription   $cancelSubscription,
        private readonly ActivatePendingSubscriptions $activatePendingSubscriptions,
        private readonly InitiatePayment      $initiatePayment,
        private readonly GetOrInitiatePayment $getOrInitiatePayment,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->activatePendingSubscriptions->execute($request->user()->id);

        $subscriptions = $request->user()
            ->subscriptions()
            ->with(['plan.originPrices', 'vehicle.brand', 'vehicle.carModel', 'payments'])
            ->latest()
            ->get();

        Log::info('[SubscriptionPayment] index response summary', [
            'user_id'       => $request->user()->id,
            'subscriptions' => $subscriptions->map(fn ($subscription) => [
                'subscription_id'     => $subscription->id,
                'vehicle_id'          => $subscription->vehicle_id,
                'status'              => $subscription->status->value,
                'activation_type'     => $subscription->activation_type->value,
                'inspection_fee_paid' => $subscription->inspection_fee_paid,
            ])->values()->all(),
        ]);

        return $this->success(UserSubscriptionResource::collection($subscriptions));
    }

    public function show(Request $request, int $subscription): JsonResponse
    {
        $this->activatePendingSubscriptions->execute($request->user()->id);

        $subscription = $request->user()
            ->subscriptions()
            ->with(['plan.originPrices', 'vehicle.brand', 'vehicle.carModel', 'payments'])
            ->findOrFail($subscription);

        return $this->success(new UserSubscriptionResource($subscription));
    }

    public function store(SubscribeRequest $request): JsonResponse
    {
        $user = $request->user();

        $result = DB::transaction(function () use ($user, $request) {
            $subscription = $this->subscribe->execute(
                $user,
                SubscribeDTO::fromRequest($request),
            );

            $subscription->load(['plan.originPrices', 'vehicle']);

            if ($subscription->activation_type === ActivationType::IMMEDIATE) {
                // IMMEDIATE: pay inspection fee only — subscription invoice sent after admin approves
                $amount  = (float) $subscription->plan->inspection_fee;
                $purpose = PaymentPurpose::INSPECTION_FEE;
            } else {
                // DELAYED: pay full subscription price
                $amount  = (float) $subscription->total_price;
                $purpose = PaymentPurpose::SUBSCRIPTION;
            }

            if ($amount <= 0) {
                return [
                    'subscription' => $subscription,
                    'payment_info' => null,
                ];
            }

            $payment = $this->initiatePayment->execute(
                payable: $subscription,
                purpose: $purpose,
                amount: $amount,
                userId: $user->id,
                customerName: $user->name ?: $user->phone,
                customerEmail: $user->email,
            );

            return [
                'subscription' => $subscription,
                'payment_info' => [
                    'payment_id'         => $payment['payment_id'],
                    'session_id'         => $payment['session_id'],
                    'amount'             => $payment['amount'],
                    'currency'           => $payment['currency'],
                    'customer_reference' => $payment['customer_reference'],
                ],
            ];
        });

        $data = ['subscription' => new UserSubscriptionResource($result['subscription'])];

        if ($result['payment_info']) {
            $data['payment_info'] = $result['payment_info'];
        }

        Log::info('[SubscriptionPayment] store response', [
            'user_id'             => $user->id,
            'subscription_id'     => $result['subscription']->id,
            'status'              => $result['subscription']->status->value,
            'activation_type'     => $result['subscription']->activation_type->value,
            'inspection_fee_paid' => $result['subscription']->inspection_fee_paid,
            'payment_id'          => $result['payment_info']['payment_id'] ?? null,
            'customer_reference'  => $result['payment_info']['customer_reference'] ?? null,
        ]);

        return $this->success($data, __('messages.subscription_created'), 201);
    }

    public function renew(RenewRequest $request): JsonResponse
    {
        $user = $request->user();
        $subscription = $this->renewSubscription->execute(
            $user,
            RenewDTO::fromRequest($request),
        );

        $subscription->load(['plan.originPrices', 'vehicle']);

        $data = ['subscription' => new UserSubscriptionResource($subscription)];

        if ((float) $subscription->total_price > 0) {
            $payment = $this->initiatePayment->execute(
                payable: $subscription,
                purpose: PaymentPurpose::RENEWAL,
                amount: (float) $subscription->total_price,
                userId: $user->id,
                customerName: $user->name ?: $user->phone,
                customerEmail: $user->email,
            );
            $data['payment_info'] = [
                'payment_id'         => $payment['payment_id'],
                'session_id'         => $payment['session_id'],
                'amount'             => $payment['amount'],
                'currency'           => $payment['currency'],
                'customer_reference' => $payment['customer_reference'],
            ];
        }

        Log::info('[SubscriptionPayment] renew response', [
            'user_id'             => $user->id,
            'subscription_id'     => $subscription->id,
            'status'              => $subscription->status->value,
            'activation_type'     => $subscription->activation_type->value,
            'inspection_fee_paid' => $subscription->inspection_fee_paid,
            'payment_id'          => $data['payment_info']['payment_id'] ?? null,
            'customer_reference'  => $data['payment_info']['customer_reference'] ?? null,
        ]);

        return $this->success(
            $data,
            isset($data['payment_info']) ? __('messages.payment_initiated') : __('messages.subscription_renewed')
        );
    }

    /**
     * Complete payment after inspection (immediate activation flow).
     * Initiates payment — activation happens in the callback.
     */
    public function completePayment(Request $request, int $subscription): JsonResponse
    {
        $user = $request->user();
        $subscription = $user
            ->subscriptions()
            ->where('status', SubscriptionStatus::INSPECTED)
            ->findOrFail($subscription);

        $payment = $this->getOrInitiatePayment->execute(
            payable: $subscription,
            purpose: PaymentPurpose::SUBSCRIPTION,
            amount: $subscription->total_price,
            userId: $user->id,
            customerName: $user->name ?: $user->phone,
            customerEmail: $user->email,
        );

        Log::info('[SubscriptionPayment] complete-payment response', [
            'user_id'             => $user->id,
            'subscription_id'     => $subscription->id,
            'status'              => $subscription->status->value,
            'activation_type'     => $subscription->activation_type->value,
            'inspection_fee_paid' => $subscription->inspection_fee_paid,
            'payment_id'          => $payment['payment_id'],
            'customer_reference'  => $payment['customer_reference'],
            'reused'              => $payment['reused'],
            'paid'                => $payment['paid'],
        ]);

        return $this->success([
            'subscription' => new UserSubscriptionResource($subscription->load(['plan.originPrices', 'vehicle', 'payments'])),
            'payment_info' => [
                'payment_id'         => $payment['payment_id'],
                'session_id'         => $payment['session_id'],
                'amount'             => $payment['amount'],
                'currency'           => $payment['currency'],
                'customer_reference' => $payment['customer_reference'],
            ],
            'reused' => $payment['reused'],
            'paid'   => $payment['paid'],
        ], __('messages.payment_initiated'));
    }

    /**
     * Retry payment for an existing pending subscription.
     * Used when user abandoned or failed the payment after subscription was created.
     */
    public function retryPayment(Request $request, int $subscription): JsonResponse
    {
        $user = $request->user();

        $retryableStatuses = [
            SubscriptionStatus::PENDING_INSPECTION->value,
            SubscriptionStatus::PENDING->value,
            SubscriptionStatus::INSPECTED->value,
        ];

        $subscription = $user
            ->subscriptions()
            ->with('plan.originPrices')
            ->whereIn('status', $retryableStatuses)
            ->findOrFail($subscription);

        $requiresInspectionFee = $subscription->status === SubscriptionStatus::PENDING_INSPECTION
            || (
                $subscription->activation_type === ActivationType::IMMEDIATE
                && !$subscription->inspection_fee_paid
            );

        if ($requiresInspectionFee) {
            $amount  = (float) $subscription->plan->inspection_fee;
            $purpose = PaymentPurpose::INSPECTION_FEE;
        } else {
            // INSPECTED or PENDING — user pays the subscription invoice
            $amount  = (float) $subscription->total_price;
            $purpose = PaymentPurpose::SUBSCRIPTION;
        }

        if ($amount <= 0) {
            return $this->error(__('messages.no_payment_required'), 422);
        }

        $payment = $this->getOrInitiatePayment->execute(
            payable: $subscription,
            purpose: $purpose,
            amount: $amount,
            userId: $user->id,
            customerName: $user->name ?: $user->phone,
            customerEmail: $user->email,
        );

        $messageKey = $payment['paid']
            ? 'messages.payment_success'
            : ($payment['reused'] ? 'messages.payment_link_active' : 'messages.payment_initiated');

        Log::info('[SubscriptionPayment] retry response', [
            'user_id'             => $user->id,
            'subscription_id'     => $subscription->id,
            'status'              => $subscription->status->value,
            'activation_type'     => $subscription->activation_type->value,
            'inspection_fee_paid' => $subscription->inspection_fee_paid,
            'purpose'             => $purpose->value,
            'payment_id'          => $payment['payment_id'],
            'customer_reference'  => $payment['customer_reference'],
            'reused'              => $payment['reused'],
            'paid'                => $payment['paid'],
        ]);

        return $this->success([
            'subscription' => new UserSubscriptionResource($subscription->fresh()->load(['plan.originPrices', 'vehicle', 'payments'])),
            'payment_info' => [
                'payment_id'         => $payment['payment_id'],
                'session_id'         => $payment['session_id'],
                'amount'             => $payment['amount'],
                'currency'           => $payment['currency'],
                'customer_reference' => $payment['customer_reference'],
            ],
            'reused' => $payment['reused'],
            'paid'   => $payment['paid'],
        ], __($messageKey));
    }

    public function cancel(Request $request, int $subscription): JsonResponse
    {
        $cancellableStatuses = [
            SubscriptionStatus::PENDING->value,
            SubscriptionStatus::PENDING_INSPECTION->value,
            SubscriptionStatus::INSPECTED->value,
            SubscriptionStatus::ACTIVE->value,
        ];

        $subscription = $request->user()
            ->subscriptions()
            ->whereIn('status', $cancellableStatuses)
            ->findOrFail($subscription);

        $subscription = $this->cancelSubscription->execute($subscription);

        return $this->success(
            new UserSubscriptionResource($subscription->load(['plan.originPrices', 'vehicle'])),
            __('messages.subscription_cancelled')
        );
    }
}
