<?php

namespace Modules\Essentials\Http\Controllers;

use App\Category;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Essentials\Entities\EssentialsDesignationKra;
use Modules\Essentials\Entities\EssentialsEodReport;
use Modules\Essentials\Entities\EssentialsKpiDailyLog;
use Modules\Essentials\Utils\EodPerformanceUtil;

class KraKpiController extends Controller
{
    protected $eodUtil;

    public function __construct(EodPerformanceUtil $eodUtil)
    {
        $this->eodUtil = $eodUtil;
    }

    protected function isDepartmentTeamLead($user): bool
    {
        if (empty($user) || empty($user->essentials_department_id) || empty($user->essentials_designation_id)) {
            return false;
        }

        $designation_name = Category::where('id', $user->essentials_designation_id)->value('name');
        if (empty($designation_name)) {
            return false;
        }

        return (bool) preg_match('/\b(tl|lead|manager|head|director|founder|supervisor)\b/i', $designation_name);
    }

    protected function getTeamDesignationIds($business_id, $department_id): array
    {
        return User::where('business_id', $business_id)
            ->user()
            ->active()
            ->notLeft()
            ->where('essentials_department_id', $department_id)
            ->whereNotNull('essentials_designation_id')
            ->distinct()
            ->pluck('essentials_designation_id')
            ->toArray();
    }

    public function index(Request $request)
    {
        return view('essentials::hrm.kra_kpi_workspace', $this->buildWorkspaceData($request));
    }

    public function reportsIndex(Request $request)
    {
        return view('essentials::hrm.eod_reports', $this->buildWorkspaceData($request));
    }

