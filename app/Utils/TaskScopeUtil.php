<?php

namespace App\Utils;

use App\ProjectTask;
use App\User;

class TaskScopeUtil
{
    /**
     * Determine whether user has full admin task visibility in the business.
     */
    public static function isAdminTaskUser(User $user, ?int $businessId = null): bool
    {
        $bid = (int) ($businessId ?: $user->business_id);

        return $user->can('superadmin')
            || $user->hasRole('Admin#' . $bid)
            || $user->roles()->where('name', 'like', 'Admin#%')->exists();
    }

    /**
     * Whether user can view/use table export buttons.
     */
    public static function canExportTasks(User $user, ?int $businessId = null): bool
    {
        return self::isAdminTaskUser($user, $businessId)
            || $user->can('view_export_buttons');
    }

    /**
     * Resolve effective task visibility scope for a user from Role Permissions:
     * 'all' | 'assigned' | 'assigned_and_created' | 'location' | 'project'
     */
    public static function getTaskScopeMode(User $user, ?int $businessId = null): string
    {
        if (self::isAdminTaskUser($user, $businessId) || $user->can('project_checklist.view_all')) {
            return 'all';
        }

        // Widest granted scope checkbox takes precedence so broader permissions are never blocked by narrower ones.
        if ($user->can('project_checklist.view_location_project_tasks')) {
            return 'location';
        }

        if ($user->can('project_checklist.view_my_project_tasks')) {
            return 'project';
        }

        if ($user->can('project_checklist.view_my_and_created_tasks')) {
            return 'assigned_and_created';
        }

        if ($user->can('project_checklist.view_my_assigned_tasks')) {
            return 'assigned';
        }

        if ((int) ($user->roleId ?? 0) === 14) {
            return $user->can('access_all_locations') ? 'all' : 'location';
        }

        // Default least-privilege for non-admin roles without explicit wider scope permission.
        return 'assigned';
    }

    /**
     * Apply role-permission task visibility scope to a ProjectTask query.
     */
    public static function applyTaskScope($query, User $user, int $businessId, string $taskTable = 'project_tasks'): void
    {
        $mode = self::getTaskScopeMode($user, $businessId);
        if ($mode === 'all') {
            return;
        }

        $uid = (int) $user->id;

        if ($mode === 'location') {
            $permittedLocations = $user->permitted_locations($businessId);
            if ($permittedLocations === 'all') {
                return;
            }

            $locationIds = is_array($permittedLocations) ? array_values(array_filter(array_map('intval', $permittedLocations))) : [];
            if (empty($locationIds) && ! empty($user->location_id)) {
                $locationIds = [(int) $user->location_id];
            }

            if (! empty($locationIds)) {
                $query->where(function ($q) use ($locationIds, $uid, $taskTable) {
                    $q->where("{$taskTable}.user_id", $uid)
                        ->orWhereHas('users', function ($uq) use ($uid, $locationIds) {
                            $uq->where('users.id', $uid)
                                ->orWhereIn('users.location_id', $locationIds);
                        })
                        ->orWhereHas('assignedUser', function ($aq) use ($locationIds) {
                            $aq->whereIn('users.location_id', $locationIds);
                        })
                        ->orWhereHas('project', function ($pq) use ($locationIds) {
                            $pq->whereIn('created_by', function ($sub) use ($locationIds) {
                                $sub->select('id')->from('users')->whereIn('location_id', $locationIds);
                            })->orWhereHas('users', function ($puq) use ($locationIds) {
                                $puq->whereIn('users.location_id', $locationIds);
                            });
                        });
                });

                return;
            }
        }

        if ($mode === 'project') {
            $hasCreatedBy = \Illuminate\Support\Facades\Schema::hasColumn($taskTable, 'created_by');
            $query->where(function ($q) use ($uid, $taskTable, $hasCreatedBy) {
                $q->where("{$taskTable}.user_id", $uid)
                    ->orWhereHas('users', function ($uq) use ($uid) {
                        $uq->where('users.id', $uid);
                    })
                    ->orWhereHas('project', function ($pq) use ($uid) {
                        $pq->where('project_checklists.created_by', $uid)
                            ->orWhere('project_checklists.project_lead_id', $uid)
                            ->orWhereHas('users', function ($puq) use ($uid) {
                                $puq->where('users.id', $uid);
                            })
                            ->orWhereHas('observers', function ($poq) use ($uid) {
                                $poq->where('users.id', $uid);
                            });
                    });
                if ($hasCreatedBy) {
                    $q->orWhere("{$taskTable}.created_by", $uid);
                }
            });

            return;
        }

        if ($mode === 'assigned_and_created') {
            $hasCreatedBy = \Illuminate\Support\Facades\Schema::hasColumn($taskTable, 'created_by');
            $query->where(function ($q) use ($uid, $taskTable, $hasCreatedBy) {
                $q->where("{$taskTable}.user_id", $uid)
                    ->orWhereHas('users', function ($uq) use ($uid) {
                        $uq->where('users.id', $uid);
                    });
                if ($hasCreatedBy) {
                    $q->orWhere("{$taskTable}.created_by", $uid);
                }
            });

            return;
        }

        // 'assigned' mode: strictly tasks where this user is primary assignee or in project_task_user pivot
        $query->where(function ($q) use ($uid, $taskTable) {
            $q->where("{$taskTable}.user_id", $uid)
                ->orWhereHas('users', function ($uq) use ($uid) {
                    $uq->where('users.id', $uid);
                });
        });
    }

