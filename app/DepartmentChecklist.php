<?php

namespace App;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Models\Role;

class DepartmentChecklist extends Model
{
    use SoftDeletes;

    protected $table = 'department_checklists';

    protected $guarded = ['id'];

    protected $casts = [
        'due_date' => 'date',
        'last_reminded_on' => 'date',
        'approved_at' => 'datetime',
        'completed_at' => 'datetime',
        'proof_files' => 'array',
        'headcount_or_count' => 'float',
        'amount' => 'float',
    ];

    public const DEPARTMENTS = ['HR', 'Admin', 'Operations'];

    public const FREQUENCIES = ['Daily', 'Weekly', 'Monthly', 'As needed'];

    public const PRIORITIES = ['High', 'Medium', 'Low'];

    public const STATUSES = ['Pending', 'In progress', 'Done'];

    public const APPROVAL_STATUSES = ['Pending', 'Approved', 'Rejected'];

    public const DEFAULT_ASSIGNEE_ROLES = [
        'HR Executive',
        'HR Manager',
        'Accounts',
        'Admin',
        'Team Leader',
        'IT Team',
    ];

    public const DEFAULT_APPROVER_ROLES = [
        'Director',
        'Admin',
        'HR Manager',
        'Team Leader',
    ];

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function assignedUsers()
    {
        return $this->belongsToMany(User::class, 'department_checklist_users', 'department_checklist_id', 'user_id')
            ->withTimestamps();
    }

    public function approverUser()
    {
        return $this->belongsTo(User::class, 'approver_user_id');
    }

    public function approvedByUser()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function completedByUser()
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function createdByUser()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignedRole()
    {
        return $this->belongsTo(Role::class, 'assigned_role_id');
    }

    public function logs()
    {
        return $this->hasMany(DepartmentChecklistLog::class, 'department_checklist_id')->orderByDesc('created_at')->orderByDesc('id');
    }

    public static function departmentMeta(string $department): array
    {
        switch ($department) {
            case 'HR':
                return ['label' => 'HR', 'bg' => '#FFD9D2E9', 'accent' => '#7C3AED', 'prefix' => 'HR'];
            case 'Admin':
                return ['label' => 'Admin', 'bg' => '#FFFFF2CC', 'accent' => '#D97706', 'prefix' => 'ADM'];
            case 'Operations':
                return ['label' => 'Operations', 'bg' => '#FFC9DAF8', 'accent' => '#2563EB', 'prefix' => 'OPS'];
            default:
                return ['label' => $department, 'bg' => '#E2E8F0', 'accent' => '#475569', 'prefix' => 'CHK'];
        }
    }

    public function getAssigneeDisplayNamesAttribute(): string
    {
        $names = collect();
        if ($this->relationLoaded('assignedUsers') && $this->assignedUsers->isNotEmpty()) {
            foreach ($this->assignedUsers as $u) {
                $names->push($this->formatUserName($u));
            }
        }
        if ($this->assignedUser) {
            $primary = $this->formatUserName($this->assignedUser);
            if ($primary !== '' && ! $names->contains($primary)) {
                $names->prepend($primary);
            }
        }

        return $names->filter()->unique()->implode(', ');
    }

    public function getAllAssigneeIdsAttribute(): array
    {
        $ids = [];
        if (! empty($this->assigned_user_id)) {
            $ids[] = (int) $this->assigned_user_id;
        }
        if ($this->relationLoaded('assignedUsers')) {
            foreach ($this->assignedUsers as $u) {
                $ids[] = (int) $u->id;
            }
        } else {
            foreach ($this->assignedUsers()->pluck('users.id') as $uid) {
                $ids[] = (int) $uid;
            }
        }

        return array_values(array_unique(array_filter($ids)));
    }

    private function formatUserName(?User $user): string
    {
        if (! $user) {
            return '';
        }
        $full = trim((string) ($user->user_full_name ?? ''));
        if ($full !== '') {
            return $full;
        }

        return trim(($user->surname ?? '') . ' ' . ($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
    }

    public function isDone(): bool
    {
        return strtolower(trim((string) $this->status)) === 'done';
    }

    public function isOverdue(): bool
    {
        if ($this->isDone() || empty($this->due_date)) {
            return false;
        }

        return Carbon::parse($this->due_date)->startOfDay()->lt(Carbon::today());
    }

    public function isDueToday(): bool
    {
        if ($this->isDone() || empty($this->due_date)) {
            return false;
        }

        return Carbon::parse($this->due_date)->isToday();
    }

    public function isDueSoon(int $daysAhead = 1): bool
    {
        if ($this->isDone() || empty($this->due_date)) {
            return false;
        }

        $due = Carbon::parse($this->due_date)->startOfDay();
        $today = Carbon::today();

        return $due->gt($today) && $due->lte($today->copy()->addDays($daysAhead));
    }
}
