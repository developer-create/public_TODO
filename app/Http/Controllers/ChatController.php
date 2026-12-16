<?php

namespace App\Http\Controllers;

use App\Media;
use App\User;
use App\Utils\ModuleUtil;
use Illuminate\Http\Request;
use Modules\Essentials\Entities\EssentialsMessage;
use Modules\Essentials\Entities\EssentialsMessageGroup;
use Modules\Essentials\Entities\EssentialsMessageRecipient;
use Modules\Essentials\Utils\EssentialsMessageUtil;

class ChatController extends Controller
{
    protected $moduleUtil;

    public function __construct(ModuleUtil $moduleUtil)
    {
        $this->moduleUtil = $moduleUtil;
    }

    /**
     * Unified chat page (users + groups).
     */
    public function index(Request $request)
    {
        $this->ensureChatAccess();

        $business_id = (int) $request->session()->get('user.business_id');
        $user_id = auth()->id();

        $chat_type = $request->get('type', 'user');
        $target_id = (int) $request->get('id', 0);

        if (! in_array($chat_type, ['user', 'group'], true)) {
            $chat_type = 'user';
        }

        // Mark target conversation as read immediately on page load
        if ($target_id > 0) {
            if ($chat_type === 'user') {
                $messages = EssentialsMessageUtil::getUserConversationMessages($business_id, $user_id, $target_id);
            } else {
                $messages = EssentialsMessageUtil::getGroupConversationMessages($business_id, $user_id, $target_id);
            }
            EssentialsMessageUtil::markConversationAsRead($user_id, $messages);
        }

        $users = User::where('users.business_id', $business_id)
            ->where('users.id', '!=', $user_id)
            ->active()
            ->leftJoin('essentials_messages', function ($join) use ($user_id) {
                $join->on('users.id', '=', 'essentials_messages.user_id')
                    ->where('essentials_messages.recipient_user_id', '=', $user_id)
                    ->where('essentials_messages.message_type', '=', 'user')
                    ->orOn('users.id', '=', 'essentials_messages.recipient_user_id')
                    ->where('essentials_messages.user_id', '=', $user_id)
                    ->where('essentials_messages.message_type', '=', 'user');
            })
            ->select('users.id', 'users.surname', 'users.first_name', 'users.last_name', 'users.username')
            ->selectRaw('MAX(essentials_messages.created_at) as latest_message_at')
            ->groupBy('users.id', 'users.surname', 'users.first_name', 'users.last_name', 'users.username')
            ->orderByRaw('MAX(essentials_messages.created_at) DESC')
            ->orderBy('users.first_name')
            ->get();

        $groups = EssentialsMessageGroup::where('essentials_message_groups.business_id', $business_id)
            ->whereHas('members', function ($q) use ($user_id) {
                $q->where('user_id', $user_id);
            })
            ->leftJoin('essentials_messages', function ($join) {
                $join->on('essentials_message_groups.id', '=', 'essentials_messages.group_id')
                    ->where('essentials_messages.message_type', '=', 'group');
            })
            ->select('essentials_message_groups.id', 'essentials_message_groups.group_name')
            ->selectRaw('MAX(essentials_messages.created_at) as latest_message_at')
            ->groupBy('essentials_message_groups.id', 'essentials_message_groups.group_name')
            ->orderByRaw('MAX(essentials_messages.created_at) DESC')
            ->orderBy('essentials_message_groups.group_name')
            ->get();

        // Calculate unread counts for sidebar
        $unread_user_counts = EssentialsMessageRecipient::where('essentials_message_recipients.user_id', $user_id)
            ->where('essentials_message_recipients.is_read', false)
            ->join('essentials_messages', 'essentials_message_recipients.message_id', '=', 'essentials_messages.id')
            ->where('essentials_messages.business_id', $business_id)
            ->where('essentials_messages.message_type', 'user')
            ->groupBy('essentials_messages.user_id')
            ->selectRaw('essentials_messages.user_id, count(essentials_messages.id) as count')
            ->pluck('count', 'user_id')
            ->toArray();

        $unread_group_counts = EssentialsMessageRecipient::where('essentials_message_recipients.user_id', $user_id)
            ->where('essentials_message_recipients.is_read', false)
            ->join('essentials_messages', 'essentials_message_recipients.message_id', '=', 'essentials_messages.id')
            ->where('essentials_messages.business_id', $business_id)
            ->where('essentials_messages.message_type', 'group')
            ->groupBy('essentials_messages.group_id')
            ->selectRaw('essentials_messages.group_id, count(essentials_messages.id) as count')
            ->pluck('count', 'group_id')
            ->toArray();

        $chat_upload_limits = $this->getUploadLimits();
        $user_presence_map = $this->getUserPresenceStatuses($business_id, $users->pluck('id')->all());

        return view('chat.index', compact('users', 'groups', 'chat_type', 'target_id', 'unread_user_counts', 'unread_group_counts', 'chat_upload_limits', 'user_presence_map'));
    }

