<?php

namespace App\Http\Controllers;

use App\BusinessLocation;
use App\Charts\CommonChart;
use App\Currency;
use App\Media;
use App\Transaction;
use App\User;
use App\Utils\BusinessUtil;
use App\Utils\ModuleUtil;
use App\Utils\RestaurantUtil;
use App\Utils\TransactionUtil;
use App\Utils\ProductUtil;
use App\Utils\Util;
use App\VariationLocationDetails;
use Datatables;
use DB;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Notifications\DatabaseNotification;

class HomeController extends Controller
{
    /**
     * All Utils instance.
     */
    protected $businessUtil;

    protected $transactionUtil;

    protected $moduleUtil;

    protected $commonUtil;

    protected $restUtil;
    protected $productUtil;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(
        BusinessUtil $businessUtil,
        TransactionUtil $transactionUtil,
        ModuleUtil $moduleUtil,
        Util $commonUtil,
        RestaurantUtil $restUtil,
        ProductUtil $productUtil
    ) {
        $this->businessUtil = $businessUtil;
        $this->transactionUtil = $transactionUtil;
        $this->moduleUtil = $moduleUtil;
        $this->commonUtil = $commonUtil;
        $this->restUtil = $restUtil;
        $this->productUtil = $productUtil;
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $user = auth()->user();
        if ($user->user_type == 'user_customer') {
            return redirect()->action([\Modules\Crm\Http\Controllers\DashboardController::class, 'index']);
        }

        $business_id = request()->session()->get('user.business_id');

        $is_admin = $this->businessUtil->is_admin(auth()->user());

        // Fetch "In Review" tasks for Project Checklist if user is Admin, Project Lead, or Observer
        $current_user_id = $user->id;
        $is_admin_checklist = $user->hasRole('Admin#'.$business_id) || $user->can('superadmin') || ($user->roleId ?? 0) == 1 || ($user->roleId ?? 0) == 14;
        
        $is_project_lead_any = \App\ProjectChecklist::where('business_id', $business_id)->where('project_lead_id', $current_user_id)->exists();
        $is_observer_any = \App\ProjectChecklist::where('business_id', $business_id)->whereHas('observers', function($q) use ($current_user_id) {
            $q->where('users.id', $current_user_id);
        })->exists();

        $show_in_review_section = $is_admin_checklist || $is_project_lead_any || $is_observer_any;
        $in_review_tasks = collect();

        if ($show_in_review_section) {
            $in_review_query = \App\ProjectTask::with(['project.projectLead', 'project.observers', 'assignedUser'])
                ->whereHas('project', function ($q) use ($business_id) {
                    $q->where('business_id', $business_id);
                })
                ->where('status', 0)
                ->where('review_status', 'in_review');

            if (!$is_admin_checklist) {
                // Filter by projects where user is lead or observer
                $in_review_query->whereHas('project', function ($q) use ($current_user_id) {
                    $q->where('project_lead_id', $current_user_id)
                        ->orWhereHas('observers', function ($oq) use ($current_user_id) {
                            $oq->where('users.id', $current_user_id);
                        });
                });
            }

            $in_review_tasks = $in_review_query->orderBy('created_at', 'desc')->get();
        }

        if (! auth()->user()->can('dashboard.data')) {
            $birthdays = $this->getTodaysBirthdays($business_id);

            $attendance_dashboard = $this->getDashboardAttendanceData($business_id);
            $attendance = $attendance_dashboard['attendance'];
            $can_view_all_attendance = $attendance_dashboard['can_view_all_attendance'];
            $present_users = $attendance_dashboard['present_users'];
            $absent_users = $attendance_dashboard['absent_users'];

            return view('home.index', compact(
                'birthdays',
                'show_in_review_section',
                'in_review_tasks',
                'attendance',
                'can_view_all_attendance',
                'present_users',
                'absent_users'
            ));
        }

        // Sales charts & profit/loss widgets are disabled on home.index; avoid heavy queries on page load.
        $common_settings = ! empty(session('business.common_settings')) ? session('business.common_settings') : [];
        $all_locations = [];
        $widgets = [];

        // Fetch Attendance for current user / all users (if permitted) for today
        $attendance_dashboard = $this->getDashboardAttendanceData($business_id);
        $attendance = $attendance_dashboard['attendance'];
        $can_view_all_attendance = $attendance_dashboard['can_view_all_attendance'];
        $present_users = $attendance_dashboard['present_users'];
        $absent_users = $attendance_dashboard['absent_users'];

        // Fetch Birthdays (active employees only)
        $birthdays = $this->getTodaysBirthdays($business_id);

        return view('home.index', compact('widgets', 'all_locations', 'common_settings', 'is_admin', 'attendance', 'birthdays', 'show_in_review_section', 'in_review_tasks', 'can_view_all_attendance', 'present_users', 'absent_users'));
    }

    /**
     * Fetch active employees celebrating a birthday today.
     */
    protected function getTodaysBirthdays($business_id)
    {
        $today = \Carbon\Carbon::now(session('business.time_zone') ?: config('app.timezone'));

        return User::with('department')
            ->where('business_id', $business_id)
            ->user()
            ->active()
            ->notLeft()
            ->whereNotNull('dob')
            ->whereMonth('dob', $today->month)
            ->whereDay('dob', $today->day)
            ->orderBy('first_name')
            ->get();
    }

    /**
     * Own attendance + present/absent lists for users with view-all attendance permission.
     */
    protected function getDashboardAttendanceData($business_id)
    {
        $attendance = null;
        $can_view_all_attendance = false;
        $present_users = collect();
        $absent_users = collect();

        if (! $this->moduleUtil->isModuleInstalled('Essentials')) {
            return compact('attendance', 'can_view_all_attendance', 'present_users', 'absent_users');
        }

        $today = \Carbon\Carbon::today();
        $today_start = $today->copy()->startOfDay();
        $today_end = $today->copy()->endOfDay();

        $attendance = \Modules\Essentials\Entities\EssentialsAttendance::where('user_id', auth()->user()->id)
            ->whereBetween('clock_in_time', [$today_start, $today_end])
            ->first();

        $can_view_all_attendance = auth()->user()->can('essentials.crud_all_attendance');

        if ($can_view_all_attendance) {
            $work_locations_map = \App\BusinessLocation::where('business_id', $business_id)
                ->pluck('name', 'id')
                ->toArray();

            $present_users = \Modules\Essentials\Entities\EssentialsAttendance::with(['employee.department'])
                ->where('business_id', $business_id)
                ->whereBetween('clock_in_time', [$today_start, $today_end])
                ->whereHas('employee', function ($q) {
                    $q->user()->active()->notLeft();
                })
                ->orderBy('clock_in_time', 'asc')
                ->get()
                ->unique('user_id')
                ->values();

            foreach ($present_users as $p_row) {
                if (! empty($p_row->employee)) {
                    $loc_id = $p_row->employee->location_id ?? null;
                    $p_row->employee->work_mode_name = (! empty($loc_id) && ! empty($work_locations_map[$loc_id]))
                        ? $work_locations_map[$loc_id]
                        : __('report.all_locations');
                }
            }

            $present_user_ids = $present_users->pluck('user_id')->all();

            $absent_users = User::with('department')
                ->where('business_id', $business_id)
                ->user()
                ->active()
                ->notLeft()
                ->whereNotIn('id', $present_user_ids)
                ->orderBy('first_name')
                ->get();

            foreach ($absent_users as $a_user) {
                $loc_id = $a_user->location_id ?? null;
                $a_user->work_mode_name = (! empty($loc_id) && ! empty($work_locations_map[$loc_id]))
                    ? $work_locations_map[$loc_id]
                    : __('report.all_locations');
            }
        }

        return compact('attendance', 'can_view_all_attendance', 'present_users', 'absent_users');
    }

