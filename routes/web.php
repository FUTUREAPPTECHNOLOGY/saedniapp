<?php

use App\Http\Controllers\Web\BookingController;
use App\Http\Controllers\Web\CarLookupController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\LegalPageController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\PaymentController;
use App\Http\Controllers\Web\ProfileController;
use App\Http\Controllers\Web\ReplacementCarController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\SettingsController;
use App\Http\Controllers\Web\SubscriptionController;
use App\Http\Controllers\Web\SubscriptionPlanController;
use App\Http\Controllers\Web\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Language switcher
Route::get('locale/{lang}', function (string $lang): \Illuminate\Http\RedirectResponse {
    if (in_array($lang, config('locales.supported', ['ar', 'en']))) {
        session(['locale' => $lang]);
        app()->setLocale($lang);
    }
    return back();
})->name('locale.switch');

// Admin panel routes
Route::middleware(['auth', 'admin'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::view('/dashboard-guide', 'dashboard-guide.index')->name('dashboard-guide.index');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'changePassword'])->name('profile.password');

    // Settings
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    // Legal pages (Terms & Privacy content)
    Route::get('/legal', [LegalPageController::class, 'edit'])->name('legal.edit');
    Route::put('/legal', [LegalPageController::class, 'update'])->name('legal.update');

    // Users
    Route::resource('users', UserController::class)->only(['index', 'show', 'destroy']);

    // Subscriptions (user subscriptions)
    Route::get('subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::get('subscriptions/{subscription}', [SubscriptionController::class, 'show'])->name('subscriptions.show');
    Route::patch('subscriptions/{subscription}/activate', [SubscriptionController::class, 'activate'])->name('subscriptions.activate');
    Route::patch('subscriptions/{subscription}/cancel', [SubscriptionController::class, 'cancel'])->name('subscriptions.cancel');
    Route::patch('subscriptions/{subscription}/complete-inspection', [SubscriptionController::class, 'completeInspection'])->name('subscriptions.complete-inspection');
    Route::patch('subscriptions/{subscription}/reject-inspection', [SubscriptionController::class, 'rejectInspection'])->name('subscriptions.reject-inspection');
    Route::post('subscriptions/{subscription}/send-payment-reminder', [SubscriptionController::class, 'sendPaymentReminder'])->name('subscriptions.send-payment-reminder');

    // Subscription Plans
    Route::resource('subscription-plans', SubscriptionPlanController::class)->except(['show']);

    // Car Lookups
    Route::get('car-lookups/origins', [CarLookupController::class, 'origins'])->name('car-lookups.origins');
    Route::post('car-lookups/origins', [CarLookupController::class, 'storeOrigin'])->name('car-lookups.origins.store');
    Route::delete('car-lookups/origins/{origin}', [CarLookupController::class, 'destroyOrigin'])->name('car-lookups.origins.destroy');
    Route::get('car-lookups/origins/{origin}/brands', [CarLookupController::class, 'brands'])->name('car-lookups.brands');
    Route::post('car-lookups/origins/{origin}/brands', [CarLookupController::class, 'storeBrand'])->name('car-lookups.brands.store');
    Route::delete('car-lookups/brands/{brand}', [CarLookupController::class, 'destroyBrand'])->name('car-lookups.brands.destroy');
    Route::get('car-lookups/brands/{brand}/models', [CarLookupController::class, 'models'])->name('car-lookups.models');
    Route::post('car-lookups/brands/{brand}/models', [CarLookupController::class, 'storeModel'])->name('car-lookups.models.store');
    Route::delete('car-lookups/models/{model}', [CarLookupController::class, 'destroyModel'])->name('car-lookups.models.destroy');

    // Bookings
    Route::get('bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::patch('bookings/{booking}/status', [BookingController::class, 'updateStatus'])->name('bookings.status');
    Route::post('bookings/{booking}/rental/start', [BookingController::class, 'startRental'])->name('bookings.rental.start');
    Route::post('bookings/{booking}/rental/return', [BookingController::class, 'returnRental'])->name('bookings.rental.return');
    Route::post('bookings/{booking}/create-report', [BookingController::class, 'createReport'])->name('bookings.create-report');

    // Replacement Cars
    Route::resource('replacement-cars', ReplacementCarController::class)->except(['show']);

    // Notifications
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('users/{user}/notify', [NotificationController::class, 'send'])->name('users.notify');

    // Payments
    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');

    // Reports
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/{report}', [ReportController::class, 'show'])->name('reports.show');
    Route::post('reports/{report}/send', [ReportController::class, 'send'])->name('reports.send');
});

// Landing page
Route::get('/', fn() => view('landing.index'))
    ->withoutMiddleware([
        \App\Http\Middleware\SetDirection::class,
        \App\Http\Middleware\SetLocale::class,
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    ])
    ->name('landing');

// Public legal pages (landing site, always Arabic)
Route::get('/terms', [LegalPageController::class, 'terms'])
    ->withoutMiddleware([
        \App\Http\Middleware\SetDirection::class,
        \App\Http\Middleware\SetLocale::class,
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    ])
    ->name('legal.terms');

Route::get('/privacy', [LegalPageController::class, 'privacy'])
    ->withoutMiddleware([
        \App\Http\Middleware\SetDirection::class,
        \App\Http\Middleware\SetLocale::class,
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    ])
    ->name('legal.privacy');
