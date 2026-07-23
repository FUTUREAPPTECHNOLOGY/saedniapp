<?php

namespace App\Http\Controllers\Web;

use App\Actions\Subscription\ActivateAfterPayment;
use App\Actions\Subscription\ActivatePendingSubscriptions;
use App\Actions\Subscription\CancelSubscription;
use App\Actions\Subscription\CompleteInspection;
use App\Actions\Subscription\RejectInspection;
use App\Enums\ActivationType;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Payment;
use App\Models\UserSubscription;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionController extends BaseWebController
{
    public function index(Request $request): View
    {
        $subscriptions = UserSubscription::with(['user', 'plan'])
            ->when($request->query('status'), fn($q, $s) => $q->where('status', $s))
            ->when($request->query('date_from'), fn($q, $d) => $q->whereDate('starts_at', '>=', $d))
            ->when($request->query('date_to'), fn($q, $d) => $q->whereDate('starts_at', '<=', $d))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('subscriptions.index', compact('subscriptions'));
    }

    public function show(UserSubscription $subscription): View
    {
        $subscription->load(['user', 'vehicle.brand', 'vehicle.carModel', 'plan', 'bookings.report', 'payments']);
        return view('subscriptions.show', compact('subscription'));
    }

    /**
     * Admin marks vehicle inspection as complete (immediate activation flow).
     */
    public function completeInspection(UserSubscription $subscription, CompleteInspection $action): RedirectResponse
    {
        $action->execute($subscription);
        return back()->with('success', __('admin.inspection_completed'));
    }

    /**
     * Admin rejects vehicle inspection — cancels subscription, notifies user.
     */
    public function rejectInspection(Request $request, UserSubscription $subscription, RejectInspection $action): RedirectResponse
    {
        $action->execute($subscription, $request->input('reason'));
        return back()->with('success', __('admin.inspection_rejected'));
    }

    /**
     * Admin manually activates a subscription.
     */
    public function activate(UserSubscription $subscription): RedirectResponse
    {
        if ($subscription->isActive()) {
            return back()->with('error', __('admin.subscription_already_active'));
        }

        if ($subscription->isPendingInspection()) {
            return back()->with('error', __('admin.subscription_pending_inspection_cannot_activate'));
        }

        // Delayed subscriptions must have a confirmed payment before admin can manually activate.
        if ($subscription->isDelayedActivation() && $subscription->isPending()) {
            $isPaid = Payment::where('payable_type', UserSubscription::class)
                ->where('payable_id', $subscription->id)
                ->where('purpose', PaymentPurpose::SUBSCRIPTION)
                ->where('status', PaymentStatus::PAID)
                ->exists();

            if (!$isPaid) {
                return back()->with('error', __('admin.subscription_delayed_not_paid'));
            }
        }

        $activatedAt = now();
        $subscription->update([
            'status'       => SubscriptionStatus::ACTIVE,
            'activated_at' => $activatedAt,
            'expires_at'   => $activatedAt->addYear(),
        ]);

        // Record admin activation as a zero-amount payment for audit trail
        Payment::create([
            'payable_type'  => UserSubscription::class,
            'payable_id'    => $subscription->id,
            'user_id'       => $subscription->user_id,
            'amount'        => 0,
            'currency'      => 'KWD',
            'status'        => PaymentStatus::PAID,
            'purpose'       => PaymentPurpose::ADMIN_ACTIVATION,
            'paid_at'       => $activatedAt,
            'gateway_response' => ['activated_by' => 'admin', 'admin_ip' => request()->ip()],
        ]);

        return back()->with('success', __('admin.subscription_activated'));
    }

    /**
     * Admin manually cancels a subscription.
     */
    public function cancel(UserSubscription $subscription, CancelSubscription $action): RedirectResponse
    {
        $action->execute($subscription);
        return back()->with('success', __('admin.subscription_cancelled'));
    }

    /**
     * Admin sends payment reminder notification to user for unpaid delayed subscription.
     */
    public function sendPaymentReminder(UserSubscription $subscription, NotificationService $notifications): RedirectResponse
    {
        if (!$subscription->isPending()) {
            return back()->with('error', __('admin.subscription_not_pending_payment'));
        }

        $notifications->sendPush(
            $subscription->user,
            __('notifications.payment_reminder_title'),
            __('notifications.payment_reminder_body', ['plan' => $subscription->plan?->name]),
            [
                'type'            => 'payment_reminder',
                'subscription_id' => (string) $subscription->id,
                'vehicle_id'      => (string) $subscription->vehicle_id,
            ],
        );

        return back()->with('success', __('admin.payment_reminder_sent'));
    }
}
