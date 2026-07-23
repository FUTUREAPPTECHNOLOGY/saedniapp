<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('subscriptions:expire')->daily();
Schedule::command('subscriptions:activate')->daily();
Schedule::command('subscriptions:notify-expiry')->daily();
Schedule::command('payments:reconcile')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('bookings:expire')->dailyAt('01:00');
Schedule::command('bookings:remind')->dailyAt('09:00');
