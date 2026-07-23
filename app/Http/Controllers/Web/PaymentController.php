<?php

namespace App\Http\Controllers\Web;

use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends BaseWebController
{
    public function index(Request $request): View
    {
        $payments = Payment::with(['user', 'payable'])
            ->when($request->query('status'), fn($q, $s) => $q->where('status', $s))
            ->when($request->query('purpose'), fn($q, $p) => $q->where('purpose', $p))
            ->when($request->query('date_from'), fn($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->query('date_to'), fn($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $stats = [
            'total'   => Payment::count(),
            'paid'    => Payment::paid()->count(),
            'pending' => Payment::pending()->count(),
            'failed'  => Payment::where('status', PaymentStatus::FAILED)->count(),
        ];

        return view('payments.index', compact('payments', 'stats'));
    }

    public function show(Payment $payment): View
    {
        $payment->load([
            'user',
            'payable' => function ($morphTo): void {
                $morphTo->morphWith([
                    \App\Models\BookingPaymentIntent::class => [
                        'booking',
                        'subscription.vehicle.brand',
                        'subscription.vehicle.carModel',
                    ],
                ]);
            },
        ]);

        return view('payments.show', compact('payment'));
    }
}
