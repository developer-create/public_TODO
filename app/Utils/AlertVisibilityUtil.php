<?php

namespace App\Utils;

use App\ProjectTask;
use App\User;

class AlertVisibilityUtil
{
    /**
     * Determine whether a user's project/task alerts are restricted to assigned (or created) tasks.
     */
    public static function isUserRestrictedToAssignedTasks(User $user): bool
    {
        $mode = TaskScopeUtil::getTaskScopeMode($user, (int) $user->business_id);
        if (! in_array($mode, ['assigned', 'assigned_and_created'], true)) {
            return false;
        }

        return $user->can('project_checklist.view_my_assigned_tasks')
            || $user->can('project_checklist.view_my_and_created_tasks');
    }

    /**
     * Build cached task-restriction context for a user (runs DB queries only when restricted).
     */
    public static function buildRestrictionContext(User $user): array
    {
        $mode = TaskScopeUtil::getTaskScopeMode($user, (int) $user->business_id);
        $restricted = self::isUserRestrictedToAssignedTasks($user);
        $taskIds = [];
        $taskNames = [];

        if ($restricted) {
            $uid = (int) $user->id;
            $includeCreated = ($mode === 'assigned_and_created')
                && \Illuminate\Support\Facades\Schema::hasColumn('project_tasks', 'created_by');
            $myTasks = ProjectTask::where(function ($q) use ($uid, $includeCreated) {
                $q->where('user_id', $uid)
                    ->orWhereHas('users', function ($uq) use ($uid) {
                        $uq->where('users.id', $uid);
                    });
                if ($includeCreated) {
                    $q->orWhere('created_by', $uid);
                }
            })->get(['id', 'task_name']);

            $taskIds = $myTasks->pluck('id')->flip()->all();
            $taskNames = $myTasks->pluck('task_name')
                ->filter()
                ->map(function ($n) {
                    return mb_strtolower(trim((string) $n));
                })
                ->unique()
                ->values()
                ->all();
        }

        return [
            'restricted' => $restricted,
            'task_ids' => $taskIds,
            'task_names' => $taskNames,
        ];
    }

    /**
     * Check whether a single database notification should be visible in badges, toasts, and Alerts feed.
     */
    public static function isNotificationVisibleToUser($rawNotification, ?array $parsed, array $ctx): bool
    {
        $data = is_array($rawNotification->data) ? $rawNotification->data : [];
        $rawMsgHtml = $parsed['msg'] ?? ($data['msg'] ?? '');
        $plainMsg = trim(preg_replace('/\s+/', ' ', strip_tags((string) $rawMsgHtml)));
        if ($plainMsg === '') {
            return false;
        }

        if (empty($ctx['restricted'])) {
            return true;
        }

        $link = (string) ($parsed['link'] ?? ($data['link'] ?? '#'));
        $link = preg_replace('#/project-checklist/(\d+)#', '/project-checklists/$1', $link);

        $alertTaskId = (int) ($data['project_task_id'] ?? 0);
        if ($alertTaskId <= 0 && preg_match('#/project-tasks/(\d+)#', $link, $tm)) {
            $alertTaskId = (int) $tm[1];
        }

        if ($alertTaskId > 0) {
            return isset($ctx['task_ids'][$alertTaskId]);
        }

        if (preg_match('#/project-checklists/\d+#', $link)) {
            $lowPlain = mb_strtolower($plainMsg);
            foreach ($ctx['task_names'] as $tName) {
                if ($tName !== '' && mb_strpos($lowPlain, $tName) !== false) {
                    return true;
                }
            }

            return false;
        }

        return true;
    }

    /**
     * Get exact visible unread count and latest visible unread notification for badges and toasts.
     */
    public static function getVisibleUnreadSummary(User $user, ?Util $commonUtil = null): array
    {
        $commonUtil = $commonUtil ?: app(Util::class);
        $ctx = self::buildRestrictionContext($user);

        if (empty($ctx['restricted'])) {
            $unreadQuery = $user->unreadNotifications();
            $totalUnread = (clone $unreadQuery)->count();
            $latestRaw = (clone $unreadQuery)->orderBy('created_at', 'DESC')->first();
            $latest = null;
            if ($latestRaw) {
                $parsed = $commonUtil->parseNotifications(collect([$latestRaw]));
                $firstParsed = $parsed[0] ?? null;
                $latest = [
                    'id' => (string) $latestRaw->id,
                    'msg' => $firstParsed ? strip_tags((string) ($firstParsed['msg'] ?? '')) : 'You have a new notification.',
                    'link' => $firstParsed['link'] ?? '#',
                    'created_at' => $firstParsed['created_at'] ?? 'Just now',
                ];
            }

            return [
                'total_unread' => $totalUnread,
                'latest' => $latest,
            ];
        }

        $unreadRaws = $user->unreadNotifications()->orderBy('created_at', 'DESC')->get();
        if ($unreadRaws->isEmpty()) {
            return ['total_unread' => 0, 'latest' => null];
        }

        $parsedList = $commonUtil->parseNotifications($unreadRaws);
        $totalUnread = 0;
        $latest = null;

        foreach ($unreadRaws as $idx => $raw) {
            $parsed = $parsedList[$idx] ?? null;
            if (! self::isNotificationVisibleToUser($raw, $parsed, $ctx)) {
                continue;
            }
            $totalUnread++;
            if ($latest === null) {
                $latest = [
                    'id' => (string) $raw->id,
                    'msg' => $parsed ? strip_tags((string) ($parsed['msg'] ?? '')) : 'You have a new notification.',
                    'link' => $parsed['link'] ?? '#',
                    'created_at' => $parsed['created_at'] ?? 'Just now',
                ];
            }
        }

        return [
            'total_unread' => $totalUnread,
            'latest' => $latest,
        ];
    }

    /**
     * Convenience helper for sidebar badge count.
     */
    public static function countVisibleUnread(User $user, ?Util $commonUtil = null): int
    {
        return (int) (self::getVisibleUnreadSummary($user, $commonUtil)['total_unread'] ?? 0);
    }
}
