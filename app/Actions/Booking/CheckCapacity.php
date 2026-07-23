<?php

namespace App\Actions\Booking;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingPaymentIntent;
use App\Models\Setting;
use Illuminate\Validation\ValidationException;

class CheckCapacity
{
    /**
     * Check if a given date still has booking capacity.
     * Throws ValidationException if the date is full.
     */
    public function execute(string $date, ?int $excludeBookingId = null): void
    {
        $capacity = $this->capacityForDate($date);

        $count = Booking::where('scheduled_date', $date)
            ->whereNotIn('status', [BookingStatus::CANCELLED->value])
            ->when($excludeBookingId, fn ($query) => $query->whereKeyNot($excludeBookingId))
            ->count();

        $count += BookingPaymentIntent::where('scheduled_date', $date)
            ->where('status', 'pending')
            ->where(function ($query): void {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->count();

        if ($count >= $capacity) {
            throw ValidationException::withMessages([
                'scheduled_date' => [__('messages.booking_date_full')],
            ]);
        }
    }

    /**
     * Get available dates for the next N days with capacity info.
     */
    public function getAvailableDates(int $days = 30): array
    {
        $counts = Booking::whereBetween('scheduled_date', [today(), today()->addDays($days)])
            ->whereNotIn('status', [BookingStatus::CANCELLED->value])
            ->selectRaw('scheduled_date, COUNT(*) as bookings_count')
            ->groupBy('scheduled_date')
            ->pluck('bookings_count', 'scheduled_date')
            ->toArray();

        $intentCounts = BookingPaymentIntent::whereBetween('scheduled_date', [today(), today()->addDays($days)])
            ->where('status', 'pending')
            ->where(function ($query): void {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->selectRaw('scheduled_date, COUNT(*) as intents_count')
            ->groupBy('scheduled_date')
            ->pluck('intents_count', 'scheduled_date')
            ->toArray();

        $dates = [];
        for ($i = 0; $i <= $days; $i++) {
            $date = today()->addDays($i)->toDateString();
            $capacity = $this->capacityForDate($date);
            $booked = ($counts[$date] ?? 0) + ($intentCounts[$date] ?? 0);
            $dates[] = [
                'date'      => $date,
                'available' => $booked < $capacity,
                'remaining' => max(0, $capacity - $booked),
            ];
        }

        return $dates;
    }

    private function capacityForDate(string $date): int
    {
        // 0=Sunday, 1=Monday, ..., 6=Saturday
        $dow = (int) \Carbon\Carbon::parse($date)->dayOfWeek;
        return (int) Setting::get("daily_booking_capacity_{$dow}", 20);
    }
}
