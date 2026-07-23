<?php

namespace App\Http\Controllers\Web;

use App\Enums\BookingStatus;
use App\Enums\ReportStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Booking;
use App\Models\Report;
use App\Models\User;
use App\Models\UserSubscription;
use Illuminate\View\View;

class DashboardController extends BaseWebController
{
    public function index(): View
    {
        $stats = [
            'total_users'          => User::count(),
            'active_subscriptions' => UserSubscription::where('status', SubscriptionStatus::ACTIVE->value)->count(),
            'pending_bookings'     => Booking::where('status', BookingStatus::PENDING->value)->count(),
            'reports_awaiting'     => Report::where('status', ReportStatus::SENT->value)->count(),
        ];

        $recentBookings = Booking::with('user')
            ->whereIn('status', [BookingStatus::PENDING->value, BookingStatus::CONFIRMED->value, BookingStatus::IN_PROGRESS->value])
            ->latest()
            ->take(6)
            ->get();

        $recentSubscriptions = UserSubscription::with(['user', 'plan'])
            ->latest()
            ->take(6)
            ->get();

        return view('dashboard.index', compact('stats', 'recentBookings', 'recentSubscriptions'));
    }
}
