<div class="modal-header">
    <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
    <h4 class="modal-title">@lang('essentials::lang.edit_performance')</h4>
</div>

<div class="modal-body">
    {!! Form::model($performance, ['id' => 'performance_form', 'route' => ['performance.update', $performance->id], 'method' => 'patch', 'files' => false]) !!}
    
    <div class="nav-tabs-custom">
        <ul class="nav nav-tabs">
            <li class="active"><a href="#tab-basic" data-toggle="tab">@lang('essentials::lang.basic_info')</a></li>
            <li><a href="#tab-scores" data-toggle="tab">@lang('essentials::lang.performance_scores')</a></li>
            <li><a href="#tab-summary" data-toggle="tab">@lang('essentials::lang.performance_summary')</a></li>
        </ul>
        
        <div class="tab-content">
            <!-- Basic Information Tab -->
            <div class="tab-pane active" id="tab-basic">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            {!! Form::label('user_id', __('essentials::lang.employee') . ' <span class="text-red">*</span>', [], false) !!}
                            {!! Form::select('user_id', $users->pluck('user_full_name', 'id'), null, ['class' => 'form-control select2', 'placeholder' => __('messages.please_select'), 'required', 'style' => 'width: 100%']) !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('month', __('essentials::lang.month') . ' <span class="text-red">*</span>', [], false) !!}
                            {!! Form::selectMonth('month', null, ['class' => 'form-control', 'required']) !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('year', __('essentials::lang.year') . ' <span class="text-red">*</span>', [], false) !!}
                            {!! Form::selectYear('year', 2020, date('Y') + 1, null, ['class' => 'form-control', 'required']) !!}
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="checkbox-inline">
                                {!! Form::checkbox('recalculate_auto_scores', 1, false, ['id' => 'recalculate_auto_scores']) !!}
                                @lang('essentials::lang.recalculate_auto_scores')
                            </label>
                            <small class="text-muted">@lang('essentials::lang.recalculate_auto_scores_help')</small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            {!! Form::label('is_finalized', __('essentials::lang.status') . ':') !!}
                            <br>
                            <label class="radio-inline">
                                {!! Form::radio('is_finalized', 0, $performance->is_finalized == 0) !!}
                                @lang('essentials::lang.draft')
                            </label>
                            <label class="radio-inline">
                                {!! Form::radio('is_finalized', 1, $performance->is_finalized == 1) !!}
                                @lang('essentials::lang.finalized')
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Performance Scores Tab -->
            <div class="tab-pane" id="tab-scores">
                <!-- Attendance Score (Auto-calculated) -->
                <div class="box box-info">
                    <div class="box-header with-border">
                        <h3 class="box-title">@lang('essentials::lang.attendance_performance')</h3>
                        <span class="label label-info pull-right">@lang('essentials::lang.auto_calculated')</span>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    {!! Form::label('attendance_score', __('essentials::lang.attendance_score')) !!}
                                    <div class="input-group">
                                        {!! Form::number('attendance_score', null, ['class' => 'form-control', 'readonly']) !!}
                                        <span class="input-group-addon">%</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="alert alert-info">
                                    <small>@lang('essentials::lang.attendance_score_info')</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Task Completion Score (Auto-calculated) -->
                <div class="box box-info">
                    <div class="box-header with-border">
                        <h3 class="box-title">@lang('essentials::lang.task_completion_performance')</h3>
                        <span class="label label-info pull-right">@lang('essentials::lang.auto_calculated')</span>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    {!! Form::label('task_completion_score', __('essentials::lang.task_completion_score')) !!}
                                    <div class="input-group">
                                        {!! Form::number('task_completion_score', null, ['class' => 'form-control', 'readonly']) !!}
                                        <span class="input-group-addon">%</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="alert alert-info">
                                    <small>@lang('essentials::lang.task_completion_score_info')</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Behavior Score (Manual) -->
                <div class="box box-warning">
                    <div class="box-header with-border">
                        <h3 class="box-title">@lang('essentials::lang.behavior_performance')</h3>
                        <span class="label label-warning pull-right">@lang('essentials::lang.manual_rating')</span>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    {!! Form::label('behavior_score', __('essentials::lang.behavior_score') . ' (0-100) <span class="text-red">*</span>', [], false) !!}
                                    {!! Form::number('behavior_score', null, ['class' => 'form-control', 'min' => '0', 'max' => '100', 'step' => '0.1', 'required']) !!}
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    {!! Form::label('behavior_comments', __('essentials::lang.behavior_comments')) !!}
                                    {!! Form::textarea('behavior_comments', null, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('essentials::lang.behavior_comments_placeholder')]) !!}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Office Discipline Score (Manual) -->
                <div class="box box-warning">
                    <div class="box-header with-border">
                        <h3 class="box-title">@lang('essentials::lang.office_discipline_performance')</h3>
                        <span class="label label-warning pull-right">@lang('essentials::lang.manual_rating')</span>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    {!! Form::label('office_discipline_score', __('essentials::lang.office_discipline_score') . ' (0-100) <span class="text-red">*</span>', [], false) !!}
                                    {!! Form::number('office_discipline_score', null, ['class' => 'form-control', 'min' => '0', 'max' => '100', 'step' => '0.1', 'required']) !!}
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    {!! Form::label('discipline_comments', __('essentials::lang.discipline_comments')) !!}
                                    {!! Form::textarea('discipline_comments', null, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('essentials::lang.discipline_comments_placeholder')]) !!}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Overall Comments -->
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">@lang('essentials::lang.overall_comments')</h3>
                    </div>
                    <div class="box-body">
                        <div class="form-group">
                            {!! Form::label('overall_comments', __('essentials::lang.overall_comments')) !!}
                            {!! Form::textarea('overall_comments', null, ['class' => 'form-control', 'rows' => 3, 'placeholder' => __('essentials::lang.overall_comments_placeholder')]) !!}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Performance Summary Tab -->
            <div class="tab-pane" id="tab-summary">
                <div class="row">
                    <div class="col-md-6">
                        <div class="box box-success">
                            <div class="box-header with-border">
                                <h3 class="box-title">@lang('essentials::lang.performance_overview')</h3>
                            </div>
                            <div class="box-body">
                                <table class="table table-striped">
                                    <tbody>
                                        <tr>
                                            <th>@lang('essentials::lang.attendance_score')</th>
                                            <td><span class="label label-info">{{ number_format($performance->attendance_score, 1) }}%</span></td>
                                        </tr>
                                        <tr>
                                            <th>@lang('essentials::lang.task_completion_score')</th>
                                            <td><span class="label label-info">{{ number_format($performance->task_completion_score, 1) }}%</span></td>
                                        </tr>
                                        <tr>
                                            <th>@lang('essentials::lang.behavior_score')</th>
                                            <td><span class="label label-warning">{{ number_format($performance->behavior_score, 1) }}%</span></td>
                                        </tr>
                                        <tr>
                                            <th>@lang('essentials::lang.discipline_score')</th>
                                            <td><span class="label label-warning">{{ number_format($performance->office_discipline_score, 1) }}%</span></td>
                                        </tr>
                                        <tr class="active">
                                            <th>@lang('essentials::lang.overall_score')</th>
                                            <td><span class="label label-success">{{ number_format($performance->overall_score, 1) }}%</span></td>
                                        </tr>
                                        <tr class="active">
                                            <th>@lang('essentials::lang.grade')</th>
                                            <td><span class="label @if($performance->grade == 'A+') label-success @elseif($performance->grade == 'A') label-primary @elseif($performance->grade == 'B') label-info @elseif($performance->grade == 'C') label-warning @else label-danger @endif">{{ $performance->grade }}</span></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="box box-default">
                            <div class="box-header with-border">
                                <h3 class="box-title">@lang('essentials::lang.performance_metrics')</h3>
                            </div>
                            <div class="box-body">
                                <div class="progress-group">
                                    <span class="progress-text">@lang('essentials::lang.attendance')</span>
                                    <span class="float-right"><b>{{ number_format($performance->attendance_score, 1) }}</b>/100</span>
                                    <div class="progress progress-sm">
                                        <div class="progress-bar progress-bar-green" style="width: {{ $performance->attendance_score }}%"></div>
                                    </div>
                                </div>
                                <div class="progress-group">
                                    <span class="progress-text">@lang('essentials::lang.task_completion')</span>
                                    <span class="float-right"><b>{{ number_format($performance->task_completion_score, 1) }}</b>/100</span>
                                    <div class="progress progress-sm">
                                        <div class="progress-bar progress-bar-blue" style="width: {{ $performance->task_completion_score }}%"></div>
                                    </div>
                                </div>
                                <div class="progress-group">
                                    <span class="progress-text">@lang('essentials::lang.behavior')</span>
                                    <span class="float-right"><b>{{ number_format($performance->behavior_score, 1) }}</b>/100</span>
                                    <div class="progress progress-sm">
                                        <div class="progress-bar progress-bar-yellow" style="width: {{ $performance->behavior_score }}%"></div>
                                    </div>
                                </div>
                                <div class="progress-group">
                                    <span class="progress-text">@lang('essentials::lang.discipline')</span>
                                    <span class="float-right"><b>{{ number_format($performance->office_discipline_score, 1) }}</b>/100</span>
                                    <div class="progress progress-sm">
                                        <div class="progress-bar progress-bar-red" style="width: {{ $performance->office_discipline_score }}%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    {!! Form::close() !!}
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.close')</button>
    <button type="submit" form="performance_form" class="btn btn-primary">@lang('messages.save')</button>
</div>

<script>
    $(document).ready(function() {
        $('.select2').select2({
            dropdownParent: $('#performance_modal')
        });
    });
</script>