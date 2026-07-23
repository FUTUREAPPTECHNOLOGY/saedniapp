<?php

namespace App\Enums;

enum RentalStatus: string
{
    case PENDING  = 'pending';
    case ACTIVE   = 'active';
    case RETURN_REQUESTED = 'return_requested';
    case RETURNED = 'returned';
    case PAID     = 'paid';

    public function label(): string
    {
        return match($this) {
            self::PENDING  => __('admin.rental_status.pending'),
            self::ACTIVE   => __('admin.rental_status.active'),
            self::RETURN_REQUESTED => __('admin.rental_status.return_requested'),
            self::RETURNED => __('admin.rental_status.returned'),
            self::PAID     => __('admin.rental_status.paid'),
        };
    }

    public function color(): string
    {
        return match($this) {
            self::PENDING  => 'warning',
            self::ACTIVE   => 'info',
            self::RETURN_REQUESTED => 'warning',
            self::RETURNED => 'success',
            self::PAID     => 'success',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
