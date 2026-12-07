@extends('layouts.app')
@section('title', __('essentials::lang.performance_management'))

@section('content')
@include('essentials::layouts.nav_hrm')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1>@lang('essentials::lang.performance_management')</h1>
</section>

<!-- Main content -->
<section class="content">
    <div class="row">
        <div class="col-md-12">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">@lang('essentials::lang.employee_performance')</h3>
                    <div class="pull-right">
                        @if(!empty($is_performance_admin))
                            <button class="btn btn-default btn-sm" id="run_cron_now" style="margin-right: 6px;">
                                <i class="fa fa-play"></i> Run Cron Now
                            </button>
                            <button class="btn btn-success btn-sm" id="run_weekly_perf" style="margin-right: 6px;">
                                <i class="fa fa-refresh"></i> Weekly Auto Generate
                            </button>
                            <button class="btn btn-warning btn-sm" id="run_monthly_perf" style="margin-right: 6px;">
                                <i class="fa fa-calendar"></i> Monthly Rollup
                            </button>
                        @endif
                        @if(!empty($can_manage_performance))
                            <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#performance_modal" data-href="{{route('performance.create')}}">
                                <i class="fa fa-plus"></i> @lang('essentials::lang.add_performance')
                            </button>
                        @endif
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="box-header">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                {!! Form::label('filter_month', __('essentials::lang.month') . ':') !!}
                                {!! Form::selectMonth('filter_month', $current_month, ['class' => 'form-control', 'id' => 'filter_month']) !!}
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                {!! Form::label('filter_year', __('essentials::lang.year') . ':') !!}
                                {!! Form::selectYear('filter_year', 2020, date('Y') + 1, $current_year, ['class' => 'form-control', 'id' => 'filter_year']) !!}
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                {!! Form::label('filter_user', __('essentials::lang.employee') . ':') !!}
                                @if(($scope['type'] ?? '') === 'self')
                                    <input type="text" class="form-control" readonly value="{{ auth()->user()->user_full_name ?? auth()->user()->username }}">
                                @else
                                    @php
                                        $employee_options = $users->pluck('user_full_name', 'id');
                                        if (($scope['type'] ?? '') !== 'self') {
                                            $employee_options = $employee_options->prepend('All Employees', '');
                                        }
                                    @endphp
                                    {!! Form::select('filter_user', $employee_options, $filter_user ?? '', ['class' => 'form-control select2', 'id' => 'filter_user', 'placeholder' => __('messages.please_select')]) !!}
                                @endif
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                {!! Form::label('filter_week', __('essentials::lang.week') . ':') !!}
                                {!! Form::select('filter_week', [
                                    '' => 'All Weeks',
                                    '1' => 'Week 1',
                                    '2' => 'Week 2',
                                    '3' => 'Week 3',
                                    '4' => 'Week 4',
                                    '5' => 'Week 5',
                                    '6' => 'Week 6',
                                ], $filter_week ?? '', ['class' => 'form-control', 'id' => 'filter_week']) !!}
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>&nbsp;</label><br>
                                <button type="button" class="btn btn-info" id="filter_btn">
                                    <i class="fa fa-filter"></i> @lang('essentials::lang.filter')
                                </button>
                            </div>
                        </div>
                    </div>
                    @if(!empty($weekly_rows))
                        <div class="alert alert-info" style="margin-bottom: 0;">
                            Weekly snapshots for selected month: <strong>{{ $weekly_rows }}</strong>
                        </div>
                    @endif
                </div>

                <div class="box-body">
                    <table class="table table-striped table-hover" id="performance_table">
                        <thead>
                            <tr>
                                <th>@lang('essentials::lang.employee')</th>
                                <th>@lang('essentials::lang.attendance_score')</th>
                                <th>@lang('essentials::lang.task_completion_score')</th>
                                <th>@lang('essentials::lang.behavior_score')</th>
                                <th>@lang('essentials::lang.discipline_score')</th>
                                <th>@lang('essentials::lang.overall_score')</th>
                                <th>@lang('essentials::lang.grade')</th>
                                <th>@lang('essentials::lang.status')</th>
                                <th>@lang('messages.actions')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($performances ?? collect()) as $p)
                                <tr>
                                    <td>
                                        {{ optional($p->user)->user_full_name ?? '-' }}
                                        @php
                                            $row_grade = $p->grade ?? '';
                                            $row_monthly_award = \Modules\Essentials\Entities\Performance::qualifiesMonthlyAward($row_grade, $p->overall_score ?? null);
                                            $row_yearly_award = $row_monthly_award && !empty($p->user) && !empty($p->year)
                                                ? \Modules\Essentials\Entities\Performance::qualifiesYearlyAward(
                                                    (int) session('user.business_id'),
                                                    (int) $p->user->id,
                                                    (int) $p->year
                                                )
                                                : false;
                                        @endphp
                                        @if($row_monthly_award)
                                            <span class="label label-warning" style="margin-left: 4px;" title="@lang('essentials::lang.monthly_reward_achiever')"><i class="fa fa-trophy"></i></span>
                                        @endif
                                        @if($row_yearly_award)
                                            <span class="label label-primary" style="margin-left: 4px;" title="@lang('essentials::lang.yearly_reward_achiever')"><i class="fa fa-certificate"></i></span>
                                        @endif
                                    </td>
                                    <td>{{ number_format((float) $p->attendance_score, 1) }}%</td>
                                    <td>{{ number_format((float) $p->task_completion_score, 1) }}%</td>
                                    <td>{{ number_format((float) $p->behavior_score, 1) }}%</td>
                                    <td>{{ number_format((float) $p->office_discipline_score, 1) }}%</td>
                                    <td><strong>{{ number_format((float) $p->overall_score, 1) }}%</strong></td>
                                    <td><span class="label label-info" style="font-size: 12px; padding: 5px 9px;">{{ $p->grade }}</span></td>
                                    <td>
                                        @if($p->is_finalized)
                                            <span class="label label-success">Finalized</span>
                                        @else
                                            <span class="label label-warning">Draft</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if(!empty($p->id))
                                            <a href="#" data-href="{{ route('performance.show', $p->id) }}" class="btn-modal btn btn-xs btn-info" style="margin-right: 5px;">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                            @if(!empty($can_manage_performance))
                                                @if(!$p->is_finalized)
                                                    <a href="#" data-href="{{ route('performance.edit', $p->id) }}" class="btn-modal btn btn-xs btn-primary" style="margin-right: 5px;">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </a>
                                                @endif
                                                <button data-href="{{ route('performance.destroy', $p->id) }}" class="btn btn-xs btn-danger delete_performance">
                                                    <i class="fas fa-trash"></i> Delete
                                                </button>
                                            @endif
                                        @else
                                            <span class="label label-default">Weekly Snapshot</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted">No performance records found for selected period.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Performance Modal -->
    <div class="modal fade" id="performance_modal" tabindex="-1" role="dialog" aria-labelledby="performanceModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
            </div>
        </div>
    </div>
