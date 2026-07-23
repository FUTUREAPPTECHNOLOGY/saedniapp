<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class DreamsSmsSender implements SmsSender
{
    private const BASE_URL = 'https://www.dreams.sa';

    public function send(string $phone, string $message): void
    {
        $config = config('sms.dreams');

        $user       = $config['user'] ?? '';
        $secretKey  = $config['secret_key'] ?? '';
        $sender     = $config['sender_name'] ?? '';
        $timeout    = (int) ($config['timeout'] ?? 10);

        if (empty($user) || empty($secretKey) || empty($sender)) {
            throw new RuntimeException('sms_provider_not_configured');
        }

        Log::info('[SMS] Dreams send request', [
            'phone'          => $phone,
            'sender'         => $sender,
            'message_length' => mb_strlen($message),
            'driver'         => 'dreams',
        ]);

        $response = Http::timeout($timeout)
            ->asForm()
            ->post(self::BASE_URL . '/index.php/api/sendsms/', [
                'user'       => $user,
                'secret_key' => $secretKey,
                'to'         => $phone,
                'message'    => $message,
                'sender'     => $sender,
            ]);

        $body = trim($response->body());

        Log::info('[SMS] Dreams response', [
            'phone'  => $phone,
            'status' => $response->status(),
            'body'   => mb_substr($body, 0, 200),
            'driver' => 'dreams',
        ]);

        if ($response->failed()) {
            throw new RuntimeException('sms_send_failed');
        }

        // Dreams returns negative codes on failure (e.g. -110, -113)
        if (is_numeric($body) && (int) $body < 0) {
            Log::error('[SMS] Dreams send failed', [
                'phone'      => $phone,
                'error_code' => (int) $body,
                'driver'     => 'dreams',
            ]);

            throw new RuntimeException('sms_send_failed:' . $body);
        }
    }
}
