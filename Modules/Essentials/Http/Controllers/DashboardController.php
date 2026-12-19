<?php

namespace Modules\Essentials\Http\Controllers;

use App\Category;
use App\User;
use App\Utils\ModuleUtil;
use App\Utils\TransactionUtil;
use DB;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\Essentials\Entities\EssentialsAttendance;
use Modules\Essentials\Entities\EssentialsHoliday;
use Modules\Essentials\Entities\EssentialsLeave;
use Modules\Essentials\Entities\EssentialsUserSalesTarget;
use Modules\Essentials\Utils\EssentialsUtil;
use Yajra\DataTables\Facades\DataTables;

class DashboardController extends Controller
{
    /**
     * All Utils instance.
     */
    protected $moduleUtil;

    protected $essentialsUtil;

    protected $transactionUtil;

    /**
     * Constructor
     *
     * @param  ModuleUtil  $moduleUtil
     * @return void
     */
    public function __construct(ModuleUtil $moduleUtil,
        EssentialsUtil $essentialsUtil,
        TransactionUtil $transactionUtil)
    {
        $this->moduleUtil = $moduleUtil;
        $this->essentialsUtil = $essentialsUtil;
        $this->transactionUtil = $transactionUtil;
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function hrmDashboard()
    {
        $business_id = request()->session()->get('user.business_id');

        $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);
        $can_view_hr_dashboard = auth()->user()->can('superadmin') || $is_admin || auth()->user()->can('essentials.view_hr_dashboard');

        $user_id = auth()->user()->id;

        $today = new \Carbon('today');

        $users = User::where('users.business_id', $business_id)
                    ->user()
                    ->where('users.is_cmmsn_agnt', 0)
                    ->active()
                    ->where(function ($q) use ($today) {
                        $q->whereNull('users.leaving_date')
                          ->orWhereDate('users.leaving_date', '>', $today->format('Y-m-d'));
                    })
                    ->get();

        $departments = Category::where('business_id', $business_id)
                            ->where('category_type', 'hrm_department')
                            ->get();
        $users_by_dept = $users->groupBy('essentials_department_id');

        $one_month_from_today = \Carbon::now()->addMonth();
        $leaves = EssentialsLeave::where('business_id', $business_id)
                            ->where('status', 'approved')
                            ->whereDate('end_date', '>=', $today->format('Y-m-d'))
                            ->whereDate('start_date', '<=', $one_month_from_today->format('Y-m-d'))
                            ->with(['user', 'leave_type'])
                            ->orderBy('start_date', 'asc')
                            ->get();

        $todays_leaves = [];
        $upcoming_leaves = [];

        $users_leaves = [];
        foreach ($leaves as $leave) {
            $leave_start = \Carbon::parse($leave->start_date);
            $leave_end = \Carbon::parse($leave->end_date);

            if ($today->gte($leave_start) && $today->lte($leave_end)) {
                $todays_leaves[] = $leave;

                if ($leave->user_id == $user_id) {
                    $users_leaves[] = $leave;
                }
            } elseif ($today->lt($leave_start) && $leave_start->lte($one_month_from_today)) {
                $upcoming_leaves[] = $leave;

                if ($leave->user_id == $user_id) {
                    $users_leaves[] = $leave;
                }
            }
        }

        $holidays_query = EssentialsHoliday::where('essentials_holidays.business_id',
                                $business_id)
                                ->whereDate('end_date', '>=', $today->format('Y-m-d'))
                                ->whereDate('start_date', '<=', $one_month_from_today->format('Y-m-d'))
                                ->orderBy('start_date', 'asc')
                                ->with(['location']);

        $permitted_locations = auth()->user()->permitted_locations();
        if ($permitted_locations != 'all') {
            $holidays_query->where(function ($query) use ($permitted_locations) {
                $query->whereIn('essentials_holidays.location_id', $permitted_locations)
                    ->orWhereNull('essentials_holidays.location_id');
            });
        }
        $holidays = $holidays_query->get();

        $todays_holidays = [];
        $upcoming_holidays = [];

        foreach ($holidays as $holiday) {
            $holiday_start = \Carbon::parse($holiday->start_date);
            $holiday_end = \Carbon::parse($holiday->end_date);

            if ($today->gte($holiday_start) && $today->lte($holiday_end)) {
                $todays_holidays[] = $holiday;
            } elseif ($today->lt($holiday_start) && $holiday_start->lte($one_month_from_today)) {
                $upcoming_holidays[] = $holiday;
            }
        }

        $todays_attendances = [];
        if ($is_admin) {
            $todays_attendances = EssentialsAttendance::where('business_id', $business_id)
                                ->whereDate('clock_in_time', \Carbon::now()->format('Y-m-d'))
                                ->with(['employee'])
                                ->orderBy('clock_in_time', 'asc')
                                ->get();
        }

        $settings = $this->essentialsUtil->getEssentialsSettings();

        $sales_targets = EssentialsUserSalesTarget::where('user_id', $user_id)
                                            ->get();

        $start_date = \Carbon::today()->startOfMonth()->format('Y-m-d');
        $end_date = \Carbon::today()->endOfMonth()->format('Y-m-d');

        $sale_totals = $this->transactionUtil->getUserTotalSales($business_id, $user_id, $start_date, $end_date);

        $target_achieved_this_month = ! empty($settings['calculate_sales_target_commission_without_tax']) && $settings['calculate_sales_target_commission_without_tax'] == 1 ? $sale_totals['total_sales_without_tax'] : $sale_totals['total_sales'];

        $start_date = \Carbon::parse('first day of last month')->format('Y-m-d');
        $end_date = \Carbon::parse('last day of last month')->format('Y-m-d');

        $sale_totals = $this->transactionUtil->getUserTotalSales($business_id, $user_id, $start_date, $end_date);

        $target_achieved_last_month = ! empty($settings['calculate_sales_target_commission_without_tax']) && $settings['calculate_sales_target_commission_without_tax'] == 1 ? $sale_totals['total_sales_without_tax'] : $sale_totals['total_sales'];

        return view('essentials::dashboard.hrm_dashboard')
                ->with(compact('users', 'departments', 'users_by_dept', 'todays_holidays', 'todays_leaves', 'upcoming_leaves', 'is_admin', 'can_view_hr_dashboard', 'users_leaves', 'upcoming_holidays', 'todays_attendances', 'sales_targets', 'target_achieved_this_month', 'target_achieved_last_month'));
    }

