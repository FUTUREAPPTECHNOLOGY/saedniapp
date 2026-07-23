<?php

namespace App\Enums;

enum BookingPeriod: string
{
    case MORNING = 'morning';
    case EVENING = 'evening';

    public function label(): string
    {
        return match($this) {
            self::MORNING => 'الفترة الصباحية ٩ص - ٤م',
            self::EVENING => 'الفترة المسائية ٤م - ٩م',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::MORNING => 'info',
            self::EVENING => 'primary',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
