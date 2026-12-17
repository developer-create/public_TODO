<?php

namespace Modules\Essentials\Utils;

use App\Category;
use App\ProjectTask;
use App\ProjectTaskTicket;
use App\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Modules\Essentials\Entities\EssentialsAttendance;
use Modules\Essentials\Entities\EssentialsDesignationKra;
use Modules\Essentials\Entities\EssentialsEodReport;
use Modules\Essentials\Entities\EssentialsKpiDailyLog;
use Modules\Essentials\Entities\ToDo;

class EodPerformanceUtil
{
    /**
     * Generate or refresh EOD performance reports for all active employees on a given date.
     */
    public function generateEodForDate(int $business_id, ?Carbon $date = null): int
    {
        $date = $date ? $date->copy()->startOfDay() : now()->startOfDay();

        $users = User::where('business_id', $business_id)
            ->user()
            ->active()
            ->notLeft()
            ->get();

        $count = 0;
        foreach ($users as $user) {
            $this->recalculateUserEod($business_id, (int) $user->id, $date, $user);
            $count++;
        }

        return $count;
    }

    /**
     * Recalculate and persist a single user's EOD performance report for a date.
     */
    public function recalculateUserEod(int $business_id, int $user_id, Carbon $date, ?User $user = null): EssentialsEodReport
    {
        $user = $user ?: User::where('business_id', $business_id)->findOrFail($user_id);
        $date_str = $date->toDateString();

        $assigned_kpis = collect();
        if (! empty($user->essentials_designation_id)) {
            $assigned_kpis = EssentialsDesignationKra::where('business_id', $business_id)
                ->where('designation_id', $user->essentials_designation_id)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get();
        }

        $logs = EssentialsKpiDailyLog::where('business_id', $business_id)
            ->where('user_id', $user_id)
            ->whereDate('log_date', $date_str)
            ->get();

        $total_kpis = $assigned_kpis->count();
        $kpis_logged = $logs->pluck('kra_kpi_id')->filter()->unique()->count();
        $total_weight = (float) $assigned_kpis->sum('weight');

        // Calculate KPI score out of 100
        $raw_self_score = 0.0;
        $raw_manager_score = 0.0;
        $has_manager_review = false;

        foreach ($logs as $log) {
            $raw_self_score += (float) $log->self_score;
            if ($log->manager_score !== null) {
                $raw_manager_score += (float) $log->manager_score;
                $has_manager_review = true;
            } else {
                $raw_manager_score += (float) $log->self_score;
            }
        }

        if ($total_weight > 0) {
            $kpi_score = round(min(100, ($raw_self_score / $total_weight) * 100), 2);
            $manager_final_score = $has_manager_review
                ? round(min(100, ($raw_manager_score / $total_weight) * 100), 2)
                : null;
        } else {
            $avg_completion = $logs->count() > 0 ? (float) $logs->avg('completion_percent') : 0.0;
            $kpi_score = round(min(100, $avg_completion), 2);
            $manager_final_score = $has_manager_review
                ? round(min(100, (float) $logs->whereNotNull('manager_score')->avg('manager_score')), 2)
                : null;
        }

        $tasks_completed_count = 0;
        if (class_exists(ProjectTask::class)) {
            $tasks_completed_count = ProjectTask::whereHas('users', function ($q) use ($user_id) {
                    $q->where('user_id', $user_id);
                })
                ->whereIn('status', [1, '1', 'completed', 'Completed'])
                ->whereDate('updated_at', $date_str)
                ->count();
        }

        $todos_completed_count = ToDo::where('business_id', $business_id)
            ->whereHas('users', function ($q) use ($user_id) {
                $q->where('user_id', $user_id);
            })
            ->where('status', 'Completed')
            ->whereDate('updated_at', $date_str)
            ->count();

        $tasks_completed_count += $todos_completed_count;

        $attendance = EssentialsAttendance::where('business_id', $business_id)
            ->where('user_id', $user_id)
            ->whereDate('clock_in_time', $date_str)
            ->first();

        $attendance_status = 'Absent';
        if ($attendance) {
            $attendance_status = ! empty($attendance->clock_out_time) ? 'Present (Clocked Out)' : 'Present (Clocked In)';
        }

        $existing_eod = EssentialsEodReport::where('business_id', $business_id)
            ->where('user_id', $user_id)
            ->whereDate('report_date', $date_str)
            ->first();

        $has_manual_dwr = $existing_eod
            && is_array($existing_eod->summary_json)
            && ! empty($existing_eod->summary_json['daily_work_report_manual'])
            && ! empty($existing_eod->summary_json['daily_work_report']);

        $existing_sections = ($existing_eod && is_array($existing_eod->summary_json) && ! empty($existing_eod->summary_json['daily_work_report_sections']) && is_array($existing_eod->summary_json['daily_work_report_sections']))
            ? $existing_eod->summary_json['daily_work_report_sections']
            : null;

        $daily_work_report = $has_manual_dwr
            ? $existing_eod->summary_json['daily_work_report']
            : $this->buildDailyWorkReportData(
                $business_id,
                $user,
                $date,
                $logs,
                $attendance_status,
                $kpi_score,
                $manager_final_score
            );

        if ($has_manual_dwr) {
            $saved_task_rows = (array) ($daily_work_report['detailed_tasks'] ?? []);
            $has_saved_task_details = collect($saved_task_rows)->contains(function ($row) {
                return is_array($row) && (trim((string) ($row['planned_work'] ?? '')) !== '' || trim((string) ($row['actual_work_done'] ?? '')) !== '');
            });
            // Preserve manually entered task details, but backfill old reports that only had blank template rows.
            if (! $has_saved_task_details) {
                $live_report = $this->buildDailyWorkReportData(
                    $business_id,
                    $user,
                    $date,
                    $logs,
                    $attendance_status,
                    $kpi_score,
                    $manager_final_score
                );
                $daily_work_report['detailed_tasks'] = $live_report['detailed_tasks'];
            }
        }

        if ($has_manual_dwr && is_array($daily_work_report['detailed_tasks'] ?? null)) {
            $manual_completed = self::countCompletedDetailedTasks($daily_work_report['detailed_tasks']);
            $tasks_completed_count = max($tasks_completed_count, $manual_completed);
        }

        // Merge user-entered workspace sections (3-7) into auto-generated report so task updates don't wipe them
        if (! $has_manual_dwr && is_array($existing_sections)) {
            foreach (['bugs_issues', 'meetings', 'blockers', 'plan_for_tomorrow'] as $secKey) {
                if (array_key_exists($secKey, $existing_sections) && is_array($existing_sections[$secKey]) && count($existing_sections[$secKey]) > 0) {
                    $daily_work_report[$secKey] = $existing_sections[$secKey];
                }
            }
            if (array_key_exists('remarks', $existing_sections) && trim((string) $existing_sections['remarks']) !== '') {
                $daily_work_report['remarks'] = trim((string) $existing_sections['remarks']);
            }
        }

        $summary = [
            'designation_id' => $user->essentials_designation_id,
            'total_weight' => $total_weight,
            'daily_work_report' => $daily_work_report,
            'daily_work_report_manual' => $has_manual_dwr,
            'daily_work_report_sections' => $existing_sections,
            'logs' => $logs->map(function ($log) {
                return [
                    'kra_kpi_id' => $log->kra_kpi_id,
                    'work_summary' => $log->work_summary,
                    'metric_achieved' => $log->metric_achieved,
                    'completion_percent' => (float) $log->completion_percent,
                    'self_score' => (float) $log->self_score,
                    'manager_score' => $log->manager_score !== null ? (float) $log->manager_score : null,
                ];
            })->values()->all(),
        ];

        return EssentialsEodReport::updateOrCreate(
            [
                'business_id' => $business_id,
                'user_id' => $user_id,
                'report_date' => $date_str,
            ],
            [
                'kpis_logged_count' => $kpis_logged,
                'total_kpis_count' => $total_kpis,
                'tasks_completed_count' => $tasks_completed_count,
                'attendance_status' => $attendance_status,
                'kpi_score' => $kpi_score,
                'manager_final_score' => $manager_final_score,
                'summary_json' => $summary,
                'generated_at' => now(),
            ]
        );
    }