    /**
     * Resolve live presence status for employees based on today's attendance & breaks:
     * - online: clocked in today, not clocked out, no active break (green)
     * - break: clocked in today, currently on an active break (yellow)
     * - clocked_out: clocked in & clocked out today (red)
     * - absent: not clocked in today (red)
     */
    protected function getUserPresenceStatuses(int $business_id, array $user_ids): array
    {
        $user_ids = array_values(array_unique(array_filter(array_map('intval', $user_ids))));
        $map = [];
        foreach ($user_ids as $uid) {
            $map[$uid] = ['status' => 'absent', 'label' => 'Absent / Offline'];
        }
        if (empty($user_ids)) {
            return $map;
        }

        $today = \Carbon\Carbon::today()->toDateString();
        $attendances = \Modules\Essentials\Entities\EssentialsAttendance::where('business_id', $business_id)
            ->whereIn('user_id', $user_ids)
            ->whereDate('clock_in_time', $today)
            ->orderBy('id', 'desc')
            ->get()
            ->unique('user_id');

        $openAttendanceIds = $attendances
            ->filter(fn ($a) => empty($a->clock_out_time))
            ->pluck('id')
            ->all();

        $onBreakAttendanceIds = [];
        if (! empty($openAttendanceIds) && \Illuminate\Support\Facades\Schema::hasTable('essentials_attendance_breaks')) {
            $onBreakAttendanceIds = \Modules\Essentials\Entities\EssentialsAttendanceBreak::where('business_id', $business_id)
                ->whereIn('essentials_attendance_id', $openAttendanceIds)
                ->whereNull('break_end')
                ->pluck('essentials_attendance_id')
                ->flip()
                ->all();
        }

        foreach ($attendances as $att) {
            $uid = (int) $att->user_id;
            if (empty($att->clock_out_time)) {
                if (isset($onBreakAttendanceIds[$att->id])) {
                    $map[$uid] = ['status' => 'break', 'label' => 'On Break / Away'];
                } else {
                    $map[$uid] = ['status' => 'online', 'label' => 'Live · Clocked In'];
                }
            } else {
                $map[$uid] = ['status' => 'clocked_out', 'label' => 'Clocked Out'];
            }
        }

        return $map;
    }

    /**
     * Parse PHP ini size strings like "40M", "512K", "2G" into bytes.
     */
    protected function parsePhpSizeToBytes($size): int
    {
        $size = trim((string) $size);
        if ($size === '' || ! preg_match('/^(\d+(?:\.\d+)?)\s*([kmgtp])?b?$/i', $size, $m)) {
            return 0;
        }
        $num = (float) $m[1];
        $unit = strtolower($m[2] ?? '');
        $mult = [
            '' => 1,
            'k' => 1024,
            'm' => 1024 * 1024,
            'g' => 1024 * 1024 * 1024,
            't' => 1024 * 1024 * 1024 * 1024,
        ];

        return (int) round($num * ($mult[$unit] ?? 1));
    }

    /**
     * Effective upload limits for Team Chat (per-file, total POST size, and file count).
     */
    protected function getUploadLimits(): array
    {
        $doc_limit = 100 * 1024 * 1024;
        $php_upload_max = $this->parsePhpSizeToBytes(ini_get('upload_max_filesize'));
        $php_post_max = $this->parsePhpSizeToBytes(ini_get('post_max_size'));
        $max_file_uploads = max(1, (int) ini_get('max_file_uploads') ?: 20);

        $effective_file_bytes = $doc_limit;
        if ($php_upload_max > 0 && $php_upload_max < $effective_file_bytes) {
            $effective_file_bytes = $php_upload_max;
        }
        $effective_post_bytes = $php_post_max > 0 ? $php_post_max : (40 * 1024 * 1024);

        return [
            'max_file_bytes' => $effective_file_bytes,
            'max_file_mb' => round($effective_file_bytes / (1024 * 1024), 1),
            'max_post_bytes' => $effective_post_bytes,
            'max_post_mb' => round($effective_post_bytes / (1024 * 1024), 1),
            'max_file_uploads' => $max_file_uploads,
        ];
    }

