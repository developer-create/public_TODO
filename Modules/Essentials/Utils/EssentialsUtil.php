<?php

namespace Modules\Essentials\Utils;

use App\Transaction;
use App\Utils\Util;
use DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Schema;
use Modules\Essentials\Entities\EssentialsAllowanceAndDeduction;
use Modules\Essentials\Entities\EssentialsAttendance;
use Modules\Essentials\Entities\EssentialsLeave;
use Modules\Essentials\Entities\EssentialsUserShift;
use Modules\Essentials\Entities\Shift;

class EssentialsUtil extends Util
{
    /**
     * Function to calculate total work duration of a user for a period of time
     *
     * @param  string  $unit
     * @param  int  $user_id
     * @param  int  $business_id
     * @param  int  $start_date = null
     * @param  int  $end_date = null
     */
    public function getTotalWorkDuration(
        $unit,
        $user_id,
        $business_id,
        $start_date = null,
        $end_date = null
    ) {
        $total_work_duration = 0;
        if ($unit == 'hour') {
            $query = EssentialsAttendance::where('business_id', $business_id)
                                        ->where('user_id', $user_id)
                                        ->whereNotNull('clock_out_time');

            if (! empty($start_date) && ! empty($end_date)) {
                $query->whereDate('clock_in_time', '>=', $start_date)
                            ->whereDate('clock_in_time', '<=', $end_date);
            }

            $minutes_sum = $query->select(DB::raw('SUM(TIMESTAMPDIFF(MINUTE, clock_in_time, clock_out_time)) as total_minutes'))->first();
            $total_work_duration = ! empty($minutes_sum->total_minutes) ? $minutes_sum->total_minutes / 60 : 0;
        }

        return number_format($total_work_duration, 2);
    }

    /**
     * Parses month and year from date
     *
     * @param  string  $month_year
     */
    public function getDateFromMonthYear($month_year)
    {
        $month_year_arr = explode('/', $month_year);
        $month = $month_year_arr[0];
        $year = $month_year_arr[1];

        $transaction_date = $year.'-'.$month.'-01';

        return $transaction_date;
    }

    /**
     * Retrieves all allowances and deductions of an employeee
     *
     * @param  int  $business_id
     * @param  int  $user_id
     * @param  string  $start_date = null
     * @param  string  $end_date = null
     */
    public function getEmployeeAllowancesAndDeductions($business_id, $user_id, $start_date = null, $end_date = null)
    {
        $query = EssentialsAllowanceAndDeduction::join('essentials_user_allowance_and_deductions as euad', 'euad.allowance_deduction_id', '=', 'essentials_allowances_and_deductions.id')
                ->where('business_id', $business_id)
                ->where('euad.user_id', $user_id);

        //Filter if applicable one
        if (! empty($start_date) && ! empty($end_date)) {
            $query->where(function ($q) use ($start_date, $end_date) {
                $q->whereNull('applicable_date')
                    ->orWhereBetween('applicable_date', [$start_date, $end_date]);
            });
        }
        $allowances_and_deductions = $query->get();

        return $allowances_and_deductions;
    }

    /**
     * Validates user clock in and returns available shift id
     */
    public function checkUserShift($user_id, $settings, $clock_in_time = null)
    {
        $shift_id = null;
        $shift_date = ! empty($clock_in_time) ? \Carbon::parse($clock_in_time) : \Carbon::now();
        $shift_datetime = $shift_date->format('Y-m-d');
        $day_string = strtolower($shift_date->format('l'));
        $grace_before_checkin = ! empty($settings['grace_before_checkin']) ? (int) $settings['grace_before_checkin'] : 0;
        $grace_after_checkin = ! empty($settings['grace_after_checkin']) ? (int) $settings['grace_after_checkin'] : 0;

        $user_shifts = EssentialsUserShift::join('essentials_shifts as s', 's.id', '=', 'essentials_user_shifts.essentials_shift_id')
                    ->where('user_id', $user_id)
                    ->where('start_date', '<=', $shift_datetime)
                    ->where(function ($q) use ($shift_datetime) {
                        $q->whereNull('end_date')
                        ->orWhere('end_date', '>=', $shift_datetime);
                    })
                    ->select('essentials_user_shifts.*', 's.holidays', 's.start_time', 's.end_time', 's.type')
                    ->get();

        foreach ($user_shifts as $shift) {
            $holidays = json_decode($shift->holidays, true);
            //check if holiday
            if (is_array($holidays) && in_array($day_string, $holidays)) {
                continue;
            }

            if ($shift->type == 'flexible_shift') {
                return $shift->essentials_shift_id;
            }

            //Check allocated shift time on the same date as clock_in_time
            if (! empty($shift->start_time)) {
                $shift_start = \Carbon::parse($shift_datetime.' '.\Carbon::parse($shift->start_time)->format('H:i:s'));
                $window_start = $shift_start->copy()->subMinutes($grace_before_checkin);
                $window_end = $shift_start->copy()->addMinutes($grace_after_checkin);
                if ($shift_date->between($window_start, $window_end)) {
                    return $shift->essentials_shift_id;
                }
            }
        }

        return $shift_id;
    }

