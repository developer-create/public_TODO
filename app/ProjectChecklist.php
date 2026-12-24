<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProjectChecklist extends Model
{
    use SoftDeletes;
    public const MANUAL_STATUS_OPTIONS = [
        'Complete',
        'In Progress',
        'Incomplete',
        'Not Started Yet',
        'Overdue',
        'On Hold',
        'Cancelled',
    ];

    public const PRIORITY_OPTIONS = [
        'urgent' => 'Urgent',
        'high' => 'High',
        'medium' => 'Medium',
        'low' => 'Low',
    ];

    /**
     * Normalize project priority value to a canonical lowercase key.
     */
    public static function sanitizePriority($value): string
    {
        $key = strtolower(trim((string) $value));

        return array_key_exists($key, self::PRIORITY_OPTIONS) ? $key : 'medium';
    }

    /**
     * Return label, Bootstrap badge class, and hex color for a project's priority.
     */
    public static function priorityMeta($value): array
    {
        $key = self::sanitizePriority($value);
        $map = [
            'urgent' => ['key' => 'urgent', 'label' => 'Urgent', 'badge' => 'label-danger', 'color' => '#d9534f'],
            'high' => ['key' => 'high', 'label' => 'High', 'badge' => 'label-warning', 'color' => '#f39c12'],
            'medium' => ['key' => 'medium', 'label' => 'Medium', 'badge' => 'label-info', 'color' => '#00c0ef'],
            'low' => ['key' => 'low', 'label' => 'Low', 'badge' => 'label-success', 'color' => '#00a65a'],
        ];

        return $map[$key];
    }

    /**
     * Render standardized HTML priority badge for tables and views.
     */
    public static function renderPriorityBadge($value): string
    {
        $meta = self::priorityMeta($value);

        return '<span class="label ' . $meta['badge'] . '">' . e(__($meta['label'])) . '</span>';
    }

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = ['id'];

    protected $appends = ['project_code'];

    public function getProjectCodeAttribute()
    {
        return 'AP'.str_pad((string) ($this->id ?? 0), 3, '0', STR_PAD_LEFT);
    }

    /**
     * Get the tasks associated with the project.
     */
    public function tasks()
    {
        return $this->hasMany(\App\ProjectTask::class);
    }

    /**
     * Get the business that owns the project.
     */
    public function business()
    {
        return $this->belongsTo(\App\Business::class);
    }

    /**
     * Get the user who created the project.
     */
    public function createdBy()
    {
        return $this->belongsTo(\App\User::class, 'created_by');
    }

    /**
     * Get the user who updated the project.
     */
    public function updatedBy()
    {
        return $this->belongsTo(\App\User::class, 'updated_by');
    }

    /**
     * The users assigned to the project.
     */
    public function users()
    {
        return $this->belongsToMany(\App\User::class, 'project_checklist_user');
    }

    /**
     * Users who can view and track the project and its tasks.
     */
    public function observers()
    {
        return $this->belongsToMany(\App\User::class, 'project_checklist_observer');
    }

    /**
     * Check whether the given user is an observer on this project.
     */
    public function isObserver(int $userId): bool
    {
        if ($this->relationLoaded('observers')) {
            return $this->observers->contains('id', $userId);
        }

        return $this->observers()->where('users.id', $userId)->exists();
    }

    /**
     * Projects visible to a user (creator, lead, assigned, observer, task assignee, or linked ToDo member).
     */
    public function scopeVisibleToUser($query, $userId)
    {
        $userId = (int) $userId;

        return $query->where(function ($q) use ($userId) {
            $q->where('created_by', $userId)
                ->orWhere('project_lead_id', $userId)
                ->orWhereHas('users', function ($uq) use ($userId) {
                    $uq->where('users.id', $userId);
                })
                ->orWhereHas('observers', function ($oq) use ($userId) {
                    $oq->where('users.id', $userId);
                })
                ->orWhereHas('tasks', function ($tq) use ($userId) {
                    $tq->where('project_tasks.user_id', $userId)
                        ->orWhereHas('users', function ($tuq) use ($userId) {
                            $tuq->where('users.id', $userId);
                        });
                })
                ->orWhereIn('project_checklists.id', function ($sub) use ($userId) {
                    $sub->select('essentials_to_dos.project_checklist_id')
                        ->from('essentials_to_dos')
                        ->whereNotNull('essentials_to_dos.project_checklist_id')
                        ->where(function ($todoQ) use ($userId) {
                            $todoQ->where('essentials_to_dos.created_by', $userId)
                                ->orWhereIn('essentials_to_dos.id', function ($tuSub) use ($userId) {
                                    $tuSub->select('todo_id')
                                        ->from('essentials_todos_users')
                                        ->where('user_id', $userId);
                                });
                        });
                });
        });
    }

    /**
     * Projects where the user is assigned or listed as an observer.
     */
    public function scopeWhereUserIsAssignedOrObserver($query, $userId)
    {
        $userId = (int) $userId;

        return $query->where(function ($q) use ($userId) {
            $q->whereHas('users', function ($uq) use ($userId) {
                $uq->where('users.id', $userId);
            })->orWhereHas('observers', function ($oq) use ($userId) {
                $oq->where('users.id', $userId);
            });
        });
    }

    /**
     * Whether the given user can view this project.
     */
    public function isVisibleToUser($userId): bool
    {
        $userId = (int) $userId;

        if ($userId <= 0) {
            return false;
        }

        if ((int) $this->created_by === $userId || (int) $this->project_lead_id === $userId) {
            return true;
        }

        if ($this->relationLoaded('users') && $this->users->contains('id', $userId)) {
            return true;
        }

        if ($this->relationLoaded('observers') && $this->observers->contains('id', $userId)) {
            return true;
        }

        if ($this->users()->where('users.id', $userId)->exists()
            || $this->observers()->where('users.id', $userId)->exists()) {
            return true;
        }

        if ($this->tasks()->where(function ($tq) use ($userId) {
            $tq->where('project_tasks.user_id', $userId)
                ->orWhereHas('users', function ($tuq) use ($userId) {
                    $tuq->where('users.id', $userId);
                });
        })->exists()) {
            return true;
        }

        return \DB::table('essentials_to_dos')
            ->where('project_checklist_id', $this->id)
            ->where(function ($todoQ) use ($userId) {
                $todoQ->where('created_by', $userId)
                    ->orWhereIn('id', function ($tuSub) use ($userId) {
                        $tuSub->select('todo_id')
                            ->from('essentials_todos_users')
                            ->where('user_id', $userId);
                    });
            })
            ->exists();
    }

    /**
     * Get the project lead user.
     */
    public function projectLead()
    {
        return $this->belongsTo(\App\User::class, 'project_lead_id');
    }

    /**
     * Tags attached to the project.
     */
    public function tags()
    {
        return $this->belongsToMany(\App\ProjectTaskTag::class, 'project_checklist_tag_pivot', 'project_checklist_id', 'project_task_tag_id');
    }

    /**
     * Return user IDs actively involved in this project/task.
     * When a specific task is supplied, project members restricted to "my assigned tasks"
     * are only included if they are actually assigned to that task.
     */
    public function getInvolvedUserIds(?\App\ProjectTask $task = null): array
    {
        $projectMemberIds = array_values(array_unique(array_filter(array_map('intval', array_merge(
            [(int) $this->project_lead_id],
            $this->users()->pluck('users.id')->toArray(),
            $this->observers()->pluck('users.id')->toArray()
        )))));

        if (! $task) {
            return $projectMemberIds;
        }

        $taskAssigneeIds = array_values(array_unique(array_filter(array_map('intval', array_merge(
            [(int) $task->user_id],
            $task->users()->pluck('users.id')->toArray()
        )))));

        $extraMemberIds = array_values(array_diff($projectMemberIds, $taskAssigneeIds));
        if (! empty($extraMemberIds)) {
            $taskCreatorId = (int) ($task->created_by ?? 0);
            $extraUsers = \App\User::whereIn('id', $extraMemberIds)->get();
            $filteredExtraIds = [];
            foreach ($extraUsers as $member) {
                if (! \App\Utils\AlertVisibilityUtil::isUserRestrictedToAssignedTasks($member)) {
                    $filteredExtraIds[] = (int) $member->id;
                } elseif ($taskCreatorId > 0 && $taskCreatorId === (int) $member->id && $member->can('project_checklist.view_my_and_created_tasks')) {
                    $filteredExtraIds[] = (int) $member->id;
                }
            }
            $projectMemberIds = array_values(array_unique(array_merge($taskAssigneeIds, $filteredExtraIds)));
        } else {
            $projectMemberIds = $taskAssigneeIds;
        }

        return $projectMemberIds;
    }

    /**
     * Automatically sync project status based on its tasks:
     * - If project has >= 1 task and ALL tasks are completed (status = 1) => mark project as 'Complete'.
     * - If project was 'Complete' and a new/incomplete task exists (or a task is added) => mark project as 'In Progress'.
     */
    public static function syncProjectStatusById($projectId, bool $taskJustAdded = false): void
    {
        $projectId = (int) $projectId;
        if ($projectId <= 0) {
            return;
        }

        $project = static::find($projectId);
        if (! $project) {
            return;
        }

        $currentManual = trim((string) ($project->manual_status ?? ''));
        if ($currentManual === 'Cancelled') {
            return;
        }

        $totalTasks = $project->tasks()->count();
        if ($totalTasks === 0) {
            return;
        }

        $completedTasks = $project->tasks()->where('status', 1)->count();

        if ($completedTasks === $totalTasks) {
            if ($currentManual !== 'Complete') {
                $project->manual_status = 'Complete';
                $project->save();
                $recipientIds = $project->getInvolvedUserIds();
                $actorName = auth()->check()
                    ? trim((string) (auth()->user()->user_full_name ?: trim((auth()->user()->first_name ?? '') . ' ' . (auth()->user()->last_name ?? ''))))
                    : '';
                $byLabel = $actorName !== '' ? ' by ' . e($actorName) : '';
                \App\Notifications\PortalActivityNotification::sendToUsers(
                    $recipientIds,
                    '<strong>Project Completed' . $byLabel . ':</strong> All tasks in <em>' . e($project->project_name) . '</em> are complete!',
                    url('/project-checklists/' . $project->id),
                    'fas fa-check-circle bg-green',
                    'project',
                    auth()->id()
                );
            }
            return;
        }

        // There is at least one incomplete task
        if ($currentManual === 'Complete' || ($taskJustAdded && in_array($currentManual, ['Complete', 'Not Started Yet', 'Incomplete', ''], true))) {
            $wasComplete = ($currentManual === 'Complete');
            $project->manual_status = 'In Progress';
            $project->save();
            if ($wasComplete) {
                $recipientIds = $project->getInvolvedUserIds();
                $actorName = auth()->check()
                    ? trim((string) (auth()->user()->user_full_name ?: trim((auth()->user()->first_name ?? '') . ' ' . (auth()->user()->last_name ?? ''))))
                    : '';
                $byLabel = $actorName !== '' ? ' by ' . e($actorName) : '';
                \App\Notifications\PortalActivityNotification::sendToUsers(
                    $recipientIds,
                    '<strong>Project Reopened' . $byLabel . ':</strong> <em>' . e($project->project_name) . '</em> moved back to In Progress.',
                    url('/project-checklists/' . $project->id),
                    'fas fa-tasks bg-yellow',
                    'project',
                    auth()->id()
                );
            }
        }
    }

    /**
     * Calculate project status from task progress.
     */
    public function calculateStatusFromTasks(): array
    {
        $this->loadMissing('tasks');
        $total_tasks = $this->tasks->count();
        $completed_tasks = 0;
        $progress = 0;

        if ($total_tasks > 0) {
            $completed_tasks = $this->tasks->where('status', 1)->count();
            $progress = (int) round(($completed_tasks / $total_tasks) * 100);
        }

        $status = 'Incomplete';
        $badge_color = 'danger';

        if ($total_tasks > 0 && $completed_tasks === $total_tasks) {
            $status = 'Complete';
            $badge_color = 'success';
            $progress = 100;
        } elseif ($total_tasks > 0 && $completed_tasks > 0) {
            $status = 'In Progress';
            $badge_color = 'warning';
        } elseif ($total_tasks === 0) {
            $status = 'Not Started Yet';
            $badge_color = 'danger';
        }

        $end_date = $this->end_date ? \Carbon\Carbon::parse($this->end_date) : null;
        if ($end_date && $end_date->isPast() && $progress < 100) {
            $status = 'Overdue';
            $badge_color = 'danger';
        }

        return [
            'old_status' => $status,
            'old_badge_color' => $badge_color,
            'extra_status' => null,
            'extra_badge_color' => $badge_color,
            'status' => $status,
            'badge_color' => $badge_color,
            'progress' => $progress,
            'is_manual' => false,
        ];
    }

    /**
     * Get project status (manual selection takes priority over task progress).
     */
    public function getProjectStatus()
    {
        $manual_status = trim((string) ($this->manual_status ?? ''));
        $calculated = $this->calculateStatusFromTasks();

        $badge_color_map = [
            'Complete' => 'success',
            'In Progress' => 'warning',
            'Incomplete' => 'danger',
            'Not Started Yet' => 'danger',
            'Overdue' => 'danger',
            'On Hold' => 'danger',
            'Cancelled' => 'danger',
        ];

        if ($manual_status !== '' && in_array($manual_status, self::MANUAL_STATUS_OPTIONS, true)) {
            // Auto-resolve stale manual statuses when task progress is 100% or newly reopened
            if (($calculated['progress'] ?? 0) >= 100 && ! in_array($manual_status, ['Cancelled', 'On Hold'], true)) {
                $manual_status = 'Complete';
            } elseif ($manual_status === 'Complete' && ($calculated['progress'] ?? 0) < 100) {
                $manual_status = 'In Progress';
            }

            $manual_badge = $badge_color_map[$manual_status] ?? 'primary';

            return [
                'old_status' => $manual_status,
                'old_badge_color' => $manual_badge,
                'extra_status' => null,
                'extra_badge_color' => $manual_badge,
                'status' => $manual_status,
                'badge_color' => $manual_badge,
                'progress' => $calculated['progress'] ?? 0,
                'is_manual' => true,
            ];
        }

        return $calculated;
    }

    /**
     * Scope or helper to get projects list for dropdowns.
     *
     * @param int|null $business_id
     * @param bool $prepend_none
     * @return \Illuminate\Support\Collection|array
     */
    public static function forDropdown($business_id = null, $prepend_none = false)
    {
        $query = static::query();

        if (!empty($business_id)) {
            $query->where('business_id', $business_id);
        }

        $projects = $query->orderBy('project_name', 'asc')
            ->pluck('project_name', 'id');

        if ($prepend_none) {
            return ['' => __('messages.please_select')] + $projects->toArray();
        }

        return $projects;
    }
}