    /**
     * Count completed/done tasks from the Daily Work Report's Detailed Task Report rows.
     */
    public static function countCompletedDetailedTasks(array $detailed_tasks): int
    {
        $count = 0;
        foreach ($detailed_tasks as $row) {
            if (! is_array($row)) {
                continue;
            }
            $taskText = trim((string) ($row['task_module'] ?? '').($row['planned_work'] ?? '').($row['actual_work_done'] ?? ''));
            if ($taskText === '') {
                continue;
            }
            $status = strtolower(trim((string) ($row['status'] ?? '')));
            if ($status !== '' && preg_match('/(in[\s_-]*progress|pending|incomplete|open|not[\s_-]*started|on[\s_-]*hold|blocked|cancel)/i', $status)) {
                continue;
            }
            $count++;
        }

        return $count;
    }

    /**
     * Build the standardized Daily Work Report payload for a user on a given date.
     */
    public function buildDailyWorkReportData(
        int $business_id,
        User $user,
        Carbon $date,
        $logs,
        string $attendance_status,
        float $kpi_score,
        ?float $manager_final_score
    ): array {
        $date_str = $date->toDateString();
        $user_id = (int) $user->id;
        $employee_name = trim(($user->first_name ?? '').' '.($user->last_name ?? ''));
        if ($employee_name === '') {
            $employee_name = $user->username ?? ('User #'.$user_id);
        }

        $designation_name = ! empty($user->essentials_designation_id)
            ? (string) Category::where('id', $user->essentials_designation_id)->value('name')
            : 'Employee';
        if ($designation_name === '') {
            $designation_name = 'Employee';
        }

        // Resolve Reporting Manager (reviewer on today's logs -> department lead/manager -> business admin)
        $reporting_manager = '';
        $reviewer_id = $logs->pluck('reviewed_by')->filter()->first();
        if (! empty($reviewer_id)) {
            $rev = User::find($reviewer_id);
            if ($rev) {
                $reporting_manager = trim(($rev->first_name ?? '').' '.($rev->last_name ?? ''));
            }
        }
        if ($reporting_manager === '' && ! empty($user->essentials_department_id)) {
            $lead_desig_ids = Category::where('business_id', $business_id)
                ->where('category_type', 'hrm_designation')
                ->get(['id', 'name'])
                ->filter(function ($c) {
                    return (bool) preg_match('/\b(tl|lead|manager|head|director|founder|supervisor)\b/i', (string) $c->name);
                })
                ->pluck('id')
                ->toArray();

            if (! empty($lead_desig_ids)) {
                $mgr = User::where('business_id', $business_id)
                    ->where('essentials_department_id', $user->essentials_department_id)
                    ->whereIn('essentials_designation_id', $lead_desig_ids)
                    ->where('id', '!=', $user_id)
                    ->active()
                    ->notLeft()
                    ->first();
                if ($mgr) {
                    $reporting_manager = trim(($mgr->first_name ?? '').' '.($mgr->last_name ?? ''));
                }
            }
        }
        if ($reporting_manager === '') {
            $admin = User::where('business_id', $business_id)->orderBy('id')->first();
            $reporting_manager = $admin ? trim(($admin->first_name ?? '').' '.($admin->last_name ?? '')) : '-';
        }

        // Pull today's To-Dos for the user (created, scheduled, or updated today)
        $todos_today = ToDo::where('business_id', $business_id)
            ->with(['projectChecklist', 'projectTask.project'])
            ->whereHas('users', function ($q) use ($user_id) {
                $q->where('user_id', $user_id);
            })
            ->where(function ($q) use ($date_str) {
                $q->whereDate('date', $date_str)
                    ->orWhereDate('due_date', $date_str)
                    ->orWhereDate('end_date', $date_str)
                    ->orWhereDate('created_at', $date_str)
                    ->orWhereDate('updated_at', $date_str);
            })
            ->orderBy('id')
            ->get();

        // Pull today's Project Tasks for the user (skipping ones already represented by todos_today)
        $todo_ids_today = $todos_today->pluck('id')->all();
        $project_tasks_today = collect();
        if (class_exists(ProjectTask::class)) {
            $project_tasks_today = ProjectTask::with(['project'])
                ->whereHas('users', function ($q) use ($user_id) {
                    $q->where('user_id', $user_id);
                })
                ->where(function ($q) use ($date_str) {
                    $q->whereDate('start_date', $date_str)
                        ->orWhereDate('end_date', $date_str)
                        ->orWhereDate('due_date', $date_str)
                        ->orWhereDate('created_at', $date_str)
                        ->orWhereDate('updated_at', $date_str);
                })
                ->when(! empty($todo_ids_today), function ($q) use ($todo_ids_today) {
                    $q->where(function ($sub) use ($todo_ids_today) {
                        $sub->whereNull('todo_id')->orWhereNotIn('todo_id', $todo_ids_today);
                    });
                })
                ->orderBy('id')
                ->get();
        }

        $project_names = [];
        $detailed_tasks = [];
        $sr = 1;

        foreach ($todos_today as $t) {
            $todo_project = $t->projectChecklist->project_name
                ?? $t->projectTask->project->project_name
                ?? 'General / Internal';
            if ($todo_project !== 'General / Internal') {
                $project_names[] = $todo_project;
            }
            $plain_desc = ! empty($t->description)
                ? trim(preg_replace('/\s+/', ' ', strip_tags((string) $t->description)))
                : (string) ($t->task ?? ('To-Do '.($t->task_id ?? $t->id)));
            $completion_date = ! empty($t->end_date)
                ? Carbon::parse($t->end_date)->format('d-m-Y')
                : $date->format('d-m-Y');
            $time_spend = ! empty($t->estimated_hours) ? $t->estimated_hours.' hrs' : '-';

            $detailed_tasks[] = [
                'sr_no' => $sr++,
                'task_module' => $todo_project,
                'planned_work' => $t->task ?? ('To-Do '.($t->task_id ?? $t->id)),
                'actual_work_done' => $plain_desc !== '' ? $plain_desc : (string) ($t->task ?? ''),
                'status' => $t->status ?: 'In progress',
                'time_spend' => $time_spend,
                'completion_date' => $completion_date,
                'remarks' => $plain_desc !== '' ? $plain_desc : (string) $t->task,
            ];
        }

        foreach ($project_tasks_today as $pt) {
            $proj_name = ! empty($pt->project) ? (string) $pt->project->project_name : 'Project Task';
            if (! empty($pt->project) && ! empty($pt->project->project_name)) {
                $project_names[] = $pt->project->project_name;
            }
            $status_label = $pt->status ? 'Completed' : (! empty($pt->task_status_text) ? ucwords(str_replace('_', ' ', $pt->task_status_text)) : 'In Progress');
            $completion_date = ! empty($pt->end_date)
                ? Carbon::parse($pt->end_date)->format('d-m-Y')
                : $date->format('d-m-Y');

            $detailed_tasks[] = [
                'sr_no' => $sr++,
                'task_module' => $proj_name,
                'planned_work' => $pt->task_name,
                'actual_work_done' => ! empty($pt->remark) ? $pt->remark : $pt->task_name,
                'status' => $status_label,
                'time_spend' => '-',
                'completion_date' => $completion_date,
                'remarks' => ! empty($pt->remark) ? (string) $pt->remark : (string) $pt->task_name,
            ];
        }

        // Also include standalone KPI logs (not linked to a To-Do already listed)
        $standalone_logs = $logs->filter(function ($l) use ($todo_ids_today) {
            return empty($l->todo_id) || ! in_array((int) $l->todo_id, $todo_ids_today, true);
        });
        foreach ($standalone_logs as $l) {
            $kra_row = $l->kraKpi ?? EssentialsDesignationKra::find($l->kra_kpi_id);
            $detailed_tasks[] = [
                'sr_no' => $sr++,
                'task_module' => $kra_row ? $kra_row->kra_title : 'KPI Work',
                'planned_work' => $kra_row ? $kra_row->kpi_title : $l->work_summary,
                'actual_work_done' => $l->work_summary,
                'status' => ((float) $l->completion_percent >= 100) ? 'Completed' : (number_format((float) $l->completion_percent, 0).'% Done'),
                'time_spend' => ! empty($l->metric_achieved) ? $l->metric_achieved : '-',
                'completion_date' => $date->format('d-m-Y'),
                'remarks' => ! empty($l->manager_remarks) ? $l->manager_remarks : ($l->metric_achieved ?? '-'),
            ];
        }

        // Only Section 2 (Detailed Task Report) is auto-filled.
        // Sections 1, 3, 4, 5, 6, and 7 stay blank unless manually entered by the user.
        $bugs_issues = [];
        $blockers = [];
        $plan_for_tomorrow = [];
        $work_summary = '';
        $remarks_text = '';

        $project_names = array_values(array_unique(array_filter($project_names)));
        $project_client = ! empty($project_names) ? implode(', ', array_slice($project_names, 0, 3)) : 'General / Internal';

        $work_mode = 'Office';
        if (! empty($user->location_id)) {
            $loc_name = \App\BusinessLocation::where('id', $user->location_id)->value('name');
            if (! empty($loc_name)) {
                $work_mode = $loc_name;
            }
        }

        return [
            'header' => [
                'employee_name' => $employee_name,
                'designation' => $designation_name,
                'reporting_manager' => $reporting_manager,
                'date' => $date->format('d-m-Y'),
                'project_client' => $project_client,
                'work_mode' => $work_mode,
            ],
            'work_summary' => $work_summary,
            'detailed_tasks' => $detailed_tasks,
            'bugs_issues' => $bugs_issues,
            'meetings' => [],
            'blockers' => $blockers,
            'plan_for_tomorrow' => $plan_for_tomorrow,
            'remarks' => $remarks_text,
            'signatures' => [
                'prepared_by' => $employee_name,
                'reviewed_by' => $reporting_manager,
                'approved_by' => $reporting_manager,
            ],
        ];
    }
}