    /**
     * Validates user clock out
     */
    public function canClockOut($clock_in, $settings, $clock_out_time = null)
    {
        $shift = ! empty($clock_in->essentials_shift_id) ? Shift::find($clock_in->essentials_shift_id) : null;
        if (empty($shift) || empty($shift->end_time) || $shift->type == 'flexible_shift') {
            return true;
        }

        $grace_before_checkout = ! empty($settings['grace_before_checkout']) ? (int) $settings['grace_before_checkout'] : 0;
        $grace_after_checkout = ! empty($settings['grace_after_checkout']) ? (int) $settings['grace_after_checkout'] : 0;

        $clock_out_dt = empty($clock_out_time) ? \Carbon::now() : \Carbon::parse($clock_out_time);
        $shift_end = \Carbon::parse($clock_out_dt->format('Y-m-d').' '.\Carbon::parse($shift->end_time)->format('H:i:s'));
        $window_start = $shift_end->copy()->subMinutes($grace_before_checkout);
        $window_end = $shift_end->copy()->addMinutes($grace_after_checkout);

        return $clock_out_dt->between($window_start, $window_end);
    }

    public function clockin($data, $essentials_settings)
    {
        //Check user can clockin
        $clock_in_time = is_object($data['clock_in_time']) ? $data['clock_in_time']->toDateTimeString() : $data['clock_in_time'];

        $shift = $this->checkUserShift($data['user_id'], $essentials_settings, $clock_in_time);

        if (empty($shift)) {
            $available_shifts = $this->getAllAvailableShiftsForGivenUser($data['business_id'], $data['user_id']);

            $available_shifts_html = view('essentials::attendance.avail_shifts')
                                        ->with(compact('available_shifts'))
                                        ->render();

            $output = ['success' => false,
                'msg' => __('essentials::lang.shift_not_allocated'),
                'type' => 'clock_in',
                'shift_details' => $available_shifts_html,
            ];

            return $output;
        }

        $data['essentials_shift_id'] = $shift;
        $today = \Carbon\Carbon::parse($clock_in_time)->format('Y-m-d');

        // Auto-close any stale open check-ins from previous days so users are never deadlocked
        $stale_open = EssentialsAttendance::where('business_id', $data['business_id'])
                                ->where('user_id', $data['user_id'])
                                ->whereNull('clock_out_time')
                                ->whereDate('clock_in_time', '<', $today)
                                ->get();
        foreach ($stale_open as $stale) {
            $in_dt = \Carbon\Carbon::parse($stale->clock_in_time);
            $auto_out = $in_dt->copy()->setTime(19, 30, 0);
            if ($auto_out->lte($in_dt)) {
                $auto_out = $in_dt->copy()->endOfDay();
            }
            $stale->clock_out_time = $auto_out->toDateTimeString();
            $stale->clock_out_note = 'Auto clock out (previous day)';
            $stale->save();
        }

        //Check if already clocked in today (pending clock-out)
        $pending_count = EssentialsAttendance::where('business_id', $data['business_id'])
                                ->where('user_id', $data['user_id'])
                                ->whereNull('clock_out_time')
                                ->whereDate('clock_in_time', $today)
                                ->count();
        
        if ($pending_count > 0) {
            $output = ['success' => false,
                'msg' => __('essentials::lang.already_clocked_in'),
                'type' => 'clock_in',
            ];
            return $output;
        }
        
        //Check if already has attendance for today
        $today_count = EssentialsAttendance::where('business_id', $data['business_id'])
                                ->where('user_id', $data['user_id'])
                                ->whereDate('clock_in_time', $today)
                                ->count();
        
        if ($today_count == 0) {
            EssentialsAttendance::create($data);

            $shift_info = Shift::getGivenShiftInfo($data['business_id'], $shift);
            $current_shift_html = view('essentials::attendance.current_shift')
                                    ->with(compact('shift_info'))
                                    ->render();

            $output = ['success' => true,
                'msg' => __('essentials::lang.clock_in_success'),
                'type' => 'clock_in',
                'current_shift' => $current_shift_html,
            ];
        } else {
            $output = ['success' => false,
                'msg' => __('essentials::lang.attendance_already_marked_today'),
                'type' => 'clock_in',
            ];
        }

        return $output;
    }

