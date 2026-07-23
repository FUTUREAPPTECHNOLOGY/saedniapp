<?php

namespace App\Providers;

use App\Models\User;
use App\Observers\UserObserver;
use App\Services\FileService;
use App\Services\Sms\DreamsSmsSender;
use App\Services\Sms\LogSmsSender;
use App\Services\Sms\OsusSmsSender;
use App\Services\Sms\SmsSender;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(FileService::class, fn() => new FileService(
            defaultDisk: config('filesystems.default', 'public')
        ));

        $this->app->bind(SmsSender::class, function () {
            return match (config('sms.driver')) {
                'dreams' => new DreamsSmsSender(),
                'osus'   => new OsusSmsSender(),
                default  => new LogSmsSender(),
            };
        });
    }

    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.default');
        Paginator::defaultSimpleView('vendor.pagination.simple-default');
        User::observe(UserObserver::class);

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        // Default catch-all for the API group — defense-in-depth against endpoint/directory
        // fuzzing on routes that don't define a more specific limiter.
        RateLimiter::for('api', function ($request) {
            return Limit::perMinute(120)->by($request->ip());
        });

        // Web/admin login — keyed by email+IP so rotating IPs can't bypass the per-account limit.
        RateLimiter::for('login', function ($request) {
            $key = Str::lower((string) $request->input('email')) . '|' . $request->ip();

            return Limit::perMinute(5)->by($key);
        });

        // OTP send — keyed by phone (not just IP) so a fixed phone can't be spammed from many IPs.
        RateLimiter::for('otp-send', function ($request) {
            $phone = $this->normalizePhoneForRateLimit((string) $request->input('phone'));

            return [
                Limit::perMinute(3)->by('otp-send-phone|' . $phone),
                Limit::perMinute(10)->by('otp-send-ip|' . $request->ip()),
            ];
        });

        // OTP verify — keyed by phone (not just IP) so guesses can't be spread across IPs.
        RateLimiter::for('otp-verify', function ($request) {
            $phone = $this->normalizePhoneForRateLimit((string) $request->input('phone'));

            return [
                Limit::perMinute(10)->by('otp-verify-phone|' . $phone),
                Limit::perMinute(20)->by('otp-verify-ip|' . $request->ip()),
            ];
        });
    }

    private function normalizePhoneForRateLimit(string $phone): string
    {
        $phone = preg_replace('/^\+?966/', '', $phone);

        return ltrim($phone, '0');
    }
}
