@extends('layouts.app')
@section('title', 'View Employee Daily Report')

@section('content')
<section class="content-header">
    <h1>Employee Daily Report</h1>
</section>

<section class="content">
    <div class="box box-solid">
        <div class="box-header with-border">
            <h3 class="box-title">Report details</h3>
            <div class="box-tools pull-right">
                <a href="{{ route('employee-daily-reports.download-word', $report->id) }}" class="btn btn-success btn-sm" target="_blank">
                    <i class="fa fa-file-word-o"></i> Download Word
                </a>
                <a href="{{ route('employee-daily-reports.download-pdf', $report->id) }}" class="btn btn-default btn-sm" target="_blank">
                    <i class="fa fa-file-pdf-o"></i> Download PDF
                </a>
                <a href="{{ action([\App\Http\Controllers\EmployeeDailyReportController::class, 'edit'], [$report->id]) }}" class="btn btn-warning btn-sm">
                    <i class="fa fa-edit"></i> Edit
                </a>
                <a href="{{ action([\App\Http\Controllers\EmployeeDailyReportController::class, 'index']) }}" class="btn btn-default btn-sm">
                    <i class="fa fa-list"></i> Back to list
                </a>
            </div>
        </div>
        <div class="box-body">
            <div class="row">
                <div class="col-sm-6">
                    <p><strong>Employee:</strong>
                        @if($report->employee)
                            {{ trim($report->employee->user_full_name ?? '') ?: $report->employee->username }}
                        @else
                            -
                        @endif
                    </p>
                    <p><strong>@lang('essentials::lang.department'):</strong> {{ $report->department_display }}</p>
                    <p><strong>Employee report:</strong> {{ $report->employeeReport->name ?? '-' }}</p>
                    <p><strong>Shift time:</strong> {{ $report->shift_time_display }}</p>
                </div>
                <div class="col-sm-6">
                    <p><strong>Report date:</strong> {{ $report->report_date ? $report->report_date->format('d-m-Y') : '-' }}</p>
                    <p><strong>Created:</strong> {{ $report->created_at ? $report->created_at->format('d-m-Y h:i A') : '-' }}</p>
                    @if($report->createdBy)
                        <p><strong>Created by:</strong> {{ trim($report->createdBy->user_full_name ?? '') ?: $report->createdBy->username }}</p>
                    @endif
                </div>
            </div>

            <h4><b>Checklist points</b></h4>
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Point</th>
                            <th style="width: 90px;">Status</th>
                            <th>Remark</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($report->items as $item)
                            @if(($item->row_type ?? 'point') === 'heading')
                                <tr class="active">
                                    <td colspan="4"><strong><i class="fa fa-list-alt"></i> {{ $item->point_text }}</strong></td>
                                </tr>
                            @else
                                <tr>
                                    <td style="padding-left: 20px;">{{ $item->point_text }}</td>
                                    <td class="text-center">
                                        <input type="checkbox" class="input-icheck edr-show-status" {{ $item->is_checked ? 'checked' : '' }} disabled>
                                    </td>
                                    <td>{{ $item->remark ?: '-' }}</td>
                                    <td>{{ $item->action ?: '-' }}</td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted">No checklist points recorded.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
@endsection

@section('javascript')
<script type="text/javascript">
    $(document).ready(function () {
        $('input.edr-show-status').iCheck({
            checkboxClass: 'icheckbox_square-blue',
            increaseArea: '20%'
        });
    });
</script>
@endsection
