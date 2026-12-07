@php
    $selected_user_id = old('user_id', isset($report) ? $report->user_id : null);
    if (! $is_admin) {
        $selected_user_id = auth()->id();
    }
    $selected_report_id = old('employee_report_id', isset($report) ? $report->employee_report_id : null);
    $report_date = old('report_date', isset($report) && $report->report_date ? $report->report_date->format('Y-m-d') : null);
    $shift_time = old('shift_time', isset($report) ? $report->shift_time : null);
    $shift_times = $shift_times ?? [];
    $employee_department_map = $employee_department_map ?? [];
    $selected_department_id = old('department_id', isset($report) ? $report->department_id : null);
    $selected_department_name = '-';
    if ($selected_user_id && isset($employee_department_map[$selected_user_id])) {
        $selected_department_name = $employee_department_map[$selected_user_id]['department_name'] ?? '-';
        if (! $selected_department_id) {
            $selected_department_id = $employee_department_map[$selected_user_id]['department_id'] ?? null;
        }
    } elseif (isset($report)) {
        $selected_department_name = $report->department_display;
    }
@endphp

<div class="box box-solid">
    <div class="box-body">
        <div class="row">
            <div class="col-sm-3">
                <div class="form-group">
                    {!! Form::label('user_id', 'Employee:*') !!}
                    @if($is_admin)
                        {!! Form::select('user_id', $employees, $selected_user_id, ['class' => 'form-control select2', 'required', 'placeholder' => __('messages.please_select'), 'style' => 'width: 100%', 'id' => 'edr_user_id']) !!}
                    @else
                        {!! Form::select('user_id', $employees, $selected_user_id, ['class' => 'form-control', 'readonly' => true, 'disabled' => true, 'id' => 'edr_user_id']) !!}
                        <input type="hidden" name="user_id" value="{{ $selected_user_id }}">
                    @endif
                </div>
            </div>
            <div class="col-sm-3">
                <div class="form-group">
                    {!! Form::label('department_display', __('essentials::lang.department') . ':') !!}
                    <input type="text" class="form-control" id="department_display" value="{{ $selected_department_name }}" readonly placeholder="-">
                    <input type="hidden" name="department_id" id="department_id" value="{{ $selected_department_id }}">
                </div>
            </div>
            <div class="col-sm-3">
                <div class="form-group">
                    {!! Form::label('employee_report_id', 'Employee report:*') !!}
                    {!! Form::select('employee_report_id', $employeeReports, $selected_report_id, ['class' => 'form-control select2', 'required', 'placeholder' => __('messages.please_select'), 'style' => 'width: 100%', 'id' => 'employee_report_id']) !!}
                </div>
            </div>
            <div class="col-sm-3">
                <div class="form-group">
                    {!! Form::label('report_date', 'Report date:') !!}
                    {!! Form::text('report_date', $report_date, ['class' => 'form-control', 'id' => 'report_date', 'readonly']) !!}
                </div>
            </div>
            <div class="col-sm-3">
                <div class="form-group">
                    {!! Form::label('shift_time', 'Shift time:') !!}
                    {!! Form::select('shift_time', $shift_times, $shift_time, ['class' => 'form-control select2', 'placeholder' => __('messages.please_select'), 'style' => 'width: 100%']) !!}
                </div>
            </div>
        </div>

        <h4><b>Report points</b></h4>
        <p class="text-muted" id="edr_points_hint">Select an employee report to load points.</p>
        <div class="table-responsive">
            <table class="table table-bordered" id="edr_points_table" style="display: none;">
                <thead>
                    <tr>
                        <th>Point</th>
                        <th style="width: 90px;">Status</th>
                        <th style="width: 220px;">Remark</th>
                        <th style="width: 220px;">Action</th>
                    </tr>
                </thead>
                <tbody id="edr_points_body"></tbody>
            </table>
        </div>
    </div>
</div>

<div class="text-center">
    <button type="submit" class="btn btn-primary btn-lg">@lang('messages.save')</button>
</div>
