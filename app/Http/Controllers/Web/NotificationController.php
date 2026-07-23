<?php

namespace App\Http\Controllers\Web;

use App\Enums\NotificationType;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificationController extends BaseWebController
{
    public function __construct(
        private readonly NotificationService $notifications
    ) {}

    public function index(Request $request): View
    {
        $query = DatabaseNotification::with('notifiable')
            ->whereHasMorph('notifiable', [User::class])
            ->latest();

        if ($search = $request->input('search')) {
            $query->where(function (Builder $q) use ($search) {
                $q->whereJsonContains('data->title', $search)
                  ->orWhereJsonContains('data->type', $search)
                  ->orWhereHas('notifiable', fn (Builder $u) => $u->where('name', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%"));
            });
        }

        if ($type = $request->input('type')) {
            $query->whereJsonContains('data->type', $type);
        }

        $notifications = $query->paginate(30)->withQueryString();

        $types = NotificationType::labeled();

        return view('notifications.index', compact('notifications', 'types'));
    }

    public function send(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'body'  => ['required', 'string', 'max:500'],
        ]);

        if (!$user->fcm_token) {
            return back()->with('error', 'هذا المستخدم لا يملك رمز إشعارات (FCM). تأكد من تسجيل دخوله في التطبيق.');
        }

        $this->notifications->sendPush($user, $data['title'], $data['body']);

        return back()->with('success', 'تم إرسال الإشعار بنجاح.');
    }
}