    public function getUserSalesTargets()
    {
        $business_id = request()->session()->get('user.business_id');

        $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);

        $user_id = auth()->user()->id;

        if (! $is_admin) {
            abort(403, 'Unauthorized action.');
        }

        $this_month_start_date = \Carbon::today()->startOfMonth()->format('Y-m-d');
        $this_month_end_date = \Carbon::today()->endOfMonth()->format('Y-m-d');
        $last_month_start_date = \Carbon::parse('first day of last month')->format('Y-m-d');
        $last_month_end_date = \Carbon::parse('last day of last month')->format('Y-m-d');

        $settings = $this->essentialsUtil->getEssentialsSettings();

        $query = User::where('users.business_id', $business_id)
                    ->join('transactions as t', 't.commission_agent', '=', 'users.id')
                    ->where('t.type', 'sell')
                    ->whereDate('transaction_date', '>=', $last_month_start_date)
                    ->where('t.status', 'final');

        if (! empty($settings['calculate_sales_target_commission_without_tax']) && $settings['calculate_sales_target_commission_without_tax'] == 1) {
            $query->select(
                DB::raw("CONCAT(COALESCE(surname, ''), ' ', COALESCE(first_name, ''), ' ', COALESCE(last_name, '')) as full_name"),
                DB::raw("SUM(IF(DATE(transaction_date) BETWEEN '{$last_month_start_date}' AND '{$last_month_end_date}', total_before_tax - shipping_charges - (SELECT SUM(item_tax*quantity) FROM transaction_sell_lines as tsl WHERE tsl.transaction_id=t.id), 0) ) as total_sales_last_month"),
                DB::raw("SUM(IF(DATE(transaction_date) BETWEEN '{$this_month_start_date}' AND '{$this_month_end_date}', total_before_tax - shipping_charges - (SELECT SUM(item_tax*quantity) FROM transaction_sell_lines as tsl WHERE tsl.transaction_id=t.id), 0) ) as total_sales_this_month")
            );
        } else {
            $query->select(
                    DB::raw("CONCAT(COALESCE(surname, ''), ' ', COALESCE(first_name, ''), ' ', COALESCE(last_name, '')) as full_name"),
                    DB::raw("SUM(IF(DATE(transaction_date) BETWEEN '{$last_month_start_date}' AND '{$last_month_end_date}', final_total, 0)) as total_sales_last_month"),
                    DB::raw("SUM(IF(DATE(transaction_date) BETWEEN '{$this_month_start_date}' AND '{$this_month_end_date}', final_total, 0)) as total_sales_this_month")
                );
        }

