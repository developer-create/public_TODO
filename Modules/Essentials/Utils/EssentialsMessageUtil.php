<?php

namespace Modules\Essentials\Utils;

use App\User;
use Illuminate\Database\Eloquent\Builder;
use Modules\Essentials\Entities\EssentialsMessage;
use Modules\Essentials\Entities\EssentialsMessageGroup;
use Modules\Essentials\Entities\EssentialsMessageRecipient;

class EssentialsMessageUtil
{
    /**
     * Unread message count for Team Chat tab badge (only active DMs and existing groups).
     */
    public static function getUnreadCount(?User $user = null, ?int $business_id = null): int
    {
        $user = $user ?? auth()->user();
        if (empty($user)) {
            return 0;
        }

        if (! $user->can('essentials.view_message') && ! $user->can('essentials.create_message')) {
            return 0;
        }

        $business_id = $business_id ?? (int) session('user.business_id', $user->business_id);

        // Unread Direct Messages from active, non-deleted users in this business
        $dm_unread = EssentialsMessageRecipient::where('essentials_message_recipients.user_id', $user->id)
            ->where('essentials_message_recipients.is_read', false)
            ->join('essentials_messages as em', 'essentials_message_recipients.message_id', '=', 'em.id')
            ->join('users as sender', 'em.user_id', '=', 'sender.id')
            ->where('em.business_id', $business_id)
            ->where('em.message_type', 'user')
            ->where('em.user_id', '!=', $user->id)
            ->where('sender.status', 'active')
            ->whereNull('sender.deleted_at')
            ->count();

        // Unread Group Messages only for existing groups in this business
        $group_unread = EssentialsMessageRecipient::where('essentials_message_recipients.user_id', $user->id)
            ->where('essentials_message_recipients.is_read', false)
            ->join('essentials_messages as em', 'essentials_message_recipients.message_id', '=', 'em.id')
            ->join('essentials_message_groups as emg', 'em.group_id', '=', 'emg.id')
            ->where('em.business_id', $business_id)
            ->where('emg.business_id', $business_id)
            ->where('em.message_type', 'group')
            ->where('em.user_id', '!=', $user->id)
            ->count();

        return $dm_unread + $group_unread;
    }

    /**
     * Mark all visible messages as read for the current user.
     */
    public static function markAllAsRead(?User $user = null, ?int $business_id = null): void
    {
        $user = $user ?? auth()->user();
        if (empty($user)) {
            return;
        }

        $business_id = $business_id ?? (int) session('user.business_id', $user->business_id);
        $now = now();

        EssentialsMessageRecipient::where('user_id', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => $now]);

        $legacy_message_ids = self::accessibleMessagesQuery($user, $business_id)
            ->where('user_id', '!=', $user->id)
            ->whereDoesntHave('recipients', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->pluck('id');

        foreach ($legacy_message_ids as $message_id) {
            EssentialsMessageRecipient::updateOrCreate(
                ['message_id' => $message_id, 'user_id' => $user->id],
                ['is_read' => true, 'read_at' => $now]
            );
        }
    }

    /**
     * Messages the user can access (all types combined).
     */
    protected static function accessibleMessagesQuery(User $user, int $business_id): Builder
    {
        $user_id = $user->id;
        $permitted_locations = $user->permitted_locations($business_id);

        return EssentialsMessage::where('business_id', $business_id)
            ->where(function ($query) use ($user_id, $permitted_locations) {
                $query->where(function ($q) use ($user_id, $permitted_locations) {
                    $q->where('message_type', 'location')
                        ->orWhereNull('message_type');
                    if ($permitted_locations != 'all') {
                        $q->where(function ($loc) use ($permitted_locations) {
                            $loc->whereIn('location_id', (array) $permitted_locations)
                                ->orWhereNull('location_id');
                        });
                    }
                });
                $query->orWhere(function ($q) use ($user_id) {
                    $q->where('message_type', 'user')
                        ->where(function ($inner) use ($user_id) {
                            $inner->where('recipient_user_id', $user_id)
                                ->orWhere('user_id', $user_id);
                        });
                });
                $query->orWhere(function ($q) use ($user_id) {
                    $q->where('message_type', 'group')
                        ->whereHas('group.members', function ($m) use ($user_id) {
                            $m->where('user_id', $user_id);
                        });
                });
            });
    }

