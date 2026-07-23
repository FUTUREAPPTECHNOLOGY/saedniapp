<?php

namespace App\Enums;

enum VehicleType: string
{
    case SEDAN   = 'sedan';
    case SUV     = 'suv';
    case PICKUP  = 'pickup';
    case VAN     = 'van';
    case TRUCK   = 'truck';
    case MINIBUS = 'minibus';

    public function label(): string
    {
        return match($this) {
            self::SEDAN   => 'Sedan',
            self::SUV     => 'SUV',
            self::PICKUP  => 'Pickup',
            self::VAN     => 'Van',
            self::TRUCK   => 'Truck',
            self::MINIBUS => 'Minibus',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::SEDAN   => 'info',
            self::SUV     => 'success',
            self::PICKUP  => 'warning',
            self::VAN     => 'secondary',
            self::TRUCK   => 'danger',
            self::MINIBUS => 'primary',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
