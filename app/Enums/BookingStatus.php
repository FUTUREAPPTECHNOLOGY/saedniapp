<?php

namespace App\Enums;

enum BookingStatus: string
{
    case PENDING   = 'pending';
    case CONFIRMED = 'confirmed';
    case IN_PROGRESS = 'in_progress';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match($this) {
            self::PENDING     => __('admin.booking_status.pending'),
            self::CONFIRMED   => __('admin.booking_status.confirmed'),
            self::IN_PROGRESS => __('admin.booking_status.in_progress'),
            self::COMPLETED   => __('admin.booking_status.completed'),
            self::CANCELLED   => __('admin.booking_status.cancelled'),
        };
    }

    public function color(): string
    {
        return match($this) {
            self::PENDING     => 'warning',
            self::CONFIRMED   => 'info',
            self::IN_PROGRESS => 'secondary',
            self::COMPLETED   => 'success',
            self::CANCELLED   => 'gray',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