</section>

@stop

@section('javascript')
<script type="text/javascript">
    $(document).ready(function() {
        console.log('Performance page loaded successfully!');
        
        // Add Performance Review button handler
        $('button[data-toggle="modal"][data-target="#performance_modal"]').click(function() {
            var href = $(this).data('href');
            $.get(href, function(data) {
                $('#performance_modal .modal-content').html(data);
            });
        });

        // Edit/View button handler
        $(document).on('click', '.btn-modal', function(e) {
            e.preventDefault();
            var href = $(this).data('href');
            console.log('Clicking button with href:', href);
            
            $.get(href, function(data) {
                console.log('AJAX success, data received');
                $('#performance_modal .modal-content').html(data);
                $('#performance_modal').modal('show');
            }).fail(function(xhr, status, error) {
                console.error('AJAX failed:', status, error);
                console.error('Response:', xhr.responseText);
                alert('Error loading modal content: ' + error);
            });
        });

        // Delete button handler
        $(document).on('click', '.delete_performance', function(e) {
            e.preventDefault();
            if (confirm('Are you sure you want to delete this performance record?')) {
                var url = $(this).data('href');
                $.ajax({
                    url: url,
                    type: 'POST',
                    data: {
                        _method: 'DELETE',
                        _token: '{{csrf_token()}}'
                    },
                    success: function(result) {
                        if (result.success) {
                            location.reload();
                            alert('Performance record deleted successfully!');
                        } else {
                            alert('Error deleting record: ' + result.msg);
                        }
                    },
                    error: function() {
                        alert('Error deleting record');
                    }
                });
            }
        });

        // Modal shown handler
        $('#performance_modal').on('shown.bs.modal', function() {
            $('.select2').select2({
                dropdownParent: $('#performance_modal')
            });
        });

        // Modal form submit
        $(document).on('submit', '#performance_form', function(e) {
            e.preventDefault();
            var formData = new FormData(this);
            $.ajax({
                url: $(this).attr('action'),
                type: $(this).attr('method'),
                data: formData,
                processData: false,
                contentType: false,
                success: function(result) {
                    if (result.success) {
                        $('#performance_modal').modal('hide');
                        location.reload();
                        alert('Performance record saved successfully!');
                    } else {
                        alert('Error saving record: ' + result.msg);
                    }
                },
                error: function() {
                    alert('Error saving record');
                }
            });
        });

        $('#filter_btn').on('click', function() {
            var month = $('#filter_month').val();
            var year = $('#filter_year').val();
            var user = $('#filter_user').val();
            var week = $('#filter_week').val();
            var params = new URLSearchParams(window.location.search);
            if (month) params.set('filter_month', month); else params.delete('filter_month');
            if (year) params.set('filter_year', year); else params.delete('filter_year');
            if (user) params.set('filter_user', user); else params.delete('filter_user');
            if (week) params.set('filter_week', week); else params.delete('filter_week');
            window.location.search = params.toString();
        });

        $('#run_weekly_perf').on('click', function() {
            $.post('{{ route("performance.run-weekly") }}', {_token: '{{ csrf_token() }}'}, function(resp) {
                alert(resp.msg || 'Weekly performance generated.');
                location.reload();
            });
        });

        $('#run_monthly_perf').on('click', function() {
            $.post('{{ route("performance.run-monthly") }}', {
                _token: '{{ csrf_token() }}',
                month: $('#filter_month').val(),
                year: $('#filter_year').val()
            }, function(resp) {
                alert(resp.msg || 'Monthly rollup generated.');
                location.reload();
            });
        });

        $('#run_cron_now').on('click', function() {
            $.post('{{ route("performance.run-cron-now") }}', {_token: '{{ csrf_token() }}'}, function(resp) {
                if (resp.success) {
                    alert((resp.msg || 'Cron executed.') + (resp.output ? "\n\n" + resp.output : ''));
                } else {
                    alert(resp.msg || 'Unable to run cron.');
                }
            });
        });
    });
</script>
@endsection