<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Booking\AddServiceToBooking;
use App\Actions\Booking\CheckCapacity;
use App\Actions\Booking\CreateBooking;
use App\Actions\Payment\GetOrInitiatePayment;
use App\Actions\Payment\InitiatePayment;
use App\DTOs\Booking\CreateBookingDTO;
use App\Enums\BookingStatus;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Booking\AddServiceRequest;
use App\Http\Requests\Booking\CreateBookingRequest;
use App\Http\Requests\Booking\RescheduleBookingRequest;
use App\Http\Resources\BookingPaymentIntentResource;
use App\Http\Resources\BookingResource;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class BookingController extends BaseApiController
{
    public function __construct(
        private readonly CreateBooking        $createBooking,
        private readonly CheckCapacity        $checkCapacity,
        private readonly GetOrInitiatePayment $getOrInitiatePayment,
        private readonly AddServiceToBooking  $addServiceToBooking,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $bookings = $request->user()
            ->bookings()
            ->with(['report', 'subscription', 'rental.payments', 'rental.replacementCar'])
            ->where(function ($query): void {
                $query->where('towing_requested', false)
                    ->orWhere('towing_cost', '<=', 0)
                    ->orWhere('towing_paid', true);
            })
            ->when($request->filled('vehicle_id'), function ($query) use ($request): void {
                $query->whereHas('subscription', function ($subscriptionQuery) use ($request): void {
                    $subscriptionQuery->where('vehicle_id', (int) $request->query('vehicle_id'));
                });
            })
            ->latest()
            ->get();

        return $this->success(BookingResource::collection($bookings));
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $booking = $request->user()
            ->bookings()
            ->with(['report.items', 'subscription', 'rental.payments', 'rental.replacementCar'])
            ->findOrFail($id);

        return $this->success(new BookingResource($booking));
    }

    public function store(CreateBookingRequest $request): JsonResponse
    {
        $user    = $request->user();
        $dto     = CreateBookingDTO::fromRequest($request);

        $data = DB::transaction(function () use ($user, $dto) {
            if ($dto->towingRequested) {
                $intent = $this->createBooking->createPaymentIntent($user, $dto);

                $payment = $this->getOrInitiatePayment->execute(
                    payable: $intent,
                    purpose: PaymentPurpose::BOOKING_TOWING,
                    amount: (float) $intent->towing_cost,
                    userId: $user->id,
                    customerName: $user->name ?: $user->phone,
                    customerEmail: $user->email,
                );

                $intent->forceFill(['expires_at' => $payment['payment']->expires_at])->save();

                return [
                    'booking' => null,
                    'booking_payment_intent' => new BookingPaymentIntentResource($intent->fresh()),
                    'payment_info' => [
                        'payment_id'         => $payment['payment_id'],
                        'session_id'         => $payment['session_id'],
                        'amount'             => $payment['amount'],
                        'currency'           => $payment['currency'],
                        'customer_reference' => $payment['customer_reference'],
                    ],
                ];
            }

            $booking = $this->createBooking->execute($user, $dto);

            return ['booking' => new BookingResource($booking)];
        });

        return $this->success(
            $data,
            $data['booking'] === null ? __('messages.payment_initiated') : 'تم حجز الموعد بنجاح',
            201
        );
    }

    /**
     * Get available dates for the next 30 days with capacity info.
     */
    public function availableDates(): JsonResponse
    {
        return $this->success($this->checkCapacity->getAvailableDates());
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $booking = $request->user()
            ->bookings()
            ->whereIn('status', [BookingStatus::PENDING->value, BookingStatus::CONFIRMED->value])
            ->findOrFail($id);

        $booking->update([
            'status'       => BookingStatus::CANCELLED,
            'cancelled_at' => now(),
        ]);

        if ($booking->towing_requested && $booking->towing_cost > 0) {
            Payment::where('payable_type', $booking->getMorphClass())
                ->where('payable_id', $booking->id)
                ->where('status', PaymentStatus::PENDING)
                ->update([
                    'status'         => PaymentStatus::FAILED,
                    'failure_reason' => 'booking_cancelled',
                ]);

            Cache::forget(InitiatePayment::cacheKey($booking->getMorphClass(), $booking->id));
        }

        return $this->success(new BookingResource($booking), 'تم إلغاء الحجز');
    }

    public function reschedule(RescheduleBookingRequest $request, int $id): JsonResponse
    {
        $booking = DB::transaction(function () use ($request, $id): BookingResource {
            $booking = $request->user()
                ->bookings()
                ->whereIn('status', [BookingStatus::PENDING->value, BookingStatus::CONFIRMED->value])
                ->lockForUpdate()
                ->findOrFail($id);

            $this->checkCapacity->execute($request->validated('scheduled_date'), $booking->id);

            $booking->update([
                'original_scheduled_date' => $booking->original_scheduled_date ?? $booking->scheduled_date,
                'original_scheduled_time' => $booking->original_scheduled_time ?? $booking->scheduled_time,
                'original_time_period'    => $booking->original_time_period ?? $booking->time_period?->value,
                'scheduled_date'          => $request->validated('scheduled_date'),
                'scheduled_time'          => $request->validated('scheduled_time'),
                'time_period'             => $request->validated('time_period'),
                'rescheduled_at'          => now(),
                'reschedule_count'        => $booking->reschedule_count + 1,
            ]);

            return new BookingResource(
                $booking->fresh(['report', 'subscription', 'rental.payments', 'rental.replacementCar'])
            );
        });

        return $this->success($booking, __('messages.booking_rescheduled'));
    }

    public function addService(AddServiceRequest $request, int $id): JsonResponse
    {
        return $this->addServiceToBooking->execute(
            user: $request->user(),
            bookingId: $id,
            service: $request->validated('service'),
            pickupLocation: $request->validated('pickup_location'),
        );
    }

    /**
     * Retry towing payment for an existing booking.
     * Used when the cached payment link expired or the user abandoned payment.
     */
    public function retryTowingPayment(Request $request, int $id): JsonResponse
    {
        $user    = $request->user();
        $booking = $user
            ->bookings()
            ->whereIn('status', [BookingStatus::PENDING->value, BookingStatus::CONFIRMED->value])
            ->where('towing_requested', true)
            ->where('towing_paid', false)
            ->where('towing_cost', '>', 0)
            ->findOrFail($id);

        $payment = $this->getOrInitiatePayment->execute(
            payable: $booking,
            purpose: PaymentPurpose::BOOKING_TOWING,
            amount: (float) $booking->towing_cost,
            userId: $user->id,
            customerName: $user->name ?: $user->phone,
            customerEmail: $user->email,
        );

        return $this->success([
            'booking'      => new BookingResource($booking),
            'payment_info' => [
                'payment_id'         => $payment['payment_id'],
                'session_id'         => $payment['session_id'],
                'amount'             => $payment['amount'],
                'currency'           => $payment['currency'],
                'customer_reference' => $payment['customer_reference'],
            ],
            'reused' => $payment['reused'],
        ], __('messages.payment_initiated'));
    }
}
