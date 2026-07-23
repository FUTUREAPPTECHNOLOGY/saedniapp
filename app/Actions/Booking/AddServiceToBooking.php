<?php

namespace App\Actions\Booking;

use App\Actions\Payment\GetOrInitiatePayment;
use App\Enums\BookingStatus;
use App\Enums\PaymentPurpose;
use App\Enums\RentalStatus;
use App\Exceptions\PendingTowingPaymentException;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\CarRental;
use App\Models\User;
use App\Services\BookingPricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class AddServiceToBooking
{
    public function __construct(
        private readonly BookingPricingService $pricingService,
        private readonly GetOrInitiatePayment  $getOrInitiatePayment,
    ) {}

    public function execute(User $user, int $bookingId, string $service, ?string $pickupLocation): JsonResponse
    {
        return DB::transaction(function () use ($user, $bookingId, $service, $pickupLocation): JsonResponse {
            $booking = $user->bookings()
                ->whereIn('status', [BookingStatus::PENDING->value, BookingStatus::CONFIRMED->value])
                ->with(['subscription.plan', 'payments'])
                ->lockForUpdate()
                ->find($bookingId);

            if (!$booking) {
                abort(Response::HTTP_NOT_FOUND, __('messages.booking_not_found'));
            }

            if ($service === 'towing') {
                return $this->attachTowing($user, $booking, $pickupLocation);
            }

            return $this->attachRentalCar($booking);
        });
    }

    private function attachTowing(User $user, Booking $booking, ?string $pickupLocation): JsonResponse
    {
        if ($booking->towing_requested) {
            abort(Response::HTTP_CONFLICT, __('messages.service_already_active'));
        }

        // Block if there's another unpaid towing booking
        $pendingTowing = Booking::where('user_id', $user->id)
            ->where('towing_requested', true)
            ->where('towing_paid', false)
            ->where('towing_cost', '>', 0)
            ->whereIn('status', [BookingStatus::PENDING->value, BookingStatus::CONFIRMED->value])
            ->where('id', '!=', $booking->id)
            ->lockForUpdate()
            ->first();

        if ($pendingTowing) {
            throw new PendingTowingPaymentException($pendingTowing);
        }

        $towingCost = $this->pricingService->towingPrice($booking->subscription);

        $booking->update([
            'towing_requested' => true,
            'towing_cost'      => $towingCost,
            'towing_paid'      => (float) $towingCost === 0.0,
            'pickup_location'  => $pickupLocation,
        ]);

        $booking->refresh();

        if ((float) $towingCost <= 0) {
            return response()->json([
                'status'  => 'success',
                'message' => __('messages.service_added'),
                'data'    => ['booking' => new BookingResource($booking->load(['report', 'subscription', 'rental.payments', 'rental.replacementCar']))],
            ]);
        }

        $payment = $this->getOrInitiatePayment->execute(
            payable: $booking,
            purpose: PaymentPurpose::BOOKING_TOWING,
            amount: $towingCost,
            userId: $user->id,
            customerName: $user->name ?: $user->phone,
            customerEmail: $user->email,
        );

        return response()->json([
            'status'  => 'success',
            'message' => __('messages.payment_initiated'),
            'data'    => [
                'booking'      => new BookingResource($booking->load(['report', 'subscription', 'rental.payments', 'rental.replacementCar'])),
                'payment_info' => [
                    'payment_id'         => $payment['payment_id'],
                    'session_id'         => $payment['session_id'],
                    'amount'             => $payment['amount'],
                    'currency'           => $payment['currency'],
                    'customer_reference' => $payment['customer_reference'],
                ],
            ],
        ]);
    }

    private function attachRentalCar(Booking $booking): JsonResponse
    {
        if ($booking->rental_car_requested) {
            abort(Response::HTTP_CONFLICT, __('messages.service_already_active'));
        }

        $booking->update(['rental_car_requested' => true]);
        $dailyRate = $this->pricingService->rentalDailyRate($booking->subscription);
        $rental = $booking->rental()->lockForUpdate()->first();

        if (!$rental) {
            CarRental::create([
                'booking_id' => $booking->id,
                'user_id'    => $booking->user_id,
                'status'     => RentalStatus::PENDING,
                'daily_rate' => $dailyRate,
            ]);
        } elseif ($this->canResetRentalToPending($rental)) {
            $rental->update([
                'status'     => RentalStatus::PENDING,
                'daily_rate' => $dailyRate,
            ]);
        }

        return response()->json([
            'status'  => 'success',
            'message' => __('messages.service_added'),
            'data'    => ['booking' => new BookingResource($booking->fresh(['report', 'subscription', 'rental.payments', 'rental.replacementCar']))],
        ]);
    }

    private function canResetRentalToPending(CarRental $rental): bool
    {
        return $rental->status === RentalStatus::RETURN_REQUESTED
            && $rental->replacement_car_id === null
            && $rental->started_at === null
            && $rental->delivered_at === null
            && $rental->returned_at === null
            && $rental->paid_at === null;
    }
}
