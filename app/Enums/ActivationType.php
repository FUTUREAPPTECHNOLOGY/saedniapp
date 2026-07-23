<?php

namespace App\Enums;

enum ActivationType: string
{
    case IMMEDIATE = 'immediate';
    case DELAYED   = 'delayed';

    public function label(): string
    {
        return match($this) {
            self::IMMEDIATE => 'تفعيل فوري',
            self::DELAYED   => 'تفعيل خلال ٦٠ يوم',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::IMMEDIATE => 'info',
            self::DELAYED   => 'warning',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
