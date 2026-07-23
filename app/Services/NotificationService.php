<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\PushNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use JsonException;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Exception\FirebaseException;
use Kreait\Firebase\Messaging\CloudMessage;
use Throwable;

class NotificationService
{
    public function __construct(
        private readonly Messaging $messaging
    ) {}

    /**
     * Store notification in DB and send FCM push to a single user.
     */
    public function sendPush(User $user, string $title, string $body, array $data = []): void
    {
        $user->notify(new PushNotification($title, $body, $data));

        if ($user->fcm_token) {
            $this->sendToToken($user->fcm_token, $title, $body, $data);
        }
    }

    /**
     * Store notification in DB and send FCM push to multiple users.
     */
    public function sendPushToMany(Collection $users, string $title, string $body, array $data = []): void
    {
        foreach ($users as $user) {
            $this->sendPush($user, $title, $body, $data);
        }
    }

    /**
     * Mark a notification as read.
     */
    public function markAsRead(User $user, string $id): void
    {
        $user->notifications()->where('id', $id)->first()?->markAsRead();
    }

    /**
     * Mark all notifications as read.
     */
    public function markAllRead(User $user): void
    {
        $user->unreadNotifications->markAsRead();
    }

    /**
     * Get unread notifications for a user.
     */
    public function getUnread(User $user): Collection
    {
        return $user->unreadNotifications()->get();
    }

    /**
     * Send FCM push notification via Firebase Admin SDK.
     */
    private function sendToToken(string $token, string $title, string $body, array $data = []): void
    {
        try {
            $stringData = $this->toFcmData(array_merge(
                ['title' => $title, 'body' => $body],
                $data,
            ));

            $message = CloudMessage::fromArray([
                'token'   => $token,
                'android' => ['priority' => 'high'],
                'apns'    => ['headers'  => ['apns-priority' => '10']],
                'data'    => $stringData,
            ]);

            $this->messaging->send($message);
        } catch (FirebaseException|Throwable $e) {
            Log::error('FCM push notification failed.', [
                'token'   => substr($token, 0, 20) . '...',
                'error'   => $e->getMessage(),
            ]);
        }
    }

    /**
     * Firebase Cloud Messaging data payload accepts string values only.
     */
    private function toFcmData(array $data): array
    {
        $stringData = [];

        foreach ($data as $key => $value) {
            $stringData[(string) $key] = $this->toFcmValue($value);
        }

        return $stringData;
    }

    private function toFcmValue(mixed $value): string
    {
        if (is_null($value)) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        try {
            return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (JsonException) {
            return '';
        }
    }
}
