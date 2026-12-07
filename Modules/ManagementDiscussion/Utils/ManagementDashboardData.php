<?php

namespace Modules\ManagementDiscussion\Utils;

use App\ProjectChecklist;
use App\ProjectTask;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Modules\ManagementDiscussion\Entities\MdDecision;
use Modules\ManagementDiscussion\Entities\MdDiscussion;

class ManagementDashboardData
{
    public static function build(int $business_id, Request $request): array
    {
        $self = new self;
        [$start, $end] = $self->range($request);
        $hasTasks = Schema::hasTable('project_tasks');
        $hasProjects = Schema::hasTable('project_checklists');
        $hasStatusText = $hasTasks && Schema::hasColumn('project_tasks', 'task_status_text');
        $hasPriority = $hasTasks && Schema::hasColumn('project_tasks', 'priority');
        $hasEnd = $hasTasks && Schema::hasColumn('project_tasks', 'end_date');
        $hasReview = $hasTasks && Schema::hasColumn('project_tasks', 'review_status');
        $hasManual = $hasProjects && Schema::hasColumn('project_checklists', 'manual_status');

        $projects = $hasProjects
            ? ProjectChecklist::where('business_id', $business_id)->get()
            : collect();
        $tasks = $hasTasks
            ? ProjectTask::query()
                ->with(['project', 'assignedUser'])
                ->whereHas('project', function ($q) use ($business_id) {
                    $q->where('business_id', $business_id);
                })
                ->get()
            : collect();

        $openTasks = $tasks->filter(fn ($t) => ! $self->isComplete($t));
        $completedInRange = $tasks->filter(function ($t) use ($self, $start, $end) {
            if (! $self->isComplete($t)) {
                return false;
            }
            $at = $t->updated_at ? Carbon::parse($t->updated_at)->toDateString() : null;

            return $at && $at >= $start && $at <= $end;
        });

        $dueToday = $openTasks->filter(function ($t) use ($hasEnd) {
            return $hasEnd && $t->end_date && Carbon::parse($t->end_date)->isToday();
        });
        $overdue = $openTasks->filter(function ($t) use ($hasEnd) {
            return $hasEnd && $t->end_date && Carbon::parse($t->end_date)->lt(Carbon::today());
        });

        $priorityCounts = ['Critical' => 0, 'High' => 0, 'Medium' => 0, 'Low' => 0];
        foreach ($openTasks as $task) {
            $bucket = $self->priorityBucket($hasPriority ? $task->priority : null);
            $priorityCounts[$bucket]++;
        }

        $statusCounts = $self->statusCounts($tasks, $hasStatusText, $hasReview);
        $onHoldTasks = $tasks->filter(fn ($t) => $self->statusKey($t, $hasStatusText, $hasReview) === 'on_hold');
        $onHoldProjects = $hasManual
            ? $projects->filter(fn ($p) => strcasecmp((string) $p->manual_status, 'On Hold') === 0)
            : collect();
        $activeProjects = $projects->filter(function ($p) use ($hasManual) {
            $status = $hasManual ? trim((string) $p->manual_status) : '';
            if ($status !== '') {
                return ! in_array($status, ['Complete', 'Cancelled', 'On Hold'], true);
            }

            return true;
        });

        $progressRows = $projects->map(function ($p) {
            try {
                $info = $p->getProjectStatus();
            } catch (\Throwable $e) {
                $info = ['progress' => 0, 'status' => ''];
            }

            return [
                'id' => $p->id,
                'name' => $p->project_name,
                'progress' => (int) ($info['progress'] ?? 0),
                'status' => $info['status'] ?? '',
                'href' => action([\App\Http\Controllers\ProjectChecklistController::class, 'show'], [$p->id]),
            ];
        })->sortByDesc('progress')->take(6)->values();

        $discussions = Schema::hasTable('md_discussions')
            ? MdDiscussion::where('business_id', $business_id)
                ->with(['project', 'participants'])
                ->orderByDesc('discussion_date')
                ->orderByDesc('id')
            : null;
        $decisions = Schema::hasTable('md_decisions')
            ? MdDecision::where('business_id', $business_id)
                ->with(['project', 'approver'])
                ->orderByDesc('decision_date')
                ->orderByDesc('id')
            : null;

        $pendingDecisions = $decisions
            ? $decisions->clone()->whereIn('status', ['pending', 'under_discussion'])
            : null;
        $periodDiscussions = $discussions
            ? $discussions->clone()
                ->whereDate('discussion_date', '>=', $start)
                ->whereDate('discussion_date', '<=', $end)
            : null;
        $pendingCount = $pendingDecisions ? $pendingDecisions->count() : 0;
        $approvalCount = $decisions ? (clone $decisions)->where('status', 'pending')->count() : 0;
        $dates = ['start_date' => $start, 'end_date' => $end];
        $statusLinks = [
            'Not Started' => $self->taskUrl(['status' => 'not_started']),
            'In Progress' => $self->taskUrl(['status' => 'in_progress']),
            'Waiting Approval' => $self->taskUrl(['status' => 'waiting_approval']),
            'On Hold' => $self->taskUrl(['status' => 'on_hold']),
            'Completed' => $self->taskUrl(['status' => 'completed']),
            'Cancelled' => $self->taskUrl(['status' => 'cancelled']),
        ];
        $priorityLinks = [
            'Critical' => $self->taskUrl(['filter' => 'open', 'priority' => 'Critical']),
            'High' => $self->taskUrl(['filter' => 'open', 'priority' => 'High']),
            'Medium' => $self->taskUrl(['filter' => 'open', 'priority' => 'Medium']),
            'Low' => $self->taskUrl(['filter' => 'open', 'priority' => 'Low']),
        ];

        return [
            'start' => $start,
            'end' => $end,
            'start_display' => Carbon::parse($start)->format('d-m-Y'),
            'end_display' => Carbon::parse($end)->format('d-m-Y'),
            'kpis' => [
                ['key' => 'projects', 'label' => 'Total Projects', 'value' => $projects->count(), 'color' => '#2563eb', 'icon' => 'fa-folder', 'href' => $self->taskUrl(['filter' => 'progress'])],
                ['key' => 'active', 'label' => 'Active Projects', 'value' => $activeProjects->count(), 'color' => '#16a34a', 'icon' => 'fa-play-circle', 'href' => $self->taskUrl(['filter' => 'progress', 'active' => 1])],
                ['key' => 'open', 'label' => 'Total Open Tasks', 'value' => $openTasks->count(), 'color' => '#7c3aed', 'icon' => 'fa-tasks', 'href' => $self->taskUrl(['filter' => 'open'])],
                ['key' => 'critical', 'label' => 'Critical Tasks', 'value' => $priorityCounts['Critical'] + $priorityCounts['High'], 'color' => '#dc2626', 'icon' => 'fa-exclamation-triangle', 'href' => $self->taskUrl(['filter' => 'priority'])],
                ['key' => 'due', 'label' => 'Tasks Due Today', 'value' => $dueToday->count(), 'color' => '#ea580c', 'icon' => 'fa-calendar-day', 'href' => $self->taskUrl(['filter' => 'due'])],
                ['key' => 'overdue', 'label' => 'Overdue Tasks', 'value' => $overdue->count(), 'color' => '#db2777', 'icon' => 'fa-clock', 'href' => $self->taskUrl(['filter' => 'overdue'])],
                ['key' => 'pending', 'label' => 'Pending Decisions', 'value' => $pendingCount, 'color' => '#4f46e5', 'icon' => 'fa-gavel', 'href' => route('management_discussion.decisions.index', ['status' => 'pending'])],
                ['key' => 'done', 'label' => 'Completed This Period', 'value' => $completedInRange->count(), 'color' => '#059669', 'icon' => 'fa-check-circle', 'href' => $self->taskUrl(['filter' => 'closed'] + $dates)],
                ['key' => 'hold', 'label' => 'On-Hold Tasks / Projects', 'value' => $onHoldTasks->count() + $onHoldProjects->count(), 'color' => '#ca8a04', 'icon' => 'fa-pause-circle', 'href' => $self->taskUrl(['status' => 'on_hold'])],
                ['key' => 'approval', 'label' => 'Approval Pending', 'value' => $approvalCount, 'color' => '#7c3aed', 'icon' => 'fa-thumbs-up', 'href' => route('management_discussion.decisions.index', ['status' => 'approval'])],
            ],
            'status_links' => $statusLinks,
            'priority_links' => $priorityLinks,
            'status_counts' => $statusCounts,
            'priority_counts' => $priorityCounts,
            'progress' => $progressRows,
            'due_today' => $self->taskRows($dueToday->take(6), false, $hasEnd),
            'overdue_rows' => $self->taskRows($overdue->sortBy('end_date')->take(6), true, $hasEnd),
            'pending_decisions' => $pendingDecisions
                ? $pendingDecisions->limit(6)->get()->map(fn ($d) => $self->decisionRow($d))
                : collect(),
            'recent_discussions' => $periodDiscussions
                ? $periodDiscussions->limit(6)->get()->map(fn ($d) => $self->discussionRow($d))
                : collect(),
            'action_tasks' => $self->taskRows($openTasks->sortByDesc('updated_at')->take(6), false, $hasEnd),
            'decision_register' => $decisions
                ? (clone $decisions)->whereDate('decision_date', '>=', $start)->whereDate('decision_date', '<=', $end)->limit(6)->get()->map(fn ($d) => $self->decisionRow($d))
                : collect(),
            'links' => [
                'discussions' => route('management_discussion.discussions.index', $dates),
                'decisions' => route('management_discussion.decisions.index'),
                'pending' => route('management_discussion.decisions.index', ['status' => 'pending']),
                'approval' => route('management_discussion.decisions.index', ['status' => 'approval']),
                'due' => $self->taskUrl(['filter' => 'due']),
                'overdue' => $self->taskUrl(['filter' => 'overdue']),
                'priority' => $self->taskUrl(['filter' => 'priority']),
                'closed' => $self->taskUrl(['filter' => 'closed'] + $dates),
                'progress' => $self->taskUrl(['filter' => 'progress']),
                'register' => route('management_discussion.decisions.index', $dates),
                'projects' => $self->taskUrl(['filter' => 'progress']),
            ],
        ];
    }

