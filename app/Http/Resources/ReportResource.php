<?php

namespace App\Http\Resources;

use App\Enums\PaymentStatus;
use App\Support\PaymentInfo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $payment = $this->relationLoaded('payments')
            ? $this->payments
                ->whereIn('status', [PaymentStatus::PENDING, PaymentStatus::PAID])
                ->sortByDesc('id')
                ->first()
            : null;

        return [
            'id'               => $this->id,
            'booking_id'       => $this->booking_id,
            'status'           => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
                'color' => $this->status->color(),
            ],
            'notes'            => $this->notes,
            'amount'           => (float) $this->amount,
            'file_url'         => $this->fileUrl(),
            'pdf_url'          => $this->fileUrl(),
            'rejection_reason' => $this->rejection_reason,
            'sent_at'          => $this->sent_at?->toIso8601String(),
            'approved_at'      => $this->approved_at?->toIso8601String(),
            'rejected_at'      => $this->rejected_at?->toIso8601String(),
            'paid_at'          => $this->paid_at?->toIso8601String(),
            'payment_info'     => PaymentInfo::fromPayment($payment),
            'items'            => $this->whenLoaded('items', fn() =>
                $this->items->map(fn($item) => [
                    'id'        => $item->id,
                    'name'      => $item->name,
                    'condition' => $item->condition,
                    'condition_label' => $item->conditionLabel(),
                    'condition_color' => $item->conditionColor(),
                    'notes'     => $item->notes,
                ])
            ),
            'created_at'       => $this->created_at?->toIso8601String(),
        ];
    }
}
