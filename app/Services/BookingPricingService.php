<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\UserSubscription;

class BookingPricingService
{
    public function towingPrice(UserSubscription $subscription): float
    {
        if ($subscription->includes_towing) {
            return (float) $subscription->loadMissing('plan')->plan?->towing_price;
        }

        return (float) Setting::get('towing_full_price', 300.00);
    }

    public function rentalDailyRate(?UserSubscription $subscription): float
    {
        if ($subscription?->includes_rental_car) {
            return (float) $subscription->loadMissing('plan')->plan?->rental_car_price;
        }

        return (float) Setting::get('rental_daily_rate', 130.00);
    }
}
