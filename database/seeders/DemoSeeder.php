<?php

namespace Database\Seeders;

use App\Enums\ActivationType;
use App\Enums\BookingStatus;
use App\Enums\ReportStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Booking;
use App\Models\CarBrand;
use App\Models\CarModel;
use App\Models\ManufacturerOrigin;
use App\Models\Report;
use App\Models\ReportItem;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionPlanOriginPrice;
use App\Models\User;
use App\Models\UserSubscription;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    private \Faker\Generator $f;
    private array $reportParts = [
        ['ar' => 'فلتر الزيت',    'en' => 'Oil Filter'],
        ['ar' => 'فلتر الهواء',   'en' => 'Air Filter'],
        ['ar' => 'البواجي',        'en' => 'Spark Plugs'],
        ['ar' => 'تبريد المحرك',  'en' => 'Engine Coolant'],
        ['ar' => 'سائل الفرامل',  'en' => 'Brake Fluid'],
        ['ar' => 'الأحزمة',       'en' => 'Belts'],
        ['ar' => 'بطارية',         'en' => 'Battery'],
        ['ar' => 'فلتر التكييف',   'en' => 'AC Filter'],
        ['ar' => 'إطارات',         'en' => 'Tires'],
        ['ar' => 'الفرامل الأمامية', 'en' => 'Front Brakes'],
    ];

    public function run(): void
    {
        $this->f = \Faker\Factory::create();
        $plans = $this->createPlans();
        $this->createOriginPrices($plans);
        $this->createTestUsers($plans);
        $this->createRandomUsers($plans);
    }

    // -------------------------------------------------------------------------
    // Plans
    // -------------------------------------------------------------------------

    private function createPlans(): array
    {
        return [
            'agency_premium' => SubscriptionPlan::create([
                'type'             => 'agency',
                'name'             => ['ar' => 'وكالة بريميوم', 'en' => 'Agency Premium'],
                'towing_price'     => 300,
                'rental_car_price' => 200,
                'inspection_fee'   => 150,
                'is_active'        => true,
            ]),
            'agency_basic' => SubscriptionPlan::create([
                'type'             => 'agency',
                'name'             => ['ar' => 'وكالة أساسي', 'en' => 'Agency Basic'],
                'towing_price'     => 200,
                'rental_car_price' => 0,
                'inspection_fee'   => 100,
                'is_active'        => true,
            ]),
            'commercial_premium' => SubscriptionPlan::create([
                'type'             => 'commercial',
                'name'             => ['ar' => 'تجاري بريميوم', 'en' => 'Commercial Premium'],
                'towing_price'     => 300,
                'rental_car_price' => 150,
                'inspection_fee'   => 120,
                'is_active'        => true,
            ]),
            'commercial_basic' => SubscriptionPlan::create([
                'type'             => 'commercial',
                'name'             => ['ar' => 'تجاري أساسي', 'en' => 'Commercial Basic'],
                'towing_price'     => 0,
                'rental_car_price' => 0,
                'inspection_fee'   => 80,
                'is_active'        => true,
            ]),
        ];
    }

    private function createOriginPrices(array $plans): void
    {
        $documentPrices = [
            'European' => ['agency' => 7777, 'commercial' => 5555],
            'German' => ['agency' => 5555, 'commercial' => 3333],
            'American' => ['agency' => 2222, 'commercial' => 1555],
            'Japanese / Korean' => ['agency' => 1999, 'commercial' => 1222],
            'Chinese' => ['agency' => 1666, 'commercial' => 1111],
        ];

        foreach ($plans as $plan) {
            foreach ($documentPrices as $originName => $prices) {
                $origin = ManufacturerOrigin::where('name->en', $originName)->first();

                if (!$origin) {
                    continue;
                }

                SubscriptionPlanOriginPrice::updateOrCreate(
                    [
                        'subscription_plan_id'   => $plan->id,
                        'manufacturer_origin_id' => $origin->id,
                    ],
                    [
                        'base_price' => $prices[$plan->type->value],
                        'is_active'  => true,
                    ]
                );
            }
        }
    }

    // -------------------------------------------------------------------------
    // Test Users — كل user بيمثل حالة مختلفة
    // -------------------------------------------------------------------------

    private function createTestUsers(array $plans): void
    {
        // 1. اشتراك active — عنده حجوزات في كل الحالات
        $user1 = $this->makeUser('مستخدم نشط', 'test1@saadny.com', '+966500000001');
        $vehicle1 = $this->makeVehicle($user1->id);
        $sub1 = $this->makeSubscription($user1->id, $vehicle1->id, $plans['agency_premium'], [
            'status'          => SubscriptionStatus::ACTIVE->value,
            'activation_type' => ActivationType::DELAYED->value,
            'includes_towing' => true,
            'includes_rental_car' => true,
            'towing_uses_remaining' => 2,
            'total_price'     => $this->totalPrice($plans['agency_premium'], $vehicle1, true, true),
            'inspection_fee_paid' => true,
            'activated_at'    => now()->subMonths(3),
            'starts_at'       => now()->subMonths(3),
            'expires_at'      => now()->addMonths(9),
        ]);
        $this->makeBooking($user1->id, $sub1->id, BookingStatus::COMPLETED, now()->subDays(60));
        $this->makeBooking($user1->id, $sub1->id, BookingStatus::COMPLETED, now()->subDays(30));
        $this->makeBooking($user1->id, $sub1->id, BookingStatus::CONFIRMED, now()->addDays(5));
        $this->makeBooking($user1->id, $sub1->id, BookingStatus::PENDING, now()->addDays(15));
        $this->makeBooking($user1->id, $sub1->id, BookingStatus::CANCELLED, now()->subDays(10));

        // 2. اشتراك active — مركبة تانية بدون تو ولا كار رينتال
        $user2 = $this->makeUser('مستخدم تجاري', 'test2@saadny.com', '+966500000002');
        $vehicle2 = $this->makeVehicle($user2->id);
        $sub2 = $this->makeSubscription($user2->id, $vehicle2->id, $plans['commercial_basic'], [
            'status'          => SubscriptionStatus::ACTIVE->value,
            'activation_type' => ActivationType::IMMEDIATE->value,
            'includes_towing' => false,
            'includes_rental_car' => false,
            'towing_uses_remaining' => 0,
            'total_price'     => $this->totalPrice($plans['commercial_basic'], $vehicle2, false, false),
            'inspection_fee_paid' => true,
            'activated_at'    => now()->subMonths(1),
            'starts_at'       => now()->subMonths(1),
            'expires_at'      => now()->addMonths(11),
        ]);
        $this->makeBooking($user2->id, $sub2->id, BookingStatus::COMPLETED, now()->subDays(20));
        $this->makeBooking($user2->id, $sub2->id, BookingStatus::PENDING, now()->addDays(7));

        // 3. بانتظار الفحص (pending_inspection) — ما قدرش يحجز
        $user3 = $this->makeUser('بانتظار الفحص', 'test3@saadny.com', '+966500000003');
        $vehicle3 = $this->makeVehicle($user3->id);
        $this->makeSubscription($user3->id, $vehicle3->id, $plans['agency_basic'], [
            'status'          => SubscriptionStatus::PENDING_INSPECTION->value,
            'activation_type' => ActivationType::IMMEDIATE->value,
            'includes_towing' => true,
            'includes_rental_car' => false,
            'towing_uses_remaining' => 0,
            'total_price'     => $this->totalPrice($plans['agency_basic'], $vehicle3, true, false),
            'inspection_fee_paid' => false,
            'starts_at'       => now()->subDays(3),
        ]);

        // 4. تم الفحص — بانتظار الدفع (inspected)
        $user4 = $this->makeUser('تم الفحص - بانتظار الدفع', 'test4@saadny.com', '+966500000004');
        $vehicle4 = $this->makeVehicle($user4->id);
        $this->makeSubscription($user4->id, $vehicle4->id, $plans['commercial_premium'], [
            'status'              => SubscriptionStatus::INSPECTED->value,
            'activation_type'     => ActivationType::IMMEDIATE->value,
            'includes_towing'     => true,
            'includes_rental_car' => true,
            'towing_uses_remaining' => 0,
            'total_price'         => $this->totalPrice($plans['commercial_premium'], $vehicle4, true, true),
            'inspection_fee_paid' => true,
            'inspection_completed_at' => now()->subDay(),
            'starts_at'           => now()->subDays(5),
        ]);

        // 5. اشتراك pending (دفع مش مكتمل)
        $user5 = $this->makeUser('اشتراك في الانتظار', 'test5@saadny.com', '+966500000005');
        $vehicle5 = $this->makeVehicle($user5->id);
        $this->makeSubscription($user5->id, $vehicle5->id, $plans['agency_premium'], [
            'status'          => SubscriptionStatus::PENDING->value,
            'activation_type' => ActivationType::DELAYED->value,
            'includes_towing' => false,
            'includes_rental_car' => false,
            'towing_uses_remaining' => 0,
            'total_price'     => $this->totalPrice($plans['agency_premium'], $vehicle5, false, false),
            'inspection_fee_paid' => false,
            'starts_at'       => now(),
        ]);

        // 6. اشتراك منتهي (expired)
        $user6 = $this->makeUser('اشتراك منتهي', 'test6@saadny.com', '+966500000006');
        $vehicle6 = $this->makeVehicle($user6->id);
        $sub6 = $this->makeSubscription($user6->id, $vehicle6->id, $plans['commercial_basic'], [
            'status'          => SubscriptionStatus::EXPIRED->value,
            'activation_type' => ActivationType::IMMEDIATE->value,
            'includes_towing' => false,
            'includes_rental_car' => false,
            'towing_uses_remaining' => 0,
            'total_price'     => $this->totalPrice($plans['commercial_basic'], $vehicle6, false, false),
            'inspection_fee_paid' => true,
            'activated_at'    => now()->subYear()->subMonths(2),
            'starts_at'       => now()->subYear()->subMonths(2),
            'expires_at'      => now()->subMonths(2),
        ]);
        $this->makeBooking($user6->id, $sub6->id, BookingStatus::COMPLETED, now()->subYear());
        $this->makeBooking($user6->id, $sub6->id, BookingStatus::COMPLETED, now()->subMonths(8));

        // 7. بدون مركبة
        $this->makeUser('بدون مركبة', 'test7@saadny.com', '+966500000007');

        // 8. عنده مركبة بدون اشتراك
        $user8 = $this->makeUser('بدون اشتراك', 'test8@saadny.com', '+966500000008');
        $this->makeVehicle($user8->id);

        // 9. اشتراك active — towing uses على الوشك ينتهي
        $user9 = $this->makeUser('مستخدم تو محدود', 'test9@saadny.com', '+966500000009');
        $vehicle9 = $this->makeVehicle($user9->id);
        $sub9 = $this->makeSubscription($user9->id, $vehicle9->id, $plans['agency_premium'], [
            'status'               => SubscriptionStatus::ACTIVE->value,
            'activation_type'      => ActivationType::DELAYED->value,
            'includes_towing'      => true,
            'includes_rental_car'  => true,
            'towing_uses_remaining' => 1,
            'total_price'          => $this->totalPrice($plans['agency_premium'], $vehicle9, true, true),
            'inspection_fee_paid'  => true,
            'activated_at'         => now()->subMonths(6),
            'starts_at'            => now()->subMonths(6),
            'expires_at'           => now()->addMonths(6),
        ]);
        $this->makeBooking($user9->id, $sub9->id, BookingStatus::COMPLETED, now()->subDays(45));
        $this->makeBooking($user9->id, $sub9->id, BookingStatus::IN_PROGRESS, now());

        // 10. اشتراك ملغي
        $user10 = $this->makeUser('اشتراك ملغي', 'test10@saadny.com', '+966500000010');
        $vehicle10 = $this->makeVehicle($user10->id);
        $this->makeSubscription($user10->id, $vehicle10->id, $plans['commercial_basic'], [
            'status'          => SubscriptionStatus::CANCELLED->value,
            'activation_type' => ActivationType::IMMEDIATE->value,
            'includes_towing' => false,
            'includes_rental_car' => false,
            'towing_uses_remaining' => 0,
            'total_price'     => $this->totalPrice($plans['commercial_basic'], $vehicle10, false, false),
            'inspection_fee_paid' => false,
            'starts_at'       => now()->subMonths(2),
            'cancelled_at'    => now()->subMonth(),
        ]);
    }

    // -------------------------------------------------------------------------
    // Random Users
    // -------------------------------------------------------------------------

    private function createRandomUsers(array $plans): void
    {
        User::factory(10)->create()->each(function (User $user) use ($plans) {
            $vehicle = $this->makeVehicle($user->id);
            $plan = collect($plans)->random();
            $includesTowing = $this->f->boolean(40);
            $includesRentalCar = $this->f->boolean(30);

            $sub = $this->makeSubscription($user->id, $vehicle->id, $plan, [
                'status'               => SubscriptionStatus::ACTIVE->value,
                'activation_type'      => ActivationType::IMMEDIATE->value,
                'includes_towing'      => $includesTowing,
                'includes_rental_car'  => $includesRentalCar,
                'towing_uses_remaining' => $this->f->numberBetween(0, 3),
                'total_price'          => $this->totalPrice($plan, $vehicle, $includesTowing, $includesRentalCar),
                'inspection_fee_paid'  => true,
                'activated_at'         => now()->subMonths($this->f->numberBetween(1, 10)),
                'starts_at'            => now()->subMonths($this->f->numberBetween(1, 10)),
                'expires_at'           => now()->addMonths($this->f->numberBetween(1, 12)),
            ]);

            $count = $this->f->numberBetween(1, 4);
            for ($i = 0; $i < $count; $i++) {
                $status = $this->f->randomElement([
                    BookingStatus::COMPLETED,
                    BookingStatus::COMPLETED,
                    BookingStatus::CONFIRMED,
                    BookingStatus::PENDING,
                    BookingStatus::CANCELLED,
                ]);
                $date = $status === BookingStatus::PENDING || $status === BookingStatus::CONFIRMED
                    ? now()->addDays($this->f->numberBetween(1, 20))
                    : now()->subDays($this->f->numberBetween(1, 90));
                $this->makeBooking($user->id, $sub->id, $status, $date);
            }
        });
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function makeUser(string $name, string $email, string $phone): User
    {
        return User::create([
            'name'              => $name,
            'email'             => $email,
            'phone'             => $phone,
            'password'          => Hash::make('password'),
            'status'            => 'active',
            'locale'            => 'ar',
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);
    }

    private function makeVehicle(int $userId): Vehicle
    {
        $brand = CarBrand::inRandomOrder()->first();
        $model = $brand ? CarModel::where('car_brand_id', $brand->id)->inRandomOrder()->first() : null;

        return Vehicle::create([
            'user_id'               => $userId,
            'manufacturer_origin_id' => $brand?->manufacturer_origin_id,
            'car_brand_id'          => $brand?->id,
            'car_model_id'          => $model?->id,
            'year'                  => $this->f->numberBetween(2016, 2024),
            'vehicle_type'          => $this->f->randomElement(['sedan', 'suv', 'truck', 'van']),
            'vin'                   => strtoupper($this->f->bothify('?????##########??')),
            'plate_number'          => strtoupper($this->f->bothify('???-####')),
        ]);
    }

    private function makeSubscription(int $userId, int $vehicleId, SubscriptionPlan $plan, array $overrides): UserSubscription
    {
        return UserSubscription::create(array_merge([
            'user_id'              => $userId,
            'vehicle_id'           => $vehicleId,
            'subscription_plan_id' => $plan->id,
        ], $overrides));
    }

    private function basePrice(SubscriptionPlan $plan, Vehicle $vehicle): float
    {
        return (float) SubscriptionPlanOriginPrice::where('subscription_plan_id', $plan->id)
            ->where('manufacturer_origin_id', $vehicle->manufacturer_origin_id)
            ->where('is_active', true)
            ->value('base_price');
    }

    private function totalPrice(SubscriptionPlan $plan, Vehicle $vehicle, bool $includesTowing, bool $includesRentalCar): float
    {
        return $this->basePrice($plan, $vehicle)
            + ($includesTowing ? (float) $plan->towing_price : 0)
            + ($includesRentalCar ? (float) $plan->rental_car_price : 0);
    }

    private function makeBooking(int $userId, int $subscriptionId, BookingStatus $status, \DateTimeInterface $date): Booking
    {
        $booking = Booking::create([
            'user_id'              => $userId,
            'user_subscription_id' => $subscriptionId,
            'status'               => $status->value,
            'scheduled_date'       => $date->format('Y-m-d'),
            'scheduled_time'       => $this->f->randomElement(['09:00', '10:00', '11:00', '13:00', '14:00', '15:00']),
            'notes'                => $this->f->optional(0.4)->sentence(),
            'admin_notes'          => $this->f->optional(0.3)->sentence(),
            'confirmed_at'         => in_array($status, [BookingStatus::CONFIRMED, BookingStatus::IN_PROGRESS, BookingStatus::COMPLETED])
                                        ? now()->subDays(2) : null,
            'completed_at'         => $status === BookingStatus::COMPLETED ? now()->subDay() : null,
            'cancelled_at'         => $status === BookingStatus::CANCELLED ? now() : null,
        ]);

        if ($status === BookingStatus::COMPLETED) {
            $this->makeReport($booking->id, $userId);
        }

        return $booking;
    }

    private function makeReport(int $bookingId, int $userId): void
    {
        $report = Report::create([
            'booking_id'  => $bookingId,
            'user_id'     => $userId,
            'status'      => ReportStatus::APPROVED->value,
            'notes'       => $this->f->optional(0.6)->paragraph(),
            'sent_at'     => now()->subDays(3),
            'approved_at' => now()->subDays(1),
        ]);

        $selected = collect($this->reportParts)->shuffle()->take($this->f->numberBetween(3, 6));
        foreach ($selected as $part) {
            ReportItem::create([
                'report_id' => $report->id,
                'name'      => ['ar' => $part['ar'], 'en' => $part['en']],
                'condition' => $this->f->randomElement(['good', 'needs_attention', 'replaced']),
                'notes'     => $this->f->optional(0.4)->sentence(),
            ]);
        }
    }
}
