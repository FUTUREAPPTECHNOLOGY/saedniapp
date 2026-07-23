<?php

namespace Database\Seeders;

use App\Enums\ActivationType;
use App\Enums\BookingPeriod;
use App\Enums\BookingStatus;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Enums\ReportStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Booking;
use App\Models\CarBrand;
use App\Models\CarModel;
use App\Models\CarRental;
use App\Models\ManufacturerOrigin;
use App\Models\Payment;
use App\Models\Report;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionPlanOriginPrice;
use App\Models\User;
use App\Models\UserSubscription;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SubscriptionPaymentScenarioSeeder extends Seeder
{
    private const DOMAIN = 'saadny-scenarios.test';
    private const PASSWORD = 'Password123!';

    private array $originPrices = [
        'European' => ['agency' => 7777, 'commercial' => 5555],
        'German' => ['agency' => 5555, 'commercial' => 3333],
        'American' => ['agency' => 2222, 'commercial' => 1555],
        'Japanese / Korean' => ['agency' => 1999, 'commercial' => 1222],
        'Chinese' => ['agency' => 1666, 'commercial' => 1111],
    ];

    public function run(): void
    {
        User::where('email', 'like', '%@' . self::DOMAIN)->delete();

        $origins = $this->ensureOriginsAndCars();
        $plans = $this->ensurePlansAndPrices($origins);

        for ($copy = 1; $copy <= 3; $copy++) {
            $this->seedScenarioSet($copy, $origins, $plans);
        }
    }

    private function seedScenarioSet(int $copy, array $origins, array $plans): void
    {
        $this->seedNoSubscription($copy, $origins['European']);
        $this->seedPendingSubscriptionPayment($copy, $origins['American'], $plans['commercial']);
        $this->seedPendingInspection($copy, $origins['German'], $plans['agency']);
        $this->seedInspectedAwaitingSubscriptionPayment($copy, $origins['Japanese / Korean'], $plans['agency']);
        $this->seedActiveWithDiscountedTowing($copy, $origins['Chinese'], $plans['commercial']);
        $this->seedActiveWithPaidTowingBlocker($copy, $origins['American'], $plans['agency']);
        $this->seedActiveWithRentalFlows($copy, $origins['European'], $plans['agency']);
        $this->seedReportPaymentFlows($copy, $origins['German'], $plans['commercial']);
        $this->seedExpiredRenewal($copy, $origins['Japanese / Korean'], $plans['commercial']);
        $this->seedCancelledSubscription($copy, $origins['Chinese'], $plans['agency']);
        $this->seedTwoVehiclesDifferentOrigins($copy, $origins, $plans);
    }

    private function seedNoSubscription(int $copy, ManufacturerOrigin $origin): void
    {
        $user = $this->user("mobile_no_subscription_{$copy}", 'بدون اشتراك');
        $this->vehicle($user, $origin, 'no-sub');
    }

    private function seedPendingSubscriptionPayment(int $copy, ManufacturerOrigin $origin, SubscriptionPlan $plan): void
    {
        $user = $this->user("mobile_pending_payment_{$copy}", 'اشتراك بانتظار الدفع');
        $vehicle = $this->vehicle($user, $origin, 'pending-pay');
        $subscription = $this->subscription($user, $vehicle, $plan, [
            'status' => SubscriptionStatus::PENDING,
            'activation_type' => ActivationType::DELAYED,
            'includes_towing' => false,
            'includes_rental_car' => false,
            'total_price' => $this->basePrice($plan, $origin),
            'starts_at' => now()->subDay(),
        ]);

        $this->payment($subscription, $user, PaymentPurpose::SUBSCRIPTION, PaymentStatus::PENDING, (float) $subscription->total_price, "subscription-pending-{$copy}");
    }

    private function seedPendingInspection(int $copy, ManufacturerOrigin $origin, SubscriptionPlan $plan): void
    {
        $user = $this->user("mobile_pending_inspection_{$copy}", 'فحص مدفوع بانتظار الفحص');
        $vehicle = $this->vehicle($user, $origin, 'pending-inspection');
        $subscription = $this->subscription($user, $vehicle, $plan, [
            'status' => SubscriptionStatus::PENDING_INSPECTION,
            'activation_type' => ActivationType::IMMEDIATE,
            'inspection_fee_paid' => true,
            'includes_towing' => true,
            'includes_rental_car' => false,
            'towing_uses_remaining' => 1,
            'total_price' => $this->basePrice($plan, $origin) + (float) $plan->towing_price,
            'starts_at' => now()->subDays(2),
        ]);

        $this->payment($subscription, $user, PaymentPurpose::INSPECTION_FEE, PaymentStatus::PAID, (float) $plan->inspection_fee, "inspection-paid-{$copy}");
    }

    private function seedInspectedAwaitingSubscriptionPayment(int $copy, ManufacturerOrigin $origin, SubscriptionPlan $plan): void
    {
        $user = $this->user("mobile_inspected_payment_{$copy}", 'تم الفحص بانتظار دفع الاشتراك');
        $vehicle = $this->vehicle($user, $origin, 'inspected');
        $subscription = $this->subscription($user, $vehicle, $plan, [
            'status' => SubscriptionStatus::INSPECTED,
            'activation_type' => ActivationType::IMMEDIATE,
            'inspection_fee_paid' => true,
            'inspection_completed_at' => now()->subDay(),
            'includes_towing' => true,
            'includes_rental_car' => true,
            'towing_uses_remaining' => 1,
            'total_price' => $this->basePrice($plan, $origin) + (float) $plan->towing_price + (float) $plan->rental_car_price,
            'starts_at' => now()->subDays(3),
        ]);

        $this->payment($subscription, $user, PaymentPurpose::INSPECTION_FEE, PaymentStatus::PAID, (float) $plan->inspection_fee, "inspection-before-subscription-{$copy}");
        $this->payment($subscription, $user, PaymentPurpose::SUBSCRIPTION, PaymentStatus::PENDING, (float) $subscription->total_price, "subscription-after-inspection-{$copy}");
    }

    private function seedActiveWithDiscountedTowing(int $copy, ManufacturerOrigin $origin, SubscriptionPlan $plan): void
    {
        $user = $this->user("mobile_active_discounted_towing_{$copy}", 'نشط بسحب بسعر الاشتراك');
        $vehicle = $this->vehicle($user, $origin, 'discounted-tow');
        $subscription = $this->activeSubscription($user, $vehicle, $plan, $origin, true, false, 0);

        $booking = Booking::create([
            'user_id' => $user->id,
            'user_subscription_id' => $subscription->id,
            'status' => BookingStatus::CONFIRMED,
            'scheduled_date' => now()->addDays(3 + $copy)->toDateString(),
            'scheduled_time' => '10:00',
            'time_period' => BookingPeriod::MORNING,
            'notes' => 'حجز اختبار بسحب بسعر الاشتراك',
            'towing_requested' => true,
            'towing_cost' => 150,
            'towing_paid' => false,
            'rental_car_requested' => false,
            'pickup_location' => 'Riyadh Test Pickup Discounted Tow',
            'confirmed_at' => now()->subHour(),
        ]);

        $this->payment($booking, $user, PaymentPurpose::BOOKING_TOWING, PaymentStatus::PENDING, 150, "towing-discounted-{$copy}");
    }

    private function seedActiveWithPaidTowingBlocker(int $copy, ManufacturerOrigin $origin, SubscriptionPlan $plan): void
    {
        $user = $this->user("mobile_paid_towing_block_{$copy}", 'نشط بسحب مدفوع معلق');
        $vehicle = $this->vehicle($user, $origin, 'paid-tow');
        $subscription = $this->activeSubscription($user, $vehicle, $plan, $origin, false, false, 0);

        $booking = Booking::create([
            'user_id' => $user->id,
            'user_subscription_id' => $subscription->id,
            'status' => BookingStatus::PENDING,
            'scheduled_date' => now()->addDays(5 + $copy)->toDateString(),
            'scheduled_time' => '18:00',
            'time_period' => BookingPeriod::EVENING,
            'notes' => 'حجز اختبار بسحب مدفوع غير مسدد لمنع حجز سحب جديد',
            'towing_requested' => true,
            'towing_cost' => 300,
            'towing_paid' => false,
            'rental_car_requested' => false,
            'pickup_location' => 'Riyadh Test Pickup Paid Tow',
        ]);

        $this->payment($booking, $user, PaymentPurpose::BOOKING_TOWING, PaymentStatus::PENDING, 300, "towing-pending-{$copy}");
    }

    private function seedActiveWithRentalFlows(int $copy, ManufacturerOrigin $origin, SubscriptionPlan $plan): void
    {
        $user = $this->user("mobile_rental_flows_{$copy}", 'نشط مع إيجار سيارة');
        $vehicle = $this->vehicle($user, $origin, 'rental');
        $subscription = $this->activeSubscription($user, $vehicle, $plan, $origin, true, true, 1);

        $activeBooking = Booking::create([
            'user_id' => $user->id,
            'user_subscription_id' => $subscription->id,
            'status' => BookingStatus::IN_PROGRESS,
            'scheduled_date' => now()->subDay()->toDateString(),
            'scheduled_time' => '09:00',
            'time_period' => BookingPeriod::MORNING,
            'notes' => 'حجز اختبار سيارة إيجار نشطة',
            'towing_requested' => true,
            'towing_cost' => 0,
            'towing_paid' => true,
            'rental_car_requested' => true,
            'pickup_location' => 'Riyadh Test Rental Active',
            'confirmed_at' => now()->subDays(2),
        ]);

        CarRental::create([
            'booking_id' => $activeBooking->id,
            'user_id' => $user->id,
            'status' => RentalStatus::ACTIVE,
            'started_at' => now()->subDay(),
            'daily_rate' => 85,
        ]);

        $returnedBooking = Booking::create([
            'user_id' => $user->id,
            'user_subscription_id' => $subscription->id,
            'status' => BookingStatus::COMPLETED,
            'scheduled_date' => now()->subDays(8)->toDateString(),
            'scheduled_time' => '11:00',
            'time_period' => BookingPeriod::MORNING,
            'notes' => 'حجز اختبار سيارة إيجار مرجعة بانتظار الدفع',
            'towing_requested' => false,
            'towing_paid' => true,
            'rental_car_requested' => true,
            'completed_at' => now()->subDays(3),
        ]);

        $rental = CarRental::create([
            'booking_id' => $returnedBooking->id,
            'user_id' => $user->id,
            'status' => RentalStatus::RETURNED,
            'started_at' => now()->subDays(8),
            'returned_at' => now()->subDays(3),
            'daily_rate' => 85,
            'total_days' => 5,
            'total_amount' => 425,
        ]);

        $this->payment($rental, $user, PaymentPurpose::RENTAL, PaymentStatus::PENDING, 425, "rental-pending-{$copy}");
    }

    private function seedReportPaymentFlows(int $copy, ManufacturerOrigin $origin, SubscriptionPlan $plan): void
    {
        $user = $this->user("mobile_report_payment_{$copy}", 'تقارير صيانة ودفع');
        $vehicle = $this->vehicle($user, $origin, 'report');
        $subscription = $this->activeSubscription($user, $vehicle, $plan, $origin, false, false, 0);

        $pendingReport = $this->reportBooking($user, $subscription, $copy, 'pending');
        $this->report($pendingReport, $user, ReportStatus::APPROVED, 950, "repair-pending-{$copy}");

        $paidReport = $this->reportBooking($user, $subscription, $copy, 'paid');
        $paid = $this->report($paidReport, $user, ReportStatus::APPROVED, 650, "repair-paid-{$copy}");
        $paid->update(['paid_at' => now()->subDay()]);
        $this->payment($paid, $user, PaymentPurpose::REPAIR_COST, PaymentStatus::PAID, 650, "repair-paid-{$copy}");

        $rejectedReport = $this->reportBooking($user, $subscription, $copy, 'rejected');
        $this->report($rejectedReport, $user, ReportStatus::REJECTED, 1200, "repair-rejected-{$copy}");
    }

    private function seedExpiredRenewal(int $copy, ManufacturerOrigin $origin, SubscriptionPlan $plan): void
    {
        $user = $this->user("mobile_expired_renewal_{$copy}", 'اشتراك منتهي وتجديد معلق');
        $vehicle = $this->vehicle($user, $origin, 'expired');
        $expired = $this->subscription($user, $vehicle, $plan, [
            'status' => SubscriptionStatus::EXPIRED,
            'activation_type' => ActivationType::IMMEDIATE,
            'inspection_fee_paid' => true,
            'includes_towing' => false,
            'includes_rental_car' => false,
            'total_price' => $this->basePrice($plan, $origin),
            'starts_at' => now()->subYear()->subMonth(),
            'activated_at' => now()->subYear()->subMonth(),
            'expires_at' => now()->subMonth(),
        ]);

        $renewal = $this->subscription($user, $vehicle, $plan, [
            'status' => SubscriptionStatus::PENDING,
            'activation_type' => ActivationType::IMMEDIATE,
            'inspection_fee_paid' => false,
            'includes_towing' => true,
            'includes_rental_car' => false,
            'towing_uses_remaining' => 1,
            'total_price' => $this->basePrice($plan, $origin) + (float) $plan->towing_price,
            'starts_at' => now(),
            'expires_at' => now()->addYear(),
            'renewed_from_id' => $expired->id,
        ]);

        $this->payment($renewal, $user, PaymentPurpose::RENEWAL, PaymentStatus::PENDING, (float) $renewal->total_price, "renewal-pending-{$copy}");
    }

    private function seedCancelledSubscription(int $copy, ManufacturerOrigin $origin, SubscriptionPlan $plan): void
    {
        $user = $this->user("mobile_cancelled_{$copy}", 'اشتراك ملغي');
        $vehicle = $this->vehicle($user, $origin, 'cancelled');
        $this->subscription($user, $vehicle, $plan, [
            'status' => SubscriptionStatus::CANCELLED,
            'activation_type' => ActivationType::DELAYED,
            'includes_towing' => false,
            'includes_rental_car' => false,
            'total_price' => $this->basePrice($plan, $origin),
            'starts_at' => now()->subMonths(2),
            'cancelled_at' => now()->subMonth(),
        ]);
    }

    private function seedTwoVehiclesDifferentOrigins(int $copy, array $origins, array $plans): void
    {
        $user = $this->user("mobile_two_vehicles_{$copy}", 'مستخدم بعربيتين');
        $americanVehicle = $this->vehicle($user, $origins['American'], 'two-us');
        $germanVehicle = $this->vehicle($user, $origins['German'], 'two-de');

        $this->activeSubscription($user, $americanVehicle, $plans['commercial'], $origins['American'], false, false, 0);
        $this->subscription($user, $germanVehicle, $plans['agency'], [
            'status' => SubscriptionStatus::PENDING,
            'activation_type' => ActivationType::DELAYED,
            'includes_towing' => true,
            'includes_rental_car' => true,
            'towing_uses_remaining' => 1,
            'total_price' => $this->basePrice($plans['agency'], $origins['German']) + (float) $plans['agency']->towing_price + (float) $plans['agency']->rental_car_price,
            'starts_at' => now(),
        ]);
    }

    private function user(string $key, string $name): User
    {
        $number = preg_replace('/\D/', '', crc32($key));

        return User::forceCreate([
            'name' => "{$name} - {$key}",
            'email' => "{$key}@" . self::DOMAIN,
            'password' => Hash::make(self::PASSWORD),
            'phone' => '+9665' . str_pad(substr($number, 0, 8), 8, '0'),
            'phone_verified_at' => now(),
            'email_verified_at' => now(),
            'status' => 'active',
            'locale' => 'ar',
        ]);
    }

    private function vehicle(User $user, ManufacturerOrigin $origin, string $slug): Vehicle
    {
        $brand = CarBrand::where('manufacturer_origin_id', $origin->id)->first();
        $model = $brand ? CarModel::where('car_brand_id', $brand->id)->first() : null;

        return Vehicle::create([
            'user_id' => $user->id,
            'manufacturer_origin_id' => $origin->id,
            'car_brand_id' => $brand->id,
            'car_model_id' => $model->id,
            'year' => 2024,
            'vehicle_type' => 'sedan',
            'vin' => $this->vin($user->id, $slug),
            'plate_number' => strtoupper("TST-{$user->id}"),
        ]);
    }

    private function subscription(User $user, Vehicle $vehicle, SubscriptionPlan $plan, array $attributes): UserSubscription
    {
        return UserSubscription::create(array_merge([
            'user_id' => $user->id,
            'vehicle_id' => $vehicle->id,
            'subscription_plan_id' => $plan->id,
            'status' => SubscriptionStatus::PENDING,
            'activation_type' => ActivationType::DELAYED,
            'includes_towing' => false,
            'includes_rental_car' => false,
            'towing_uses_remaining' => 0,
            'total_price' => $this->basePrice($plan, $vehicle->origin),
            'inspection_fee_paid' => false,
            'starts_at' => now(),
        ], $attributes));
    }

    private function activeSubscription(
        User $user,
        Vehicle $vehicle,
        SubscriptionPlan $plan,
        ManufacturerOrigin $origin,
        bool $towing,
        bool $rental,
        int $towingUses
    ): UserSubscription {
        return $this->subscription($user, $vehicle, $plan, [
            'status' => SubscriptionStatus::ACTIVE,
            'activation_type' => ActivationType::IMMEDIATE,
            'inspection_fee_paid' => true,
            'includes_towing' => $towing,
            'includes_rental_car' => $rental,
            'towing_uses_remaining' => $towingUses,
            'total_price' => $this->basePrice($plan, $origin)
                + ($towing ? (float) $plan->towing_price : 0)
                + ($rental ? (float) $plan->rental_car_price : 0),
            'starts_at' => now()->subMonths(2),
            'activated_at' => now()->subMonths(2),
            'expires_at' => now()->addMonths(10),
        ]);
    }

    private function reportBooking(User $user, UserSubscription $subscription, int $copy, string $slug): Booking
    {
        return Booking::create([
            'user_id' => $user->id,
            'user_subscription_id' => $subscription->id,
            'status' => BookingStatus::COMPLETED,
            'scheduled_date' => now()->subDays(12 + $copy)->toDateString(),
            'scheduled_time' => '13:00',
            'time_period' => BookingPeriod::MORNING,
            'notes' => "حجز تقرير صيانة اختبار {$slug}",
            'towing_requested' => false,
            'towing_paid' => true,
            'rental_car_requested' => false,
            'completed_at' => now()->subDays(10),
        ]);
    }

    private function report(Booking $booking, User $user, ReportStatus $status, float $amount, string $key): Report
    {
        $report = Report::create([
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'status' => $status,
            'notes' => "تقرير صيانة اختبار {$key}",
            'amount' => $amount,
            'sent_at' => now()->subDays(9),
            'approved_at' => $status === ReportStatus::APPROVED ? now()->subDays(8) : null,
            'rejected_at' => $status === ReportStatus::REJECTED ? now()->subDays(8) : null,
            'rejection_reason' => $status === ReportStatus::REJECTED ? 'رفض اختبار من العميل' : null,
        ]);

        $report->items()->createMany([
            ['name' => ['ar' => 'فلتر الزيت', 'en' => 'Oil Filter'], 'condition' => 'replaced', 'notes' => 'عنصر اختبار'],
            ['name' => ['ar' => 'سائل الفرامل', 'en' => 'Brake Fluid'], 'condition' => 'needs_attention', 'notes' => 'عنصر اختبار'],
        ]);

        if ($status === ReportStatus::APPROVED && $amount > 0 && !str_contains($key, 'paid')) {
            $this->payment($report, $user, PaymentPurpose::REPAIR_COST, PaymentStatus::PENDING, $amount, $key);
        }

        return $report;
    }

    private function payment($payable, User $user, PaymentPurpose $purpose, PaymentStatus $status, float $amount, string $key): Payment
    {
        return Payment::create([
            'payable_type' => $payable->getMorphClass(),
            'payable_id' => $payable->id,
            'user_id' => $user->id,
            'invoice_id' => "scenario-invoice-{$key}",
            'session_id' => "scenario-session-{$key}",
            'customer_reference' => "{$purpose->value}-scenario-{$key}",
            'payment_id' => $status === PaymentStatus::PAID ? "scenario-payment-{$key}" : null,
            'payment_url' => $status === PaymentStatus::PENDING ? "https://example.test/pay/{$key}" : null,
            'expires_at' => $status === PaymentStatus::PENDING ? now()->addDays(3) : null,
            'amount' => $amount,
            'currency' => 'SAR',
            'status' => $status,
            'purpose' => $purpose,
            'paid_at' => $status === PaymentStatus::PAID ? now()->subDay() : null,
            'failure_reason' => $status === PaymentStatus::FAILED ? 'scenario_failed_payment' : null,
            'gateway_response' => ['scenario' => true, 'key' => $key],
            'last_webhook_at' => $status === PaymentStatus::PAID ? now()->subDay() : null,
        ]);
    }

    private function ensureOriginsAndCars(): array
    {
        $data = [
            'European' => ['ar' => 'أوروبي', 'brand' => ['ar' => 'رينو', 'en' => 'Renault'], 'model' => ['ar' => 'ميجان', 'en' => 'Megane']],
            'German' => ['ar' => 'ألماني', 'brand' => ['ar' => 'مرسيدس', 'en' => 'Mercedes-Benz'], 'model' => ['ar' => 'E-Class', 'en' => 'E-Class']],
            'American' => ['ar' => 'أمريكي', 'brand' => ['ar' => 'فورد', 'en' => 'Ford'], 'model' => ['ar' => 'إكسبلورر', 'en' => 'Explorer']],
            'Japanese / Korean' => ['ar' => 'ياباني / كوري', 'brand' => ['ar' => 'تويوتا', 'en' => 'Toyota'], 'model' => ['ar' => 'كامري', 'en' => 'Camry']],
            'Chinese' => ['ar' => 'صيني', 'brand' => ['ar' => 'إم جي', 'en' => 'MG'], 'model' => ['ar' => 'MG5', 'en' => 'MG5']],
        ];

        $origins = [];

        foreach ($data as $en => $row) {
            $origin = ManufacturerOrigin::updateOrCreate(
                ['name->en' => $en],
                ['name' => ['ar' => $row['ar'], 'en' => $en]]
            );

            $brand = CarBrand::updateOrCreate(
                ['manufacturer_origin_id' => $origin->id, 'name->en' => $row['brand']['en']],
                ['name' => $row['brand']]
            );

            CarModel::updateOrCreate(
                ['car_brand_id' => $brand->id, 'name->en' => $row['model']['en']],
                ['name' => $row['model']]
            );

            $origins[$en] = $origin;
        }

        return $origins;
    }

    private function ensurePlansAndPrices(array $origins): array
    {
        $plans = [
            'agency' => SubscriptionPlan::updateOrCreate(
                ['type' => 'agency', 'name->en' => 'Scenario Agency Parts'],
                [
                    'name' => ['ar' => 'سيناريو قطع وكالة', 'en' => 'Scenario Agency Parts'],
                    'towing_price' => 300,
                    'rental_car_price' => 200,
                    'inspection_fee' => 150,
                    'is_active' => true,
                ]
            ),
            'commercial' => SubscriptionPlan::updateOrCreate(
                ['type' => 'commercial', 'name->en' => 'Scenario Commercial Parts'],
                [
                    'name' => ['ar' => 'سيناريو قطع تجاري', 'en' => 'Scenario Commercial Parts'],
                    'towing_price' => 250,
                    'rental_car_price' => 150,
                    'inspection_fee' => 100,
                    'is_active' => true,
                ]
            ),
        ];

        foreach ($plans as $type => $plan) {
            foreach ($this->originPrices as $originName => $prices) {
                SubscriptionPlanOriginPrice::updateOrCreate(
                    [
                        'subscription_plan_id' => $plan->id,
                        'manufacturer_origin_id' => $origins[$originName]->id,
                    ],
                    [
                        'base_price' => $prices[$type],
                        'is_active' => true,
                    ]
                );
            }
        }

        return $plans;
    }

    private function basePrice(SubscriptionPlan $plan, ManufacturerOrigin $origin): float
    {
        return (float) SubscriptionPlanOriginPrice::where('subscription_plan_id', $plan->id)
            ->where('manufacturer_origin_id', $origin->id)
            ->value('base_price');
    }

    private function vin(int $userId, string $slug): string
    {
        return strtoupper(substr('SCN' . str_pad((string) $userId, 6, '0', STR_PAD_LEFT) . preg_replace('/[^A-Za-z0-9]/', '', $slug) . 'XXXXXXXX', 0, 17));
    }
}
