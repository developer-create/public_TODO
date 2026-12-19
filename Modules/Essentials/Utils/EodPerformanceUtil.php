<?php

namespace Modules\Essentials\Utils;

use App\Category;
use App\ProjectTask;
use App\ProjectTaskTicket;
use App\User;
use App\Utils\ProjectTaskStatusTimingUtil;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Modules\Essentials\Entities\EssentialsAttendance;
use Modules\Essentials\Entities\EssentialsDesignationKra;
use Modules\Essentials\Entities\EssentialsEodReport;
use Modules\Essentials\Entities\EssentialsKpiDailyLog;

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
            $hasTaskStatusText = Schema::hasColumn('project_tasks', 'task_status_text');
            $tasks_completed_count = ProjectTask::whereHas('project', function ($pq) use ($business_id) {
                    $pq->where('business_id', $business_id);
                })
                ->where(function ($q) use ($user_id) {
                    $q->where('user_id', $user_id)
                        ->orWhereHas('users', function ($uq) use ($user_id) {
                            $uq->where('users.id', $user_id);
                        });
                })
                ->where(function ($q) use ($hasTaskStatusText) {
                    $q->whereIn('status', [1, '1', 'completed', 'Completed']);
                    if ($hasTaskStatusText) {
                        $q->orWhere('task_status_text', 'complete');
                    }
                })
                ->where(function ($q) use ($date_str) {
                    $q->whereDate('end_date', $date_str)
                        ->orWhereDate('updated_at', $date_str);
                })
                ->count();
        }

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

        $live_report = $this->buildDailyWorkReportData(
            $business_id,
            $user,
            $date,
            $logs,
            $attendance_status,
            $kpi_score,
            $manager_final_score
        );

        $daily_work_report = $has_manual_dwr
            ? $existing_eod->summary_json['daily_work_report']
            : $live_report;

        if ($has_manual_dwr) {
            $saved_task_rows = (array) ($daily_work_report['detailed_tasks'] ?? []);
            $task_remarks_manual = ! empty($daily_work_report['task_remarks_manual']);
            $saved_remarks_by_task_id = [];
            $saved_remarks_by_kpi_id = [];
            $saved_remarks_by_key = [];
            $manual_extra_rows = [];

            foreach ($saved_task_rows as $srow) {
                if (! is_array($srow)) {
                    continue;
                }
                $rem = trim((string) ($srow['remarks'] ?? ''));
                if ($rem !== '') {
                    if (! empty($srow['project_task_id'])) {
                        $saved_remarks_by_task_id[(int) $srow['project_task_id']] = $rem;
                    }
                    if (! empty($srow['kpi_log_id'])) {
                        $saved_remarks_by_kpi_id[(int) $srow['kpi_log_id']] = $rem;
                    }
                    $matchKey = mb_strtolower(trim((string) ($srow['task_module'] ?? '')).'|'.trim((string) ($srow['planned_work'] ?? '')));
                    if ($matchKey !== '|') {
                        $saved_remarks_by_key[$matchKey] = $rem;
                    }
                }
                if (($srow['source'] ?? '') === 'manual') {
                    $hasContent = trim((string) ($srow['task_module'] ?? '').($srow['planned_work'] ?? '').($srow['actual_work_done'] ?? '').($srow['remarks'] ?? '')) !== '';
                    if ($hasContent) {
                        $manual_extra_rows[] = $srow;
                    }
                }
            }

            // Always refresh auto-fetched Project Task rows & comments while preserving manual remarks and manually added rows.
            $merged_tasks = [];
            foreach ($live_report['detailed_tasks'] as $lrow) {
                $tid = ! empty($lrow['project_task_id']) ? (int) $lrow['project_task_id'] : null;
                $kid = ! empty($lrow['kpi_log_id']) ? (int) $lrow['kpi_log_id'] : null;
                $matchKey = mb_strtolower(trim((string) ($lrow['task_module'] ?? '')).'|'.trim((string) ($lrow['planned_work'] ?? '')));

                if ($tid && isset($saved_remarks_by_task_id[$tid])) {
                    $lrow['remarks'] = $saved_remarks_by_task_id[$tid];
                } elseif ($kid && isset($saved_remarks_by_kpi_id[$kid])) {
                    $lrow['remarks'] = $saved_remarks_by_kpi_id[$kid];
                } elseif ($matchKey !== '|' && isset($saved_remarks_by_key[$matchKey])) {
                    $lrow['remarks'] = $saved_remarks_by_key[$matchKey];
                }

                $merged_tasks[] = $lrow;
            }
            foreach ($manual_extra_rows as $mrow) {
                $merged_tasks[] = $mrow;
            }
            foreach ($merged_tasks as $idx => &$mrow) {
                $mrow['sr_no'] = $idx + 1;
            }
            unset($mrow);

            $daily_work_report['detailed_tasks'] = $merged_tasks;
            if (empty($daily_work_report['header']['project_client']) || $daily_work_report['header']['project_client'] === 'General / Internal') {
                $daily_work_report['header']['project_client'] = $live_report['header']['project_client'];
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

        // Pull today's Project Tasks for the user (never from To-Do tasks).
        // Include tasks active/updated on this date OR tasks that received comments on this date.
        $project_tasks_today = collect();
        if (class_exists(ProjectTask::class)) {
            $hasDueDateCol = Schema::hasColumn('project_tasks', 'due_date');
            $hasCommentsTable = Schema::hasTable('project_task_comments');
            $hasStatusLogsTable = Schema::hasTable('project_task_status_logs');

            $relations = ['project'];
            if ($hasCommentsTable) {
                $relations['comments'] = function ($cq) {
                    $cq->orderBy('created_at')->orderBy('id');
                };
            }

            $project_tasks_today = ProjectTask::with($relations)
                ->whereHas('project', function ($pq) use ($business_id) {
                    $pq->where('business_id', $business_id);
                })
                ->where(function ($q) use ($user_id) {
                    $q->where('user_id', $user_id)
                        ->orWhereHas('users', function ($uq) use ($user_id) {
                            $uq->where('users.id', $user_id);
                        });
                })
                ->where(function ($q) use ($date_str, $hasDueDateCol, $hasCommentsTable, $hasStatusLogsTable) {
                    $q->whereDate('start_date', $date_str)
                        ->orWhereDate('end_date', $date_str)
                        ->orWhereDate('created_at', $date_str)
                        ->orWhereDate('updated_at', $date_str);
                    if ($hasDueDateCol) {
                        $q->orWhereDate('due_date', $date_str);
                    }
                    if ($hasCommentsTable) {
                        $q->orWhereHas('comments', function ($cq) use ($date_str) {
                            $cq->whereDate('created_at', $date_str);
                        });
                    }
                    if ($hasStatusLogsTable) {
                        $q->orWhereHas('statusLogs', function ($sq) use ($date_str) {
                            $sq->whereDate('changed_at', $date_str);
                        });
                    }
                })
                ->orderBy('id')
                ->get();
        }

        $project_names = [];
        $detailed_tasks = [];
        $sr = 1;
        $cleanText = static function ($text): string {
            $decoded = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $decoded = str_replace("\xC2\xA0", ' ', $decoded);
            $lines = preg_split('/\r\n|\r|\n/', $decoded);
            $cleaned = array_values(array_filter(array_map(static function ($line) {
                return trim(preg_replace('/[ \t]+/', ' ', $line));
            }, $lines), static function ($line) {
                return $line !== '';
            }));

            return implode("\n", $cleaned);
        };

        $project_task_names_lower = [];
        foreach ($project_tasks_today as $pt) {
            $proj_name = ! empty($pt->project) ? (string) $pt->project->project_name : 'Project Task';
            if (! empty($pt->project) && ! empty($pt->project->project_name)) {
                $project_names[] = $pt->project->project_name;
            }
            $project_task_names_lower[] = mb_strtolower(trim((string) $pt->task_name));

            if ((int) ($pt->status ?? 0) === 1) {
                $status_label = 'Completed';
            } elseif (class_exists(ProjectTaskStatusTimingUtil::class)) {
                $status_label = ProjectTaskStatusTimingUtil::statusLabel(ProjectTaskStatusTimingUtil::resolveWorkflowStatus($pt));
            } else {
                $status_label = ! empty($pt->task_status_text)
                    ? ucwords(str_replace('_', ' ', $pt->task_status_text))
                    : 'In Progress';
            }

            $completion_date = ! empty($pt->end_date)
                ? Carbon::parse($pt->end_date)->format('d-m-Y')
                : (! empty($pt->due_date) ? Carbon::parse($pt->due_date)->format('d-m-Y') : $date->format('d-m-Y'));

            $time_spend = '-';
            if (! empty($pt->start_date) && ! empty($pt->end_date)) {
                $start_dt = Carbon::parse($pt->start_date);
                $end_dt = Carbon::parse($pt->end_date);
                if ($end_dt->greaterThan($start_dt)) {
                    $diff_seconds = $end_dt->diffInSeconds($start_dt);
                    $time_spend = class_exists(ProjectTaskStatusTimingUtil::class)
                        ? ProjectTaskStatusTimingUtil::formatDuration($diff_seconds)
                        : ($start_dt->diffInMinutes($end_dt).'m');
                }
            }

            // Populate Actual Work Done from task comments (preferring comments added on the report date,
            // falling back to all comments on the task, then task remark, then task name).
            $task_comments = $pt->relationLoaded('comments') ? $pt->comments : collect();
            $comments_on_date = $task_comments->filter(function ($c) use ($date_str) {
                return ! empty($c->created_at) && Carbon::parse($c->created_at)->toDateString() === $date_str;
            });

            $actual_work_done = '';
            $chosen_comments = collect();
            if ($comments_on_date->isNotEmpty()) {
                $user_comments_on_date = $comments_on_date->where('user_id', $user_id);
                $chosen_comments = $user_comments_on_date->isNotEmpty() ? $user_comments_on_date : $comments_on_date;
            } elseif ($task_comments->isNotEmpty()) {
                $user_all_comments = $task_comments->where('user_id', $user_id);
                $chosen_comments = $user_all_comments->isNotEmpty() ? $user_all_comments : $task_comments;
            }

            if ($chosen_comments->isNotEmpty()) {
                $comment_lines = $chosen_comments->map(function ($c) use ($cleanText) {
                    $txt = $cleanText($c->comment ?? '');
                    if ($txt === '') {
                        return '';
                    }

                    return '• '.str_replace("\n", "\n  ", $txt);
                })->filter(function ($txt) {
                    return $txt !== '';
                })->values()->all();
                if (! empty($comment_lines)) {
                    $actual_work_done = implode("\n", $comment_lines);
                }
            }

            $task_remark_text = ! empty($pt->remark) ? $cleanText($pt->remark) : '';

            if ($actual_work_done === '' && $task_remark_text !== '') {
                $actual_work_done = $task_remark_text;
            }

            if ($actual_work_done === '') {
                $actual_work_done = (string) $pt->task_name;
            }

            $detailed_tasks[] = [
                'sr_no' => $sr++,
                'project_task_id' => (int) $pt->id,
                'source' => 'project_task',
                'task_module' => $proj_name,
                'planned_work' => $pt->task_name,
                'actual_work_done' => $actual_work_done,
                'status' => $status_label,
                'time_spend' => $time_spend,
                'completion_date' => $completion_date,
                'remarks' => $task_remark_text,
            ];
        }

        // Also include standalone manual KPI logs (exclude To-Do-linked logs and logs duplicating Project Tasks)
        $standalone_logs = $logs->filter(function ($l) use ($project_task_names_lower) {
            if (! empty($l->todo_id)) {
                return false;
            }
            $summary_lower = mb_strtolower(trim((string) ($l->work_summary ?? '')));

            return $summary_lower === '' || ! in_array($summary_lower, $project_task_names_lower, true);
        });
        foreach ($standalone_logs as $l) {
            $kra_row = $l->kraKpi ?? EssentialsDesignationKra::find($l->kra_kpi_id);
            $detailed_tasks[] = [
                'sr_no' => $sr++,
                'kpi_log_id' => (int) $l->id,
                'source' => 'kpi_log',
                'task_module' => $kra_row ? $kra_row->kra_title : 'KPI Work',
                'planned_work' => $kra_row ? $kra_row->kpi_title : $l->work_summary,
                'actual_work_done' => $l->work_summary,
                'status' => ((float) $l->completion_percent >= 100) ? 'Completed' : (number_format((float) $l->completion_percent, 0).'% Done'),
                'time_spend' => ! empty($l->metric_achieved) ? $l->metric_achieved : '-',
                'completion_date' => $date->format('d-m-Y'),
                'remarks' => '',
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
