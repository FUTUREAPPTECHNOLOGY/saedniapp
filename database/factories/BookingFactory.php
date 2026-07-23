<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookingFactory extends Factory
{
    protected $model = Booking::class;

    public function definition(): array
    {
        $status      = fake()->randomElement(BookingStatus::cases());
        $scheduledAt = fake()->dateTimeBetween('-3 months', '+1 month');

        return [
            'status'         => $status->value,
            'scheduled_date' => $scheduledAt,
            'scheduled_time' => fake()->randomElement(['09:00', '10:00', '11:00', '13:00', '14:00', '15:00', null]),
            'notes'          => fake()->optional(0.5)->sentence(),
            'admin_notes'    => fake()->optional(0.3)->sentence(),
            'confirmed_at'   => in_array($status, [BookingStatus::CONFIRMED, BookingStatus::IN_PROGRESS, BookingStatus::COMPLETED])
                                    ? fake()->dateTimeBetween('-2 months', '-1 day')
                                    : null,
            'completed_at'   => $status === BookingStatus::COMPLETED
                                    ? fake()->dateTimeBetween('-1 month', 'now')
                                    : null,
            'cancelled_at'   => $status === BookingStatus::CANCELLED ? now() : null,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn() => [
            'status'       => BookingStatus::PENDING->value,
            'confirmed_at' => null,
            'completed_at' => null,
            'cancelled_at' => null,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn() => [
            'status'       => BookingStatus::COMPLETED->value,
            'confirmed_at' => now()->subDays(5),
            'completed_at' => now()->subDays(1),
            'cancelled_at' => null,
        ]);
    }
}
