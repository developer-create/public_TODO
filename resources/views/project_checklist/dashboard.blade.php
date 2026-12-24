@extends('layouts.app')
@section('title', __('Project Dashboard'))
@section('css')
<style>
    .project-dashboard-card {
        border: 1px solid #d8e2ec;
        border-radius: 12px;
        background: #fff;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
        margin-bottom: 0;
    }
    .project-dashboard-card .inner h3,
    .project-dashboard-card .inner p {
        color: #0f172a !important;
    }
    .project-dashboard-card .icon i {
        color: #0f172a !important;
        opacity: 0.14;
        font-size: 46px !important;
    }
    .project-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }
    html.akalp-dark .project-dashboard-card {
        background: rgba(20, 18, 32, 0.58) !important;
        backdrop-filter: blur(20px) saturate(140%);
        border: 1px solid rgba(255, 255, 255, 0.14) !important;
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.10), 0 10px 26px rgba(0, 0, 0, 0.36) !important;
    }
    html.akalp-dark .project-dashboard-card .inner h3 {
        color: #fafafa !important;
    }
    html.akalp-dark .project-dashboard-card .inner p {
        color: #a1a1aa !important;
    }
    html.akalp-dark .project-dashboard-card .icon i {
        color: #ffffff !important;
        opacity: 0.12;
    }
    html.akalp-dark .dashboard-card-link:hover .project-dashboard-card {
        border-color: rgba(244, 63, 94, 0.50) !important;
        background: rgba(32, 28, 50, 0.72) !important;
    }
    html.akalp-dark .widget-category {
        background: rgba(20, 18, 32, 0.58) !important;
        border-color: rgba(255, 255, 255, 0.12) !important;
    }
    html.akalp-dark .widget-category-title {
        color: #fafafa !important;
    }
    .dashboard-card-link,
    .dashboard-card-link:hover,
    .dashboard-card-link:focus {
        color: inherit;
        text-decoration: none;
        display: block;
    }
    .dashboard-card-link .small-box {
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .dashboard-card-link:hover .small-box {
        transform: translateY(-2px);
        box-shadow: 0 2px 6px rgba(0,0,0,0.15);
    }
    .dashboard-list-widget {
        min-height: 360px;
    }
    .dashboard-scroll {
        max-height: 300px;
        overflow-y: auto;
    }
    .status-user-pill {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: 700;
        color: #fff;
        background: #6c757d;
        margin-right: 8px;
        text-transform: uppercase;
    }
    .count-danger {
        color: #dc3545;
        font-weight: 700;
    }
    .dashboard-widget-shell {
        position: relative;
    }
    .dashboard-widget-close {
        position: absolute;
        top: 8px;
        right: 10px;
        z-index: 5;
        border: none;
        background: transparent;
        color: #666;
        font-size: 16px;
        line-height: 1;
        cursor: pointer;
    }
    .dashboard-widget-close:hover {
        color: #d9534f;
    }
    .widget-toolbar {
        text-align: right;
        margin-bottom: 10px;
    }
    .widget-launch-btn {
        background: linear-gradient(135deg, #3c8dbc, #00a65a);
        color: #fff !important;
        border: none;
        border-radius: 6px;
    }
    .widget-launch-btn:hover,
    .widget-launch-btn:focus {
        color: #fff !important;
        background: linear-gradient(135deg, #367fa9, #008d4c);
    }
    .widget-modal .modal-content {
        border-radius: 10px;
        border: 1px solid #d9edf7;
    }
    .widget-modal .modal-header {
        background: linear-gradient(135deg, #f0f8ff, #e6f7ff);
        border-bottom: 1px solid #d9edf7;
    }
    .widget-shortcut-menu {
        min-width: 260px;
        padding: 8px 0;
    }
    .widget-shortcut-menu .widget-item {
        display: block;
        padding: 6px 14px;
        font-size: 13px;
        color: #333;
        cursor: pointer;
    }
    .widget-shortcut-menu .widget-item:hover {
        background: #f5f5f5;
    }
    .chart-quick-filters {
        margin-top: 8px;
        border-top: 1px dashed #ddd;
        padding-top: 8px;
        font-size: 12px;
    }
    .chart-quick-filters a {
        margin-right: 8px;
    }
    .widget-modal .modal-dialog {
        width: 92%;
        max-width: 900px;
    }
    .widget-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        grid-gap: 10px;
    }
    .widget-category {
        margin-bottom: 14px;
        border: 1px solid #e7eef5;
        border-radius: 8px;
        padding: 10px;
        background: #fbfdff;
    }
    .widget-category-title {
        margin: 0 0 8px;
        font-size: 13px;
        font-weight: 700;
        color: #2b4f73;
        letter-spacing: 0.2px;
    }
    .widget-shortcut-card {
        border: 1px solid #d9edf7;
        border-radius: 6px;
        padding: 10px 12px;
        background: linear-gradient(135deg, #ffffff, #f4fbff);
        cursor: pointer;
        transition: all 0.15s ease;
        display: block;
        color: #333;
        text-decoration: none;
    }
    .widget-shortcut-card:hover {
        background: linear-gradient(135deg, #e8f4ff, #edfdf4);
        border-color: #3c8dbc;
        text-decoration: none;
        color: #111;
        transform: translateY(-1px);
        box-shadow: 0 2px 6px rgba(60, 141, 188, 0.2);
    }
    .widget-shortcut-card i {
        margin-right: 6px;
        color: #3c8dbc;
    }
    .dashboard-chart-wrap {
        position: relative;
        height: 320px;
        max-height: 320px;
        width: 100%;
    }
    .dashboard-chart-wrap canvas {
        width: 100% !important;
        height: 320px !important;
        max-height: 320px !important;
        display: block;
    }
    .ticket-overview-list {
        max-height: 260px;
        overflow-y: auto;
    }
    .ticket-overview-list table {
        margin-bottom: 0;
    }
    .ticket-overview-list .label {
        font-size: 10px;
    }
    .label-ticket-open {
        background-color: #dd4b39 !important;
    }
    .label-ticket-closed {
        background-color: #00a65a !important;
    }
    .label-ticket-in-review {
        background-color: #f39c12 !important;
    }
    .clickable-ticket-row {
        cursor: pointer;
    }
    .clickable-ticket-row:hover {
        background-color: #f5fbff;
    }
    .tags-cloud-wrap {
        width: 100%;
        height: 300px;
        border: 1px dashed #e5e5e5;
        border-radius: 6px;
        position: relative;
        overflow: hidden;
        background: #fff;
    }
    #projectTagsCloudCanvas {
        width: 100%;
        height: 100%;
    }
</style>
@endsection

@section('content')
<section class="content-header">
    <h1>@lang('Project Dashboard')
        <small>@lang('Cards and status graph')</small>
    </h1>
</section>

<section class="content">
    <div class="row">
        <div class="col-md-12">
            <form method="GET" action="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'dashboard']) }}" class="form-inline" style="margin-bottom: 15px;">
                <div class="form-group" style="margin-right: 8px;">
                    <label for="weekly_start_date" style="margin-right: 5px;">@lang('From')</label>
                    <input
                        type="date"
                        id="weekly_start_date"
                        name="weekly_start_date"
                        class="form-control"
                        value="{{ $weekly_start_date_value ?? '' }}"
                    >
                </div>
                <div class="form-group" style="margin-right: 8px;">
                    <label for="weekly_end_date" style="margin-right: 5px;">@lang('To')</label>
                    <input
                        type="date"
                        id="weekly_end_date"
                        name="weekly_end_date"
                        class="form-control"
                        value="{{ $weekly_end_date_value ?? '' }}"
                    >
                </div>
                <div class="form-group" style="margin-right: 8px;">
                    <label for="department_id" style="margin-right: 5px;">@lang('Department')</label>
                    <select name="department_id" id="department_id" class="form-control">
                        <option value="">All Departments</option>
                        @foreach(($departments ?? []) as $deptId => $deptName)
                            <option value="{{ $deptId }}" {{ (string) ($department_id ?? '') === (string) $deptId ? 'selected' : '' }}>{{ $deptName }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">@lang('Apply')</button>
                <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'dashboard']) }}" class="btn btn-default" style="margin-left: 6px;">@lang('Reset')</a>
            </form>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12">
            <div class="widget-toolbar">
                <button type="button" class="btn widget-launch-btn" data-toggle="modal" data-target="#widget_shortcut_modal">
                    <i class="fa fa-th-large"></i> @lang('Widgets')
                </button>
            </div>
        </div>
    </div>

    <div class="project-kpi-grid">
        <div>
            <a class="dashboard-card-link" href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'index']) }}">
                <div class="small-box project-dashboard-card">
                    <div class="inner">
                        <h3>{{ $my_projects_count ?? ($total_projects ?? 0) }}</h3>
                        <p>@lang('My Projects')</p>
                    </div>
                    <div class="icon"><i class="fa fa-briefcase"></i></div>
                </div>
            </a>
        </div>
        <div>
            <a class="dashboard-card-link" href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'ticketsIndex']) }}?status=open">
                <div class="small-box project-dashboard-card">
                    <div class="inner">
                        <h3>{{ $open_tickets ?? 0 }}</h3>
                        <p>@lang('Open Tickets')</p>
                    </div>
                    <div class="icon"><i class="fa fa-folder-open"></i></div>
                </div>
            </a>
        </div>
        <div>
            <a class="dashboard-card-link" href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'tasksIndex']) }}?status=completed">
                <div class="small-box project-dashboard-card">
                    <div class="inner">
                        <h3>{{ $completed_tasks ?? 0 }}</h3>
                        <p>@lang('Completed Tasks')</p>
                    </div>
                    <div class="icon"><i class="fa fa-check-circle"></i></div>
                </div>
            </a>
        </div>
        <div>
            <a class="dashboard-card-link" href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'tasksIndex']) }}?status=incompleted">
                <div class="small-box project-dashboard-card">
                    <div class="inner">
                        <h3>{{ $incompleted_tasks ?? 0 }}</h3>
                        <p>@lang('Incomplete Tasks')</p>
                    </div>
                    <div class="icon"><i class="fa fa-times-circle"></i></div>
                </div>
            </a>
        </div>
        <div>
            <a class="dashboard-card-link" href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'index']) }}">
                <div class="small-box project-dashboard-card">
                    <div class="inner">
                        <h3>{{ $total_projects ?? 0 }}</h3>
                        <p>@lang('All Projects')</p>
                    </div>
                    <div class="icon"><i class="fa fa-folder-open"></i></div>
                </div>
            </a>
        </div>
        <div>
            <a class="dashboard-card-link" href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'index']) }}?status={{ urlencode('In Progress') }}">
                <div class="small-box project-dashboard-card">
                    <div class="inner">
                        <h3>{{ $in_progress_projects ?? 0 }}</h3>
                        <p>@lang('In Progress')</p>
                    </div>
                    <div class="icon"><i class="fa fa-spinner"></i></div>
                </div>
            </a>
        </div>
        <div>
            <a class="dashboard-card-link" href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'index']) }}?status=Incomplete">
                <div class="small-box project-dashboard-card">
                    <div class="inner">
                        <h3>{{ $incomplete_projects ?? 0 }}</h3>
                        <p>@lang('Incomplete Projects')</p>
                    </div>
                    <div class="icon"><i class="fa fa-times-circle"></i></div>
                </div>
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12 dashboard-widget" data-widget-key="top_ticket_overview">
            <div class="dashboard-widget-shell">
            <button type="button" class="dashboard-widget-close" title="@lang('Close')" data-widget-close="top_ticket_overview">&times;</button>
            @component('components.widget', ['class' => 'box-primary', 'title' => ($is_admin_ticket_chart_scope ? __('All Tickets Overview') : __('My Tickets Overview'))])
                <div class="row">
                    <div class="col-md-6">
                        <div class="dashboard-chart-wrap" style="height: 260px; max-height: 260px;">
                            <canvas id="myTicketChart" style="height: 260px !important; max-height: 260px !important;"></canvas>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="ticket-overview-list">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>@lang('Ticket')</th>
                                        <th>@lang('Project')</th>
                                        <th>@lang('Status')</th>
                                        <th>@lang('Created by')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse(($ticket_chart_list ?? collect()) as $ticket_row)
                                        @php
                                            $raw_ticket_status = $ticket_row->status ?? 'open';
                                            $ticket_status = in_array($raw_ticket_status, ['closed', 'in_review'], true) ? $raw_ticket_status : 'open';
                                            $status_class = $ticket_status === 'closed' ? 'label-ticket-closed' : ($ticket_status === 'in_review' ? 'label-ticket-in-review' : 'label-ticket-open');
                                            $status_label = $ticket_status === 'closed' ? __('Closed') : ($ticket_status === 'in_review' ? __('In Review') : __('Open'));
                                            $task_id = optional($ticket_row->task)->id;
                                            $task_view_url = $task_id ? action([\App\Http\Controllers\ProjectChecklistController::class, 'showTaskView'], [$task_id]).'#ticket' : null;
                                        @endphp
                                        <tr class="{{ $task_view_url ? 'clickable-ticket-row' : '' }}" @if($task_view_url) onclick="window.location='{{ $task_view_url }}'" @endif>
                                            <td>{{ \Illuminate\Support\Str::limit($ticket_row->title ?? '-', 35) }}</td>
                                            <td>{{ optional(optional($ticket_row->task)->project)->project_name ?? '-' }}</td>
                                            <td><span class="label {{ $status_class }}">{{ $status_label }}</span></td>
                                            <td>{{ optional($ticket_row->createdBy)->user_full_name ?? '-' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">@lang('No tickets found')</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="chart-quick-filters">
                    <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'ticketsIndex']) }}?status=open">@lang('Open')</a>
                    <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'ticketsIndex']) }}?status=closed">@lang('Closed')</a>
                    @if(! $is_admin_ticket_chart_scope)
                        <span class="text-muted">| @lang('Scope'): @lang('Created by me / assigned to me')</span>
                    @endif
                </div>
            @endcomponent
            </div>
        </div>
    </div>

    <!-- All Projects of the Logged-In Person -->
    <div class="row">
        <div class="col-md-12 dashboard-widget" data-widget-key="my_all_projects">
            <div class="dashboard-widget-shell">
            <button type="button" class="dashboard-widget-close" title="@lang('Close')" data-widget-close="my_all_projects">&times;</button>
            @component('components.widget', ['class' => 'box-primary', 'title' => __('My Projects') . ' (' . ($my_projects_count ?? 0) . ')'])
                <div class="dashboard-scroll">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>@lang('Project')</th>
                                <th>@lang('Priority')</th>
                                <th>@lang('Status')</th>
                                <th>@lang('Tasks Progress')</th>
                                <th>@lang('Project Lead')</th>
                                <th>@lang('End Date')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($my_projects ?? collect()) as $proj)
                                @php
                                    $pStatus = $proj->calculateStatusFromTasks();
                                    $statusText = $pStatus['old_status'] ?? ($proj->manual_status ?: 'In Progress');
                                    $statusBadge = $statusText === 'Complete'
                                        ? 'label-success'
                                        : ($statusText === 'In Progress' ? 'label-info' : 'label-warning');
                                    $pTotal = $proj->tasks ? $proj->tasks->count() : 0;
                                    $pDone = $proj->tasks ? $proj->tasks->where('status', 1)->count() : 0;
                                    $pPct = $pTotal > 0 ? round(($pDone / $pTotal) * 100) : 0;
                                @endphp
                                <tr>
                                    <td>
                                        <a href="{{ url('/project-checklists/' . $proj->id) }}" style="font-weight:600;">
                                            {{ $proj->project_name }}
                                        </a>
                                    </td>
                                    <td>{!! \App\ProjectChecklist::renderPriorityBadge($proj->priority ?? 'medium') !!}</td>
                                    <td><span class="label {{ $statusBadge }}">{{ $statusText }}</span></td>
                                    <td>{{ $pDone }} / {{ $pTotal }} ({{ $pPct }}%)</td>
                                    <td>{{ optional($proj->projectLead)->user_full_name ?? '-' }}</td>
                                    <td>{{ ! empty($proj->end_date) ? display_format_date($proj->end_date) : '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted">@lang('No projects assigned to you yet')</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endcomponent
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 dashboard-widget" data-widget-key="my_due_today_items">
            <div class="dashboard-widget-shell">
            <button type="button" class="dashboard-widget-close" title="@lang('Close')" data-widget-close="my_due_today_items">&times;</button>
            @component('components.widget', ['class' => 'box-primary dashboard-list-widget', 'title' => __('My Work Items Due Today')])
                <div class="dashboard-scroll">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>@lang('Type')</th>
                                <th>@lang('Title')</th>
                                <th>@lang('Project')</th>
                                <th>@lang('Due')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($my_due_today_items ?? collect()) as $item)
                                @php
                                    $item_task_url = ! empty($item['task_id']) ? action([\App\Http\Controllers\ProjectChecklistController::class, 'showTaskView'], [$item['task_id']]) : null;
                                    $item_type = ($item['type'] ?? 'task') === 'ticket' ? __('Ticket') : __('Task');
                                    $item_type_class = ($item['type'] ?? 'task') === 'ticket' ? 'label-ticket-open' : 'label-info';
                                    $due_text = ! empty($item['due_at']) ? display_format_datetime($item['due_at']) : '-';
                                @endphp
                                <tr>
                                    <td><span class="label {{ $item_type_class }}">{{ $item_type }}</span></td>
                                    <td>
                                        @if($item_task_url)
                                            <a href="{{ $item_task_url }}{{ ($item['type'] ?? 'task') === 'ticket' ? '#ticket' : '' }}">{{ \Illuminate\Support\Str::limit($item['title'] ?? '-', 45) }}</a>
                                        @else
                                            {{ \Illuminate\Support\Str::limit($item['title'] ?? '-', 45) }}
                                        @endif
                                    </td>
                                    <td>{{ $item['project'] ?? '-' }}</td>
                                    <td>{{ $due_text }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted">@lang('No due items for today')</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endcomponent
            </div>
        </div>
        <div class="col-md-6 dashboard-widget" data-widget-key="my_incomplete_tasks">
            <div class="dashboard-widget-shell">
            <button type="button" class="dashboard-widget-close" title="@lang('Close')" data-widget-close="my_incomplete_tasks">&times;</button>
            @component('components.widget', ['class' => 'box-primary dashboard-list-widget', 'title' => __('My Incomplete Tasks')])
                <div class="dashboard-scroll">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>@lang('Task')</th>
                                <th>@lang('Project')</th>
                                <th>@lang('Due date')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($my_incomplete_tasks ?? collect()) as $row)
                                <tr>
                                    <td><a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'showTaskView'], [$row->id]) }}">{{ \Illuminate\Support\Str::limit($row->task_name ?? '-', 45) }}</a></td>
                                    <td>{{ optional($row->project)->project_name ?? '-' }}</td>
                                    <td>{{ ! empty($row->end_date) ? display_format_date($row->end_date) : '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted">@lang('No incomplete tasks found')</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endcomponent
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 dashboard-widget" data-widget-key="today_tasks">
            <div class="dashboard-widget-shell">
            <button type="button" class="dashboard-widget-close" title="@lang('Close')" data-widget-close="today_tasks">&times;</button>
            @component('components.widget', ['class' => 'box-primary dashboard-list-widget', 'title' => __('Today Tasks')])
                <div class="dashboard-scroll">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>@lang('Task')</th>
                                <th>@lang('Project')</th>
                                <th>@lang('Assigned to')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($today_tasks ?? collect()) as $row)
                                <tr>
                                    <td><a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'showTaskView'], [$row->id]) }}">{{ \Illuminate\Support\Str::limit($row->task_name ?? '-', 45) }}</a></td>
                                    <td>{{ optional($row->project)->project_name ?? '-' }}</td>
                                    <td>{{ optional($row->assignedUser)->user_full_name ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted">@lang('No tasks for today')</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endcomponent
            </div>
        </div>
        <div class="col-md-6 dashboard-widget" data-widget-key="my_overdue_items">
            <div class="dashboard-widget-shell">
            <button type="button" class="dashboard-widget-close" title="@lang('Close')" data-widget-close="my_overdue_items">&times;</button>
            @component('components.widget', ['class' => 'box-primary dashboard-list-widget', 'title' => __('My Overdue Work (Tasks + Tickets)')])
                <div class="dashboard-scroll">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>@lang('Type')</th>
                                <th>@lang('Title')</th>
                                <th>@lang('Project')</th>
                                <th>@lang('Overdue since')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($my_overdue_items ?? collect()) as $item)
                                @php
                                    $item_task_url = ! empty($item['task_id']) ? action([\App\Http\Controllers\ProjectChecklistController::class, 'showTaskView'], [$item['task_id']]) : null;
                                    $item_type = ($item['type'] ?? 'task') === 'ticket' ? __('Ticket') : __('Task');
                                    $item_type_class = ($item['type'] ?? 'task') === 'ticket' ? 'label-ticket-open' : 'label-danger';
                                    $due_text = ! empty($item['due_at']) ? display_format_datetime($item['due_at']) : '-';
                                @endphp
                                <tr>
                                    <td><span class="label {{ $item_type_class }}">{{ $item_type }}</span></td>
                                    <td>
                                        @if($item_task_url)
                                            <a href="{{ $item_task_url }}{{ ($item['type'] ?? 'task') === 'ticket' ? '#ticket' : '' }}">{{ \Illuminate\Support\Str::limit($item['title'] ?? '-', 45) }}</a>
                                        @else
                                            {{ \Illuminate\Support\Str::limit($item['title'] ?? '-', 45) }}
                                        @endif
                                    </td>
                                    <td>{{ $item['project'] ?? '-' }}</td>
                                    <td>{{ $due_text }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted">@lang('No overdue work items')</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endcomponent
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 dashboard-widget" data-widget-key="team_member_tickets">
            <div class="dashboard-widget-shell">
            <button type="button" class="dashboard-widget-close" title="@lang('Close')" data-widget-close="team_member_tickets">&times;</button>
            @component('components.widget', ['class' => 'box-primary dashboard-list-widget', 'title' => __('Tickets for My Team Members')])
                <div class="dashboard-scroll">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>@lang('Ticket')</th>
                                <th>@lang('Project')</th>
                                <th>@lang('Status')</th>
                                <th>@lang('Assigned to')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($tickets_for_team_members ?? collect()) as $ticket_row)
                                @php
                                    $raw_ticket_status = $ticket_row->status ?? 'open';
                                    $ticket_status = in_array($raw_ticket_status, ['closed', 'in_review'], true) ? $raw_ticket_status : 'open';
                                    $status_class = $ticket_status === 'closed' ? 'label-ticket-closed' : ($ticket_status === 'in_review' ? 'label-ticket-in-review' : 'label-ticket-open');
                                    $status_label = $ticket_status === 'closed' ? __('Closed') : ($ticket_status === 'in_review' ? __('In Review') : __('Open'));
                                    $task_id = optional($ticket_row->task)->id;
                                    $task_view_url = $task_id ? action([\App\Http\Controllers\ProjectChecklistController::class, 'showTaskView'], [$task_id]).'#ticket' : null;
                                @endphp
                                <tr class="{{ $task_view_url ? 'clickable-ticket-row' : '' }}" @if($task_view_url) onclick="window.location='{{ $task_view_url }}'" @endif>
                                    <td>{{ \Illuminate\Support\Str::limit($ticket_row->title ?? '-', 45) }}</td>
                                    <td>{{ optional(optional($ticket_row->task)->project)->project_name ?? '-' }}</td>
                                    <td><span class="label {{ $status_class }}">{{ $status_label }}</span></td>
                                    <td>{{ optional($ticket_row->assignedTo)->user_full_name ?? optional($ticket_row->createdBy)->user_full_name ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted">@lang('No team member tickets found')</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endcomponent
            </div>
        </div>
        <div class="col-md-6 dashboard-widget" data-widget-key="tickets_due_today">
            <div class="dashboard-widget-shell">
            <button type="button" class="dashboard-widget-close" title="@lang('Close')" data-widget-close="tickets_due_today">&times;</button>
            @component('components.widget', ['class' => 'box-primary dashboard-list-widget', 'title' => __('Tickets Due Today')])
                <div class="dashboard-scroll">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>@lang('Ticket')</th>
                                <th>@lang('Project')</th>
                                <th>@lang('Status')</th>
                                <th>@lang('Issue at')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($tickets_due_today ?? collect()) as $ticket_row)
                                @php
                                    $raw_ticket_status = $ticket_row->status ?? 'open';
                                    $ticket_status = in_array($raw_ticket_status, ['closed', 'in_review'], true) ? $raw_ticket_status : 'open';
                                    $status_class = $ticket_status === 'closed' ? 'label-ticket-closed' : ($ticket_status === 'in_review' ? 'label-ticket-in-review' : 'label-ticket-open');
                                    $status_label = $ticket_status === 'closed' ? __('Closed') : ($ticket_status === 'in_review' ? __('In Review') : __('Open'));
                                    $task_id = optional($ticket_row->task)->id;
                                    $task_view_url = $task_id ? action([\App\Http\Controllers\ProjectChecklistController::class, 'showTaskView'], [$task_id]).'#ticket' : null;
                                @endphp
                                <tr class="{{ $task_view_url ? 'clickable-ticket-row' : '' }}" @if($task_view_url) onclick="window.location='{{ $task_view_url }}'" @endif>
                                    <td>{{ \Illuminate\Support\Str::limit($ticket_row->title ?? '-', 45) }}</td>
                                    <td>{{ optional(optional($ticket_row->task)->project)->project_name ?? '-' }}</td>
                                    <td><span class="label {{ $status_class }}">{{ $status_label }}</span></td>
                                    <td>{{ ! empty($ticket_row->issue_at) ? display_format_datetime($ticket_row->issue_at) : '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted">@lang('No tickets due today')</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endcomponent
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 dashboard-widget" data-widget-key="projects_by_owners">
            <div class="dashboard-widget-shell">
            <button type="button" class="dashboard-widget-close" title="@lang('Close')" data-widget-close="projects_by_owners">&times;</button>
            @component('components.widget', ['class' => 'box-primary', 'title' => __('Projects by Owners')])
                <div class="dashboard-chart-wrap" style="height: 300px; max-height: 300px;">
                    <canvas id="projectsByOwnersChart" style="height: 300px !important; max-height: 300px !important;"></canvas>
                </div>
            @endcomponent
            </div>
        </div>
        <div class="col-md-6 dashboard-widget" data-widget-key="tasks_for_team_members">
            <div class="dashboard-widget-shell">
            <button type="button" class="dashboard-widget-close" title="@lang('Close')" data-widget-close="tasks_for_team_members">&times;</button>
            @component('components.widget', ['class' => 'box-primary dashboard-list-widget', 'title' => __('Tasks for My Team Members')])
                <div class="dashboard-scroll">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>@lang('Task')</th>
                                <th>@lang('Project')</th>
                                <th>@lang('Owner')</th>
                                <th>@lang('Due date')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($tasks_for_team_members ?? collect()) as $row)
                                @php
                                    $task_owner = optional($row->assignedUser)->user_full_name ?? '-';
                                    $is_done = (int) ($row->status ?? 0) === 1;
                                @endphp
                                <tr>
                                    <td>
                                        <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'showTaskView'], [$row->id]) }}">
                                            {{ \Illuminate\Support\Str::limit($row->task_name ?? '-', 45) }}
                                        </a>
                                        @if($is_done)
                                            <span class="label label-success" style="margin-left: 6px;">@lang('Done')</span>
                                        @endif
                                    </td>
                                    <td>{{ optional($row->project)->project_name ?? '-' }}</td>
                                    <td>{{ $task_owner }}</td>
                                    <td>{{ ! empty($row->end_date) ? display_format_date($row->end_date) : '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted">@lang('No team tasks found')</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endcomponent
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 dashboard-widget" data-widget-key="avg_task_completion_time">
            <div class="dashboard-widget-shell">
            <button type="button" class="dashboard-widget-close" title="@lang('Close')" data-widget-close="avg_task_completion_time">&times;</button>
            @component('components.widget', ['class' => 'box-primary', 'title' => __('Average Task Completion Time')])
                <div class="dashboard-chart-wrap" style="height: 300px; max-height: 300px;">
                    <canvas id="avgTaskCompletionTimeChart" style="height: 300px !important; max-height: 300px !important;"></canvas>
                </div>
            @endcomponent
            </div>
        </div>
        <div class="col-md-6 dashboard-widget" data-widget-key="time_log_approval_status">
            <div class="dashboard-widget-shell">
            <button type="button" class="dashboard-widget-close" title="@lang('Close')" data-widget-close="time_log_approval_status">&times;</button>
            @component('components.widget', ['class' => 'box-primary', 'title' => __('Time Log Approval Status')])
                <div class="dashboard-chart-wrap" style="height: 300px; max-height: 300px;">
                    <canvas id="timeLogApprovalChart" style="height: 300px !important; max-height: 300px !important;"></canvas>
                </div>
            @endcomponent
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 dashboard-widget" data-widget-key="project_timeline_summary">
            <div class="dashboard-widget-shell">
            <button type="button" class="dashboard-widget-close" title="@lang('Close')" data-widget-close="project_timeline_summary">&times;</button>
            @component('components.widget', ['class' => 'box-primary', 'title' => __('Project Timeline Summary')])
                <div class="dashboard-chart-wrap" style="height: 300px; max-height: 300px;">
                    <canvas id="projectTimelineSummaryChart" style="height: 300px !important; max-height: 300px !important;"></canvas>
                </div>
            @endcomponent
            </div>
        </div>
        <div class="col-md-6 dashboard-widget" data-widget-key="project_tags_cloud">
            <div class="dashboard-widget-shell">
            <button type="button" class="dashboard-widget-close" title="@lang('Close')" data-widget-close="project_tags_cloud">&times;</button>
            @component('components.widget', ['class' => 'box-primary', 'title' => __('Project Tags Cloud')])
                <div class="tags-cloud-wrap">
                    <canvas id="projectTagsCloudCanvas" width="800" height="300"></canvas>
                </div>
            @endcomponent
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 dashboard-widget" data-widget-key="avg_age_by_assignee">
            <div class="dashboard-widget-shell">
            <button type="button" class="dashboard-widget-close" title="@lang('Close')" data-widget-close="avg_age_by_assignee">&times;</button>
            @component('components.widget', ['class' => 'box-primary', 'title' => __('Average Age (since created) by Assignee')])
                <div class="dashboard-chart-wrap" style="height: 300px; max-height: 300px;">
                    <canvas id="avgAgeByAssigneeChart" style="height: 300px !important; max-height: 300px !important;"></canvas>
                </div>
            @endcomponent
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4 dashboard-widget" data-widget-key="project_status_chart">
            <div class="dashboard-widget-shell">
                <button type="button" class="dashboard-widget-close" title="@lang('Close')" data-widget-close="project_status_chart">&times;</button>
                @component('components.widget', ['class' => 'box-primary', 'title' => __('Project Status Distribution')])
                    <div class="dashboard-chart-wrap">
                        <canvas id="projectStatusChart"></canvas>
                    </div>
                    <div class="chart-quick-filters">
                        <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'index']) }}?status=Complete">@lang('Complete')</a>
                        <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'index']) }}?status=In%20Progress">@lang('In Progress')</a>
                        <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'index']) }}?status=Incomplete">@lang('Incomplete')</a>
                    </div>
                @endcomponent
            </div>
        </div>
        <div class="col-md-4 dashboard-widget" data-widget-key="task_status_chart">
            <div class="dashboard-widget-shell">
                <button type="button" class="dashboard-widget-close" title="@lang('Close')" data-widget-close="task_status_chart">&times;</button>
                @component('components.widget', ['class' => 'box-primary', 'title' => __('Task Status Distribution')])
                    <div class="dashboard-chart-wrap">
                        <canvas id="taskStatusChart"></canvas>
                    </div>
                    <div class="chart-quick-filters">
                        <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'tasksIndex']) }}?status=completed">@lang('Completed')</a>
                        <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'tasksIndex']) }}?status=in_progress">@lang('In Progress')</a>
                        <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'tasksIndex']) }}?status=incompleted">@lang('Incomplete')</a>
                    </div>
                @endcomponent
            </div>
        </div>
        <div class="col-md-4 dashboard-widget" data-widget-key="ticket_status_chart">
            <div class="dashboard-widget-shell">
                <button type="button" class="dashboard-widget-close" title="@lang('Close')" data-widget-close="ticket_status_chart">&times;</button>
                @component('components.widget', ['class' => 'box-primary', 'title' => __('Ticket Status Distribution')])
                    <div class="dashboard-chart-wrap">
                        <canvas id="ticketStatusChart"></canvas>
                    </div>
                    <div class="chart-quick-filters">
                        <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'ticketsIndex']) }}?status=open">@lang('Open')</a>
                        <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'ticketsIndex']) }}?status=closed">@lang('Closed')</a>
                    </div>
                @endcomponent
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-6 dashboard-widget" data-widget-key="created_completed_chart">
            <div class="dashboard-widget-shell">
                <button type="button" class="dashboard-widget-close" title="@lang('Close')" data-widget-close="created_completed_chart">&times;</button>
                @component('components.widget', ['class' => 'box-primary', 'title' => __('Created Vs Completed Task')])
                    <div class="dashboard-chart-wrap">
                        <canvas id="createdVsCompletedTaskChart"></canvas>
                    </div>
                    <div class="chart-quick-filters">
                        <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'tasksIndex']) }}">@lang('All Tasks')</a>
                    </div>
                @endcomponent
            </div>
        </div>
        <div class="col-md-6 dashboard-widget" data-widget-key="weekly_digest_chart">
            <div class="dashboard-widget-shell">
                <button type="button" class="dashboard-widget-close" title="@lang('Close')" data-widget-close="weekly_digest_chart">&times;</button>
                @component('components.widget', ['class' => 'box-primary', 'title' => __('Weekly Digest') . ' (' . ($week_label ?? '') . ')'])
                    <div class="dashboard-chart-wrap">
                        <canvas id="weeklyDigestChart"></canvas>
                    </div>
                    <div class="chart-quick-filters">
                        <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'index']) }}">@lang('Projects')</a>
                        <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'tasksIndex']) }}">@lang('Tasks')</a>
                        <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'ticketsIndex']) }}">@lang('Tickets')</a>
                    </div>
                @endcomponent
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 dashboard-widget" data-widget-key="overdue_list">
            <div class="dashboard-widget-shell">
                <button type="button" class="dashboard-widget-close" title="@lang('Close')" data-widget-close="overdue_list">&times;</button>
                @component('components.widget', ['class' => 'box-primary dashboard-list-widget', 'title' => __('Overdue Work Items')])
                    <div class="dashboard-scroll">
                        <table class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th>@lang('Task')</th>
                                    <th>@lang('Project')</th>
                                    <th>@lang('Delay')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse(($overdue_tasks ?? collect()) as $otask)
                                    @php
                                        $lateDays = \Carbon\Carbon::parse($otask->end_date)->diffInDays(\Carbon\Carbon::today());
                                    @endphp
                                    <tr>
                                        <td>{{ $otask->task_name }}</td>
                                        <td>{{ optional($otask->project)->project_name }}</td>
                                        <td class="count-danger">@lang('late by') {{ $lateDays }} @lang('days')</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted">@lang('No overdue task found')</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @endcomponent
            </div>
        </div>

        <div class="col-md-6 dashboard-widget" data-widget-key="team_status">
            <div class="dashboard-widget-shell">
                <button type="button" class="dashboard-widget-close" title="@lang('Close')" data-widget-close="team_status">&times;</button>
                @component('components.widget', ['class' => 'box-primary dashboard-list-widget', 'title' => __('Team Status')])
                    <div class="dashboard-scroll">
                        <table class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th>@lang('Users')</th>
                                    <th>@lang('Tasks')<br><small>@lang('Overdue') / @lang("Today's") / @lang('All Open')</small></th>
                                    <th>@lang('Tickets')<br><small>@lang('Overdue') / @lang("Today's") / @lang('All Open')</small></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse(($team_status_rows ?? collect()) as $row)
                                    @php
                                        $u = $row['user'];
                                        $fullName = $u->user_full_name ?? trim(($u->surname ?? '') . ' ' . ($u->first_name ?? '') . ' ' . ($u->last_name ?? ''));
                                        $initials = strtoupper(substr(trim(($u->first_name ?? 'U')), 0, 1) . substr(trim(($u->last_name ?? '')), 0, 1));
                                    @endphp
                                    <tr>
                                        <td>
                                            <span class="status-user-pill">{{ $initials ?: 'U' }}</span>
                                            {{ $fullName ?: __('Unknown User') }}
                                        </td>
                                        <td>
                                            <span class="count-danger">{{ $row['task_overdue'] }}</span> /
                                            {{ $row['task_today'] }} /
                                            {{ $row['task_open'] }}
                                        </td>
                                        <td>
                                            <span class="count-danger">{{ $row['ticket_overdue'] }}</span> /
                                            {{ $row['ticket_today'] }} /
                                            {{ $row['ticket_open'] }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted">@lang('No team status data found')</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @endcomponent
            </div>
        </div>
    </div>
</section>

<div class="modal fade widget-modal" id="widget_shortcut_modal" tabindex="-1" role="dialog" aria-labelledby="widgetShortcutModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('Close')"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="widgetShortcutModalLabel"><i class="fa fa-th-large"></i> @lang('Widget Shortcuts')</h4>
            </div>
            <div class="modal-body">
                <div style="margin-bottom: 12px;">
                    <button type="button" class="btn btn-primary btn-sm widget-show-all">
                        <i class="fa fa-eye"></i> @lang('Show All Widgets')
                    </button>
                </div>
                <div class="widget-category">
                    <h5 class="widget-category-title"><i class="fa fa-ticket"></i> @lang('Tickets')</h5>
                    <div class="widget-grid">
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="top_ticket_overview"><i class="fa fa-ticket"></i> @lang('Tickets Overview')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="ticket_status_chart"><i class="fa fa-pie-chart"></i> @lang('Ticket Status Distribution')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="team_member_tickets"><i class="fa fa-users"></i> @lang('Tickets for My Team Members')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="tickets_due_today"><i class="fa fa-calendar-check-o"></i> @lang('Tickets Due Today')</a>
                    </div>
                </div>
                <div class="widget-category">
                    <h5 class="widget-category-title"><i class="fa fa-tasks"></i> @lang('Tasks')</h5>
                    <div class="widget-grid">
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="my_due_today_items"><i class="fa fa-clock-o"></i> @lang('My Work Items Due Today')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="my_incomplete_tasks"><i class="fa fa-tasks"></i> @lang('My Incomplete Tasks')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="today_tasks"><i class="fa fa-calendar"></i> @lang('Today Tasks')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="my_overdue_items"><i class="fa fa-exclamation-triangle"></i> @lang('My Overdue Work')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="tasks_for_team_members"><i class="fa fa-list"></i> @lang('Tasks for My Team Members')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="task_status_chart"><i class="fa fa-pie-chart"></i> @lang('Task Status Distribution')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="created_completed_chart"><i class="fa fa-line-chart"></i> @lang('Created Vs Completed Task')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="overdue_list"><i class="fa fa-table"></i> @lang('Overdue Work Items')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="team_status"><i class="fa fa-users"></i> @lang('Team Status')</a>
                    </div>
                </div>
                <div class="widget-category">
                    <h5 class="widget-category-title"><i class="fa fa-folder-open"></i> @lang('Projects')</h5>
                    <div class="widget-grid">
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="project_status_chart"><i class="fa fa-pie-chart"></i> @lang('Project Status Distribution')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="projects_by_owners"><i class="fa fa-bar-chart"></i> @lang('Projects by Owners')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="project_timeline_summary"><i class="fa fa-area-chart"></i> @lang('Project Timeline Summary')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="project_tags_cloud"><i class="fa fa-cloud"></i> @lang('Project Tags Cloud')</a>
                    </div>
                </div>
                <div class="widget-category">
                    <h5 class="widget-category-title"><i class="fa fa-line-chart"></i> @lang('Analytics')</h5>
                    <div class="widget-grid">
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="weekly_digest_chart"><i class="fa fa-bar-chart"></i> @lang('Weekly Digest')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="avg_task_completion_time"><i class="fa fa-line-chart"></i> @lang('Average Task Completion Time')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="time_log_approval_status"><i class="fa fa-pie-chart"></i> @lang('Time Log Approval Status')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="avg_age_by_assignee"><i class="fa fa-bar-chart"></i> @lang('Average Age by Assignee')</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('javascript')
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/wordcloud@1.2.3/src/wordcloud2.js"></script>
<script type="text/javascript">
    $(document).ready(function () {
        var dashboardHiddenWidgets = @json($dashboard_hidden_widgets ?? []);
        var widgetSaveUrl = "{{ route('project-checklists.dashboard.widgets') }}";
        var widgetSaveXhr = null;
        var validWidgetKeys = [
            'project_status_chart',
            'task_status_chart',
            'ticket_status_chart',
            'created_completed_chart',
            'weekly_digest_chart',
            'overdue_list',
            'team_status',
            'top_ticket_overview',
            'my_due_today_items',
            'my_incomplete_tasks',
            'today_tasks',
            'my_overdue_items',
            'team_member_tickets',
            'tickets_due_today',
            'projects_by_owners',
            'tasks_for_team_members',
            'avg_task_completion_time',
            'time_log_approval_status',
            'project_timeline_summary',
            'project_tags_cloud',
            'avg_age_by_assignee'
        ];
        function getHiddenWidgets() {
            try {
                return Array.isArray(dashboardHiddenWidgets) ? dashboardHiddenWidgets : [];
            } catch (e) {
                return [];
            }
        }
        function setHiddenWidgets(keys) {
            dashboardHiddenWidgets = (Array.isArray(keys) ? keys : []).filter(function (key) {
                return validWidgetKeys.indexOf(key) !== -1;
            });
            if (widgetSaveXhr && widgetSaveXhr.readyState !== 4) {
                widgetSaveXhr.abort();
            }
            widgetSaveXhr = $.ajax({
                url: widgetSaveUrl,
                method: 'POST',
                dataType: 'json',
                data: {
                    hidden_widgets: dashboardHiddenWidgets,
                    _token: $('meta[name="csrf-token"]').attr('content')
                }
            });
        }
        function hideWidget(key) {
            var hidden = getHiddenWidgets();
            if (hidden.indexOf(key) === -1) {
                hidden.push(key);
                setHiddenWidgets(hidden);
            }
            $('.dashboard-widget[data-widget-key="' + key + '"]').hide();
        }
        function showWidget(key) {
            var hidden = getHiddenWidgets().filter(function (item) {
                return item !== key;
            });
            setHiddenWidgets(hidden);
            $('.dashboard-widget[data-widget-key="' + key + '"]').show();
        }
        function applyHiddenWidgets() {
            var hidden = getHiddenWidgets();
            $('.dashboard-widget').show();
            hidden.forEach(function (key) {
                $('.dashboard-widget[data-widget-key="' + key + '"]').hide();
            });
        }
        applyHiddenWidgets();

        $(document).on('click', '[data-widget-close]', function (e) {
            e.preventDefault();
            var key = $(this).data('widget-close');
            hideWidget(key);
        });
        $(document).on('click', '.widget-shortcut', function (e) {
            e.preventDefault();
            var key = $(this).data('widget-key');
            showWidget(key);
            $('#widget_shortcut_modal').modal('hide');
        });
        $(document).on('click', '.widget-show-all', function (e) {
            e.preventDefault();
            setHiddenWidgets([]);
            $('.dashboard-widget').show();
            $('#widget_shortcut_modal').modal('hide');
        });

        var commonOptions = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' }
            }
        };
        var projectIndexUrl = '{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'index']) }}';
        var tasksIndexUrl = '{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'tasksIndex']) }}';
        var ticketsIndexUrl = '{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'ticketsIndex']) }}';
        var dashboardUrl = '{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'dashboard']) }}';

        function openUrlWithParams(baseUrl, params) {
            var search = $.param(params || {});
            window.location.href = search ? (baseUrl + '?' + search) : baseUrl;
        }

        var myTicketCtx = document.getElementById('myTicketChart').getContext('2d');
        new Chart(myTicketCtx, {
            type: 'bar',
            data: {
                labels: ['@lang("Open")', '@lang("Closed")'],
                datasets: [{
                    label: '{{ $is_admin_ticket_chart_scope ? __("All tickets") : __("My tickets") }}',
                    data: [{{ $ticket_chart_open ?? 0 }}, {{ $ticket_chart_closed ?? 0 }}],
                    backgroundColor: ['#dd4b39', '#00a65a'],
                    borderWidth: 1,
                    maxBarThickness: 60,
                    barPercentage: 0.55,
                    categoryPercentage: 0.6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' },
                    title: {
                        display: true,
                        text: '{{ $is_admin_ticket_chart_scope ? __("All Tickets Status Chart") : __("My Ticket Status Chart") }} ({{ $ticket_chart_total ?? 0 }})'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    }
                },
                onClick: function(evt, elements) {
                    if (!elements || !elements.length) {
                        return;
                    }
                    var idx = elements[0].index;
                    var status = idx === 0 ? 'open' : 'closed';
                    var params = { status: status };
                    @if(empty($is_admin_ticket_chart_scope))
                    params.my_tickets = 1;
                    @endif
                    openUrlWithParams(ticketsIndexUrl, params);
                }
            }
        });

        var projectsByOwnersCtx = document.getElementById('projectsByOwnersChart').getContext('2d');
        new Chart(projectsByOwnersCtx, {
            type: 'bar',
            data: {
                labels: @json($projects_by_owner_labels ?? []),
                datasets: [{
                    label: '@lang("Count(Projects)")',
                    data: @json($projects_by_owner_counts ?? []),
                    backgroundColor: [
                        '#f4c542', '#f29f4b', '#ea7e36', '#dc6b78', '#d9534f',
                        '#b5cc9a', '#9cc27e', '#7fb069', '#6a994e', '#5e7d39'
                    ],
                    borderWidth: 1,
                    maxBarThickness: 45
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                        title: {
                            display: true,
                            text: '@lang("Count(Projects)")'
                        }
                    },
                    x: {
                        ticks: {
                            maxRotation: 0,
                            minRotation: 0
                        },
                        title: {
                            display: true,
                            text: '@lang("Owner")'
                        }
                    }
                },
                onClick: function(evt, elements) {
                    if (!elements || !elements.length) {
                        return;
                    }
                    var ownerIds = @json($projects_by_owner_ids ?? []);
                    var idx = elements[0].index;
                    if (typeof ownerIds[idx] !== 'undefined') {
                        openUrlWithParams(projectIndexUrl, { owner_id: ownerIds[idx] });
                    }
                }
            }
        });

        var avgAgeByAssigneeCtx = document.getElementById('avgAgeByAssigneeChart').getContext('2d');
        new Chart(avgAgeByAssigneeCtx, {
            type: 'bar',
            data: {
                labels: @json($avg_age_labels ?? []),
                datasets: [{
                    label: '@lang("Average Age (days)")',
                    data: @json($avg_age_values ?? []),
                    backgroundColor: '#9aa0a6',
                    borderWidth: 1,
                    maxBarThickness: 28
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    }
                },
                onClick: function(evt, elements) {
                    if (!elements || !elements.length) {
                        return;
                    }
                    var assigneeIds = @json($avg_age_user_ids ?? []);
                    var idx = elements[0].index;
                    if (typeof assigneeIds[idx] !== 'undefined') {
                        openUrlWithParams(tasksIndexUrl, { user_id: assigneeIds[idx] });
                    }
                }
            }
        });

        // Placeholder chart: Average Task Completion Time
        // TODO: Replace with real backend data when provided.
        var avgTaskCompletionTimeCtx = document.getElementById('avgTaskCompletionTimeChart').getContext('2d');
        new Chart(avgTaskCompletionTimeCtx, {
            type: 'bar',
            data: {
                labels: ['Nov 2025', 'Dec 2025', 'Jan 2026', 'Feb 2026', 'Mar 2026', 'Apr 2026'],
                datasets: [{
                    label: '@lang("Average Completion Days")',
                    data: [73.29, 55.85, 40.93, 19.49, 21.61, 7.37],
                    backgroundColor: ['#f4c542', '#f29f4b', '#ea7e36', '#dc6b78', '#d9534f', '#b83b5e'],
                    borderWidth: 1,
                    maxBarThickness: 45
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: { display: true, text: '@lang("Average(days taken)")' }
                    },
                    x: {
                        title: { display: true, text: '@lang("Created")' }
                    }
                },
                onClick: function() {
                    openUrlWithParams(tasksIndexUrl, { status: 'completed' });
                }
            }
        });

        // Placeholder chart: Time Log Approval Status
        // TODO: Replace with real backend data when provided.
        var timeLogApprovalCtx = document.getElementById('timeLogApprovalChart').getContext('2d');
        new Chart(timeLogApprovalCtx, {
            type: 'pie',
            data: {
                labels: ['@lang("Pending")', '@lang("Approved")'],
                datasets: [{
                    data: [1374.98, 924.25],
                    backgroundColor: ['#f4c542', '#f29f4b'],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                },
                onClick: function(evt, elements) {
                    if (!elements || !elements.length) {
                        return;
                    }
                    var idx = elements[0].index;
                    var status = idx === 0 ? 'pending' : 'approved';
                    openUrlWithParams(dashboardUrl, { timelog_status: status });
                }
            }
        });

        // Placeholder chart: Project Timeline Summary
        // TODO: Replace with real backend data when provided.
        var projectTimelineSummaryCtx = document.getElementById('projectTimelineSummaryChart').getContext('2d');
        new Chart(projectTimelineSummaryCtx, {
            type: 'line',
            data: {
                labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4', 'Week 5', 'Week 6'],
                datasets: [{
                    label: '@lang("Timeline Progress")',
                    data: [8, 12, 9, 15, 11, 18],
                    borderColor: '#3c8dbc',
                    backgroundColor: 'rgba(60, 141, 188, 0.15)',
                    pointBackgroundColor: '#3c8dbc',
                    pointBorderColor: '#3c8dbc',
                    tension: 0.3,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    }
                },
                onClick: function() {
                    window.location.href = projectIndexUrl;
                }
            }
        });

        var projectTagCloudWords = @json($project_tag_cloud_words ?? []);
        var cloudList = (projectTagCloudWords || []).map(function (row) {
            return [row.text, row.weight];
        });
        var cloudColorMap = {};
        var cloudTagIdMap = {};
        (projectTagCloudWords || []).forEach(function (row) {
            var key = (row.text || '').toString().trim().toLowerCase();
            cloudColorMap[key] = row.color || '#3c8dbc';
            cloudTagIdMap[key] = parseInt(row.id || 0, 10);
        });

        if (!cloudList.length) {
            cloudList = [['NO TAGS', 12]];
        }

        var maxWeight = Math.max.apply(null, cloudList.map(function(x) { return x[1]; })) || 1;
        var minWeight = Math.min.apply(null, cloudList.map(function(x) { return x[1]; })) || 1;
        var weightFactorFunc = function (weight) {
            if (maxWeight === minWeight) {
                return 24;
            }
            var minFontSize = 14;
            var maxFontSize = 36;
            return minFontSize + ((weight - minWeight) / (maxWeight - minWeight)) * (maxFontSize - minFontSize);
        };

        if (typeof WordCloud === 'undefined') {
            var container = document.querySelector('.tags-cloud-wrap');
            if (container) {
                renderSimpleTagCloud(container, cloudList, cloudColorMap, cloudTagIdMap);
            }
        } else {
            var el = document.getElementById('projectTagsCloudCanvas');
            WordCloud(el, {
                list: cloudList,
                gridSize: 8,
                weightFactor: weightFactorFunc,
                fontFamily: 'Arial, sans-serif',
                color: function (word) {
                    var key = (word || '').toString().trim().toLowerCase();
                    return cloudColorMap[key] || '#78909c';
                },
                backgroundColor: '#ffffff',
                rotateRatio: 0.1,
                minSize: 10,
                hover: function(item) {
                    if (el) {
                        el.style.cursor = item ? 'pointer' : 'default';
                    }
                },
                click: function(item) {
                    var tagText = (item && item[0]) ? item[0].toString().trim() : '';
                    if (!tagText || tagText === 'NO TAGS') {
                        return;
                    }
                    openUrlWithParams(projectIndexUrl, { tag: tagText });
                }
            });
        }

        function renderSimpleTagCloud(container, words, colorMap, idMap) {
            container.innerHTML = '';
            var $wrap = $('<div/>', {
                style: 'padding: 10px 6px; line-height: 2.2; text-align: center; width: 100%;'
            });
            words.forEach(function (item) {
                var text = (item && item[0]) ? item[0].toString() : '';
                var weight = (item && item[1]) ? parseInt(item[1], 10) : 1;
                if (!text) {
                    return;
                }
                var key = text.toLowerCase();
                var fontSize = Math.max(14, Math.min(36, 14 + (weight * 3)));
                var color = colorMap[key] || '#78909c';
                var $tag = $('<span/>', {
                    text: text.toUpperCase(),
                    style: 'display:inline-block; margin: 6px 10px; font-weight: 700; cursor: pointer; color: ' + color + '; font-size:' + fontSize + 'px;'
                });
                $tag.on('click', function () {
                    if (text === 'NO TAGS') {
                        return;
                    }
                    openUrlWithParams(projectIndexUrl, { tag: text });
                });
                $wrap.append($tag);
            });
            $(container).append($wrap);
        }

        var projectCtx = document.getElementById('projectStatusChart').getContext('2d');
        new Chart(projectCtx, {
            type: 'pie',
            data: {
                labels: ['@lang("Complete")', '@lang("In Progress")', '@lang("Incomplete")'],
                datasets: [{
                    data: [{{ $complete_projects }}, {{ $in_progress_projects }}, {{ $incomplete_projects }}],
                    backgroundColor: ['#28a745', '#ffc107', '#dc3545'],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: $.extend(true, {}, commonOptions, {
                onClick: function(evt, elements) {
                    if (!elements || !elements.length) {
                        return;
                    }
                    var idx = elements[0].index;
                    var statusMap = ['Complete', 'In Progress', 'Incomplete'];
                    openUrlWithParams(projectIndexUrl, { status: statusMap[idx] || '' });
                }
            })
        });

        var taskCtx = document.getElementById('taskStatusChart').getContext('2d');
        new Chart(taskCtx, {
            type: 'pie',
            data: {
                labels: ['@lang("Completed")', '@lang("In Progress")', '@lang("Incomplete")'],
                datasets: [{
                    data: [{{ $completed_tasks ?? 0 }}, {{ $in_progress_tasks ?? 0 }}, {{ $incompleted_tasks ?? 0 }}],
                    backgroundColor: ['#28a745', '#ffc107', '#dc3545'],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: $.extend(true, {}, commonOptions, {
                onClick: function(evt, elements) {
                    if (!elements || !elements.length) {
                        return;
                    }
                    var idx = elements[0].index;
                    var statusMap = ['completed', 'in_progress', 'incompleted'];
                    openUrlWithParams(tasksIndexUrl, { status: statusMap[idx] || '' });
                }
            })
        });

        var ticketCtx = document.getElementById('ticketStatusChart').getContext('2d');
        new Chart(ticketCtx, {
            type: 'pie',
            data: {
                labels: ['@lang("Open")', '@lang("Closed")'],
                datasets: [{
                    data: [{{ $open_tickets ?? 0 }}, {{ $closed_tickets ?? 0 }}],
                    backgroundColor: ['#dd4b39', '#00a65a'],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: $.extend(true, {}, commonOptions, {
                onClick: function(evt, elements) {
                    if (!elements || !elements.length) {
                        return;
                    }
                    var idx = elements[0].index;
                    var statusMap = ['open', 'closed'];
                    openUrlWithParams(ticketsIndexUrl, { status: statusMap[idx] || '' });
                }
            })
        });

        var taskTrendCtx = document.getElementById('createdVsCompletedTaskChart').getContext('2d');
        new Chart(taskTrendCtx, {
            type: 'line',
            data: {
                labels: @json($task_trend_labels ?? []),
                datasets: [
                    {
                        label: '@lang("Created")',
                        data: @json($task_created_trend ?? []),
                        borderColor: '#20c997',
                        backgroundColor: 'rgba(32, 201, 151, 0.15)',
                        pointBackgroundColor: '#20c997',
                        pointBorderColor: '#20c997',
                        tension: 0.25,
                        fill: false
                    },
                    {
                        label: '@lang("Completed")',
                        data: @json($task_completed_trend ?? []),
                        borderColor: '#dc3545',
                        backgroundColor: 'rgba(220, 53, 69, 0.15)',
                        pointBackgroundColor: '#dc3545',
                        pointBorderColor: '#dc3545',
                        tension: 0.25,
                        fill: false
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        },
                        title: {
                            display: true,
                            text: '@lang("Count(Task)")'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: '@lang("Month")'
                        }
                    }
                },
                onClick: function(evt, elements) {
                    if (!elements || !elements.length) {
                        return;
                    }
                    var idx = elements[0].index;
                    var dsIdx = elements[0].datasetIndex;
                    var clickedMonth = (@json($task_trend_labels ?? []))[idx] || '';
                    var status = dsIdx === 1 ? 'completed' : '';
                    openUrlWithParams(tasksIndexUrl, { month: clickedMonth, status: status });
                }
            }
        });

        var weeklyDigestCtx = document.getElementById('weeklyDigestChart').getContext('2d');
        new Chart(weeklyDigestCtx, {
            type: 'bar',
            data: {
                labels: ['@lang("Projects")', '@lang("Tasks")', '@lang("Tickets")'],
                datasets: [
                    {
                        label: '@lang("Created")',
                        data: [{{ $project_weekly_created ?? 0 }}, {{ $task_weekly_created ?? 0 }}, {{ $ticket_weekly_created ?? 0 }}],
                        backgroundColor: '#3b8bff'
                    },
                    {
                        label: '@lang("Completed")',
                        data: [{{ $project_weekly_completed ?? 0 }}, {{ $task_weekly_completed ?? 0 }}, {{ $ticket_weekly_completed ?? 0 }}],
                        backgroundColor: '#e74c3c'
                    },
                    {
                        label: '@lang("Still Open")',
                        data: [{{ $project_weekly_open ?? 0 }}, {{ $task_weekly_open ?? 0 }}, {{ $ticket_weekly_open ?? 0 }}],
                        backgroundColor: '#20c997'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'right' }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        },
                        title: {
                            display: true,
                            text: '@lang("Number of Items")'
                        }
                    }
                },
                onClick: function(evt, elements) {
                    if (!elements || !elements.length) {
                        return;
                    }
                    var idx = elements[0].index;      // Projects, Tasks, Tickets
                    var dsIdx = elements[0].datasetIndex; // Created, Completed, Still Open
                    if (idx === 0) {
                        // Projects
                        var projectStatus = dsIdx === 1 ? 'Complete' : 'Incomplete';
                        openUrlWithParams(projectIndexUrl, { status: projectStatus });
                        return;
                    }
                    if (idx === 1) {
                        // Tasks
                        var taskStatus = dsIdx === 1 ? 'completed' : 'incompleted';
                        openUrlWithParams(tasksIndexUrl, { status: taskStatus });
                        return;
                    }
                    // Tickets
                    var ticketStatus = dsIdx === 1 ? 'closed' : 'open';
                    openUrlWithParams(ticketsIndexUrl, { status: ticketStatus });
                }
            }
        });
    });
</script>
@endsection
