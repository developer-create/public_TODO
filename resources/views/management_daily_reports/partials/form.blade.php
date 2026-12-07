@php
    $tasksCompleted = old('tasks_completed', isset($report) ? ($report->tasks_completed ?? [[]]) : [[]]);
    $ongoingTasks = old('ongoing_tasks', isset($report) ? ($report->ongoing_tasks ?? [[]]) : [[]]);
    $pendingTasks = old('pending_tasks', isset($report) ? ($report->pending_tasks ?? [[]]) : [[]]);
    $departmentUpdates = old('department_updates', isset($report) ? ($report->department_updates ?? [[]]) : [[]]);
    $issuesRisks = old('issues_risks', isset($report) ? ($report->issues_risks ?? [[]]) : [[]]);
    $managementSupport = old('management_support_required', isset($report) ? ($report->management_support_required ?? [[]]) : [[]]);
    $tomorrowPlan = old('tomorrow_plan', isset($report) ? ($report->tomorrow_plan ?? [[]]) : [[]]);
    $statusOptions = [
        '' => 'Please select',
        'Incomplete' => 'Incomplete',
        'Inprogress' => 'Inprogress',
        'Complete' => 'Complete',
    ];
@endphp

<div class="box box-solid">
    <div class="box-body">
        <h4><b>1. Basic Details</b></h4>
        <div class="row">
            <div class="col-sm-4">
                <div class="form-group">
                    {!! Form::label('report_date', 'Date:*') !!}
                    {!! Form::date('report_date', old('report_date', isset($report) && $report->report_date ? $report->report_date->format('Y-m-d') : date('Y-m-d')), ['class' => 'form-control', 'required']) !!}
                </div>
            </div>
            <div class="col-sm-4">
                <div class="form-group">
                    {!! Form::label('prepared_by_user_id', 'Prepared By:*') !!}
                    {!! Form::select('prepared_by_user_id', $users, old('prepared_by_user_id', $report->prepared_by_user_id ?? null), ['class' => 'form-control select2', 'placeholder' => 'Please select', 'required']) !!}
                </div>
            </div>
            <div class="col-sm-4">
                <div class="form-group">
                    {!! Form::label('department', 'Department:') !!}
                    {!! Form::text('department', old('department', $report->department ?? null), ['class' => 'form-control']) !!}
                </div>
            </div>
        </div>
    </div>
</div>