    /**
     * Check whether a specific ProjectTask is within the user's role visibility scope.
     */
    public static function canUserAccessTask(ProjectTask $task, User $user, int $businessId): bool
    {
        if (! $task->project || (int) $task->project->business_id !== $businessId) {
            return false;
        }

        $mode = self::getTaskScopeMode($user, $businessId);
        if ($mode === 'all') {
            return true;
        }

        $uid = (int) $user->id;
        $isTaskAssignee = (int) ($task->user_id ?? 0) === $uid
            || ($task->relationLoaded('users') ? $task->users->contains('id', $uid) : $task->users()->where('users.id', $uid)->exists());

        if ($isTaskAssignee) {
            return true;
        }

        if ($mode === 'assigned') {
            return false;
        }

        if ($mode === 'assigned_and_created') {
            return \Illuminate\Support\Facades\Schema::hasColumn('project_tasks', 'created_by')
                && (int) ($task->created_by ?? 0) === $uid;
        }

        $project = $task->project;

        if ($mode === 'location') {
            $permittedLocations = $user->permitted_locations($businessId);
            if ($permittedLocations === 'all') {
                return true;
            }
            $locationIds = is_array($permittedLocations) ? array_values(array_filter(array_map('intval', $permittedLocations))) : [];
            if (empty($locationIds) && ! empty($user->location_id)) {
                $locationIds = [(int) $user->location_id];
            }
            if (empty($locationIds)) {
                return false;
            }

            $assigneeLoc = $task->assignedUser ? (int) ($task->assignedUser->location_id ?? 0) : 0;
            if ($assigneeLoc > 0 && in_array($assigneeLoc, $locationIds, true)) {
                return true;
            }

            if ($task->users()->whereIn('users.location_id', $locationIds)->exists()) {
                return true;
            }

            if ($project && User::where('id', (int) $project->created_by)->whereIn('location_id', $locationIds)->exists()) {
                return true;
            }

            if ($project && $project->users()->whereIn('users.location_id', $locationIds)->exists()) {
                return true;
            }

            return false;
        }

        // 'project' mode
        if (! $project) {
            return false;
        }

        return (int) ($project->created_by ?? 0) === $uid
            || (int) ($project->project_lead_id ?? 0) === $uid
            || $project->users()->where('users.id', $uid)->exists()
            || $project->observers()->where('users.id', $uid)->exists();
    }
}
