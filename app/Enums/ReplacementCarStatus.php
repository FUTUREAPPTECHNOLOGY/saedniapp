<?php

namespace App\Enums;

enum ReplacementCarStatus: string
{
    case AVAILABLE   = 'available';
    case ASSIGNED    = 'assigned';
    case MAINTENANCE = 'maintenance';
    case INACTIVE    = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::AVAILABLE   => __('admin.replacement_car_status.available'),
            self::ASSIGNED    => __('admin.replacement_car_status.assigned'),
            self::MAINTENANCE => __('admin.replacement_car_status.maintenance'),
            self::INACTIVE    => __('admin.replacement_car_status.inactive'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::AVAILABLE   => 'success',
            self::ASSIGNED    => 'info',
            self::MAINTENANCE => 'warning',
            self::INACTIVE    => 'gray',
        };
    }
}
