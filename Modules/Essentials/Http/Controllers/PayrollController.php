<?php

namespace Modules\Essentials\Http\Controllers;

use App\AccountTransaction;
use App\Business;
use App\BusinessLocation;
use App\Category;
use App\Events\TransactionPaymentAdded;
use App\Transaction;
use App\TransactionPayment;
use App\User;
use App\Utils\BusinessUtil;
use App\Utils\ModuleUtil;
use App\Utils\TransactionUtil;
use App\Utils\Util;
use DB;
use Excel;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\View;
use Modules\Essentials\Entities\EssentialsAllowanceAndDeduction;
use Modules\Essentials\Entities\EssentialsUserSalesTarget;
use Modules\Essentials\Entities\PayrollGroup;
use Modules\Essentials\Notifications\PayrollNotification;
use Modules\Essentials\Utils\EssentialsUtil;
use Yajra\DataTables\Facades\DataTables;

class PayrollController extends Controller
{
    /**
     * All Utils instance.
     */
    protected $moduleUtil;

    protected $essentialsUtil;

    protected $commonUtil;

    protected $transactionUtil;

    protected $businessUtil;

    /**
     * Constructor
     *
     * @param  ProductUtils  $product
     * @return void
     */
    public function __construct(ModuleUtil $moduleUtil, EssentialsUtil $essentialsUtil, Util $commonUtil, TransactionUtil $transactionUtil, BusinessUtil $businessUtil)
    {
        $this->moduleUtil = $moduleUtil;
        $this->essentialsUtil = $essentialsUtil;
        $this->commonUtil = $commonUtil;
        $this->transactionUtil = $transactionUtil;
        $this->businessUtil = $businessUtil;
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        $business_id = request()->session()->get('user.business_id');
        $can_view_all_payroll = auth()->user()->can('essentials.view_all_payroll');
        $is_subadmin = ((auth()->user()->roleId ?? 0) == 14);

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $payrolls = $this->essentialsUtil->getPayrollQuery($business_id);

            if ($can_view_all_payroll || $is_subadmin) {
                if (! empty(request()->input('user_id'))) {
                    $payrolls->where('transactions.expense_for', request()->input('user_id'));
                }

                if (! empty(request()->input('designation_id'))) {
                    $payrolls->where('dsgn.id', request()->input('designation_id'));
                }

                if (! empty(request()->input('department_id'))) {
                    $payrolls->where('dept.id', request()->input('department_id'));
                }
            }

            if (! $can_view_all_payroll && ! $is_subadmin) {
                $payrolls->where('transactions.expense_for', auth()->user()->id);
            }

            if (! empty(request()->input('location_id'))) {
                $payrolls->where('u.location_id', request()->input('location_id'));
            }

            $currentUser = auth()->user();

            $permitted_locations = auth()->user()->permitted_locations();
            if (
                $is_subadmin
                && $permitted_locations != 'all'
                && empty($permitted_locations)
                && !empty(auth()->user()->location_id)
            ) {
                $permitted_locations = [auth()->user()->location_id];
            }
            if ($permitted_locations != 'all') {
                $payrolls->where(function ($q) use ($permitted_locations) {
                    $q->whereIn('epg.location_id', $permitted_locations)
                                ->orWhereNull('epg.location_id');
                });
            }

            if (! empty(request()->month_year)) {
                $month_year_arr = explode('/', request()->month_year);
                if (count($month_year_arr) == 2) {
                    $month = $month_year_arr[0];
                    $year = $month_year_arr[1];

                    $payrolls->whereDate('transaction_date', $year.'-'.$month.'-01');
                }
            }

            $total_payroll = (clone $payrolls)->sum('final_total');

            $datatable = Datatables::of($payrolls)
                ->addColumn(
                    'action',
                    function ($row) {
                        $html = '<div class="btn-group">
                                    <button type="button" class="btn btn-info dropdown-toggle btn-xs" 
                                        data-toggle="dropdown" aria-expanded="false">'.
                                        __('messages.actions').
                                        '<span class="caret"></span><span class="sr-only">Toggle Dropdown
                                        </span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-right" role="menu">';

                        $html .= '<li><a href="#" data-href="'.action([\Modules\Essentials\Http\Controllers\PayrollController::class, 'show'], [$row->id]).'" data-container=".view_modal" class="btn-modal"><i class="fa fa-eye" aria-hidden="true"></i> '.__('messages.view').'</a></li>';

                        if (empty($row->payroll_group_id) && $row->payment_status != 'paid' && auth()->user()->can('essentials.create_payroll')) {
                            $html .= '<li><a href="'.action([\App\Http\Controllers\TransactionPaymentController::class, 'addPayment'], [$row->id]).'" class="add_payment_modal"><i class="fa fa-money"></i> '.__('purchase.add_payment').'</a></li>';
                        }

                        $html .= '</ul></div>';

                        return $html;
                    }
                )
                ->addColumn('transaction_date', function ($row) {
                    $transaction_date = \Carbon::parse($row->transaction_date);

                    return $transaction_date->format('F Y');
                })
                ->addColumn('total_working_days', function ($row) use ($business_id) {
                    $summary = $this->getPayrollAttendanceSummary($business_id, $row);
                    return $summary['total_working_days'];
                })
                ->addColumn('total_absent', function ($row) use ($business_id) {
                    $summary = $this->getPayrollAttendanceSummary($business_id, $row);
                    return $summary['total_absent'];
                })
                ->addColumn('total_present', function ($row) use ($business_id) {
                    $summary = $this->getPayrollAttendanceSummary($business_id, $row);
                    return $summary['total_present'];
                })
                ->addColumn('total_half_day', function ($row) use ($business_id) {
                    $summary = $this->getPayrollAttendanceSummary($business_id, $row);
                    return $summary['total_half_day'];
                })
                ->addColumn('total_paid_leave', function ($row) use ($business_id) {
                    $summary = $this->getPayrollAttendanceSummary($business_id, $row);
                    return $summary['total_paid_leave'];
                })
                ->addColumn('total_unpaid_leave', function ($row) use ($business_id) {
                    $summary = $this->getPayrollAttendanceSummary($business_id, $row);
                    return $summary['total_unpaid_leave'];
                })
                ->addColumn('total_holidays', function ($row) use ($business_id) {
                    $summary = $this->getPayrollAttendanceSummary($business_id, $row);
                    return $summary['total_holidays'];
                });

            $component_raw_columns = [];
            for ($i = 1; $i <= 5; $i++) {
                $column = 'earning_'.$i;
                $component_raw_columns[] = $column;
                $datatable->addColumn($column, function ($row) use ($i) {
                    return $this->formatPayrollComponentSlot($row, 'earning', $i);
                });
            }
            for ($i = 1; $i <= 5; $i++) {
                $column = 'deduction_'.$i;
                $component_raw_columns[] = $column;
                $datatable->addColumn($column, function ($row) use ($i) {
                    return $this->formatPayrollComponentSlot($row, 'deduction', $i);
                });
            }

            return $datatable
                ->editColumn('final_total', '<span class="display_currency" data-currency_symbol="true">{{$final_total}}</span>')
                ->filterColumn('user', function ($query, $keyword) {
                    $query->whereRaw("CONCAT(COALESCE(u.surname, ''), ' ', COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, '')) like ?", ["%{$keyword}%"]);
                })
                ->editColumn(
                    'payment_status',
                    '<a href="{{ action([\App\Http\Controllers\TransactionPaymentController::class, \'show\'], [$id])}}" class="view_payment_modal payment-status-label no-print" data-orig-value="{{$payment_status}}" data-status-name="{{__(\'lang_v1.\' . $payment_status)}}"><span class="label @payment_status($payment_status)">{{__(\'lang_v1.\' . $payment_status)}}
                         </span></a>
                        <span class="print_section">{{__(\'lang_v1.\' . $payment_status)}}</span>
                        '
                )
                ->removeColumn('id')
                ->rawColumns(array_merge(['action', 'final_total', 'payment_status'], $component_raw_columns))
                ->with('total_payroll', $total_payroll)
                ->make(true);
        }

        $employees = [];
        if (auth()->user()->can('essentials.create_payroll') || $can_view_all_payroll || $is_subadmin) {
            $employees = $this->__getEmployeesByLocation($business_id);
        }
        $departments = Category::forDropdown($business_id, 'hrm_department');
        $designations = Category::forDropdown($business_id, 'hrm_designation');
        $locations = BusinessLocation::forDropdown($business_id, true, false, true, true);

        return view('essentials::payroll.index')->with(compact('employees', 'departments', 'designations', 'locations'));
    }

    /**
     * Build payroll attendance summary for the payroll month.
     */
    protected function getPayrollAttendanceSummary($business_id, $row)
    {
        static $cache = [];
        $user_id = (int) ($row->expense_for ?? 0);
        $period_start = \Carbon\Carbon::parse($row->transaction_date)->startOfMonth();
        $period_end = $period_start->copy()->endOfMonth();
        $cache_key = $user_id.'|'.$period_start->format('Y-m');

        if (isset($cache[$cache_key])) {
            return $cache[$cache_key];
        }

        $total_working_days = (int) $this->essentialsUtil->getTotalWorkingDaysForGivenDateOfAnEmployee(
            $business_id,
            $user_id,
            $period_start->format('Y-m-d'),
            $period_end->format('Y-m-d')
        );
        $total_present = (int) $this->essentialsUtil->getTotalDaysWorkedForGivenDateOfAnEmployee(
            $business_id,
            $user_id,
            $period_start->format('Y-m-d'),
            $period_end->format('Y-m-d')
        );
        $total_half_day = (int) $this->essentialsUtil->getHalfDayCountForGivenDateOfAnEmployee(
            $business_id,
            $user_id,
            $period_start->format('Y-m-d'),
            $period_end->format('Y-m-d')
        );
        $leave_summary = $this->essentialsUtil->getLeaveSummaryForGivenDateOfAnEmployee(
            $business_id,
            $user_id,
            $period_start->format('Y-m-d'),
            $period_end->format('Y-m-d')
        );
        $total_paid_leave = (int) ($leave_summary['paid'] ?? 0);
        $total_unpaid_leave = (int) ($leave_summary['unpaid'] ?? 0);
        $total_holidays = max($period_end->daysInMonth - $total_working_days, 0);
        $total_absent = max($total_working_days - ($total_present + $total_paid_leave + $total_unpaid_leave), 0);

        $cache[$cache_key] = [
            'total_working_days' => $total_working_days,
            'total_absent' => $total_absent,
            'total_present' => $total_present,
            'total_half_day' => $total_half_day,
            'total_paid_leave' => $total_paid_leave,
            'total_unpaid_leave' => $total_unpaid_leave,
            'total_holidays' => $total_holidays,
        ];

        return $cache[$cache_key];
    }

    private function formatPayrollComponentSlot($row, string $kind, int $slot): string
    {
        $items = $this->getPayrollComponentItems($row, $kind);
        $item = $items[$slot - 1] ?? null;

        if (empty($item)) {
            return '<span class="text-muted">—</span>';
        }

        return $this->formatPayrollSingleComponentCell($item);
    }

    private function getPayrollComponentItems($row, string $kind): array
    {
        $items = [];

        if ($kind === 'earning') {
            $basic_salary = (float) ($row->essentials_duration ?? 0) * (float) ($row->essentials_amount_per_unit_duration ?? 0);
            if ($basic_salary > 0) {
                $items[] = [
                    'name' => __('essentials::lang.salary'),
                    'amount' => $basic_salary,
                    'type' => 'fixed',
                ];
            }

            $components = $this->decodePayrollComponentJson($row->essentials_allowances ?? null, 'allowance');
        } else {
            $components = $this->decodePayrollComponentJson($row->essentials_deductions ?? null, 'deduction');
        }

        foreach ($components['names'] as $i => $name) {
            if (count($items) >= 5) {
                break;
            }

            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }

            $items[] = [
                'name' => $name,
                'amount' => isset($components['amounts'][$i]) ? (float) $components['amounts'][$i] : 0,
                'type' => $components['types'][$i] ?? null,
            ];
        }

        return $items;
    }

    private function formatPayrollSingleComponentCell(array $item): string
    {
        $name = trim((string) ($item['name'] ?? ''));
        $amount = (float) ($item['amount'] ?? 0);

        return '<div class="payroll-component-cell" style="min-width:110px;">'
            .'<div class="payroll-component-name"><strong>'.e($name).'</strong></div>'
            .'<div class="payroll-component-amount" style="margin-top:6px;">'
            .'<span class="display_currency" data-currency_symbol="true" data-orig-value="'.$amount.'">'
            .$this->transactionUtil->num_f($amount, true)
            .'</span></div></div>';
    }

    private function decodePayrollComponentJson($json, string $type): array
    {
        $data = ! empty($json) ? json_decode($json, true) : [];
        if (! is_array($data)) {
            return ['names' => [], 'amounts' => [], 'types' => []];
        }

        if ($type === 'allowance') {
            return [
                'names' => $data['allowance_names'] ?? [],
                'amounts' => $data['allowance_amounts'] ?? [],
                'types' => $data['allowance_types'] ?? [],
            ];
        }

        return [
            'names' => $data['deduction_names'] ?? [],
            'amounts' => $data['deduction_amounts'] ?? [],
            'types' => $data['deduction_types'] ?? [],
        ];
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module')) && ! auth()->user()->can('essentials.create_payroll')) {
            abort(403, 'Unauthorized action.');
        }

        $employee_ids = array_values(array_filter((array) request()->input('employee_ids', [])));
        $employee_ids = User::where('business_id', $business_id)
            ->user()
            ->payrollEligible()
            ->whereIn('id', $employee_ids)
            ->pluck('id')
            ->toArray();

        if (empty($employee_ids)) {
            return redirect()->action([\Modules\Essentials\Http\Controllers\PayrollController::class, 'index'])
                ->with('status', [
                    'success' => 0,
                    'msg' => __('messages.something_went_wrong'),
                ]);
        }

        $month_year_arr = explode('/', request()->input('month_year'));
        $location_id = request()->get('primary_work_location');
        $month = $month_year_arr[0];
        $year = $month_year_arr[1];

        $transaction_date = $year.'-'.$month.'-01';

        //check if payrolls exists for the month year
        $payrolls = Transaction::where('business_id', $business_id)
                    ->where('type', 'payroll')
                    ->whereIn('expense_for', $employee_ids)
                    ->whereDate('transaction_date', $transaction_date)
                    ->get();

        $add_payroll_for = array_diff($employee_ids, $payrolls->pluck('expense_for')->toArray());

        if (! empty($add_payroll_for)) {
            $location = BusinessLocation::where('business_id', $business_id)
                            ->find($location_id);

            //initialize required data
            $start_date = $transaction_date;
            $end_date = \Carbon::parse($start_date)->lastOfMonth();
            $month_name = $end_date->format('F');

            $employees = User::where('business_id', $business_id)
                            ->user()
                            ->payrollEligible()
                            ->whereIn('id', $add_payroll_for)
                            ->get();

            $payrolls = [];
            foreach ($employees as $employee) {

                //get employee info
                $payrolls[$employee->id]['name'] = $employee->user_full_name;

                // get allowances to find performance amount
                $allowances_and_deductions = $this->essentialsUtil->getEmployeeAllowancesAndDeductions($business_id, $employee->id, $start_date, $end_date->format('Y-m-d'));
                $basic_salary = (float) $employee->essentials_salary;
                $performance_amount = 0;
                $performance_amount_type = 'fixed';
                $performance_percent = 0;
                foreach ($allowances_and_deductions as $ad) {
                    if ($ad->type == 'allowance' && strtolower(trim((string) $ad->description)) == 'performance') {
                        $performance_amount += (float) $ad->amount;
                        $performance_amount_type = $ad->amount_type;
                        if ($ad->amount_type == 'percent') {
                            $performance_percent = (float) $ad->amount;
                        }
                    }
                }

                if ($performance_amount_type === 'percent') {
                    $performance_amount = ($basic_salary * $performance_percent) / 100;
                }

                $payrolls[$employee->id]['essentials_salary'] = $basic_salary;
                $payrolls[$employee->id]['performance_amount'] = round($performance_amount, 2);
                $payrolls[$employee->id]['essentials_pay_period'] = $employee->essentials_pay_period;
                $leave_summary = $this->essentialsUtil->getLeaveSummaryForGivenDateOfAnEmployee($business_id, $employee->id, $start_date, $end_date->format('Y-m-d'));
                $payrolls[$employee->id]['leave_type_summary'] = $this->essentialsUtil->getLeaveTypeSummaryForGivenDateOfAnEmployee($business_id, $employee->id, $start_date, $end_date->format('Y-m-d'));
                $payrolls[$employee->id]['total_leaves'] = $leave_summary['total'];
                $payrolls[$employee->id]['paid_leaves'] = $leave_summary['paid'];
                $payrolls[$employee->id]['unpaid_leaves'] = $leave_summary['unpaid'];
                $payrolls[$employee->id]['total_days_worked'] = $this->essentialsUtil->getTotalDaysWorkedForGivenDateOfAnEmployee($business_id, $employee->id, $start_date, $end_date->format('Y-m-d'));
                $total_working_days = $this->essentialsUtil->getTotalWorkingDaysForGivenDateOfAnEmployee($business_id, $employee->id, $start_date, $end_date->format('Y-m-d'));
                $payrolls[$employee->id]['total_working_days'] = $total_working_days;
                $total_holidays = max($end_date->daysInMonth - $total_working_days, 0);
                $payrolls[$employee->id]['total_holidays'] = $total_holidays;
                $payrolls[$employee->id]['half_day_count'] = $this->essentialsUtil->getHalfDayCountForGivenDateOfAnEmployee($business_id, $employee->id, $start_date, $end_date->format('Y-m-d'));
                $payrolls[$employee->id]['days_in_month'] = $end_date->daysInMonth;
                if ($this->usesCalendarDaySalary($employee->essentials_pay_period)) {
                    $payrolls[$employee->id]['calendar_salary_calc'] = $this->calculateCalendarDayBasedSalary(
                        $basic_salary,
                        $transaction_date,
                        $payrolls[$employee->id]['total_days_worked'],
                        $payrolls[$employee->id]['paid_leaves'],
                        $payrolls[$employee->id]['half_day_count'],
                        $total_holidays
                    );
                    $this->applyPayrollSalaryDayBasis($payrolls[$employee->id]['calendar_salary_calc'], $basic_salary);
                }

                $day_rates = $this->resolvePayrollDayRates($basic_salary, $performance_amount, $performance_amount_type, $performance_percent);
                $basic_per_day = $day_rates['basic_per_day'];
                $performance_per_day = $day_rates['performance_per_day'];
                $payable_days = 0;

                if (! empty($payrolls[$employee->id]['calendar_salary_calc'])) {
                    $payable_days = (float) $payrolls[$employee->id]['calendar_salary_calc']['payable_days'];
                } elseif ($employee->essentials_pay_period == 'week') {
                    $payable_days = 4;
                } elseif ($employee->essentials_pay_period == 'day') {
                    $payable_days = $day_rates['salary_days'];
                } else {
                    $payable_days = 1;
                }

                $full_performance = $day_rates['full_performance'];

                $absent_days = max($total_working_days - ($payrolls[$employee->id]['total_days_worked'] + $payrolls[$employee->id]['paid_leaves'] + $payrolls[$employee->id]['unpaid_leaves']), 0);
                $attendance_deduction = $this->calculateAttendanceDeduction(
                    $day_rates['combined_per_day'],
                    $payrolls[$employee->id]['unpaid_leaves'],
                    $absent_days,
                    $payrolls[$employee->id]['half_day_count']
                );

                $payrolls[$employee->id]['salary_days'] = $day_rates['salary_days'];
                $payrolls[$employee->id]['basic_per_day'] = $basic_per_day;
                $payrolls[$employee->id]['performance_per_day'] = $performance_per_day;
                $payrolls[$employee->id]['combined_per_day'] = $day_rates['combined_per_day'];
                $payrolls[$employee->id]['full_performance'] = $full_performance;
                $payrolls[$employee->id]['payable_days'] = $payable_days;
                $payrolls[$employee->id]['attendance_deduction'] = $attendance_deduction;
                if (! empty($payrolls[$employee->id]['calendar_salary_calc'])) {
                    $payrolls[$employee->id]['calendar_salary_calc']['lop_deduction'] = $attendance_deduction;
                }

                if ($full_performance > 0 || $performance_amount_type === 'percent') {
                    $payrolls[$employee->id]['allowances']['allowance_names'][] = 'Performance';
                    $payrolls[$employee->id]['allowances']['allowance_amounts'][] = $full_performance;
                    $payrolls[$employee->id]['allowances']['allowance_types'][] = 'fixed';
                    $payrolls[$employee->id]['allowances']['allowance_percents'][] = 0;
                }

                //get total work duration of employee(attendance)
                $payrolls[$employee->id]['total_work_duration'] = $this->essentialsUtil->getTotalWorkDuration('hour', $employee->id, $business_id, $start_date, $end_date->format('Y-m-d'));

                //get total earned commission for employee
                $business_details = $this->businessUtil->getDetails($business_id);
                $pos_settings = empty($business_details->pos_settings) ? $this->businessUtil->defaultPosSettings() : json_decode($business_details->pos_settings, true);

                $commsn_calculation_type = empty($pos_settings['cmmsn_calculation_type']) || $pos_settings['cmmsn_calculation_type'] == 'invoice_value' ? 'invoice_value' : $pos_settings['cmmsn_calculation_type'];

                $total_commission = 0;
                if ($commsn_calculation_type == 'payment_received') {
                    $payment_details = $this->transactionUtil->getTotalPaymentWithCommission($business_id, $start_date, $end_date, null, $employee->id);
                    //Get Commision
                    $total_commission = $employee->cmmsn_percent * $payment_details['total_payment_with_commission'] / 100;
                } else {
                    $sell_details = $this->transactionUtil->getTotalSellCommission($business_id, $start_date, $end_date, null, $employee->id);
                    $total_commission = $employee->cmmsn_percent * $sell_details['total_sales_with_commission'] / 100;
                }

                if ($total_commission > 0) {
                    $payrolls[$employee->id]['allowances']['allowance_names'][] = __('essentials::lang.sale_commission');
                    $payrolls[$employee->id]['allowances']['allowance_amounts'][] = $total_commission;
                    $payrolls[$employee->id]['allowances']['allowance_types'][] = 'fixed';
                    $payrolls[$employee->id]['allowances']['allowance_percents'][] = 0;
                }
                $settings = $this->essentialsUtil->getEssentialsSettings();
                //get total sales added by the employee
                $sale_totals = $this->transactionUtil->getUserTotalSales($business_id, $employee->id, $start_date, $end_date);

                $total_sales = ! empty($settings['calculate_sales_target_commission_without_tax']) && $settings['calculate_sales_target_commission_without_tax'] == 1 ? $sale_totals['total_sales_without_tax'] : $sale_totals['total_sales'];

                //get sales target if exists
                $sales_target = EssentialsUserSalesTarget::where('user_id', $employee->id)
                                                    ->where('target_start', '<=', $total_sales)
                                                    ->where('target_end', '>=', $total_sales)
                                                    ->first();

                $total_sales_target_commission_percent = ! empty($sales_target) ? $sales_target->commission_percent : 0;

                $total_sales_target_commission = $this->transactionUtil->calc_percentage($total_sales, $total_sales_target_commission_percent);

                if ($total_sales_target_commission > 0) {
                    $payrolls[$employee->id]['allowances']['allowance_names'][] = __('essentials::lang.sales_target_commission');
                    $payrolls[$employee->id]['allowances']['allowance_amounts'][] = $total_sales_target_commission;
                    $payrolls[$employee->id]['allowances']['allowance_types'][] = 'fixed';
                    $payrolls[$employee->id]['allowances']['allowance_percents'][] = 0;
                }

                //get earnings & deductions of employee
                foreach ($allowances_and_deductions as $ad) {
                    if ($ad->type == 'allowance') {
                        if (strtolower(trim((string)$ad->description)) == 'performance') {
                            continue;
                        }
                        $payrolls[$employee->id]['allowances']['allowance_names'][] = $ad->description;
                        $payrolls[$employee->id]['allowances']['allowance_amounts'][] = $ad->amount_type == 'fixed' ? $ad->amount : 0;
                        $payrolls[$employee->id]['allowances']['allowance_types'][] = $ad->amount_type;
                        $payrolls[$employee->id]['allowances']['allowance_percents'][] = $ad->amount_type == 'percent' ? $ad->amount : 0;
                    } else {
                        $payrolls[$employee->id]['deductions']['deduction_names'][] = $ad->description;
                        $payrolls[$employee->id]['deductions']['deduction_amounts'][] = $ad->amount_type == 'fixed' ? $ad->amount : 0;
                        $payrolls[$employee->id]['deductions']['deduction_types'][] = $ad->amount_type;
                        $payrolls[$employee->id]['deductions']['deduction_percents'][] = $ad->amount_type == 'percent' ? $ad->amount : 0;
                    }
                }

                $duration_unit = $employee->essentials_pay_period == 'day' ? 'day' : ($employee->essentials_pay_period == 'week' ? 'week' : 'month');
                $duration_value = 1;
                if ($employee->essentials_pay_period == 'week') {
                    $duration_value = 4;
                } elseif ($employee->essentials_pay_period == 'day') {
                    $duration_value = $day_rates['salary_days'];
                } elseif (! empty($payrolls[$employee->id]['calendar_salary_calc'])) {
                    $duration_unit = 'day';
                    $duration_value = $payable_days;
                }
                $this->applyPermanentDeductions(
                    $payrolls[$employee->id]['deductions'],
                    $business_id,
                    $employee->id,
                    $transaction_date,
                    $day_rates['combined_per_day'],
                    $duration_unit,
                    $duration_value
                );
            }

            $action = 'create';

            return view('essentials::payroll.create')
                    ->with(compact('month_name', 'transaction_date', 'year', 'payrolls', 'action', 'location'));
        } else {
            return redirect()->action([\Modules\Essentials\Http\Controllers\PayrollController::class, 'index'])
                ->with('status',
                    [
                        'success' => true,
                        'msg' => __('essentials::lang.payroll_already_added_for_given_user'),
                    ]
                );
        }
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  Request  $request
     * @return Response
     */
    public function store(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module')) && ! auth()->user()->can('essentials.create_payroll')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $transaction_date = $request->input('transaction_date');
            $payrolls = $request->input('payrolls');
            $eligible_employee_ids = User::where('business_id', $business_id)
                ->user()
                ->payrollEligible()
                ->whereIn('id', array_keys($payrolls))
                ->pluck('id')
                ->toArray();
            $payrolls = array_intersect_key($payrolls, array_flip($eligible_employee_ids));
            $notify_employee = ! empty($request->input('notify_employee')) ? 1 : 0;
            $payroll_group['business_id'] = $business_id;
            $payroll_group['name'] = $request->input('payroll_group_name');
            $payroll_group['status'] = $request->input('payroll_group_status');
            $payroll_group['gross_total'] = $this->transactionUtil->num_uf($request->input('total_gross_amount'));
            $payroll_group['location_id'] = $request->input('location_id');
            $payroll_group['created_by'] = auth()->user()->id;

            DB::beginTransaction();

            $payroll_group = PayrollGroup::create($payroll_group);
            $transaction_ids = [];
            foreach ($payrolls as $key => $payroll) {
                [$deduction_amount, $deduction_unit, $deduction_duration] = $this->resolvePayrollDeductionSalaryParams($payroll);
                $this->applyPermanentDeductions(
                    $payroll,
                    $business_id,
                    $payroll['expense_for'],
                    $transaction_date,
                    $deduction_amount,
                    $deduction_unit,
                    $deduction_duration
                );

                $payroll['transaction_date'] = $transaction_date;
                $payroll['business_id'] = $business_id;
                $payroll['created_by'] = auth()->user()->id;
                $payroll['type'] = 'payroll';
                $payroll['payment_status'] = 'due';
                $payroll['status'] = 'final';
                $payroll['total_before_tax'] = $payroll['final_total'];
                $payroll['essentials_amount_per_unit_duration'] = $this->moduleUtil->num_uf($payroll['essentials_amount_per_unit_duration']);

                $allowances_and_deductions = $this->getAllowanceAndDeductionJson($payroll);
                $payroll['essentials_allowances'] = $allowances_and_deductions['essentials_allowances'];
                $payroll['essentials_deductions'] = $allowances_and_deductions['essentials_deductions'];

                //Update reference count
                $ref_count = $this->moduleUtil->setAndGetReferenceCount('payroll');

                //Generate reference number
                if (empty($payroll['ref_no'])) {
                    $settings = request()->session()->get('business.essentials_settings');
                    $settings = ! empty($settings) ? json_decode($settings, true) : [];
                    $prefix = ! empty($settings['payroll_ref_no_prefix']) ? $settings['payroll_ref_no_prefix'] : '';
                    $payroll['ref_no'] = $this->moduleUtil->generateReferenceNumber('payroll', $ref_count, null, $prefix);
                }
                unset(
                    $payroll['allowance_names'],
                    $payroll['allowance_types'],
                    $payroll['allowance_percent'],
                    $payroll['allowance_amounts'],
                    $payroll['deduction_names'],
                    $payroll['deduction_types'],
                    $payroll['deduction_percent'],
                    $payroll['deduction_amounts'],
                    $payroll['total'],
                    $payroll['attendance_deduction'],
                    $payroll['total_working_days'],
                    $payroll['total_days_worked'],
                    $payroll['paid_leaves'],
                    $payroll['unpaid_leaves'],
                    $payroll['half_day_count'],
                    $payroll['absent_days'],
                    $payroll['monthly_salary'],
                    $payroll['days_in_month']
                );

                $transaction = Transaction::create($payroll);
                $transaction_ids[] = $transaction->id;

                if ($notify_employee && $payroll_group->status == 'final') {
                    $transaction->action = 'created';
                    $transaction->transaction_for->notify(new PayrollNotification($transaction));
                }
            }

            $payroll_group->payrollGroupTransactions()->sync($transaction_ids);

            DB::commit();

            $output = ['success' => true,
                'msg' => __('lang_v1.added_success'),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return redirect()->action([\Modules\Essentials\Http\Controllers\PayrollController::class, 'index'])->with('status', $output);
    }

    private function getAllowanceAndDeductionJson($payroll)
    {
        $allowance_names = $payroll['allowance_names'];
        $allowance_types = $payroll['allowance_types'];
        $allowance_percents = $payroll['allowance_percent'];
        $allowance_names_array = [];
        $allowance_percent_array = [];
        $allowance_amounts = [];

        foreach ($payroll['allowance_amounts'] as $key => $value) {
            if (! empty($allowance_names[$key])) {
                $allowance_amounts[] = $this->moduleUtil->num_uf($value);
                $allowance_names_array[] = $allowance_names[$key];
                $allowance_percent_array[] = ! empty($allowance_percents[$key]) ? $this->moduleUtil->num_uf($allowance_percents[$key]) : 0;
            }
        }

        $deduction_names = $payroll['deduction_names'];
        $deduction_types = $payroll['deduction_types'];
        $deduction_percents = $payroll['deduction_percent'];
        $deduction_names_array = [];
        $deduction_types_array = [];
        $deduction_percents_array = [];
        $deduction_amounts = [];
        foreach ($payroll['deduction_amounts'] as $key => $value) {
            if (! empty($deduction_names[$key]) && ! $this->isAttendanceCalendarDeductionName($deduction_names[$key])) {
                $deduction_names_array[] = $deduction_names[$key];
                $deduction_amounts[] = $this->moduleUtil->num_uf($value);
                $deduction_types_array[] = $deduction_types[$key] ?? 'fixed';
                $deduction_percents_array[] = ! empty($deduction_percents[$key]) ? $this->moduleUtil->num_uf($deduction_percents[$key]) : 0;
            }
        }

        $output['essentials_allowances'] = json_encode([
            'allowance_names' => $allowance_names_array,
            'allowance_amounts' => $allowance_amounts,
            'allowance_types' => $allowance_types,
            'allowance_percents' => $allowance_percent_array,
        ]);
        $output['essentials_deductions'] = json_encode([
            'deduction_names' => $deduction_names_array,
            'deduction_amounts' => $deduction_amounts,
            'deduction_types' => $deduction_types_array,
            'deduction_percents' => $deduction_percents_array,
        ]);

        return $output;
    }

    private function addOrUpdateDeductionRow(&$deduction_set, $name, $amount = 0, $amount_type = 'fixed', $percent = 0, $overwrite_amount = false)
    {
        if (! is_array($deduction_set)) {
            $deduction_set = [];
        }
        $percent_key = array_key_exists('deduction_percent', $deduction_set) ? 'deduction_percent' : 'deduction_percents';
        $names = $deduction_set['deduction_names'] ?? [];
        $amounts = $deduction_set['deduction_amounts'] ?? [];
        $types = $deduction_set['deduction_types'] ?? [];
        $percents = $deduction_set[$percent_key] ?? [];

        $matched_index = null;
        foreach ($names as $idx => $existing_name) {
            if (mb_strtolower(trim((string) $existing_name)) === mb_strtolower(trim((string) $name))) {
                $matched_index = $idx;
                break;
            }
        }

        if ($matched_index === null) {
            $names[] = $name;
            $amounts[] = $amount;
            $types[] = $amount_type;
            $percents[] = $percent;
        } else {
            $names[$matched_index] = $name;
            $types[$matched_index] = $amount_type;
            $percents[$matched_index] = $percent;
            if ($overwrite_amount) {
                $amounts[$matched_index] = $amount;
            } elseif (! isset($amounts[$matched_index])) {
                $amounts[$matched_index] = 0;
            }
        }

        $deduction_set['deduction_names'] = array_values($names);
        $deduction_set['deduction_amounts'] = array_values($amounts);
        $deduction_set['deduction_types'] = array_values($types);
        $deduction_set[$percent_key] = array_values($percents);
    }

    private function removeDeductionRowByName(&$deduction_set, $name)
    {
        if (! is_array($deduction_set)) {
            return;
        }

        $percent_key = array_key_exists('deduction_percent', $deduction_set) ? 'deduction_percent' : 'deduction_percents';
        $names = $deduction_set['deduction_names'] ?? [];
        $amounts = $deduction_set['deduction_amounts'] ?? [];
        $types = $deduction_set['deduction_types'] ?? [];
        $percents = $deduction_set[$percent_key] ?? [];

        foreach ($names as $idx => $existing_name) {
            if (mb_strtolower(trim((string) $existing_name)) === mb_strtolower(trim((string) $name))) {
                unset($names[$idx], $amounts[$idx], $types[$idx], $percents[$idx]);
            }
        }

        $deduction_set['deduction_names'] = array_values($names);
        $deduction_set['deduction_amounts'] = array_values($amounts);
        $deduction_set['deduction_types'] = array_values($types);
        $deduction_set[$percent_key] = array_values($percents);
    }

    private function isAttendanceCalendarDeductionName($name)
    {
        $normalized = mb_strtolower(trim((string) $name));
        if ($normalized === '') {
            return false;
        }

        if ($normalized === 'attendance deduction') {
            return true;
        }

        if (stripos($normalized, 'attendance') === false) {
            return false;
        }

        return stripos($normalized, 'calendar') !== false
            || stripos($normalized, 'calend') !== false;
    }

    private function removeAttendanceCalendarDeductionRows(&$deduction_set)
    {
        if (! is_array($deduction_set)) {
            return;
        }

        $percent_key = array_key_exists('deduction_percent', $deduction_set) ? 'deduction_percent' : 'deduction_percents';
        $names = $deduction_set['deduction_names'] ?? [];
        $amounts = $deduction_set['deduction_amounts'] ?? [];
        $types = $deduction_set['deduction_types'] ?? [];
        $percents = $deduction_set[$percent_key] ?? [];

        foreach ($names as $idx => $existing_name) {
            if ($this->isAttendanceCalendarDeductionName($existing_name)) {
                unset($names[$idx], $amounts[$idx], $types[$idx], $percents[$idx]);
            }
        }

        $deduction_set['deduction_names'] = array_values($names);
        $deduction_set['deduction_amounts'] = array_values($amounts);
        $deduction_set['deduction_types'] = array_values($types);
        $deduction_set[$percent_key] = array_values($percents);
    }

    private function resolvePayrollDeductionSalaryParams($payroll)
    {
        if (! empty($payroll['monthly_salary'])) {
            return [
                $this->moduleUtil->num_uf($payroll['monthly_salary']),
                'month',
                1,
            ];
        }

        return [
            $this->moduleUtil->num_uf($payroll['essentials_amount_per_unit_duration']),
            $payroll['essentials_duration_unit'] ?? 'month',
            $this->moduleUtil->num_uf($payroll['essentials_duration'] ?? 1),
        ];
    }

    private function calculateAttendanceDeduction($combined_per_day, $unpaid_leaves, $absent_days, $half_day_count = 0)
    {
        $combined_per_day = (float) $combined_per_day;
        $deduction_days = (float) $unpaid_leaves + (float) $absent_days + ((float) $half_day_count * 0.5);

        return round($combined_per_day * $deduction_days, 2);
    }

    private function getPayrollSalaryDays()
    {
        return 30;
    }

    private function resolvePayrollDayRates($basic_salary, $performance_amount, $performance_amount_type = 'fixed', $performance_percent = 0)
    {
        $salary_days = $this->getPayrollSalaryDays();
        $basic_salary = (float) $basic_salary;
        $full_performance = (float) $performance_amount;

        if ($performance_amount_type === 'percent') {
            $full_performance = ($basic_salary * (float) $performance_percent) / 100;
        }

        $basic_per_day = $salary_days > 0 ? ($basic_salary / $salary_days) : 0;
        $performance_per_day = $salary_days > 0 ? ($full_performance / $salary_days) : 0;

        return [
            'salary_days' => $salary_days,
            'basic_per_day' => $basic_per_day,
            'performance_per_day' => $performance_per_day,
            'combined_per_day' => $basic_per_day + $performance_per_day,
            'full_performance' => round($full_performance, 2),
        ];
    }

    private function applyPayrollSalaryDayBasis(array &$calendar_salary_calc, $basic_salary)
    {
        if (empty($calendar_salary_calc)) {
            return;
        }

        $salary_days = $this->getPayrollSalaryDays();
        $basic_salary = (float) $basic_salary;
        $basic_per_day = $salary_days > 0 ? ($basic_salary / $salary_days) : 0;
        $payable_days = (float) ($calendar_salary_calc['payable_days'] ?? 0);
        $earned_salary = round($basic_per_day * $payable_days, 2);

        $calendar_salary_calc['salary_days'] = $salary_days;
        $calendar_salary_calc['per_day_salary'] = $basic_per_day;
        $calendar_salary_calc['earned_salary'] = $earned_salary;
        $calendar_salary_calc['lop_deduction'] = round(max($basic_salary - $earned_salary, 0), 2);
    }

    private function usesCalendarDaySalary($pay_period)
    {
        if (method_exists($this->essentialsUtil, 'usesCalendarDaySalary')) {
            return $this->essentialsUtil->usesCalendarDaySalary($pay_period);
        }

        return empty($pay_period) || $pay_period === 'month';
    }

    private function calculateCalendarDayBasedSalary($monthly_salary, $transaction_date, $present_days, $paid_leaves, $half_day_count = 0, $total_holidays = 0)
    {
        if (method_exists($this->essentialsUtil, 'calculateCalendarDayBasedSalary')) {
            return $this->essentialsUtil->calculateCalendarDayBasedSalary(
                $monthly_salary,
                $transaction_date,
                $present_days,
                $paid_leaves,
                $half_day_count,
                $total_holidays
            );
        }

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

    private function getCalendarPerDaySalary($monthly_salary, $transaction_date)
    {
        if (method_exists($this->essentialsUtil, 'getCalendarPerDaySalary')) {
            return $this->essentialsUtil->getCalendarPerDaySalary($monthly_salary, $transaction_date);
        }

        $days_in_month = \Carbon::parse($transaction_date)->daysInMonth;

        return $days_in_month > 0 ? ((float) $monthly_salary / $days_in_month) : 0;
    }

    private function applyPermanentDeductions(&$deduction_set, $business_id, $employee_id, $transaction_date, $amount_per_unit_duration = 0, $duration_unit = 'month', $total_duration = 1)
    {
        if (! is_array($deduction_set)) {
            $deduction_set = [];
        }
        $percent_key = array_key_exists('deduction_percent', $deduction_set) ? 'deduction_percent' : 'deduction_percents';
        $names = $deduction_set['deduction_names'] ?? [];
        $amounts = $deduction_set['deduction_amounts'] ?? [];
        $types = $deduction_set['deduction_types'] ?? [];
        $percents = $deduction_set[$percent_key] ?? [];
        foreach ($names as $idx => $existing_name) {
            if (stripos(trim((string) $existing_name), 'Total unpaid leave') === 0) {
                unset($names[$idx], $amounts[$idx], $types[$idx], $percents[$idx]);
            }
        }
        $deduction_set['deduction_names'] = array_values($names);
        $deduction_set['deduction_amounts'] = array_values($amounts);
        $deduction_set['deduction_types'] = array_values($types);
        $deduction_set[$percent_key] = array_values($percents);

        $user = User::where('business_id', $business_id)->find($employee_id);
        $component_map = [
            'esic' => 'ESIC',
            'pf' => 'PF',
            'insurance' => 'Insurance',
            'loan' => 'Loan',
            'other' => 'Other',
        ];
        $base_salary = (float) $amount_per_unit_duration * max((float) $total_duration, 1);
        foreach ($component_map as $key => $component_name) {
            $type_field = 'essentials_'.$key.'_type';
            $value_field = 'essentials_'.$key.'_value';
            $component_type = ! empty($user) && in_array($user->{$type_field}, ['fixed', 'percent']) ? $user->{$type_field} : 'fixed';
            $component_value = ! empty($user) && is_numeric($user->{$value_field}) ? (float) $user->{$value_field} : 0;
            $component_amount = $component_type === 'percent' ? round(($base_salary * $component_value) / 100, 2) : $component_value;
            $component_percent = $component_type === 'percent' ? $component_value : 0;
            if ($component_amount > 0) {
                $this->addOrUpdateDeductionRow($deduction_set, $component_name, $component_amount, $component_type, $component_percent, true);
            } else {
                $this->removeDeductionRowByName($deduction_set, $component_name);
            }
        }

        $month_start = \Carbon::parse($transaction_date)->startOfMonth()->format('Y-m-d');
        $month_end = \Carbon::parse($transaction_date)->endOfMonth()->format('Y-m-d');
        $leave_summary = $this->essentialsUtil->getLeaveSummaryForGivenDateOfAnEmployee($business_id, $employee_id, $month_start, $month_end);
        $unpaid_days = (int) ($leave_summary['unpaid'] ?? 0);

        $working_days = (int) $this->essentialsUtil->getTotalWorkingDaysForGivenDateOfAnEmployee($business_id, $employee_id, $month_start, $month_end);
        $amount_per_unit_duration = (float) $amount_per_unit_duration;
        $duration_unit = mb_strtolower(trim((string) $duration_unit));
        $per_day_salary = 0;
        if ($duration_unit === 'day') {
            $per_day_salary = $amount_per_unit_duration;
        } elseif ($duration_unit === 'week') {
            $per_day_salary = $amount_per_unit_duration / 7;
        } elseif ($this->usesCalendarDaySalary($duration_unit)) {
            $per_day_salary = $this->getCalendarPerDaySalary($amount_per_unit_duration, $transaction_date);
        } else {
            $per_day_salary = $working_days > 0 ? ($amount_per_unit_duration / $working_days) : 0;
        }

        $unpaid_leave_deduction_amount = round($per_day_salary * $unpaid_days, 2);
        if ($unpaid_leave_deduction_amount > 0) {
            $unpaid_leave_desc = 'Total unpaid leave ('.$unpaid_days.' days)';
            $this->addOrUpdateDeductionRow($deduction_set, $unpaid_leave_desc, $unpaid_leave_deduction_amount, 'fixed', 0, true);
        }
    }

    /**
     * Show the specified resource.
     *
     * @return Response
     */
    public function show($id)
    {
        $business_id = request()->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        $query = Transaction::where('business_id', $business_id)
                        ->with(['transaction_for', 'payment_lines']);

        if (! auth()->user()->can('essentials.view_all_payroll')) {
            $query->where('expense_for', auth()->user()->id);
        }
        $payroll = $query->findOrFail($id);

        $transaction_date = \Carbon::parse($payroll->transaction_date);

        $department = Category::where('category_type', 'hrm_department')
                        ->find($payroll->transaction_for->essentials_department_id);

        $designation = Category::where('category_type', 'hrm_designation')
                        ->find($payroll->transaction_for->essentials_designation_id);

        $location = BusinessLocation::where('business_id', $business_id)
                        ->find($payroll->transaction_for->location_id);

        $month_name = $transaction_date->format('F');
        $year = $transaction_date->format('Y');
        $allowances = ! empty($payroll->essentials_allowances) ? json_decode($payroll->essentials_allowances, true) : [];
        if (! is_array($allowances)) {
            $allowances = [];
        }
        $allowances = array_merge([
            'allowance_names' => [],
            'allowance_amounts' => [],
            'allowance_types' => [],
            'allowance_percents' => [],
        ], $allowances);

        $deductions = ! empty($payroll->essentials_deductions) ? json_decode($payroll->essentials_deductions, true) : [];
        if (! is_array($deductions)) {
            $deductions = [];
        }
        $deductions = array_merge([
            'deduction_names' => [],
            'deduction_amounts' => [],
            'deduction_types' => [],
            'deduction_percents' => [],
        ], $deductions);

        $bank_details = json_decode($payroll->transaction_for->bank_details, true);
        if (! is_array($bank_details)) {
            $bank_details = [];
        }
        $payment_types = $this->moduleUtil->payment_types();
        $final_total_in_words = $this->commonUtil->numToIndianFormat($payroll->final_total);

        $start_of_month = \Carbon::parse($payroll->transaction_date);
        $end_of_month = \Carbon::parse($payroll->transaction_date)->endOfMonth();

        $attendance_summary = $this->getPayrollAttendanceSummary($business_id, $payroll);
        $total_working_days = $attendance_summary['total_working_days'];
        $total_days_present = $attendance_summary['total_present'];
        $total_absent = $attendance_summary['total_absent'];
        $total_holidays = $attendance_summary['total_holidays'];
        $days_in_a_month = $start_of_month->daysInMonth;

        $total_work_duration = $this->essentialsUtil->getTotalWorkDuration('hour',
        $payroll->transaction_for->id, $business_id, $start_of_month->format('Y-m-d'),
        $end_of_month->format('Y-m-d'));

        $business = Business::find($business_id);
        $payroll_logo_filename = (string) (session('business.logo', '') ?: (($business && $business->logo) ? $business->logo : ''));
        $payroll_logo_url = null;
        $logoDiskCandidates = [];
        if ($payroll_logo_filename !== '') {
            $logoDiskCandidates[] = public_path('uploads/business_logos/'.$payroll_logo_filename);
            $logoDiskCandidates[] = base_path('public/uploads/business_logos/'.$payroll_logo_filename);
        }
        $logoDiskCandidates[] = public_path('img/akalp-logo.png');
        $logoDiskCandidates[] = base_path('public/img/akalp-logo.png');
        $logoDiskCandidates[] = base_path('img/akalp-logo.png');

        foreach ($logoDiskCandidates as $diskPath) {
            if (is_file($diskPath) && is_readable($diskPath)) {
                $ext = strtolower(pathinfo($diskPath, PATHINFO_EXTENSION));
                $mime = $ext === 'jpg' || $ext === 'jpeg' ? 'image/jpeg' : ($ext === 'webp' ? 'image/webp' : 'image/png');
                $payroll_logo_url = 'data:'.$mime.';base64,'.base64_encode(file_get_contents($diskPath));
                break;
            }
        }

        $payroll_earnings = $this->preparePayslipEarnings($payroll, $allowances);

        $company_location = $location ?: BusinessLocation::where('business_id', $business_id)->orderBy('id')->first();
        $prepared_by_user = ! empty($payroll->created_by) ? User::find($payroll->created_by) : null;
        $prepared_by_name = $prepared_by_user ? trim((string) $prepared_by_user->user_full_name) : '';

        return view('essentials::payroll.show')
        ->with(compact('payroll', 'month_name', 'allowances', 'deductions', 'year', 'payment_types',
        'bank_details', 'designation', 'department', 'final_total_in_words', 'days_in_a_month',
        'total_work_duration', 'total_working_days', 'location', 'company_location', 'prepared_by_name',
        'total_days_present', 'total_absent', 'total_holidays', 'payroll_logo_url', 'payroll_earnings', 'business'));
    }

    private function isPerformanceAllowanceName($name)
    {
        return strtolower(trim((string) $name)) === 'performance';
    }

    private function preparePayslipEarnings($payroll, array $allowances)
    {
        $performance_total = 0;
        $filtered_allowances = [
            'allowance_names' => [],
            'allowance_amounts' => [],
            'allowance_types' => [],
            'allowance_percents' => [],
        ];

        foreach ($allowances['allowance_names'] ?? [] as $key => $name) {
            $amount = (float) ($allowances['allowance_amounts'][$key] ?? 0);
            if ($this->isPerformanceAllowanceName($name)) {
                $performance_total += $amount;

                continue;
            }

            if (trim((string) $name) === '' && $amount <= 0) {
                continue;
            }

            $filtered_allowances['allowance_names'][] = $name;
            $filtered_allowances['allowance_amounts'][] = $amount;
            $filtered_allowances['allowance_types'][] = $allowances['allowance_types'][$key] ?? 'fixed';
            $filtered_allowances['allowance_percents'][] = $allowances['allowance_percents'][$key] ?? 0;
        }

        $salary_line = (float) $payroll->essentials_duration * (float) $payroll->essentials_amount_per_unit_duration;
        $monthly_basic = (float) ($payroll->transaction_for->essentials_salary ?? 0);
        $salary_days = $this->getPayrollSalaryDays();
        $basic_per_day = $salary_days > 0 ? ($monthly_basic / $salary_days) : 0;
        $amount_per_unit = (float) $payroll->essentials_amount_per_unit_duration;
        $combined_per_day = $basic_per_day + ($salary_days > 0 ? ($performance_total / $salary_days) : 0);
        $show_basic_performance_label = $performance_total > 0
            || ($monthly_basic > 0 && $amount_per_unit + 0.01 > $basic_per_day);
        $payslip_salary_amount = $salary_line;

        if ($performance_total > 0) {
            if ($amount_per_unit + 0.01 < $combined_per_day) {
                $payslip_salary_amount = $salary_line + $performance_total;
            }
        }

        $total_earnings = $payslip_salary_amount;
        foreach ($filtered_allowances['allowance_amounts'] as $amount) {
            $total_earnings += (float) $amount;
        }

        return [
            'payslip_salary_amount' => round($payslip_salary_amount, 2),
            'show_basic_performance_label' => $show_basic_performance_label,
            'filtered_allowances' => $filtered_allowances,
            'total_earnings' => round($total_earnings, 2),
        ];
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return Response
     */
    public function edit($id)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || ! $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module')) && ! auth()->user()->can('essentials.update_payroll')) {
            abort(403, 'Unauthorized action.');
        }

        $payroll = Transaction::where('business_id', $business_id)
                                ->with(['transaction_for'])
                                ->where('type', 'payroll')
                                ->findOrFail($id);

        $transaction_date = \Carbon::parse($payroll->transaction_date);
        $month_name = $transaction_date->format('F');
        $year = $transaction_date->format('Y');
        $allowances = ! empty($payroll->essentials_allowances) ? json_decode($payroll->essentials_allowances, true) : [];
        $deductions = ! empty($payroll->essentials_deductions) ? json_decode($payroll->essentials_deductions, true) : [];

        return view('essentials::payroll.edit')->with(compact('payroll', 'month_name', 'allowances', 'deductions', 'year'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @return Response
     */
    public function update(Request $request, $id)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module')) && ! auth()->user()->can('essentials.update_payroll')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $input = $request->only(['essentials_duration', 'essentials_amount_per_unit_duration', 'final_total', 'essentials_duration_unit']);

            $input['essentials_amount_per_unit_duration'] = $this->moduleUtil->num_uf($input['essentials_amount_per_unit_duration']);
            $input['total_before_tax'] = $input['final_total'];

            //get pay componentes
            $payroll['allowance_names'] = $request->input('allowance_names');
            $payroll['allowance_types'] = $request->input('allowance_types');
            $payroll['allowance_percent'] = $request->input('allowance_percent');
            $payroll['allowance_amounts'] = $request->input('allowance_amounts');
            $payroll['deduction_names'] = $request->input('deduction_names');
            $payroll['deduction_types'] = $request->input('deduction_types');
            $payroll['deduction_percent'] = $request->input('deduction_percent');
            $payroll['deduction_amounts'] = $request->input('deduction_amounts');
            $payroll['final_total'] = $request->input('final_total');

            $allowances_and_deductions = $this->getAllowanceAndDeductionJson($payroll);
            $input['essentials_allowances'] = $allowances_and_deductions['essentials_allowances'];
            $input['essentials_deductions'] = $allowances_and_deductions['essentials_deductions'];

            DB::beginTransaction();
            $payroll = Transaction::where('business_id', $business_id)
                                ->where('type', 'payroll')
                                ->findOrFail($id);

            $payroll->update($input);

            $payroll->action = 'updated';
            $payroll->transaction_for->notify(new PayrollNotification($payroll));

            $output = ['success' => true,
                'msg' => __('lang_v1.updated_success'),
            ];
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return redirect()->action([\Modules\Essentials\Http\Controllers\PayrollController::class, 'index'])->with('status', $output);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return Response
     */
    public function destroy($id)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module')) && ! auth()->user()->can('essentials.delete_payroll')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                $payroll_group = PayrollGroup::where('business_id', $business_id)
                            ->with(['payrollGroupTransactions'])
                            ->findOrFail($id);

                DB::beginTransaction();
                $this->deletePayrollGroup($payroll_group);
                DB::commit();

                $output = ['success' => true,
                    'msg' => __('lang_v1.deleted_success'),
                ];
            } catch (\Exception $e) {
                DB::rollBack();
                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                $output = ['success' => false,
                    'msg' => $e->getMessage() ?: __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }

    /**
     * Delete payroll group and linked unpaid payroll transactions.
     *
     * @throws \Exception
     */
    protected function deletePayrollGroup(PayrollGroup $payroll_group)
    {
        if (in_array($payroll_group->payment_status, ['paid', 'partial'], true)) {
            throw new \Exception(__('essentials::lang.cannot_delete_paid_payroll'));
        }

        $transaction_ids = $payroll_group->payrollGroupTransactions->pluck('id')->all();

        if (! empty($transaction_ids)) {
            $has_payments = TransactionPayment::whereIn('transaction_id', $transaction_ids)->exists();
            if ($has_payments) {
                throw new \Exception(__('essentials::lang.cannot_delete_paid_payroll'));
            }

            AccountTransaction::whereIn('transaction_id', $transaction_ids)->delete();
            TransactionPayment::whereIn('transaction_id', $transaction_ids)->delete();
            Transaction::whereIn('id', $transaction_ids)
                ->where('type', 'payroll')
                ->delete();
            $payroll_group->payrollGroupTransactions()->detach();
        }

        $payroll_group->delete();
    }

    public function getAllowanceAndDeductionRow(Request $request)
    {
        if ($request->ajax()) {
            $employee = $request->input('employee_id');
            $type = $request->input('type');

            $ad_row = view('essentials::payroll.allowance_and_deduction_row')
                        ->with(compact('type', 'employee'))
                        ->render();

            return $ad_row;
        }
    }

    public function payrollGroupDatatable(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');
        $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);
        if (! (auth()->user()->can('superadmin') || $is_admin || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if ($request->ajax()) {
            $payroll_groups = PayrollGroup::where('essentials_payroll_groups.business_id', $business_id)
                                ->join('users as u', 'u.id', '=', 'essentials_payroll_groups.created_by')
                                ->leftJoin('business_locations as BL', 'essentials_payroll_groups.location_id', '=', 'BL.id')
                                ->select('essentials_payroll_groups.id as id', 'essentials_payroll_groups.name as name', 'essentials_payroll_groups.status as status', 'essentials_payroll_groups.created_at as created_at',
                                    DB::raw("CONCAT(COALESCE(u.surname, ''), ' ', COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, '')) as added_by"), 'essentials_payroll_groups.payment_status as payment_status', 'essentials_payroll_groups.gross_total as gross_total',
                                    'BL.name as location_name'
                                );

            $permitted_locations = auth()->user()->permitted_locations();
            if ($permitted_locations != 'all') {
                $payroll_groups->where(function ($q) use ($permitted_locations) {
                    $q->whereIn('essentials_payroll_groups.location_id', $permitted_locations)
                                ->orWhereNull('essentials_payroll_groups.location_id');
                });
            }

            return Datatables::of($payroll_groups)
                ->addColumn(
                    'action',
                    function ($row) {
                        $html = '<div class="btn-group">
                                    <button type="button" class="btn btn-info dropdown-toggle btn-xs" 
                                        data-toggle="dropdown" aria-expanded="false">'.
                                        __('messages.actions').
                                        '<span class="caret"></span><span class="sr-only">Toggle Dropdown
                                        </span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-right" role="menu">';

                        $html .= '<li>
                                    <a href="'.action([\Modules\Essentials\Http\Controllers\PayrollController::class, 'viewPayrollGroup'], [$row->id]).'" target="_blank">
                                            <i class="fa fa-eye" aria-hidden="true"></i> '
                                            .__('messages.view').
                                    '</a>
                                </li>';
                        if (auth()->user()->can('essentials.update_payroll')) {
                            $html .= '<li>
                                        <a href="'.action([\Modules\Essentials\Http\Controllers\PayrollController::class, 'getEditPayrollGroup'], [$row->id]).'" target="_blank">
                                                <i class="fas fa-edit" aria-hidden="true"></i> '
                                                .__('messages.edit').
                                        '</a>
                                    </li>';
                        }

                        if (auth()->user()->can('essentials.delete_payroll') && ($row->status == 'draft' || ($row->status == 'final' && $row->payment_status == 'due'))) {
                            $html .= '<li><a href="'.action([\Modules\Essentials\Http\Controllers\PayrollController::class, 'destroy'], [$row->id]).'" class="delete-payroll"><i class="fa fa-trash" aria-hidden="true"></i> '.__('messages.delete').'</a></li>';
                        }

                        if ($row->status == 'final' && $row->payment_status != 'paid') {
                            $html .= '<li>
                                    <a href="'.action([\Modules\Essentials\Http\Controllers\PayrollController::class, 'addPayment'], [$row->id]).'" target="_blank">
                                            <i class="fas fa-money-check" aria-hidden="true"></i> '
                                            .__('purchase.add_payment').
                                    '</a>
                                </li>';
                        }

                        $html .= '</ul></div>';

                        return $html;
                    }
                )
                ->editColumn('status', function ($row) {
                    return __('sale.'.$row->status);
                })
                ->editColumn('created_at', function ($row) {
                    return display_format_datetime($row->created_at);
                })
                ->editColumn('gross_total', function ($row) {
                    return '<span class="display_currency" data-currency_symbol="true">'.$this->transactionUtil->num_f($row->gross_total, true).'</span>';
                })
                ->editColumn('location_name', function ($row) {
                    return ! empty($row->location_name) ? $row->location_name : __('report.all_locations');
                })
                ->editColumn('payment_status', function ($row) {
                    $status_class = 'bg-yellow';
                    if ($row->payment_status == 'partial') {
                        $status_class = 'bg-aqua';
                    } elseif ($row->payment_status == 'paid') {
                        $status_class = 'bg-light-green';
                    } elseif (in_array($row->payment_status, ['overdue', 'partial-overdue'])) {
                        $status_class = 'bg-red';
                    }

                    return '<span class="label '.$status_class.'">'.__('lang_v1.'.$row->payment_status).'</span>';
                })
                ->filterColumn('added_by', function ($query, $keyword) {
                    $query->whereRaw("CONCAT(COALESCE(u.surname, ''), ' ', COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, '')) like ?", ["%{$keyword}%"]);
                })
                ->removeColumn('id')
                ->rawColumns(['action', 'added_by', 'created_at', 'status', 'gross_total', 'payment_status', 'location_name'])
                ->make(true);
        }
    }

    public function viewPayrollGroup($id)
    {
        $business_id = request()->session()->get('user.business_id');
        $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);
        if (! (auth()->user()->can('superadmin') || $is_admin || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        $payroll_group = PayrollGroup::where('business_id', $business_id)
                            ->with(['payrollGroupTransactions', 'payrollGroupTransactions.transaction_for', 'businessLocation', 'business'])
                            ->findOrFail($id);

        $payrolls = [];
        $month_name = null;
        $year = null;
        foreach ($payroll_group->payrollGroupTransactions as $transaction) {
            if (! $this->isPayrollEligibleEmployee($transaction->transaction_for)) {
                continue;
            }

            //payroll info
            if (empty($month_name) && empty($year)) {
                $transaction_date = \Carbon::parse($transaction->transaction_date);
                $month_name = $transaction_date->format('F');
                $year = $transaction_date->format('Y');
            }

            //transaction info
            $payrolls[$transaction->expense_for]['transaction_id'] = $transaction->id;
            $payrolls[$transaction->expense_for]['final_total'] = $transaction->final_total;
            $payrolls[$transaction->expense_for]['payment_status'] = $transaction->payment_status;

            //get employee info
            $payrolls[$transaction->expense_for]['employee'] = $transaction->transaction_for->user_full_name;
            $payrolls[$transaction->expense_for]['bank_details'] = json_decode($transaction->transaction_for->bank_details, true);
        }

        return view('essentials::payroll.view_payroll_group')
            ->with(compact('payroll_group', 'month_name', 'year', 'payrolls'));
    }

    public function getEditPayrollGroup($id)
    {
        $business_id = request()->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || auth()->user()->can('essentials.update_payroll') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        $payroll_group = PayrollGroup::where('business_id', $business_id)
                            ->with(['payrollGroupTransactions', 'payrollGroupTransactions.transaction_for', 'businessLocation'])
                            ->findOrFail($id);

        //payroll location
        $location = $payroll_group->businessLocation;

        $payrolls = [];
        $transaction_date = null;
        $month_name = null;
        $year = null;
        foreach ($payroll_group->payrollGroupTransactions as $transaction) {
            if (! $this->isPayrollEligibleEmployee($transaction->transaction_for)) {
                continue;
            }

            //payroll info
            if (empty($transaction_date) && empty($month_name) && empty($year)) {
                $transaction_date = \Carbon::parse($transaction->transaction_date);
                $month_name = $transaction_date->format('F');
                $year = $transaction_date->format('Y');
                $start_date = \Carbon::parse($transaction->transaction_date);
                $end_date = \Carbon::parse($start_date)->lastOfMonth();
            }
            //transaction info
            $payrolls[$transaction->expense_for]['transaction_id'] = $transaction->id;

            //get employee info
            $payrolls[$transaction->expense_for]['name'] = $transaction->transaction_for->user_full_name ?? '';
            $payrolls[$transaction->expense_for]['staff_note'] = $transaction->staff_note;
            $payrolls[$transaction->expense_for]['essentials_amount_per_unit_duration'] = $transaction->essentials_amount_per_unit_duration;
            $payrolls[$transaction->expense_for]['essentials_duration'] = $transaction->essentials_duration;
            $payrolls[$transaction->expense_for]['essentials_duration_unit'] = $transaction->essentials_duration_unit;
            $leave_summary = $this->essentialsUtil->getLeaveSummaryForGivenDateOfAnEmployee($business_id, $transaction->expense_for, $start_date->format('Y-m-d'), $end_date->format('Y-m-d'));
            $payrolls[$transaction->expense_for]['leave_type_summary'] = $this->essentialsUtil->getLeaveTypeSummaryForGivenDateOfAnEmployee($business_id, $transaction->expense_for, $start_date->format('Y-m-d'), $end_date->format('Y-m-d'));
            $payrolls[$transaction->expense_for]['total_leaves'] = $leave_summary['total'];
            $payrolls[$transaction->expense_for]['paid_leaves'] = $leave_summary['paid'];
            $payrolls[$transaction->expense_for]['unpaid_leaves'] = $leave_summary['unpaid'];
            $payrolls[$transaction->expense_for]['total_days_worked'] = $this->essentialsUtil->getTotalDaysWorkedForGivenDateOfAnEmployee($business_id, $transaction->expense_for, $start_date->format('Y-m-d'), $end_date->format('Y-m-d'));
            $total_working_days = $this->essentialsUtil->getTotalWorkingDaysForGivenDateOfAnEmployee($business_id, $transaction->expense_for, $start_date->format('Y-m-d'), $end_date->format('Y-m-d'));
            $payrolls[$transaction->expense_for]['total_working_days'] = $total_working_days;
            $total_holidays = max($end_date->daysInMonth - $total_working_days, 0);
            $payrolls[$transaction->expense_for]['total_holidays'] = $total_holidays;
            $payrolls[$transaction->expense_for]['half_day_count'] = $this->essentialsUtil->getHalfDayCountForGivenDateOfAnEmployee($business_id, $transaction->expense_for, $start_date->format('Y-m-d'), $end_date->format('Y-m-d'));
            $payrolls[$transaction->expense_for]['essentials_salary'] = $transaction->transaction_for->essentials_salary ?? 0;
            $payrolls[$transaction->expense_for]['essentials_pay_period'] = $transaction->transaction_for->essentials_pay_period ?? 'month';
            $payrolls[$transaction->expense_for]['days_in_month'] = $end_date->daysInMonth;
            $basic_salary = (float) ($payrolls[$transaction->expense_for]['essentials_salary'] ?? 0);
            $allowances_and_deductions = $this->essentialsUtil->getEmployeeAllowancesAndDeductions($business_id, $transaction->expense_for, $start_date->format('Y-m-d'), $end_date->format('Y-m-d'));
            $performance_amount = 0;
            $performance_amount_type = 'fixed';
            $performance_percent = 0;
            foreach ($allowances_and_deductions as $ad) {
                if ($ad->type == 'allowance' && strtolower(trim((string) $ad->description)) == 'performance') {
                    $performance_amount += (float) $ad->amount;
                    $performance_amount_type = $ad->amount_type;
                    if ($ad->amount_type == 'percent') {
                        $performance_percent = (float) $ad->amount;
                    }
                }
            }
            $payrolls[$transaction->expense_for]['performance_amount'] = $performance_amount;

            if ($performance_amount_type === 'percent') {
                $performance_amount = ($basic_salary * $performance_percent) / 100;
                $payrolls[$transaction->expense_for]['performance_amount'] = round($performance_amount, 2);
            }

            if ($this->usesCalendarDaySalary($payrolls[$transaction->expense_for]['essentials_pay_period'])) {
                $payrolls[$transaction->expense_for]['calendar_salary_calc'] = $this->calculateCalendarDayBasedSalary(
                    $basic_salary,
                    $start_date->format('Y-m-d'),
                    $payrolls[$transaction->expense_for]['total_days_worked'],
                    $payrolls[$transaction->expense_for]['paid_leaves'],
                    $payrolls[$transaction->expense_for]['half_day_count'],
                    $total_holidays
                );
                $this->applyPayrollSalaryDayBasis($payrolls[$transaction->expense_for]['calendar_salary_calc'], $basic_salary);
            }

            $day_rates = $this->resolvePayrollDayRates($basic_salary, $performance_amount, $performance_amount_type, $performance_percent);
            $basic_per_day = $day_rates['basic_per_day'];
            $performance_per_day = $day_rates['performance_per_day'];
            if (! empty($payrolls[$transaction->expense_for]['calendar_salary_calc'])) {
                $payable_days = (float) $payrolls[$transaction->expense_for]['calendar_salary_calc']['payable_days'];
            } elseif ($payrolls[$transaction->expense_for]['essentials_pay_period'] == 'week') {
                $payable_days = 4;
            } elseif ($payrolls[$transaction->expense_for]['essentials_pay_period'] == 'day') {
                $payable_days = $day_rates['salary_days'];
            } else {
                $payable_days = 1;
            }

            $full_performance = $day_rates['full_performance'];

            $absent_days = max($total_working_days - ($payrolls[$transaction->expense_for]['total_days_worked'] + $payrolls[$transaction->expense_for]['paid_leaves'] + $payrolls[$transaction->expense_for]['unpaid_leaves']), 0);
            $attendance_deduction = $this->calculateAttendanceDeduction(
                $day_rates['combined_per_day'],
                $payrolls[$transaction->expense_for]['unpaid_leaves'],
                $absent_days,
                $payrolls[$transaction->expense_for]['half_day_count']
            );

            $payrolls[$transaction->expense_for]['salary_days'] = $day_rates['salary_days'];
            $payrolls[$transaction->expense_for]['basic_per_day'] = $basic_per_day;
            $payrolls[$transaction->expense_for]['performance_per_day'] = $performance_per_day;
            $payrolls[$transaction->expense_for]['combined_per_day'] = $day_rates['combined_per_day'];
            $payrolls[$transaction->expense_for]['full_performance'] = $full_performance;
            $payrolls[$transaction->expense_for]['payable_days'] = $payable_days;
            $payrolls[$transaction->expense_for]['attendance_deduction'] = $attendance_deduction;
            if (! empty($payrolls[$transaction->expense_for]['calendar_salary_calc'])) {
                $payrolls[$transaction->expense_for]['calendar_salary_calc']['lop_deduction'] = $attendance_deduction;
            }

            //get total work duration of employee(attendance)
            $payrolls[$transaction->expense_for]['total_work_duration'] = $this->essentialsUtil->getTotalWorkDuration('hour', $transaction->expense_for, $business_id, $start_date->format('Y-m-d'), $end_date->format('Y-m-d'));

            //get earnings employee
            $allowances = ! empty($transaction->essentials_allowances) ? json_decode($transaction->essentials_allowances, true) : [];

            if (empty($allowances['allowance_names']) && empty($allowances['allowance_amounts'])) {
                $allowances['allowance_names'][] = '';
                $allowances['allowance_amounts'][] = 0;
                $allowances['allowance_types'][] = 'fixed';
                $allowances['allowance_percents'][] = '';
            }
            $has_performance_row = false;
            if (! empty($allowances['allowance_names'])) {
                foreach ($allowances['allowance_names'] as $idx => $allowance_name) {
                    if (strtolower(trim((string) $allowance_name)) == 'performance') {
                        $has_performance_row = true;
                        $allowances['allowance_amounts'][$idx] = $full_performance;
                        break;
                    }
                }
            }
            if (! $has_performance_row && ($full_performance > 0 || $performance_amount_type === 'percent')) {
                array_unshift($allowances['allowance_names'], 'Performance');
                array_unshift($allowances['allowance_amounts'], $full_performance);
                array_unshift($allowances['allowance_types'], 'fixed');
                array_unshift($allowances['allowance_percents'], 0);
            }
            $payrolls[$transaction->expense_for]['allowances'] = $allowances;

            //get deductions of employee
            $deductions = ! empty($transaction->essentials_deductions) ? json_decode($transaction->essentials_deductions, true) : [];
            $this->removeAttendanceCalendarDeductionRows($deductions);

            if (empty($deductions['deduction_names']) && empty($deductions['deduction_amounts'])) {
                $deductions['deduction_names'][] = '';
                $deductions['deduction_amounts'][] = 0;
                $deductions['deduction_types'][] = 'fixed';
                $deductions['deduction_percents'][] = '';
            }
            $this->applyPermanentDeductions(
                $deductions,
                $business_id,
                $transaction->expense_for,
                $start_date->format('Y-m-d'),
                $payrolls[$transaction->expense_for]['combined_per_day'],
                ! empty($payrolls[$transaction->expense_for]['calendar_salary_calc']) ? 'day' : $transaction->essentials_duration_unit,
                (float) ($transaction->essentials_duration ?? $payable_days)
            );

            $payrolls[$transaction->expense_for]['deductions'] = $deductions;
        }

        $action = 'edit';

        return view('essentials::payroll.create')
            ->with(compact('month_name', 'transaction_date', 'year', 'payrolls', 'payroll_group', 'action', 'location'));
    }

    public function getUpdatePayrollGroup(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || auth()->user()->can('essentials.update_payroll') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $transaction_date = $request->input('transaction_date');
            $payrolls = $request->input('payrolls');
            $eligible_employee_ids = User::where('business_id', $business_id)
                ->user()
                ->payrollEligible()
                ->whereIn('id', array_keys($payrolls))
                ->pluck('id')
                ->toArray();
            $payrolls = array_intersect_key($payrolls, array_flip($eligible_employee_ids));
            $notify_employee = ! empty($request->input('notify_employee')) ? 1 : 0;

            $payroll_group_id = $request->input('payroll_group_id');
            $pg_input['name'] = $request->input('payroll_group_name');
            $pg_input['status'] = $request->input('payroll_group_status');
            $pg_input['gross_total'] = $this->transactionUtil->num_uf($request->input('total_gross_amount'));

            DB::beginTransaction();
            $payroll_group = PayrollGroup::where('business_id', $business_id)
                                    ->findOrFail($payroll_group_id);

            $payroll_group->update($pg_input);

            foreach ($payrolls as $key => $payroll) {
                [$deduction_amount, $deduction_unit, $deduction_duration] = $this->resolvePayrollDeductionSalaryParams($payroll);
                $this->applyPermanentDeductions(
                    $payroll,
                    $business_id,
                    $key,
                    $transaction_date,
                    $deduction_amount,
                    $deduction_unit,
                    $deduction_duration
                );

                $transaction_id = $payroll['transaction_id'];

                $payroll['total_before_tax'] = $payroll['final_total'];
                $payroll['essentials_amount_per_unit_duration'] = $this->moduleUtil->num_uf($payroll['essentials_amount_per_unit_duration']);
                $payroll['essentials_duration'] = $this->moduleUtil->num_uf($payroll['essentials_duration'] ?? 1);

                $allowances_and_deductions = $this->getAllowanceAndDeductionJson($payroll);
                $payroll['essentials_allowances'] = $allowances_and_deductions['essentials_allowances'];
                $payroll['essentials_deductions'] = $allowances_and_deductions['essentials_deductions'];

                unset(
                    $payroll['allowance_names'],
                    $payroll['allowance_types'],
                    $payroll['allowance_percent'],
                    $payroll['allowance_amounts'],
                    $payroll['deduction_names'],
                    $payroll['deduction_types'],
                    $payroll['deduction_percent'],
                    $payroll['deduction_amounts'],
                    $payroll['total'],
                    $payroll['transaction_id'],
                    $payroll['attendance_deduction'],
                    $payroll['total_working_days'],
                    $payroll['total_days_worked'],
                    $payroll['paid_leaves'],
                    $payroll['unpaid_leaves'],
                    $payroll['half_day_count'],
                    $payroll['absent_days'],
                    $payroll['monthly_salary'],
                    $payroll['days_in_month']
                );

                $payroll_trans = Transaction::where('business_id', $business_id)
                                        ->where('type', 'payroll')
                                        ->find($transaction_id);

                if (! empty($payroll_trans)) {
                    $payroll_trans->update($payroll);

                    if ($notify_employee && $payroll_group->status == 'final') {
                        $payroll_trans->action = 'updated';
                        $payroll_trans->transaction_for->notify(new PayrollNotification($payroll_trans));
                    }
                }
            }
            DB::commit();
            $output = ['success' => true,
                'msg' => __('lang_v1.updated_success'),
            ];
        } catch (Exception $e) {
            DB::rollBack();
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return redirect()->action([\Modules\Essentials\Http\Controllers\PayrollController::class, 'index'])->with('status', $output);
    }

    public function addPayment($id)
    {
        $business_id = request()->session()->get('user.business_id');
        $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);
        if (! (auth()->user()->can('superadmin') || $is_admin || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        $payroll_group = PayrollGroup::where('business_id', $business_id)
                            ->with(['payrollGroupTransactions', 'payrollGroupTransactions.transaction_for', 'businessLocation', 'business'])
                            ->findOrFail($id);

        $payrolls = [];
        $month_name = null;
        $year = null;
        foreach ($payroll_group->payrollGroupTransactions as $transaction) {
            if (! $this->isPayrollEligibleEmployee($transaction->transaction_for)) {
                continue;
            }

            //payroll info
            if (empty($month_name) && empty($year)) {
                $transaction_date = \Carbon::parse($transaction->transaction_date);
                $month_name = $transaction_date->format('F');
                $year = $transaction_date->format('Y');
            }

            //transaction info
            $payrolls[$transaction->expense_for]['transaction_id'] = $transaction->id;
            $payrolls[$transaction->expense_for]['final_total'] = $transaction->final_total;
            $payrolls[$transaction->expense_for]['payment_status'] = $transaction->payment_status;
            $payrolls[$transaction->expense_for]['paid_on'] = \Carbon::now();

            //get employee info
            $payrolls[$transaction->expense_for]['employee'] = $transaction->transaction_for->user_full_name;
            $payrolls[$transaction->expense_for]['employee_id'] = $transaction->transaction_for->id;
            $payrolls[$transaction->expense_for]['bank_details'] = json_decode($transaction->transaction_for->bank_details, true);
        }

        $payment_types = $this->transactionUtil->payment_types();
        $accounts = $this->moduleUtil->accountsDropdown($business_id, true, false, true);

        return view('essentials::payroll.pay_payroll_group')
            ->with(compact('payroll_group', 'month_name', 'year', 'payrolls', 'payment_types', 'accounts'));
    }

    public function postAddPayment(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');
        $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);
        if (! (auth()->user()->can('superadmin') || $is_admin || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $payments = $request->input('payments');
            $payroll_group_id = $request->input('payroll_group_id');

            foreach ($payments as $employee_id => $payment) {
                $transaction = Transaction::where('business_id', $business_id)->findOrFail($payment['transaction_id']);
                $transaction_before = $transaction->replicate();
                if ($transaction->payment_status != 'paid' && ! empty($payment['final_total']) && ! empty($payment['method'])) {
                    $input['method'] = $payment['method'];
                    $input['card_number'] = $payment['card_number'];
                    $input['card_holder_name'] = $payment['card_holder_name'];
                    $input['card_transaction_number'] = $payment['card_transaction_number'];
                    $input['card_type'] = $payment['card_type'];
                    $input['card_month'] = $payment['card_month'];
                    $input['card_year'] = $payment['card_year'];
                    $input['card_security'] = $payment['card_security'];
                    $input['cheque_number'] = $payment['cheque_number'];
                    $input['bank_account_number'] = $payment['bank_account_number'];
                    $input['business_id'] = $business_id;
                    $input['paid_on'] = $this->transactionUtil->uf_date($payment['paid_on'], true);
                    $input['transaction_id'] = $payment['transaction_id'];
                    $input['amount'] = $this->transactionUtil->num_uf($payment['final_total']);
                    $input['created_by'] = auth()->user()->id;

                    if ($input['method'] == 'custom_pay_1') {
                        $input['transaction_no'] = $payment['transaction_no_1'];
                    } elseif ($input['method'] == 'custom_pay_2') {
                        $input['transaction_no'] = $payment['transaction_no_2'];
                    } elseif ($input['method'] == 'custom_pay_3') {
                        $input['transaction_no'] = $payment['transaction_no_3'];
                    }

                    if (! empty($payment['account_id']) && $input['method'] != 'advance') {
                        $input['account_id'] = $payment['account_id'];
                    }

                    DB::beginTransaction();
                    $ref_count = $this->transactionUtil->setAndGetReferenceCount('purchase_payment');
                    // Generate reference number
                    $input['payment_ref_no'] = $this->transactionUtil->generateReferenceNumber('purchase_payment', $ref_count);

                    $tp = TransactionPayment::create($input);
                    $input['transaction_type'] = $transaction->type;
                    event(new TransactionPaymentAdded($tp, $input));

                    //update payment status
                    $payment_status = $this->transactionUtil->updatePaymentStatus($input['transaction_id']);
                    $transaction->payment_status = $payment_status;
                    $this->transactionUtil->activityLog($transaction, 'payment_edited', $transaction_before);
                    DB::commit();

                    //unset transaction type after insert data
                    unset($input['transaction_type']);
                }
            }

            $this->_updatePayrollGroupPaymentStatus($payroll_group_id, $business_id);

            $output = ['success' => true,
                'msg' => __('purchase.payment_added_success'),
            ];
        } catch (Exception $e) {
            DB::rollBack();
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return redirect()->action([\Modules\Essentials\Http\Controllers\PayrollController::class, 'index'])->with('status', $output);
    }

    protected function _updatePayrollGroupPaymentStatus($payroll_group_id, $business_id)
    {
        $payroll_group = PayrollGroup::where('business_id', $business_id)
                            ->with(['payrollGroupTransactions'])
                            ->findOrFail($payroll_group_id);

        $total_transaction = count($payroll_group->payrollGroupTransactions);
        $total_paid = $payroll_group->payrollGroupTransactions->where('payment_status', 'paid')->count();
        $total_due = $payroll_group->payrollGroupTransactions->where('payment_status', '!=', 'paid')->count();

        if ($total_transaction == $total_paid) {
            $payment_status = 'paid';
        } elseif ($total_transaction == $total_due) {
            $payment_status = 'due';
        } else {
            $payment_status = 'partial';
        }

        $payroll_group->payment_status = $payment_status;
        $payroll_group->save();
    }

    /**
     * List payrolls & pay components
     * of an user
     *
     * @return Response
     */
    public function getMyPayrolls(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');
        if (! $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module')) {
            abort(403, 'Unauthorized action.');
        }

        if ($request->ajax()) {
            $payrolls = $this->essentialsUtil->getPayrollQuery($business_id);

            $payrolls->where('transactions.expense_for', auth()->user()->id);

            return Datatables::of($payrolls)
                ->addColumn(
                    'action',
                    function ($row) {
                        $html = '<a href="#" data-href="'.action([\Modules\Essentials\Http\Controllers\PayrollController::class, 'show'], [$row->id]).'" data-container=".view_modal" class="btn-modal btn-info btn btn-sm">
                            <i class="fa fa-eye" aria-hidden="true"></i> '
                            .__('messages.view').
                            '</a>';

                        return $html;
                    }
                )
                ->addColumn('transaction_date', function ($row) {
                    $transaction_date = \Carbon::parse($row->transaction_date);

                    return $transaction_date->format('F Y');
                })
                ->editColumn('final_total', '<span class="display_currency" data-currency_symbol="true">{{$final_total}}</span>')
                ->editColumn(
                    'payment_status',
                    '<span class="label @payment_status($payment_status)">{{__(\'lang_v1.\' . $payment_status)}}
                        </span>'
                )
                ->removeColumn('id')
                ->rawColumns(['action', 'final_total', 'payment_status'])
                ->make(true);
        }

        $pay_components = EssentialsAllowanceAndDeduction::join('essentials_user_allowance_and_deductions as EUAD', 'essentials_allowances_and_deductions.id', '=', 'EUAD.allowance_deduction_id')
                ->where('essentials_allowances_and_deductions.business_id', $business_id)
                ->where('EUAD.user_id', auth()->user()->id)
                ->get();

        return view('essentials::payroll.partials.user_payrolls')
            ->with(compact('pay_components'));
    }

    public function getEmployeesBasedOnLocation(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $location_id = $request->get('location_id');
            $month_year = $request->get('month_year');

            $employees = $this->__getEmployeesByLocation($business_id, $location_id, $month_year);

            //dynamically generate dropdown
            $employees_html = view('essentials::payroll.partials.employee_dropdown')
                                ->with(compact('employees'))
                                ->render();
            $output = [
                'success' => true,
                'msg' => __('lang_v1.success'),
                'employees_html' => $employees_html,
            ];
        } catch (Exception $e) {
            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return $output;
    }

    public function componentReport(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        $start_month = $request->get('start_month');
        $end_month = $request->get('end_month');
        $user_id = $request->get('user_id');

        if (empty($start_month) || empty($end_month)) {
            $now = \Carbon::now();
            $start_month = $now->format('Y-m');
            $end_month = $now->format('Y-m');
        }

        $rows = $this->buildPayrollComponentReportData($business_id, $start_month, $end_month, $user_id);
        $employees = $this->__getEmployeesByLocation($business_id);

        return view('essentials::payroll.component_report')->with(compact('rows', 'employees', 'start_month', 'end_month', 'user_id'));
    }

    private function buildPayrollComponentReportData($business_id, $start_month, $end_month, $user_id = null)
    {
        $start_date = \Carbon::parse($start_month.'-01')->startOfMonth()->format('Y-m-d');
        $end_date = \Carbon::parse($end_month.'-01')->endOfMonth()->format('Y-m-d');

        $query = Transaction::where('business_id', $business_id)
                    ->where('type', 'payroll')
                    ->whereDate('transaction_date', '>=', $start_date)
                    ->whereDate('transaction_date', '<=', $end_date)
                    ->with('transaction_for:id,surname,first_name,last_name');

        if (! empty($user_id)) {
            $query->where('expense_for', $user_id);
        }

        if (! auth()->user()->can('essentials.view_all_payroll')) {
            $query->where('expense_for', auth()->user()->id);
        }

        $transactions = $query->get();
        $report_rows = [];
        foreach ($transactions as $transaction) {
            $month_key = \Carbon::parse($transaction->transaction_date)->format('Y-m');
            $user_key = $transaction->expense_for;
            $group_key = $month_key.'__'.$user_key;
            if (! isset($report_rows[$group_key])) {
                $report_rows[$group_key] = [
                    'month' => \Carbon::parse($transaction->transaction_date)->format('F Y'),
                    'user' => trim(($transaction->transaction_for->surname ?? '').' '.($transaction->transaction_for->first_name ?? '').' '.($transaction->transaction_for->last_name ?? '')),
                    'earnings_breakup' => [],
                    'deductions_breakup' => [],
                    'total_earnings' => 0,
                    'total_deductions' => 0,
                    'net_pay' => 0,
                ];
            }

            $basic_salary = (float) $transaction->essentials_duration * (float) $transaction->essentials_amount_per_unit_duration;
            $report_rows[$group_key]['earnings_breakup']['Basic salary'] = ($report_rows[$group_key]['earnings_breakup']['Basic salary'] ?? 0) + $basic_salary;
            $report_rows[$group_key]['total_earnings'] += $basic_salary;

            $allowances = ! empty($transaction->essentials_allowances) ? json_decode($transaction->essentials_allowances, true) : [];
            if (is_array($allowances) && ! empty($allowances['allowance_names'])) {
                foreach ($allowances['allowance_names'] as $i => $name) {
                    $component_name = trim((string) $name);
                    if ($component_name === '') {
                        continue;
                    }
                    $amount = isset($allowances['allowance_amounts'][$i]) ? (float) $allowances['allowance_amounts'][$i] : 0;
                    $report_rows[$group_key]['earnings_breakup'][$component_name] = ($report_rows[$group_key]['earnings_breakup'][$component_name] ?? 0) + $amount;
                    $report_rows[$group_key]['total_earnings'] += $amount;
                }
            }

            $deductions = ! empty($transaction->essentials_deductions) ? json_decode($transaction->essentials_deductions, true) : [];
            if (is_array($deductions) && ! empty($deductions['deduction_names'])) {
                foreach ($deductions['deduction_names'] as $i => $name) {
                    $component_name = trim((string) $name);
                    if ($component_name === '') {
                        continue;
                    }
                    $amount = isset($deductions['deduction_amounts'][$i]) ? (float) $deductions['deduction_amounts'][$i] : 0;
                    $report_rows[$group_key]['deductions_breakup'][$component_name] = ($report_rows[$group_key]['deductions_breakup'][$component_name] ?? 0) + $amount;
                    $report_rows[$group_key]['total_deductions'] += $amount;
                }
            }

            $report_rows[$group_key]['net_pay'] += (float) $transaction->final_total;
        }

        ksort($report_rows);

        return array_values($report_rows);
    }

    private function isPayrollEligibleEmployee($user): bool
    {
        return ! empty($user) && $user->isPayrollEligible();
    }

    private function __getEmployeesByLocation($business_id, $location_id = null, $month_year = null)
    {
        $month_start = null;
        $month_end = null;
        if (! empty($month_year)) {
            if (strpos($month_year, '/') !== false) {
                $parts = explode('/', $month_year);
                $month = str_pad($parts[0], 2, '0', STR_PAD_LEFT);
                $year = $parts[1];
                $month_start = "{$year}-{$month}-01";
            } elseif (strpos($month_year, '-') !== false) {
                $month_start = \Carbon\Carbon::parse($month_year)->startOfMonth()->format('Y-m-d');
            }
        }
        if (empty($month_start)) {
            $month_start = \Carbon\Carbon::now()->startOfMonth()->format('Y-m-d');
        }
        $month_end = \Carbon\Carbon::parse($month_start)->endOfMonth()->format('Y-m-d');

        $query = User::where('business_id', $business_id)
                    ->user();

        // Sub-admin should see all users from allowed locations
        $currentUser = auth()->user();
        $user_role_id = $currentUser->roleId ?? 0;
        if ($user_role_id == 14) {
            $permitted_locations = $currentUser->permitted_locations($business_id);
            if ($permitted_locations !== 'all' && empty($permitted_locations) && !empty($currentUser->location_id)) {
                $permitted_locations = [$currentUser->location_id];
            }
            if ($permitted_locations !== 'all' && !empty($permitted_locations)) {
                $query->whereIn('location_id', (array) $permitted_locations);
            }
        }

        // If a location is provided, filter by it. If not provided, return users across all locations.
        if (! empty($location_id)) {
            $query->where('location_id', $location_id);
        }

        // Filter: Active employees working in this month OR left/inactive employees with attendance this month & uncreated payroll
        $query->where(function ($q) use ($month_start, $month_end, $business_id) {
            $q->where(function ($activeQ) use ($month_start, $month_end) {
                $activeQ->active()
                    ->where(function ($lq) use ($month_start) {
                        $lq->whereNull('users.leaving_date')
                           ->orWhere('users.leaving_date', '>=', $month_start);
                    })
                    ->where(function ($jq) use ($month_end) {
                        $jq->whereNull('users.joining_date')
                           ->orWhere('users.joining_date', '<=', $month_end);
                    });
            })
            ->orWhere(function ($leftQ) use ($month_start, $month_end, $business_id) {
                $leftQ->whereExists(function ($attQ) use ($month_start, $month_end, $business_id) {
                    $attQ->select(DB::raw(1))
                        ->from('essentials_attendances')
                        ->whereColumn('essentials_attendances.user_id', 'users.id')
                        ->where('essentials_attendances.business_id', $business_id)
                        ->where('clock_in_time', '>=', $month_start . ' 00:00:00')
                        ->where('clock_in_time', '<=', $month_end . ' 23:59:59');
                })
                ->whereNotExists(function ($transQ) use ($month_start, $business_id) {
                    $transQ->select(DB::raw(1))
                        ->from('transactions')
                        ->where('transactions.business_id', $business_id)
                        ->where('transactions.type', 'payroll')
                        ->whereColumn('transactions.expense_for', 'users.id')
                        ->whereDate('transactions.transaction_date', $month_start);
                });
            });
        });

        $users = $query->select('id', DB::raw("CONCAT(COALESCE(surname, ''),' ',COALESCE(first_name, ''),' ',COALESCE(last_name,'')) as full_name"))->get();

        $employees = $users->pluck('full_name', 'id')->toArray();

        return $employees;
    }

    /**
     * Download payroll import template.
     *
     * @return Response
     */
    public function downloadPayrollImportTemplate()
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module')) && ! auth()->user()->can('essentials.create_payroll')) {
            abort(403, 'Unauthorized action.');
        }

        $headers = $this->getPayrollImportColumnHeaders();
        $sample_row = [
            'Payroll March 2026',
            'Main Branch',
            date('m/Y'),
            'draft',
            'employee@example.com',
            '1',
            'month',
            '25000',
            '26',
            '24',
            '1',
            '0',
            '0',
            '500',
            'HRA',
            'fixed',
            '0',
            '5000',
            '', '', '', '',
            '', '', '', '',
            '', '', '', '',
            '', '', '', '',
            '', '', '', '',
            '', '', '', '',
            '', '', '', '',
            '', '', '', '',
            '', '', '', '',
            '', '', '', '',
            '29500',
            'Imported via Excel',
            '',
        ];

        $csv = implode(',', array_map(function ($value) {
            return '"'.str_replace('"', '""', (string) $value).'"';
        }, $headers))."\n";

        $csv .= implode(',', array_map(function ($value) {
            return '"'.str_replace('"', '""', (string) $value).'"';
        }, $sample_row))."\n";

        $file_name = 'import_payroll_template.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$file_name.'"',
        ]);
    }

    /**
     * Import payroll from Excel/CSV file.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function importPayroll(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module')) && ! auth()->user()->can('essentials.create_payroll')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $notAllowed = $this->moduleUtil->notAllowedInDemo();
            if (! empty($notAllowed)) {
                return $notAllowed;
            }

            ini_set('max_execution_time', 0);

            if (! $request->hasFile('payroll_file')) {
                throw new \Exception(__('product.file_to_import').' '.__('validation.required'));
            }

            $file = $request->file('payroll_file');
            $parsed_array = Excel::toArray([], $file);
            $imported_data = array_splice($parsed_array[0], 1);

            $groups = [];

            foreach ($imported_data as $key => $value) {
                if ($this->isEmptyPayrollImportRow($value)) {
                    continue;
                }

                $row_no = $key + 2;
                $parsed_row = $this->parsePayrollImportRow($value, $row_no, $business_id);

                if (! empty($parsed_row['error'])) {
                    throw new \Exception($parsed_row['error']);
                }

                $group_key = $parsed_row['group_key'];
                if (! isset($groups[$group_key])) {
                    $groups[$group_key] = [
                        'meta' => $parsed_row['group_meta'],
                        'payrolls' => [],
                    ];
                }

                $groups[$group_key]['payrolls'][] = $parsed_row['payroll'];
            }

            if (empty($groups)) {
                throw new \Exception(__('essentials::lang.no_data_found'));
            }

            DB::beginTransaction();

            $imported_groups = 0;
            $imported_payrolls = 0;

            foreach ($groups as $group) {
                $transaction_ids = [];
                $gross_total = 0;

                $payroll_group = PayrollGroup::create([
                    'business_id' => $business_id,
                    'name' => $group['meta']['payroll_group_name'],
                    'status' => $group['meta']['payroll_group_status'],
                    'gross_total' => 0,
                    'location_id' => $group['meta']['location_id'],
                    'created_by' => auth()->user()->id,
                ]);

                foreach ($group['payrolls'] as $payroll) {
                    $employee_id = $payroll['expense_for'];
                    $transaction_date = $group['meta']['transaction_date'];

                    $this->applyPermanentDeductions(
                        $payroll,
                        $business_id,
                        $employee_id,
                        $transaction_date,
                        $this->moduleUtil->num_uf($payroll['essentials_amount_per_unit_duration']),
                        $payroll['essentials_duration_unit'] ?? 'month',
                        $this->moduleUtil->num_uf($payroll['essentials_duration'] ?? 1)
                    );

                    $payroll['transaction_date'] = $transaction_date;
                    $payroll['business_id'] = $business_id;
                    $payroll['created_by'] = auth()->user()->id;
                    $payroll['type'] = 'payroll';
                    $payroll['payment_status'] = 'due';
                    $payroll['status'] = 'final';
                    $payroll['total_before_tax'] = $payroll['final_total'];
                    $payroll['essentials_amount_per_unit_duration'] = $this->moduleUtil->num_uf($payroll['essentials_amount_per_unit_duration']);
                    $payroll['essentials_duration'] = $this->moduleUtil->num_uf($payroll['essentials_duration'] ?? 1);

                    $allowances_and_deductions = $this->getAllowanceAndDeductionJson($payroll);
                    $payroll['essentials_allowances'] = $allowances_and_deductions['essentials_allowances'];
                    $payroll['essentials_deductions'] = $allowances_and_deductions['essentials_deductions'];

                    if (empty($payroll['ref_no'])) {
                        $ref_count = $this->moduleUtil->setAndGetReferenceCount('payroll');
                        $settings = request()->session()->get('business.essentials_settings');
                        $settings = ! empty($settings) ? json_decode($settings, true) : [];
                        $prefix = ! empty($settings['payroll_ref_no_prefix']) ? $settings['payroll_ref_no_prefix'] : '';
                        $payroll['ref_no'] = $this->moduleUtil->generateReferenceNumber('payroll', $ref_count, null, $prefix);
                    }

                    unset(
                        $payroll['allowance_names'],
                        $payroll['allowance_types'],
                        $payroll['allowance_percent'],
                        $payroll['allowance_amounts'],
                        $payroll['deduction_names'],
                        $payroll['deduction_types'],
                        $payroll['deduction_percent'],
                        $payroll['deduction_amounts']
                    );

                    $transaction = Transaction::create($payroll);
                    $transaction_ids[] = $transaction->id;
                    $gross_total += (float) $payroll['final_total'];
                    $imported_payrolls++;
                }

                $payroll_group->update(['gross_total' => $gross_total]);
                $payroll_group->payrollGroupTransactions()->sync($transaction_ids);
                $imported_groups++;
            }

            DB::commit();

            $output = [
                'success' => true,
                'msg' => __('essentials::lang.payroll_imported_successfully', [
                    'groups' => $imported_groups,
                    'payrolls' => $imported_payrolls,
                ]),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = [
                'success' => false,
                'msg' => $e->getMessage(),
            ];
        }

        return redirect()->action([\Modules\Essentials\Http\Controllers\PayrollController::class, 'index'])->with('status', $output);
    }

    private function getPayrollImportColumnHeaders(): array
    {
        $headers = [
            'Payroll Group Name',
            'Location Name',
            'Month/Year (MM/YYYY)',
            'Group Status (draft/final)',
            'Employee Email',
            'Work Duration',
            'Duration Unit (month/week/day)',
            'Amount Per Unit Duration',
            'Total Working Days',
            'Present Days',
            'Paid Leaves',
            'Unpaid Leaves',
            'Half Days',
            'Attendance Deduction',
        ];

        for ($i = 1; $i <= 5; $i++) {
            $headers[] = 'Allowance '.$i.' Name';
            $headers[] = 'Allowance '.$i.' Type (fixed/percent)';
            $headers[] = 'Allowance '.$i.' Percent';
            $headers[] = 'Allowance '.$i.' Amount';
        }

        for ($i = 1; $i <= 5; $i++) {
            $headers[] = 'Deduction '.$i.' Name';
            $headers[] = 'Deduction '.$i.' Type (fixed/percent)';
            $headers[] = 'Deduction '.$i.' Percent';
            $headers[] = 'Deduction '.$i.' Amount';
        }

        $headers[] = 'Gross Amount';
        $headers[] = 'Note';
        $headers[] = 'Ref No';

        return $headers;
    }

    private function isEmptyPayrollImportRow(array $value): bool
    {
        foreach ($value as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    private function parsePayrollImportRow(array $value, int $row_no, int $business_id): array
    {
        $group_name = trim((string) ($value[0] ?? ''));
        if ($group_name === '') {
            return ['error' => __('essentials::lang.payroll_import_group_name_required', ['row' => $row_no])];
        }

        $location_id = null;
        $location_name = trim((string) ($value[1] ?? ''));
        if ($location_name !== '') {
            $location = BusinessLocation::where('business_id', $business_id)
                ->where('name', $location_name)
                ->first();
            if (empty($location)) {
                return ['error' => __('essentials::lang.payroll_import_location_not_found', ['row' => $row_no, 'location' => $location_name])];
            }
            $location_id = $location->id;
        }

        $transaction_date = $this->parsePayrollImportDate($value[2] ?? null);
        if (empty($transaction_date)) {
            return ['error' => __('essentials::lang.payroll_import_invalid_date', ['row' => $row_no])];
        }

        $group_status = mb_strtolower(trim((string) ($value[3] ?? 'draft')));
        if (! in_array($group_status, ['draft', 'final'], true)) {
            return ['error' => __('essentials::lang.payroll_import_invalid_status', ['row' => $row_no])];
        }

        $email = trim((string) ($value[4] ?? ''));
        if ($email === '') {
            return ['error' => __('essentials::lang.payroll_import_email_required', ['row' => $row_no])];
        }

        $user = User::where('business_id', $business_id)->where('email', $email)->first();
        if (empty($user)) {
            return ['error' => __('essentials::lang.payroll_import_user_not_found', ['row' => $row_no, 'email' => $email])];
        }

        $existing_payroll = Transaction::where('business_id', $business_id)
            ->where('type', 'payroll')
            ->where('expense_for', $user->id)
            ->whereDate('transaction_date', $transaction_date)
            ->exists();

        if ($existing_payroll) {
            return ['error' => __('essentials::lang.payroll_import_duplicate', ['row' => $row_no, 'email' => $email])];
        }

        $duration = $value[5] ?? null;
        if ($duration === null || trim((string) $duration) === '') {
            return ['error' => __('essentials::lang.payroll_import_duration_required', ['row' => $row_no])];
        }

        $amount_per_unit = $value[7] ?? null;
        if ($amount_per_unit === null || trim((string) $amount_per_unit) === '') {
            return ['error' => __('essentials::lang.payroll_import_amount_required', ['row' => $row_no])];
        }

        $final_total = $value[54] ?? null;
        if ($final_total === null || trim((string) $final_total) === '') {
            return ['error' => __('essentials::lang.payroll_import_gross_required', ['row' => $row_no])];
        }

        $duration_unit = mb_strtolower(trim((string) ($value[6] ?? 'month')));
        if (! in_array($duration_unit, ['month', 'week', 'day'], true)) {
            $duration_unit = 'month';
        }

        $total_working_days = (float) $this->moduleUtil->num_uf($value[8] ?? 0);
        $total_days_worked = (float) $this->moduleUtil->num_uf($value[9] ?? 0);
        $paid_leaves = (float) $this->moduleUtil->num_uf($value[10] ?? 0);
        $unpaid_leaves = (float) $this->moduleUtil->num_uf($value[11] ?? 0);
        $half_day_count = (float) $this->moduleUtil->num_uf($value[12] ?? 0);
        $attendance_deduction = $this->moduleUtil->num_uf($value[13] ?? 0);

        if ($attendance_deduction <= 0 && $total_working_days > 0) {
            $days_in_month = \Carbon::parse($this->parsePayrollImportDate($value[2] ?? null))->daysInMonth;
            $duration_val = (float) $this->moduleUtil->num_uf($duration);
            $amount_val = (float) $this->moduleUtil->num_uf($amount_per_unit);
            $salary_total = $duration_val * $amount_val;
            if ($days_in_month > 0 && $duration_val <= 1) {
                $per_day_amount = $salary_total / $days_in_month;
                $payable_days = $total_days_worked + $paid_leaves - ($half_day_count * 0.5);
                $attendance_deduction = max($salary_total - ($per_day_amount * $payable_days), 0);
            } else {
                $per_day_amount = $salary_total / $total_working_days;
                $absent_days = max($total_working_days - ($total_days_worked + $paid_leaves + $unpaid_leaves), 0);
                $attendance_deduction = ($unpaid_leaves + $absent_days + ($half_day_count * 0.5)) * $per_day_amount;
            }
        }

        $allowance_names = [];
        $allowance_types = [];
        $allowance_percent = [];
        $allowance_amounts = [];

        for ($i = 0; $i < 5; $i++) {
            $offset = 14 + ($i * 4);
            $name = trim((string) ($value[$offset] ?? ''));
            if ($name === '') {
                continue;
            }
            $type = mb_strtolower(trim((string) ($value[$offset + 1] ?? 'fixed')));
            $allowance_names[] = $name;
            $allowance_types[] = in_array($type, ['fixed', 'percent'], true) ? $type : 'fixed';
            $allowance_percent[] = $this->moduleUtil->num_uf($value[$offset + 2] ?? 0);
            $allowance_amounts[] = $this->moduleUtil->num_uf($value[$offset + 3] ?? 0);
        }

        $deduction_names = [];
        $deduction_types = [];
        $deduction_percent = [];
        $deduction_amounts = [];

        if ($attendance_deduction > 0) {
            $deduction_names[] = 'Attendance Deduction';
            $deduction_types[] = 'fixed';
            $deduction_percent[] = 0;
            $deduction_amounts[] = $attendance_deduction;
        }

        for ($i = 0; $i < 5; $i++) {
            $offset = 34 + ($i * 4);
            $name = trim((string) ($value[$offset] ?? ''));
            if ($name === '') {
                continue;
            }
            $type = mb_strtolower(trim((string) ($value[$offset + 1] ?? 'fixed')));
            $deduction_names[] = $name;
            $deduction_types[] = in_array($type, ['fixed', 'percent'], true) ? $type : 'fixed';
            $deduction_percent[] = $this->moduleUtil->num_uf($value[$offset + 2] ?? 0);
            $deduction_amounts[] = $this->moduleUtil->num_uf($value[$offset + 3] ?? 0);
        }

        $group_key = implode('|', [
            $group_name,
            $transaction_date,
            (string) $location_id,
            $group_status,
        ]);

        return [
            'group_key' => $group_key,
            'group_meta' => [
                'payroll_group_name' => $group_name,
                'transaction_date' => $transaction_date,
                'location_id' => $location_id,
                'payroll_group_status' => $group_status,
            ],
            'payroll' => [
                'expense_for' => $user->id,
                'essentials_duration' => $this->moduleUtil->num_uf($duration),
                'essentials_duration_unit' => $duration_unit,
                'essentials_amount_per_unit_duration' => $this->moduleUtil->num_uf($amount_per_unit),
                'allowance_names' => $allowance_names,
                'allowance_types' => $allowance_types,
                'allowance_percent' => $allowance_percent,
                'allowance_amounts' => $allowance_amounts,
                'deduction_names' => $deduction_names,
                'deduction_types' => $deduction_types,
                'deduction_percent' => $deduction_percent,
                'deduction_amounts' => $deduction_amounts,
                'final_total' => $this->moduleUtil->num_uf($final_total),
                'staff_note' => trim((string) ($value[55] ?? '')) ?: null,
                'ref_no' => trim((string) ($value[56] ?? '')) ?: null,
            ],
        ];
    }

    private function parsePayrollImportDate($raw_date): ?string
    {
        $raw_date = trim((string) $raw_date);
        if ($raw_date === '') {
            return null;
        }

        if (preg_match('/^(\d{1,2})\/(\d{4})$/', $raw_date, $matches)) {
            return sprintf('%s-%s-01', $matches[2], str_pad($matches[1], 2, '0', STR_PAD_LEFT));
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw_date)) {
            return \Carbon::parse($raw_date)->format('Y-m-01');
        }

        try {
            return \Carbon::parse($raw_date)->format('Y-m-01');
        } catch (\Exception $e) {
            return null;
        }
    }
}