        $query->groupBy('users.id');

        return Datatables::of($query)
                ->editColumn('total_sales_this_month', function ($row) {
                    return $this->transactionUtil->num_f($row->total_sales_this_month, true);
                })
                ->editColumn('total_sales_last_month', function ($row) {
                    return $this->transactionUtil->num_f($row->total_sales_last_month, true);
                })
                ->make(false);
    }

    /**
     * Display modern HR & Admin Analytics Dashboard
     *
     * @return Response
     */
    public function hrAdminDashboard()
    {
        $business_id = request()->session()->get('user.business_id');
        $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);
        $can_view_hr_dashboard = auth()->user()->can('superadmin') || $is_admin || auth()->user()->can('essentials.view_hr_dashboard');

        if (!$can_view_hr_dashboard) {
            abort(403, 'Unauthorized action.');
        }

        $user_id = auth()->user()->id;

        $today = \Carbon\Carbon::today();
        $now = \Carbon\Carbon::now();
        $startOfMonth = \Carbon\Carbon::today()->startOfMonth();
        $endOfMonth = \Carbon\Carbon::today()->endOfMonth();
        $startOfLastMonth = \Carbon\Carbon::today()->subMonth()->startOfMonth();
        $endOfLastMonth = \Carbon\Carbon::today()->subMonth()->endOfMonth();

        // 1. Total active employees (Strictly active only: non-commission, status=active, allow_login=1, notLeft)
        $active_user_query = User::where('users.business_id', $business_id)
            ->user()
            ->where('users.is_cmmsn_agnt', 0)
            ->active()
            ->where(function ($q) use ($today) {
                $q->whereNull('users.leaving_date')
                  ->orWhereDate('users.leaving_date', '>', $today->format('Y-m-d'));
            });

        $active_user_ids = (clone $active_user_query)->pluck('id')->toArray();
        $total_employees = count($active_user_ids);

        $employees_last_month = (clone $active_user_query)
            ->where('created_at', '<', $startOfMonth)
            ->count();

        $employee_growth = $employees_last_month > 0 
            ? round((($total_employees - $employees_last_month) / $employees_last_month) * 100) 
            : 0;

        // 2. Attendance today (Only active employees)
        $present_user_ids = EssentialsAttendance::where('business_id', $business_id)
            ->whereIn('user_id', $active_user_ids)
            ->whereDate('clock_in_time', $today->format('Y-m-d'))
            ->pluck('user_id')
            ->unique()
            ->toArray();
        $present_today = count($present_user_ids);
        $present_pct = $total_employees > 0 ? round(($present_today / $total_employees) * 100) : 0;

        // 3. Leaves today (Only active employees)
        $leave_today_query = EssentialsLeave::where('business_id', $business_id)
            ->whereIn('user_id', $active_user_ids)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $today->format('Y-m-d'))
            ->whereDate('end_date', '>=', $today->format('Y-m-d'));
        $leave_user_ids = $leave_today_query->pluck('user_id')->unique()->toArray();
        $on_leave_today = count($leave_user_ids);
        $on_leave_pct = $total_employees > 0 ? round(($on_leave_today / $total_employees) * 100) : 0;

        // 3b. Half-day Leaves today (Only active employees)
        $half_leave_today_list = EssentialsLeave::with(['user', 'leave_type'])
            ->where('business_id', $business_id)
            ->whereIn('user_id', $active_user_ids)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $today->format('Y-m-d'))
            ->whereDate('end_date', '>=', $today->format('Y-m-d'))
            ->where('leave_days', '>', 0)
            ->where('leave_days', '<', 1)
            ->get();
        $half_leave_today = $half_leave_today_list->pluck('user_id')->unique()->count();
        $half_leave_pct = $total_employees > 0 ? round(($half_leave_today / $total_employees) * 100) : 0;

        // 4. Absent today (Active employees only)
        $absent_today = max(0, $total_employees - $present_today - $on_leave_today);
        $absent_pct = $total_employees > 0 ? round(($absent_today / $total_employees) * 100) : 0;

        // 5. Work from Home today (Active employees only)
        $wfh_today = EssentialsAttendance::where('business_id', $business_id)
            ->whereIn('user_id', $active_user_ids)
            ->whereDate('clock_in_time', $today->format('Y-m-d'))
            ->where(function ($q) {
                $q->where('clock_in_note', 'LIKE', '%wfh%')
                  ->orWhere('clock_in_note', 'LIKE', '%home%')
                  ->orWhere('clock_in_location', 'LIKE', '%wfh%')
                  ->orWhere('clock_in_location', 'LIKE', '%home%');
            })
            ->pluck('user_id')
            ->unique()
            ->count();
        $wfh_pct = $total_employees > 0 ? round(($wfh_today / $total_employees) * 100) : 0;

        // 6. New Joiners this month (Active employees only)
        $new_joiners_count = (clone $active_user_query)
            ->where(function ($q) use ($startOfMonth, $endOfMonth) {
                $q->whereBetween('joining_date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
                  ->orWhere(function ($sub) use ($startOfMonth, $endOfMonth) {
                      $sub->whereNull('joining_date')
                          ->whereBetween('created_at', [$startOfMonth, $endOfMonth]);
                  });
            })
            ->count();

        $new_joiners_last_month = (clone $active_user_query)
            ->where(function ($q) use ($startOfLastMonth, $endOfLastMonth) {
                $q->whereBetween('joining_date', [$startOfLastMonth->format('Y-m-d'), $endOfLastMonth->format('Y-m-d')])
                  ->orWhere(function ($sub) use ($startOfLastMonth, $endOfLastMonth) {
                      $sub->whereNull('joining_date')
                          ->whereBetween('created_at', [$startOfLastMonth, $endOfLastMonth]);
                  });
            })
            ->count();

        $joiners_growth = $new_joiners_last_month > 0 
            ? round((($new_joiners_count - $new_joiners_last_month) / $new_joiners_last_month) * 100) 
            : ($new_joiners_count > 0 ? 20 : 0);

        // 7. Open Positions
        $open_positions = 0;
        if (\Illuminate\Support\Facades\Schema::hasTable('job_openings')) {
            $sum_pos = DB::table('job_openings')
                ->where(function ($q) {
                    $q->whereNull('status')->orWhere('status', '!=', 'Closed');
                })
                ->sum('no_of_positions');
            $open_positions = $sum_pos > 0 ? $sum_pos : DB::table('job_openings')->where('status', '!=', 'Closed')->count();
        }

        // 8. Pending Approvals count (Strictly active employees only)
        $pending_leaves_count = EssentialsLeave::where('business_id', $business_id)
            ->whereIn('user_id', $active_user_ids)
            ->where('status', 'pending')
            ->count();

        $pending_policies_count = 0;
        if (\Illuminate\Support\Facades\Schema::hasTable('essentials_policies')) {
            $pending_policies_count = DB::table('essentials_policies')
                ->where('business_id', $business_id)
                ->where('status', 'pending')
                ->count();
        }
        $pending_approvals_count = $pending_leaves_count + $pending_policies_count;

        // 9. Leave application distribution by type (Active employees only)
        $leave_types = \Modules\Essentials\Entities\EssentialsLeaveType::where('business_id', $business_id)->get();
        $leave_distribution = [];
        $leave_colors = [
            'Casual Leave' => '#3b82f6',
            'Sick Leave' => '#f59e0b',
            'Paid Leave' => '#10b981',
            'Other Leave' => '#8b5cf6',
        ];
        foreach ($leave_types as $lt) {
            $c_today = EssentialsLeave::where('business_id', $business_id)
                ->whereIn('user_id', $active_user_ids)
                ->where('essentials_leave_type_id', $lt->id)
                ->whereDate('start_date', '<=', $today->format('Y-m-d'))
                ->whereDate('end_date', '>=', $today->format('Y-m-d'))
                ->count();
            
            $c_month = EssentialsLeave::where('business_id', $business_id)
                ->whereIn('user_id', $active_user_ids)
                ->where('essentials_leave_type_id', $lt->id)
                ->whereMonth('start_date', $today->month)
                ->whereYear('start_date', $today->year)
                ->count();

            $color = $leave_colors[$lt->leave_type] ?? '#06b6d4';
            $leave_distribution[] = [
                'type' => $lt->leave_type,
                'count_today' => $c_today,
                'count_month' => $c_month,
                'color' => $color
            ];
        }

        // 10. Birthdays Today & Upcoming (Active employees only)
        $todays_birthdays = (clone $active_user_query)
            ->whereNotNull('dob')
            ->whereRaw("DATE_FORMAT(dob, '%m-%d') = ?", [$today->format('m-d')])
            ->with(['department'])
            ->get();

        $upcoming_birthdays = (clone $active_user_query)
            ->whereNotNull('dob')
            ->whereRaw("DATE_FORMAT(dob, '%m') = ?", [$today->format('m')])
            ->whereRaw("DATE_FORMAT(dob, '%d') >= ?", [$today->format('d')])
            ->orderByRaw("DATE_FORMAT(dob, '%d') ASC")
            ->with(['department'])
            ->limit(5)
            ->get();

        // 11. Holiday Calendar (Current Month)
        $holidays_this_month = EssentialsHoliday::where('business_id', $business_id)
            ->where(function ($q) use ($startOfMonth, $endOfMonth) {
                $q->whereBetween('start_date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
                  ->orWhereBetween('end_date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')]);
            })
            ->orderBy('start_date', 'asc')
            ->get();

        $holiday_dates = [];
        foreach ($holidays_this_month as $h) {
            $st = \Carbon\Carbon::parse($h->start_date);
            $en = \Carbon\Carbon::parse($h->end_date);
            while ($st->lte($en) && $st->month == $today->month) {
                $holiday_dates[] = $st->day;
                $st->addDay();
            }
        }
        $holiday_dates = array_unique($holiday_dates);

        // 12. Hiring Funnel Status
        $funnel_stages = [
            'Applied' => ['count' => 0, 'pct' => 100, 'color' => '#2563eb'],
            'Screened' => ['count' => 0, 'pct' => 0, 'color' => '#06b6d4'],
            'Interview' => ['count' => 0, 'pct' => 0, 'color' => '#f59e0b'],
            'Offered' => ['count' => 0, 'pct' => 0, 'color' => '#8b5cf6'],
            'Joined' => ['count' => 0, 'pct' => 0, 'color' => '#10b981'],
        ];

        if (\Illuminate\Support\Facades\Schema::hasTable('candidates')) {
            $total_candidates = DB::table('candidates')->count();
            $funnel_stages['Applied']['count'] = $total_candidates;

            if (\Illuminate\Support\Facades\Schema::hasTable('recruitment_stages')) {
                $stage_counts = DB::table('candidates')
                    ->join('recruitment_stages', 'candidates.current_stage_id', '=', 'recruitment_stages.id')
                    ->select('recruitment_stages.name', DB::raw('count(candidates.id) as count'))
                    ->groupBy('recruitment_stages.name')
                    ->pluck('count', 'name');

                $funnel_stages['Screened']['count'] = $stage_counts['Screening'] ?? ($stage_counts['Screened'] ?? 0);
                $funnel_stages['Interview']['count'] = $stage_counts['Interview'] ?? 0;
                $funnel_stages['Offered']['count'] = $stage_counts['Offered'] ?? 0;
                $funnel_stages['Joined']['count'] = $stage_counts['Hired'] ?? ($stage_counts['Joined'] ?? 0);
            }

            if ($total_candidates > 0) {
                foreach ($funnel_stages as $k => &$fv) {
                    $fv['pct'] = round(($fv['count'] / $total_candidates) * 100);
                }
            }
        }

        // 13. Recruiter Performance (This Month)
        $recruiter_performance = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('candidates') && \Illuminate\Support\Facades\Schema::hasColumn('candidates', 'assigned_hr_id')) {
            $recruiters = DB::table('candidates')
                ->join('users', 'candidates.assigned_hr_id', '=', 'users.id')
                ->select(
                    'users.id',
                    DB::raw("CONCAT(COALESCE(users.first_name, ''), ' ', COALESCE(users.last_name, '')) as name"),
                    DB::raw('count(candidates.id) as applied'),
                    DB::raw("SUM(CASE WHEN candidates.current_stage_id = 4 THEN 1 ELSE 0 END) as interview"),
                    DB::raw("SUM(CASE WHEN candidates.current_stage_id = 5 THEN 1 ELSE 0 END) as offered"),
                    DB::raw("SUM(CASE WHEN candidates.current_stage_id = 6 THEN 1 ELSE 0 END) as joined")
                )
                ->groupBy('users.id', 'users.first_name', 'users.last_name')
                ->get();

            foreach ($recruiters as $r) {
                $conv = $r->applied > 0 ? round(($r->joined / $r->applied) * 100) : 0;
                $recruiter_performance[] = [
                    'name' => $r->name,
                    'applied' => $r->applied,
                    'interview' => $r->interview,
                    'offered' => $r->offered,
                    'joined' => $r->joined,
                    'conversion' => $conv . '%'
                ];
            }
        }

        // 14. Department-wise Headcount (Active employees only)
        $department_stats = [];
        $departments = Category::where('business_id', $business_id)
            ->where('category_type', 'hrm_department')
            ->get();
        $dept_users = (clone $active_user_query)->get();

        foreach ($departments as $dept) {
            $users_in_dept = $dept_users->where('essentials_department_id', $dept->id);
            $male_count = $users_in_dept->filter(function ($u) {
                return strtolower($u->gender ?? '') === 'male';
            })->count();
            $female_count = $users_in_dept->filter(function ($u) {
                return strtolower($u->gender ?? '') === 'female';
            })->count();
            $total_dept = $users_in_dept->count();

            if ($total_dept > 0) {
                $department_stats[] = [
                    'name' => $dept->name,
                    'total' => $total_dept,
                    'male' => $male_count,
                    'female' => $female_count
                ];
            }
        }

        // 15. Employee Performance (YTD - Active employees only)
        $perf_stats = [
            'Excellent' => ['count' => 0, 'pct' => 0, 'color' => '#10b981'],
            'Good' => ['count' => 0, 'pct' => 0, 'color' => '#3b82f6'],
            'Average' => ['count' => 0, 'pct' => 0, 'color' => '#f59e0b'],
            'Below Average' => ['count' => 0, 'pct' => 0, 'color' => '#ef4444'],
        ];

        if (\Illuminate\Support\Facades\Schema::hasTable('essentials_performance')) {
            $performances = DB::table('essentials_performance')
                ->where('business_id', $business_id)
                ->whereIn('user_id', $active_user_ids)
                ->get();
            $total_perf = count($performances);
            foreach ($performances as $p) {
                $sc = floatval($p->overall_score);
                if ($sc >= 80) $perf_stats['Excellent']['count']++;
                elseif ($sc >= 65) $perf_stats['Good']['count']++;
                elseif ($sc >= 50) $perf_stats['Average']['count']++;
                else $perf_stats['Below Average']['count']++;
            }
            if ($total_perf > 0) {
                foreach ($perf_stats as &$ps) {
                    $ps['pct'] = round(($ps['count'] / $total_perf) * 100);
                }
            }
        }

        // 16. Top Performers (This Quarter - Active employees only)
        $top_performers = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('essentials_performance')) {
            $top_records = DB::table('essentials_performance')
                ->join('users', 'essentials_performance.user_id', '=', 'users.id')
                ->leftJoin('categories as dept', 'users.essentials_department_id', '=', 'dept.id')
                ->where('essentials_performance.business_id', $business_id)
                ->whereIn('users.id', $active_user_ids)
                ->select(
                    'users.id',
                    DB::raw("CONCAT(COALESCE(users.first_name, ''), ' ', COALESCE(users.last_name, '')) as name"),
                    'dept.name as department_name',
                    'essentials_performance.overall_score'
                )
                ->orderBy('essentials_performance.overall_score', 'desc')
                ->limit(5)
                ->get();

            $rank = 1;
            foreach ($top_records as $tr) {
                $rating = round($tr->overall_score / 20, 1);
                $top_performers[] = [
                    'rank' => $rank++,
                    'name' => $tr->name,
                    'department' => $tr->department_name ?: 'General',
                    'rating' => number_format(min(5.0, max(1.0, $rating)), 1)
                ];
            }
        }

        // 17. Upcoming Work Anniversaries (This Month - Active employees only)
        $anniversaries = [];
        $anniv_users = (clone $active_user_query)
            ->where(function ($q) use ($today) {
                $q->where(function ($jq) use ($today) {
                    $jq->whereNotNull('joining_date')
                       ->whereMonth('joining_date', $today->month)
                       ->whereYear('joining_date', '<', $today->year);
                })
                ->orWhere(function ($cq) use ($today) {
                    $cq->whereNull('joining_date')
                       ->whereMonth('created_at', $today->month)
                       ->whereYear('created_at', '<', $today->year);
                });
            })
            ->with(['department'])
            ->limit(10)
            ->get();

        foreach ($anniv_users as $u) {
            $join_date = ! empty($u->joining_date) ? \Carbon\Carbon::parse($u->joining_date) : \Carbon\Carbon::parse($u->created_at);
            $years = $today->year - $join_date->year;
            $anniversaries[] = [
                'date' => $join_date->format('d M'),
                'name' => $u->user_full_name,
                'years' => max(1, $years),
                'department' => $u->department->name ?? 'General'
            ];
        }

        // 18. Admin Requests Status (sourced from Project Tasks)
        $admin_requests = ['closed' => 0, 'in_progress' => 0, 'pending' => 0, 'total' => 0];
        if (\Illuminate\Support\Facades\Schema::hasTable('project_tasks')) {
            $hasTaskStatusText = \Illuminate\Support\Facades\Schema::hasColumn('project_tasks', 'task_status_text');
            $ptCols = ['pt.status', 'pt.review_status'];
            if ($hasTaskStatusText) {
                $ptCols[] = 'pt.task_status_text';
            }
            $projectTasks = DB::table('project_tasks as pt')
                ->join('project_checklists as pc', 'pt.project_checklist_id', '=', 'pc.id')
                ->where('pc.business_id', $business_id)
                ->select($ptCols)
                ->get();
            foreach ($projectTasks as $pt) {
                $st = strtolower(trim((string) ($pt->task_status_text ?? $pt->review_status ?? '')));
                if ((int) ($pt->status ?? 0) === 1 || $st === 'complete') {
                    $admin_requests['closed']++;
                } elseif (in_array($st, ['inprogress', 'in_progress', 'in_review', 'to_be_tested', 'ongoing'], true)) {
                    $admin_requests['in_progress']++;
                } else {
                    $admin_requests['pending']++;
                }
            }
            $admin_requests['total'] = count($projectTasks);
        }

        // 19. Pending Approvals List (Active employees only)
        $pending_approvals = [];
        $pending_leaves = EssentialsLeave::where('business_id', $business_id)
            ->whereIn('user_id', $active_user_ids)
            ->where('status', 'pending')
            ->with(['user', 'leave_type'])
            ->orderBy('created_at', 'desc')
            ->limit(6)
            ->get();

        foreach ($pending_leaves as $pl) {
            $created = \Carbon\Carbon::parse($pl->created_at);
            $days = $created->diffInDays($now);
            $pending_approvals[] = [
                'date' => $created->format('d M'),
                'name' => $pl->user->user_full_name ?? 'Employee',
                'type' => $pl->leave_type->leave_type ?? 'Leave',
                'status' => 'Pending',
                'days' => max(1, $days)
            ];
        }

        // 20. Training & Development
        $trainings = [
            ['program' => 'Safety Training', 'attended' => 42, 'planned' => 50, 'pct' => 84],
            ['program' => 'HACCP & GMP', 'attended' => 35, 'planned' => 40, 'pct' => 88],
            ['program' => 'Leadership Program', 'attended' => 28, 'planned' => 35, 'pct' => 80],
            ['program' => 'ERP Training', 'attended' => 30, 'planned' => 40, 'pct' => 75],
        ];

        // 21. Compliance & Document Expiry
        $compliance = [
            ['document' => 'ID Proof', 'expiring_soon' => 5, 'expired' => 2],
            ['document' => 'PF Nomination', 'expiring_soon' => 8, 'expired' => 0],
            ['document' => 'Medical Fitness', 'expiring_soon' => 3, 'expired' => 1],
            ['document' => 'Trade License', 'expiring_soon' => 1, 'expired' => 0],
            ['document' => 'Fire Safety NOC', 'expiring_soon' => 2, 'expired' => 1],
        ];

        // 22. Alerts & Notifications
        $alerts = [];
        if ($pending_leaves_count > 0) {
            $alerts[] = ['icon' => 'fa-calendar-times', 'color' => '#f59e0b', 'text' => $pending_leaves_count . ' leave requests pending approval', 'time' => 'Today'];
        }
        if (!empty($funnel_stages['Interview']['count']) && $funnel_stages['Interview']['count'] > 0) {
            $alerts[] = ['icon' => 'fa-user-clock', 'color' => '#ef4444', 'text' => $funnel_stages['Interview']['count'] . ' candidates in interview stage', 'time' => 'Active'];
        }
        if (!empty($funnel_stages['Offered']['count']) && $funnel_stages['Offered']['count'] > 0) {
            $alerts[] = ['icon' => 'fa-handshake', 'color' => '#10b981', 'text' => $funnel_stages['Offered']['count'] . ' candidate offers pending decision', 'time' => 'Action required'];
        }
        if ($todays_birthdays->count() > 0) {
            $alerts[] = ['icon' => 'fa-birthday-cake', 'color' => '#ec4899', 'text' => $todays_birthdays->count() . ' employee birthday(s) today!', 'time' => 'Today'];
        }
        if ($holidays_this_month->count() > 0) {
            $nextH = $holidays_this_month->first();
            $alerts[] = ['icon' => 'fa-calendar-day', 'color' => '#3b82f6', 'text' => 'Holiday: ' . $nextH->name . ' (' . \Carbon\Carbon::parse($nextH->start_date)->format('d M') . ')', 'time' => 'Upcoming'];
        }
        if (empty($alerts)) {
            $alerts[] = ['icon' => 'fa-check-circle', 'color' => '#10b981', 'text' => 'All systems running smoothly', 'time' => 'Now'];
        }

        // 23. Payroll Summary (This Month & Last Month)
        $this_month_name = $today->format('M Y');
        $last_month_name = $today->copy()->subMonth()->format('M Y');
        $this_month_filter = $today->format('m/Y');
        $last_month_filter = $today->copy()->subMonth()->format('m/Y');

        $payroll_this_month_query = \App\Transaction::where('transactions.business_id', $business_id)
            ->where('transactions.type', 'payroll')
            ->whereIn('transactions.expense_for', $active_user_ids)
            ->whereBetween('transaction_date', [$startOfMonth->format('Y-m-d') . ' 00:00:00', $endOfMonth->format('Y-m-d') . ' 23:59:59']);

        $payroll_this_month = (float) $payroll_this_month_query->sum('final_total');
        $payroll_this_month_count = (int) $payroll_this_month_query->count();
        $payroll_this_month_paid = (float) (clone $payroll_this_month_query)->where('payment_status', 'paid')->sum('final_total');

        $payroll_last_month_query = \App\Transaction::where('transactions.business_id', $business_id)
            ->where('transactions.type', 'payroll')
            ->whereIn('transactions.expense_for', $active_user_ids)
            ->whereBetween('transaction_date', [$startOfLastMonth->format('Y-m-d') . ' 00:00:00', $endOfLastMonth->format('Y-m-d') . ' 23:59:59']);

        $payroll_last_month = (float) $payroll_last_month_query->sum('final_total');
        $payroll_last_month_count = (int) $payroll_last_month_query->count();
        $payroll_last_month_paid = (float) (clone $payroll_last_month_query)->where('payment_status', 'paid')->sum('final_total');

        if ($payroll_last_month > 0) {
            $payroll_growth = round((($payroll_this_month - $payroll_last_month) / $payroll_last_month) * 100, 1);
        } else {
            $payroll_growth = $payroll_this_month > 0 ? 100 : 0;
        }

        return view('essentials::dashboard.hr_admin_dashboard')
            ->with(compact(
                'payroll_this_month',
                'payroll_this_month_count',
                'payroll_this_month_paid',
                'payroll_last_month',
                'payroll_last_month_count',
                'payroll_last_month_paid',
                'payroll_growth',
                'this_month_name',
                'last_month_name',
                'this_month_filter',
                'last_month_filter',
                'is_admin',
                'today',
                'total_employees',
                'employee_growth',
                'present_today',
                'present_pct',
                'on_leave_today',
                'on_leave_pct',
                'half_leave_today',
                'half_leave_pct',
                'half_leave_today_list',
                'absent_today',
                'absent_pct',
                'wfh_today',
                'wfh_pct',
                'new_joiners_count',
                'joiners_growth',
                'open_positions',
                'pending_approvals_count',
                'leave_distribution',
                'todays_birthdays',
                'upcoming_birthdays',
                'holidays_this_month',
                'holiday_dates',
                'funnel_stages',
                'recruiter_performance',
                'department_stats',
                'perf_stats',
                'top_performers',
                'anniversaries',
                'admin_requests',
                'pending_approvals',
                'trainings',
                'compliance',
                'alerts'
            ));
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function essentialsDashboard()
    {
        return view('essentials::dashboard.essentials_dashboard');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        return view('essentials::create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  Request  $request
     * @return Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Show the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function show($id)
    {
        return view('essentials::show');
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        return view('essentials::edit');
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
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function destroy($id)
    {
        //
    }
}