    public function range(Request $request): array
    {
        if ($request->filled('start_date') && $request->filled('end_date')) {
            return [
                substr((string) $request->input('start_date'), 0, 10),
                substr((string) $request->input('end_date'), 0, 10),
            ];
        }

        return [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()];
    }

    public function isComplete($task): bool
    {
        if ((int) $task->status === 1) {
            return true;
        }
        $text = strtolower((string) ($task->task_status_text ?? ''));

        return in_array($text, ['complete', 'completed', 'closed', 'done'], true);
    }

    public function taskUrl(array $query = []): string
    {
        return route('management_discussion.tasks.index', $query);
    }

    public function statusKey($task, bool $hasStatusText = true, bool $hasReview = true): string
    {
        $text = strtolower((string) ($hasStatusText ? ($task->task_status_text ?? '') : ''));
        $review = strtolower((string) ($hasReview ? ($task->review_status ?? '') : ''));
        if ($this->isComplete($task) || $text === 'complete') {
            return 'completed';
        }
        if (str_contains($text, 'cancel')) {
            return 'cancelled';
        }
        if (str_contains($text, 'hold') || str_contains($review, 'hold')) {
            return 'on_hold';
        }
        if (str_contains($text, 'approv') || str_contains($review, 'approv') || str_contains($text, 'review') || str_contains($review, 'review')) {
            return 'waiting_approval';
        }
        if (str_contains($text, 'progress') || str_contains($review, 'progress') || (int) ($task->status ?? 0) === 0) {
            return 'in_progress';
        }

        return 'not_started';
    }

