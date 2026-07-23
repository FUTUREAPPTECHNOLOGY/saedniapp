<?php

namespace App\Enums;

enum SubscriptionStatus: string
{
    case PENDING_INSPECTION = 'pending_inspection';
    case INSPECTED          = 'inspected';
    case PENDING            = 'pending';
    case ACTIVE             = 'active';
    case EXPIRED            = 'expired';
    case CANCELLED          = 'cancelled';

    public function label(): string
    {
        return match($this) {
            self::PENDING_INSPECTION => 'بانتظار الفحص',
            self::INSPECTED          => 'تم الفحص - بانتظار الدفع',
            self::PENDING            => 'في الانتظار',
            self::ACTIVE             => 'نشط',
            self::EXPIRED            => 'منتهي',
            self::CANCELLED          => 'ملغي',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::PENDING_INSPECTION => 'info',
            self::INSPECTED          => 'info',
            self::PENDING            => 'warning',
            self::ACTIVE             => 'success',
            self::EXPIRED            => 'danger',
            self::CANCELLED          => 'secondary',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
