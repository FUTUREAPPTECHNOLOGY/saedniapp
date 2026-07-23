<?php

namespace App\Enums;

enum PlanType: string
{
    case AGENCY     = 'agency';
    case COMMERCIAL = 'commercial';

    public function label(): string
    {
        return match($this) {
            self::AGENCY     => __('admin.agency'),
            self::COMMERCIAL => __('admin.commercial'),
        };
    }

    public function color(): string
    {
        return match($this) {
            self::AGENCY     => 'primary',
            self::COMMERCIAL => 'success',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
