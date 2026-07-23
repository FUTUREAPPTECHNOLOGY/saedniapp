<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case PENDING = 'pending';
    case PAID    = 'paid';
    case FAILED  = 'failed';
    case EXPIRED = 'expired';

    public function label(): string
    {
        return match($this) {
            self::PENDING => __('payment.status.pending'),
            self::PAID    => __('payment.status.paid'),
            self::FAILED  => __('payment.status.failed'),
            self::EXPIRED => __('payment.status.expired'),
        };
    }

    public function color(): string
    {
        return match($this) {
            self::PENDING => 'warning',
            self::PAID    => 'success',
            self::FAILED  => 'danger',
            self::EXPIRED => 'secondary',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