    /**
     * Return daily employee attendance log (all active employees for a date)
     * or a single employee's past attendance history (?user_id=X&days=30).
     * Rule: >= 6h (360m) => Full Day; 5h to < 6h (300m..359m) => Present; > 0 to < 5h (< 300m) => Half Day; No login => Absent.
     */
    public function getEmployeeAttendanceLog(Request $request)
    {
        $business_id = (int) $request->session()->get('user.business_id');
        if (! auth()->user()->can('essentials.crud_all_attendance') && ! $this->businessUtil->is_admin(auth()->user(), $business_id)) {
            abort(403, 'Unauthorized action.');
        }

        if (! $this->moduleUtil->isModuleInstalled('Essentials')) {
            return response()->json(['success' => false, 'msg' => 'Essentials module not installed.'], 404);
        }

        $tz = session('business.time_zone') ?: config('app.timezone');
        $now = \Carbon\Carbon::now($tz);
        $today_str = $now->toDateString();
        $time_fmt = session('business.time_format') == 24 ? 'H:i' : 'h:i A';
        $full_day_threshold_minutes = 6 * 60; // >= 6h = 360 minutes => Full Day
        $half_day_max_minutes = 5 * 60; // < 5h = 300 minutes (when logged in) => Half Day

        $formatDuration = function (int $mins): string {
            $h = intdiv($mins, 60);
            $m = $mins % 60;

            return $h.'h '.str_pad((string) $m, 2, '0', STR_PAD_LEFT).'m';
        };

        $work_locations_map = \App\BusinessLocation::where('business_id', $business_id)
            ->pluck('name', 'id')
            ->toArray();

        // Mode B: Single employee past history (by specific month YYYY-MM or all previous months)
        if ($request->filled('user_id')) {
            $target_user = User::with('department')
                ->where('business_id', $business_id)
                ->findOrFail((int) $request->input('user_id'));

            $month_param = trim((string) $request->input('month', $now->format('Y-m')));
            $today_start = $now->copy()->startOfDay();

            if ($month_param === 'all') {
                $first_att = \Modules\Essentials\Entities\EssentialsAttendance::where('business_id', $business_id)
                    ->where('user_id', $target_user->id)
                    ->min('clock_in_time');
                $first_leave = \Modules\Essentials\Entities\EssentialsLeave::where('business_id', $business_id)
                    ->where('user_id', $target_user->id)
                    ->min('start_date');

                $candidates = array_filter([
                    $first_att ? \Carbon\Carbon::parse($first_att, $tz)->startOfDay() : null,
                    $first_leave ? \Carbon\Carbon::parse($first_leave, $tz)->startOfDay() : null,
                    ! empty($target_user->joining_date) ? \Carbon\Carbon::parse($target_user->joining_date, $tz)->startOfDay() : null,
                ]);
                $start_date = ! empty($candidates)
                    ? collect($candidates)->sort()->first()
                    : $today_start->copy()->subMonths(6)->startOfMonth();
                // Cap range to 365 days max to keep response fast
                $min_allowed = $today_start->copy()->subDays(364);
                if ($start_date->lt($min_allowed)) {
                    $start_date = $min_allowed;
                }
                $end_date = $today_start->copy();
                $month_label = 'All Months ('.$start_date->format('M Y').' – '.$end_date->format('M Y').')';
            } else {
                try {
                    $month_start = \Carbon\Carbon::createFromFormat('Y-m', $month_param, $tz)->startOfMonth();
                } catch (\Throwable $e) {
                    $month_start = $today_start->copy()->startOfMonth();
                    $month_param = $month_start->format('Y-m');
                }
                $start_date = $month_start->copy();
                $month_end = $month_start->copy()->endOfMonth()->startOfDay();
                $end_date = $month_end->gt($today_start) ? $today_start->copy() : $month_end;
                $month_label = $month_start->format('F Y');
            }

            $att_all = \Modules\Essentials\Entities\EssentialsAttendance::where('business_id', $business_id)
                ->where('user_id', $target_user->id)
                ->whereBetween('clock_in_time', [$start_date->copy()->startOfDay(), $end_date->copy()->endOfDay()])
                ->orderBy('clock_in_time', 'asc')
                ->get()
                ->groupBy(function ($row) {
                    return \Carbon\Carbon::parse($row->clock_in_time)->toDateString();
                });

            $leaves_all = \Modules\Essentials\Entities\EssentialsLeave::with('leave_type')
                ->where('business_id', $business_id)
                ->where('user_id', $target_user->id)
                ->where('status', 'approved')
                ->whereDate('start_date', '<=', $end_date->toDateString())
                ->whereDate('end_date', '>=', $start_date->toDateString())
                ->get();

            $history = [];
            $summary = ['present' => 0, 'half_day' => 0, 'leave' => 0, 'absent' => 0];

            for ($cursor = $end_date->copy(); $cursor->gte($start_date); $cursor->subDay()) {
                $d_str = $cursor->toDateString();
                $day_rows = $att_all->get($d_str, collect());
                $day_leave = $leaves_all->first(function ($lv) use ($d_str) {
                    return \Carbon\Carbon::parse($lv->start_date)->toDateString() <= $d_str
                        && \Carbon\Carbon::parse($lv->end_date)->toDateString() >= $d_str;
                });

                $login_time = '-';
                $logout_time = '-';
                $total_time = '-';
                $total_minutes = 0;

                if ($day_rows->isNotEmpty()) {
                    $first_in = \Carbon\Carbon::parse($day_rows->first()->clock_in_time);
                    $login_time = $first_in->format($time_fmt);

                    $has_open = false;
                    $last_out_obj = null;
                    foreach ($day_rows as $r) {
                        $in_t = \Carbon\Carbon::parse($r->clock_in_time);
                        if (! empty($r->clock_out_time)) {
                            $out_t = \Carbon\Carbon::parse($r->clock_out_time);
                            if ($out_t->gt($in_t)) {
                                $total_minutes += $in_t->diffInMinutes($out_t);
                            }
                            if (! $last_out_obj || $out_t->gt($last_out_obj)) {
                                $last_out_obj = $out_t;
                            }
                        } else {
                            $has_open = true;
                            if ($d_str === $today_str && $now->gt($in_t)) {
                                $total_minutes += $in_t->diffInMinutes($now);
                            }
                        }
                    }

                    $logout_time = $has_open
                        ? ($d_str === $today_str ? 'Still Clocked In' : ($last_out_obj ? $last_out_obj->format($time_fmt) : 'Not Clocked Out'))
                        : ($last_out_obj ? $last_out_obj->format($time_fmt) : '-');
                    $total_time = $formatDuration($total_minutes);

                    if ($has_open && $d_str === $today_str) {
                        if ($total_minutes >= $full_day_threshold_minutes) {
                            $status = 'Full Day';
                        } else {
                            $status = 'Clocked In';
                        }
                        $summary['present']++;
                    } elseif ($total_minutes >= $full_day_threshold_minutes) {
                        $status = 'Full Day';
                        $summary['present']++;
                    } elseif ($total_minutes >= $half_day_max_minutes) {
                        $status = 'Present';
                        $summary['present']++;
                    } elseif ($total_minutes > 0) {
                        $status = 'Half Day';
                        $summary['half_day']++;
                    } elseif ($day_leave) {
                        $leave_type_name = optional($day_leave->leave_type)->leave_type;
                        $status = $leave_type_name ? ('Leave ('.$leave_type_name.')') : 'Leave';
                        $summary['leave']++;
                    } else {
                        $status = 'Absent';
                        $summary['absent']++;
                    }
                } elseif ($day_leave) {
                    $leave_type_name = optional($day_leave->leave_type)->leave_type;
                    $status = $leave_type_name ? ('Leave ('.$leave_type_name.')') : 'Leave';
                    $summary['leave']++;
                } else {
                    $status = 'Absent';
                    $summary['absent']++;
                }

                $history[] = [
                    'date' => $cursor->format('d-m-Y'),
                    'day' => $cursor->format('D'),
                    'login_time' => $login_time,
                    'logout_time' => $logout_time,
                    'total_time' => $total_time,
                    'status' => $status,
                ];
            }

            $loc_id = $target_user->location_id ?? null;
            $emp_name = $target_user->user_full_name ?: trim(($target_user->first_name ?? '').' '.($target_user->last_name ?? ''));
            $dept_str = optional($target_user->department)->name ?: '-';
            $work_mode_str = (! empty($loc_id) && ! empty($work_locations_map[$loc_id])) ? $work_locations_map[$loc_id] : __('report.all_locations');

            if ($request->boolean('download')) {
                $safe_emp = preg_replace('/[^A-Za-z0-9_\-]+/', '_', trim($emp_name)) ?: ('employee_'.$target_user->id);
                $safe_period = preg_replace('/[^A-Za-z0-9_\-]+/', '_', (string) ($month_param ?: 'month'));
                $filename = "Attendance_{$safe_emp}_{$safe_period}.csv";
                $chronological_rows = array_reverse($history);

                return response()->streamDownload(function () use ($emp_name, $dept_str, $work_mode_str, $month_label, $summary, $chronological_rows) {
                    $out = fopen('php://output', 'w');
                    // UTF-8 BOM for Microsoft Excel compatibility
                    fwrite($out, "\xEF\xBB\xBF");
                    fputcsv($out, ['Employee', $emp_name, 'Department', $dept_str, 'Work Mode', $work_mode_str]);
                    fputcsv($out, [
                        'Period', $month_label,
                        'Full Day / Present (6h+)', $summary['present'] ?? 0,
                        'Half Day (< 5h)', $summary['half_day'] ?? 0,
                        'Leave', $summary['leave'] ?? 0,
                        'Absent', $summary['absent'] ?? 0,
                    ]);
                    fputcsv($out, []);
                    fputcsv($out, ['Date', 'Day', 'Login Time', 'Logout Time', 'Total Time', 'Status']);
                    foreach ($chronological_rows as $hr) {
                        fputcsv($out, [
                            $hr['date'],
                            $hr['day'],
                            $hr['login_time'],
                            $hr['logout_time'],
                            $hr['total_time'],
                            $hr['status'],
                        ]);
                    }
                    fclose($out);
                }, $filename, [
                    'Content-Type' => 'text/csv; charset=UTF-8',
                ]);
            }

            return response()->json([
                'success' => true,
                'user_name' => $emp_name,
                'department' => $dept_str,
                'work_mode' => $work_mode_str,
                'month' => $month_param,
                'month_label' => $month_label,
                'summary' => $summary,
                'history' => $history,
            ]);
        }

        // Mode C: Day-by-day Attendance Summary Totals for any selected month (?monthly_summary=1&month=YYYY-MM)
        if ($request->boolean('monthly_summary')) {
            $month_param = trim((string) $request->input('month', $now->format('Y-m')));
            try {
                $m_carbon = \Carbon\Carbon::createFromFormat('Y-m', $month_param, $tz)->startOfMonth();
            } catch (\Throwable $e) {
                $m_carbon = $now->copy()->startOfMonth();
                $month_param = $m_carbon->format('Y-m');
            }

            $m_start = $m_carbon->copy()->startOfMonth();
            $m_end = $m_carbon->copy()->endOfMonth();
            if ($m_end->gt($now->copy()->endOfDay())) {
                $m_end = $now->copy()->endOfDay();
            }
            $m_label = $m_carbon->format('F Y');

            $active_users = User::where('business_id', $business_id)
                ->user()
                ->active()
                ->notLeft()
                ->get(['id']);
            $active_user_ids = $active_users->pluck('id')->all();
            $total_emp_count = count($active_user_ids);

            $att_month = \Modules\Essentials\Entities\EssentialsAttendance::where('business_id', $business_id)
                ->whereIn('user_id', $active_user_ids)
                ->whereBetween('clock_in_time', [$m_start->copy()->startOfDay(), $m_end->copy()->endOfDay()])
                ->get(['user_id', 'clock_in_time', 'clock_out_time']);

            // Group attendances by date -> user_id
            $att_by_date_user = [];
            foreach ($att_month as $ar) {
                $dk = \Carbon\Carbon::parse($ar->clock_in_time)->toDateString();
                $att_by_date_user[$dk][$ar->user_id][] = $ar;
            }

            $leaves_month = \Modules\Essentials\Entities\EssentialsLeave::where('business_id', $business_id)
                ->whereIn('user_id', $active_user_ids)
                ->where('status', 'approved')
                ->whereDate('start_date', '<=', $m_end->toDateString())
                ->whereDate('end_date', '>=', $m_start->toDateString())
                ->get(['user_id', 'start_date', 'end_date']);

            $days_list = [];
            $month_totals = ['present' => 0, 'half_day' => 0, 'leave' => 0, 'absent' => 0];

            for ($cur = $m_end->copy()->startOfDay(); $cur->gte($m_start); $cur->subDay()) {
                $dk = $cur->toDateString();
                $day_att_map = $att_by_date_user[$dk] ?? [];

                // Active approved leaves on $dk
                $leave_uids = [];
                foreach ($leaves_month as $lv) {
                    if (\Carbon\Carbon::parse($lv->start_date)->toDateString() <= $dk
                        && \Carbon\Carbon::parse($lv->end_date)->toDateString() >= $dk) {
                        $leave_uids[$lv->user_id] = true;
                    }
                }

                $d_present = 0;
                $d_half = 0;
                $d_leave = 0;
                $d_absent = 0;

                foreach ($active_user_ids as $uid) {
                    $u_atts = $day_att_map[$uid] ?? [];
                    $has_leave = isset($leave_uids[$uid]);

                    if (! empty($u_atts)) {
                        $mins = 0;
                        $has_open = false;
                        foreach ($u_atts as $ar) {
                            $in_t = \Carbon\Carbon::parse($ar->clock_in_time);
                            if (! empty($ar->clock_out_time)) {
                                $out_t = \Carbon\Carbon::parse($ar->clock_out_time);
                                if ($out_t->gt($in_t)) {
                                    $mins += $in_t->diffInMinutes($out_t);
                                }
                            } else {
                                $has_open = true;
                                if ($dk === $today_str && $now->gt($in_t)) {
                                    $mins += $in_t->diffInMinutes($now);
                                }
                            }
                        }

                        if (($has_open && $dk === $today_str) || $mins >= $half_day_max_minutes) {
                            $d_present++;
                        } elseif ($mins > 0) {
                            $d_half++;
                        } elseif ($has_leave) {
                            $d_leave++;
                        } else {
                            $d_absent++;
                        }
                    } elseif ($has_leave) {
                        $d_leave++;
                    } else {
                        $d_absent++;
                    }
                }

                $month_totals['present'] += $d_present;
                $month_totals['half_day'] += $d_half;
                $month_totals['leave'] += $d_leave;
                $month_totals['absent'] += $d_absent;

                $days_list[] = [
                    'date' => $dk,
                    'date_display' => $cur->format('d-m-Y (D)'),
                    'total' => $total_emp_count,
                    'present' => $d_present,
                    'half_day' => $d_half,
                    'leave' => $d_leave,
                    'absent' => $d_absent,
                ];
            }

            if ($request->boolean('download')) {
                $filename = "Attendance_Monthly_Summary_{$month_param}.csv";
                $chrono = array_reverse($days_list);

                return response()->streamDownload(function () use ($m_label, $total_emp_count, $month_totals, $chrono) {
                    $out = fopen('php://output', 'w');
                    fwrite($out, "\xEF\xBB\xBF");
                    fputcsv($out, ['Attendance Monthly Summary', $m_label, 'Active Employees', $total_emp_count]);
                    fputcsv($out, []);
                    fputcsv($out, ['Date', 'Total Employees', 'Full Day / Present (6h+)', 'Half Day (< 5h)', 'On Leave', 'Absent']);
                    foreach ($chrono as $dr) {
                        fputcsv($out, [
                            $dr['date_display'],
                            $dr['total'],
                            $dr['present'],
                            $dr['half_day'],
                            $dr['leave'],
                            $dr['absent'],
                        ]);
                    }
                    fputcsv($out, []);
                    fputcsv($out, [
                        'Month Total (Days Sum)',
                        $total_emp_count,
                        $month_totals['present'],
                        $month_totals['half_day'],
                        $month_totals['leave'],
                        $month_totals['absent'],
                    ]);
                    fclose($out);
                }, $filename, [
                    'Content-Type' => 'text/csv; charset=UTF-8',
                ]);
            }

            return response()->json([
                'success' => true,
                'month' => $month_param,
                'month_label' => $m_label,
                'days' => $days_list,
                'month_totals' => $month_totals,
            ]);
        }

        // Mode A: All active employees for selected date
        $selected_date = $request->filled('date')
            ? \Carbon\Carbon::parse($request->input('date'), $tz)->startOfDay()
            : $now->copy()->startOfDay();
        $date_str = $selected_date->toDateString();

        $active_users = User::with('department')
            ->where('business_id', $business_id)
            ->user()
            ->active()
            ->notLeft()
            ->orderBy('first_name')
            ->get();

        $att_by_user = \Modules\Essentials\Entities\EssentialsAttendance::where('business_id', $business_id)
            ->whereBetween('clock_in_time', [$selected_date->copy()->startOfDay(), $selected_date->copy()->endOfDay()])
            ->orderBy('clock_in_time', 'asc')
            ->get()
            ->groupBy('user_id');

        $leaves_by_user = \Modules\Essentials\Entities\EssentialsLeave::with('leave_type')
            ->where('business_id', $business_id)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $date_str)
            ->whereDate('end_date', '>=', $date_str)
            ->get()
            ->keyBy('user_id');

