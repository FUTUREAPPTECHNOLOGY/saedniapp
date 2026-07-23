<?php

namespace App\Notifications;

use App\Models\Payment;
use App\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PaymentProcessedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Payment $payment,
        private readonly bool $success,
    ) {}

    /**
     * Store in the `notifications` table; FCM is dispatched separately
     * via NotificationService (uses the kreait/firebase SDK, not Laravel channels).
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type'       => $this->success ? 'payment_success' : 'payment_failed',
            'payment_id' => $this->payment->id,
            'purpose'    => $this->payment->purpose->value,
            'amount'     => (float) $this->payment->amount,
            'currency'   => $this->payment->currency,
            'title'      => $this->title(),
            'body'       => $this->body(),
        ];
    }

    public function pushViaFcm(NotificationService $service): void
    {
        $user = $this->payment->user;

        if (!$user) {
            return;
        }

        $service->sendPush(
            user: $user,
            title: $this->title(),
            body: $this->body(),
            data: [
                'type'         => $this->success ? 'payment_success' : 'payment_failed',
                'payment_id'   => (string) $this->payment->id,
                'purpose'      => $this->payment->purpose->value,
                'payable_id'   => (string) $this->payment->payable_id,
                'payable_type' => class_basename($this->payment->payable_type),
            ],
        );
    }

    private function title(): string
    {
        return $this->success
            ? __('notifications.payment_success_title')
            : __('notifications.payment_failed_title');
    }

    private function body(): string
    {
        $key = $this->success
            ? 'notifications.payment_success_body'
            : 'notifications.payment_failed_body';

        return __($key, [
            'amount'   => number_format((float) $this->payment->amount, 2),
            'currency' => $this->payment->currency,
            'purpose'  => __('notifications.payment_purpose_' . $this->payment->purpose->value),
        ]);
    }
}
