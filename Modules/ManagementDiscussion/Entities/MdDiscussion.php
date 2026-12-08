<?php

namespace Modules\ManagementDiscussion\Entities;

use App\ProjectChecklist;
use App\ProjectTask;
use App\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class MdDiscussion extends Model
{
    use SoftDeletes;

    protected $table = 'md_discussions';

    protected $guarded = ['id'];

    protected $casts = [
        'discussion_date' => 'date',
    ];

    public const STATUSES = [
        'under_discussion' => 'Under Discussion',
        'completed' => 'Completed',
        'in_progress' => 'In Progress',
    ];

    public function project()
    {
        return $this->belongsTo(ProjectChecklist::class, 'project_checklist_id');
    }

    public function task()
    {
        return $this->belongsTo(ProjectTask::class, 'project_task_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function participants()
    {
        return $this->belongsToMany(User::class, 'md_discussion_user', 'md_discussion_id', 'user_id');
    }

    public function notes()
    {
        return $this->hasMany(MdDiscussionNote::class, 'md_discussion_id')->orderByDesc('id');
    }

    public function decisions()
    {
        return $this->hasMany(MdDecision::class, 'md_discussion_id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public static function ensureInputColumns(): void
    {
        if (! Schema::hasTable('md_discussions')) {
            return;
        }

        try {
            $addTopic = ! Schema::hasColumn('md_discussions', 'topic');
            $addTeam = ! Schema::hasColumn('md_discussions', 'team_inputs');
            $addMgmt = ! Schema::hasColumn('md_discussions', 'management_inputs');
            $addApprover = ! Schema::hasColumn('md_discussions', 'approver_id');
            if (! $addTopic && ! $addTeam && ! $addMgmt && ! $addApprover) {
                return;
            }

            Schema::table('md_discussions', function (Blueprint $table) use ($addTopic, $addTeam, $addMgmt, $addApprover) {
                if ($addTopic) {
                    $table->string('topic')->nullable();
                }
                if ($addTeam) {
                    $table->text('team_inputs')->nullable();
                }
                if ($addApprover) {
                    $table->unsignedBigInteger('approver_id')->nullable();
                }
                if ($addMgmt) {
                    $table->text('management_inputs')->nullable();
                }
            });
        } catch (\Throwable $e) {
            \Log::warning('md_discussions extra columns skipped: '.$e->getMessage());
        }
    }

    public static function nextRef(int $business_id): string
    {
        $year = now()->format('Y');
        $count = static::withTrashed()
            ->where('business_id', $business_id)
            ->where('ref_no', 'like', 'MGT-'.$year.'-%')
            ->count();

        return 'MGT-'.$year.'-'.str_pad((string) ($count + 1), 3, '0', STR_PAD_LEFT);
    }
}
