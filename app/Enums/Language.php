<?php

namespace App\Enums;

enum Language: string
{
    case AR = 'ar';
    case EN = 'en';

    public function label(): string
    {
        return match($this) {
            self::AR => 'العربية',
            self::EN => 'English',
        };
    }

    public function direction(): string
    {
        return match($this) {
            self::AR => 'rtl',
            self::EN => 'ltr',
        };
    }

    public function font(): string
    {
        return match($this) {
            self::AR => 'Noto Kufi Arabic',
            self::EN => 'Inter',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
