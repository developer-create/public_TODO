@extends('layouts.app')

@section('title', 'Payroll Component Report')

@section('content')
@include('essentials::layouts.nav_hrm')

<section class="content-header">
    <h1>Payroll Component Report</h1>
</section>

<section class="content">
    <div class="box box-solid">
        <div class="box-body">
            <form method="GET" action="{{ action([\Modules\Essentials\Http\Controllers\PayrollController::class, 'componentReport']) }}">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Start Month</label>
                            <input type="month" class="form-control" name="start_month" value="{{ $start_month }}">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>End Month</label>
                            <input type="month" class="form-control" name="end_month" value="{{ $end_month }}">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>@lang('essentials::lang.employee')</label>
                            <select class="form-control select2" name="user_id" style="width:100%;">
                                <option value="">@lang('messages.all')</option>
                                @foreach($employees as $id => $name)
                                    <option value="{{ $id }}" {{ (string)$user_id === (string)$id ? 'selected' : '' }}>{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button type="submit" class="btn btn-primary btn-block">Filter</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="box box-solid">
        <div class="box-body table-responsive">
            <table class="table table-bordered table-striped" id="payroll_component_report_table">
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>@lang('essentials::lang.employee')</th>
                        <th>Earnings (Breakup)</th>
                        <th>Deductions (Breakup)</th>
                        <th>Total Earnings</th>
                        <th>Total Deductions</th>
                        <th>Net Pay</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $grand_total_earnings = 0;
                        $grand_total_deductions = 0;
                        $grand_total_net = 0;
                    @endphp
                    @forelse($rows as $row)
                        @php
                            $grand_total_earnings += $row['total_earnings'];
                            $grand_total_deductions += $row['total_deductions'];
                            $grand_total_net += $row['net_pay'];
                        @endphp
                        <tr>
                            <td>{{ $row['month'] }}</td>
                            <td>{{ $row['user'] }}</td>
                            <td>
                                @foreach($row['earnings_breakup'] as $name => $amount)
                                    <div>{{ $name }}: <span class="display_currency" data-currency_symbol="true">{{ $amount }}</span></div>
                                @endforeach
                            </td>
                            <td>
                                @foreach($row['deductions_breakup'] as $name => $amount)
                                    <div>{{ $name }}: <span class="display_currency" data-currency_symbol="true">{{ $amount }}</span></div>
                                @endforeach
                            </td>
                            <td><span class="display_currency" data-currency_symbol="true">{{ $row['total_earnings'] }}</span></td>
                            <td><span class="display_currency" data-currency_symbol="true">{{ $row['total_deductions'] }}</span></td>
                            <td><span class="display_currency" data-currency_symbol="true">{{ $row['net_pay'] }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center">No payroll records found for selected filter.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4" class="text-right">Grand Total</th>
                        <th><span class="display_currency" data-currency_symbol="true">{{ $grand_total_earnings ?? 0 }}</span></th>
                        <th><span class="display_currency" data-currency_symbol="true">{{ $grand_total_deductions ?? 0 }}</span></th>
                        <th><span class="display_currency" data-currency_symbol="true">{{ $grand_total_net ?? 0 }}</span></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</section>
@endsection

@section('javascript')
<script type="text/javascript">
    $(document).ready(function() {
        $('#payroll_component_report_table').DataTable({
            order: [[0, 'desc'], [1, 'asc']]
        });
    });
</script>
@endsection

