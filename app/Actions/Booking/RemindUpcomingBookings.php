<?php

namespace App\Actions\Booking;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\NotificationService;

class RemindUpcomingBookings
{
    public function __construct(
        private readonly NotificationService $notificationService,
    ) {}

    public function execute(): int
    {
        $tomorrow = now()->addDay()->toDateString();

        $bookings = Booking::with('user')
            ->whereIn('status', [BookingStatus::PENDING->value, BookingStatus::CONFIRMED->value])
            ->where('scheduled_date', $tomorrow)
            ->get();

        foreach ($bookings as $booking) {
            $this->notificationService->sendPush(
                user: $booking->user,
                title: __('notifications.booking_reminder_title'),
                body: __('notifications.booking_reminder_body', [
                    'date' => $booking->scheduled_date->format('Y/m/d'),
                ]),
                data: ['type' => 'booking_reminder', 'booking_id' => (string) $booking->id],
            );
        }

        return $bookings->count();
    }
}
