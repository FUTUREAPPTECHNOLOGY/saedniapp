<?php

use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Auth\ForgotPasswordController;
use App\Http\Controllers\Api\V1\Auth\ResetPasswordController;
use App\Http\Controllers\Api\V1\Auth\VerifyEmailController;
use App\Http\Controllers\Api\V1\Auth\SendOtpController;
use App\Http\Controllers\Api\V1\Auth\VerifyOtpController;
use App\Http\Controllers\Api\V1\Auth\SendRegisterOtpController;
use App\Http\Controllers\Api\V1\Auth\VerifyRegisterOtpController;
use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\CarLookupController;
use App\Http\Controllers\Api\V1\CarRentalController;
use App\Http\Controllers\Api\V1\LegalPageController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\SubscriptionController;
use App\Http\Controllers\Api\V1\SubscriptionPlanController;
use App\Http\Controllers\Api\V1\VehicleController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API V1 Routes
|--------------------------------------------------------------------------
*/

// Public lookups (no auth required)
Route::get('lookups/origins',    [CarLookupController::class, 'origins'])->name('lookups.origins');
Route::get('lookups/brands',     [CarLookupController::class, 'brands'])->name('lookups.brands');
Route::get('lookups/models',     [CarLookupController::class, 'models'])->name('lookups.models');
Route::get('subscription-plans', [SubscriptionPlanController::class, 'index'])->name('plans.index');

// Legal pages (Terms & Privacy — both languages)
Route::get('legal/terms',   [LegalPageController::class, 'terms'])->name('legal.terms');
Route::get('legal/privacy', [LegalPageController::class, 'privacy'])->name('legal.privacy');

// Payment callbacks (no auth — called by MyFatoorah directly)
Route::get('payment/callback',  [PaymentController::class, 'callback'])->name('payment.callback');
Route::get('payment/error',     [PaymentController::class, 'paymentError'])->name('payment.error');
Route::post('payment/webhook',  [PaymentController::class, 'webhook'])->name('payment.webhook');

// Phone OTP Auth (primary mobile auth)
Route::post('auth/otp/send',            SendOtpController::class)->middleware('throttle:otp-send')->name('auth.otp.send');
Route::post('auth/otp/verify',          VerifyOtpController::class)->middleware('throttle:otp-verify')->name('auth.otp.verify');
Route::post('auth/otp/register',        SendRegisterOtpController::class)->middleware('throttle:otp-send')->name('auth.otp.register');
Route::post('auth/otp/register/verify', VerifyRegisterOtpController::class)->middleware('throttle:otp-verify')->name('auth.otp.register.verify');

// Legacy email/password routes
Route::post('register',         RegisterController::class)->middleware('throttle:10,1')->name('register');
Route::post('login',            LoginController::class)->middleware('throttle:login')->name('login');
Route::post('forgot-password',  ForgotPasswordController::class)->middleware('throttle:login')->name('password.forgot');
Route::post('reset-password',   ResetPasswordController::class)->middleware('throttle:login')->name('password.reset');

// Authenticated routes
Route::middleware(['auth:sanctum'])->group(function (): void {
    Route::post('logout', LogoutController::class)->name('logout');

    // Email verification
    Route::post('email/verify/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    // Profile
    Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('change-password', [ProfileController::class, 'changePassword'])->name('profile.password');
    Route::put('fcm-token', [ProfileController::class, 'updateFcmToken'])->name('profile.fcm-token');

    // Vehicles (RESTful — user can have up to 2)
    Route::get('vehicles',              [VehicleController::class, 'index'])->name('vehicles.index');
    Route::get('vehicles/{vehicle}',    [VehicleController::class, 'show'])->name('vehicles.show');
    Route::post('vehicles',             [VehicleController::class, 'store'])->name('vehicles.store');
    Route::put('vehicles/{vehicle}',    [VehicleController::class, 'update'])->name('vehicles.update');
    Route::delete('vehicles/{vehicle}', [VehicleController::class, 'destroy'])->name('vehicles.destroy');

    // Subscriptions (each vehicle has its own subscription)
    Route::get('subscriptions',                                     [SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::get('subscriptions/{subscription}',                      [SubscriptionController::class, 'show'])->name('subscriptions.show');
    Route::post('subscriptions',                                    [SubscriptionController::class, 'store'])->middleware(['throttle:5,1', 'idempotent'])->name('subscriptions.store');
    Route::post('subscriptions/renew',                              [SubscriptionController::class, 'renew'])->middleware(['throttle:5,1', 'idempotent'])->name('subscriptions.renew');
    Route::post('subscriptions/{subscription}/complete-payment',    [SubscriptionController::class, 'completePayment'])->middleware(['throttle:5,1', 'idempotent'])->name('subscriptions.complete-payment');
    Route::post('subscriptions/{subscription}/retry-payment',       [SubscriptionController::class, 'retryPayment'])->middleware(['throttle:5,1', 'idempotent'])->name('subscriptions.retry-payment');
    Route::delete('subscriptions/{subscription}',                   [SubscriptionController::class, 'cancel'])->name('subscriptions.cancel');

    // Bookings
    Route::get('bookings/available-dates', [BookingController::class, 'availableDates'])->name('bookings.available-dates');
    Route::get('bookings',                [BookingController::class, 'index'])->name('bookings.index');
    Route::post('bookings',               [BookingController::class, 'store'])->middleware(['throttle:10,1', 'idempotent'])->name('bookings.store');
    Route::get('bookings/{id}',           [BookingController::class, 'show'])->name('bookings.show');
    Route::delete('bookings/{id}/cancel',              [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::patch('bookings/{id}/reschedule',           [BookingController::class, 'reschedule'])->middleware('throttle:10,1')->name('bookings.reschedule');
    Route::post('bookings/{id}/add-service',           [BookingController::class, 'addService'])->middleware('throttle:10,1')->name('bookings.add-service');
    Route::post('bookings/{id}/retry-towing-payment',  [BookingController::class, 'retryTowingPayment'])->middleware(['throttle:10,1', 'idempotent'])->name('bookings.retry-towing-payment');

    // Car Rentals
    Route::get('bookings/{id}/rental',         [CarRentalController::class, 'show'])->name('rentals.show');
    Route::post('bookings/{id}/rental/start',  [CarRentalController::class, 'start'])->name('rentals.start');
    Route::post('bookings/{id}/rental/return', [CarRentalController::class, 'returnCar'])->middleware('idempotent')->name('rentals.return');

    // Manual payment verification (fallback when webhook is missed)
    Route::post('payment/{payment}/verify', [PaymentController::class, 'verify'])->middleware('throttle:5,1')->name('payment.verify');

    // Notifications
    Route::get('notifications',                        [NotificationController::class, 'index'])->name('notifications.index');
    Route::put('notifications/read-all',               [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::delete('notifications/all',                 [NotificationController::class, 'destroyAll'])->name('notifications.destroy-all');
    Route::put('notifications/{id}/read',              [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::delete('notifications/{id}',                [NotificationController::class, 'destroy'])->name('notifications.destroy');

    // Reports
    Route::get('reports',               [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/{id}',          [ReportController::class, 'show'])->name('reports.show');
    Route::post('reports/{id}/respond', [ReportController::class, 'respond'])->middleware(['throttle:10,1', 'idempotent'])->name('reports.respond');
});
