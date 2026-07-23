<?php

namespace App\Http\Controllers\Web;

use App\Actions\Booking\UpdateBookingStatus;
use App\Actions\Payment\GetOrInitiatePayment;
use App\Actions\Report\CreateReport;
use App\Actions\Rental\ReturnRental;
use App\Actions\Rental\StartRental;
use App\Enums\BookingStatus;
use App\Enums\ReplacementCarStatus;
use App\Enums\PaymentPurpose;
use App\Http\Requests\Rental\AdminStartRentalRequest;
use App\Http\Requests\Rental\AdminReturnRentalRequest;
use App\Models\Booking;
use App\Models\ReplacementCar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookingController extends BaseWebController
{
    public function __construct(
        private readonly UpdateBookingStatus $updateStatus,
        private readonly CreateReport        $createReport,
        private readonly StartRental         $startRental,
        private readonly ReturnRental        $returnRental,
        private readonly GetOrInitiatePayment $getOrInitiatePayment,
    ) {}

    public function index(Request $request): View
    {
        $bookings = Booking::with(['user', 'subscription.plan', 'payments', 'rental.payments', 'report.payments'])
            ->where(function ($query): void {
                $query->where('towing_requested', false)
                    ->orWhere('towing_cost', '<=', 0)
                    ->orWhere('towing_paid', true);
            })
            ->when($request->query('status'),    fn($q, $s) => $q->where('status', $s))
            ->when($request->query('date_from'), fn($q, $d) => $q->whereDate('scheduled_date', '>=', $d))
            ->when($request->query('date_to'),   fn($q, $d) => $q->whereDate('scheduled_date', '<=', $d))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $statuses = BookingStatus::cases();

        return view('bookings.index', compact('bookings', 'statuses'));
    }

    public function show(Booking $booking): View
    {
        $booking->load([
            'user',
            'subscription.plan',
            'subscription.vehicle.brand',
            'subscription.vehicle.carModel',
            'report.items',
            'rental.payments',
            'rental.replacementCar',
        ]);

        $availableReplacementCars = ReplacementCar::where('status', ReplacementCarStatus::AVAILABLE)
            ->orderBy('brand_name')
            ->orderBy('model_name')
            ->get();

        return view('bookings.show', compact('booking', 'availableReplacementCars'));
    }

    public function updateStatus(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->isReplacementCarOnly()) {
            return redirect()->route('bookings.show', $booking)
                ->with('error', __('admin.replacement_car_status_managed'));
        }

        $request->validate([
            'status'      => ['required', Rule::enum(BookingStatus::class)],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->updateStatus->execute(
            $booking,
            BookingStatus::from($request->status),
            $request->admin_notes,
        );

        return redirect()->route('bookings.show', $booking)
            ->with('success', 'تم تحديث حالة الحجز');
    }

    public function createReport(Booking $booking): RedirectResponse
    {
        if ($booking->report) {
            return redirect()->route('reports.show', $booking->report);
        }

        $report = $this->createReport->execute($booking);

        return redirect()->route('reports.show', $report)
            ->with('success', 'تم إنشاء التقرير');
    }

    public function startRental(AdminStartRentalRequest $request, Booking $booking): RedirectResponse
    {
        $replacementCar = ReplacementCar::findOrFail($request->validated('replacement_car_id'));

        $this->startRental->execute(
            $booking->loadMissing(['rental', 'subscription', 'user']),
            $replacementCar,
            $request->validated('delivery_notes'),
        );

        return redirect()->route('bookings.show', $booking)
            ->with('success', __('messages.rental_started'));
    }

    public function returnRental(AdminReturnRentalRequest $request, Booking $booking): RedirectResponse
    {
        $booking->loadMissing(['rental', 'user']);

        if (!$booking->rental) {
            return redirect()->route('bookings.show', $booking)
                ->with('error', __('messages.no_rental'));
        }

        $rental = $this->returnRental->execute(
            $booking->rental,
            (int) $request->validated('total_days'),
            $request->validated('return_notes'),
        );

        if ((float) $rental->total_amount <= 0) {
            return redirect()->route('bookings.show', $booking)
                ->with('success', __('messages.no_payment_required_general'));
        }

        $payment = $this->getOrInitiatePayment->execute(
            payable: $rental,
            purpose: PaymentPurpose::RENTAL,
            amount: (float) $rental->total_amount,
            userId: $booking->user_id,
            customerName: $booking->user?->name ?: ($booking->user?->phone ?: 'Customer'),
            customerEmail: $booking->user?->email,
        );

        return redirect()->route('payments.show', $payment['payment'])
            ->with('success', __('messages.rental_returned'));
    }
}
