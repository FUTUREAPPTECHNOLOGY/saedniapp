<?php

namespace App\Actions\Booking;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\NotificationService;

class ExpireBookings
{
    public function __construct(
        private readonly NotificationService $notificationService,
    ) {}

    public function execute(): int
    {
        $bookings = Booking::with('user')
            ->whereIn('status', [BookingStatus::PENDING->value, BookingStatus::CONFIRMED->value])
            ->where('scheduled_date', '<', now()->toDateString())
            ->get();

        foreach ($bookings as $booking) {
            $booking->update([
                'status'       => BookingStatus::CANCELLED,
                'cancelled_at' => now(),
            ]);

            $this->notificationService->sendPush(
                user: $booking->user,
                title: __('notifications.booking_expired_title'),
                body: __('notifications.booking_expired_body'),
                data: ['type' => 'booking_expired', 'booking_id' => (string) $booking->id],
            );
        }

        return $bookings->count();
    }
}