    protected function buildWorkspaceData(Request $request): array
    {
        $business_id = session()->get('business.id');
        $current_user = auth()->user();

        $selected_date = $request->input('date', now()->toDateString());
        $date_obj = Carbon::parse($selected_date);

        $can_manage_all = $current_user->can('user.update') || $current_user->can('user.create');
        $is_team_lead = ! $can_manage_all && $this->isDepartmentTeamLead($current_user);
        $can_manage_team = $can_manage_all || $is_team_lead;

        // 1. Logged-in employee's assigned KRAs & KPIs
        $my_kpis = collect();
        if (! empty($current_user->essentials_designation_id)) {
            $my_kpis = EssentialsDesignationKra::where('business_id', $business_id)
                ->where('designation_id', $current_user->essentials_designation_id)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get();
        }

        $my_logs = EssentialsKpiDailyLog::where('business_id', $business_id)
            ->where('user_id', $current_user->id)
            ->whereDate('log_date', $date_obj->toDateString())
            ->get()
            ->keyBy('kra_kpi_id');

        $my_eod_today = $this->eodUtil->recalculateUserEod(
            (int) $business_id,
            (int) $current_user->id,
            $date_obj,
            $current_user
        );

        $my_eod_history = EssentialsEodReport::where('business_id', $business_id)
            ->where('user_id', $current_user->id)
            ->orderByDesc('report_date')
            ->limit(120)
            ->get();

        // 2. Team / All EOD Reports & KPI management (for Team Leads / HR / Admin)
        $team_users = collect();
        $team_eods = collect();
        $team_logs_by_user = collect();
        $designations = collect();
        $departments = collect();
        $selected_desig_id = $request->input('designation_id');
        $manage_kpis = collect();

        if ($can_manage_team) {
            $users_query = User::where('business_id', $business_id)
                ->user()
                ->active()
                ->notLeft();

            if (! $can_manage_all && $is_team_lead) {
                $users_query->where('essentials_department_id', $current_user->essentials_department_id);
            }

            $team_users = $users_query->orderBy('first_name')->get()->keyBy('id');
            $team_user_ids = $team_users->keys()->toArray();

            $departments = Category::where('business_id', $business_id)
                ->where('category_type', 'hrm_department')
                ->orderBy('name')
                ->get()
                ->keyBy('id');

            $team_eods = collect();
            foreach ($team_users as $tu) {
                $team_eods->put(
                    $tu->id,
                    $this->eodUtil->recalculateUserEod((int) $business_id, (int) $tu->id, $date_obj, $tu)
                );
            }

            $team_logs_by_user = EssentialsKpiDailyLog::with('kraKpi')
                ->where('business_id', $business_id)
                ->whereIn('user_id', ! empty($team_user_ids) ? $team_user_ids : [0])
                ->whereDate('log_date', $date_obj->toDateString())
                ->get()
                ->groupBy('user_id');

            $desig_query = Category::where('business_id', $business_id)
                ->where('category_type', 'hrm_designation')
                ->orderBy('name');

            if (! $can_manage_all && $is_team_lead) {
                $team_desig_ids = $this->getTeamDesignationIds($business_id, $current_user->essentials_department_id);
                $desig_query->whereIn('id', ! empty($team_desig_ids) ? $team_desig_ids : [0]);
            }

            $designations = $desig_query->get()->keyBy('id');

            if (empty($selected_desig_id) && $designations->isNotEmpty()) {
                $selected_desig_id = $current_user->essentials_designation_id && $designations->has($current_user->essentials_designation_id)
                    ? $current_user->essentials_designation_id
                    : $designations->keys()->first();
            }

            if (! empty($selected_desig_id) && $designations->has((int) $selected_desig_id)) {
                $manage_kpis = EssentialsDesignationKra::where('business_id', $business_id)
                    ->where('designation_id', (int) $selected_desig_id)
                    ->orderBy('sort_order')
                    ->get();
            }
        }

        $my_dwr_sections = [
            'bugs_issues' => [],
            'meetings' => [],
            'blockers' => [],
            'plan_for_tomorrow' => [],
            'remarks' => '',
        ];
        if ($my_eod_today && is_array($my_eod_today->summary_json)) {
            $src = ! empty($my_eod_today->summary_json['daily_work_report_sections']) && is_array($my_eod_today->summary_json['daily_work_report_sections'])
                ? $my_eod_today->summary_json['daily_work_report_sections']
                : ($my_eod_today->summary_json['daily_work_report'] ?? []);
            if (is_array($src)) {
                $my_dwr_sections['bugs_issues'] = is_array($src['bugs_issues'] ?? null) ? $src['bugs_issues'] : [];
                $my_dwr_sections['meetings'] = is_array($src['meetings'] ?? null) ? $src['meetings'] : [];
                $my_dwr_sections['blockers'] = is_array($src['blockers'] ?? null) ? $src['blockers'] : [];
                $my_dwr_sections['plan_for_tomorrow'] = is_array($src['plan_for_tomorrow'] ?? null) ? $src['plan_for_tomorrow'] : [];
                $my_dwr_sections['remarks'] = (string) ($src['remarks'] ?? '');
            }
        }

        return compact(
            'selected_date',
            'can_manage_all',
            'can_manage_team',
            'my_kpis',
            'my_logs',
            'my_eod_today',
            'my_dwr_sections',
            'my_eod_history',
            'team_users',
            'team_eods',
            'team_logs_by_user',
            'designations',
            'departments',
            'selected_desig_id',
            'manage_kpis'
        );
    }

    public function storeDailyLog(Request $request)
    {
        $business_id = session()->get('business.id');
        $current_user = auth()->user();

        $request->validate([
            'log_date' => 'required|date',
            'kra_kpi_id' => 'required|integer',
            'work_summary' => 'required|string|max:2000',
            'metric_achieved' => 'nullable|string|max:255',
            'completion_percent' => 'required|numeric|min:0|max:100',
        ]);

        $kra = EssentialsDesignationKra::where('business_id', $business_id)
            ->findOrFail($request->input('kra_kpi_id'));

        $completion = (float) $request->input('completion_percent');
        $self_score = round(($completion / 100) * (float) $kra->weight, 2);

        EssentialsKpiDailyLog::updateOrCreate(
            [
                'business_id' => $business_id,
                'user_id' => $current_user->id,
                'kra_kpi_id' => $kra->id,
                'log_date' => Carbon::parse($request->input('log_date'))->toDateString(),
            ],
            [
                'designation_id' => $current_user->essentials_designation_id,
                'work_summary' => $request->input('work_summary'),
                'metric_achieved' => $request->input('metric_achieved'),
                'completion_percent' => $completion,
                'self_score' => $self_score,
                'status' => 'submitted',
            ]
        );

        $this->eodUtil->recalculateUserEod(
            $business_id,
            (int) $current_user->id,
            Carbon::parse($request->input('log_date')),
            $current_user
        );

        return redirect()->back()->with('status', [
            'success' => 1,
            'msg' => 'Daily KPI work logged and EOD performance updated.',
        ]);
    }