    /**
     * Check if user can access chat features.
     */
    public static function userCanAccessChat(?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        if (empty($user)) {
            return false;
        }

        return $user->can('essentials.view_message') || $user->can('essentials.create_message');
    }

    /**
     * Messages for a direct user conversation.
     */
    public static function getUserConversationMessages(int $business_id, int $auth_user_id, int $other_user_id)
    {
        return EssentialsMessage::where('business_id', $business_id)
            ->userMessages()
            ->where(function ($q) use ($auth_user_id, $other_user_id) {
                $q->where(function ($inner) use ($auth_user_id, $other_user_id) {
                    $inner->where('user_id', $auth_user_id)
                        ->where('recipient_user_id', $other_user_id);
                })->orWhere(function ($inner) use ($auth_user_id, $other_user_id) {
                    $inner->where('user_id', $other_user_id)
                        ->where('recipient_user_id', $auth_user_id);
                });
            })
            ->with(['sender', 'media', 'recipients'])
            ->orderBy('created_at', 'ASC')
            ->get();
    }

    /**
     * Messages for a group conversation.
     */
    public static function getGroupConversationMessages(int $business_id, int $auth_user_id, int $group_id)
    {
        $group = EssentialsMessageGroup::where('business_id', $business_id)
            ->whereHas('members', function ($q) use ($auth_user_id) {
                $q->where('user_id', $auth_user_id);
            })
            ->findOrFail($group_id);

        return EssentialsMessage::where('business_id', $business_id)
            ->groupMessages()
            ->where('group_id', $group->id)
            ->with(['sender', 'media', 'recipients'])
            ->orderBy('created_at', 'ASC')
            ->get();
    }

