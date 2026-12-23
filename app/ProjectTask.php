<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Modules\Essentials\Entities\ToDo;

class ProjectTask extends Model
{
    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = ['id'];
    protected $casts = [
        'task_template_fields' => 'array',
    ];

    protected $appends = ['task_code'];

    public function getTaskCodeAttribute()
    {
        return 'AT'.str_pad((string) ($this->id ?? 0), 3, '0', STR_PAD_LEFT);
    }

    /**
     * Flag to prevent infinite sync loops
     */
    protected static $syncing = false;

    /**
     * Get the project that owns the task.
     */
    public function project()
    {
        return $this->belongsTo(\App\ProjectChecklist::class, 'project_checklist_id');
    }

    /**
     * Get the comments for the task.
     */
    public function comments()
    {
        return $this->hasMany(\App\ProjectTaskComment::class, 'project_task_id');
    }

    /**
     * Ticket / error reports linked to this task.
     */
    public function tickets()
    {
        return $this->hasMany(\App\ProjectTaskTicket::class, 'project_task_id')->orderBy('issue_at', 'desc');
    }

    /**
     * Get the users assigned to the task.
     */
    public function users()
    {
        return $this->belongsToMany(\App\User::class, 'project_task_user', 'project_task_id', 'user_id');
    }

    /**
     * Get the user assigned to the task (Legacy - returns first user from many-to-many).
     */
    public function assignedUser()
    {
        return $this->belongsTo(\App\User::class, 'user_id');
    }

    /**
     * Get the user who created the task.
     */
    public function createdBy()
    {
        return $this->belongsTo(\App\User::class, 'created_by');
    }

    /**
     * Get the todo that this task is linked to.
     */
    public function todo()
    {
        return $this->belongsTo(\Modules\Essentials\Entities\ToDo::class, 'todo_id');
    }

    /**
     * Get the tags for the task.
     */
    public function tags()
    {
        return $this->belongsToMany(\App\ProjectTaskTag::class, 'project_task_tag_pivot', 'project_task_id', 'project_task_tag_id');
    }

