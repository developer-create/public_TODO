@extends('layouts.app')

@section('title', 'KRA & KPI Workspace')

@section('content')
@include('essentials::layouts.nav_hrm')

<section class="content-header">
    <h1>
        KRA &amp; KPI Workspace
        <small>Daily KPI Execution &amp; Designation KPI Management</small>
    </h1>
</section>

<section class="content">
    <div class="nav-tabs-custom">
        <ul class="nav nav-tabs">
            <li class="active">
                <a href="#my_kpi_tab" data-toggle="tab">
                    <i class="fa fa-tasks"></i> My KRA &amp; KPI Work Log
                </a>
            </li>
            @if(!empty($can_manage_team))
                <li>
                    <a href="#manage_kpi_tab" data-toggle="tab">
                        <i class="fa fa-sliders"></i> Manage Designation KPIs
                    </a>
                </li>
            @endif
        </ul>

        <div class="tab-content">
            {{-- TAB 1: My KRA & KPI Work Log --}}
            <div class="tab-pane active" id="my_kpi_tab">
                @if($my_eod_today)
                    <div class="callout callout-info">
                        <strong>KPI Snapshot ({{ $selected_date }}):</strong>
                        KPIs Logged: <strong>{{ $my_eod_today->kpis_logged_count }} / {{ $my_eod_today->total_kpis_count }}</strong> |
                        Tasks Completed: <strong>{{ $my_eod_today->tasks_completed_count }}</strong> |
                        Attendance: <strong>{{ $my_eod_today->attendance_status }}</strong> |
                        Auto KPI Score: <strong>{{ number_format($my_eod_today->kpi_score, 2) }} / 100</strong>
                        @if($my_eod_today->manager_final_score !== null)
                            | Manager Score: <strong>{{ number_format($my_eod_today->manager_final_score, 2) }} / 100</strong>
                        @endif
                        <a href="{{ route('hrm.eod-reports.index', ['date' => $selected_date]) }}" class="btn btn-xs btn-default pull-right" style="color:#020254;font-weight:600;">
                            <i class="fa fa-file-text-o"></i> Open Reports
                        </a>
                    </div>
                @endif

                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="my_kpis_table">
                        <thead>
                            <tr>
                                <th>KRA Area</th>
                                <th>KPI / Activity</th>
                                <th>Target</th>
                                <th>Max Pts</th>
                                <th>Today's Log ({{ $selected_date }})</th>
                                <th>Score</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($my_kpis as $kpi)
                                @php
                                    $log = $my_logs[$kpi->id] ?? null;
                                @endphp
                                <tr>
                                    <td><strong>{{ $kpi->kra_title }}</strong></td>
                                    <td>{{ $kpi->kpi_title }}</td>
                                    <td>{{ $kpi->target_description ?? '-' }}</td>
                                    <td>{{ number_format($kpi->weight, 2) }}</td>
                                    <td>
                                        @if($log)
                                            <div>{{ $log->work_summary }}</div>
                                            @if(!empty($log->metric_achieved))
                                                <small class="text-muted">Metric: {{ $log->metric_achieved }}</small><br>
                                            @endif
                                            <span class="label label-{{ $log->status === 'reviewed' ? 'success' : 'info' }}">
                                                {{ number_format($log->completion_percent, 0) }}% ({{ ucfirst($log->status) }})
                                            </span>
                                        @else
                                            <span class="text-muted">Not logged yet</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($log)
                                            Self: {{ number_format($log->self_score, 2) }} / {{ number_format($kpi->weight, 2) }}
                                            @if($log->manager_score !== null)
                                                <br><strong class="text-success">Mgr: {{ number_format($log->manager_score, 2) }}</strong>
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>
                                        <button type="button"
                                            class="btn btn-xs btn-primary btn-log-kpi"
                                            data-kpi-id="{{ $kpi->id }}"
                                            data-kpi-title="{{ $kpi->kpi_title }}"
                                            data-weight="{{ $kpi->weight }}"
                                            data-summary="{{ $log->work_summary ?? '' }}"
                                            data-metric="{{ $log->metric_achieved ?? '' }}"
                                            data-percent="{{ $log->completion_percent ?? 100 }}">
                                            <i class="fa fa-pencil"></i> {{ $log ? 'Edit Log' : 'Log Work' }}
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted">
                                        No structured KPIs assigned to your designation yet. Check <a href="{{ action([\Modules\Essentials\Http\Controllers\DataController::class, 'userHrmDocuments']) }}">KRA KPI SOP</a> for your PDF or contact your Team Lead / HR.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- TAB 2: Manage Designation KPIs --}}
            @if(!empty($can_manage_team))
                <div class="tab-pane" id="manage_kpi_tab">
                    <form method="GET" action="{{ route('hrm.kra-kpi.workspace') }}" class="form-inline" style="margin-bottom: 12px;">
                        <input type="hidden" name="date" value="{{ $selected_date }}">
                        <div class="form-group">
                            <label for="filter_designation_id">Designation:&nbsp;</label>
                            <select name="designation_id" id="filter_designation_id" class="form-control select2">
                                @foreach($designations as $d)
                                    <option value="{{ $d->id }}" {{ (int)$selected_desig_id === (int)$d->id ? 'selected' : '' }}>
                                        {{ $d->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Load KPIs</button>
                    </form>

                    @if(!empty($selected_desig_id))
                        <form method="POST" action="{{ route('hrm.kra-kpi.kra-store') }}" class="well well-sm">
                            @csrf
                            <input type="hidden" name="designation_id" value="{{ $selected_desig_id }}">
                            <div class="row">
                                <div class="col-md-3">
                                    <input type="text" name="kra_title" class="form-control input-sm" placeholder="KRA Area *" required>
                                </div>
                                <div class="col-md-4">
                                    <input type="text" name="kpi_title" class="form-control input-sm" placeholder="KPI / Activity *" required>
                                </div>
                                <div class="col-md-2">
                                    <input type="text" name="target_description" class="form-control input-sm" placeholder="Target">
                                </div>
                                <div class="col-md-1">
                                    <input type="number" step="0.01" name="weight" class="form-control input-sm" placeholder="Pts *" required>
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-primary btn-sm btn-block"><i class="fa fa-plus"></i> Add KPI</button>
                                </div>
                            </div>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>KRA Area</th>
                                        <th>KPI / Activity</th>
                                        <th>Target</th>
                                        <th>Max Points</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($manage_kpis as $idx => $mk)
                                        <tr>
                                            <td>{{ $idx + 1 }}</td>
                                            <td>{{ $mk->kra_title }}</td>
                                            <td>{{ $mk->kpi_title }}</td>
                                            <td>{{ $mk->target_description ?? '-' }}</td>
                                            <td>{{ number_format($mk->weight, 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">No KPIs configured for this designation yet.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</section>

{{-- Log KPI Work Modal --}}
<div class="modal fade" id="log_kpi_modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form action="{{ route('hrm.kra-kpi.log') }}" method="POST" class="modal-content">
            @csrf
            <input type="hidden" name="log_date" value="{{ $selected_date }}">
            <input type="hidden" name="kra_kpi_id" id="log_kra_kpi_id">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title">Log Daily Work — <span id="log_kpi_title"></span></h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Work Summary / Deliverable:*</label>
                    <textarea name="work_summary" id="log_work_summary" class="form-control" rows="3" required></textarea>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Metric Achieved (optional):</label>
                            <input type="text" name="metric_achieved" id="log_metric_achieved" class="form-control" placeholder="e.g. 5 articles, 99.8% uptime">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Completion % (0–100):*</label>
                            <input type="number" name="completion_percent" id="log_completion_percent" class="form-control" min="0" max="100" step="1" required>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.close')</button>
                <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save &amp; Update EOD</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('javascript')
<script type="text/javascript">
    $(document).ready(function() {
        var $tbl = $('#my_kpis_table');
        if ($tbl.length && $tbl.find('tbody td[colspan]').length === 0) {
            try {
                $tbl.DataTable({ pageLength: 25 });
            } catch (e) {}
        }

        $('a[data-toggle="tab"]').on('shown.bs.tab', function() {
            $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
        });

        $(document).on('click', '.btn-log-kpi', function() {
            $('#log_kra_kpi_id').val($(this).data('kpi-id'));
            $('#log_kpi_title').text($(this).data('kpi-title'));
            $('#log_work_summary').val($(this).data('summary'));
            $('#log_metric_achieved').val($(this).data('metric'));
            $('#log_completion_percent').val($(this).data('percent'));
            $('#log_kpi_modal').modal('show');
        });
    });
</script>
@endsection
