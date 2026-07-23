<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

class LogSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        Log::info('[SMS] skipped external provider; log driver active', [
            'phone' => $phone,
            'message_length' => mb_strlen($message),
        ]);
    }
}