    public function clockout($data, $essentials_settings)
    {

        //Get today's clock in entry that hasn't been clocked out; fall back to latest open entry if any
        $today = \Carbon\Carbon::parse($data['clock_out_time'])->format('Y-m-d');
        $clock_in = EssentialsAttendance::where('business_id', $data['business_id'])
                                ->where('user_id', $data['user_id'])
                                ->whereNull('clock_out_time')
                                ->whereDate('clock_in_time', $today)
                                ->orderByDesc('clock_in_time')
                                ->first();

        if (empty($clock_in)) {
            $clock_in = EssentialsAttendance::where('business_id', $data['business_id'])
                                ->where('user_id', $data['user_id'])
                                ->whereNull('clock_out_time')
                                ->orderByDesc('clock_in_time')
                                ->first();
        }
        $clock_out_time = is_object($data['clock_out_time']) ? $data['clock_out_time']->toDateTimeString() : $data['clock_out_time'];

        if (! empty($clock_in)) {
            $can_clockout = $this->canClockOut($clock_in, $essentials_settings, $clock_out_time);

            if (! $can_clockout) {
                $output = ['success' => false,
                    'msg' => __('essentials::lang.shift_not_over'),
                    'type' => 'clock_out',
                ];

                return $output;
            }

            $clock_in->clock_out_time = $data['clock_out_time'];
            $clock_in->clock_out_note = $data['clock_out_note'];
            $clock_in->clock_out_location = $data['clock_out_location'] ?? '';
            $clock_in->save();

            if (class_exists(\Modules\Essentials\Entities\EssentialsAttendanceBreak::class)) {
                \Modules\Essentials\Entities\EssentialsAttendanceBreak::where('essentials_attendance_id', $clock_in->id)
                    ->whereNull('break_end')
                    ->update([
                        'break_end' => $data['clock_out_time'],
                        'ended_by' => $data['user_id'],
                    ]);
            }

            $output = ['success' => true,
                'msg' => __('essentials::lang.clock_out_success'),
                'type' => 'clock_out',
            ];
        } else {
            $output = ['success' => false,
                'msg' => __('essentials::lang.not_clocked_in'),
                'type' => 'clock_out',
            ];
        }

        return $output;
    }

    public function getAllAvailableShiftsForGivenUser($business_id, $user_id)
    {
        $available_user_shifts = EssentialsUserShift::join('essentials_shifts as s', 's.id', '=',
                                    'essentials_user_shifts.essentials_shift_id')
                                    ->where('user_id', $user_id)
                                    ->where('s.business_id', $business_id)
                                    ->whereDate('start_date', '<=', \Carbon::today())
                                    ->whereDate('end_date', '>=', \Carbon::today())
                                    ->select('essentials_user_shifts.start_date', 'essentials_user_shifts.end_date',
                                        's.name', 's.type', 's.start_time', 's.end_time', 's.holidays')
                                    ->get();

        return $available_user_shifts;
    }

