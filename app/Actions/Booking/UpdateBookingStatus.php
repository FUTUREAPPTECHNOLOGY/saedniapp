<?php

namespace App\Actions\Booking;

use App\Enums\BookingStatus;
use App\Enums\ReportStatus;
use App\Models\Booking;
use App\Services\NotificationService;
use Illuminate\Validation\ValidationException;

class UpdateBookingStatus
{
    public function __construct(
        private readonly NotificationService $notificationService,
    ) {}

    public function execute(Booking $booking, BookingStatus $status, ?string $adminNotes = null): Booking
    {
        if (
            $status === BookingStatus::COMPLETED
            && $booking->requiresMaintenanceReport()
            && !$this->hasMaintenanceReport($booking)
        ) {
            throw ValidationException::withMessages([
                'status' => [__('messages.booking_report_required_before_completion')],
            ]);
        }

        $data = ['status' => $status->value];

        if ($adminNotes !== null) {
            $data['admin_notes'] = $adminNotes;
        }

        $data = match($status) {
            BookingStatus::CONFIRMED   => array_merge($data, ['confirmed_at'  => now()]),
            BookingStatus::COMPLETED   => array_merge($data, ['completed_at'  => now()]),
            BookingStatus::CANCELLED   => array_merge($data, ['cancelled_at'  => now()]),
            default                    => $data,
        };

        $booking->update($data);

        $notificationKey = match($status) {
            BookingStatus::CONFIRMED => 'booking_confirmed',
            BookingStatus::COMPLETED => 'booking_completed',
            BookingStatus::CANCELLED => 'booking_cancelled',
            default                  => null,
        };

        if ($notificationKey) {
            $this->notificationService->sendPush(
                user: $booking->user,
                title: __("notifications.{$notificationKey}_title"),
                body: __("notifications.{$notificationKey}_body"),
                data: ['type' => $notificationKey, 'booking_id' => (string) $booking->id],
            );
        }

        return $booking->fresh();
    }

    private function hasMaintenanceReport(Booking $booking): bool
    {
        $report = $booking->report()->withCount('items')->first();

        if (!$report || $report->status === ReportStatus::DRAFT) {
            return false;
        }

        return filled($report->notes)
            || filled($report->file_path)
            || (float) $report->amount > 0
            || $report->items_count > 0;
    }
}
