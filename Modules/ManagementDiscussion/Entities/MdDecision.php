<?php

namespace Modules\ManagementDiscussion\Entities;

use App\ProjectChecklist;
use App\ProjectTask;
use App\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MdDecision extends Model
{
    use SoftDeletes;

    protected $table = 'md_decisions';

    protected $guarded = ['id'];

    protected $casts = [
        'decision_date' => 'date',
        'due_date' => 'date',
        'budget' => 'float',
    ];

    public const STATUSES = [
        'pending' => 'Pending',
        'under_discussion' => 'Under Discussion',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'action_assigned' => 'Action Assigned',
        'closed' => 'Closed',
    ];

    public function project()
    {
        return $this->belongsTo(ProjectChecklist::class, 'project_checklist_id');
    }

    public function task()
    {
        return $this->belongsTo(ProjectTask::class, 'project_task_id');
    }

    public function discussion()
    {
        return $this->belongsTo(MdDiscussion::class, 'md_discussion_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function isPending(): bool
    {
        return in_array($this->status, ['pending', 'under_discussion'], true);
    }

    public static function nextRef(int $business_id): string
    {
        $year = now()->format('Y');
        $count = static::withTrashed()
            ->where('business_id', $business_id)
            ->where('ref_no', 'like', 'DEC-'.$year.'-%')
            ->count();

        return 'DEC-'.$year.'-'.str_pad((string) ($count + 1), 3, '0', STR_PAD_LEFT);
    }
}
