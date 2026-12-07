<?php

namespace Modules\ManagementDiscussion\Http\Controllers;

use App\ProjectChecklist;
use App\ProjectTask;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Modules\ManagementDiscussion\Utils\ManagementDashboardData;

class TaskListController extends BaseController
{
    public function index(Request $request)
    {
        $this->authorizeView();
        $filter = $request->input('filter', 'open');
        $status = $request->input('status');
        $priority = $request->input('priority');
        $hasEnd = Schema::hasColumn('project_tasks', 'end_date');
        $hasStatusText = Schema::hasColumn('project_tasks', 'task_status_text');
        $hasReview = Schema::hasColumn('project_tasks', 'review_status');
        $helper = new ManagementDashboardData;
        [$start, $end] = $helper->range($request);

        if ($filter === 'progress' || $request->boolean('active') || $request->boolean('hold')) {
            $title = $request->boolean('active') ? 'Active Projects' : ($request->boolean('hold') ? 'On-Hold Projects' : 'Project Progress');
            $hasManual = Schema::hasColumn('project_checklists', 'manual_status');
            $projects = ProjectChecklist::where('business_id', $this->businessId())
                ->orderBy('project_name')
                ->get()
                ->filter(function ($p) use ($request, $hasManual) {
                    $manual = $hasManual ? trim((string) $p->manual_status) : '';
                    if ($request->boolean('hold')) {
                        return strcasecmp($manual, 'On Hold') === 0;
                    }
                    if ($request->boolean('active')) {
                        return $manual === '' || ! in_array($manual, ['Complete', 'Cancelled', 'On Hold'], true);
                    }

                    return true;
                })
                ->map(function ($p) {
                    try {
                        $info = $p->getProjectStatus();
                    } catch (\Throwable $e) {
                        $info = ['status' => '', 'progress' => 0];
                    }

                    return [
                        'id' => $p->id,
                        'name' => $p->project_name,
                        'status' => $info['status'] ?? '',
                        'progress' => (int) ($info['progress'] ?? 0),
                        'href' => action([\App\Http\Controllers\ProjectChecklistController::class, 'show'], [$p->id]),
                    ];
                })
                ->values();

            return view('management_discussion::tasks.progress', compact('projects', 'title'));
        }

        $tasks = ProjectTask::with(['project', 'assignedUser'])
            ->whereHas('project', function ($q) {
                $q->where('business_id', $this->businessId());
            })
            ->orderByDesc('id')
            ->get();

        $title = 'Open / Action Tasks';
        $tasks = $tasks->filter(function ($task) use ($helper, $filter, $status, $priority, $hasEnd, $hasStatusText, $hasReview, $start, $end, $request) {
            $open = ! $helper->isComplete($task);
            $key = $helper->statusKey($task, $hasStatusText, $hasReview);
            $bucket = $helper->priorityBucket($task->priority ?? null);
            if ($status) {
                return $key === $status;
            }
            if ($priority) {
                return $open && $bucket === $priority;
            }
            if ($filter === 'due') {
                return $open && $hasEnd && $task->end_date && \Carbon\Carbon::parse($task->end_date)->isToday();
            }
            if ($filter === 'overdue') {
                return $open && $hasEnd && $task->end_date && \Carbon\Carbon::parse($task->end_date)->lt(now()->startOfDay());
            }
            if ($filter === 'priority') {
                return $open && in_array($bucket, ['Critical', 'High'], true);
            }
            if ($filter === 'closed') {
                if (! $helper->isComplete($task)) {
                    return false;
                }
                if (! $request->filled('start_date') || ! $request->filled('end_date')) {
                    return true;
                }
                $at = $task->updated_at ? \Carbon\Carbon::parse($task->updated_at)->toDateString() : null;

                return $at && $at >= $start && $at <= $end;
            }

            return $open;
        })->values();

        $titles = [
            'due' => 'Tasks Due Today',
            'overdue' => 'Overdue Tasks',
            'priority' => 'Critical and High Tasks',
            'closed' => 'Completed Tasks',
        ];
        $statusTitles = [
            'not_started' => 'Not Started Tasks',
            'in_progress' => 'In Progress Tasks',
            'waiting_approval' => 'Waiting Approval',
            'on_hold' => 'On-Hold Tasks',
            'completed' => 'Completed Tasks',
            'cancelled' => 'Cancelled Tasks',
        ];
        if ($status && isset($statusTitles[$status])) {
            $title = $statusTitles[$status];
        } elseif ($priority) {
            $title = $priority.' Priority Tasks';
        } elseif (isset($titles[$filter])) {
            $title = $titles[$filter];
        }

        $page = max(1, (int) $request->input('page', 1));
        $rows = new LengthAwarePaginator(
            $tasks->slice(($page - 1) * 30, 30)->values(),
            $tasks->count(),
            30,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('management_discussion::tasks.index', compact('rows', 'title', 'filter', 'helper', 'hasEnd'));
    }
}
