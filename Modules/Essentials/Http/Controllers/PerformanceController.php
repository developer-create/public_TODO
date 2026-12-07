<?php

namespace Modules\Essentials\Http\Controllers;

use App\User;
use App\Utils\ModuleUtil;
use App\Utils\ProjectTaskStatusTimingUtil;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Essentials\Entities\Performance;
use Modules\Essentials\Entities\PerformanceWeekly;
use Modules\Essentials\Entities\EssentialsAttendance;
use Modules\Essentials\Entities\ToDo;
use Modules\Essentials\Utils\PerformanceAutomationUtil;
use App\ProjectTask;
use Yajra\DataTables\Facades\DataTables;
use Carbon\Carbon;
use DB;
use Illuminate\Support\Facades\Artisan;

class PerformanceController extends Controller
{
    protected $moduleUtil;

    /**
     * Constructor
     *
     * @param  ModuleUtil  $moduleUtil
     * @return void
     */
    public function __construct(ModuleUtil $moduleUtil)
    {
        $this->moduleUtil = $moduleUtil;
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index(Request $request)
    {
        $business_id = $request->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        $scope = $this->performanceAccessScope($business_id);
        $users = $this->scopedPerformanceUsersQuery($business_id, $scope)->get();

        $current_month = (int) $request->input('filter_month', date('m'));
        $current_year = (int) $request->input('filter_year', date('Y'));
        $filter_user = $request->input('filter_user');
        $filter_week = $request->filled('filter_week') ? (int) $request->input('filter_week') : null;

        if ($scope['type'] === 'self') {
            $filter_user = auth()->id();
        } elseif (! empty($filter_user) && $scope['user_ids'] !== null && ! in_array((int) $filter_user, $scope['user_ids'], true)) {
            $filter_user = null;
        }

        $performances = collect();

        $weekly_query = PerformanceWeekly::where('business_id', $business_id)
            ->whereMonth('week_start', $current_month)
            ->whereYear('week_start', $current_year)
            ->whereHas('user', function ($q) {
                $q->user()->active()->notLeft();
            })
            ->when($scope['user_ids'] !== null, function ($q) use ($scope) {
                $q->whereIn('user_id', $scope['user_ids']);
            })
            ->when(! empty($filter_user), function ($q) use ($filter_user) {
                $q->where('user_id', $filter_user);
            });

        if (! empty($filter_week)) {
            $month_start = Carbon::create($current_year, $current_month, 1)->startOfMonth();
            $selected_week_start = $month_start->copy()->addWeeks($filter_week - 1)->startOfWeek(Carbon::MONDAY);
            $selected_week_end = $selected_week_start->copy()->endOfWeek(Carbon::SUNDAY);

            $weekly_rows = (clone $weekly_query)
                ->whereDate('week_start', '<=', $selected_week_end->toDateString())
                ->whereDate('week_end', '>=', $selected_week_start->toDateString())
                ->count();

            $performances = (clone $weekly_query)
                ->whereDate('week_start', '<=', $selected_week_end->toDateString())
                ->whereDate('week_end', '>=', $selected_week_start->toDateString())
                ->with('user')
                ->get()
                ->map(function ($row) use ($current_month, $current_year) {
                    $obj = new \stdClass();
                    $obj->id = 0;
                    $obj->user = $row->user;
                    $obj->attendance_score = round((float) $row->attendance_score, 2);
                    $obj->task_completion_score = round((float) $row->task_completion_score, 2);
                    $obj->behavior_score = round((float) $row->behavior_score, 2);
                    $obj->office_discipline_score = round((float) $row->office_discipline_score, 2);
                    $obj->overall_score = round((float) $row->overall_score, 2);
                    $obj->grade = $row->grade ?: (new Performance())->calculateGrade((float) $obj->overall_score);
                    $obj->is_finalized = 0;
                    $obj->month = (string) $current_month;
                    $obj->year = (int) $current_year;
                    return $obj;
                })
                ->sortByDesc('overall_score')
                ->values();
        } else {
            $performances = Performance::forBusiness($business_id)
                ->forPeriod($current_month, $current_year)
                ->with(['user', 'ratedBy'])
                ->whereHas('user', function ($q) {
                    $q->user()->active()->notLeft();
                })
                ->when($scope['user_ids'] !== null, function ($q) use ($scope) {
                    $q->whereIn('user_id', $scope['user_ids']);
                })
                ->when(! empty($filter_user), function ($q) use ($filter_user) {
                    $q->where('user_id', $filter_user);
                })
                ->orderByDesc('overall_score')
                ->get();

            $weekly_rows = (clone $weekly_query)->count();
        }

        // If monthly rollup rows are not present yet, show computed summary from weekly snapshots.
        if (empty($filter_week) && $performances->isEmpty() && $weekly_rows > 0) {
            $weekly_summary = (clone $weekly_query)
                ->with('user')
                ->get()
                ->groupBy('user_id')
                ->map(function ($rows) use ($current_month, $current_year) {
                    $first = $rows->first();
                    $obj = new \stdClass();
                    $obj->id = 0;
                    $obj->user = $first->user;
                    $obj->attendance_score = round((float) $rows->avg('attendance_score'), 2);
                    $obj->task_completion_score = round((float) $rows->avg('task_completion_score'), 2);
                    $obj->behavior_score = round((float) $rows->avg('behavior_score'), 2);
                    $obj->office_discipline_score = round((float) $rows->avg('office_discipline_score'), 2);
                    $obj->overall_score = round((float) $rows->avg('overall_score'), 2);
                    $obj->grade = (new Performance())->calculateGrade((float) $obj->overall_score);
                    $obj->is_finalized = 0;
                    $obj->month = (string) $current_month;
                    $obj->year = (int) $current_year;
                    return $obj;
                })
                ->sortByDesc('overall_score')
                ->values();

            $performances = collect($weekly_summary);
        }

        $is_performance_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id)
            || auth()->user()->can('superadmin');
        $can_manage_performance = $is_performance_admin || $scope['type'] === 'location';

        return view('essentials::performance.index', compact(
            'users',
            'current_month',
            'current_year',
            'filter_user',
            'filter_week',
            'performances',
            'weekly_rows',
            'scope',
            'is_performance_admin',
            'can_manage_performance'
        ));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create(Request $request)
    {
        $business_id = $request->session()->get('user.business_id');
        $scope = $this->performanceAccessScope($business_id);
        if ($scope['type'] === 'self') {
            abort(403, 'Unauthorized action.');
        }

        $users = $this->scopedPerformanceUsersQuery($business_id, $scope)->get();

        return view('essentials::performance.create_modal', compact('users'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  Request  $request
     * @return Response
     */
    public function store(Request $request)
    {
        $business_id = $request->session()->get('user.business_id');
        $scope = $this->performanceAccessScope($business_id);
        if ($scope['type'] === 'self') {
            abort(403, 'Unauthorized action.');
        }

        try {
            $input = $request->only(['user_id', 'month', 'year', 'behavior_score', 'office_discipline_score', 'behavior_comments', 'discipline_comments', 'overall_comments']);
            $this->assertCanAccessPerformanceUser($business_id, (int) $input['user_id'], $scope);
            $input['business_id'] = $business_id;
            $input['rated_by'] = auth()->id();

            // Calculate attendance score
            $input['attendance_score'] = $this->calculateAttendanceScore($business_id, $input['user_id'], $input['month'], $input['year']);
            
            // Calculate task completion score
            $input['task_completion_score'] = $this->calculateTaskCompletionScore($business_id, $input['user_id'], $input['month'], $input['year']);

            $performance = Performance::create($input);
            $performance->calculateOverallScore();
            $performance->save();

            $output = ['success' => true, 'msg' => __('lang_v1.added_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());
            $output = ['success' => false, 'msg' => __('messages.something_went_wrong')];
        }

        return $output;
    }

    /**
     * Show the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function show($id)
    {
        $business_id = request()->session()->get('user.business_id');
        $scope = $this->performanceAccessScope($business_id);
        $performance = Performance::forBusiness($business_id)
            ->with(['user', 'ratedBy', 'created_by_user'])
            ->findOrFail($id);
        $this->assertCanAccessPerformanceUser($business_id, (int) $performance->user_id, $scope);

        $performance_grade = $performance->grade ?: $performance->calculateGrade((float) $performance->overall_score);
        $is_monthly_award_achiever = Performance::qualifiesMonthlyAward($performance_grade, $performance->overall_score);
        $is_yearly_award_achiever = $is_monthly_award_achiever
            && Performance::qualifiesYearlyAward($business_id, (int) $performance->user_id, (int) $performance->year);
        $award_month_label = \Carbon\Carbon::createFromDate((int) $performance->year, (int) $performance->month, 1)->format('F Y');
        $award_year_label = (string) $performance->year;
        $performance_breakdown = $this->getPerformancePeriodBreakdown(
            $business_id,
            (int) $performance->user_id,
            (int) $performance->month,
            (int) $performance->year
        );

        return view('essentials::performance.show_modal', compact(
            'performance',
            'performance_grade',
            'is_monthly_award_achiever',
            'is_yearly_award_achiever',
            'award_month_label',
            'award_year_label',
            'performance_breakdown'
        ));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $business_id = request()->session()->get('user.business_id');
        $scope = $this->performanceAccessScope($business_id);
        if ($scope['type'] === 'self') {
            abort(403, 'Unauthorized action.');
        }

        $performance = Performance::forBusiness($business_id)->findOrFail($id);
        $this->assertCanAccessPerformanceUser($business_id, (int) $performance->user_id, $scope);
        $users = $this->scopedPerformanceUsersQuery($business_id, $scope)->get();

        return view('essentials::performance.edit_modal', compact('performance', 'users'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @param  int  $id
     * @return Response
     */
    public function update(Request $request, $id)
    {
        $business_id = $request->session()->get('user.business_id');
        $scope = $this->performanceAccessScope($business_id);
        if ($scope['type'] === 'self') {
            abort(403, 'Unauthorized action.');
        }

        try {
            $performance = Performance::forBusiness($business_id)->findOrFail($id);
            $this->assertCanAccessPerformanceUser($business_id, (int) $performance->user_id, $scope);
            $input = $request->only([
                'user_id', 'month', 'year', 'behavior_score', 'office_discipline_score',
                'behavior_comments', 'discipline_comments', 'overall_comments',
                'attendance_comments', 'task_comments', 'is_finalized',
            ]);

            if ($request->boolean('recalculate_auto_scores')) {
                $input['attendance_score'] = $this->calculateAttendanceScore($business_id, $input['user_id'], $input['month'], $input['year']);
                $input['task_completion_score'] = $this->calculateTaskCompletionScore($business_id, $input['user_id'], $input['month'], $input['year']);
            }
            if ($request->has('is_finalized')) {
                $input['finalized_at'] = (int) $input['is_finalized'] === 1 ? now() : null;
            }

            $this->assertCanAccessPerformanceUser($business_id, (int) $input['user_id'], $scope);

            $performance->update($input);
            $performance->calculateOverallScore();
            $performance->save();

            return ['success' => true, 'msg' => __('messages.updated_success')];
        } catch (\Throwable $e) {
            \Log::error('Performance update failed: '.$e->getMessage());
            return ['success' => false, 'msg' => __('messages.something_went_wrong')];
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function destroy($id)
    {
        $business_id = request()->session()->get('user.business_id');
        $scope = $this->performanceAccessScope($business_id);
        if ($scope['type'] === 'self') {
            abort(403, 'Unauthorized action.');
        }

        try {
            $performance = Performance::forBusiness($business_id)->findOrFail($id);
            $this->assertCanAccessPerformanceUser($business_id, (int) $performance->user_id, $scope);
            $performance->delete();
            return ['success' => true, 'msg' => __('messages.deleted_success')];
        } catch (\Throwable $e) {
            \Log::error('Performance delete failed: '.$e->getMessage());
            return ['success' => false, 'msg' => __('messages.something_went_wrong')];
        }
    }

    /**
     * Finalize performance record.
     */
    public function finalize($id)
    {
        try {
            $business_id = request()->session()->get('user.business_id');
            $scope = $this->performanceAccessScope($business_id);
            if ($scope['type'] === 'self') {
                abort(403, 'Unauthorized action.');
            }

            $performance = Performance::forBusiness($business_id)->findOrFail($id);
            $this->assertCanAccessPerformanceUser($business_id, (int) $performance->user_id, $scope);
            
            $performance->update([
                'is_finalized' => true,
                'finalized_at' => now()
            ]);

            $output = ['success' => true, 'msg' => __('essentials::lang.performance_finalized')];
        } catch (\Exception $e) {
            \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());
            $output = ['success' => false, 'msg' => __('messages.something_went_wrong')];
        }

        return $output;
    }

    /**
     * Get auto-calculated scores for AJAX request.
     */
    public function getCalculatedScores(Request $request)
    {
        $business_id = $request->session()->get('user.business_id');
        $scope = $this->performanceAccessScope($business_id);
        $user_id = (int) $request->input('user_id');
        $this->assertCanAccessPerformanceUser($business_id, $user_id, $scope);
        $month = $request->input('month');
        $year = $request->input('year');

        $attendance_score = $this->calculateAttendanceScore($business_id, $user_id, $month, $year);
        $task_completion_score = $this->calculateTaskCompletionScore($business_id, $user_id, $month, $year);

        return response()->json([
            'success' => true,
            'attendance_score' => round($attendance_score, 1),
            'task_completion_score' => round($task_completion_score, 1)
        ]);
    }

    /**
     * Manually run weekly performance generation.
     */
    public function runWeekly(Request $request, PerformanceAutomationUtil $automation)
    {
        $business_id = (int) $request->session()->get('user.business_id');
        if (! $this->moduleUtil->is_admin(auth()->user(), $business_id) && ! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        $week_start = $request->filled('week_start') ? Carbon::parse($request->input('week_start')) : now()->startOfWeek(Carbon::MONDAY);
        $count = $automation->generateWeekly($business_id, $week_start);

        return ['success' => true, 'msg' => "Weekly performance generated for {$count} employees."];
    }

    /**
     * Manually run monthly rollup generation.
     */
    public function runMonthly(Request $request, PerformanceAutomationUtil $automation)
    {
        $business_id = (int) $request->session()->get('user.business_id');
        if (! $this->moduleUtil->is_admin(auth()->user(), $business_id) && ! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        $month = $request->filled('month') ? (int) $request->input('month') : null;
        $year = $request->filled('year') ? (int) $request->input('year') : null;
        $count = $automation->generateMonthly($business_id, $month, $year);

        return ['success' => true, 'msg' => "Monthly performance generated for {$count} employees."];
    }

    /**
     * Manually trigger Laravel scheduler from UI.
     */
    public function runCronNow(Request $request)
    {
        $business_id = (int) $request->session()->get('user.business_id');
        $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);
        if (! $is_admin && ! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            Artisan::call('schedule:run');
            $output = trim((string) Artisan::output());

            return [
                'success' => true,
                'msg' => 'Cron executed successfully from UI.',
                'output' => $output,
            ];
        } catch (\Throwable $e) {
            \Log::error('Run cron from UI failed: '.$e->getMessage());
            return [
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }
    }

    /**
     * Employee report endpoint.
     */
    public function employeeReport(Request $request, $user_id)
    {
        $business_id = (int) $request->session()->get('user.business_id');
        $scope = $this->performanceAccessScope($business_id);
        $this->assertCanAccessPerformanceUser($business_id, (int) $user_id, $scope);

        $monthly = Performance::forBusiness($business_id)
            ->forUser($user_id)
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->limit(12)
            ->get();
        $weekly = PerformanceWeekly::where('business_id', $business_id)
            ->where('user_id', $user_id)
            ->orderByDesc('week_start')
            ->limit(12)
            ->get();

        return response()->json([
            'success' => true,
            'monthly' => $monthly,
            'weekly' => $weekly,
        ]);
    }

    /**
     * Performance visibility: admin = all, sub-admin (role 14) = location users, others = self only.
     *
     * @return array{type: string, user_ids: array<int>|null}
     */
    private function performanceAccessScope(int $business_id): array
    {
        $user = auth()->user();

        if ($user->can('superadmin') || $this->moduleUtil->is_admin($user, $business_id)) {
            return ['type' => 'all', 'user_ids' => null];
        }

        if ((int) ($user->roleId ?? 0) === 14) {
            $permitted_locations = $user->permitted_locations($business_id);
            if ($permitted_locations !== 'all' && empty($permitted_locations) && ! empty($user->location_id)) {
                $permitted_locations = [(int) $user->location_id];
            }

            if ($permitted_locations === 'all') {
                return ['type' => 'all', 'user_ids' => null];
            }

            $user_ids = User::where('business_id', $business_id)
                ->where('is_cmmsn_agnt', 0)
                ->whereIn('location_id', (array) $permitted_locations)
                ->pluck('id')
                ->map(function ($id) {
                    return (int) $id;
                })
                ->values()
                ->all();

            return ['type' => 'location', 'user_ids' => $user_ids];
        }

        return ['type' => 'self', 'user_ids' => [(int) $user->id]];
    }

    private function scopedPerformanceUsersQuery(int $business_id, array $scope)
    {
        $query = User::where('business_id', $business_id)
            ->user()
            ->active()
            ->notLeft()
            ->where('is_cmmsn_agnt', 0);

        if ($scope['user_ids'] !== null) {
            $query->whereIn('id', $scope['user_ids']);
        }

        return $query->orderBy('first_name');
    }

    private function assertCanAccessPerformanceUser(int $business_id, int $target_user_id, ?array $scope = null): void
    {
        $scope = $scope ?? $this->performanceAccessScope($business_id);

        if ($scope['type'] === 'all') {
            return;
        }

        if ($scope['type'] === 'self' && $target_user_id !== (int) auth()->id()) {
            abort(403, 'Unauthorized action.');
        }

        if ($scope['type'] === 'location' && ! in_array($target_user_id, $scope['user_ids'] ?? [], true)) {
            abort(403, 'Unauthorized action.');
        }
    }

    /**
     * Detailed attendance + task breakdown for performance view.
     */
    private function getPerformancePeriodBreakdown(int $business_id, int $user_id, int $month, int $year): array
    {
        $start_date = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $end_date = $start_date->copy()->endOfMonth();
        $working_days = (int) $start_date->copy()->startOfDay()->diffInWeekdays($end_date->copy()->startOfDay()) + 1;

        $attendance_rows = EssentialsAttendance::where('business_id', $business_id)
            ->where('user_id', $user_id)
            ->whereBetween('clock_in_time', [$start_date, $end_date])
            ->with('shift')
            ->orderBy('clock_in_time')
            ->get();

        $present_days = $attendance_rows
            ->map(function ($row) {
                return Carbon::parse($row->clock_in_time)->toDateString();
            })
            ->unique()
            ->count();

        $attendance_records = $attendance_rows->map(function ($row) {
            $clock_in = $row->clock_in_time ? Carbon::parse($row->clock_in_time) : null;
            $clock_out = $row->clock_out_time ? Carbon::parse($row->clock_out_time) : null;
            $duration = '—';
            if ($clock_in && $clock_out && $clock_out->greaterThan($clock_in)) {
                $mins = $clock_in->diffInMinutes($clock_out);
                $duration = intdiv($mins, 60).'h '.($mins % 60).'m';
            }

            return [
                'date' => $clock_in ? $clock_in->format('d-m-Y') : '—',
                'clock_in' => $clock_in ? $clock_in->format('d-m-Y h:i A') : '—',
                'clock_out' => $clock_out ? $clock_out->format('d-m-Y h:i A') : '—',
                'duration' => $duration,
                'shift' => optional($row->shift)->name ?? '—',
            ];
        })->values();

        $tasks_query = ProjectTask::with(['project'])
            ->whereHas('project', function ($q) use ($business_id) {
                $q->where('business_id', $business_id);
            })
            ->where(function ($q) use ($user_id) {
                $q->where('user_id', $user_id)->orWhereHas('users', function ($uq) use ($user_id) {
                    $uq->where('users.id', $user_id);
                });
            })
            ->whereBetween('created_at', [$start_date, $end_date]);

        $tasks = $tasks_query->orderByDesc('created_at')->get();

        $in_progress_statuses = ['inprogress', 'in_progress', 'in review', 'in_review', 'to_be_tested', 'correction_needed'];
        $task_stats = [
            'total' => 0,
            'complete' => 0,
            'in_progress' => 0,
            'incomplete' => 0,
        ];
        $task_items = [];

        foreach ($tasks as $task) {
            $workflow = ProjectTaskStatusTimingUtil::resolveWorkflowStatus($task);
            $bucket = 'incomplete';
            if ($workflow === 'complete' || (int) ($task->status ?? 0) === 1) {
                $bucket = 'complete';
            } elseif (in_array($workflow, $in_progress_statuses, true)) {
                $bucket = 'in_progress';
            }

            $task_stats['total']++;
            $task_stats[$bucket]++;

            $task_items[] = [
                'task_code' => $task->task_code ?? ('#'.$task->id),
                'task_name' => $task->task_name ?? '—',
                'project_name' => optional($task->project)->project_name ?? '—',
                'status_key' => $workflow,
                'status_label' => ProjectTaskStatusTimingUtil::statusLabel($workflow),
                'status_bucket' => $bucket,
                'created_at' => $task->created_at ? Carbon::parse($task->created_at)->format('d-m-Y') : '—',
                'end_date' => ! empty($task->end_date) ? Carbon::parse($task->end_date)->format('d-m-Y') : '—',
            ];
        }

        $attendance_score = $working_days > 0
            ? min(100, round(($present_days / $working_days) * 100, 2))
            : 0;
        $task_completion_score = $task_stats['total'] > 0
            ? min(100, round(($task_stats['complete'] / $task_stats['total']) * 100, 2))
            : 100;

        return [
            'period_label' => $start_date->format('F Y'),
            'period_start' => $start_date->format('d-m-Y'),
            'period_end' => $end_date->format('d-m-Y'),
            'working_days' => $working_days,
            'present_days' => $present_days,
            'absent_days' => max(0, $working_days - $present_days),
            'attendance_score' => $attendance_score,
            'attendance_records' => $attendance_records,
            'task_stats' => $task_stats,
            'task_items' => $task_items,
            'task_completion_score' => $task_completion_score,
        ];
    }

    /**
     * Calculate attendance score based on attendance data.
     */
    private function calculateAttendanceScore($business_id, $user_id, $month, $year)
    {
        $start_date = Carbon::createFromFormat('Y-m', $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT))->startOfMonth();
        $end_date = $start_date->copy()->endOfMonth();
        
        $working_days = $start_date->diffInWeekdays($end_date) + 1;
        
        $present_days = EssentialsAttendance::where('business_id', $business_id)
            ->where('user_id', $user_id)
            ->whereBetween('clock_in_time', [$start_date, $end_date])
            ->count();
        
        if ($working_days == 0) return 0;
        
        $attendance_percentage = ($present_days / $working_days) * 100;
        return min(100, $attendance_percentage);
    }

    /**
     * Calculate task completion score.
     */
    private function calculateTaskCompletionScore($business_id, $user_id, $month, $year)
    {
        $start_date = Carbon::createFromFormat('Y-m', $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT))->startOfMonth();
        $end_date = $start_date->copy()->endOfMonth();

        $tasks = ProjectTask::whereHas('project', function ($q) use ($business_id) {
            $q->where('business_id', $business_id);
        })->where(function ($q) use ($user_id) {
            $q->where('user_id', $user_id)->orWhereHas('users', function ($uq) use ($user_id) {
                $uq->where('users.id', $user_id);
            });
        })
            ->whereBetween('created_at', [$start_date, $end_date])
            ->get();

        if ($tasks->isEmpty()) {
            return 100;
        }

        $completed_tasks = $tasks->filter(function ($task) {
            return (int) ($task->status ?? 0) === 1
                || ProjectTaskStatusTimingUtil::resolveWorkflowStatus($task) === 'complete';
        })->count();

        return min(100, round(($completed_tasks / $tasks->count()) * 100, 2));
    }

    /**
     * Get CSS class for grade display.
     */
    private function getGradeClass($grade)
    {
        switch ($grade) {
            case 'A+':
            case 'A':
                return 'label-success';
            case 'B+':
            case 'B':
                return 'label-info';
            case 'C+':
            case 'C':
                return 'label-warning';
            case 'D':
            case 'F':
                return 'label-danger';
            default:
                return 'label-default';
        }
    }
}