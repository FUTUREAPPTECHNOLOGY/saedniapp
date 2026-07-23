<?php

namespace App\Actions\Rental;

use App\Enums\RentalStatus;
use App\Enums\BookingStatus;
use App\Enums\ReplacementCarStatus;
use App\Models\CarRental;
use App\Services\NotificationService;
use Illuminate\Validation\ValidationException;

class ReturnRental
{
    public function __construct(
        private readonly NotificationService $notificationService,
    ) {}

    public function execute(CarRental $rental, ?int $totalDays = null, ?string $returnNotes = null): CarRental
    {
        // Already returned — return as-is (idempotent).
        // total_amount and returned_at were locked in on first call,
        // so a second call to returnCar won't change the charged amount.
        if ($rental->isReturned() || $rental->status === RentalStatus::PAID) {
            return $rental;
        }

        if (!$rental->isActive() && !$rental->isReturnRequested()) {
            throw ValidationException::withMessages([
                'rental' => [__('messages.rental_not_active')],
            ]);
        }

        $totalDays   = $totalDays !== null
            ? max(1, $totalDays)
            : max(1, (int) ceil($rental->started_at->diffInHours(now()) / 24));
        $totalAmount = $totalDays * $rental->daily_rate;

        $rental->update([
            'status'       => RentalStatus::RETURNED,
            'returned_at'  => now(),
            'total_days'   => $totalDays,
            'total_amount' => $totalAmount,
            'return_notes'  => $returnNotes,
        ]);

        $rental->replacementCar?->update(['status' => ReplacementCarStatus::AVAILABLE]);

        $rental->booking?->update((float) $totalAmount <= 0.0
            ? ['status' => BookingStatus::COMPLETED, 'completed_at' => now()]
            : ['status' => BookingStatus::IN_PROGRESS]
        );

        $this->notificationService->sendPush(
            user: $rental->user,
            title: __('notifications.rental_returned_title'),
            body: __('notifications.rental_returned_body', [
                'amount' => number_format($totalAmount, 2),
                'days'   => $totalDays,
            ]),
            data: ['type' => 'rental_returned', 'rental_id' => (string) $rental->id],
        );

        return $rental->fresh();
    }
}