    /**
     * Format bytes to human-readable string (KB / MB).
     */
    protected function formatBytes(int $bytes): string
    {
        if ($bytes >= 1024 * 1024) {
            return round($bytes / (1024 * 1024), 2).' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }

    /**
     * Fetch messages for a user or group conversation.
     */
    public function fetchMessages(Request $request)
    {
        $this->ensureChatAccess();

        $business_id = (int) $request->session()->get('user.business_id');
        $auth_user_id = auth()->id();
        $type = $request->get('type', 'user');
        $target_id = (int) $request->get('target_id', 0);

        if ($target_id <= 0) {
            return response()->json(['success' => false, 'msg' => __('messages.something_went_wrong')]);
        }

        if ($type === 'user') {
            $messages = EssentialsMessageUtil::getUserConversationMessages($business_id, $auth_user_id, $target_id);
        } elseif ($type === 'group') {
            $messages = EssentialsMessageUtil::getGroupConversationMessages($business_id, $auth_user_id, $target_id);
        } else {
            return response()->json(['success' => false, 'msg' => __('messages.something_went_wrong')]);
        }

        EssentialsMessageUtil::markConversationAsRead($auth_user_id, $messages);

        // Fetch IDs of messages sent by us that are read by the recipient(s)
        $read_message_ids = [];
        if ($type === 'user') {
            $read_message_ids = EssentialsMessageRecipient::where('user_id', $target_id)
                ->where('is_read', true)
                ->whereHas('message', function ($q) use ($auth_user_id, $business_id) {
                    $q->where('business_id', $business_id)
                      ->where('user_id', $auth_user_id)
                      ->where('message_type', 'user');
                })
                ->pluck('message_id')
                ->toArray();
        } else {
            $my_messages = EssentialsMessage::where('business_id', $business_id)
                ->where('user_id', $auth_user_id)
                ->where('group_id', $target_id)
                ->with('recipients')
                ->get();
            foreach ($my_messages as $m) {
                if ($m->recipients->isNotEmpty() && $m->recipients->every('is_read', true)) {
                    $read_message_ids[] = $m->id;
                }
            }
        }

        return response()->json([
            'success' => true,
            'messages' => EssentialsMessageUtil::formatMessagesForChat($messages, $auth_user_id),
            'read_message_ids' => $read_message_ids,
        ]);
    }

    /**
     * Poll for new messages since a timestamp.
     */
    public function pollMessages(Request $request)
    {
        $this->ensureChatAccess();

        $business_id = (int) $request->session()->get('user.business_id');
        $auth_user_id = auth()->id();
        $type = $request->get('type', 'user');
        $target_id = (int) $request->get('target_id', 0);
        $since = $request->get('since');

        if ($target_id <= 0) {
            return response()->json(['success' => true, 'messages' => [], 'read_message_ids' => []]);
        }

        if ($type === 'user') {
            $messages = EssentialsMessageUtil::getUserConversationMessages($business_id, $auth_user_id, $target_id);
        } else {
            $messages = EssentialsMessageUtil::getGroupConversationMessages($business_id, $auth_user_id, $target_id);
        }

        if (! empty($since)) {
            $messages = $messages->filter(function ($message) use ($since) {
                return $message->created_at > $since;
            })->values();
        }
        EssentialsMessageUtil::markConversationAsRead($auth_user_id, $messages);

        // Fetch IDs of messages sent by us that are read by the recipient(s)
        $read_message_ids = [];
        if ($type === 'user') {
            $read_message_ids = EssentialsMessageRecipient::where('user_id', $target_id)
                ->where('is_read', true)
                ->whereHas('message', function ($q) use ($auth_user_id, $business_id) {
                    $q->where('business_id', $business_id)
                      ->where('user_id', $auth_user_id)
                      ->where('message_type', 'user');
                })
                ->pluck('message_id')
                ->toArray();
        } else {
            $my_messages = EssentialsMessage::where('business_id', $business_id)
                ->where('user_id', $auth_user_id)
                ->where('group_id', $target_id)
                ->with('recipients')
                ->get();
            foreach ($my_messages as $m) {
                if ($m->recipients->isNotEmpty() && $m->recipients->every('is_read', true)) {
                    $read_message_ids[] = $m->id;
                }
            }
        }

        return response()->json([
            'success' => true,
            'messages' => EssentialsMessageUtil::formatMessagesForChat($messages, $auth_user_id),
            'read_message_ids' => $read_message_ids,
        ]);
    }

    /**
     * Send a chat message.
     */
    public function sendMessage(Request $request)
    {
        $this->ensureChatAccess();

        if (! auth()->user()->can('essentials.create_message')) {
            return response()->json([
                'success' => false,
                'msg' => 'You do not have permission to send messages.',
            ], 403);
        }

        $limits = $this->getUploadLimits();
        $max_bytes = $limits['max_file_bytes'];
        $max_mb = $limits['max_file_mb'];
        $max_kb = (int) ceil($max_bytes / 1024);
        $max_uploads = $limits['max_file_uploads'];

        // Pre-check uploaded files so we return exact filenames & reasons instead of generic errors
        $raw_media = $request->file('media');
        $uploaded_list = [];
        if ($raw_media !== null) {
            $uploaded_list = is_array($raw_media) ? $raw_media : [$raw_media];
        }

        if (count($uploaded_list) > $max_uploads) {
            return response()->json([
                'success' => false,
                'msg' => 'Too many files attached ('.count($uploaded_list).'). Maximum '.$max_uploads.' files allowed per message.',
            ], 422);
        }

        $oversized_files = [];
        foreach ($uploaded_list as $file) {
            if (! $file) {
                continue;
            }
            $orig_name = $file->getClientOriginalName() ?: 'Attachment';
            if (! $file->isValid()) {
                $err_code = $file->getError();
                $php_upload_max = ini_get('upload_max_filesize') ?: ($max_mb.'MB');
                $reason_map = [
                    UPLOAD_ERR_INI_SIZE => '"'.$orig_name.'" exceeds the server upload limit ('.$php_upload_max.').',
                    UPLOAD_ERR_FORM_SIZE => '"'.$orig_name.'" exceeds the maximum allowed form size.',
                    UPLOAD_ERR_PARTIAL => '"'.$orig_name.'" was only partially uploaded. Please try again.',
                    UPLOAD_ERR_NO_FILE => 'No file was received for "'.$orig_name.'".',
                    UPLOAD_ERR_NO_TMP_DIR => 'Server error: missing temporary upload folder.',
                    UPLOAD_ERR_CANT_WRITE => 'Server error: failed to write "'.$orig_name.'" to disk.',
                    UPLOAD_ERR_EXTENSION => 'Upload of "'.$orig_name.'" was blocked by a server extension.',
                ];

                return response()->json([
                    'success' => false,
                    'msg' => $reason_map[$err_code] ?? ('"'.$orig_name.'" failed to upload (error code '.$err_code.').'),
                ], 422);
            }

            if ($file->getSize() > $max_bytes) {
                $oversized_files[] = $orig_name.' ('.$this->formatBytes((int) $file->getSize()).')';
            }
        }

        if (! empty($oversized_files)) {
            $shown = array_slice($oversized_files, 0, 3);
            $extra = count($oversized_files) > 3 ? ' and '.(count($oversized_files) - 3).' more' : '';

            return response()->json([
                'success' => false,
                'msg' => 'File size limit exceeded (max '.$max_mb.' MB per file): '.implode(', ', $shown).$extra.'. Please remove oversized files.',
            ], 422);
        }

        $rules = [
            'message' => 'nullable|string|max:5000',
            'type' => 'required|in:user,group',
            'target_id' => 'required|integer|min:1',
        ];
        if (is_array($raw_media)) {
            $rules['media'] = 'nullable|array|max:'.$max_uploads;
            $rules['media.*'] = 'file|max:'.$max_kb;
        } else {
            $rules['media'] = 'nullable|file|max:'.$max_kb;
        }

        $validator = \Validator::make($request->all(), $rules, [
            'message.max' => 'Message is too long (maximum 5,000 characters).',
            'media.max' => 'Too many files attached (maximum '.$max_uploads.' files per message).',
            'media.*.max' => 'One or more attached files exceed the '.$max_mb.' MB per-file limit.',
            'media.*.file' => 'One or more attachments could not be uploaded.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'msg' => implode(' ', $validator->errors()->all()),
                'errors' => $validator->errors(),
            ], 422);
        }

        $message_text = trim((string) $request->input('message', ''));
        $has_media = count($uploaded_list) > 0;
        if ($message_text === '' && ! $has_media) {
            return response()->json([
                'success' => false,
                'msg' => __('essentials::lang.type_message'),
            ], 422);
        }

        $business_id = (int) $request->session()->get('user.business_id');
        $sender_id = auth()->id();

        try {
            $message = EssentialsMessageUtil::sendChatMessage(
                $business_id,
                $sender_id,
                $message_text,
                $request->input('type'),
                (int) $request->input('target_id')
            );

            if ($has_media) {
                $prev_doc_limit = config('constants.document_size_limit');
                config(['constants.document_size_limit' => $max_bytes]);
                try {
                    Media::uploadMedia($business_id, $message, $request, 'media', false);
                } finally {
                    config(['constants.document_size_limit' => $prev_doc_limit]);
                }
                $message->load('media');
            }

            return response()->json([
                'success' => true,
                'message' => EssentialsMessageUtil::formatMessagesForChat(collect([$message]), $sender_id)[0],
            ]);
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            return response()->json([
                'success' => false,
                'msg' => 'Failed to send message: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Unread count for chat badge.
     */
    public function unreadCount(Request $request)
    {
        $this->ensureChatAccess();
        $business_id = (int) $request->session()->get('user.business_id');
        $user_id = auth()->id();

        $unread_user_counts = EssentialsMessageRecipient::where('essentials_message_recipients.user_id', $user_id)
            ->where('essentials_message_recipients.is_read', false)
            ->join('essentials_messages', 'essentials_message_recipients.message_id', '=', 'essentials_messages.id')
            ->join('users as sender', 'essentials_messages.user_id', '=', 'sender.id')
            ->where('essentials_messages.business_id', $business_id)
            ->where('essentials_messages.message_type', 'user')
            ->where('essentials_messages.user_id', '!=', $user_id)
            ->where('sender.status', 'active')
            ->whereNull('sender.deleted_at')
            ->groupBy('essentials_messages.user_id')
            ->selectRaw('essentials_messages.user_id, count(essentials_messages.id) as count')
            ->pluck('count', 'user_id')
            ->toArray();

        $unread_group_counts = EssentialsMessageRecipient::where('essentials_message_recipients.user_id', $user_id)
            ->where('essentials_message_recipients.is_read', false)
            ->join('essentials_messages', 'essentials_message_recipients.message_id', '=', 'essentials_messages.id')
            ->join('essentials_message_groups as emg', 'essentials_messages.group_id', '=', 'emg.id')
            ->where('essentials_messages.business_id', $business_id)
            ->where('emg.business_id', $business_id)
            ->where('essentials_messages.message_type', 'group')
            ->where('essentials_messages.user_id', '!=', $user_id)
            ->groupBy('essentials_messages.group_id')
            ->selectRaw('essentials_messages.group_id, count(essentials_messages.id) as count')
            ->pluck('count', 'group_id')
            ->toArray();

        $all_peer_ids = User::where('business_id', $business_id)
            ->where('id', '!=', $user_id)
            ->active()
            ->pluck('id')
            ->all();
        $presence = $this->getUserPresenceStatuses($business_id, $all_peer_ids);

        return response()->json([
            'success' => true,
            'total' => array_sum($unread_user_counts) + array_sum($unread_group_counts),
            'users' => $unread_user_counts,
            'groups' => $unread_group_counts,
            'presence' => $presence,
        ]);
    }

    /**
     * Delete a single chat message (sender or admin).
     */
    public function deleteMessage(Request $request, $id)
    {
        $this->ensureChatAccess();
        $business_id = (int) $request->session()->get('user.business_id');
        $user = auth()->user();
        $is_admin = $user->can('superadmin') || $this->moduleUtil->is_admin($user, $business_id);

        $message = \Modules\Essentials\Entities\EssentialsMessage::where('business_id', $business_id)
            ->findOrFail((int) $id);

        if ((int) $message->user_id !== (int) $user->id && ! $is_admin) {
            return response()->json([
                'success' => false,
                'msg' => 'You can only delete your own messages.',
            ], 403);
        }

        try {
            EssentialsMessageRecipient::where('message_id', $message->id)->delete();
            $message->media()->delete();
            $message->delete();

            return response()->json([
                'success' => true,
                'msg' => 'Message deleted.',
            ]);
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            return response()->json([
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ], 500);
        }
    }

    /**
     * Delete all messages in a Direct Message or Group Chat conversation.
     */
    public function deleteConversation(Request $request)
    {
        $this->ensureChatAccess();
        $request->validate([
            'type' => 'required|in:user,group',
            'target_id' => 'required|integer|min:1',
        ]);

        $business_id = (int) $request->session()->get('user.business_id');
        $user = auth()->user();
        $auth_id = (int) $user->id;
        $type = $request->input('type');
        $target_id = (int) $request->input('target_id');
        $is_admin = $user->can('superadmin') || $this->moduleUtil->is_admin($user, $business_id);

        try {
            $query = \Modules\Essentials\Entities\EssentialsMessage::where('business_id', $business_id)
                ->where('message_type', $type);

            if ($type === 'user') {
                $query->where(function ($q) use ($auth_id, $target_id) {
                    $q->where(function ($sub) use ($auth_id, $target_id) {
                        $sub->where('user_id', $auth_id)->where('recipient_user_id', $target_id);
                    })->orWhere(function ($sub) use ($auth_id, $target_id) {
                        $sub->where('user_id', $target_id)->where('recipient_user_id', $auth_id);
                    });
                });
            } else {
                if (! $is_admin) {
                    $group = \Modules\Essentials\Entities\EssentialsMessageGroup::where('business_id', $business_id)->findOrFail($target_id);
                    if ((int) ($group->created_by ?? 0) !== $auth_id) {
                        return response()->json([
                            'success' => false,
                            'msg' => 'Only Admin or the group creator can delete group chat history.',
                        ], 403);
                    }
                }
                $query->where('group_id', $target_id);
            }

            $msg_ids = $query->pluck('id')->all();
            if (! empty($msg_ids)) {
                EssentialsMessageRecipient::whereIn('message_id', $msg_ids)->delete();
                \App\Media::where('model_type', \Modules\Essentials\Entities\EssentialsMessage::class)
                    ->whereIn('model_id', $msg_ids)
                    ->delete();
                \Modules\Essentials\Entities\EssentialsMessage::whereIn('id', $msg_ids)->delete();
            }

            return response()->json([
                'success' => true,
                'deleted_count' => count($msg_ids),
                'msg' => 'Chat deleted successfully.',
            ]);
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            return response()->json([
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ], 500);
        }
    }

    /**
     * Send a Team Chat notification to the Project Lead or Department Team Lead to review/complete a task.
     */
    public function notifyTaskLead(Request $request)
    {
        $request->validate([
            'task_id' => 'required|integer|min:1',
        ]);

        $business_id = (int) $request->session()->get('user.business_id');
        $sender = auth()->user();
        $sender_id = (int) $sender->id;

        $task = \App\ProjectTask::with(['project.projectLead', 'assignedUser', 'users'])
            ->findOrFail((int) $request->input('task_id'));

        $project = $task->project;
        $recipients = collect();

        // 1. Project Lead
        if ($project && ! empty($project->projectLead)) {
            $recipients->push($project->projectLead);
        }

        // 2. Department Team Lead of the task assignee (fallback if no project lead, or if different)
        $assignee = $task->assignedUser ?: ($task->users ? $task->users->first() : null);
        if ($recipients->isEmpty() && $assignee && ! empty($assignee->essentials_department_id)) {
            $lead_desig_ids = \App\Category::where('business_id', $business_id)
                ->where('category_type', 'hrm_designation')
                ->get(['id', 'name'])
                ->filter(function ($c) {
                    return (bool) preg_match('/\b(tl|lead|manager|head|director|founder|supervisor)\b/i', (string) $c->name);
                })
                ->pluck('id')
                ->toArray();

            if (! empty($lead_desig_ids)) {
                $team_lead = \App\User::where('business_id', $business_id)
                    ->where('essentials_department_id', $assignee->essentials_department_id)
                    ->whereIn('essentials_designation_id', $lead_desig_ids)
                    ->active()
                    ->notLeft()
                    ->first();

                if ($team_lead) {
                    $recipients->push($team_lead);
                }
            }
        }

        $recipients = $recipients->unique('id')->values();
        if ($recipients->isEmpty()) {
            return response()->json([
                'success' => false,
                'msg' => 'No Project Lead or Team Lead found for this task.',
            ], 422);
        }

        $project_name = $project ? (string) ($project->project_name ?? 'Project') : 'Project';
        $task_url = action([\App\Http\Controllers\ProjectChecklistController::class, 'showTaskView'], [$task->id]);
        $message_text = "Task Completion Reminder: Please review and mark task \"{$task->task_name}\" (Project: {$project_name}) as complete.\nView Task: {$task_url}";

        $notified_names = [];
        try {
            foreach ($recipients as $recipient) {
                EssentialsMessageUtil::sendChatMessage(
                    $business_id,
                    $sender_id,
                    $message_text,
                    'user',
                    (int) $recipient->id
                );
                $full_name = trim(($recipient->surname ?? '').' '.($recipient->first_name ?? '').' '.($recipient->last_name ?? ''));
                $notified_names[] = $full_name !== '' ? $full_name : ($recipient->username ?? ('User #'.$recipient->id));
            }

            return response()->json([
                'success' => true,
                'msg' => 'Notification sent via Team Chat to '.implode(', ', $notified_names).'.',
            ]);
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            return response()->json([
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ], 500);
        }
    }

    /**
     * Send a birthday greeting directly via Team Chat to a colleague.
     */
    public function sendBirthdayWish(Request $request)
    {
        $request->validate([
            'target_id' => 'required|integer|min:1',
            'message' => 'nullable|string|max:5000',
        ]);

        $business_id = (int) ($request->session()->get('user.business_id') ?: auth()->user()->business_id);
        $sender_id = (int) auth()->id();
        $target_id = (int) $request->input('target_id');

        if ($target_id === $sender_id) {
            return response()->json([
                'success' => false,
                'msg' => 'You cannot send a birthday greeting to yourself.',
            ], 422);
        }

        $recipient = User::where('business_id', $business_id)
            ->where('id', $target_id)
            ->first();

        if (! $recipient) {
            return response()->json([
                'success' => false,
                'msg' => 'Recipient not found.',
            ], 404);
        }

        $first_name = trim((string) ($recipient->first_name ?: $recipient->user_full_name ?: 'there'));
        $greetings = [
            "🎂🥳 Happy Birthday, {$first_name}! 🎉🎈 Wishing you a wonderful day filled with joy, good health, laughter, and great success ahead! ✨🎁🌟",
            "🎉🎈 Wishing you a very Happy Birthday, {$first_name}! 🎂✨ May this year bring exciting milestones, happiness, and prosperity your way! 🥳🌟",
            "🥳🎁 Happy Birthday, {$first_name}! 🎂💐 Hope your special day is packed with smiles, celebration, and unforgettable memories! 🎉✨",
            "🌟🎂 Many happy returns of the day — Happy Birthday, {$first_name}! 🥳🎊 Wishing you endless positivity, growth, and success in the year ahead! 🎈🙌",
            "🎊🥂 Happy Birthday, {$first_name}! 🎂🎈 Thank you for being an awesome part of the team — have a fantastic celebration today! 🥳🎁✨",
        ];
        $default_greeting = $greetings[array_rand($greetings)];
        $message_text = trim((string) $request->input('message', ''));
        if ($message_text === '') {
            $message_text = $default_greeting;
        }

        try {
            EssentialsMessageUtil::sendChatMessage(
                $business_id,
                $sender_id,
                $message_text,
                'user',
                $target_id
            );

            return response()->json([
                'success' => true,
                'msg' => 'Birthday greeting sent via Team Chat!',
            ]);
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            return response()->json([
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ], 500);
        }
    }

    protected function ensureChatAccess(): void
    {
        $business_id = (int) session('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if (! EssentialsMessageUtil::userCanAccessChat()) {
            abort(403, 'Unauthorized action.');
        }
    }
}
