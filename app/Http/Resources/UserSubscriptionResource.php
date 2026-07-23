<?php

namespace App\Http\Resources;

use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Payment;
use App\Support\PaymentInfo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserSubscriptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                     => $this->id,
            'plan_id'                => $this->subscription_plan_id,
            'vehicle'                => new VehicleResource($this->whenLoaded('vehicle')),
            'plan'                   => $this->resolvePlan(),
            'status'                 => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
                'color' => $this->status->color(),
            ],
            'activation_type'        => [
                'value' => $this->activation_type?->value,
                'label' => $this->activation_type?->label(),
            ],
            'includes_towing'        => $this->includes_towing,
            'includes_rental_car'    => $this->includes_rental_car,
            'towing_uses_remaining'  => $this->towing_uses_remaining,
            'total_price'            => $this->total_price,
            'inspection_fee_paid'    => $this->inspection_fee_paid,
            'inspection_completed_at' => $this->inspection_completed_at?->toIso8601String(),
            'waiting_started_at'     => $this->starts_at?->toIso8601String(),
            'activation_due_at'      => $this->activationDueAt()?->toIso8601String(),
            'starts_at'              => $this->apiStartsAt()?->toIso8601String(),
            'activated_at'           => $this->activated_at?->toIso8601String(),
            'expires_at'             => $this->expires_at?->toIso8601String(),
            'days_until_active'      => $this->isPending() ? $this->daysUntilActive() : null,
            'is_near_expiry'         => $this->isNearExpiry(),
            'next_step'              => $this->resolveNextStep(),
            'payment_info'           => $this->resolvePaymentInfo(),
            'created_at'             => $this->created_at?->toIso8601String(),
        ];
    }

    private function resolvePlan(): ?SubscriptionPlanResource
    {
        if (!$this->relationLoaded('plan') || !$this->plan) {
            return null;
        }

        if ($this->relationLoaded('vehicle') && $this->vehicle && $this->plan->relationLoaded('originPrices')) {
            $originPrice = $this->plan->originPrices
                ->where('manufacturer_origin_id', $this->vehicle->manufacturer_origin_id)
                ->firstWhere('is_active', true)
                ?? $this->plan->originPrices
                    ->firstWhere('manufacturer_origin_id', $this->vehicle->manufacturer_origin_id);

            if ($originPrice) {
                $this->plan->setAttribute('effective_base_price', $originPrice->base_price);
                $this->plan->setAttribute('effective_origin_id', $originPrice->manufacturer_origin_id);
            }
        }

        return new SubscriptionPlanResource($this->plan);
    }

    private function activationDueAt(): ?\Carbon\Carbon
    {
        if (!$this->starts_at) {
            return null;
        }

        if (
            $this->activation_type === \App\Enums\ActivationType::DELAYED
            && $this->status === SubscriptionStatus::PENDING
        ) {
            return $this->activationDueDate();
        }

        return $this->starts_at;
    }

    private function apiStartsAt(): ?\Carbon\Carbon
    {
        if (
            $this->activation_type === \App\Enums\ActivationType::DELAYED
            && $this->status === SubscriptionStatus::PENDING
        ) {
            return $this->activationDueAt();
        }

        return $this->starts_at;
    }

    private function resolvePaymentInfo(): ?array
    {
        $purpose = match ($this->status) {
            SubscriptionStatus::PENDING_INSPECTION => $this->inspection_fee_paid
                ? null
                : PaymentPurpose::INSPECTION_FEE,
            SubscriptionStatus::INSPECTED,
            SubscriptionStatus::PENDING => PaymentPurpose::SUBSCRIPTION,
            default => null,
        };

        if (!$purpose || !$this->relationLoaded('payments')) {
            return null;
        }

        /** @var Payment|null $payment */
        $payment = $this->payments
            ->where('purpose', $purpose)
            ->whereIn('status', [PaymentStatus::PENDING, PaymentStatus::PAID])
            ->sortByDesc('id')
            ->first();

        if (!$payment) {
            return null;
        }

        return PaymentInfo::fromPayment($payment);
    }

    private function resolveNextStep(): ?array
    {
        return match ($this->status) {
            SubscriptionStatus::PENDING_INSPECTION => $this->inspection_fee_paid ? [
                'action'  => 'wait_inspection',
                'screen'  => 'booking/create',
                'message' => __('messages.next_step_wait_inspection'),
                'amount'  => null,
            ] : [
                'action'  => 'pay_upfront',
                'screen'  => 'subscription/payment',
                'message' => __('messages.next_step_payment_upfront'),
                'amount'  => $this->plan?->inspection_fee,
            ],
            SubscriptionStatus::INSPECTED => [
                'action'  => 'pay_subscription',
                'screen'  => 'subscription/complete-payment',
                'message' => __('messages.next_step_payment'),
                'amount'  => $this->total_price,
            ],
            SubscriptionStatus::PENDING => [
                'action'  => 'pay_subscription',
                'screen'  => 'subscription/payment',
                'message' => __('messages.next_step_payment'),
                'amount'  => $this->total_price,
            ],
            SubscriptionStatus::ACTIVE => $this->isNearExpiry() ? [
                'action'  => 'renew',
                'screen'  => 'subscription/renew',
                'message' => __('messages.next_step_renew'),
            ] : null,
            default => null,
        };
    }
}