    /**
     * get total leaves of and employee for given date
     *
     * @param  int  $business_id
     * @param  int  $employee_id
     * @param  string  $start_date
     * @param  string  $end_date
     */
    public function getTotalLeavesForGivenDateOfAnEmployee($business_id, $employee_id, $start_date, $end_date)
    {
        $period_start = \Carbon::parse($start_date)->startOfDay();
        $period_end = \Carbon::parse($end_date)->startOfDay();

        $leaves = EssentialsLeave::where('business_id', $business_id)
                        ->where('user_id', $employee_id)
                        ->where('status', 'approved')
                        ->whereDate('start_date', '<=', $period_end->format('Y-m-d'))
                        ->whereDate('end_date', '>=', $period_start->format('Y-m-d'))
                        ->get();

        $total_leaves = 0;
        foreach ($leaves as $leave) {
            $leave_start = \Carbon::parse($leave->start_date)->startOfDay();
            $leave_end = \Carbon::parse($leave->end_date)->startOfDay();

            $effective_start = $leave_start->gt($period_start) ? $leave_start : $period_start->copy();
            $effective_end = $leave_end->lt($period_end) ? $leave_end : $period_end->copy();
            if ($effective_start->gt($effective_end)) {
                continue;
            }

            $total_leaves += $effective_start->diffInDays($effective_end) + 1;
        }

        return $total_leaves;
    }

    public function getLeaveSummaryForGivenDateOfAnEmployee($business_id, $employee_id, $start_date, $end_date)
    {
        $period_start = \Carbon::parse($start_date)->startOfDay();
        $period_end = \Carbon::parse($end_date)->startOfDay();
        $has_is_paid = Schema::hasColumn('essentials_leave_types', 'is_paid');

        $leave_query = DB::table('essentials_leaves as el')
                        ->leftJoin('essentials_leave_types as elt', 'elt.id', '=', 'el.essentials_leave_type_id')
                        ->where('el.business_id', $business_id)
                        ->where('el.user_id', $employee_id)
                        ->where('el.status', 'approved')
                        ->whereDate('el.start_date', '<=', $period_end->format('Y-m-d'))
                        ->whereDate('el.end_date', '>=', $period_start->format('Y-m-d'))
                        ->select('el.start_date', 'el.end_date', 'elt.leave_type');

        if ($has_is_paid) {
            $leave_query->addSelect('elt.is_paid');
        }

        $leaves = $leave_query->get();

        $summary = [
            'total' => 0,
            'paid' => 0,
            'unpaid' => 0,
        ];

        foreach ($leaves as $leave) {
            $leave_start = \Carbon::parse($leave->start_date)->startOfDay();
            $leave_end = \Carbon::parse($leave->end_date)->startOfDay();

            $effective_start = $leave_start->gt($period_start) ? $leave_start : $period_start->copy();
            $effective_end = $leave_end->lt($period_end) ? $leave_end : $period_end->copy();
            if ($effective_start->gt($effective_end)) {
                continue;
            }

            $days = $effective_start->diffInDays($effective_end) + 1;
            $summary['total'] += $days;

            $is_unpaid = false;
            if ($has_is_paid && isset($leave->is_paid)) {
                $is_unpaid = (int) $leave->is_paid === 0;
            } else {
                // Backward-compatible fallback:
                // when is_paid column is missing, only explicit LWP/unpaid types are treated as unpaid.
                $leave_type_name = strtolower(trim((string) ($leave->leave_type ?? '')));
                if ($leave_type_name !== '') {
                    $is_unpaid = strpos($leave_type_name, 'unpaid') !== false
                        || strpos($leave_type_name, 'without pay') !== false
                        || strpos($leave_type_name, 'loss of pay') !== false
                        || $leave_type_name === 'lwp';
                }
            }

            if ($is_unpaid) {
                $summary['unpaid'] += $days;
            } else {
                $summary['paid'] += $days;
            }
        }

        return $summary;
    }

