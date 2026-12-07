<?php

namespace Modules\ManagementDiscussion\Http\Controllers;

use App\ProjectTask;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Modules\ManagementDiscussion\Entities\MdDecision;
use Modules\ManagementDiscussion\Entities\MdDiscussion;
use Modules\ManagementDiscussion\Utils\ManagementDashboardData;

class ReportController extends BaseController
{
    public function show(Request $request, string $type = 'daily')
    {
        $this->authorizeView();
        $type = in_array($type, ['daily', 'weekly', 'monthly', 'overdue', 'register'], true) ? $type : 'daily';

        if ($type === 'daily') {
            $start = now()->toDateString();
            $end = now()->toDateString();
            $title = 'Daily Management Report';
        } elseif ($type === 'weekly') {
            $start = now()->startOfWeek()->toDateString();
            $end = now()->endOfWeek()->toDateString();
            $title = 'Weekly Review';
        } elseif ($type === 'monthly') {
            $start = now()->startOfMonth()->toDateString();
            $end = now()->endOfMonth()->toDateString();
            $title = 'Monthly Review';
        } else {
            [$start, $end] = $this->dateRange($request);
            $title = $type === 'overdue' ? 'Overdue Analysis' : 'Decision Register';
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            [$start, $end] = $this->dateRange($request);
        }

        $business_id = $this->businessId();
        $discussions = MdDiscussion::where('business_id', $business_id)
            ->with(['project', 'participants'])
            ->whereDate('discussion_date', '>=', $start)
            ->whereDate('discussion_date', '<=', $end)
            ->orderByDesc('discussion_date')
            ->get();
        $decisions = MdDecision::where('business_id', $business_id)
            ->with(['project', 'approver'])
            ->whereDate('decision_date', '>=', $start)
            ->whereDate('decision_date', '<=', $end)
            ->orderByDesc('decision_date')
            ->get();

        if ($type === 'register') {
            $decisions = MdDecision::where('business_id', $business_id)
                ->with(['project', 'approver'])
                ->orderByDesc('decision_date')
                ->limit(100)
                ->get();
        }

        $helper = new ManagementDashboardData;
        $overdue = collect();
        if (Schema::hasColumn('project_tasks', 'end_date')) {
            $overdue = ProjectTask::with(['project', 'assignedUser'])
                ->whereHas('project', function ($q) use ($business_id) {
                    $q->where('business_id', $business_id);
                })
                ->whereDate('end_date', '<', now()->toDateString())
                ->where(function ($q) {
                    $q->where('status', 0)->orWhereNull('status');
                })
                ->orderBy('end_date')
                ->limit(50)
                ->get();
        }

        $summary = [
            'discussions' => $discussions->count(),
            'decisions' => $decisions->count(),
            'pending' => $decisions->whereIn('status', ['pending', 'under_discussion'])->count(),
            'approved' => $decisions->where('status', 'approved')->count(),
            'overdue_tasks' => $overdue->count(),
        ];

        return view('management_discussion::reports.show', compact(
            'type', 'title', 'start', 'end', 'discussions', 'decisions', 'overdue', 'summary', 'helper'
        ));
    }
}