    public function reviewUserEod(Request $request)
    {
        $business_id = session()->get('business.id');
        $current_user = auth()->user();

        $can_manage_all = $current_user->can('user.update') || $current_user->can('user.create');
        $is_team_lead = ! $can_manage_all && $this->isDepartmentTeamLead($current_user);

        if (! $can_manage_all && ! $is_team_lead) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'user_id' => 'required|integer',
            'report_date' => 'required|date',
            'scores' => 'nullable|array',
            'remarks' => 'nullable|array',
        ]);

        $target_user = User::where('business_id', $business_id)->findOrFail($request->input('user_id'));

        if ($is_team_lead && (int) $target_user->essentials_department_id !== (int) $current_user->essentials_department_id) {
            abort(403, 'You can only score employees in your own department.');
        }

        $scores = $request->input('scores', []);
        $remarks = $request->input('remarks', []);

        foreach ($scores as $log_id => $score) {
            if ($score === null || $score === '') {
                continue;
            }
            $log = EssentialsKpiDailyLog::where('business_id', $business_id)
                ->where('user_id', $target_user->id)
                ->find($log_id);

            if ($log) {
                $log->manager_score = (float) $score;
                $log->manager_remarks = $remarks[$log_id] ?? null;
                $log->reviewed_by = $current_user->id;
                $log->reviewed_at = now();
                $log->status = 'reviewed';
                $log->save();
            }
        }

        $this->eodUtil->recalculateUserEod(
            $business_id,
            (int) $target_user->id,
            Carbon::parse($request->input('report_date')),
            $target_user
        );

        return redirect()->back()->with('status', [
            'success' => 1,
            'msg' => 'Employee EOD performance scored successfully.',
        ]);
    }

    public function generateEodNow(Request $request)
    {
        $business_id = session()->get('business.id');
        $current_user = auth()->user();

        $can_manage_all = $current_user->can('user.update') || $current_user->can('user.create');
        $is_team_lead = ! $can_manage_all && $this->isDepartmentTeamLead($current_user);

        if (! $can_manage_all && ! $is_team_lead) {
            abort(403, 'Unauthorized action.');
        }

        $date = $request->input('report_date') ? Carbon::parse($request->input('report_date')) : now();
        $count = $this->eodUtil->generateEodForDate($business_id, $date);

        return redirect()->back()->with('status', [
            'success' => 1,
            'msg' => "Generated {$count} EOD performance reports for {$date->toDateString()}.",
        ]);
    }

    public function showEodReport(Request $request, $user_id, $date = null)
    {
        $business_id = (int) session()->get('business.id');
        $current_user = auth()->user();

        $can_manage_all = $current_user->can('user.update') || $current_user->can('user.create');
        $is_team_lead = ! $can_manage_all && $this->isDepartmentTeamLead($current_user);

        $target_user = User::where('business_id', $business_id)->findOrFail((int) $user_id);

        if ((int) $target_user->id !== (int) $current_user->id) {
            if (! $can_manage_all && ! $is_team_lead) {
                abort(403, 'Unauthorized action.');
            }
            if ($is_team_lead && (int) $target_user->essentials_department_id !== (int) $current_user->essentials_department_id) {
                abort(403, 'You can only view EOD reports for employees in your own department.');
            }
        }

        $date_obj = $date ? Carbon::parse($date) : now();

        // Always recalculate live on open so the Daily Work Report reflects the latest tasks, KPIs & attendance
        // without requiring manual regeneration or page refresh (manual edits & saved sections 3-7 are preserved).
        $eod_report = $this->eodUtil->recalculateUserEod(
            $business_id,
            (int) $target_user->id,
            $date_obj,
            $target_user
        );

        $dwr = $eod_report->summary_json['daily_work_report'] ?? [];

        $desigName = '';
        if (! empty($target_user->essentials_designation_id)) {
            $desigName = (string) (\App\Category::where('id', $target_user->essentials_designation_id)->value('name') ?? '');
        }
        if ($desigName === '' && ! empty($dwr['header']['designation'])) {
            $desigName = (string) $dwr['header']['designation'];
        }
        $employeeName = mb_strtolower(trim(implode(' ', array_filter([
            $target_user->surname ?? '',
            $target_user->first_name ?? '',
            $target_user->last_name ?? '',
        ]))));
        $savedEmployeeName = mb_strtolower(trim((string) ($dwr['header']['employee_name'] ?? '')));
        $normalizeEmployeeKey = static function ($name) {
            return str_replace([' ', '.', '_', '-'], '', mb_strtolower(trim((string) $name)));
        };
        $firstLastName = trim(($target_user->first_name ?? '').' '.($target_user->last_name ?? ''));
        $nameKeys = array_values(array_unique(array_filter([
            $normalizeEmployeeKey($employeeName),
            $normalizeEmployeeKey($savedEmployeeName),
            $normalizeEmployeeKey($firstLastName),
            $normalizeEmployeeKey(trim(($target_user->last_name ?? '').' '.($target_user->first_name ?? ''))),
        ])));
        $employeeKey = $nameKeys[0] ?? '';
        $savedEmployeeKey = $nameKeys[1] ?? '';

        // Named Word reports get their own templates. Generic employees keep the existing report flow.
        $namedReportViews = [
            'princygupta' => 'essentials::hrm.reports.princy_recruitment',
            'msprincygupta' => 'essentials::hrm.reports.princy_recruitment',
            'princy' => 'essentials::hrm.reports.princy_recruitment',
            'guptaprincy' => 'essentials::hrm.reports.princy_recruitment',
            'sonubadai' => 'essentials::hrm.reports.princy_recruitment',
            'misssonubadai' => 'essentials::hrm.reports.princy_recruitment',
            'sonu' => 'essentials::hrm.reports.princy_recruitment',
            'badaisonu' => 'essentials::hrm.reports.princy_recruitment',
        ];
        $viewName = null;
        foreach ($nameKeys as $nameKey) {
            if (isset($namedReportViews[$nameKey])) {
                $viewName = $namedReportViews[$nameKey];
                break;
            }
        }
        $profileKey = null;
        $profileKeyLength = 0;
        foreach ((array) config('named_daily_reports', []) as $knownEmployeeKey => $profile) {
            foreach ($nameKeys as $nameKey) {
                if ($nameKey === $knownEmployeeKey || strpos($nameKey, $knownEmployeeKey) !== false) {
                    if (strlen($knownEmployeeKey) > $profileKeyLength) {
                        $profileKey = $knownEmployeeKey;
                        $profileKeyLength = strlen($knownEmployeeKey);
                    }
                }
            }
        }
        $namedProfile = $profileKey ? config('named_daily_reports.'.$profileKey) : null;
        if ($viewName === null && $namedProfile) {
            $viewName = 'essentials::hrm.reports.named_daily_report';
        }
        if ($viewName === null) {
            $viewName = (stripos($desigName, 'media supervisor') !== false)
                ? 'essentials::hrm.eod_media_supervisor_report'
                : 'essentials::hrm.eod_daily_work_report';
        }
        $namedEmployeeName = trim((string) ($dwr['header']['employee_name'] ?? ''));
        if ($namedEmployeeName === '') {
            $namedEmployeeName = trim(($target_user->first_name ?? '').' '.($target_user->last_name ?? ''));
        }

        return response()
            ->view($viewName, compact('eod_report', 'dwr', 'target_user', 'date_obj', 'namedProfile', 'namedEmployeeName'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /**
     * Live JSON endpoint for Team EOD Performance Reports & Scoring tab (auto-refreshes without page reload).
     */
    public function liveTeamEods(Request $request)
    {
        $business_id = (int) session()->get('business.id');
        $current_user = auth()->user();

        $can_manage_all = $current_user->can('user.update') || $current_user->can('user.create');
        $is_team_lead = ! $can_manage_all && $this->isDepartmentTeamLead($current_user);

        if (! $can_manage_all && ! $is_team_lead) {
            abort(403, 'Unauthorized action.');
        }

        $date_str = $request->input('date') ?: now()->toDateString();
        $date_obj = Carbon::parse($date_str);

        $users_query = User::where('business_id', $business_id)
            ->user()
            ->active()
            ->notLeft();

        if (! $can_manage_all && $is_team_lead) {
            $users_query->where('essentials_department_id', $current_user->essentials_department_id);
        }

        $dept_map = Category::where('business_id', $business_id)
            ->where('category_type', 'hrm_department')
            ->pluck('name', 'id');
        $desig_map = Category::where('business_id', $business_id)
            ->where('category_type', 'hrm_designation')
            ->pluck('name', 'id');

        $team_users = $users_query->orderBy('first_name')->get();
        $rows = [];

        foreach ($team_users as $u) {
            $eod = $this->eodUtil->recalculateUserEod($business_id, (int) $u->id, $date_obj, $u);
            $u_logs = EssentialsKpiDailyLog::with('kraKpi')
                ->where('business_id', $business_id)
                ->where('user_id', $u->id)
                ->whereDate('log_date', $date_obj->toDateString())
                ->get();

            $u_name = trim(($u->surname ?? '').' '.($u->first_name ?? '').' '.($u->last_name ?? ''));
            $rows[] = [
                'date' => $date_obj->format('d-m-Y'),
                'user_id' => $u->id,
                'name' => $u_name,
                'department' => $dept_map[$u->essentials_department_id] ?? '-',
                'designation' => $desig_map[$u->essentials_designation_id] ?? '-',
                'kpis_logged' => $eod->kpis_logged_count.' / '.$eod->total_kpis_count,
                'tasks_completed' => (int) $eod->tasks_completed_count,
                'attendance_status' => (string) ($eod->attendance_status ?: '-'),
                'kpi_score' => number_format((float) $eod->kpi_score, 2),
                'manager_score' => $eod->manager_final_score !== null ? number_format((float) $eod->manager_final_score, 2) : '-',
                'report_url' => route('hrm.kra-kpi.eod-report', ['user_id' => $u->id, 'date' => $date_obj->toDateString()]),
                'logs' => $u_logs->map(function ($l) {
                    return [
                        'id' => $l->id,
                        'kpi_title' => $l->kraKpi ? $l->kraKpi->kpi_title : 'KPI',
                        'weight' => $l->kraKpi ? (float) $l->kraKpi->weight : 0,
                        'work_summary' => $l->work_summary,
                        'metric_achieved' => $l->metric_achieved,
                        'completion_percent' => (float) $l->completion_percent,
                        'self_score' => (float) $l->self_score,
                        'manager_score' => $l->manager_score,
                        'manager_remarks' => $l->manager_remarks,
                    ];
                })->values()->all(),
            ];
        }

        return response()->json([
            'success' => true,
            'date' => $date_obj->toDateString(),
            'synced_at' => now()->format('h:i:s A'),
            'rows' => $rows,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function updateEodReport(Request $request, $user_id, $date = null)
    {
        $business_id = (int) session()->get('business.id');
        $current_user = auth()->user();

        $can_manage_all = $current_user->can('user.update') || $current_user->can('user.create');
        $is_team_lead = ! $can_manage_all && $this->isDepartmentTeamLead($current_user);

        $target_user = User::where('business_id', $business_id)->findOrFail((int) $user_id);

        if ((int) $target_user->id !== (int) $current_user->id) {
            if (! $can_manage_all && ! $is_team_lead) {
                abort(403, 'Unauthorized action.');
            }
            if ($is_team_lead && (int) $target_user->essentials_department_id !== (int) $current_user->essentials_department_id) {
                abort(403, 'You can only edit EOD reports for employees in your own department.');
            }
        }

        $date_obj = $date ? Carbon::parse($date) : now();

        $eod_report = EssentialsEodReport::where('business_id', $business_id)
            ->where('user_id', $target_user->id)
            ->whereDate('report_date', $date_obj->toDateString())
            ->first();

        if (! $eod_report) {
            $eod_report = $this->eodUtil->recalculateUserEod(
                $business_id,
                (int) $target_user->id,
                $date_obj,
                $target_user
            );
        }

        $filterRows = function ($rows, array $keys) {
            $out = [];
            if (! is_array($rows)) {
                return $out;
            }
            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $clean = [];
                $hasAny = false;
                foreach ($keys as $k) {
                    $val = trim((string) ($row[$k] ?? ''));
                    $clean[$k] = $val;
                    if ($val !== '' && ! in_array($k, ['sr_no', 'project_task_id', 'kpi_log_id', 'source'], true)) {
                        $hasAny = true;
                    }
                }
                if ($hasAny) {
                    $out[] = $clean;
                }
            }

            return $out;
        };

        $saved_report_data = is_array($eod_report->summary_json) ? ($eod_report->summary_json['daily_work_report'] ?? []) : [];
        $submitted_task_rows = $request->input('detailed_tasks');
        if (! $request->exists('detailed_tasks')) {
            $submitted_task_rows = $saved_report_data['detailed_tasks'] ?? [];
        }
        $task_remarks_manual = $request->exists('detailed_tasks')
            ? true
            : ! empty($saved_report_data['task_remarks_manual']);
        $detailed_tasks = $filterRows($submitted_task_rows, [
            'sr_no', 'project_task_id', 'kpi_log_id', 'source', 'task_module', 'planned_work', 'task_description', 'actual_work_done', 'status', 'time_spend', 'completion_date', 'remarks',
        ]);
        foreach ($detailed_tasks as $i => &$dt) {
            $dt['sr_no'] = $dt['sr_no'] !== '' ? $dt['sr_no'] : ($i + 1);
        }
        unset($dt);

        $bugs_issues = $filterRows($request->input('bugs_issues', []), [
            'ticket_id', 'description', 'priority', 'action_taken', 'status',
        ]);
        $meetings = $filterRows($request->input('meetings', []), [
            'meeting', 'participants', 'key_points', 'outcome',
        ]);
        $blockers = $filterRows($request->input('blockers', []), [
            'blocker', 'impact', 'required_support', 'owner_eta',
        ]);
        $plan_for_tomorrow = $filterRows($request->input('plan_for_tomorrow', []), [
            'priority', 'task_module', 'expected_output', 'estimated_time',
        ]);
        $recruitment_summary = [];
        foreach ([
            'open_positions', 'applicants_received', 'screened', 'shortlisted', 'scheduled_tomorrow',
            'interviews_today', 'rejected', 'selected_offered', 'on_hold',
        ] as $metric) {
            $recruitment_summary[$metric] = trim((string) $request->input('recruitment_summary.'.$metric, ''));
        }
        $candidate_interviews = $filterRows($request->input('candidate_interviews', []), [
            'project', 'designation', 'candidate_name', 'interview_at', 'next_action',
        ]);
        $tomorrow_interviews = $filterRows($request->input('tomorrow_interviews', []), [
            'project', 'designation', 'candidate_name', 'interview_at', 'next_action',
        ]);
        $other_tasks = $filterRows($request->input('other_tasks', []), [
            'task', 'project', 'status', 'remarks',
        ]);
        $cleanNamedValue = function ($value, $depth = 0) use (&$cleanNamedValue) {
            if ($depth > 5) {
                return null;
            }
            if (is_array($value)) {
                $clean = [];
                foreach (array_slice($value, 0, 100, true) as $key => $item) {
                    if (is_string($key) || is_int($key)) {
                        $clean[$key] = $cleanNamedValue($item, $depth + 1);
                    }
                }
                return $clean;
            }
            if (is_scalar($value)) {
                return mb_substr(trim((string) $value), 0, 2000);
            }
            return null;
        };
        $named_report = $cleanNamedValue($request->input('named_report', []));
        if (! is_array($named_report)) {
            $named_report = [];
        }

        $header_in = (array) $request->input('header', []);
        $sig_in = (array) $request->input('signatures', []);
        $header_extra = [];
        foreach ($header_in as $key => $value) {
            if (in_array($key, ['employee_name', 'designation', 'reporting_manager', 'date', 'project_client', 'work_mode'], true)
                || ! preg_match('/^[a-zA-Z0-9_]{1,60}$/', (string) $key)
                || ! is_scalar($value)) {
                continue;
            }
            $header_extra[$key] = mb_substr(trim((string) $value), 0, 255);
        }

        $dwr = [
            'header' => array_merge([
                'employee_name' => trim((string) ($header_in['employee_name'] ?? '')),
                'designation' => trim((string) ($header_in['designation'] ?? '')),
                'reporting_manager' => trim((string) ($header_in['reporting_manager'] ?? '')),
                'date' => trim((string) ($header_in['date'] ?? $date_obj->format('d-m-Y'))),
                'project_client' => trim((string) ($header_in['project_client'] ?? '')),
                'work_mode' => trim((string) ($header_in['work_mode'] ?? 'Office')),
            ], $header_extra),
            'work_summary' => trim((string) $request->input('work_summary', '')),
            'detailed_tasks' => $detailed_tasks,
            'task_remarks_manual' => $task_remarks_manual,
            'bugs_issues' => $bugs_issues,
            'meetings' => $meetings,
            'blockers' => $blockers,
            'plan_for_tomorrow' => $plan_for_tomorrow,
            'remarks' => trim((string) $request->input('remarks', '')),
            'recruitment_summary' => $recruitment_summary,
            'candidate_interviews' => $candidate_interviews,
            'tomorrow_interviews' => $tomorrow_interviews,
            'other_tasks' => $other_tasks,
            'named_report' => $named_report,
            'signatures' => [
                'prepared_by' => trim((string) ($sig_in['prepared_by'] ?? '')),
                'reviewed_by' => trim((string) ($sig_in['reviewed_by'] ?? '')),
                'approved_by' => trim((string) ($sig_in['approved_by'] ?? '')),
            ],
        ];

        if ($request->has('media_targets')) {
            $dwr['media_targets'] = array_values((array) $request->input('media_targets', []));
        }
        if ($request->has('media_work_summary')) {
            $dwr['media_work_summary'] = array_map(function ($v) {
                return trim((string) $v);
            }, (array) $request->input('media_work_summary', []));
        }
        if ($request->has('media_management_summary')) {
            $dwr['media_management_summary'] = array_map(function ($v) {
                return trim((string) $v);
            }, (array) $request->input('media_management_summary', []));
        }

        $summary = is_array($eod_report->summary_json) ? $eod_report->summary_json : [];
        $summary['daily_work_report'] = $dwr;
        $summary['daily_work_report_manual'] = true;
        $summary['daily_work_report_updated_by'] = $current_user->id;
        $summary['daily_work_report_updated_at'] = now()->toDateTimeString();

        $eod_report->summary_json = $summary;
        $eod_report->tasks_completed_count = EodPerformanceUtil::countCompletedDetailedTasks($detailed_tasks);
        $eod_report->save();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'msg' => 'Daily Work Report saved successfully.',
            ]);
        }

        return redirect()
            ->route('hrm.kra-kpi.eod-report', ['user_id' => $target_user->id, 'date' => $date_obj->toDateString()])
            ->with('dwr_saved', 'Daily Work Report saved successfully.');
    }

    /**
     * Save Daily Work Report optional sections (3. Bugs/Issues, 4. Meetings, 5. Blockers, 6. Plan for Tomorrow, 7. Remarks)
     * directly from the KRA & KPI Workspace where daily tasks are updated.
     */
    public function saveDailyReportSections(Request $request)
    {
        $business_id = (int) session()->get('business.id');
        $current_user = auth()->user();
        $date_str = $request->input('report_date') ?: now()->toDateString();
        $date_obj = Carbon::parse($date_str);

        $filterRows = function ($rows, array $keys) {
            $out = [];
            if (! is_array($rows)) {
                return $out;
            }
            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $clean = [];
                $hasAny = false;
                foreach ($keys as $k) {
                    $val = trim((string) ($row[$k] ?? ''));
                    $clean[$k] = $val;
                    if ($val !== '') {
                        $hasAny = true;
                    }
                }
                if ($hasAny) {
                    $out[] = $clean;
                }
            }

            return $out;
        };

        $sections = [
            'bugs_issues' => $filterRows($request->input('bugs_issues', []), ['ticket_id', 'description', 'priority', 'action_taken', 'status']),
            'meetings' => $filterRows($request->input('meetings', []), ['meeting', 'participants', 'key_points', 'outcome']),
            'blockers' => $filterRows($request->input('blockers', []), ['blocker', 'impact', 'required_support', 'owner_eta']),
            'plan_for_tomorrow' => $filterRows($request->input('plan_for_tomorrow', []), ['priority', 'task_module', 'expected_output', 'estimated_time']),
            'remarks' => trim((string) $request->input('remarks', '')),
        ];

        $eod_report = EssentialsEodReport::where('business_id', $business_id)
            ->where('user_id', $current_user->id)
            ->whereDate('report_date', $date_obj->toDateString())
            ->first();

        if (! $eod_report) {
            $eod_report = $this->eodUtil->recalculateUserEod(
                $business_id,
                (int) $current_user->id,
                $date_obj,
                $current_user
            );
        }

        $summary = is_array($eod_report->summary_json) ? $eod_report->summary_json : [];
        $summary['daily_work_report_sections'] = $sections;

        if (! empty($summary['daily_work_report']) && is_array($summary['daily_work_report'])) {
            $summary['daily_work_report']['bugs_issues'] = $sections['bugs_issues'];
            $summary['daily_work_report']['meetings'] = $sections['meetings'];
            $summary['daily_work_report']['blockers'] = $sections['blockers'];
            $summary['daily_work_report']['plan_for_tomorrow'] = $sections['plan_for_tomorrow'];
            $summary['daily_work_report']['remarks'] = $sections['remarks'];
        }

        $eod_report->summary_json = $summary;
        $eod_report->save();

        // Recalculate so sections 1 & 2 stay fresh while sections 3-7 remain merged
        $this->eodUtil->recalculateUserEod($business_id, (int) $current_user->id, $date_obj, $current_user);

        return redirect()
            ->route('hrm.eod-reports.index', ['date' => $date_obj->toDateString()])
            ->with('status', [
                'success' => true,
                'msg' => 'Daily Work Report sections (Bugs, Meetings, Blockers, Plan for Tomorrow & Remarks) saved successfully!',
            ]);
    }

    public function storeDesignationKra(Request $request)
    {
        $business_id = session()->get('business.id');
        $current_user = auth()->user();

        $can_manage_all = $current_user->can('user.update') || $current_user->can('user.create');
        $is_team_lead = ! $can_manage_all && $this->isDepartmentTeamLead($current_user);

        if (! $can_manage_all && ! $is_team_lead) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'designation_id' => 'required|integer',
            'kra_title' => 'required|string|max:255',
            'kpi_title' => 'required|string|max:1000',
            'weight' => 'required|numeric|min:0.1|max:100',
            'target_description' => 'nullable|string|max:500',
            'frequency' => 'nullable|string|max:50',
        ]);

        $desig_id = (int) $request->input('designation_id');
        if ($is_team_lead) {
            $team_desig_ids = $this->getTeamDesignationIds($business_id, $current_user->essentials_department_id);
            if (! in_array($desig_id, array_map('intval', $team_desig_ids), true)) {
                abort(403, 'You can only manage KPIs for designations in your own department.');
            }
        }

        $max_sort = (int) EssentialsDesignationKra::where('business_id', $business_id)
            ->where('designation_id', $desig_id)
            ->max('sort_order');

        EssentialsDesignationKra::create([
            'business_id' => $business_id,
            'designation_id' => $desig_id,
            'kra_title' => $request->input('kra_title'),
            'kpi_title' => $request->input('kpi_title'),
            'weight' => (float) $request->input('weight'),
            'target_description' => $request->input('target_description'),
            'frequency' => $request->input('frequency'),
            'sort_order' => $max_sort + 1,
            'is_active' => true,
        ]);

        return redirect()->back()->with('status', [
            'success' => 1,
            'msg' => 'KPI added to designation successfully.',
        ]);
    }
}
