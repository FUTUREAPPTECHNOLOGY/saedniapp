<?php

namespace App\Actions\Booking;

use App\DTOs\Booking\CreateBookingDTO;
use App\Enums\BookingStatus;
use App\Enums\SubscriptionStatus;
use App\Exceptions\PendingTowingPaymentException;
use App\Models\Booking;
use App\Models\BookingPaymentIntent;
use App\Models\User;
use App\Services\BookingPricingService;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateBooking
{
    public function __construct(
        private readonly CheckCapacity $checkCapacity,
        private readonly NotificationService $notificationService,
        private readonly BookingPricingService $pricingService,
    ) {}

    public function execute(User $user, CreateBookingDTO $dto): Booking
    {
        return DB::transaction(function () use ($user, $dto) {
            // Check booking capacity for the requested date
            $this->checkCapacity->execute($dto->scheduledDate);

            $subscription = $user->subscriptions()
                ->where('vehicle_id', $dto->vehicleId)
                ->where('status', SubscriptionStatus::ACTIVE->value)
                ->latest()
                ->first();

            if (!$subscription) {
                throw ValidationException::withMessages([
                    'subscription' => [__('messages.no_subscription')],
                ]);
            }

            // Block new towing request if user has an unpaid towing booking
            if ($dto->towingRequested) {
                $pendingTowing = Booking::where('user_id', $user->id)
                    ->where('user_subscription_id', $subscription->id)
                    ->where('towing_requested', true)
                    ->where('towing_paid', false)
                    ->where('towing_cost', '>', 0)
                    ->whereIn('status', [BookingStatus::PENDING->value, BookingStatus::CONFIRMED->value])
                    ->lockForUpdate()
                    ->first();

                if ($pendingTowing) {
                    throw new PendingTowingPaymentException($pendingTowing);
                }
            }

            $towingCost = null;

            if ($dto->towingRequested) {
                $towingCost = $this->pricingService->towingPrice($subscription);
            }

            $booking = Booking::create([
                'user_id'              => $user->id,
                'user_subscription_id' => $subscription->id,
                'status'               => BookingStatus::PENDING,
                'scheduled_date'       => $dto->scheduledDate,
                'scheduled_time'       => $dto->scheduledTime,
                'time_period'          => $dto->timePeriod,
                'notes'                => $dto->notes,
                'towing_requested'     => $dto->towingRequested,
                'towing_cost'          => $towingCost,
                'towing_paid'          => $dto->towingRequested && (float) $towingCost === 0.0,
                'rental_car_requested' => $dto->rentalCarRequested,
                'pickup_location'      => $dto->towingRequested ? $dto->pickupLocation : null,
            ]);

            $this->notificationService->sendPush(
                user: $user,
                title: __('notifications.booking_created_title'),
                body: __('notifications.booking_created_body'),
                data: ['type' => 'booking_created', 'booking_id' => (string) $booking->id],
            );

            return $booking;
        });
    }

    public function createPaymentIntent(User $user, CreateBookingDTO $dto): BookingPaymentIntent
    {
        return DB::transaction(function () use ($user, $dto) {
            $this->checkCapacity->execute($dto->scheduledDate);

            $subscription = $user->subscriptions()
                ->where('vehicle_id', $dto->vehicleId)
                ->where('status', SubscriptionStatus::ACTIVE->value)
                ->latest()
                ->first();

            if (!$subscription) {
                throw ValidationException::withMessages([
                    'subscription' => [__('messages.no_subscription')],
                ]);
            }

            $pendingTowing = Booking::where('user_id', $user->id)
                ->where('user_subscription_id', $subscription->id)
                ->where('towing_requested', true)
                ->where('towing_paid', false)
                ->where('towing_cost', '>', 0)
                ->whereIn('status', [BookingStatus::PENDING->value, BookingStatus::CONFIRMED->value])
                ->lockForUpdate()
                ->first();

            if ($pendingTowing) {
                throw new PendingTowingPaymentException($pendingTowing);
            }

            $intent = BookingPaymentIntent::where('user_id', $user->id)
                ->where('user_subscription_id', $subscription->id)
                ->where('status', 'pending')
                ->where('towing_requested', true)
                ->where('towing_cost', '>', 0)
                ->where(function ($query): void {
                    $query->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now());
                })
                ->with(['payments' => fn ($query) => $query->latest()])
                ->lockForUpdate()
                ->first();

            if ($intent && $intent->payments->first()?->isPending()) {
                return $intent;
            }

            if ($intent) {
                $intent->update(['status' => 'expired']);
            }

            BookingPaymentIntent::where('user_id', $user->id)
                ->where('user_subscription_id', $subscription->id)
                ->where('status', 'pending')
                ->where('towing_requested', true)
                ->where('towing_cost', '>', 0)
                ->where('expires_at', '<=', now())
                ->update(['status' => 'expired']);

            $towingCost = $this->pricingService->towingPrice($subscription);

            if ((float) $towingCost <= 0) {
                throw ValidationException::withMessages([
                    'towing_requested' => [__('messages.no_payment_required')],
                ]);
            }

            return BookingPaymentIntent::create([
                'user_id'              => $user->id,
                'user_subscription_id' => $subscription->id,
                'scheduled_date'       => $dto->scheduledDate,
                'scheduled_time'       => $dto->scheduledTime,
                'time_period'          => $dto->timePeriod,
                'notes'                => $dto->notes,
                'towing_requested'     => true,
                'towing_cost'          => $towingCost,
                'rental_car_requested' => $dto->rentalCarRequested,
                'pickup_location'      => $dto->pickupLocation,
                'status'               => 'pending',
            ]);
        });
    }
}