        $counts = ['present' => 0, 'half_day' => 0, 'leave' => 0, 'absent' => 0, 'total' => $active_users->count()];
        $rows = [];

        foreach ($active_users as $u) {
            $u_rows = $att_by_user->get($u->id, collect());
            $u_leave = $leaves_by_user->get($u->id);

            $login_time = '-';
            $logout_time = '-';
            $total_time = '-';
            $total_minutes = 0;
            $status_key = 'absent';
            $status_label = 'Absent';

            if ($u_rows->isNotEmpty()) {
                $first_in = \Carbon\Carbon::parse($u_rows->first()->clock_in_time);
                $login_time = $first_in->format($time_fmt);

                $has_open = false;
                $last_out_obj = null;
                foreach ($u_rows as $r) {
                    $in_t = \Carbon\Carbon::parse($r->clock_in_time);
                    if (! empty($r->clock_out_time)) {
                        $out_t = \Carbon\Carbon::parse($r->clock_out_time);
                        if ($out_t->gt($in_t)) {
                            $total_minutes += $in_t->diffInMinutes($out_t);
                        }
                        if (! $last_out_obj || $out_t->gt($last_out_obj)) {
                            $last_out_obj = $out_t;
                        }
                    } else {
                        $has_open = true;
                        if ($date_str === $today_str && $now->gt($in_t)) {
                            $total_minutes += $in_t->diffInMinutes($now);
                        }
                    }
                }

                $logout_time = $has_open
                    ? ($date_str === $today_str ? 'Still Clocked In' : ($last_out_obj ? $last_out_obj->format($time_fmt) : 'Not Clocked Out'))
                    : ($last_out_obj ? $last_out_obj->format($time_fmt) : '-');
                $total_time = $formatDuration($total_minutes);

                if ($has_open && $date_str === $today_str) {
                    $status_key = 'present';
                    $status_label = $total_minutes >= $full_day_threshold_minutes ? 'Full Day' : 'Clocked In';
                    $counts['present']++;
                } elseif ($total_minutes >= $full_day_threshold_minutes) {
                    $status_key = 'present';
                    $status_label = 'Full Day';
                    $counts['present']++;
                } elseif ($total_minutes >= $half_day_max_minutes) {
                    $status_key = 'present';
                    $status_label = 'Present';
                    $counts['present']++;
                } elseif ($total_minutes > 0) {
                    $status_key = 'half_day';
                    $status_label = 'Half Day';
                    $counts['half_day']++;
                } elseif ($u_leave) {
                    $status_key = 'leave';
                    $leave_type_name = optional($u_leave->leave_type)->leave_type;
                    $status_label = $leave_type_name ? ('Leave ('.$leave_type_name.')') : 'Leave';
                    $counts['leave']++;
                } else {
                    $status_key = 'absent';
                    $status_label = 'Absent';
                    $counts['absent']++;
                }
            } elseif ($u_leave) {
                $status_key = 'leave';
                $leave_type_name = optional($u_leave->leave_type)->leave_type;
                $status_label = $leave_type_name ? ('Leave ('.$leave_type_name.')') : 'Leave';
                $counts['leave']++;
            } else {
                $status_key = 'absent';
                $status_label = 'Absent';
                $counts['absent']++;
            }

            $loc_id = $u->location_id ?? null;
            $rows[] = [
                'user_id' => $u->id,
                'name' => $u->user_full_name ?: trim(($u->first_name ?? '').' '.($u->last_name ?? '')),
                'department' => optional($u->department)->name ?: '-',
                'work_mode' => (! empty($loc_id) && ! empty($work_locations_map[$loc_id])) ? $work_locations_map[$loc_id] : __('report.all_locations'),
                'login_time' => $login_time,
                'logout_time' => $logout_time,
                'total_time' => $total_time,
                'total_minutes' => $total_minutes,
                'status_key' => $status_key,
                'status_label' => $status_label,
            ];
        }

