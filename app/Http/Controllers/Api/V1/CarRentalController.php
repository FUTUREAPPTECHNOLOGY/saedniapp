<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Rental\RequestRentalReturn;
use App\Actions\Rental\StartRental;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Resources\CarRentalResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CarRentalController extends BaseApiController
{
    public function __construct(
        private readonly StartRental          $startRental,
        private readonly RequestRentalReturn  $requestRentalReturn,
    ) {}

    /**
     * Get rental status for a booking.
     */
    public function show(Request $request, int $bookingId): JsonResponse
    {
        $booking = $request->user()
            ->bookings()
            ->with(['rental.payments', 'rental.replacementCar'])
            ->findOrFail($bookingId);

        if (!$booking->rental) {
            return $this->error(__('messages.no_rental'), 404);
        }

        return $this->success(new CarRentalResource($booking->rental));
    }

    /**
     * Start a car rental for a booking.
     */
    public function start(Request $request, int $bookingId): JsonResponse
    {
        $booking = $request->user()
            ->bookings()
            ->with(['rental', 'rental.replacementCar'])
            ->findOrFail($bookingId);

        $rental = $this->startRental->execute($booking);

        return $this->success(
            new CarRentalResource($rental),
            __('messages.rental_started'),
            201
        );
    }

    /**
     * Request rented car return — admin must approve days before invoice creation.
     */
    public function returnCar(Request $request, int $bookingId): JsonResponse
    {
        $user    = $request->user();
        $booking = $user
            ->bookings()
            ->with(['rental', 'rental.replacementCar'])
            ->findOrFail($bookingId);

        if (!$booking->rental) {
            return $this->error(__('messages.no_rental'), 404);
        }

        $rental = $this->requestRentalReturn->execute($booking->rental);

        return $this->success([
            'rental' => new CarRentalResource($rental),
            'payment_info' => null,
        ], __('messages.rental_return_requested'));
    }
}
