<?php

namespace App\Actions\Report;

use App\Actions\Payment\GetOrInitiatePayment;
use App\Actions\Payment\InitiatePayment;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Enums\ReportStatus;
use App\Models\Payment;
use App\Models\Report;
use App\Services\NotificationService;
use App\Support\PaymentInfo;
use Illuminate\Support\Facades\Cache;

class RespondToReport
{
    public function __construct(
        private readonly GetOrInitiatePayment $getOrInitiatePayment,
        private readonly NotificationService $notificationService,
    ) {}

    /**
     * @return array{report: Report, payment_info: ?array}
     */
    public function execute(Report $report, bool $approved, ?string $rejectionReason = null): array
    {
        if (!$approved) {
            $report->update([
                'status'           => ReportStatus::REJECTED->value,
                'rejection_reason' => $rejectionReason,
                'rejected_at'      => now(),
            ]);

            // Cancel any pending payment — user rejected, no payment should go through
            Payment::where('payable_type', $report->getMorphClass())
                ->where('payable_id', $report->id)
                ->where('status', PaymentStatus::PENDING)
                ->update([
                    'status'         => PaymentStatus::FAILED,
                    'failure_reason' => 'report_rejected',
                ]);

            Cache::forget(InitiatePayment::cacheKey($report->getMorphClass(), $report->id));

            $this->notificationService->sendPush(
                user: $report->user,
                title: __('notifications.report_rejected_title'),
                body: __('notifications.report_rejected_body'),
                data: ['type' => 'report_rejected', 'report_id' => (string) $report->id],
            );

            return ['report' => $report->fresh(), 'payment_info' => null];
        }

        $report->update([
            'status'      => ReportStatus::APPROVED->value,
            'approved_at' => now(),
        ]);

        $report->refresh()->load('user');

        $this->notificationService->sendPush(
            user: $report->user,
            title: __('notifications.report_approved_title'),
            body: __('notifications.report_approved_body'),
            data: ['type' => 'report_approved', 'report_id' => (string) $report->id],
        );

        // Free report — no payment needed
        if (!$report->hasPaymentDue()) {
            return ['report' => $report, 'payment_info' => null];
        }

        $payment = $this->getOrInitiatePayment->execute(
            payable: $report,
            purpose: PaymentPurpose::REPAIR_COST,
            amount: (float) $report->amount,
            userId: $report->user_id,
            customerName: $report->user->name ?: $report->user->phone,
            customerEmail: $report->user->email,
        );

        return [
            'report'       => $report,
            'payment_info' => PaymentInfo::fromInitiation($payment),
        ];
    }
}
