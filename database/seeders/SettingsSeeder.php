<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['key' => 'daily_booking_capacity_0', 'value' => '20', 'type' => 'integer'], // الأحد
            ['key' => 'daily_booking_capacity_1', 'value' => '20', 'type' => 'integer'], // الاثنين
            ['key' => 'daily_booking_capacity_2', 'value' => '20', 'type' => 'integer'], // الثلاثاء
            ['key' => 'daily_booking_capacity_3', 'value' => '20', 'type' => 'integer'], // الأربعاء
            ['key' => 'daily_booking_capacity_4', 'value' => '20', 'type' => 'integer'], // الخميس
            ['key' => 'daily_booking_capacity_5', 'value' => '0',  'type' => 'integer'], // الجمعة
            ['key' => 'daily_booking_capacity_6', 'value' => '0',  'type' => 'integer'], // السبت
            ['key' => 'towing_full_price', 'value' => '300.00', 'type' => 'decimal'],
            ['key' => 'rental_daily_rate', 'value' => '130.00', 'type' => 'decimal'],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
