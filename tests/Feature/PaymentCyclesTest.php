<?php

namespace Tests\Feature;

use App\Actions\Payment\HandleCallback;
use App\Actions\Payment\InitiatePayment;
use App\Enums\ActivationType;
use App\Enums\BookingStatus;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Enums\ReplacementCarStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Booking;
use App\Models\BookingPaymentIntent;
use App\Models\CarRental;
use App\Models\CarBrand;
use App\Models\CarModel;
use App\Models\ManufacturerOrigin;
use App\Models\Payment;
use App\Models\ReplacementCar;
use App\Models\Report;
use App\Models\Setting;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionPlanOriginPrice;
use App\Models\User;
use App\Models\UserSubscription;
use App\Models\Vehicle;
use App\Services\MyFatoorahService;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Mockery\MockInterface;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PaymentCyclesTest extends TestCase
{
    use RefreshDatabase;

    public function test_paid_towing_booking_returns_payment_info(): void
    {
        [$user, $vehicle] = $this->activeSubscriptionContext(includesTowing: false);
        Sanctum::actingAs($user);
        $this->mockPaymentSession('towing-session-001');

        $response = $this->postJson('/api/v1/bookings', [
            'vehicle_id' => $vehicle->id,
            'scheduled_date' => now()->addWeekday()->toDateString(),
            'scheduled_time' => '10:00',
            'time_period' => 'morning',
            'towing_requested' => true,
            'pickup_location' => 'Riyadh test pickup',
            'rental_car_requested' => false,
        ], [
            'Idempotency-Key' => 'paid-towing-booking-001',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.booking', null)
            ->assertJsonPath('data.booking_payment_intent.towing_requested', true)
            ->assertJsonPath('data.payment_info.amount', 300)
            ->assertJsonPath('data.payment_info.session_id', 'towing-session-001');

        $this->assertDatabaseHas('payments', [
            'payable_type' => BookingPaymentIntent::class,
            'payable_id' => $response->json('data.booking_payment_intent.id'),
            'status' => PaymentStatus::PENDING->value,
            'purpose' => PaymentPurpose::BOOKING_TOWING->value,
            'session_id' => 'towing-session-001',
        ]);

        $this->assertDatabaseMissing('bookings', [
            'scheduled_date' => now()->addWeekday()->toDateString(),
            'towing_requested' => true,
            'towing_paid' => false,
        ]);
    }

    public function test_user_can_reschedule_pending_booking(): void
    {
        [$user] = $this->activeSubscriptionContext(includesTowing: false);
        Sanctum::actingAs($user);

        $booking = Booking::factory()->pending()->create([
            'user_id' => $user->id,
            'user_subscription_id' => $user->subscriptions()->first()->id,
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'scheduled_time' => '09:00',
            'time_period' => 'morning',
        ]);

        $newDate = now()->addDays(4)->toDateString();

        $response = $this->patchJson("/api/v1/bookings/{$booking->id}/reschedule", [
            'scheduled_date' => $newDate,
            'scheduled_time' => '14:30',
            'time_period' => 'evening',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.id', $booking->id)
            ->assertJsonPath('data.scheduled_date', $newDate)
            ->assertJsonPath('data.scheduled_time', '14:30')
            ->assertJsonPath('data.time_period.value', 'evening');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'scheduled_date' => $newDate,
            'scheduled_time' => '14:30',
            'time_period' => 'evening',
        ]);
    }

    public function test_reschedule_checks_capacity_but_excludes_current_booking(): void
    {
        [$user] = $this->activeSubscriptionContext(includesTowing: false);
        Sanctum::actingAs($user);

        $date = now()->addDays(3)->toDateString();
        Setting::set('daily_booking_capacity_' . now()->addDays(3)->dayOfWeek, 1, 'integer');

        $booking = Booking::factory()->pending()->create([
            'user_id' => $user->id,
            'user_subscription_id' => $user->subscriptions()->first()->id,
            'scheduled_date' => $date,
            'scheduled_time' => '09:00',
            'time_period' => 'morning',
        ]);

        $sameDateResponse = $this->patchJson("/api/v1/bookings/{$booking->id}/reschedule", [
            'scheduled_date' => $date,
            'scheduled_time' => '10:30',
            'time_period' => 'morning',
        ]);

        $sameDateResponse->assertOk();

        $otherBooking = Booking::factory()->pending()->create([
            'user_id' => $user->id,
            'user_subscription_id' => $user->subscriptions()->first()->id,
            'scheduled_date' => now()->addDays(5)->toDateString(),
        ]);

        $fullDateResponse = $this->patchJson("/api/v1/bookings/{$otherBooking->id}/reschedule", [
            'scheduled_date' => $date,
            'scheduled_time' => '11:00',
            'time_period' => 'morning',
        ]);

        $fullDateResponse
            ->assertUnprocessable()
            ->assertJsonValidationErrors('scheduled_date');
    }

    public function test_subscribed_towing_booking_uses_plan_towing_price_not_settings_discount(): void
    {
        [$user, $vehicle, $plan] = $this->activeSubscriptionContext(includesTowing: true);
        Setting::set('towing_full_price', 300, 'decimal');
        $plan->update(['towing_price' => 200]);

        Sanctum::actingAs($user);
        $this->mockPaymentSession('discounted-towing-session-001');

        $response = $this->postJson('/api/v1/bookings', [
            'vehicle_id' => $vehicle->id,
            'scheduled_date' => now()->addWeekday()->toDateString(),
            'scheduled_time' => '10:00',
            'time_period' => 'morning',
            'towing_requested' => true,
            'pickup_location' => 'Riyadh discounted towing pickup',
            'rental_car_requested' => false,
        ], [
            'Idempotency-Key' => 'discounted-towing-booking-001',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.booking', null)
            ->assertJsonPath('data.booking_payment_intent.towing_requested', true)
            ->assertJsonPath('data.booking_payment_intent.towing_cost', '200.00')
            ->assertJsonPath('data.payment_info.amount', 200)
            ->assertJsonPath('data.payment_info.session_id', 'discounted-towing-session-001');

        $this->assertDatabaseHas('payments', [
            'payable_type' => BookingPaymentIntent::class,
            'payable_id' => $response->json('data.booking_payment_intent.id'),
            'amount' => 200,
            'status' => PaymentStatus::PENDING->value,
            'purpose' => PaymentPurpose::BOOKING_TOWING->value,
            'session_id' => 'discounted-towing-session-001',
        ]);
    }

    public function test_towing_payment_intent_is_scoped_to_selected_vehicle_subscription(): void
    {
        [$user, $firstVehicle, $plan] = $this->activeSubscriptionContext(includesTowing: true);
        $firstSubscription = $user->subscriptions()->first();
        $plan->update(['towing_price' => 200]);
        Setting::set('towing_full_price', 410, 'decimal');

        $secondVehicle = $this->vehicleFor($user);
        $this->originPriceFor($plan, $secondVehicle, 2600);
        $secondSubscription = UserSubscription::factory()
            ->for($user)
            ->for($plan, 'plan')
            ->active()
            ->create([
                'vehicle_id' => $secondVehicle->id,
                'activation_type' => ActivationType::DELAYED,
                'includes_towing' => false,
                'includes_rental_car' => true,
                'total_price' => 2600,
                'inspection_fee_paid' => true,
                'starts_at' => now()->subMonth(),
                'expires_at' => now()->addYear(),
            ]);

        Sanctum::actingAs($user);
        $this->mock(MyFatoorahService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('initiateSession')
                ->twice()
                ->andReturn('vehicle-scoped-session-001', 'vehicle-scoped-session-002');
        });

        $firstResponse = $this->postJson('/api/v1/bookings', [
            'vehicle_id' => $firstVehicle->id,
            'scheduled_date' => now()->addWeekday()->toDateString(),
            'scheduled_time' => '10:00',
            'time_period' => 'morning',
            'towing_requested' => true,
            'pickup_location' => 'Riyadh first vehicle towing',
            'rental_car_requested' => false,
        ], [
            'Idempotency-Key' => 'vehicle-scoped-towing-001',
        ]);

        $firstResponse
            ->assertCreated()
            ->assertJsonPath('data.booking_payment_intent.towing_cost', '200.00')
            ->assertJsonPath('data.payment_info.amount', 200);

        $this->assertDatabaseHas('booking_payment_intents', [
            'id' => $firstResponse->json('data.booking_payment_intent.id'),
            'user_subscription_id' => $firstSubscription->id,
            'towing_cost' => 200,
        ]);

        $secondResponse = $this->postJson('/api/v1/bookings', [
            'vehicle_id' => $secondVehicle->id,
            'scheduled_date' => now()->addWeekdays(2)->toDateString(),
            'scheduled_time' => '11:00',
            'time_period' => 'morning',
            'towing_requested' => true,
            'pickup_location' => 'Riyadh second vehicle towing',
            'rental_car_requested' => false,
        ], [
            'Idempotency-Key' => 'vehicle-scoped-towing-002',
        ]);

        $secondResponse
            ->assertCreated()
            ->assertJsonPath('data.booking_payment_intent.towing_cost', '410.00')
            ->assertJsonPath('data.payment_info.amount', 410)
            ->assertJsonPath('data.payment_info.session_id', 'vehicle-scoped-session-002');

        $this->assertDatabaseHas('booking_payment_intents', [
            'id' => $secondResponse->json('data.booking_payment_intent.id'),
            'user_subscription_id' => $secondSubscription->id,
            'towing_cost' => 410,
        ]);

        $this->assertNotSame(
            $firstResponse->json('data.booking_payment_intent.id'),
            $secondResponse->json('data.booking_payment_intent.id')
        );
    }

    public function test_towing_booking_uses_dashboard_settings_prices(): void
    {
        [$user, $vehicle] = $this->activeSubscriptionContext(includesTowing: false);
        Sanctum::actingAs($user);

        Setting::set('towing_full_price', 410, 'decimal');

        $this->mockPaymentSession('settings-towing-session-001');

        $response = $this->postJson('/api/v1/bookings', [
            'vehicle_id' => $vehicle->id,
            'scheduled_date' => now()->addWeekday()->toDateString(),
            'scheduled_time' => '10:00',
            'time_period' => 'morning',
            'towing_requested' => true,
            'pickup_location' => 'Riyadh settings towing pickup',
            'rental_car_requested' => false,
        ], [
            'Idempotency-Key' => 'settings-towing-booking-001',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.booking_payment_intent.towing_cost', '410.00')
            ->assertJsonPath('data.payment_info.amount', 410)
            ->assertJsonPath('data.payment_info.session_id', 'settings-towing-session-001');
    }

    public function test_duplicate_unpaid_towing_booking_returns_conflict_with_payment_info(): void
    {
        [$user, $vehicle] = $this->activeSubscriptionContext(includesTowing: false);
        Sanctum::actingAs($user);

        $booking = Booking::factory()->pending()->create([
            'user_id' => $user->id,
            'user_subscription_id' => $user->subscriptions()->first()->id,
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'towing_requested' => true,
            'towing_cost' => 300,
            'towing_paid' => false,
        ]);

        $payment = Payment::create([
            'payable_type' => $booking->getMorphClass(),
            'payable_id' => $booking->id,
            'user_id' => $user->id,
            'customer_reference' => 'booking_towing-' . $booking->id,
            'amount' => 300,
            'currency' => config('myfatoorah.currency', 'SAR'),
            'status' => PaymentStatus::PENDING,
            'purpose' => PaymentPurpose::BOOKING_TOWING,
        ]);

        $response = $this->postJson('/api/v1/bookings', [
            'vehicle_id' => $vehicle->id,
            'scheduled_date' => now()->addDays(3)->toDateString(),
            'scheduled_time' => '10:00',
            'time_period' => 'morning',
            'towing_requested' => true,
            'pickup_location' => 'Riyadh duplicate towing',
        ], [
            'Idempotency-Key' => 'paid-towing-booking-002',
        ]);

        $response
            ->assertConflict()
            ->assertJsonPath('code', 'pending_towing_payment')
            ->assertJsonPath('data.booking_id', $booking->id)
            ->assertJsonPath('data.payment_info.customer_reference', null);
    }

    public function test_retry_towing_payment_reuses_active_payment(): void
    {
        [$user] = $this->activeSubscriptionContext(includesTowing: false);
        Sanctum::actingAs($user);

        $booking = Booking::factory()->pending()->create([
            'user_id' => $user->id,
            'user_subscription_id' => $user->subscriptions()->first()->id,
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'towing_requested' => true,
            'towing_cost' => 300,
            'towing_paid' => false,
        ]);

        $payment = Payment::create([
            'payable_type' => $booking->getMorphClass(),
            'payable_id' => $booking->id,
            'user_id' => $user->id,
            'customer_reference' => 'booking_towing-' . $booking->id,
            'amount' => 300,
            'currency' => config('myfatoorah.currency', 'SAR'),
            'expires_at' => now()->addHour(),
            'status' => PaymentStatus::PENDING,
            'purpose' => PaymentPurpose::BOOKING_TOWING,
        ]);

        Cache::put(InitiatePayment::cacheKey($booking->getMorphClass(), $booking->id), [
            'payment_id' => $payment->id,
            'customer_reference' => 'booking_towing-' . $booking->id,
            'amount' => 300,
            'currency' => config('myfatoorah.currency', 'SAR'),
        ], now()->addHour());

        $response = $this->postJson("/api/v1/bookings/{$booking->id}/retry-towing-payment", [], [
            'Idempotency-Key' => 'retry-towing-payment-001',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.reused', true)
            ->assertJsonPath('data.payment_info.customer_reference', 'booking_towing-' . $booking->id);
    }

    public function test_renewal_stays_pending_until_payment_callback(): void
    {
        [$user, $vehicle] = $this->activeSubscriptionContext(includesTowing: true);
        Sanctum::actingAs($user);
        $this->mockPaymentSession('renewal-session-001');

        $response = $this->postJson('/api/v1/subscriptions/renew', [
            'vehicle_id' => $vehicle->id,
            'includes_towing' => true,
            'includes_rental_car' => true,
        ], [
            'Idempotency-Key' => 'renewal-payment-001',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.subscription.status.value', SubscriptionStatus::PENDING->value)
            ->assertJsonPath('data.subscription.activated_at', null)
            ->assertJsonPath('data.payment_info.session_id', 'renewal-session-001');

        $this->assertDatabaseHas('user_subscriptions', [
            'id' => $response->json('data.subscription.id'),
            'status' => SubscriptionStatus::PENDING->value,
            'activated_at' => null,
        ]);
    }

    public function test_immediate_subscription_normalizes_activation_type_and_returns_inspection_session(): void
    {
        $user = User::factory()->create();
        $vehicle = $this->vehicleFor($user);
        $plan = SubscriptionPlan::factory()->create([
            'towing_price' => 300,
            'rental_car_price' => 200,
            'inspection_fee' => 150,
        ]);
        $this->originPriceFor($plan, $vehicle, 3800);

        Sanctum::actingAs($user);
        $this->mockPaymentSession('inspection-session-001');

        $response = $this->postJson('/api/v1/subscriptions', [
            'vehicle_id' => $vehicle->id,
            'plan_id' => $plan->id,
            'activation_type' => 'Immediate',
            'includes_towing' => true,
            'includes_rental_car' => false,
        ], [
            'Idempotency-Key' => 'immediate-subscription-payment-001',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.subscription.activation_type.value', ActivationType::IMMEDIATE->value)
            ->assertJsonPath('data.subscription.status.value', SubscriptionStatus::PENDING_INSPECTION->value)
            ->assertJsonPath('data.subscription.next_step.amount', '150.00')
            ->assertJsonPath('data.payment_info.session_id', 'inspection-session-001')
            ->assertJsonPath('data.payment_info.amount', 150);

        $this->assertDatabaseHas('payments', [
            'payable_type' => UserSubscription::class,
            'payable_id' => $response->json('data.subscription.id'),
            'amount' => 150,
            'purpose' => PaymentPurpose::INSPECTION_FEE->value,
            'session_id' => 'inspection-session-001',
            'status' => PaymentStatus::PENDING->value,
        ]);
    }

    public function test_retry_immediate_subscription_uses_inspection_fee_when_not_paid(): void
    {
        $user = User::factory()->create();
        $vehicle = $this->vehicleFor($user);
        $plan = SubscriptionPlan::factory()->create([
            'towing_price' => 300,
            'rental_car_price' => 200,
            'inspection_fee' => 150,
        ]);
        $this->originPriceFor($plan, $vehicle, 3800);

        $subscription = UserSubscription::factory()
            ->for($user)
            ->for($plan, 'plan')
            ->create([
                'vehicle_id' => $vehicle->id,
                'status' => SubscriptionStatus::PENDING,
                'activation_type' => ActivationType::IMMEDIATE,
                'inspection_fee_paid' => false,
                'total_price' => 4300,
            ]);

        Sanctum::actingAs($user);
        $this->mockPaymentSession('retry-inspection-session-001');

        $response = $this->postJson("/api/v1/subscriptions/{$subscription->id}/retry-payment", [], [
            'Idempotency-Key' => 'retry-immediate-inspection-payment-001',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.payment_info.session_id', 'retry-inspection-session-001')
            ->assertJsonPath('data.payment_info.amount', 150);

        $this->assertDatabaseHas('payments', [
            'payable_type' => UserSubscription::class,
            'payable_id' => $subscription->id,
            'amount' => 150,
            'purpose' => PaymentPurpose::INSPECTION_FEE->value,
            'session_id' => 'retry-inspection-session-001',
            'status' => PaymentStatus::PENDING->value,
        ]);
    }

    public function test_callback_marks_towing_payment_paid_and_fulfills_booking(): void
    {
        [$user] = $this->activeSubscriptionContext(includesTowing: false);

        $booking = Booking::factory()->pending()->create([
            'user_id' => $user->id,
            'user_subscription_id' => $user->subscriptions()->first()->id,
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'towing_requested' => true,
            'towing_cost' => 300,
            'towing_paid' => false,
        ]);

        Payment::create([
            'payable_type' => $booking->getMorphClass(),
            'payable_id' => $booking->id,
            'user_id' => $user->id,
            'customer_reference' => 'booking_towing-' . $booking->id,
            'amount' => 300,
            'currency' => config('myfatoorah.currency', 'SAR'),
            'status' => PaymentStatus::PENDING,
            'purpose' => PaymentPurpose::BOOKING_TOWING,
        ]);

        $this->mockPaidGatewayStatus('booking_towing-' . $booking->id, 300);

        $payment = app(HandleCallback::class)->execute('gateway-payment-1');

        $this->assertTrue($payment->isPaid());
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'towing_paid' => true,
        ]);
    }

    public function test_callback_creates_booking_from_paid_towing_intent(): void
    {
        [$user] = $this->activeSubscriptionContext(includesTowing: false);
        $subscription = $user->subscriptions()->first();

        $intent = BookingPaymentIntent::create([
            'user_id' => $user->id,
            'user_subscription_id' => $subscription->id,
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'scheduled_time' => '10:00',
            'time_period' => 'morning',
            'towing_requested' => true,
            'towing_cost' => 300,
            'rental_car_requested' => true,
            'pickup_location' => 'Riyadh paid intent pickup',
            'status' => 'pending',
            'expires_at' => now()->addHour(),
        ]);

        Payment::create([
            'payable_type' => $intent->getMorphClass(),
            'payable_id' => $intent->id,
            'user_id' => $user->id,
            'customer_reference' => 'tow-' . $intent->id,
            'amount' => 300,
            'currency' => config('myfatoorah.currency', 'SAR'),
            'status' => PaymentStatus::PENDING,
            'purpose' => PaymentPurpose::BOOKING_TOWING,
        ]);

        $this->mockPaidGatewayStatus('tow-' . $intent->id, 300);

        $payment = app(HandleCallback::class)->execute('gateway-payment-intent-1');

        $this->assertTrue($payment->isPaid());
        $this->assertDatabaseHas('booking_payment_intents', [
            'id' => $intent->id,
            'status' => 'paid',
        ]);
        $this->assertDatabaseHas('bookings', [
            'user_id' => $user->id,
            'user_subscription_id' => $subscription->id,
            'towing_requested' => true,
            'towing_paid' => true,
            'rental_car_requested' => true,
        ]);
    }

    public function test_admin_can_return_replacement_car_with_manual_days_and_payment(): void
    {
        [$user] = $this->activeSubscriptionContext(includesTowing: false);
        $admin = User::factory()->create();
        $admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));

        $booking = Booking::factory()->pending()->create([
            'user_id' => $user->id,
            'user_subscription_id' => $user->subscriptions()->first()->id,
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'rental_car_requested' => true,
        ]);

        $rental = CarRental::create([
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'status' => \App\Enums\RentalStatus::ACTIVE,
            'started_at' => now()->subDay(),
            'daily_rate' => 85,
        ]);

        $this->mockPaymentSession('admin-rental-session-001');

        $response = $this->actingAs($admin)->post(route('bookings.rental.return', $booking), [
            'total_days' => 4,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('car_rentals', [
            'id' => $rental->id,
            'total_days' => 4,
            'total_amount' => 340,
        ]);

        $this->assertDatabaseHas('payments', [
            'payable_type' => CarRental::class,
            'payable_id' => $rental->id,
            'amount' => 340,
            'purpose' => PaymentPurpose::RENTAL->value,
            'session_id' => 'admin-rental-session-001',
            'status' => PaymentStatus::PENDING->value,
        ]);
    }

    public function test_admin_assigns_replacement_car_when_starting_rental(): void
    {
        [$user, , $plan] = $this->activeSubscriptionContext(includesTowing: false);
        Setting::set('rental_daily_rate', 130, 'decimal');
        $plan->update(['rental_car_price' => 85]);

        $admin = User::factory()->create();
        $admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));

        $booking = Booking::factory()->pending()->create([
            'user_id' => $user->id,
            'user_subscription_id' => $user->subscriptions()->first()->id,
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'rental_car_requested' => true,
        ]);

        $replacementCar = ReplacementCar::create([
            'brand_name' => 'Toyota',
            'model_name' => 'Yaris',
            'year' => 2023,
            'plate_number' => 'ABC-1234',
            'vin' => 'VIN-REPLACEMENT-1',
            'color' => 'White',
            'daily_rate' => 130,
            'status' => ReplacementCarStatus::AVAILABLE,
        ]);

        $this->mock(NotificationService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('sendPush')->once();
        });

        $response = $this->actingAs($admin)->post(route('bookings.rental.start', $booking), [
            'replacement_car_id' => $replacementCar->id,
            'delivery_notes' => 'Delivered with full fuel.',
        ]);

        $response->assertRedirect(route('bookings.show', $booking));

        $this->assertDatabaseHas('car_rentals', [
            'booking_id' => $booking->id,
            'replacement_car_id' => $replacementCar->id,
            'daily_rate' => 85,
            'delivery_notes' => 'Delivered with full fuel.',
        ]);
        $this->assertSame(ReplacementCarStatus::ASSIGNED, $replacementCar->fresh()->status);
    }

    public function test_add_rental_service_creates_pending_rental(): void
    {
        [$user] = $this->activeSubscriptionContext(includesTowing: false);
        Sanctum::actingAs($user);

        $booking = Booking::factory()->pending()->create([
            'user_id' => $user->id,
            'user_subscription_id' => $user->subscriptions()->first()->id,
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'rental_car_requested' => false,
        ]);

        $response = $this->postJson("/api/v1/bookings/{$booking->id}/add-service", [
            'service' => 'rental_car',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.booking.rental_car_requested', true)
            ->assertJsonPath('data.booking.rental.status.value', 'pending');

        $this->assertDatabaseHas('car_rentals', [
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'status' => \App\Enums\RentalStatus::PENDING->value,
            'daily_rate' => 200,
        ]);
    }

    public function test_add_rental_service_resets_stale_return_requested_rental_without_delivery(): void
    {
        [$user] = $this->activeSubscriptionContext(includesTowing: false);
        Sanctum::actingAs($user);

        $booking = Booking::factory()->pending()->create([
            'user_id' => $user->id,
            'user_subscription_id' => $user->subscriptions()->first()->id,
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'rental_car_requested' => false,
        ]);

        $rental = CarRental::create([
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'status' => \App\Enums\RentalStatus::RETURN_REQUESTED,
            'daily_rate' => 0,
        ]);

        $response = $this->postJson("/api/v1/bookings/{$booking->id}/add-service", [
            'service' => 'rental_car',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.booking.rental.id', $rental->id)
            ->assertJsonPath('data.booking.rental.status.value', 'pending');

        $this->assertDatabaseHas('car_rentals', [
            'id' => $rental->id,
            'status' => \App\Enums\RentalStatus::PENDING->value,
            'daily_rate' => 200,
        ]);
    }

    public function test_rental_start_uses_full_rate_when_subscription_does_not_include_rental_car(): void
    {
        [$user] = $this->activeSubscriptionContext(includesTowing: false);
        $admin = User::factory()->create();
        $admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));

        $subscription = $user->subscriptions()->first();
        $subscription->update(['includes_rental_car' => false]);

        Setting::set('rental_daily_rate', 175, 'decimal');

        $booking = Booking::factory()->pending()->create([
            'user_id' => $user->id,
            'user_subscription_id' => $subscription->id,
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'rental_car_requested' => true,
        ]);

        $replacementCar = ReplacementCar::create([
            'brand_name' => 'Toyota',
            'model_name' => 'Yaris',
            'year' => 2023,
            'plate_number' => 'FULL-123',
            'vin' => 'VIN-FULL-RATE-1',
            'color' => 'White',
            'daily_rate' => 10,
            'status' => ReplacementCarStatus::AVAILABLE,
        ]);

        $this->mock(NotificationService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('sendPush')->once();
        });

        $response = $this->actingAs($admin)->post(route('bookings.rental.start', $booking), [
            'replacement_car_id' => $replacementCar->id,
        ]);

        $response->assertRedirect(route('bookings.show', $booking));

        $this->assertDatabaseHas('car_rentals', [
            'booking_id' => $booking->id,
            'replacement_car_id' => $replacementCar->id,
            'daily_rate' => 175,
        ]);
    }

    public function test_admin_creates_replacement_car_from_vehicle_lookup_models(): void
    {
        app()->setLocale('en');

        $admin = User::factory()->create();
        $admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));

        $origin = ManufacturerOrigin::create(['name' => ['ar' => 'ياباني', 'en' => 'Japanese']]);
        $brand = CarBrand::create([
            'manufacturer_origin_id' => $origin->id,
            'name' => ['ar' => 'تويوتا', 'en' => 'Toyota'],
        ]);
        $model = CarModel::create([
            'car_brand_id' => $brand->id,
            'name' => ['ar' => 'يارس', 'en' => 'Yaris'],
        ]);

        $response = $this->actingAs($admin)->post(route('replacement-cars.store'), [
            'car_brand_id' => $brand->id,
            'car_model_id' => $model->id,
            'year' => 2024,
            'plate_number' => 'LOOKUP-123',
            'vin' => 'LOOKUP-VIN-123',
            'color' => 'White',
            'daily_rate' => 130,
            'status' => ReplacementCarStatus::AVAILABLE->value,
        ]);

        $response->assertRedirect(route('replacement-cars.index'));

        $this->assertDatabaseHas('replacement_cars', [
            'car_brand_id' => $brand->id,
            'car_model_id' => $model->id,
            'brand_name' => 'Toyota',
            'model_name' => 'Yaris',
            'plate_number' => 'LOOKUP-123',
        ]);
    }

    public function test_mobile_return_rental_requires_admin_approval_before_invoice(): void
    {
        [$user] = $this->activeSubscriptionContext(includesTowing: false);
        $subscription = $user->subscriptions()->first();

        $booking = Booking::factory()->pending()->create([
            'user_id' => $user->id,
            'user_subscription_id' => $subscription->id,
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'rental_car_requested' => true,
        ]);

        $rental = CarRental::create([
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'status' => \App\Enums\RentalStatus::ACTIVE,
            'started_at' => now()->subDays(3),
            'daily_rate' => 130,
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson("/api/v1/bookings/{$booking->id}/rental/return", [], [
            'Idempotency-Key' => 'request-rental-return-001',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.rental.status.value', 'return_requested')
            ->assertJsonPath('data.payment_info', null);

        $this->assertDatabaseHas('car_rentals', [
            'id' => $rental->id,
            'status' => \App\Enums\RentalStatus::RETURN_REQUESTED->value,
            'total_amount' => null,
        ]);

        $this->assertDatabaseMissing('payments', [
            'payable_type' => CarRental::class,
            'payable_id' => $rental->id,
            'purpose' => PaymentPurpose::RENTAL->value,
        ]);
    }

    public function test_rental_show_returns_pending_payment_info(): void
    {
        [$user] = $this->activeSubscriptionContext(includesTowing: false);
        $booking = Booking::factory()->pending()->create([
            'user_id' => $user->id,
            'user_subscription_id' => $user->subscriptions()->first()->id,
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'rental_car_requested' => true,
        ]);

        $rental = CarRental::create([
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'status' => \App\Enums\RentalStatus::RETURNED,
            'started_at' => now()->subDays(3),
            'returned_at' => now(),
            'daily_rate' => 85,
            'total_days' => 3,
            'total_amount' => 255,
        ]);

        Payment::create([
            'payable_type' => CarRental::class,
            'payable_id' => $rental->id,
            'user_id' => $user->id,
            'customer_reference' => 'rental-' . $rental->id,
            'amount' => 255,
            'currency' => config('myfatoorah.currency', 'SAR'),
            'session_id' => 'rental-session-001',
            'status' => PaymentStatus::PENDING,
            'purpose' => PaymentPurpose::RENTAL,
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson("/api/v1/bookings/{$booking->id}/rental");

        $response
            ->assertOk()
            ->assertJsonPath('data.payment_info.payment_id', 1)
            ->assertJsonPath('data.payment_info.session_id', 'rental-session-001')
            ->assertJsonPath('data.payment_info.amount', 255);
    }

    public function test_dashboard_hides_unpaid_towing_bookings(): void
    {
        [$user] = $this->activeSubscriptionContext(includesTowing: false);
        $admin = User::factory()->create();
        $admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));

        $unpaidBooking = Booking::factory()->pending()->create([
            'user_id' => $user->id,
            'user_subscription_id' => $user->subscriptions()->first()->id,
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'towing_requested' => true,
            'towing_cost' => 300,
            'towing_paid' => false,
        ]);

        $paidBooking = Booking::factory()->pending()->create([
            'user_id' => $user->id,
            'user_subscription_id' => $user->subscriptions()->first()->id,
            'scheduled_date' => now()->addDays(3)->toDateString(),
            'towing_requested' => true,
            'towing_cost' => 300,
            'towing_paid' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('bookings.index'));

        $response
            ->assertOk()
            ->assertDontSee(route('bookings.show', $unpaidBooking))
            ->assertSee(route('bookings.show', $paidBooking));
    }

    public function test_api_bookings_include_vehicle_id_and_paid_towing_bookings(): void
    {
        [$user, $vehicle] = $this->activeSubscriptionContext(includesTowing: false);
        $subscription = $user->subscriptions()->first();

        $booking = Booking::factory()->pending()->create([
            'user_id' => $user->id,
            'user_subscription_id' => $subscription->id,
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'towing_requested' => true,
            'towing_cost' => 300,
            'towing_paid' => true,
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/bookings');

        $response
            ->assertOk()
            ->assertJsonPath('data.0.id', $booking->id)
            ->assertJsonPath('data.0.vehicle_id', $vehicle->id)
            ->assertJsonPath('data.0.towing_requested', true)
            ->assertJsonPath('data.0.towing_paid', true);
    }

    public function test_api_bookings_can_be_filtered_by_vehicle_id(): void
    {
        [$user, $vehicle, $plan] = $this->activeSubscriptionContext(includesTowing: false);
        $firstSubscription = $user->subscriptions()->first();

        $secondVehicle = $this->vehicleFor($user);
        $this->originPriceFor($plan, $secondVehicle, 2600);
        $secondSubscription = UserSubscription::factory()
            ->for($user)
            ->for($plan, 'plan')
            ->active()
            ->create([
                'vehicle_id' => $secondVehicle->id,
                'activation_type' => ActivationType::DELAYED,
                'includes_towing' => false,
                'includes_rental_car' => true,
                'total_price' => 3100,
                'inspection_fee_paid' => true,
                'starts_at' => now()->subMonth(),
                'expires_at' => now()->addYear(),
            ]);

        Booking::factory()->pending()->create([
            'user_id' => $user->id,
            'user_subscription_id' => $firstSubscription->id,
            'scheduled_date' => now()->addDays(2)->toDateString(),
        ]);

        $secondBooking = Booking::factory()->pending()->create([
            'user_id' => $user->id,
            'user_subscription_id' => $secondSubscription->id,
            'scheduled_date' => now()->addDays(3)->toDateString(),
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/bookings?vehicle_id=' . $secondVehicle->id);

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $secondBooking->id)
            ->assertJsonPath('data.0.vehicle_id', $secondVehicle->id);
    }

    public function test_api_bookings_include_rental_details_and_payment_info(): void
    {
        [$user, $vehicle] = $this->activeSubscriptionContext(includesTowing: false);
        $subscription = $user->subscriptions()->first();

        $booking = Booking::factory()->pending()->create([
            'user_id' => $user->id,
            'user_subscription_id' => $subscription->id,
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'rental_car_requested' => true,
        ]);

        $replacementCar = ReplacementCar::create([
            'brand_name' => 'Toyota',
            'model_name' => 'Yaris',
            'year' => 2023,
            'plate_number' => 'LIST-1234',
            'color' => 'White',
            'daily_rate' => 130,
            'status' => ReplacementCarStatus::ASSIGNED,
        ]);

        $rental = CarRental::create([
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'replacement_car_id' => $replacementCar->id,
            'status' => \App\Enums\RentalStatus::RETURNED,
            'started_at' => now()->subDays(11),
            'returned_at' => now(),
            'daily_rate' => 130,
            'total_days' => 11,
            'total_amount' => 1430,
        ]);

        $payment = Payment::create([
            'payable_type' => CarRental::class,
            'payable_id' => $rental->id,
            'user_id' => $user->id,
            'customer_reference' => 'rent-' . $rental->id,
            'amount' => 1430,
            'currency' => config('myfatoorah.currency', 'SAR'),
            'status' => PaymentStatus::PENDING,
            'purpose' => PaymentPurpose::RENTAL,
            'session_id' => 'rental-list-session-001',
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/bookings?vehicle_id=' . $vehicle->id);

        $response
            ->assertOk()
            ->assertJsonPath('data.0.id', $booking->id)
            ->assertJsonPath('data.0.rental.id', $rental->id)
            ->assertJsonPath('data.0.rental.status.value', 'returned')
            ->assertJsonPath('data.0.rental.replacement_car.id', $replacementCar->id)
            ->assertJsonPath('data.0.rental.replacement_car.plate_number', 'LIST-1234')
            ->assertJsonPath('data.0.rental.daily_rate', '130.00')
            ->assertJsonPath('data.0.rental.total_amount', '1430.00')
            ->assertJsonPath('data.0.rental.payment_info.payment_id', $payment->id)
            ->assertJsonPath('data.0.rental.payment_info.session_id', 'rental-list-session-001')
            ->assertJsonPath('data.0.rental.payment_info.amount', 1430)
            ->assertJsonPath('data.0.rental.payment_info.paid', false);
    }

    public function test_verify_paid_rental_fulfills_booking_immediately(): void
    {
        [$user, $vehicle] = $this->activeSubscriptionContext(includesTowing: false);
        $subscription = $user->subscriptions()->first();

        $booking = Booking::factory()->pending()->create([
            'user_id' => $user->id,
            'user_subscription_id' => $subscription->id,
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'rental_car_requested' => true,
        ]);

        $rental = CarRental::create([
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'status' => \App\Enums\RentalStatus::RETURNED,
            'started_at' => now()->subDays(11),
            'returned_at' => now(),
            'daily_rate' => 130,
            'total_days' => 11,
            'total_amount' => 1430,
        ]);

        $payment = Payment::create([
            'payable_type' => CarRental::class,
            'payable_id' => $rental->id,
            'user_id' => $user->id,
            'customer_reference' => 'rent-' . $rental->id,
            'amount' => 1430,
            'currency' => config('myfatoorah.currency', 'SAR'),
            'status' => PaymentStatus::PENDING,
            'purpose' => PaymentPurpose::RENTAL,
            'session_id' => 'rental-verify-session-001',
            'invoice_id' => 'invoice-123',
        ]);

        $this->mockPaidGatewayStatus('rent-' . $rental->id, 1430);

        Sanctum::actingAs($user);

        $response = $this->postJson("/api/v1/payment/{$payment->id}/verify", [
            'invoice_id' => 'invoice-123',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.rental.status.value', 'paid')
            ->assertJsonPath('data.booking.status.value', 'completed');

        $this->assertDatabaseHas('car_rentals', [
            'id' => $rental->id,
            'status' => \App\Enums\RentalStatus::PAID->value,
        ]);

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => BookingStatus::COMPLETED->value,
        ]);

        $bookingsResponse = $this->getJson('/api/v1/bookings?vehicle_id=' . $vehicle->id);

        $bookingsResponse
            ->assertOk()
            ->assertJsonPath('data.0.id', $booking->id)
            ->assertJsonPath('data.0.status.value', 'completed')
            ->assertJsonPath('data.0.rental.status.value', 'paid');
    }

    public function test_sent_report_with_amount_creates_payment_and_exposes_payment_info(): void
    {
        [$user] = $this->activeSubscriptionContext(includesTowing: false);
        $admin = User::factory()->create();
        $admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));

        $booking = Booking::factory()->pending()->create([
            'user_id' => $user->id,
            'user_subscription_id' => $user->subscriptions()->first()->id,
            'scheduled_date' => now()->addDays(2)->toDateString(),
        ]);

        $report = Report::create([
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'status' => 'draft',
        ]);

        $this->mockPaymentSession('repair-session-001');

        $response = $this->actingAs($admin)->post(route('reports.send', $report), [
            'notes' => 'Repair cost test',
            'amount' => 450,
            'file' => UploadedFile::fake()->create('repair.pdf', 32, 'application/pdf'),
            'items' => [
                [
                    'name_ar' => 'فلتر الزيت',
                    'name_en' => 'Oil Filter',
                    'condition' => 'replaced',
                    'notes' => 'Needs payment',
                ],
            ],
        ]);

        $payment = Payment::where('payable_type', Report::class)
            ->where('payable_id', $report->id)
            ->first();

        $this->assertNotNull($payment);
        $response->assertRedirect(route('payments.show', $payment));

        $this->assertDatabaseHas('payments', [
            'payable_type' => Report::class,
            'payable_id' => $report->id,
            'amount' => 450,
            'purpose' => PaymentPurpose::REPAIR_COST->value,
            'session_id' => 'repair-session-001',
            'status' => PaymentStatus::PENDING->value,
        ]);

        Sanctum::actingAs($user);

        $apiResponse = $this->getJson("/api/v1/reports/{$report->id}");

        $apiResponse
            ->assertOk()
            ->assertJsonPath('data.payment_info.payment_id', $payment->id)
            ->assertJsonPath('data.payment_info.session_id', 'repair-session-001')
            ->assertJsonPath('data.payment_info.amount', 450);

        $this->assertStringContainsString('/report-files/', $apiResponse->json('data.pdf_url'));

        $notification = $user->notifications()->latest()->first();
        $this->assertNotNull($notification);
        $this->assertArrayHasKey('pdf_url', $notification->data);
        $this->assertStringContainsString('/report-files/', $notification->data['pdf_url']);
    }

    public function test_admin_cannot_complete_booking_before_sending_maintenance_report(): void
    {
        [$user] = $this->activeSubscriptionContext(includesTowing: false);
        $admin = User::factory()->create();
        $admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));

        $booking = Booking::factory()->pending()->create([
            'user_id' => $user->id,
            'user_subscription_id' => $user->subscriptions()->first()->id,
            'scheduled_date' => now()->addDays(2)->toDateString(),
        ]);

        $response = $this->actingAs($admin)->patch(route('bookings.status', $booking), [
            'status' => BookingStatus::COMPLETED->value,
        ]);

        $response->assertSessionHasErrors('status');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => BookingStatus::PENDING->value,
            'completed_at' => null,
        ]);
    }

    public function test_admin_can_complete_non_maintenance_booking_without_report(): void
    {
        [$user] = $this->activeSubscriptionContext(includesTowing: false);
        $admin = User::factory()->create();
        $admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));

        $booking = Booking::factory()->pending()->create([
            'user_id' => $user->id,
            'user_subscription_id' => $user->subscriptions()->first()->id,
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'towing_requested' => true,
            'towing_paid' => true,
            'towing_cost' => 300,
        ]);

        $response = $this->actingAs($admin)->patch(route('bookings.status', $booking), [
            'status' => BookingStatus::COMPLETED->value,
        ]);

        $response->assertRedirect(route('bookings.show', $booking));

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => BookingStatus::COMPLETED->value,
        ]);
    }

    public function test_admin_can_send_report_with_attachment_only_then_complete_booking(): void
    {
        [$user] = $this->activeSubscriptionContext(includesTowing: false);
        $admin = User::factory()->create();
        $admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));

        $booking = Booking::factory()->pending()->create([
            'user_id' => $user->id,
            'user_subscription_id' => $user->subscriptions()->first()->id,
            'scheduled_date' => now()->addDays(2)->toDateString(),
        ]);

        $report = Report::create([
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'status' => 'draft',
        ]);

        $sendResponse = $this->actingAs($admin)->post(route('reports.send', $report), [
            'file' => UploadedFile::fake()->image('maintenance-photo.jpg'),
        ]);

        $sendResponse->assertRedirect(route('reports.show', $report));

        $report->refresh();

        $this->assertSame('sent', $report->status->value);
        $this->assertNotNull($report->file_path);
        $this->assertSame('0.00', $report->amount);
        $this->assertSame(0, $report->items()->count());

        $completeResponse = $this->actingAs($admin)->patch(route('bookings.status', $booking), [
            'status' => BookingStatus::COMPLETED->value,
        ]);

        $completeResponse->assertRedirect(route('bookings.show', $booking));

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => BookingStatus::COMPLETED->value,
        ]);
    }

    public function test_empty_report_cannot_be_sent(): void
    {
        [$user] = $this->activeSubscriptionContext(includesTowing: false);
        $admin = User::factory()->create();
        $admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));

        $booking = Booking::factory()->pending()->create([
            'user_id' => $user->id,
            'user_subscription_id' => $user->subscriptions()->first()->id,
            'scheduled_date' => now()->addDays(2)->toDateString(),
        ]);

        $report = Report::create([
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'status' => 'draft',
        ]);

        $response = $this->actingAs($admin)->post(route('reports.send', $report), [
            'amount' => 0,
        ]);

        $response->assertSessionHasErrors('report');

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'status' => 'draft',
            'file_path' => null,
        ]);
    }

    private function activeSubscriptionContext(bool $includesTowing): array
    {
        $user = User::factory()->create();
        $vehicle = $this->vehicleFor($user);
        $plan = SubscriptionPlan::factory()->create([
            'towing_price' => 300,
            'rental_car_price' => 200,
            'inspection_fee' => 150,
        ]);
        $this->originPriceFor($plan, $vehicle, 3800);

        UserSubscription::factory()
            ->for($user)
            ->for($plan, 'plan')
            ->active()
            ->create([
                'vehicle_id' => $vehicle->id,
                'activation_type' => ActivationType::DELAYED,
                'includes_towing' => $includesTowing,
                'includes_rental_car' => true,
                'towing_uses_remaining' => 0,
                'total_price' => 4300,
                'inspection_fee_paid' => true,
                'starts_at' => now()->subMonth(),
                'expires_at' => now()->addYear(),
            ]);

        return [$user, $vehicle, $plan];
    }

    private function vehicleFor(User $user): Vehicle
    {
        $origin = ManufacturerOrigin::create(['name' => ['ar' => 'أمريكي', 'en' => 'American']]);
        $brand = CarBrand::create([
            'manufacturer_origin_id' => $origin->id,
            'name' => ['ar' => 'فورد', 'en' => 'Ford'],
        ]);
        $model = CarModel::create([
            'car_brand_id' => $brand->id,
            'name' => ['ar' => 'إكسبلورر', 'en' => 'Explorer'],
        ]);

        return Vehicle::factory()->for($user)->create([
            'manufacturer_origin_id' => $origin->id,
            'car_brand_id' => $brand->id,
            'car_model_id' => $model->id,
        ]);
    }

    private function originPriceFor(SubscriptionPlan $plan, Vehicle $vehicle, float $price): void
    {
        SubscriptionPlanOriginPrice::updateOrCreate(
            [
                'subscription_plan_id' => $plan->id,
                'manufacturer_origin_id' => $vehicle->manufacturer_origin_id,
            ],
            [
                'base_price' => $price,
                'is_active' => true,
            ],
        );
    }

    private function mockPaidGatewayStatus(string $customerReference, float $amount): void
    {
        $this->mock(MyFatoorahService::class, function (MockInterface $mock) use ($customerReference, $amount) {
            $mock->shouldReceive('getPaymentStatus')
                ->once()
                ->andReturn([
                    'paid' => true,
                    'invoice_id' => 'invoice-123',
                    'customer_reference' => $customerReference,
                    'amount' => $amount,
                    'currency' => config('myfatoorah.currency', 'SAR'),
                    'status' => 'Paid',
                    'transaction_id' => 'txn-123',
                    'raw' => ['InvoiceStatus' => 'Paid'],
                ]);
        });
    }

    private function mockPaymentSession(string $sessionId): void
    {
        $this->mock(MyFatoorahService::class, function (MockInterface $mock) use ($sessionId) {
            $mock->shouldReceive('initiateSession')
                ->once()
                ->andReturn($sessionId);
        });
    }
}
