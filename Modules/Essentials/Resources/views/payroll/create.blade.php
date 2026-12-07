@extends('layouts.app')

@php
    $action_url = action([\Modules\Essentials\Http\Controllers\PayrollController::class, 'store']);
    $title = __( 'essentials::lang.add_payroll' );
    $subtitle = __( 'essentials::lang.add_payroll' );
    $submit_btn_text = __( 'messages.save' );
    $group_name = __('essentials::lang.payroll_for_month', ['date' => $month_name . ' ' . $year]);
    if ($action == 'edit') {
        $action_url = action([\Modules\Essentials\Http\Controllers\PayrollController::class, 'getUpdatePayrollGroup']);
        $title = __( 'essentials::lang.edit_payroll' );
        $subtitle = __( 'essentials::lang.edit_payroll' );
        $submit_btn_text = __( 'messages.update' );
    }
@endphp

@section('title', $title)

@section('content')
@include('essentials::layouts.nav_hrm')
<!-- Content Header (Page header) -->
<section class="content-header">
  <h1>{{$subtitle}}</h1>
</section>

<!-- Main content -->
<section class="content">
<style>
    #payroll_table .payroll-main-header th {
        background-color: #020254;
        color: #fff;
        border-color: #020254;
    }
</style>
{!! Form::open(['url' => $action_url, 'method' => 'post', 'id' => 'add_payroll_form' ]) !!}
    {!! Form::hidden('transaction_date', $transaction_date); !!}
    @if($action == 'edit')
        {!! Form::hidden('payroll_group_id', $payroll_group->id); !!}
    @endif
    <div class="row">
        <div class="col-md-12">
            <div class="box box-solid">
                <div class="box-body">
                    <div class="row">
                        <div class="col-md-4">
                            <h3>
                                {!! $group_name !!}
                            </h3>
                            <small>
                                <b>@lang('business.location')</b> :
                                @if(!empty($location))
                                    {{$location->name}}
                                    {!! Form::hidden('location_id', $location->id); !!}
                                @else
                                    {{__('report.all_locations')}}
                                    {!! Form::hidden('location_id', ''); !!}
                                @endif
                            </small>
                        </div>
                        <div class="col-md-4">
                            {!! Form::label('payroll_group_name', __( 'essentials::lang.payroll_group_name' ) . ':*') !!}
                            {!! Form::text('payroll_group_name', !empty($payroll_group) ? $payroll_group->name : strip_tags($group_name), ['class' => 'form-control', 'placeholder' => __( 'essentials::lang.payroll_group_name' ), 'required']); !!}
                        </div>
                        <div class="col-md-4">
                            {!! Form::label('payroll_group_status', __( 'sale.status' ) . ':*') !!}
                            @show_tooltip(__('essentials::lang.group_status_tooltip'))
                            {!! Form::select('payroll_group_status', ['draft' => __('sale.draft'), 'final' => __('sale.final')], !empty($payroll_group) ? $payroll_group->status : null, ['class' => 'form-control select2', 'required', 'style' => 'width: 100%;', 'placeholder' => __( 'messages.please_select' )]); !!}
                            <p class="help-block text-muted">@lang('essentials::lang.payroll_cant_be_deleted_if_final')</p>
                        </div>
                    </div><br><br>
                    <table class="table" id="payroll_table">
                        <tr class="payroll-main-header">
                            <th>
                                @lang('essentials::lang.employee')
                            </th>
                            <th>
                                @lang('essentials::lang.salary')
                            </th>
                            <th>
                                @lang('essentials::lang.allowances')
                            </th>
                            <th>
                                @lang('essentials::lang.deductions')
                            </th>
                            <th>
                                @lang('essentials::lang.gross_amount')
                            </th>
                        </tr>
                        @foreach($payrolls as $employee => $payroll)
                            @php
                                $pay_period = $payroll['essentials_pay_period'] ?? 'month';
                                $use_calendar_salary = !empty($payroll['calendar_salary_calc']) && ($pay_period == 'month' || empty($pay_period));
                                $basic_salary = (float) ($payroll['essentials_salary'] ?? 0);
                                $performance_amount = (float) ($payroll['performance_amount'] ?? 0);
                                $basic_per_day = (float) ($payroll['basic_per_day'] ?? 0);
                                $performance_per_day = (float) ($payroll['performance_per_day'] ?? 0);
                                $combined_per_day = (float) ($payroll['combined_per_day'] ?? ($basic_per_day + $performance_per_day));
                                $salary_days = (int) ($payroll['salary_days'] ?? 30);
                                if ($action != 'edit') {
                                    if ($use_calendar_salary) {
                                        $calc = $payroll['calendar_salary_calc'];
                                        $basic_per_day = (float) ($payroll['basic_per_day'] ?? ($calc['per_day_salary'] ?? 0));
                                        $performance_per_day = (float) ($payroll['performance_per_day'] ?? 0);
                                        $combined_per_day = (float) ($payroll['combined_per_day'] ?? ($basic_per_day + $performance_per_day));
                                        $amount_per_unit_duration = $combined_per_day;
                                        $total_work_duration = (float) ($payroll['payable_days'] ?? ($calc['payable_days'] ?? 0));
                                        $duration_unit = __('lang_v1.day');
                                        $total = round($combined_per_day * $total_work_duration, 2);
                                    } elseif ($payroll['essentials_pay_period'] == 'week') {
                                        $amount_per_unit_duration = $combined_per_day > 0 ? $combined_per_day : (float) $basic_salary;
                                        $total_work_duration = 4;
                                        $duration_unit = __('essentials::lang.week');
                                        $total = round($combined_per_day * $total_work_duration, 2);
                                    } elseif ($payroll['essentials_pay_period'] == 'day') {
                                        $basic_per_day = (float) ($payroll['basic_per_day'] ?? ($salary_days > 0 ? ($basic_salary / $salary_days) : 0));
                                        $performance_per_day = (float) ($payroll['performance_per_day'] ?? ($salary_days > 0 ? ($performance_amount / $salary_days) : 0));
                                        $combined_per_day = $basic_per_day + $performance_per_day;
                                        $amount_per_unit_duration = $combined_per_day;
                                        $total_work_duration = $salary_days;
                                        $duration_unit = __('lang_v1.day');
                                        $total = round($combined_per_day * $total_work_duration, 2);
                                    } else {
                                        $basic_per_day = $salary_days > 0 ? ($basic_salary / $salary_days) : 0;
                                        $performance_per_day = $salary_days > 0 ? ($performance_amount / $salary_days) : 0;
                                        $combined_per_day = $basic_per_day + $performance_per_day;
                                        $amount_per_unit_duration = $combined_per_day;
                                        $total_work_duration = 1;
                                        $duration_unit = __('lang_v1.month');
                                        $total = round($basic_salary + $performance_amount, 2);
                                    }
                                } else {
                                    $amount_per_unit_duration = (float) ($payroll['essentials_amount_per_unit_duration'] ?? 0);
                                    $total_work_duration = (float) ($payroll['essentials_duration'] ?? 0);
                                    $duration_unit = $payroll['essentials_duration_unit'] ?? __('lang_v1.month');
                                    if ($use_calendar_salary) {
                                        $calc = $payroll['calendar_salary_calc'];
                                        $basic_per_day = (float) ($payroll['basic_per_day'] ?? ($calc['per_day_salary'] ?? 0));
                                        $performance_per_day = (float) ($payroll['performance_per_day'] ?? 0);
                                        $combined_per_day = (float) ($payroll['combined_per_day'] ?? ($basic_per_day + $performance_per_day));
                                        $amount_per_unit_duration = $combined_per_day;
                                        if ($total_work_duration <= 0) {
                                            $total_work_duration = (float) ($payroll['payable_days'] ?? ($calc['payable_days'] ?? 0));
                                        }
                                        $duration_unit = __('lang_v1.day');
                                        $total = round($combined_per_day * $total_work_duration, 2);
                                    } elseif ($combined_per_day > 0) {
                                        $amount_per_unit_duration = $combined_per_day;
                                        $total = round($combined_per_day * $total_work_duration, 2);
                                    } else {
                                        $total = round($amount_per_unit_duration * $total_work_duration, 2);
                                    }
                                }
                            @endphp
                            <tr data-id="{{$employee}}">
                                <input type="hidden" name="payrolls[{{$employee}}][expense_for]" value="{{$employee}}">
                                @if($action == 'edit')
                                    {!! Form::hidden('payrolls['.$employee.'][transaction_id]', $payroll['transaction_id']); !!}
                                @endif
                                @php
                                    $total_working_days = (float) ($payroll['total_working_days'] ?? 0);
                                    $total_days_worked = (float) ($payroll['total_days_worked'] ?? 0);
                                    $paid_leaves = (float) ($payroll['paid_leaves'] ?? 0);
                                    $unpaid_leaves = (float) ($payroll['unpaid_leaves'] ?? 0);
                                    $half_day_count = (float) ($payroll['half_day_count'] ?? 0);
                                    $absent_days = max($total_working_days - ($total_days_worked + $paid_leaves + $unpaid_leaves), 0);
                                @endphp
                                {!! Form::hidden('payrolls['.$employee.'][total_working_days]', $total_working_days, ['id' => 'total_working_days_'.$employee, 'class' => 'attendance-total-working-days']); !!}
                                {!! Form::hidden('payrolls['.$employee.'][total_days_worked]', $total_days_worked, ['id' => 'total_days_worked_'.$employee, 'class' => 'attendance-total-present-days']); !!}
                                {!! Form::hidden('payrolls['.$employee.'][paid_leaves]', $paid_leaves, ['id' => 'paid_leaves_'.$employee, 'class' => 'attendance-paid-leaves']); !!}
                                {!! Form::hidden('payrolls['.$employee.'][unpaid_leaves]', $unpaid_leaves, ['id' => 'unpaid_leaves_'.$employee, 'class' => 'attendance-unpaid-leaves']); !!}
                                {!! Form::hidden('payrolls['.$employee.'][half_day_count]', $half_day_count, ['id' => 'half_day_count_'.$employee, 'class' => 'attendance-half-days']); !!}
                                {!! Form::hidden('payrolls['.$employee.'][absent_days]', $absent_days, ['id' => 'absent_days_'.$employee, 'class' => 'attendance-absent-days']); !!}
                                {!! Form::hidden('payrolls['.$employee.'][total_holidays]', $payroll['total_holidays'] ?? 0, ['id' => 'total_holidays_'.$employee]); !!}
                                {!! Form::hidden('payrolls['.$employee.'][days_in_month]', $payroll['days_in_month'] ?? \Carbon::parse($transaction_date)->daysInMonth, ['id' => 'days_in_month_'.$employee]); !!}
                                {!! Form::hidden('payrolls['.$employee.'][monthly_salary]', $basic_salary, ['id' => 'monthly_salary_'.$employee]); !!}
                                {!! Form::hidden('payrolls['.$employee.'][performance_amount]', $performance_amount, ['id' => 'performance_amount_'.$employee]); !!}
                                {!! Form::hidden('payrolls['.$employee.'][basic_per_day]', $basic_per_day, ['id' => 'basic_per_day_'.$employee]); !!}
                                {!! Form::hidden('payrolls['.$employee.'][performance_per_day]', $performance_per_day, ['id' => 'performance_per_day_'.$employee]); !!}
                                <input type="hidden" id="payroll_pay_period_{{$employee}}" value="{{ $pay_period }}">
                                <td>
                                    {{$payroll['name']}}
                                    <br><br>
                                    <b>{{__('essentials::lang.leaves')}} :</b>
                                    {{
                                        __('essentials::lang.total_leaves_days', ['total_leaves' => $payroll['total_leaves']])
                                    }}
                                    @if(!empty($payroll['leave_type_summary']) && is_array($payroll['leave_type_summary']))
                                        <br>
                                        @foreach($payroll['leave_type_summary'] as $leave_type_name => $leave_days_count)
                                            <small>{{ $leave_type_name }}: {{ $leave_days_count }} @lang('lang_v1.days')</small><br>
                                        @endforeach
                                    @endif
                                    <br><br>
                                    <b>Paid leaves :</b>
                                    {{ $payroll['paid_leaves'] ?? 0 }} @lang('lang_v1.days')
                                    <br><br>
                                    <b>Unpaid leaves :</b>
                                    {{ $payroll['unpaid_leaves'] ?? 0 }} @lang('lang_v1.days')
                                    <br><br>
                                    <b>Total working days :</b>
                                    {{ $payroll['total_working_days'] ?? 0 }} @lang('lang_v1.days')
                                    <br><br>
                                    <b>{{__('essentials::lang.work_duration')}} :</b> 
                                    {{
                                        __('essentials::lang.work_duration_hour', ['duration' => $payroll['total_work_duration']])
                                    }}
                                    <br><br>
                                    <b>
                                        Present days:
                                    </b>
                                    {{$payroll['total_days_worked']}} @lang('lang_v1.days')
                                    <br><br>
                                    <b>@lang('essentials::lang.half_days') :</b>
                                    {{ $payroll['half_day_count'] ?? 0 }} @lang('lang_v1.days')
                                    <br><br>
                                    <b>Absent days:</b>
                                    {{ $absent_days }} @lang('lang_v1.days')
                                    <br><br>
                                    <b>Holidays:</b>
                                    {{ $payroll['total_holidays'] ?? 0 }} @lang('lang_v1.days')
                                </td>
                                <td>
                                    @if($use_calendar_salary)
                                        <small class="text-muted">
                                            <b>@lang('essentials::lang.monthly_salary'):</b>
                                            <span class="display_currency" data-currency_symbol="true">{{ $basic_salary }}</span>
                                            @if($performance_amount > 0)
                                                <br>
                                                <b>Performance (@lang('lang_v1.month')):</b>
                                                <span class="display_currency" data-currency_symbol="true">{{ $performance_amount }}</span>
                                            @endif
                                            <br>
                                            <b>@lang('essentials::lang.days_in_month'):</b> {{ $payroll['days_in_month'] ?? \Carbon::parse($transaction_date)->daysInMonth }}
                                            <br>
                                            <b>Salary days (calculation):</b> {{ $salary_days }}
                                            <br>
                                            <b>@lang('essentials::lang.per_day_salary'):</b>
                                            <span class="display_currency" data-currency_symbol="true">{{ $basic_per_day }}</span>
                                            <small>(Basic)</small>
                                            @if($performance_per_day > 0)
                                                <br>
                                                <b>Performance per day:</b>
                                                <span class="display_currency" data-currency_symbol="true">{{ $performance_per_day }}</span>
                                            @endif
                                            @if($combined_per_day > 0)
                                                <br>
                                                <b>Amount per day (Basic + Performance):</b>
                                                <span class="display_currency" data-currency_symbol="true">{{ $combined_per_day }}</span>
                                            @endif
                                            <br>
                                            <b>@lang('essentials::lang.payable_days'):</b> {{ $calc['payable_days'] ?? 0 }}
                                            <br><br>
                                        </small>
                                    @endif
                                    {!! Form::label('essentials_duration_'.$employee, __( 'essentials::lang.total_work_duration' ) . ':*') !!}
                                    {!! Form::text('payrolls['.$employee.'][essentials_duration]', $total_work_duration, ['class' => 'form-control input_number essentials_duration', 'placeholder' => __( 'essentials::lang.total_work_duration' ), 'required', 'data-id' => $employee, 'id' => 'essentials_duration_'.$employee]); !!}
                                    <br>

                                    {!! Form::label('essentials_duration_unit_'.$employee, __( 'essentials::lang.duration_unit' ) . ':') !!}
                                    {!! Form::text('payrolls['.$employee.'][essentials_duration_unit]', $duration_unit, ['class' => 'form-control', 'placeholder' => __( 'essentials::lang.duration_unit' ), 'data-id' => $employee, 'id' => 'essentials_duration_unit_'.$employee]); !!}

                                    <br>
                                    
                                    {!! Form::label('essentials_amount_per_unit_duration_'.$employee, __( 'essentials::lang.amount_per_unit_duartion' ) . ':*') !!}
                                    {!! Form::text('payrolls['.$employee.'][essentials_amount_per_unit_duration]', $amount_per_unit_duration, ['class' => 'form-control input_number essentials_amount_per_unit_duration', 'placeholder' => __( 'essentials::lang.amount_per_unit_duartion' ), 'required', 'data-id' => $employee, 'id' => 'essentials_amount_per_unit_duration_'.$employee]); !!}
                                        
                                    <br>
                                    {!! Form::label('total_'.$employee, __( 'sale.total' ) . ':') !!}
                                    {!! Form::text('payrolls['.$employee.'][total]', $total, ['class' => 'form-control input_number total', 'placeholder' => __( 'sale.total' ), 'data-id' => $employee, 'id' => 'total_'.$employee]); !!}
                                </td>
                                <td>
                                    @component('components.widget')
                                        <table class="table table-condenced allowance_table" id="allowance_table_{{$employee}}" data-id="{{$employee}}">
                                            <thead>
                                                <tr>
                                                    <th class="col-md-5">@lang('essentials::lang.description')</th>
                                                    <th class="col-md-3">@lang('essentials::lang.amount_type')</th>
                                                    <th class="col-md-3">@lang('sale.amount')</th>
                                                    <th class="col-md-1">&nbsp;</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @php
                                                    $total_allowances = 0;
                                                @endphp
                                                @if(!empty($payroll['allowances']))
                                                    @foreach($payroll['allowances']['allowance_names'] as $key => $value)
                                                        @php
                                                            $is_performance_row = strtolower(trim((string) $value)) === 'performance';
                                                        @endphp
                                                        @include('essentials::payroll.allowance_and_deduction_row', ['add_button' => $loop->index == 0 ? true : false, 'type' => 'allowance', 'name' => $value, 'value' => $payroll['allowances']['allowance_amounts'][$key], 'amount_type' => $payroll['allowances']['allowance_types'][$key],
                                                        'percent' => $payroll['allowances']['allowance_percents'][$key], 'row_class' => $is_performance_row ? 'performance-allowance-row' : '' ])

                                                        @php
                                                            $total_allowances += $payroll['allowances']['allowance_amounts'][$key];
                                                        @endphp
                                                    @endforeach
                                                @else
                                                    @include('essentials::payroll.allowance_and_deduction_row', ['add_button' => true, 'type' => 'allowance'])
                                                    @include('essentials::payroll.allowance_and_deduction_row', ['type' => 'allowance'])
                                                    @include('essentials::payroll.allowance_and_deduction_row', ['type' => 'allowance'])
                                                @endif
                                            </tbody>
                                            <tfoot>
                                                <tr>
                                                    <th colspan="2">@lang('sale.total')</th>
                                                    <td><span id="total_allowances_{{$employee}}" class="display_currency" data-currency_symbol="true">{{$total_allowances}}</span></td>
                                                    <td>&nbsp;</td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    @endcomponent
                                </td>
                                <td>
                                    @component('components.widget')
                                        <table class="table table-condenced deductions_table" id="deductions_table_{{$employee}}" data-id="{{$employee}}">
                                            <thead>
                                                <tr>
                                                    <th class="col-md-5">@lang('essentials::lang.description')</th>
                                                    <th class="col-md-3">@lang('essentials::lang.amount_type')</th>
                                                    <th class="col-md-3">@lang('sale.amount')</th>
                                                    <th class="col-md-1">&nbsp;</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @php
                                                    $total_deductions = 0;
                                                    $attendance_deduction = (float) ($payroll['attendance_deduction'] ?? 0);
                                                    if ($attendance_deduction <= 0 && $use_calendar_salary) {
                                                        $attendance_deduction = (float) ($payroll['calendar_salary_calc']['lop_deduction'] ?? 0);
                                                    }
                                                @endphp
                                                @include('essentials::payroll.allowance_and_deduction_row', [
                                                    'add_button' => true,
                                                    'type' => 'deduction',
                                                    'name' => 'Attendance/Calendar Deduction',
                                                    'value' => $attendance_deduction,
                                                    'amount_type' => 'fixed',
                                                    'percent' => 0,
                                                    'class' => 'attendance-deduction-input'
                                                ])
                                                @php
                                                    $total_deductions += $attendance_deduction;
                                                @endphp
                                                @if(!empty($payroll['deductions']['deduction_names']))
                                                    @foreach($payroll['deductions']['deduction_names'] as $key => $value)
                                                        @php
                                                            $deduction_name_normalized = mb_strtolower(trim((string) $value));
                                                            $is_attendance_calendar_deduction = $deduction_name_normalized !== ''
                                                                && stripos($deduction_name_normalized, 'attendance') !== false
                                                                && (stripos($deduction_name_normalized, 'calendar') !== false || stripos($deduction_name_normalized, 'calend') !== false);
                                                        @endphp
                                                        @if($is_attendance_calendar_deduction)
                                                            @continue
                                                        @endif
                                                        @include('essentials::payroll.allowance_and_deduction_row', ['add_button' => false, 'type' => 'deduction', 'name' => $value, 'value' => $payroll['deductions']['deduction_amounts'][$key], 
                                                        'amount_type' => $payroll['deductions']['deduction_types'][$key], 'percent' => $payroll['deductions']['deduction_percents'][$key]])
                                                        @php
                                                            $total_deductions += $payroll['deductions']['deduction_amounts'][$key];
                                                        @endphp
                                                    @endforeach
                                                @else
                                                    @include('essentials::payroll.allowance_and_deduction_row', ['add_button' => false, 'type' => 'deduction'])
                                                    @include('essentials::payroll.allowance_and_deduction_row', ['add_button' => false, 'type' => 'deduction'])
                                                @endif
                                            </tbody>
                                            <tfoot>
                                                <tr>
                                                    <th colspan="2">@lang('sale.total')</th>
                                                    <td><span id="total_deductions_{{$employee}}" class="display_currency" data-currency_symbol="true">{{$total_deductions}}</span></td>
                                                    <td>&nbsp;</td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    @endcomponent
                                </td>
                                <td>
                                    <strong>
                                        <span id="gross_amount_text_{{$employee}}">0</span>
                                    </strong>
                                    <br>
                                    <small class="text-muted">
                                        @if($use_calendar_salary)
                                            @lang('essentials::lang.calendar_salary_deduction_info'):
                                        @else
                                            Attendance deduction:
                                        @endif
                                        <span id="attendance_deduction_text_{{$employee}}" class="display_currency" data-currency_symbol="true">0</span>
                                    </small>
                                    <br>
                                    {!! Form::hidden('payrolls['.$employee.'][final_total]', 0, ['id' => 'gross_amount_'.$employee, 'class' => 'gross_amount']); !!}
                                </td>
                            </tr>
                            <tr>
                                <td colspan="5">
                                    <div class="form-group">
                                        {!! Form::label('note_'.$employee, __( 'brand.note' ) . ':') !!}
                                        {!! Form::textarea('payrolls['.$employee.'][staff_note]', $payroll['staff_note'] ?? null, ['class' => 'form-control', 'placeholder' => __( 'sale.total' ), 'id' => 'note_'.$employee, 'rows' => 3]); !!}
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12">
            {!! Form::hidden('total_gross_amount', 0, ['id' => 'total_gross_amount']); !!}
            <button type="submit" class="btn btn-primary pull-right m-8" id="submit_user_button">
                {{$submit_btn_text}}
            </button>
            <div class="form-group pull-right m-8 mt-15">
                <label>
                    {!! Form::checkbox('notify_employee', 1, 0 , 
                    [ 'class' => 'input-icheck']); !!} {{ __( 'essentials::lang.notify_employee' ) }}
                </label>
            </div>
        </div>
    </div>
{!! Form::close() !!}
@stop
@section('javascript')
@includeIf('essentials::payroll.form_script')
@endsection