    public function getLeaveTypeSummaryForGivenDateOfAnEmployee($business_id, $employee_id, $start_date, $end_date)
    {
        $period_start = \Carbon::parse($start_date)->startOfDay();
        $period_end = \Carbon::parse($end_date)->startOfDay();

        $leaves = DB::table('essentials_leaves as el')
                    ->leftJoin('essentials_leave_types as elt', 'elt.id', '=', 'el.essentials_leave_type_id')
                    ->where('el.business_id', $business_id)
                    ->where('el.user_id', $employee_id)
                    ->where('el.status', 'approved')
                    ->whereDate('el.start_date', '<=', $period_end->format('Y-m-d'))
                    ->whereDate('el.end_date', '>=', $period_start->format('Y-m-d'))
                    ->select('el.start_date', 'el.end_date', 'elt.leave_type')
                    ->get();

        $summary = [];
        foreach ($leaves as $leave) {
            $leave_start = \Carbon::parse($leave->start_date)->startOfDay();
            $leave_end = \Carbon::parse($leave->end_date)->startOfDay();

            $effective_start = $leave_start->gt($period_start) ? $leave_start : $period_start->copy();
            $effective_end = $leave_end->lt($period_end) ? $leave_end : $period_end->copy();
            if ($effective_start->gt($effective_end)) {
                continue;
            }

            $days = $effective_start->diffInDays($effective_end) + 1;
            $leave_type = trim((string) ($leave->leave_type ?? ''));
            $label = $leave_type !== '' ? $leave_type : __('essentials::lang.leaves');
            $summary[$label] = ($summary[$label] ?? 0) + $days;
        }

        return $summary;
    }

    public function getTotalDaysWorkedForGivenDateOfAnEmployee($business_id, $employee_id, $start_date, $end_date)
    {
        $attendances = EssentialsAttendance::where('business_id', $business_id)
                        ->where('user_id', $employee_id)
                        ->whereDate('clock_in_time', '>=', $start_date)
                        ->whereDate('clock_in_time', '<=', $end_date)
                        ->get()
                        ->groupBy(function ($attendance) {
                            return \Carbon::parse($attendance->clock_in_time)->format('Y-m-d');
                        });

        $today_str = \Carbon::today()->format('Y-m-d');
        $valid_days = 0;
        foreach ($attendances as $date_key => $day_rows) {
            $mins = 0;
            $open_today = false;
            foreach ($day_rows as $r) {
                $in_t = \Carbon::parse($r->clock_in_time);
                if (! empty($r->clock_out_time)) {
                    $out_t = \Carbon::parse($r->clock_out_time);
                    if ($out_t->gt($in_t)) {
                        $mins += $in_t->diffInMinutes($out_t);
                    }
                } elseif ($date_key === $today_str) {
                    $open_today = true;
                    $now_t = \Carbon::now();
                    if ($now_t->gt($in_t)) {
                        $mins += $in_t->diffInMinutes($now_t);
                    }
                }
            }
            // Any day with positive worked minutes counts as a worked day (< 5h days are deducted 0.5 via getHalfDayCountForGivenDateOfAnEmployee)
            if ($open_today || $mins > 0) {
                $valid_days++;
            }
        }

        return $valid_days;
    }

    /**
     * Days where total worked time is > 0 and < 5 hours (< 300m) => Half Day.
     * >= 6 hours (>= 360m) is Full Day (0 half-day deduction).
     */
    public function getHalfDayCountForGivenDateOfAnEmployee($business_id, $employee_id, $start_date, $end_date)
    {
        $attendances = EssentialsAttendance::where('business_id', $business_id)
                        ->where('user_id', $employee_id)
                        ->whereDate('clock_in_time', '>=', $start_date)
                        ->whereDate('clock_in_time', '<=', $end_date)
                        ->get()
                        ->groupBy(function ($attendance) {
                            return \Carbon::parse($attendance->clock_in_time)->format('Y-m-d');
                        });

        $today_str = \Carbon::today()->format('Y-m-d');
        $half_days = 0;
        foreach ($attendances as $date_key => $day_rows) {
            $mins = 0;
            $open_today = false;
            foreach ($day_rows as $r) {
                $in_t = \Carbon::parse($r->clock_in_time);
                if (! empty($r->clock_out_time)) {
                    $out_t = \Carbon::parse($r->clock_out_time);
                    if ($out_t->gt($in_t)) {
                        $mins += $in_t->diffInMinutes($out_t);
                    }
                } elseif ($date_key === $today_str) {
                    $open_today = true;
                }
            }
            if (! $open_today && $mins > 0 && $mins < 300) {
                $half_days++;
            }
        }

        return $half_days;
    }

