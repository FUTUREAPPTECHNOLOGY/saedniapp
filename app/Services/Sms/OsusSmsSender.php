<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class OsusSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        $config = config('sms.osus');
        $baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');

        if ($baseUrl === '' || empty($config['user']) || empty($config['secret_key']) || empty($config['sender_name'])) {
            throw new RuntimeException('sms_provider_not_configured');
        }

        $url = $baseUrl . '/' . ltrim((string) $config['send_path'], '/');

        Log::info('[SMS] Osus send request', [
            'url'            => $url,
            'phone'          => $phone,
            'sender'         => $config['sender_name'],
            'message_length' => mb_strlen($message),
            'driver'         => 'osus',
        ]);

        $response = Http::timeout((int) $config['timeout'])
            ->acceptJson()
            ->asForm()
            ->post($url, [
                'user'       => $config['user'],
                'secret_key' => $config['secret_key'],
                'to'         => $phone,
                'message'    => $message,
                'sender'     => $config['sender_name'],
            ]);

        if ($response->failed()) {
            Log::error('[SMS] Osus send failed', [
                'phone'  => $phone,
                'status' => $response->status(),
                'body'   => mb_substr($response->body(), 0, 500),
                'driver' => 'osus',
            ]);

            throw new RuntimeException('sms_send_failed');
        }

        Log::info('[SMS] Osus send accepted', [
            'phone'  => $phone,
            'status' => $response->status(),
            'body'   => mb_substr($response->body(), 0, 200),
            'driver' => 'osus',
        ]);
    }
}
