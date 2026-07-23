<?php

namespace App\Enums;

enum PaymentPurpose: string
{
    case INSPECTION_FEE    = 'inspection_fee';
    case SUBSCRIPTION      = 'subscription';
    case RENEWAL           = 'renewal';
    case BOOKING_TOWING    = 'booking_towing';
    case RENTAL            = 'rental';
    case REPAIR_COST       = 'repair_cost';
    case ADMIN_ACTIVATION  = 'admin_activation';

    public function label(): string
    {
        return match($this) {
            self::INSPECTION_FEE   => __('payment.purposes.inspection_fee'),
            self::SUBSCRIPTION     => __('payment.purposes.subscription'),
            self::RENEWAL          => __('payment.purposes.renewal'),
            self::BOOKING_TOWING   => __('payment.purposes.booking_towing'),
            self::RENTAL           => __('payment.purposes.rental'),
            self::REPAIR_COST      => __('payment.purposes.repair_cost'),
            self::ADMIN_ACTIVATION => __('payment.purposes.admin_activation'),
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
