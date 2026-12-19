<?php

namespace App\Notifications;

use App\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;

class PortalActivityNotification extends Notification
{
    use Queueable;

    protected array $payload;

    public function __construct(string $msg, string $link = '#', string $iconClass = 'fas fa-bell bg-blue', string $category = 'general', array $extraData = [])
    {
        $this->payload = array_merge([
            'msg' => $msg,
            'link' => $link,
            'icon_class' => $iconClass,
            'category' => $category,
        ], $extraData);
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        return $this->payload;
    }

    public function toArray($notifiable): array
    {
        return $this->payload;
    }

    /**
     * Convenience helper to safely notify one or more user IDs (excluding optional actor ID).
     */
    public static function sendToUsers($userIds, string $msg, string $link = '#', string $iconClass = 'fas fa-bell bg-blue', string $category = 'general', ?int $excludeUserId = null, array $extraData = []): void
    {
        try {
            $ids = array_values(array_unique(array_filter(array_map('intval', (array) $userIds), function ($id) use ($excludeUserId) {
                return $id > 0 && ($excludeUserId === null || $id !== $excludeUserId);
            })));

            if (empty($ids)) {
                return;
            }

            $users = User::whereIn('id', $ids)
                ->whereNull('deleted_at')
                ->where('status', 'active')
                ->get();

            if ($users->isEmpty()) {
                return;
            }

            NotificationFacade::send($users, new self($msg, $link, $iconClass, $category, $extraData));
        } catch (\Throwable $e) {
            \Log::warning('PortalActivityNotification failed: ' . $e->getMessage());
        }
    }
}
