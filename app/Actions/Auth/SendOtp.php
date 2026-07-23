<?php

namespace App\Actions\Auth;

use App\Models\OtpCode;
use App\Models\User;
use App\Services\Sms\SmsSender;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class SendOtp
{
    public function __construct(
        private readonly SmsSender $smsSender,
    ) {}

    public function execute(string $phone, string $purpose = 'login', ?string $name = null): string
    {
        $phone = $this->normalizePhone($phone);

        Log::info('[SendOtp] request', ['phone' => $phone, 'purpose' => $purpose]);

        $userExists = User::where('phone', $phone)->exists();
        Log::info('[SendOtp] user exists check', ['phone' => $phone, 'exists' => $userExists]);

        if ($purpose === 'login' && !$userExists) {
            Log::warning('[SendOtp] rejected — phone not registered', ['phone' => $phone]);
            throw ValidationException::withMessages([
                'phone' => [__('messages.phone_not_found')],
            ]);
        }

        OtpCode::where('phone', $phone)
            ->where('purpose', $purpose)
            ->whereNull('used_at')
            ->delete();

        $fixedCode = config('auth.otp_fixed_code');
        $isFixed   = !empty($fixedCode);
        $forceSendSms = env('OTP_FORCE_SEND_SMS', false);

        $code = $isFixed && !$forceSendSms
            ? (string) $fixedCode
            : str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Log::info('[SendOtp] code generated', [
            'phone'      => $phone,
            'purpose'    => $purpose,
            'is_fixed'   => $isFixed,
            'force_send' => $forceSendSms,
            'env'        => app()->environment(),
            'sms_driver' => config('sms.driver'),
        ]);

        if (app()->environment('local') || env('OTP_LOG_CODE_FOR_TESTING') === 'true') {
            Log::channel('single')->info('🔐 TEST OTP CODE: ' . $code . ' for phone ' . $phone);
        }

        OtpCode::create([
            'phone'      => $phone,
            'name'       => $purpose === 'register' ? $name : null,
            'code'       => $code,
            'purpose'    => $purpose,
            'expires_at' => now()->addMinutes(10),
        ]);

        Log::info('[SendOtp] OTP saved to DB', ['phone' => $phone, 'purpose' => $purpose]);

        if ($isFixed && !$forceSendSms) {
            Log::info('[SendOtp] skipping SMS — fixed code active', ['phone' => $phone, 'code' => $code]);
            return $code;
        }

        $message = $this->otpMessage($code);
        Log::info('[SendOtp] sending SMS', ['phone' => $phone, 'message' => $message]);

        try {
            $this->smsSender->send($phone, $message);
            Log::info('[SendOtp] SMS sent successfully', ['phone' => $phone]);
        } catch (RuntimeException $exception) {
            OtpCode::where('phone', $phone)
                ->where('purpose', $purpose)
                ->where('code', $code)
                ->whereNull('used_at')
                ->delete();

            Log::error('[SendOtp] SMS send failed — OTP deleted', [
                'phone'   => $phone,
                'purpose' => $purpose,
                'error'   => $exception->getMessage(),
            ]);

            throw ValidationException::withMessages([
                'phone' => [__('messages.otp_send_failed')],
            ]);
        }

        return $code;
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/^\+?966/', '', $phone);
        $phone = ltrim($phone, '0');
        return '+966' . $phone;
    }

    private function otpMessage(string $code): string
    {
        $template = config('sms.otp_template');

        if (is_string($template) && $template !== '') {
            return str_replace(':code', $code, $template);
        }

        return __('messages.otp_sms_body', ['code' => $code]);
    }
}