<div class="box box-solid">
    <div class="box-body">
        <h4><b>2. Tasks Completed</b></h4>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr><th>Task</th><th>Description</th><th>Status</th><th style="width: 90px;">Action</th></tr>
                </thead>
                <tbody id="tasks_completed_body" data-name="tasks_completed" data-columns="task,description,status">
                    @foreach($tasksCompleted as $i => $row)
                        <tr>
                            <td><input type="text" class="form-control" name="tasks_completed[{{$i}}][task]" value="{{ $row['task'] ?? '' }}"></td>
                            <td><textarea class="form-control" name="tasks_completed[{{$i}}][description]" rows="2">{{ $row['description'] ?? '' }}</textarea></td>
                            <td>{!! Form::select("tasks_completed[$i][status]", $statusOptions, $row['status'] ?? '', ['class' => 'form-control']) !!}</td>
                            <td>
                                <button type="button" class="btn btn-xs btn-primary mdr-add-row-inline"><i class="fa fa-plus"></i></button>
                                <button type="button" class="btn btn-xs btn-danger mdr-remove-row"><i class="fa fa-times"></i></button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h4><b>3. Ongoing Tasks</b></h4>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr><th>Task</th><th>Owner</th><th>Status</th><th>Expected Completion</th><th style="width: 90px;">Action</th></tr>
                </thead>
                <tbody id="ongoing_tasks_body" data-name="ongoing_tasks" data-columns="task,owner,status,expected_completion">
                    @foreach($ongoingTasks as $i => $row)
                        <tr>
                            <td><input type="text" class="form-control" name="ongoing_tasks[{{$i}}][task]" value="{{ $row['task'] ?? '' }}"></td>
                            <td><input type="text" class="form-control" name="ongoing_tasks[{{$i}}][owner]" value="{{ $row['owner'] ?? '' }}"></td>
                            <td>{!! Form::select("ongoing_tasks[$i][status]", $statusOptions, $row['status'] ?? '', ['class' => 'form-control']) !!}</td>
                            <td><input type="date" class="form-control" name="ongoing_tasks[{{$i}}][expected_completion]" value="{{ $row['expected_completion'] ?? '' }}"></td>
                            <td>
                                <button type="button" class="btn btn-xs btn-primary mdr-add-row-inline"><i class="fa fa-plus"></i></button>
                                <button type="button" class="btn btn-xs btn-danger mdr-remove-row"><i class="fa fa-times"></i></button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h4><b>4. Pending / Delayed Tasks</b></h4>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr><th>Task</th><th>Responsible</th><th>Delay Reason</th><th>Action</th><th style="width: 90px;">Action</th></tr>
                </thead>
                <tbody id="pending_tasks_body" data-name="pending_tasks" data-columns="task,responsible,delay_reason,action">
                    @foreach($pendingTasks as $i => $row)
                        <tr>
                            <td><input type="text" class="form-control" name="pending_tasks[{{$i}}][task]" value="{{ $row['task'] ?? '' }}"></td>
                            <td><textarea class="form-control" name="pending_tasks[{{$i}}][responsible]" rows="2">{{ $row['responsible'] ?? '' }}</textarea></td>
                            <td><textarea class="form-control" name="pending_tasks[{{$i}}][delay_reason]" rows="2">{{ $row['delay_reason'] ?? '' }}</textarea></td>
                            <td><textarea class="form-control" name="pending_tasks[{{$i}}][action]" rows="2">{{ $row['action'] ?? '' }}</textarea></td>
                            <td>
                                <button type="button" class="btn btn-xs btn-primary mdr-add-row-inline"><i class="fa fa-plus"></i></button>
                                <button type="button" class="btn btn-xs btn-danger mdr-remove-row"><i class="fa fa-times"></i></button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h4><b>5. Department Updates</b></h4>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr><th>Department</th><th>Update</th><th>Status</th><th style="width: 90px;">Action</th></tr>
                </thead>
                <tbody id="department_updates_body" data-name="department_updates" data-columns="department,update,status">
                    @foreach($departmentUpdates as $i => $row)
                        <tr>
                            <td><input type="text" class="form-control" name="department_updates[{{$i}}][department]" value="{{ $row['department'] ?? '' }}"></td>
                            <td><textarea class="form-control" name="department_updates[{{$i}}][update]" rows="2">{{ $row['update'] ?? '' }}</textarea></td>
                            <td>{!! Form::select("department_updates[$i][status]", $statusOptions, $row['status'] ?? '', ['class' => 'form-control']) !!}</td>
                            <td>
                                <button type="button" class="btn btn-xs btn-primary mdr-add-row-inline"><i class="fa fa-plus"></i></button>
                                <button type="button" class="btn btn-xs btn-danger mdr-remove-row"><i class="fa fa-times"></i></button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h4><b>6. Issues & Risks</b></h4>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr><th>Issue</th><th>Impact</th><th>Action</th><th style="width: 90px;">Action</th></tr>
                </thead>
                <tbody id="issues_risks_body" data-name="issues_risks" data-columns="issue,impact,action">
                    @foreach($issuesRisks as $i => $row)
                        <tr>
                            <td><textarea class="form-control" name="issues_risks[{{$i}}][issue]" rows="2">{{ $row['issue'] ?? '' }}</textarea></td>
                            <td><textarea class="form-control" name="issues_risks[{{$i}}][impact]" rows="2">{{ $row['impact'] ?? '' }}</textarea></td>
                            <td><textarea class="form-control" name="issues_risks[{{$i}}][action]" rows="2">{{ $row['action'] ?? '' }}</textarea></td>
                            <td>
                                <button type="button" class="btn btn-xs btn-primary mdr-add-row-inline"><i class="fa fa-plus"></i></button>
                                <button type="button" class="btn btn-xs btn-danger mdr-remove-row"><i class="fa fa-times"></i></button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h4><b>7. Management Support Required</b></h4>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr><th>Requirement</th><th>Details</th><th style="width: 90px;">Action</th></tr>
                </thead>
                <tbody id="management_support_body" data-name="management_support_required" data-columns="requirement,details">
                    @foreach($managementSupport as $i => $row)
                        <tr>
                            <td><textarea class="form-control" name="management_support_required[{{$i}}][requirement]" rows="2">{{ $row['requirement'] ?? '' }}</textarea></td>
                            <td><textarea class="form-control" name="management_support_required[{{$i}}][details]" rows="2">{{ $row['details'] ?? '' }}</textarea></td>
                            <td>
                                <button type="button" class="btn btn-xs btn-primary mdr-add-row-inline"><i class="fa fa-plus"></i></button>
                                <button type="button" class="btn btn-xs btn-danger mdr-remove-row"><i class="fa fa-times"></i></button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h4><b>8. Tomorrow Plan</b></h4>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr><th>Priority Task</th><th>Remarks</th><th style="width: 90px;">Action</th></tr>
                </thead>
                <tbody id="tomorrow_plan_body" data-name="tomorrow_plan" data-columns="priority_task,remarks">
                    @foreach($tomorrowPlan as $i => $row)
                        <tr>
                            <td><input type="text" class="form-control" name="tomorrow_plan[{{$i}}][priority_task]" value="{{ $row['priority_task'] ?? '' }}"></td>
                            <td><textarea class="form-control" name="tomorrow_plan[{{$i}}][remarks]" rows="2">{{ $row['remarks'] ?? '' }}</textarea></td>
                            <td>
                                <button type="button" class="btn btn-xs btn-primary mdr-add-row-inline"><i class="fa fa-plus"></i></button>
                                <button type="button" class="btn btn-xs btn-danger mdr-remove-row"><i class="fa fa-times"></i></button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="text-center">
    <button type="submit" class="btn btn-primary btn-lg">@lang('messages.save')</button>
</div>
