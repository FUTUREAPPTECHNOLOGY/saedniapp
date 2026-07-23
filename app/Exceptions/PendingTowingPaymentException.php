<?php

namespace App\Exceptions;

use App\Actions\Payment\InitiatePayment;
use App\Models\Booking;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

/**
 * Thrown when user tries to create a towing booking while an existing
 * booking has an unpaid towing fee (towing_paid = false, status PENDING/CONFIRMED).
 *
 * Returns the existing booking + cached payment info so Flutter can route
 * directly to payment without creating a duplicate booking.
 */
class PendingTowingPaymentException extends Exception
{
    public function __construct(
        public readonly Booking $booking,
    ) {
        parent::__construct(__('messages.pending_towing_payment'));
    }

    public function render(): JsonResponse
    {
        $cached = Cache::get(InitiatePayment::cacheKey($this->booking->getMorphClass(), $this->booking->id));

        return response()->json([
            'status'  => 'error',
            'code'    => 'pending_towing_payment',
            'message' => $this->getMessage(),
            'data'    => [
                'booking_id'  => $this->booking->id,
                'towing_cost' => (float) $this->booking->towing_cost,
                'payment_info' => $cached ? [
                    'amount'             => $cached['amount'] ?? (float) $this->booking->towing_cost,
                    'currency'           => $cached['currency'] ?? config('myfatoorah.currency', 'SAR'),
                    'customer_reference' => $cached['customer_reference'] ?? null,
                ] : null,
                'retry_url'   => route('api.v1.bookings.retry-towing-payment', $this->booking->id),
            ],
        ], 409);
    }
}