    /**
     * Per-task checklist rows (text + completed checkbox).
     */
    public function checklistItems()
    {
        return $this->hasMany(\App\ProjectTaskChecklistItem::class, 'project_task_id')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Workflow status change history for timing reports.
     */
    public function statusLogs()
    {
        return $this->hasMany(\App\ProjectTaskStatusLog::class, 'project_task_id')->orderBy('changed_at')->orderBy('id');
    }

    /**
     * Boot method to handle model events
     */
    protected static function boot()
    {
        parent::boot();

        // Keep status (0/1) and task_status_text synchronized so 100% completed tasks never stay in In Progress
        static::saving(function ($projectTask) {
            if (\Illuminate\Support\Facades\Schema::hasColumn('project_tasks', 'task_status_text')) {
                $textStatus = strtolower(trim((string) ($projectTask->task_status_text ?? '')));
                if ((int) ($projectTask->status ?? 0) === 1 && $textStatus !== 'complete') {
                    $projectTask->task_status_text = 'complete';
                } elseif ($textStatus === 'complete' && (int) ($projectTask->status ?? 0) !== 1) {
                    $projectTask->status = 1;
                }
            }
        });

        // ProjectTask is the single source of truth; do not create duplicate ToDo entries.
        static::created(function ($projectTask) {
            if ($projectTask->project_checklist_id) {
                \App\ProjectChecklist::syncProjectStatusById($projectTask->project_checklist_id, true);
                $proj = \App\ProjectChecklist::find($projectTask->project_checklist_id);
                if ($proj) {
                    $actorName = auth()->check()
                        ? trim((string) (auth()->user()->user_full_name ?: trim((auth()->user()->first_name ?? '') . ' ' . (auth()->user()->last_name ?? ''))))
                        : '';
                    $byLabel = $actorName !== '' ? ' by ' . e($actorName) : '';
                    $targets = $proj->getInvolvedUserIds($projectTask);
                    \App\Notifications\PortalActivityNotification::sendToUsers(
                        $targets,
                        '<strong>New Task' . $byLabel . ':</strong> ' . e($projectTask->task_name) . ' in <em>' . e($proj->project_name) . '</em>.',
                        url('/project-checklists/' . $proj->id),
                        'fas fa-plus-circle bg-blue',
                        'task',
                        auth()->id(),
                        ['project_task_id' => (int) $projectTask->id]
                    );
                }
            }
        });

        // When a project task is updated, sync parent project status (no ToDo duplication).
        static::updated(function ($projectTask) {
            if ($projectTask->project_checklist_id && ($projectTask->wasChanged('status') || $projectTask->wasChanged('project_checklist_id'))) {
                \App\ProjectChecklist::syncProjectStatusById($projectTask->project_checklist_id, false);
                if ($projectTask->wasChanged('status')) {
                    $proj = \App\ProjectChecklist::find($projectTask->project_checklist_id);
                    if ($proj) {
                        $statusWord = $projectTask->status ? 'completed' : 'reopened';
                        $actorName = auth()->check()
                            ? trim((string) (auth()->user()->user_full_name ?: trim((auth()->user()->first_name ?? '') . ' ' . (auth()->user()->last_name ?? ''))))
                            : '';
                        $byLabel = $actorName !== '' ? ' by ' . e($actorName) : '';
                        $targets = $proj->getInvolvedUserIds($projectTask);
                        \App\Notifications\PortalActivityNotification::sendToUsers(
                            $targets,
                            '<strong>Task ' . ucfirst($statusWord) . $byLabel . ':</strong> ' . e($projectTask->task_name) . ' in <em>' . e($proj->project_name) . '</em>.',
                            url('/project-checklists/' . $proj->id),
                            $projectTask->status ? 'fas fa-check bg-green' : 'fas fa-undo bg-yellow',
                            'task',
                            auth()->id(),
                            ['project_task_id' => (int) $projectTask->id]
                        );
                    }
                }
            }
            if ($projectTask->wasChanged('project_checklist_id')) {
                $oldProjectId = $projectTask->getOriginal('project_checklist_id');
                if ($oldProjectId) {
                    \App\ProjectChecklist::syncProjectStatusById($oldProjectId, false);
                }
            }
        });

        // When a project task is deleted, clean up any legacy linked todo and re-evaluate parent project status
        static::deleted(function ($projectTask) {
            if (! empty($projectTask->todo_id)) {
                ToDo::withoutEvents(function () use ($projectTask) {
                    ToDo::where('id', $projectTask->todo_id)->delete();
                });
            }
            if ($projectTask->project_checklist_id) {
                \App\ProjectChecklist::syncProjectStatusById($projectTask->project_checklist_id, false);
            }
        });
    }

    /**
     * Sync project task to todo
     */
    public function syncToTodo()
    {
        if (!$this->todo || static::$syncing) {
            return;
        }

        static::$syncing = true;

        // Map project task status to todo status
        if ($this->status) {
            $todoStatus = 'Completed';
        } elseif ($this->review_status === 'in_review') {
            $todoStatus = 'In review';
        } elseif ($this->review_status === 'inprogress' || ($this->task_status_text ?? '') === 'inprogress') {
            $todoStatus = 'In progress';
        } else {
            $todoStatus = 'Incomplete';
        }

        // Only update if status changed to avoid infinite loops
        $todoData = [];
        
        if ($this->todo->status !== $todoStatus) {
            $todoData['status'] = $todoStatus;
        }
        
        if ($this->todo->task !== $this->task_name) {
            $todoData['task'] = $this->task_name;
        }
        
        if ($this->todo->description !== $this->remark) {
            $todoData['description'] = $this->remark;
        }

        if (! empty($this->kra_kpi_id) && (int) ($this->todo->kra_kpi_id ?? 0) !== (int) $this->kra_kpi_id) {
            $todoData['kra_kpi_id'] = (int) $this->kra_kpi_id;
        } elseif (empty($this->kra_kpi_id) && ! empty($this->todo->kra_kpi_id)) {
            $todoData['kra_kpi_id'] = null;
        }

        if ($this->priority && $this->todo->priority !== $this->priority) {
            $todoData['priority'] = $this->priority;
        }

        if (\Illuminate\Support\Facades\Schema::hasColumn('project_tasks', 'task_category')
            && \Illuminate\Support\Facades\Schema::hasColumn('essentials_to_dos', 'task_category')
            && $this->todo->task_category !== $this->task_category) {
            $todoData['task_category'] = $this->task_category;
        }

        if ((int) ($this->todo->project_checklist_id ?? 0) !== (int) ($this->project_checklist_id ?? 0)) {
            $todoData['project_checklist_id'] = $this->project_checklist_id ?: null;
        }
        
        if ($this->start_date) {
            $startDate = date('Y-m-d H:i:s', strtotime($this->start_date));
            if ($this->todo->date !== $startDate) {
                $todoData['date'] = $startDate;
            }
        }
        
        if ($this->end_date) {
            $endDate = date('Y-m-d', strtotime($this->end_date));
            if ($this->todo->end_date !== $endDate) {
                $todoData['end_date'] = $endDate;
            }
        }

        if (\Illuminate\Support\Facades\Schema::hasColumn('project_tasks', 'due_date')
            && \Illuminate\Support\Facades\Schema::hasColumn('essentials_to_dos', 'due_date')) {
            $dueDate = ! empty($this->due_date) ? date('Y-m-d', strtotime($this->due_date)) : null;
            $todoDueDate = ! empty($this->todo->due_date) ? date('Y-m-d', strtotime($this->todo->due_date)) : null;
            if ($todoDueDate !== $dueDate) {
                $todoData['due_date'] = $dueDate;
            }
        }

        try {
            // Only update if there are actual changes
            if (!empty($todoData)) {
                $this->todo->update($todoData);
            }
        } catch (\Throwable $e) {
            \Log::error('ProjectTask syncToTodo failed', [
                'project_task_id' => $this->id,
                'todo_id' => $this->todo_id,
                'message' => $e->getMessage(),
            ]);
        } finally {
            static::$syncing = false;
        }
    }

    /**
     * Create a Todo from this Project Task
     */
    public function createTodoFromTask()
    {
        if (static::$syncing || $this->todo_id) {
            return; // Already has a todo or in sync loop
        }
        
        static::$syncing = true;
        
        try {
            $todoPayload = [
                'business_id' => $this->project->business_id,
                'task' => $this->task_name,
                'description' => $this->remark,
                'status' => $this->status ? 'Completed' : 'Incomplete',
                'priority' => $this->priority ?? 'medium',
                'date' => $this->start_date,
                'end_date' => $this->end_date,
                'kra_kpi_id' => $this->kra_kpi_id ?? null,
                // Keep null during create to prevent ToDo::created hook from creating
                // a duplicate project_task before this task is linked via todo_id.
                'project_checklist_id' => null,
                'created_by' => auth()->user()->id ?? $this->project->created_by,
            ];
            if (\Illuminate\Support\Facades\Schema::hasColumn('essentials_to_dos', 'task_category')) {
                $todoPayload['task_category'] = $this->task_category ?? null;
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn('essentials_to_dos', 'due_date')) {
                $todoPayload['due_date'] = ! empty($this->due_date) ? date('Y-m-d', strtotime($this->due_date)) : null;
            }
            $todo = ToDo::create($todoPayload);
            
            // Link back to this project task
            $this->todo_id = $todo->id;
            $this->saveQuietly(); // Use saveQuietly to avoid triggering updated event

            // Now safely attach todo back to project without firing sync hooks.
            $todo->project_checklist_id = $this->project_checklist_id;
            $todo->saveQuietly();
            
            // Assign users if present
            $taskUserIds = $this->users()->pluck('users.id')->toArray();
            if (empty($taskUserIds) && $this->user_id) {
                $taskUserIds = [$this->user_id];
            }
            if (!empty($taskUserIds)) {
                $todo->users()->sync($taskUserIds);
            }
        } catch (\Throwable $e) {
            \Log::error('ProjectTask createTodoFromTask failed', [
                'project_task_id' => $this->id,
                'message' => $e->getMessage(),
            ]);
        } finally {
            static::$syncing = false;
        }
    }
}