    public function getTotalWorkingDaysForGivenDateOfAnEmployee($business_id, $employee_id, $start_date, $end_date)
    {
        $period_start = \Carbon::parse($start_date)->startOfDay();
        $period_end = \Carbon::parse($end_date)->startOfDay();

        $holiday_weekdays = ['sunday'];
        $user_shifts = EssentialsUserShift::join('essentials_shifts as s', 's.id', '=', 'essentials_user_shifts.essentials_shift_id')
                        ->where('s.business_id', $business_id)
                        ->where('user_id', $employee_id)
                        ->whereDate('start_date', '<=', $period_end->format('Y-m-d'))
                        ->where(function ($q) use ($period_start) {
                            $q->whereNull('end_date')
                                ->orWhereDate('end_date', '>=', $period_start->format('Y-m-d'));
                        })
                        ->select('s.holidays')
                        ->get();

        foreach ($user_shifts as $user_shift) {
            $holidays = json_decode($user_shift->holidays, true);
            if (is_array($holidays)) {
                foreach ($holidays as $day_name) {
                    $holiday_weekdays[] = strtolower((string) $day_name);
                }
            }
        }

        $holiday_weekdays = array_unique($holiday_weekdays);
        $total_working_days = 0;
        for ($date = $period_start->copy(); $date->lte($period_end); $date->addDay()) {
            if (! in_array(strtolower($date->format('l')), $holiday_weekdays)) {
                $total_working_days++;
            }
        }

        return $total_working_days;
    }

    public function getPayrollQuery($business_id)
    {
        $payrolls = Transaction::where('transactions.business_id', $business_id)
                    ->where('type', 'payroll')
                    ->join('users as u', 'u.id', '=', 'transactions.expense_for')
                    ->where('u.status', 'active')
                    ->where('u.allow_login', 1)
                    ->leftJoin('categories as dept', 'u.essentials_department_id', '=', 'dept.id')
                    ->leftJoin('categories as dsgn', 'u.essentials_designation_id', '=', 'dsgn.id')
                    ->leftJoin('essentials_payroll_group_transactions as epgt', 'transactions.id', '=', 'epgt.transaction_id')
                    ->leftJoin('essentials_payroll_groups as epg', 'epgt.payroll_group_id', '=', 'epg.id')
                    ->select([
                        'transactions.id',
                        'transactions.expense_for',
                        DB::raw("CONCAT(COALESCE(u.surname, ''), ' ', COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, '')) as user"),
                        'final_total',
                        'transaction_date',
                        'ref_no',
                        'transactions.payment_status',
                        'dept.name as department',
                        'dsgn.name as designation',
                        'epgt.payroll_group_id',
                    ]);

        return $payrolls;
    }

    public function getEssentialsSettings()
    {
        $settings = request()->session()->get('business.essentials_settings');
        $settings = ! empty($settings) ? json_decode($settings, true) : [];

        return $settings;
    }

    /**
     * Monthly salary divided by calendar days in month; pay only present + approved paid leave days.
     */
    public function calculateCalendarDayBasedSalary($monthly_salary, $transaction_date, $present_days, $paid_leaves, $half_day_count = 0, $total_holidays = 0)
    {
        $days_in_month = \Carbon::parse($transaction_date)->daysInMonth;
        $monthly_salary = (float) $monthly_salary;
        $per_day = $days_in_month > 0 ? ($monthly_salary / $days_in_month) : 0;
        $payable_days = max((float) $present_days + (float) $paid_leaves + (float) $total_holidays - ((float) $half_day_count * 0.5), 0);
        $payable_days = min($payable_days, $days_in_month);
        $earned_salary = round($per_day * $payable_days, 2);

        return [
            'days_in_month' => $days_in_month,
            'monthly_salary' => $monthly_salary,
            'per_day_salary' => $per_day,
            'payable_days' => $payable_days,
            'earned_salary' => $earned_salary,
            'lop_deduction' => round(max($monthly_salary - $earned_salary, 0), 2),
        ];
    }

    public function getCalendarPerDaySalary($monthly_salary, $transaction_date)
    {
        $days_in_month = \Carbon::parse($transaction_date)->daysInMonth;

        return $days_in_month > 0 ? ((float) $monthly_salary / $days_in_month) : 0;
    }

    public function usesCalendarDaySalary($pay_period)
    {
        return empty($pay_period) || $pay_period === 'month';
    }
}