    /**
     * Send a chat message (user or group).
     */
    public static function sendChatMessage(int $business_id, int $sender_id, string $message_text, string $type, ?int $target_id = null): EssentialsMessage
    {
        $input = [
            'business_id' => $business_id,
            'user_id' => $sender_id,
            'message' => $message_text !== '' ? nl2br($message_text) : '',
            'message_type' => $type,
            'recipient_user_id' => null,
            'group_id' => null,
        ];

        if ($type === 'user') {
            $input['recipient_user_id'] = (int) $target_id;
        } elseif ($type === 'group') {
            $input['group_id'] = (int) $target_id;
        }

        $message = EssentialsMessage::create($input);
        self::createMessageRecipients($message, $input);

        // Also create a header bell notification so recipients see the unread count + hear the notification sound
        try {
            $sender = User::find($sender_id);
            $senderName = $sender ? trim((string) ($sender->user_full_name ?: trim(($sender->first_name ?? '') . ' ' . ($sender->last_name ?? '')))) : 'Someone';
            $preview = trim(preg_replace('/\s+/', ' ', strip_tags($message_text)));
            if (mb_strlen($preview) > 70) {
                $preview = mb_substr($preview, 0, 70) . '…';
            }

            if ($type === 'user' && ! empty($target_id)) {
                $notifMsg = "<strong>{$senderName}</strong> sent a Team Chat message" . ($preview !== '' ? ": {$preview}" : '.');
                \App\Notifications\PortalActivityNotification::sendToUsers(
                    [(int) $target_id],
                    $notifMsg,
                    url('/chat?type=user&id=' . $sender_id),
                    'fas fa-comments bg-green',
                    'chat',
                    $sender_id
                );
            } elseif ($type === 'group' && ! empty($target_id)) {
                $group = EssentialsMessageGroup::with('members:id')->find($target_id);
                if ($group) {
                    $memberIds = $group->members->pluck('id')->toArray();
                    $notifMsg = "<strong>{$senderName}</strong> in <strong>" . e($group->group_name) . "</strong>" . ($preview !== '' ? ": {$preview}" : ' sent a message.');
                    \App\Notifications\PortalActivityNotification::sendToUsers(
                        $memberIds,
                        $notifMsg,
                        url('/chat?type=group&id=' . $group->id),
                        'fas fa-users bg-aqua',
                        'chat',
                        $sender_id
                    );
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('Team Chat bell notification failed: ' . $e->getMessage());
        }

        return $message->load(['sender', 'media']);
    }

    /**
     * Create message recipients for tracking read status.
     */
    public static function createMessageRecipients(EssentialsMessage $message, array $input): void
    {
        $business_id = (int) $input['business_id'];
        $sender_id = (int) $input['user_id'];
        $recipients = [];

        if ($input['message_type'] === 'user' && ! empty($input['recipient_user_id'])) {
            $recipients[] = [
                'message_id' => $message->id,
                'user_id' => (int) $input['recipient_user_id'],
                'created_at' => now(),
                'updated_at' => now(),
            ];
        } elseif ($input['message_type'] === 'group' && ! empty($input['group_id'])) {
            $group = EssentialsMessageGroup::find($input['group_id']);
            if ($group) {
                foreach ($group->members as $member) {
                    if ((int) $member->id !== $sender_id) {
                        $recipients[] = [
                            'message_id' => $message->id,
                            'user_id' => $member->id,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                }
            }
        }

        if (! empty($recipients)) {
            EssentialsMessageRecipient::insert($recipients);
        }
    }

    /**
     * Mark conversation messages as read for the current user.
     */
    public static function markConversationAsRead(int $auth_user_id, $messages): void
    {
        if ($messages->isEmpty()) {
            return;
        }

        $now = now();
        $message_ids = $messages->pluck('id');

        EssentialsMessageRecipient::where('user_id', $auth_user_id)
            ->whereIn('message_id', $message_ids)
            ->update(['is_read' => true, 'read_at' => $now]);

        foreach ($message_ids as $message_id) {
            EssentialsMessageRecipient::updateOrCreate(
                ['message_id' => $message_id, 'user_id' => $auth_user_id],
                ['is_read' => true, 'read_at' => $now]
            );
        }
    }

    /**
     * Format messages for chat UI JSON.
     */
    public static function formatMessagesForChat($messages, int $auth_user_id): array
    {
        return $messages->map(function ($message) use ($auth_user_id) {
            $text = trim(strip_tags($message->message ?? ''));

            $is_read = false;
            $is_mine = (int) $message->user_id === $auth_user_id;
            if ($is_mine) {
                $recipients = $message->recipients;
                if ($recipients->isNotEmpty()) {
                    $is_read = $recipients->every('is_read', true);
                }
            }

            return [
                'id' => $message->id,
                'message' => $text,
                'sender_id' => $message->user_id,
                'sender_name' => $message->sender->user_full_name ?? '',
                'is_mine' => $is_mine,
                'is_read' => $is_read,
                'created_at' => $message->created_at->format('Y-m-d H:i:s'),
                'time_label' => $message->created_at->format('d M Y, h:i A'),
                'media' => $message->media->map(function ($media) {
                    return self::formatChatMedia($media);
                })->values()->all(),
            ];
        })->values()->all();
    }

    /**
     * Format a media record for chat JSON/UI.
     */
    public static function formatChatMedia($media): array
    {
        $ext = strtolower(pathinfo((string) $media->file_name, PATHINFO_EXTENSION));

        return [
            'id' => $media->id,
            'name' => $media->display_name,
            'url' => $media->display_url,
            'download_url' => $media->download_url,
            'is_image' => in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'], true),
            'is_audio' => in_array($ext, ['webm', 'mp3', 'mpeg', 'ogg', 'wav', 'm4a', 'mp4', 'aac'], true),
        ];
    }
}
