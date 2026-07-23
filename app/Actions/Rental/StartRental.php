<?php

namespace App\Actions\Rental;

use App\Enums\RentalStatus;
use App\Enums\BookingStatus;
use App\Enums\ReplacementCarStatus;
use App\Models\Booking;
use App\Models\CarRental;
use App\Models\ReplacementCar;
use App\Services\BookingPricingService;
use App\Services\NotificationService;
use Illuminate\Validation\ValidationException;

class StartRental
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly BookingPricingService $pricingService,
    ) {}

    public function execute(Booking $booking, ?ReplacementCar $replacementCar = null, ?string $deliveryNotes = null): CarRental
    {
        if (!$booking->rental_car_requested) {
            throw ValidationException::withMessages([
                'rental' => [__('messages.rental_not_requested')],
            ]);
        }

        $rental = $booking->rental;

        if ($rental && !$rental->isPending()) {
            throw ValidationException::withMessages([
                'rental' => [__('messages.rental_already_started')],
            ]);
        }

        $subscription = $booking->subscription;
        $dailyRate = $this->pricingService->rentalDailyRate($subscription);

        if ($replacementCar && !$replacementCar->isAvailable()) {
            throw ValidationException::withMessages([
                'replacement_car_id' => [__('messages.replacement_car_not_available')],
            ]);
        }

        if ($rental) {
            $rental->update([
                'replacement_car_id' => $replacementCar?->id,
                'status'             => RentalStatus::ACTIVE,
                'started_at'         => now(),
                'delivered_at'       => now(),
                'daily_rate'         => $dailyRate,
                'delivery_notes'     => $deliveryNotes,
            ]);
            $result = $rental->fresh();
        } else {
            $result = CarRental::create([
                'booking_id'          => $booking->id,
                'user_id'             => $booking->user_id,
                'replacement_car_id'  => $replacementCar?->id,
                'status'              => RentalStatus::ACTIVE,
                'started_at'          => now(),
                'delivered_at'        => now(),
                'daily_rate'          => $dailyRate,
                'delivery_notes'      => $deliveryNotes,
            ]);
        }

        $replacementCar?->update(['status' => ReplacementCarStatus::ASSIGNED]);

        $booking->update([
            'status' => BookingStatus::IN_PROGRESS,
        ]);

        $this->notificationService->sendPush(
            user: $booking->user,
            title: __('notifications.rental_started_title'),
            body: __('notifications.rental_started_body'),
            data: ['type' => 'rental_started', 'booking_id' => (string) $booking->id],
        );

        return $result;
    }
}