        $date_display = $selected_date->format('d-m-Y (D)');

        if ($request->boolean('download')) {
            $filename = "Attendance_Summary_{$date_str}.csv";

            return response()->streamDownload(function () use ($date_display, $counts, $rows) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");

                // Summary Totals Table (excluding break)
                fputcsv($out, ['Date', 'Total Employees', 'Full Day / Present (6h+)', 'Half Day (< 5h)', 'Leave', 'Absent']);
                fputcsv($out, [
                    $date_display,
                    $counts['total'] ?? 0,
                    $counts['present'] ?? 0,
                    $counts['half_day'] ?? 0,
                    $counts['leave'] ?? 0,
                    $counts['absent'] ?? 0,
                ]);
                fputcsv($out, []);

                // Employee Breakdown
                fputcsv($out, ['Employee', 'Department', 'Work Mode', 'Login Time', 'Logout Time', 'Total Time', 'Status']);
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r['name'],
                        $r['department'],
                        $r['work_mode'],
                        $r['login_time'],
                        $r['logout_time'],
                        $r['total_time'],
                        $r['status_label'],
                    ]);
                }
                fclose($out);
            }, $filename, [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        return response()->json([
            'success' => true,
            'date' => $date_str,
            'date_display' => $date_display,
            'counts' => $counts,
            'rows' => $rows,
        ]);
    }

    /**
     * Retrieves purchase and sell details for a given time period.
     *
     * @return \Illuminate\Http\Response
     */
    public function getTotals()
    {
        if (request()->ajax()) {
            $start = request()->start;
            $end = request()->end;
            $location_id = request()->location_id;
            $business_id = request()->session()->get('user.business_id');
            
              $permitted_locations = auth()->user()->permitted_locations();
              
           
            $purchase_details = $this->transactionUtil->getPurchaseTotals($business_id, $start, $end, $location_id);

            $sell_details = $this->transactionUtil->getSellTotals($business_id, $start, $end, $location_id);

            $total_ledger_discount = $this->transactionUtil->getTotalLedgerDiscount($business_id, $start, $end);

            $purchase_details['purchase_due'] = $purchase_details['purchase_due'] - $total_ledger_discount['total_purchase_discount'];

            $transaction_types = [
                'purchase_return', 'sell_return', 'expense',
            ];

            $transaction_totals = $this->transactionUtil->getTransactionTotals(
                $business_id,
                $transaction_types,
                $start,
                $end,
                $location_id
            );

            $total_purchase_inc_tax = ! empty($purchase_details['total_purchase_inc_tax']) ? $purchase_details['total_purchase_inc_tax'] : 0;
            $total_purchase_return_inc_tax = $transaction_totals['total_purchase_return_inc_tax'];

            $output = $purchase_details;
            $output['total_purchase'] = $total_purchase_inc_tax;
            $output['total_purchase_return'] = $total_purchase_return_inc_tax;
            $output['total_purchase_return_paid'] = $this->transactionUtil->getTotalPurchaseReturnPaid($business_id, $start, $end, $location_id);

            $total_sell_inc_tax = ! empty($sell_details['total_sell_inc_tax']) ? $sell_details['total_sell_inc_tax'] : 0;
            $total_sell_return_inc_tax = ! empty($transaction_totals['total_sell_return_inc_tax']) ? $transaction_totals['total_sell_return_inc_tax'] : 0;
            $output['total_sell_return_paid'] = $this->transactionUtil->getTotalSellReturnPaid($business_id, $start, $end, $location_id);

            $output['total_sell'] = $total_sell_inc_tax;
            
           
            
            $sell_detailsnew = $this->transactionUtil->getSellTotals($business_id, date('Y-m-d'), date('Y-m-d'), $location_id);
            $total_sell_inc_taxnew = ! empty($sell_detailsnew['total_sell_inc_tax']) ? $sell_detailsnew['total_sell_inc_tax'] : 0;



            $output['today_sell'] = $total_sell_inc_taxnew;
            
            
            // Get the current date
            $currentDate = \Carbon::now();
            
            // Get the first day of the current month
            $firstDayOfMonth = $currentDate->copy()->startOfMonth();
            
            // Get the last day of the current month
            $lastDayOfMonth = $currentDate->copy()->endOfMonth();
            
            $firstDayFormatted = $firstDayOfMonth->toDateString();
            $lastDayFormatted = $lastDayOfMonth->toDateString();
            
            $output['f1']=$firstDayFormatted;
            $output['f2']=$lastDayFormatted;
  

              $sell_detailsnew1 = $this->transactionUtil->getSellTotals($business_id, $firstDayFormatted, $lastDayFormatted, $location_id);
            $total_sell_inc_taxnew1 = ! empty($sell_detailsnew1['total_sell_inc_tax']) ? $sell_detailsnew1['total_sell_inc_tax'] : 0;



            $output['monthly_sell'] = $total_sell_inc_taxnew1;

            $output['total_sell_return'] = $total_sell_return_inc_tax;

            $output['invoice_due'] = $sell_details['invoice_due'] - $total_ledger_discount['total_sell_discount'];
            $output['total_expense'] = $transaction_totals['total_expense'];

            //NET = TOTAL SALES - INVOICE DUE - EXPENSE
            $output['net'] = $output['total_sell'] - $output['total_purchase'] - $output['total_expense'];
            
         
                $data = $this->transactionUtil->getProfitLossDetails($business_id, $location_id, $start, $end,  $user_id = null, $permitted_locations);
                $output['data'] = $data;

    $output['closing_stock_by_sp'] = $this->transactionUtil->getOpeningClosingStockhome(
            $business_id,
            $end,
            $location_id,
            false,
            true,
            $filters= null,
            $permitted_locations
        );

            return $output;
        }
    }

    /**
     * Retrieves sell products whose available quntity is less than alert quntity.
     *
     * @return \Illuminate\Http\Response
     */
    public function getProductStockAlert()
    {
        if (request()->ajax()) {
            $business_id = request()->session()->get('user.business_id');
            $permitted_locations = auth()->user()->permitted_locations();
            $products = $this->productUtil->getProductAlert($business_id, $permitted_locations);

            return Datatables::of($products)
                ->editColumn('product', function ($row) {
                    if ($row->type == 'single') {
                        return $row->product.' ('.$row->sku.')';
                    } else {
                        return $row->product.' - '.$row->product_variation.' - '.$row->variation.' ('.$row->sub_sku.')';
                    }
                })
                ->editColumn('stock', function ($row) {
                    $stock = $row->stock ? $row->stock : 0;

                    return '<span data-is_quantity="true" class="display_currency" data-currency_symbol=false>'.(float) $stock.'</span> '.$row->unit;
                })
                ->removeColumn('sku')
                ->removeColumn('sub_sku')
                ->removeColumn('unit')
                ->removeColumn('type')
                ->removeColumn('product_variation')
                ->removeColumn('variation')
                ->rawColumns([2])
                ->make(false);
        }
    }

    /**
     * Retrieves payment dues for the purchases.
     *
     * @return \Illuminate\Http\Response
     */
    public function getPurchasePaymentDues()
    {
        if (request()->ajax()) {
            $business_id = request()->session()->get('user.business_id');
            $today = \Carbon::now()->format('Y-m-d H:i:s');

            $query = Transaction::join(
                'contacts as c',
                'transactions.contact_id',
                '=',
                'c.id'
            )
                    ->leftJoin(
                        'transaction_payments as tp',
                        'transactions.id',
                        '=',
                        'tp.transaction_id'
                    )
                    ->where('transactions.business_id', $business_id)
                    ->where('transactions.type', 'purchase')
                    ->where('transactions.payment_status', '!=', 'paid')
                    ->whereRaw("DATEDIFF( DATE_ADD( transaction_date, INTERVAL IF(transactions.pay_term_type = 'days', transactions.pay_term_number, 30 * transactions.pay_term_number) DAY), '$today') <= 7");

            //Check for permitted locations of a user
            $permitted_locations = auth()->user()->permitted_locations();
            if ($permitted_locations != 'all') {
                $query->whereIn('transactions.location_id', $permitted_locations);
            }

            if (! empty(request()->input('location_id'))) {
                $query->where('transactions.location_id', request()->input('location_id'));
            }

            $dues = $query->select(
                'transactions.id as id',
                'c.name as supplier',
                'c.supplier_business_name',
                'ref_no',
                'final_total',
                DB::raw('SUM(tp.amount) as total_paid')
            )
                        ->groupBy('transactions.id');

            return Datatables::of($dues)
                ->addColumn('due', function ($row) {
                    $total_paid = ! empty($row->total_paid) ? $row->total_paid : 0;
                    $due = $row->final_total - $total_paid;

                    return '<span class="display_currency" data-currency_symbol="true">'.
                    $due.'</span>';
                })
                ->addColumn('action', '@can("purchase.create") <a href="{{action([\App\Http\Controllers\TransactionPaymentController::class, \'addPayment\'], [$id])}}" class="btn btn-xs btn-success add_payment_modal"><i class="fas fa-money-bill-alt"></i> @lang("purchase.add_payment")</a> @endcan')
                ->removeColumn('supplier_business_name')
                ->editColumn('supplier', '@if(!empty($supplier_business_name)) {{$supplier_business_name}}, <br> @endif {{$supplier}}')
                ->editColumn('ref_no', function ($row) {
                    if (auth()->user()->can('purchase.view')) {
                        return  '<a href="#" data-href="'.action([\App\Http\Controllers\PurchaseController::class, 'show'], [$row->id]).'"
                                    class="btn-modal" data-container=".view_modal">'.$row->ref_no.'</a>';
                    }

                    return $row->ref_no;
                })
                ->removeColumn('id')
                ->removeColumn('final_total')
                ->removeColumn('total_paid')
                ->rawColumns([0, 1, 2, 3])
                ->make(false);
        }
    }

    /**
     * Retrieves payment dues for the purchases.
     *
     * @return \Illuminate\Http\Response
     */
    public function getSalesPaymentDues()
    {
        if (request()->ajax()) {
            $business_id = request()->session()->get('user.business_id');
            $today = \Carbon::now()->format('Y-m-d H:i:s');

            $query = Transaction::join(
                'contacts as c',
                'transactions.contact_id',
                '=',
                'c.id'
            )
                    ->leftJoin(
                        'transaction_payments as tp',
                        'transactions.id',
                        '=',
                        'tp.transaction_id'
                    )
                    ->where('transactions.business_id', $business_id)
                    ->where('transactions.type', 'sell')
                    ->where('transactions.payment_status', '!=', 'paid')
                    ->whereNotNull('transactions.pay_term_number')
                    ->whereNotNull('transactions.pay_term_type')
                    ->whereRaw("DATEDIFF( DATE_ADD( transaction_date, INTERVAL IF(transactions.pay_term_type = 'days', transactions.pay_term_number, 30 * transactions.pay_term_number) DAY), '$today') <= 7");

            //Check for permitted locations of a user
            $permitted_locations = auth()->user()->permitted_locations();
            if ($permitted_locations != 'all') {
                $query->whereIn('transactions.location_id', $permitted_locations);
            }

            if (! empty(request()->input('location_id'))) {
                $query->where('transactions.location_id', request()->input('location_id'));
            }

            $dues = $query->select(
                'transactions.id as id',
                'c.name as customer',
                'c.supplier_business_name',
                'transactions.invoice_no',
                'final_total',
                DB::raw('SUM(tp.amount) as total_paid')
            )
                        ->groupBy('transactions.id');

            return Datatables::of($dues)
                ->addColumn('due', function ($row) {
                    $total_paid = ! empty($row->total_paid) ? $row->total_paid : 0;
                    $due = $row->final_total - $total_paid;

                    return '<span class="display_currency" data-currency_symbol="true">'.
                    $due.'</span>';
                })
                ->editColumn('invoice_no', function ($row) {
                    if (auth()->user()->can('sell.view')) {
                        return  '<a href="#" data-href="'.action([\App\Http\Controllers\SellController::class, 'show'], [$row->id]).'"
                                    class="btn-modal" data-container=".view_modal">'.$row->invoice_no.'</a>';
                    }

                    return $row->invoice_no;
                })
                ->addColumn('action', '@if(auth()->user()->can("sell.create") || auth()->user()->can("direct_sell.access")) <a href="{{action([\App\Http\Controllers\TransactionPaymentController::class, \'addPayment\'], [$id])}}" class="btn btn-xs btn-success add_payment_modal"><i class="fas fa-money-bill-alt"></i> @lang("purchase.add_payment")</a> @endif')
                ->editColumn('customer', '@if(!empty($supplier_business_name)) {{$supplier_business_name}}, <br> @endif {{$customer}}')
                ->removeColumn('supplier_business_name')
                ->removeColumn('id')
                ->removeColumn('final_total')
                ->removeColumn('total_paid')
                ->rawColumns([0, 1, 2, 3])
                ->make(false);
        }
    }

    public function loadMoreNotifications()
    {
        $user = auth()->user();
        $notifications = $user->notifications()->orderBy('created_at', 'DESC')->paginate(10);

        if (request()->input('page') == 1) {
            $user->unreadNotifications()->update(['read_at' => now()]);
        }

        $visibilityCtx = \App\Utils\AlertVisibilityUtil::buildRestrictionContext($user);
        $notifications_data = $this->commonUtil->parseNotifications($notifications);
        if (! empty($visibilityCtx['restricted'])) {
            $rawItems = $notifications instanceof \Illuminate\Pagination\AbstractPaginator
                ? $notifications->getCollection()->values()
                : collect($notifications)->values();
            $filtered = [];
            foreach (array_values((array) $notifications_data) as $idx => $parsed) {
                $raw = $rawItems->get($idx);
                if ($raw && ! \App\Utils\AlertVisibilityUtil::isNotificationVisibleToUser($raw, $parsed, $visibilityCtx)) {
                    continue;
                }
                $filtered[] = $parsed;
            }
            $notifications_data = $filtered;
        }

        return view('layouts.partials.notification_list', compact('notifications_data'));
    }

    /**
     * Function to count total number of unread notifications
     *
     * @return json
     */
    public function getTotalUnreadNotifications()
    {
        $user = auth()->user();
        if (! $user) {
            return ['total_unread' => 0, 'notification_html' => '', 'latest' => null];
        }

        return \App\Utils\AlertVisibilityUtil::getVisibleUnreadSummary($user, $this->commonUtil);
    }

    private function __chartOptions($title)
    {
        return [
            'yAxis' => [
                'title' => [
                    'text' => $title,
                ],
            ],
            'legend' => [
                'align' => 'right',
                'verticalAlign' => 'top',
                'floating' => true,
                'layout' => 'vertical',
                'padding' => 20,
            ],
        ];
    }

    public function getCalendar()
    {
        $business_id = request()->session()->get('user.business_id');
        $is_admin = $this->restUtil->is_admin(auth()->user(), $business_id);
        $is_superadmin = auth()->user()->can('superadmin');
        if (request()->ajax()) {
            $data = [
                'start_date' => request()->start,
                'end_date' => request()->end,
                'user_id' => ($is_admin || $is_superadmin) && ! empty(request()->user_id) ? request()->user_id : auth()->user()->id,
                'location_id' => ! empty(request()->location_id) ? request()->location_id : null,
                'business_id' => $business_id,
                'events' => request()->events ?? [],
                'color' => '#007FFF',
            ];
            $events = [];

            if (in_array('bookings', $data['events'])) {
                $events = $this->restUtil->getBookingsForCalendar($data);
            }

            $module_events = $this->moduleUtil->getModuleData('calendarEvents', $data);

            foreach ($module_events as $module_event) {
                $events = array_merge($events, $module_event);
            }

            return $events;
        }

        $all_locations = BusinessLocation::forDropdown($business_id)->toArray();
        $users = [];
        if ($is_admin) {
            $users = User::forDropdown($business_id, false);
        }

        $event_types = [
            'bookings' => [
                'label' => __('restaurant.bookings'),
                'color' => '#007FFF',
            ],
        ];
        $module_event_types = $this->moduleUtil->getModuleData('eventTypes');
        foreach ($module_event_types as $module_event_type) {
            $event_types = array_merge($event_types, $module_event_type);
        }

        return view('home.calendar')->with(compact('all_locations', 'users', 'event_types'));
    }

    public function showNotification($id)
    {
        $notification = DatabaseNotification::find($id);

        $data = $notification->data;

        $notification->markAsRead();

        return view('home.notification_modal')->with([
            'notifications' => [$notification],
        ]);
    }

    public function attachMediasToGivenModel(Request $request)
    {
        if ($request->ajax()) {
            try {
                $business_id = request()->session()->get('user.business_id');

                $model_id = $request->input('model_id');
                $model = $request->input('model_type');
                $model_media_type = $request->input('model_media_type');

                DB::beginTransaction();

                //find model to which medias are to be attached
                $model_to_be_attached = $model::where('business_id', $business_id)
                                        ->findOrFail($model_id);

                Media::uploadMedia($business_id, $model_to_be_attached, $request, 'file', false, $model_media_type);

                DB::commit();

                $output = [
                    'success' => true,
                    'msg' => __('lang_v1.success'),
                ];
            } catch (Exception $e) {
                DB::rollBack();

                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                $output = [
                    'success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }

    public function getUserLocation($latlng)
    {
        $latlng_array = explode(',', $latlng);

        $response = $this->moduleUtil->getLocationFromCoordinates($latlng_array[0], $latlng_array[1]);

        return ['address' => $response];
    }


        // san
    

    public function pendingShipments(){

       $user = auth()->user();
        if ($user->user_type == 'user_customer') {
            return redirect()->action([\Modules\Crm\Http\Controllers\DashboardController::class, 'index']);
        }

        $business_id = request()->session()->get('user.business_id');

        $is_admin = $this->businessUtil->is_admin(auth()->user());

        if (! auth()->user()->can('dashboard.data')) {
            return view('home.index');
        }

        $fy = $this->businessUtil->getCurrentFinancialYear($business_id);

        $currency = Currency::where('id', request()->session()->get('business.currency_id'))->first();
        //ensure start date starts from at least 30 days before to get sells last 30 days
        $least_30_days = \Carbon::parse($fy['start'])->subDays(30)->format('Y-m-d');

        //get all sells
        $sells_this_fy = $this->transactionUtil->getSellsCurrentFy($business_id, $least_30_days, $fy['end']);

        $all_locations = BusinessLocation::forDropdown($business_id)->toArray();

        //Chart for sells last 30 days
        
        $all_sell_values = [];
        $dates = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = \Carbon::now()->subDays($i)->format('Y-m-d');
            $dates[] = $date;

            $labels[] = date('j M Y', strtotime($date));

            $total_sell_on_date = $sells_this_fy->where('date', $date)->sum('total_sells');

            if (! empty($total_sell_on_date)) {
                $all_sell_values[] = (float) $total_sell_on_date;
            } else {
                $all_sell_values[] = 0;
            }
        }

        //Group sells by location
        $location_sells = [];
 
        foreach ($all_locations as $loc_id => $loc_name) {
            $values = [];
            foreach ($dates as $date) {
                $total_sell_on_date_location = $sells_this_fy->where('date', $date)->where('location_id', $loc_id)->sum('total_sells');

                if (! empty($total_sell_on_date_location)) {
                    $values[] = (float) $total_sell_on_date_location;
                } else {
                    $values[] = 0;
                }
            }
            $location_sells[$loc_id]['loc_label'] = $loc_name;
            $location_sells[$loc_id]['values'] =  $values;
        }

        $sells_chart_1 = new CommonChart;

        $sells_chart_1->labels($labels)
                        ->options($this->__chartOptions(__(
                            'home.total_sells',
                            ['currency' => $currency->code]
                            )));
 
        if (! empty($location_sells)) {
            foreach ($location_sells as $location_sell) {
                $sells_chart_1->dataset($location_sell['loc_label'], 'line', $location_sell['values']);
            }
        }

        if (count($all_locations) > 1) {
            $sells_chart_1->dataset(__('report.all_locations'), 'line', $all_sell_values) ;
        }

        $labels = [];
        $values = [];
        $date = strtotime($fy['start']);
        $last = date('m-Y', strtotime($fy['end']));
        $fy_months = [];
        do {
            $month_year = date('m-Y', $date);
            $fy_months[] = $month_year;

            $labels[] = \Carbon::createFromFormat('m-Y', $month_year)
                            ->format('M-Y');
            $date = strtotime('+1 month', $date);

            $total_sell_in_month_year = $sells_this_fy->where('yearmonth', $month_year)->sum('total_sells');

            if (! empty($total_sell_in_month_year)) {
                $values[] = (float) $total_sell_in_month_year;
            } else {
                $values[] = 0;
            }
        } while ($month_year != $last);

        $fy_sells_by_location_data = [];

        foreach ($all_locations as $loc_id => $loc_name) {
            $values_data = [];
            foreach ($fy_months as $month) {
                $total_sell_in_month_year_location = $sells_this_fy->where('yearmonth', $month)->where('location_id', $loc_id)->sum('total_sells');

                if (! empty($total_sell_in_month_year_location)) {
                    $values_data[] = (float) $total_sell_in_month_year_location;
                } else {
                    $values_data[] = 0;
                }
            }
            $fy_sells_by_location_data[$loc_id]['loc_label'] = $loc_name;
            $fy_sells_by_location_data[$loc_id]['values'] = $values_data;
        }

        $sells_chart_2 = new CommonChart;
        $sells_chart_2->labels($labels)
                    ->options($this->__chartOptions(__(
                        'home.total_sells',
                        ['currency' => $currency->code]
                            )));
        if (! empty($fy_sells_by_location_data)) {
            foreach ($fy_sells_by_location_data as $location_sell) {
                $sells_chart_2->dataset($location_sell['loc_label'], 'line', $location_sell['values']);
            }
        }
        if (count($all_locations) > 1) {
            $sells_chart_2->dataset(__('report.all_locations'), 'line', $values);
        }

 
    //dd($sells_chart_1);

    // Get current year
    $currentYear = Carbon::now()->year;

    // First date of the current year
    $start_date = Carbon::createFromDate($currentYear, 1, 1)->toDateString();

    // Last date of the current year
    $end_date = Carbon::createFromDate($currentYear, 12, 31)->toDateString();

    $permitted_locations = auth()->user()->permitted_locations();
    $dataaa = $this->transactionUtil->getProfitLossDetails($business_id, $location_id=null, $start_date, $end_date, $user_id=null, $permitted_locations);
       
    return view('home.pendingShipments', compact('sells_chart_1', 'sells_chart_2', 'all_locations'));
 
    } 


    public function productStockAlert(){

           $user = auth()->user();
            if ($user->user_type == 'user_customer') {
                return redirect()->action([\Modules\Crm\Http\Controllers\DashboardController::class, 'index']);
            }

            $business_id = request()->session()->get('user.business_id');

            $is_admin = $this->businessUtil->is_admin(auth()->user());

            if (! auth()->user()->can('dashboard.data')) {
                return view('home.index');
            }

            $fy = $this->businessUtil->getCurrentFinancialYear($business_id);

            $currency = Currency::where('id', request()->session()->get('business.currency_id'))->first();
            //ensure start date starts from at least 30 days before to get sells last 30 days
            $least_30_days = \Carbon::parse($fy['start'])->subDays(30)->format('Y-m-d');

            //get all sells
            $sells_this_fy = $this->transactionUtil->getSellsCurrentFy($business_id, $least_30_days, $fy['end']);

            $all_locations = BusinessLocation::forDropdown($business_id)->toArray();

            //Chart for sells last 30 days
            
            $all_sell_values = [];
            $dates = [];
            for ($i = 6; $i >= 0; $i--) {
                $date = \Carbon::now()->subDays($i)->format('Y-m-d');
                $dates[] = $date;

                $labels[] = date('j M Y', strtotime($date));

                $total_sell_on_date = $sells_this_fy->where('date', $date)->sum('total_sells');

                if (! empty($total_sell_on_date)) {
                    $all_sell_values[] = (float) $total_sell_on_date;
                } else {
                    $all_sell_values[] = 0;
                }
            }

            //Group sells by location
            $location_sells = [];
     
            foreach ($all_locations as $loc_id => $loc_name) {
                $values = [];
                foreach ($dates as $date) {
                    $total_sell_on_date_location = $sells_this_fy->where('date', $date)->where('location_id', $loc_id)->sum('total_sells');

                    if (! empty($total_sell_on_date_location)) {
                        $values[] = (float) $total_sell_on_date_location;
                    } else {
                        $values[] = 0;
                    }
                }
                $location_sells[$loc_id]['loc_label'] = $loc_name;
                $location_sells[$loc_id]['values'] =  $values;
            }

            $sells_chart_1 = new CommonChart;

            $sells_chart_1->labels($labels)
                            ->options($this->__chartOptions(__(
                                'home.total_sells',
                                ['currency' => $currency->code]
                                )));
     
            if (! empty($location_sells)) {
                foreach ($location_sells as $location_sell) {
                    $sells_chart_1->dataset($location_sell['loc_label'], 'line', $location_sell['values']);
                }
            }

            if (count($all_locations) > 1) {
                $sells_chart_1->dataset(__('report.all_locations'), 'line', $all_sell_values) ;
            }

            $labels = [];
            $values = [];
            $date = strtotime($fy['start']);
            $last = date('m-Y', strtotime($fy['end']));
            $fy_months = [];
            do {
                $month_year = date('m-Y', $date);
                $fy_months[] = $month_year;

                $labels[] = \Carbon::createFromFormat('m-Y', $month_year)
                                ->format('M-Y');
                $date = strtotime('+1 month', $date);

                $total_sell_in_month_year = $sells_this_fy->where('yearmonth', $month_year)->sum('total_sells');

                if (! empty($total_sell_in_month_year)) {
                    $values[] = (float) $total_sell_in_month_year;
                } else {
                    $values[] = 0;
                }
            } while ($month_year != $last);

            $fy_sells_by_location_data = [];

            foreach ($all_locations as $loc_id => $loc_name) {
                $values_data = [];
                foreach ($fy_months as $month) {
                    $total_sell_in_month_year_location = $sells_this_fy->where('yearmonth', $month)->where('location_id', $loc_id)->sum('total_sells');

                    if (! empty($total_sell_in_month_year_location)) {
                        $values_data[] = (float) $total_sell_in_month_year_location;
                    } else {
                        $values_data[] = 0;
                    }
                }
                $fy_sells_by_location_data[$loc_id]['loc_label'] = $loc_name;
                $fy_sells_by_location_data[$loc_id]['values'] = $values_data;
            }

            $sells_chart_2 = new CommonChart;
            $sells_chart_2->labels($labels)
                        ->options($this->__chartOptions(__(
                            'home.total_sells',
                            ['currency' => $currency->code]
                                )));
            if (! empty($fy_sells_by_location_data)) {
                foreach ($fy_sells_by_location_data as $location_sell) {
                    $sells_chart_2->dataset($location_sell['loc_label'], 'line', $location_sell['values']);
                }
            }
            if (count($all_locations) > 1) {
                $sells_chart_2->dataset(__('report.all_locations'), 'line', $values);
            }

     
        //dd($sells_chart_1);

        // Get current year
        $currentYear = Carbon::now()->year;

        // First date of the current year
        $start_date = Carbon::createFromDate($currentYear, 1, 1)->toDateString();

        // Last date of the current year
        $end_date = Carbon::createFromDate($currentYear, 12, 31)->toDateString();

        $permitted_locations = auth()->user()->permitted_locations();
        $dataaa = $this->transactionUtil->getProfitLossDetails($business_id, $location_id=null, $start_date, $end_date, $user_id=null, $permitted_locations);
           
        return view('home.productStockAlert', compact('sells_chart_1', 'sells_chart_2', 'all_locations'));
    }

    /**
     * Display the privacy policy page.
     *
     * @return \Illuminate\Http\Response
     */
    public function privacyPolicy()
    {
        return view('privacy-policy');
    }


}
