<?php

namespace App\Actions\Auth;

use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class VerifyOtp
{
    public function execute(string $phone, string $code, string $purpose, string $deviceName = 'api'): array
    {
        $phone = $this->normalizePhone($phone);

        Log::info('[VerifyOtp] request', ['phone' => $phone, 'purpose' => $purpose]);

        $otp = OtpCode::where('phone', $phone)
            ->where('purpose', $purpose)
            ->whereNull('used_at')
            ->latest()
            ->first();

        Log::info('[VerifyOtp] OTP lookup', ['found' => (bool) $otp]);

        if (!$otp || $otp->expires_at->isPast() || $otp->isLocked()) {
            Log::warning('[VerifyOtp] invalid, expired, or locked OTP', ['phone' => $phone]);
            throw ValidationException::withMessages([
                'code' => [__('auth.otp_invalid')],
            ]);
        }

        if (!hash_equals($otp->code, $code)) {
            $otp->incrementAttempts();
            Log::warning('[VerifyOtp] incorrect code', ['phone' => $phone, 'attempts' => $otp->attempts]);
            throw ValidationException::withMessages([
                'code' => [__('auth.otp_invalid')],
            ]);
        }

        $otp->markAsUsed();

        $user = User::where('phone', $phone)->first();

        Log::info('[VerifyOtp] user lookup', ['phone' => $phone, 'found' => (bool) $user]);

        $isNewUser = false;

        if (!$user) {
            if ($purpose !== 'register') {
                Log::warning('[VerifyOtp] user not found and purpose is not register', ['phone' => $phone]);
                throw ValidationException::withMessages([
                    'phone' => [__('messages.phone_not_found')],
                ]);
            }

            $user = User::create([
                'name'              => $otp->name ?: $phone,
                'phone'             => $phone,
                'phone_verified_at' => now(),
            ]);

            Log::info('[VerifyOtp] new user created', ['phone' => $phone, 'user_id' => $user->id]);
            $isNewUser = true;
        } elseif (!$user->phone_verified_at) {
            $user->update(['phone_verified_at' => now()]);
        }

        $token = $user->createToken($deviceName)->plainTextToken;

        Log::info('[VerifyOtp] success', ['phone' => $phone, 'user_id' => $user->id, 'is_new_user' => $isNewUser]);

        return [
            'user'        => $user,
            'token'       => $token,
            'is_new_user' => $isNewUser,
        ];
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/^\+?966/', '', $phone);
        $phone = ltrim($phone, '0');
        return '+966' . $phone;
    }
}
