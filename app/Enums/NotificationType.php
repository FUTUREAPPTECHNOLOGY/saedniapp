<?php

namespace App\Enums;

enum NotificationType: string
{
    // Booking
    case BOOKING_CREATED   = 'booking_created';
    case BOOKING_CONFIRMED = 'booking_confirmed';
    case BOOKING_COMPLETED = 'booking_completed';
    case BOOKING_CANCELLED = 'booking_cancelled';
    case BOOKING_EXPIRED   = 'booking_expired';
    case BOOKING_REMINDER  = 'booking_reminder';

    // Rental
    case RENTAL_STARTED  = 'rental_started';
    case RENTAL_RETURNED = 'rental_returned';

    // Subscription
    case SUBSCRIPTION_ACTIVATED       = 'subscription_activated';
    case SUBSCRIPTION_CANCELLED       = 'subscription_cancelled';
    case SUBSCRIPTION_EXPIRED         = 'subscription_expired';
    case SUBSCRIPTION_EXPIRY_WARNING  = 'subscription_expiry_warning';

    // Inspection
    case INSPECTION_COMPLETED = 'inspection_completed';

    // Report
    case REPORT_SENT     = 'report_sent';
    case REPORT_APPROVED = 'report_approved';
    case REPORT_REJECTED = 'report_rejected';

    // Payment
    case PAYMENT_SUCCESS = 'payment_success';
    case PAYMENT_FAILED  = 'payment_failed';

    public function label(): string
    {
        return match($this) {
            self::BOOKING_CREATED             => __('admin.notification_types.booking_created'),
            self::BOOKING_CONFIRMED           => __('admin.notification_types.booking_confirmed'),
            self::BOOKING_COMPLETED           => __('admin.notification_types.booking_completed'),
            self::BOOKING_CANCELLED           => __('admin.notification_types.booking_cancelled'),
            self::BOOKING_EXPIRED             => __('admin.notification_types.booking_expired'),
            self::BOOKING_REMINDER            => __('admin.notification_types.booking_reminder'),
            self::RENTAL_STARTED              => __('admin.notification_types.rental_started'),
            self::RENTAL_RETURNED             => __('admin.notification_types.rental_returned'),
            self::SUBSCRIPTION_ACTIVATED      => __('admin.notification_types.subscription_activated'),
            self::SUBSCRIPTION_CANCELLED      => __('admin.notification_types.subscription_cancelled'),
            self::SUBSCRIPTION_EXPIRED        => __('admin.notification_types.subscription_expired'),
            self::SUBSCRIPTION_EXPIRY_WARNING => __('admin.notification_types.subscription_expiry_warning'),
            self::INSPECTION_COMPLETED        => __('admin.notification_types.inspection_completed'),
            self::REPORT_SENT                 => __('admin.notification_types.report_sent'),
            self::REPORT_APPROVED             => __('admin.notification_types.report_approved'),
            self::REPORT_REJECTED             => __('admin.notification_types.report_rejected'),
            self::PAYMENT_SUCCESS             => __('admin.notification_types.payment_success'),
            self::PAYMENT_FAILED              => __('admin.notification_types.payment_failed'),
        };
    }

    /** Returns [value => label] map for selects/docs */
    public static function labeled(): array
    {
        $result = [];
        foreach (self::cases() as $case) {
            $result[$case->value] = $case->label();
        }
        return $result;
    }
}
