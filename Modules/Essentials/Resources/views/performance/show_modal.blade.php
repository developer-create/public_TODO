<div class="modal-header">
    <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
    <h4 class="modal-title">@lang('essentials::lang.performance_details')</h4>
</div>

<div class="modal-body">
    @include('essentials::performance.partials.award_achiever_banners', [
        'is_monthly_award_achiever' => $is_monthly_award_achiever ?? false,
        'is_yearly_award_achiever' => $is_yearly_award_achiever ?? false,
        'award_month_label' => $award_month_label ?? '',
        'award_year_label' => $award_year_label ?? '',
    ])

    <div class="nav-tabs-custom">
        <ul class="nav nav-tabs">
            <li class="active"><a href="#tab-summary" data-toggle="tab">@lang('essentials::lang.performance_summary')</a></li>
            <li><a href="#tab-details" data-toggle="tab">@lang('essentials::lang.detailed_breakdown')</a></li>
            <li><a href="#tab-comments" data-toggle="tab">@lang('essentials::lang.comments_feedback')</a></li>
        </ul>
        
        <div class="tab-content">
            <!-- Performance Summary Tab -->
            <div class="tab-pane active" id="tab-summary">
                <div class="row">
                    <div class="col-md-8">
                        <div class="box box-primary">
                            <div class="box-header with-border">
                                <h3 class="box-title">@lang('essentials::lang.performance_overview')</h3>
                                <div class="pull-right">
                                    @if($performance->is_finalized)
                                        <span class="label label-success">@lang('essentials::lang.finalized')</span>
                                    @else
                                        <span class="label label-warning">@lang('essentials::lang.draft')</span>
                                    @endif
                                </div>
                            </div>
                            <div class="box-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>@lang('essentials::lang.employee'): </strong> {{ $performance->user->user_full_name }}<br>
                                        <strong>@lang('essentials::lang.month'): </strong> {{ date('F Y', mktime(0, 0, 0, $performance->month, 1, $performance->year)) }}<br>
                                        <strong>@lang('essentials::lang.created_at'): </strong> {{ \Carbon\Carbon::parse($performance->created_at)->format('d-m-Y H:i') }}<br>
                                        <strong>@lang('essentials::lang.updated_at'): </strong> {{ \Carbon\Carbon::parse($performance->updated_at)->format('d-m-Y H:i') }}<br>
                                    </div>
                                    <div class="col-md-6 text-center">
                                        <div style="font-size: 48px; color: #28a745;">
                                            {{ number_format($performance->overall_score, 1) }}%
                                        </div>
                                        <h4><span class="label @if(($performance_grade ?? $performance->grade) == 'A+') label-success @elseif(($performance_grade ?? $performance->grade) == 'A') label-primary @elseif(($performance_grade ?? $performance->grade) == 'B') label-info @elseif(($performance_grade ?? $performance->grade) == 'C') label-warning @else label-danger @endif">{{ $performance_grade ?? $performance->grade }}</span></h4>
                                        <small class="text-muted">@lang('essentials::lang.overall_grade')</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Performance Metrics -->
                        <div class="box box-default">
                            <div class="box-header with-border">
                                <h3 class="box-title">@lang('essentials::lang.performance_metrics')</h3>
                            </div>
                            <div class="box-body">
                                <div class="progress-group">
                                    <span class="progress-text">@lang('essentials::lang.attendance_performance') 
                                        <span class="label label-default pull-right">@lang('essentials::lang.auto')</span>
                                    </span>
                                    <span class="float-right"><b>{{ number_format($performance->attendance_score, 1) }}</b>/100</span>
                                    <div class="progress progress-sm">
                                        <div class="progress-bar 
                                            @if($performance->attendance_score >= 90) progress-bar-success
                                            @elseif($performance->attendance_score >= 75) progress-bar-blue  
                                            @elseif($performance->attendance_score >= 60) progress-bar-yellow
                                            @else progress-bar-red
                                            @endif" 
                                            style="width: {{ $performance->attendance_score }}%"></div>
                                    </div>
                                </div>

                                <div class="progress-group">
                                    <span class="progress-text">@lang('essentials::lang.task_completion_performance')
                                        <span class="label label-default pull-right">@lang('essentials::lang.auto')</span>
                                    </span>
                                    <span class="float-right"><b>{{ number_format($performance->task_completion_score, 1) }}</b>/100</span>
                                    <div class="progress progress-sm">
                                        <div class="progress-bar 
                                            @if($performance->task_completion_score >= 90) progress-bar-success
                                            @elseif($performance->task_completion_score >= 75) progress-bar-blue  
                                            @elseif($performance->task_completion_score >= 60) progress-bar-yellow
                                            @else progress-bar-red
                                            @endif" 
                                            style="width: {{ $performance->task_completion_score }}%"></div>
                                    </div>
                                </div>

                                <div class="progress-group">
                                    <span class="progress-text">@lang('essentials::lang.behavior_performance')
                                        <span class="label label-warning pull-right">@lang('essentials::lang.manual')</span>
                                    </span>
                                    <span class="float-right"><b>{{ number_format($performance->behavior_score, 1) }}</b>/100</span>
                                    <div class="progress progress-sm">
                                        <div class="progress-bar 
                                            @if($performance->behavior_score >= 90) progress-bar-success
                                            @elseif($performance->behavior_score >= 75) progress-bar-blue  
                                            @elseif($performance->behavior_score >= 60) progress-bar-yellow
                                            @else progress-bar-red
                                            @endif" 
                                            style="width: {{ $performance->behavior_score }}%"></div>
                                    </div>
                                </div>

                                <div class="progress-group">
                                    <span class="progress-text">@lang('essentials::lang.office_discipline_performance')
                                        <span class="label label-warning pull-right">@lang('essentials::lang.manual')</span>
                                    </span>
                                    <span class="float-right"><b>{{ number_format($performance->office_discipline_score, 1) }}</b>/100</span>
                                    <div class="progress progress-sm">
                                        <div class="progress-bar 
                                            @if($performance->office_discipline_score >= 90) progress-bar-success
                                            @elseif($performance->office_discipline_score >= 75) progress-bar-blue  
                                            @elseif($performance->office_discipline_score >= 60) progress-bar-yellow
                                            @else progress-bar-red
                                            @endif" 
                                            style="width: {{ $performance->office_discipline_score }}%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <!-- Grade Info Box -->
                        <div class="info-box @if(($performance_grade ?? $performance->grade) == 'A+') bg-green @elseif(($performance_grade ?? $performance->grade) == 'A') bg-blue @elseif(($performance_grade ?? $performance->grade) == 'B') bg-aqua @elseif(($performance_grade ?? $performance->grade) == 'C') bg-yellow @else bg-red @endif">
                            <span class="info-box-icon"><i class="fa fa-star"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">@lang('essentials::lang.performance_grade')</span>
                                <span class="info-box-number">{{ $performance_grade ?? $performance->grade }}</span>
                                <div class="progress">
                                    <div class="progress-bar" style="width: {{ $performance->overall_score }}%"></div>
                                </div>
                                <span class="progress-description">{{ number_format($performance->overall_score, 1) }}% @lang('essentials::lang.overall_performance')</span>
                            </div>
                        </div>

                        <!-- Score Breakdown -->
                        <div class="box box-info">
                            <div class="box-header with-border">
                                <h3 class="box-title">@lang('essentials::lang.score_breakdown')</h3>
                            </div>
                            <div class="box-body">
                                <table class="table table-condensed">
                                    <tbody>
                                        <tr>
                                            <td>@lang('essentials::lang.attendance')</td>
                                            <td class="text-right">{{ number_format($performance->attendance_score, 1) }}%</td>
                                        </tr>
                                        <tr>
                                            <td>@lang('essentials::lang.tasks')</td>
                                            <td class="text-right">{{ number_format($performance->task_completion_score, 1) }}%</td>
                                        </tr>
                                        <tr>
                                            <td>@lang('essentials::lang.behavior')</td>
                                            <td class="text-right">{{ number_format($performance->behavior_score, 1) }}%</td>
                                        </tr>
                                        <tr>
                                            <td>@lang('essentials::lang.discipline')</td>
                                            <td class="text-right">{{ number_format($performance->office_discipline_score, 1) }}%</td>
                                        </tr>
                                        <tr class="active">
                                            <th>@lang('essentials::lang.total')</th>
                                            <th class="text-right">{{ number_format($performance->overall_score, 1) }}%</th>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detailed Breakdown Tab -->
            <div class="tab-pane" id="tab-details">
                @php
                    $bd = $performance_breakdown ?? [];
                    $task_stats = $bd['task_stats'] ?? ['total' => 0, 'complete' => 0, 'in_progress' => 0, 'incomplete' => 0];
                @endphp

                <div class="box box-info">
                    <div class="box-header with-border">
                        <h3 class="box-title">@lang('essentials::lang.attendance_details')</h3>
                        <span class="label label-info pull-right">@lang('essentials::lang.auto_calculated')</span>
                    </div>
                    <div class="box-body">
                        <p class="text-muted" style="margin-bottom: 12px;">
                            @lang('essentials::lang.performance_period'): <strong>{{ $bd['period_start'] ?? '—' }}</strong> — <strong>{{ $bd['period_end'] ?? '—' }}</strong>
                            &nbsp;|&nbsp; @lang('essentials::lang.score'): <strong>{{ number_format($performance->attendance_score, 1) }}%</strong>
                        </p>
                        <div class="row" style="margin-bottom: 15px;">
                            <div class="col-sm-3 col-xs-6">
                                <div class="info-box bg-aqua" style="min-height: 70px; margin-bottom: 10px;">
                                    <span class="info-box-icon" style="height: 70px; line-height: 70px;"><i class="fa fa-calendar"></i></span>
                                    <div class="info-box-content" style="margin-left: 70px; padding: 8px 10px;">
                                        <span class="info-box-text">@lang('essentials::lang.working_days')</span>
                                        <span class="info-box-number">{{ $bd['working_days'] ?? 0 }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-3 col-xs-6">
                                <div class="info-box bg-green" style="min-height: 70px; margin-bottom: 10px;">
                                    <span class="info-box-icon" style="height: 70px; line-height: 70px;"><i class="fa fa-check"></i></span>
                                    <div class="info-box-content" style="margin-left: 70px; padding: 8px 10px;">
                                        <span class="info-box-text">@lang('essentials::lang.present_days')</span>
                                        <span class="info-box-number">{{ $bd['present_days'] ?? 0 }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-3 col-xs-6">
                                <div class="info-box bg-red" style="min-height: 70px; margin-bottom: 10px;">
                                    <span class="info-box-icon" style="height: 70px; line-height: 70px;"><i class="fa fa-times"></i></span>
                                    <div class="info-box-content" style="margin-left: 70px; padding: 8px 10px;">
                                        <span class="info-box-text">@lang('essentials::lang.absent_days')</span>
                                        <span class="info-box-number">{{ $bd['absent_days'] ?? 0 }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-3 col-xs-6">
                                <div class="info-box bg-yellow" style="min-height: 70px; margin-bottom: 10px;">
                                    <span class="info-box-icon" style="height: 70px; line-height: 70px;"><i class="fa fa-list"></i></span>
                                    <div class="info-box-content" style="margin-left: 70px; padding: 8px 10px;">
                                        <span class="info-box-text">@lang('essentials::lang.attendance_entries')</span>
                                        <span class="info-box-number">{{ count($bd['attendance_records'] ?? []) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive" style="max-height: 220px; overflow-y: auto;">
                            <table class="table table-bordered table-condensed table-striped">
                                <thead>
                                    <tr>
                                        <th>@lang('essentials::lang.date')</th>
                                        <th>@lang('essentials::lang.clock_in')</th>
                                        <th>@lang('essentials::lang.clock_out')</th>
                                        <th>@lang('essentials::lang.duration')</th>
                                        <th>@lang('essentials::lang.shift')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse(($bd['attendance_records'] ?? []) as $att)
                                        <tr>
                                            <td>{{ $att['date'] }}</td>
                                            <td>{{ $att['clock_in'] }}</td>
                                            <td>{{ $att['clock_out'] }}</td>
                                            <td>{{ $att['duration'] }}</td>
                                            <td>{{ $att['shift'] }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">@lang('essentials::lang.no_attendance_records')</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">@lang('essentials::lang.task_completion_details')</h3>
                        <span class="label label-info pull-right">@lang('essentials::lang.auto_calculated')</span>
                    </div>
                    <div class="box-body">
                        <p class="text-muted" style="margin-bottom: 12px;">
                            @lang('essentials::lang.tasks_assigned_in_period') &nbsp;|&nbsp;
                            @lang('essentials::lang.score'): <strong>{{ number_format($performance->task_completion_score, 1) }}%</strong>
                        </p>
                        <div class="row" style="margin-bottom: 15px;">
                            <div class="col-sm-3 col-xs-6">
                                <div class="small-box bg-aqua">
                                    <div class="inner">
                                        <h3>{{ $task_stats['total'] }}</h3>
                                        <p>@lang('essentials::lang.total_tasks')</p>
                                    </div>
                                    <div class="icon"><i class="fa fa-tasks"></i></div>
                                </div>
                            </div>
                            <div class="col-sm-3 col-xs-6">
                                <div class="small-box bg-green">
                                    <div class="inner">
                                        <h3>{{ $task_stats['complete'] }}</h3>
                                        <p>@lang('essentials::lang.completed_tasks')</p>
                                    </div>
                                    <div class="icon"><i class="fa fa-check-circle"></i></div>
                                </div>
                            </div>
                            <div class="col-sm-3 col-xs-6">
                                <div class="small-box bg-yellow">
                                    <div class="inner">
                                        <h3>{{ $task_stats['in_progress'] }}</h3>
                                        <p>@lang('essentials::lang.in_progress_tasks')</p>
                                    </div>
                                    <div class="icon"><i class="fa fa-spinner"></i></div>
                                </div>
                            </div>
                            <div class="col-sm-3 col-xs-6">
                                <div class="small-box bg-red">
                                    <div class="inner">
                                        <h3>{{ $task_stats['incomplete'] }}</h3>
                                        <p>@lang('essentials::lang.incomplete_tasks')</p>
                                    </div>
                                    <div class="icon"><i class="fa fa-clock-o"></i></div>
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive" style="max-height: 260px; overflow-y: auto;">
                            <table class="table table-bordered table-condensed table-striped">
                                <thead>
                                    <tr>
                                        <th>@lang('essentials::lang.task')</th>
                                        <th>@lang('essentials::lang.project')</th>
                                        <th>@lang('essentials::lang.status')</th>
                                        <th>@lang('essentials::lang.created_at')</th>
                                        <th>@lang('essentials::lang.end_date')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse(($bd['task_items'] ?? []) as $task_row)
                                        <tr>
                                            <td>
                                                <strong>{{ $task_row['task_code'] }}</strong><br>
                                                <small>{{ $task_row['task_name'] }}</small>
                                            </td>
                                            <td>{{ $task_row['project_name'] }}</td>
                                            <td>
                                                @if($task_row['status_bucket'] === 'complete')
                                                    <span class="label label-success">{{ $task_row['status_label'] }}</span>
                                                @elseif($task_row['status_bucket'] === 'in_progress')
                                                    <span class="label label-warning">{{ $task_row['status_label'] }}</span>
                                                @else
                                                    <span class="label label-danger">{{ $task_row['status_label'] }}</span>
                                                @endif
                                            </td>
                                            <td>{{ $task_row['created_at'] }}</td>
                                            <td>{{ $task_row['end_date'] }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">@lang('essentials::lang.no_tasks_in_period')</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="box box-warning">
                            <div class="box-header with-border">
                                <h3 class="box-title">@lang('essentials::lang.behavior_details')</h3>
                                <span class="label label-warning pull-right">@lang('essentials::lang.manual_rating')</span>
                            </div>
                            <div class="box-body">
                                <p><strong>@lang('essentials::lang.score'): </strong>{{ number_format($performance->behavior_score, 1) }}%</p>
                                <p><strong>@lang('essentials::lang.rated_by'): </strong>{{ $performance->created_by_user->user_full_name ?? 'System' }}</p>
                            </div>
                        </div>

                        <div class="box box-warning">
                            <div class="box-header with-border">
                                <h3 class="box-title">@lang('essentials::lang.discipline_details')</h3>
                                <span class="label label-warning pull-right">@lang('essentials::lang.manual_rating')</span>
                            </div>
                            <div class="box-body">
                                <p><strong>@lang('essentials::lang.score'): </strong>{{ number_format($performance->office_discipline_score, 1) }}%</p>
                                <p><strong>@lang('essentials::lang.rated_by'): </strong>{{ $performance->created_by_user->user_full_name ?? 'System' }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Comments & Feedback Tab -->
            <div class="tab-pane" id="tab-comments">
                <div class="row">
                    @if($performance->behavior_comments)
                    <div class="col-md-6">
                        <div class="box box-default">
                            <div class="box-header with-border">
                                <h3 class="box-title">@lang('essentials::lang.behavior_comments')</h3>
                            </div>
                            <div class="box-body">
                                <p>{{ $performance->behavior_comments }}</p>
                            </div>
                        </div>
                    </div>
                    @endif

                    @if($performance->discipline_comments)
                    <div class="col-md-6">
                        <div class="box box-default">
                            <div class="box-header with-border">
                                <h3 class="box-title">@lang('essentials::lang.discipline_comments')</h3>
                            </div>
                            <div class="box-body">
                                <p>{{ $performance->discipline_comments }}</p>
                            </div>
                        </div>
                    </div>
                    @endif

                    @if($performance->overall_comments)
                    <div class="col-md-12">
                        <div class="box box-primary">
                            <div class="box-header with-border">
                                <h3 class="box-title">@lang('essentials::lang.overall_comments')</h3>
                            </div>
                            <div class="box-body">
                                <p>{{ $performance->overall_comments }}</p>
                            </div>
                        </div>
                    </div>
                    @endif

                    @if(!$performance->behavior_comments && !$performance->discipline_comments && !$performance->overall_comments)
                    <div class="col-md-12">
                        <div class="alert alert-info text-center">
                            <i class="fa fa-info-circle"></i>
                            @lang('essentials::lang.no_comments_available')
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.close')</button>
    @if(auth()->user()->can('essentials.performance.create'))
        <a href="{{ route('performance.edit', $performance->id) }}" class="btn btn-primary btn-modal" data-href="{{ route('performance.edit', $performance->id) }}">
            @lang('messages.edit')
        </a>
    @endif
</div>