    public function priorityBucket(?string $priority): string
    {
        $p = strtolower(trim((string) $priority));
        if ($p === '') {
            return 'Medium';
        }
        if (str_contains($p, 'crit') || $p === '1') {
            return 'Critical';
        }
        if (str_contains($p, 'high') || $p === '2') {
            return 'High';
        }
        if (str_contains($p, 'low') || $p === '4') {
            return 'Low';
        }

        return 'Medium';
    }

    protected function statusCounts($tasks, bool $hasStatusText, bool $hasReview = false): array
    {
        $labels = [
            'not_started' => 'Not Started',
            'in_progress' => 'In Progress',
            'waiting_approval' => 'Waiting Approval',
            'on_hold' => 'On Hold',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
        ];
        $buckets = array_fill_keys(array_values($labels), 0);
        foreach ($tasks as $task) {
            $key = $this->statusKey($task, $hasStatusText, $hasReview);
            $buckets[$labels[$key]]++;
        }

        return $buckets;
    }

    protected function taskRows($tasks, bool $overdue = false, bool $hasEnd = true): array
    {
        $out = [];
        foreach ($tasks as $task) {
            $end = ($hasEnd && $task->end_date) ? Carbon::parse($task->end_date) : null;
            $owner = '—';
            try {
                $owner = optional($task->assignedUser)->user_full_name
                    ?? optional($task->assignedUser)->first_name
                    ?? '—';
            } catch (\Throwable $e) {
            }
            $projectId = optional($task->project)->id;
            $out[] = [
                'id' => $task->id,
                'code' => $task->task_code,
                'project' => optional($task->project)->project_name ?: '—',
                'name' => $task->task_name,
                'owner' => $owner,
                'due' => $end ? $end->format('d-M-y') : '—',
                'overdue_days' => ($overdue && $end) ? $end->diffInDays(Carbon::today()) : 0,
                'priority' => $this->priorityBucket($task->priority ?? null),
                'status' => $this->isComplete($task) ? 'Completed' : (ucfirst(str_replace('_', ' ', (string) ($task->task_status_text ?: $task->review_status ?: 'In Progress')))),
                'href' => $projectId
                    ? action([\App\Http\Controllers\ProjectChecklistController::class, 'show'], [$projectId])
                    : '#',
            ];
        }

        return $out;
    }

    protected function discussionRow(MdDiscussion $row): array
    {
        return [
            'id' => $row->id,
            'ref' => $row->ref_no,
            'date' => optional($row->discussion_date)->format('d-M-y'),
            'project' => optional($row->project)->project_name ?: '—',
            'subject' => $row->subject,
            'topic' => $row->topic,
            'participants' => $row->participants->count(),
            'status' => $row->statusLabel(),
            'status_key' => $row->status,
            'href' => route('management_discussion.discussions.show', $row->id),
        ];
    }

    protected function decisionRow(MdDecision $row): array
    {
        return [
            'id' => $row->id,
            'ref' => $row->ref_no,
            'date' => optional($row->decision_date)->format('d-M-y'),
            'project' => optional($row->project)->project_name ?: '—',
            'subject' => $row->subject,
            'recommendation' => $row->recommendation,
            'approver' => optional($row->approver)->user_full_name
                ?? optional($row->approver)->first_name
                ?? '—',
            'budget' => $row->budget,
            'budget_fmt' => $row->budget !== null ? '₹ '.number_format((float) $row->budget, 2) : '—',
            'status' => $row->statusLabel(),
            'status_key' => $row->status,
            'href' => route('management_discussion.decisions.show', $row->id),
        ];
    }
}
