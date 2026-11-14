<?php

namespace App\Modules\Common\Services;

use App\Modules\Common\Models\Notification;
use Illuminate\Support\Collection;

/**
 * In-app notifications only for Phase 1. Every call here is a hook point for
 * a future PushNotificationService (FCM) without changing call sites.
 */
class NotificationService
{
    public function createInApp(int $userId, string $type, string $title, ?string $body = null, array $data = []): Notification
    {
        return Notification::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'data' => $data,
        ]);
    }

    public function listForUser(int $userId): Collection
    {
        return Notification::where('user_id', $userId)->latest()->get();
    }

    public function markRead(int $userId, int $notificationId): void
    {
        Notification::where('user_id', $userId)->where('id', $notificationId)->update(['read_at' => now()]);
    }
}
