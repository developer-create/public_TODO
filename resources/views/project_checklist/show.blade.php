@extends('layouts.app')
@section('title', __('Project Details'))

@section('css')
<style>
    .widget-launch-btn {
        background: linear-gradient(135deg, #00a65a, #3c8dbc);
        color: #fff !important;
        border: none;
        border-radius: 18px;
        padding: 6px 14px;
        font-weight: 600;
    }
    .widget-launch-btn:hover {
        opacity: 0.92;
        color: #fff !important;
    }
    .add-task-action-btn {
        position: relative;
        overflow: hidden;
        padding: 10px 20px;
        border: 0;
        border-radius: 8px;
        background: linear-gradient(120deg, #009b55, #00c978, #009b55);
        background-size: 200% 100%;
        box-shadow: 0 3px 9px rgba(0, 140, 75, 0.3), 0 0 0 0 rgba(0, 201, 120, 0.34);
        color: #fff !important;
        font-size: 16px;
        font-weight: 700;
        animation: add-task-shimmer 4s ease-in-out infinite, add-task-glow 2.8s ease-out infinite;
        transition: transform 0.18s ease, box-shadow 0.18s ease, filter 0.18s ease;
    }
    .add-task-action-btn::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -70%;
        width: 42%;
        height: 200%;
        background: rgba(255, 255, 255, 0.22);
        transform: rotate(22deg);
        transition: left 0.45s ease;
        pointer-events: none;
    }
    .add-task-action-btn:hover::before {
        left: 135%;
    }
    .add-task-action-btn .fa-plus {
        animation: add-task-plus-pulse 1.8s ease-in-out infinite;
    }
    .add-task-action-btn:hover,
    .add-task-action-btn:focus {
        transform: translateY(-2px) scale(1.025);
        background-position: 100% 0;
        box-shadow: 0 7px 16px rgba(0, 140, 75, 0.4);
        filter: brightness(1.04);
        color: #fff !important;
    }
    .add-task-action-btn:active {
        transform: translateY(0) scale(0.98);
    }
    @keyframes add-task-shimmer {
        0%, 70%, 100% { background-position: 0 0; }
        35% { background-position: 100% 0; }
    }
    @keyframes add-task-glow {
        0%, 100% { box-shadow: 0 3px 9px rgba(0, 140, 75, 0.3), 0 0 0 0 rgba(0, 201, 120, 0.28); }
        55% { box-shadow: 0 3px 9px rgba(0, 140, 75, 0.3), 0 0 0 7px rgba(0, 201, 120, 0); }
    }
    @keyframes add-task-plus-pulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.18); }
    }
    @media (prefers-reduced-motion: reduce) {
        .add-task-action-btn,
        .add-task-action-btn .fa-plus {
            animation: none;
            transition: none;
        }
    }
    .dashboard-widget-close {
        position: absolute;
        top: 6px;
        right: 8px;
        border: none;
        background: transparent;
        font-size: 16px;
        color: #666;
        line-height: 1;
    }
    .dashboard-widget-close:hover {
        color: #d9534f;
    }
    .widget-modal .modal-dialog {
        width: 92%;
        max-width: 920px;
    }
    .widget-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: 10px;
    }
    .widget-category {
        margin-bottom: 14px;
    }
    .widget-category-title {
        margin: 0 0 8px;
        font-weight: 700;
        color: #2b4f73;
    }
    .widget-shortcut-card {
        display: block;
        border: 1px solid #d8e6f3;
        border-radius: 8px;
        padding: 10px 12px;
        background: #f5fbff;
        color: #111;
        font-weight: 600;
    }
    .widget-shortcut-card:hover {
        border-color: #3c8dbc;
        text-decoration: none;
        color: #111;
    }
    .widget-shortcut-card i {
        margin-right: 6px;
        color: #3c8dbc;
    }
    .project-dashboard-panel {
        position: relative;
        border: 1px solid #e4edf5;
        border-radius: 8px;
        background: #fff;
        padding: 12px;
        margin-bottom: 12px;
        box-shadow: 0 2px 10px rgba(43, 79, 115, 0.08);
    }
    .project-dashboard-title {
        font-size: 16px;
        font-weight: 700;
        margin: 0 0 10px;
        color: #2b4f73;
    }
    .project-dash-card {
        display: block;
        border: 1px solid #333;
        border-radius: 8px;
        padding: 12px;
        margin-bottom: 10px;
        background: #fff;
        min-height: 76px;
    }
    .project-dash-card h4 {
        margin: 0 0 4px;
        font-size: 22px;
        font-weight: 700;
        color: #111;
    }
    .project-dash-card p {
        margin: 0;
        color: #333;
        font-weight: 600;
    }

    /* Dark Mode Overrides for Project Dashboard Widgets & Tabs */
    html.akalp-dark .project-dashboard-panel {
        background: rgba(20, 18, 32, 0.58) !important;
        backdrop-filter: blur(20px) saturate(140%);
        border: 1px solid rgba(255, 255, 255, 0.14) !important;
        border-radius: 16px !important;
        color: #f4f4f5 !important;
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.10), 0 12px 30px rgba(0, 0, 0, 0.38) !important;
    }
    html.akalp-dark .project-dashboard-title,
    html.akalp-dark .widget-category-title {
        color: #fafafa !important;
    }
    html.akalp-dark .project-dash-card {
        background: rgba(255, 255, 255, 0.05) !important;
        border: 1px solid rgba(255, 255, 255, 0.13) !important;
        border-radius: 12px !important;
        transition: transform 0.16s ease, border-color 0.16s ease, background 0.16s ease;
    }
    html.akalp-dark .project-dash-card:hover {
        background: rgba(255, 255, 255, 0.09) !important;
        border-color: rgba(244, 63, 94, 0.45) !important;
        transform: translateY(-2px);
    }
    html.akalp-dark .project-dash-card h4 {
        color: #fafafa !important;
    }
    html.akalp-dark .project-dash-card p {
        color: #a1a1aa !important;
    }
    html.akalp-dark .widget-shortcut-card {
        background: rgba(255, 255, 255, 0.06) !important;
        border-color: rgba(255, 255, 255, 0.14) !important;
        color: #f4f4f5 !important;
    }
    html.akalp-dark .widget-shortcut-card:hover {
        background: rgba(255, 255, 255, 0.12) !important;
        border-color: #38bdf8 !important;
        color: #ffffff !important;
    }
    html.akalp-dark .dashboard-widget-close {
        color: #a1a1aa !important;
    }
    html.akalp-dark .dashboard-widget-close:hover {
        color: #f43f5e !important;
    }
    html.akalp-dark .nav-tabs > li.active > a,
    html.akalp-dark .nav-tabs > li.active > a:hover,
    html.akalp-dark .nav-tabs > li.active > a:focus {
        background: linear-gradient(90deg, #f43f5e 0%, #fb7185 100%) !important;
        color: #ffffff !important;
        border-color: transparent !important;
        border-radius: 10px 10px 0 0;
        font-weight: 700;
    }
    html.akalp-dark .nav-tabs > li > a {
        color: #cbd5e1 !important;
    }
    html.akalp-dark .nav-tabs {
        border-bottom-color: rgba(255, 255, 255, 0.12) !important;
    }
    .project-timeline {
        list-style: none;
        margin: 0 0 0 8px;
        padding: 0 0 0 20px;
        border-left: 2px solid #e4edf5;
    }
    .project-timeline li {
        position: relative;
        margin-bottom: 16px;
        padding-left: 4px;
    }
    .project-timeline .timeline-dot {
        position: absolute;
        left: -25px;
        top: 2px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: #3c8dbc;
        border: 2px solid #fff;
        box-shadow: 0 0 0 1px #e4edf5;
    }
    .project-timeline time {
        font-size: 12px;
        color: #888;
    }
    #addTaskModal .modal-content,
    #editTaskModal .modal-content {
        overflow: visible;
    }
    #addTaskModal .select2-container,
    #editTaskModal .select2-container {
        width: 100% !important;
    }
    #addTaskModal .select2-dropdown,
    #editTaskModal .select2-dropdown {
        z-index: 10060;
    }
    .reference-links-block {
        margin-bottom: 4px;
    }
    .reference-links-wrap {
        margin-bottom: 6px;
    }
    .reference-link-row {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 8px;
    }
    .reference-link-row:last-child {
        margin-bottom: 0;
    }
    .reference-link-row .reference-link-input {
        flex: 1;
        min-width: 0;
        border-radius: 4px;
    }
    .btn-remove-reference-link {
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        min-width: 34px;
        padding: 0;
        background: #fff;
        border: 1px solid #e4b4b4;
        color: #c9302c;
        border-radius: 4px;
        box-shadow: none;
        cursor: pointer;
    }
    .btn-remove-reference-link:hover,
    .btn-remove-reference-link:focus {
        background: #d9534f;
        border-color: #d43f3a;
        color: #fff;
        outline: none;
    }
    .btn-remove-reference-link .reference-link-remove-x {
        display: block;
        font-size: 22px;
        line-height: 1;
        font-weight: 400;
        font-family: Arial, Helvetica, sans-serif;
        margin-top: -1px;
        pointer-events: none;
    }
    .btn-add-reference-link {
        margin-top: 4px;
        font-weight: 600;
        border-radius: 4px;
        padding: 5px 12px;
    }
    .btn-add-reference-link .fa {
        margin-right: 4px;
    }
    #project_tasks_table tbody td:nth-child(2),
    #project_tasks_table tbody td:nth-child(7) {
        cursor: pointer;
        position: relative;
    }
    #project_tasks_table tbody td:nth-child(2):hover,
    #project_tasks_table tbody td:nth-child(7):hover {
        background-color: #f5fbff !important;
    }
</style>
@endsection

@section('content')
<!-- Content Header (Page header) -->
<section class="content-header">
    <h1>@lang('Project Tasks')
        <small>{{ $project->project_name }}</small>
    </h1>
    <ol class="breadcrumb">
        <li><a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'index']) }}"><i class="fa fa-dashboard"></i> @lang('Project Checklists')</a></li>
        <li class="active">{{ $project->project_name }}</li>
    </ol>
</section>

<!-- Main content -->
<section class="content">
    @if(session('status'))
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
            <h4><i class="icon fa fa-check"></i> Success!</h4>
            {{ session('status') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
            <h4><i class="icon fa fa-ban"></i> Error!</h4>
            {{ session('error') }}
        </div>
    @endif
    <div class="row">
        <div class="col-md-12">
            <ul class="nav nav-tabs" id="project_view_detail_tabs" style="margin-bottom: 15px;">
                <li><a href="#tab_project_dashboard" data-toggle="tab"><i class="fa fa-dashboard"></i> @lang('Dashboard')</a></li>
                <li class="active"><a href="#tab_project_tasks" data-toggle="tab"><i class="fa fa-tasks"></i> @lang('Tasks')</a></li>
                <li><a href="#tab_project_attachments" data-toggle="tab"><i class="fa fa-paperclip"></i> @lang('Attachments')</a></li>
                <li><a href="#tab_project_tickets_list" data-toggle="tab"><i class="fa fa-ticket"></i> @lang('Tickets')</a></li>
                <li><a href="#tab_project_assign_users" data-toggle="tab"><i class="fa fa-users"></i> @lang('Assign users')</a></li>
                <li><a href="#tab_project_timeline" data-toggle="tab"><i class="fa fa-clock-o"></i> @lang('Timeline')</a></li>
            </ul>
        </div>
    </div>
    <div class="row" id="project_info_section">
        <div class="col-md-12">
            @component('components.widget', ['class' => 'box-primary', 'title' => __('Project Information')])
                <div class="row" style="margin-bottom: 8px;">
                    <div class="col-md-6">
                        <strong>@lang('Project Name'):</strong> {{ $project->project_name }}
                    </div>
                    <div class="col-md-6">
                        <strong>@lang('Created By'):</strong> {{ $project->createdBy ? $project->createdBy->user_full_name : '' }}
                    </div>
                </div>
                <div class="row" style="margin-bottom: 8px;">
                    <div class="col-md-6">
                        <strong>@lang('Created At'):</strong> {{ $project->created_at->format('d/m/Y H:i') }}
                    </div>
                    <div class="col-md-6">
                        <strong>@lang('Project Head/Owner'):</strong>
                        @if($project->projectLead)
                            {{ $project->projectLead->user_full_name ?? trim(($project->projectLead->surname ?? '') . ' ' . ($project->projectLead->first_name ?? '') . ' ' . ($project->projectLead->last_name ?? '')) }}
                        @else
                            -
                        @endif
                    </div>
                </div>
                <div class="row" style="margin-bottom: 8px;">
                    <div class="col-md-6">
                        <strong>@lang('Start Date'):</strong> {{ $project->start_date ? display_format_date($project->start_date) : '-' }}
                    </div>
                    <div class="col-md-6">
                        <strong>@lang('End Date'):</strong> {{ $project->end_date ? display_format_date($project->end_date) : '-' }}
                    </div>
                </div>
                @php
                    $projectStatusData = $project->getProjectStatus();
                    $hasManualProjectStatusColumn = \Illuminate\Support\Facades\Schema::hasColumn('project_checklists', 'manual_status');
                    $canChangeProjectStatus = auth()->user()->can('project_checklist.update')
                        || ((int) auth()->id() === (int) ($project->created_by ?? 0))
                        || auth()->user()->hasRole('Admin#'.session('business.id'));
                @endphp
                <div class="row" style="margin-bottom: 8px;">
                    <div class="col-md-6">
                        <strong>@lang('Project Status'):</strong>
                        @if($hasManualProjectStatusColumn && $canChangeProjectStatus)
                            <select class="form-control input-sm project-status-manual-select" data-project-id="{{ $project->id }}" style="display:inline-block; width:auto; min-width: 160px; margin-left: 6px; vertical-align: middle;">
                                @foreach(\App\ProjectChecklist::MANUAL_STATUS_OPTIONS as $statusOptionValue)
                                    <option value="{{ $statusOptionValue }}" {{ (trim((string)($project->manual_status ?? '')) === $statusOptionValue) ? 'selected' : '' }}>{{ __($statusOptionValue) }}</option>
                                @endforeach
                            </select>
                        @else
                            <span class="label label-{{ $projectStatusData['badge_color'] ?? 'primary' }}" style="margin-left: 6px;">{{ $projectStatusData['status'] ?? 'Incomplete' }}</span>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <strong>@lang('Progress'):</strong>
                        @php
                            $showProgress = ($total_tasks ?? 0) > 0 ? (int) round((($complete_tasks ?? 0) / $total_tasks) * 100) : 0;
                        @endphp
                        {{ $showProgress }}%
                    </div>
                </div>
                <div class="row" style="margin-bottom: 8px;">
                    <div class="col-md-6">
                        <strong>@lang('Tags'):</strong>
                        @if(method_exists($project, 'tags') && $project->tags->count() > 0)
                            @foreach($project->tags as $tag)
                                <span class="label" style="background-color: {{ $tag->color ?: '#3c8dbc' }} !important; color: #fff; margin-right: 4px;">{{ $tag->name }}</span>
                            @endforeach
                        @elseif(!empty($project->project_tags))
                            {{ $project->project_tags }}
                        @else
                            -
                        @endif
                    </div>
                    <div class="col-md-6">
                        <strong>@lang('Project File'):</strong>
                        @if(!empty($project->project_file_path))
                            <a href="{{ route('project-checklists.download-file', $project->id) }}" class="btn btn-xs btn-primary" style="margin-left: 6px;">
                                <i class="fa fa-eye"></i> @lang('View / Download')
                            </a>
                        @else
                            -
                        @endif
                    </div>
                </div>
                <div class="row" style="margin-bottom: 8px;" id="project_assign_users_section">
                    <div class="col-md-12">
                        <strong>@lang('Assign users'):</strong>
                        <span id="assigned_users_display" style="cursor: pointer; margin-left: 4px;">
                            @if($project->users && $project->users->count() > 0)
                                {{ $project->users->pluck('user_full_name')->join(', ') }}
                            @else
                                <span class="text-muted">@lang('Click to assign users')</span>
                            @endif
                        </span>
                        <div id="assigned_users_edit" style="display: none; margin-top: 10px;">
                            {!! Form::select('assigned_users[]', $all_business_users, $project->users->pluck('id')->toArray(), ['class' => 'form-control select2', 'multiple', 'id' => 'assigned_users_select', 'style' => 'width: 100%;']) !!}
                            <div style="margin-top: 10px;">
                                <button type="button" class="btn btn-sm btn-success" id="save_assigned_users">
                                    <i class="fa fa-save"></i> @lang('Save')
                                </button>
                                <button type="button" class="btn btn-sm btn-default" id="cancel_assigned_users">
                                    @lang('Cancel')
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row" style="margin-bottom: 8px;">
                    <div class="col-md-12">
                        <strong>@lang('Observer(s)'):</strong>
                        @if($project->observers && $project->observers->count() > 0)
                            {{ $project->observers->pluck('user_full_name')->join(', ') }}
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </div>
                </div>
                <div class="row" style="margin-bottom: 8px;">
                    <div class="col-md-12">
                        <strong>@lang('Project Description'):</strong>
                        <div class="well well-sm" style="margin-top: 6px; margin-bottom: 0; background: #f9f9f9; min-height: 78px;">
                            {!! !empty($project->project_description) ? nl2br(e($project->project_description)) : '<span class="text-muted">-</span>' !!}
                        </div>
                        @if(!empty($project_lifecycle_tasks) && $project_lifecycle_tasks->count() > 0)
                            <div class="row" style="margin-top: 12px;">
                                <div class="col-md-12">
                                    <div class="box box-default project-lifecycle-box" style="margin-bottom: 0;">
                                        <div class="box-header with-border project-lifecycle-toggle" role="button" tabindex="0" aria-expanded="false" aria-controls="project_lifecycle_body" style="cursor: pointer; padding: 8px 12px; user-select: none;">
                                            <h3 class="box-title" style="font-size: 14px; margin: 0; pointer-events: none;">
                                                <i class="fa fa-sitemap"></i> @lang('Project Life Cycle')
                                                <i class="fa fa-chevron-down project-lifecycle-chevron" style="margin-left: 8px; font-size: 12px; opacity: 0.7;"></i>
                                            </h3>
                                            <div class="box-tools pull-right" style="position: static; pointer-events: none;">
                                                <span class="label" style="background:#28a745;color:#fff;margin-right:4px;">@lang('Complete')</span>
                                                <span class="label" style="background:#f39c12;color:#fff;margin-right:4px;">@lang('Inprogress')</span>
                                                <span class="label" style="background:#d9534f;color:#fff;margin-right:8px;">@lang('Stopped')</span>
                                            </div>
                                        </div>
                                        <div class="box-body" style="padding: 10px 12px 8px; background:#ffffff; border-bottom: 1px solid #f0f0f0;">
                                            <div class="row" style="margin-bottom: 0;">
                                                <div class="col-md-4 col-sm-6">
                                                    <div class="input-group">
                                                        <span class="input-group-addon" style="background-color: #f4f4f4;"><i class="fa fa-search"></i></span>
                                                        <input type="text" id="plc_search_input" class="form-control" placeholder="@lang('Search task by code or name...')" style="border-radius: 0 4px 4px 0;" autocomplete="off">
                                                    </div>
                                                    <p class="help-block" style="margin-bottom: 0;">@lang('Search a task to view its life cycle, or expand above to view all tasks')</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div id="project_lifecycle_body" class="project-lifecycle-panel" style="display: none;">
                                            <div class="box-body" style="padding: 10px 12px; background:#ffffff;">
                                            <div id="plc_no_results" class="text-muted" style="display:none; margin-bottom: 12px; padding: 8px 0;">
                                                <i class="fa fa-info-circle"></i> @lang('No matching task found')
                                            </div>
                                            <div id="plc_lifecycle_chart" style="width:100%; overflow:hidden;">
                                        @php
                                            $nodes = $project_lifecycle_tasks->values();
                                            $count = (int) $nodes->count();
                                            $cols = 4;
                                            $rows = (int) ceil($count / $cols);
                                            $svgWidth = 1200;
                                            $paddingX = 48;
                                            $paddingY = 32;
                                            $rowGap = 84;
                                            $nodeGap = 52;
                                            $nodeRadius = 26;
                                            $labelW = 210;
                                            $labelH = 42;
                                            $cellW = (int) floor(($svgWidth - ($paddingX * 2) - (($cols - 1) * $nodeGap)) / $cols);
                                            $cellH = 120;
                                            $svgHeight = max(200, ($rows * $cellH) + (($rows - 1) * $rowGap) + ($paddingY * 2));
                                        @endphp
                                            <svg width="100%" height="{{ $svgHeight }}" viewBox="0 0 {{ $svgWidth }} {{ $svgHeight }}" preserveAspectRatio="xMinYMin meet">
                                                <defs>
                                                    <marker id="plc-arrow-head" markerWidth="12" markerHeight="12" refX="10" refY="6" orient="auto">
                                                        <path d="M0,0 L10,6 L0,12 Z" fill="#1f4e8c"></path>
                                                    </marker>
                                                    <filter id="plc-shadow" x="-20%" y="-20%" width="140%" height="140%">
                                                        <feDropShadow dx="0" dy="1" stdDeviation="1.2" flood-color="#000" flood-opacity="0.14"/>
                                                    </filter>
                                                </defs>

                                                @for($i = 0; $i < $count; $i++)
                                                    @php
                                                        $row = (int) floor($i / $cols);
                                                        $col = $i % $cols;
                                                        $baseX = $paddingX + ($col * ($cellW + $nodeGap));
                                                        $baseY = $paddingY + ($row * ($cellH + $rowGap));
                                                        $cx = $baseX + (int) floor($cellW / 2);
                                                        $cy = $baseY + 34;
                                                        $node = $nodes[$i];
                                                        $taskLabel = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::limit((string) ($node['task_name'] ?? ''), 28, '...'));
                                                        $userLabel = \Illuminate\Support\Str::limit((string) ($node['user_name'] ?? ''), 24, '...');
                                                        $badge = (string) ($node['badge'] ?? '');
                                                        $color = (string) ($node['color'] ?? '#d9534f');
                                                        $statusLabelText = (string) ($node['status_label'] ?? '');
                                                        $url = (string) ($node['url'] ?? '');
                                                        $statusLabel = '#0f172a';
                                                        $hasNext = $i < ($count - 1);
                                                        $nextSameRow = $hasNext && ((int) floor(($i + 1) / $cols) === $row);
                                                        $isRowEnd = $hasNext && !$nextSameRow;
                                                    @endphp

                                                    <g class="plc-node" data-name="{{ strtolower($node['task_name'] ?? '') }}" data-code="{{ strtolower($node['task_code'] ?? '') }}" data-index="{{ $i }}" style="transition: opacity 0.3s ease;">
                                                        @if(!empty($url))
                                                            <a href="{{ $url }}" target="_blank" style="cursor:pointer;">
                                                        @endif
                                                        @if(!empty($userLabel))
                                                            <text x="{{ $cx }}" y="{{ $cy - $nodeRadius - 8 }}" text-anchor="middle"
                                                                font-family="Arial, sans-serif" font-size="10" font-weight="600" fill="#475569">
                                                                {{ $userLabel }}
                                                            </text>
                                                        @endif
                                                        <circle cx="{{ $cx }}" cy="{{ $cy }}" r="{{ $nodeRadius }}" fill="#ffffff" stroke="{{ $color }}" stroke-width="6" filter="url(#plc-shadow)"></circle>
                                                        <circle cx="{{ $cx }}" cy="{{ $cy }}" r="10" fill="{{ $color }}"></circle>
                                                        <text x="{{ $cx }}" y="{{ $cy + 4 }}" text-anchor="middle" font-family="Arial, sans-serif" font-size="10" font-weight="700" fill="#ffffff">
                                                            {{ $i + 1 }}
                                                        </text>

                                                        <rect x="{{ $cx - (int) floor($labelW / 2) }}" y="{{ $cy + 40 }}" width="{{ $labelW }}" height="{{ $labelH }}"
                                                            rx="10" ry="10" fill="#ffffff" stroke="none"></rect>
                                                        <text x="{{ $cx }}" y="{{ $cy + 60 }}" text-anchor="middle"
                                                            font-family="Arial, sans-serif" font-size="12" font-weight="700" fill="{{ $statusLabel }}">
                                                            {{ $taskLabel }}
                                                        </text>
                                                        <text x="{{ $cx }}" y="{{ $cy + 76 }}" text-anchor="middle"
                                                            font-family="Arial, sans-serif" font-size="10" font-weight="700" fill="{{ $color }}">
                                                            {{ $statusLabelText }}
                                                        </text>
                                                        @if(!empty($url))
                                                            </a>
                                                        @endif

                                                        @if(!empty($badge))
                                                            <rect x="{{ $cx - 42 }}" y="{{ $cy + 86 }}" width="84" height="20" rx="10" ry="10"
                                                                fill="#dc2626" stroke="#b91c1c" stroke-width="1"></rect>
                                                            <text x="{{ $cx }}" y="{{ $cy + 100 }}" text-anchor="middle"
                                                                font-family="Arial, sans-serif" font-size="11" font-weight="700" fill="#ffffff">
                                                                {{ $badge }}
                                                            </text>
                                                        @endif
                                                    </g>

                                                    @if($nextSameRow)
                                                        @php
                                                            $nextBaseX = $paddingX + (($col + 1) * ($cellW + $nodeGap));
                                                            $nextCx = $nextBaseX + (int) floor($cellW / 2);
                                                        @endphp
                                                        <line x1="{{ $cx + $nodeRadius + 8 }}" y1="{{ $cy }}" x2="{{ $nextCx - $nodeRadius - 8 }}" y2="{{ $cy }}"
                                                            stroke="#1f4e8c" stroke-width="2.6" marker-end="url(#plc-arrow-head)" class="plc-connector plc-connector-{{ $i }}" style="transition: opacity 0.3s ease;"></line>
                                                    @elseif($isRowEnd)
                                                        @php
                                                            $downX = $cx;
                                                            $downY1 = $cy + $nodeRadius + 8;
                                                            $downY2 = $downY1 + 34;
                                                        @endphp
                                                        <line x1="{{ $downX }}" y1="{{ $downY1 }}" x2="{{ $downX }}" y2="{{ $downY2 }}"
                                                            stroke="#1f4e8c" stroke-width="2.6" marker-end="url(#plc-arrow-head)" class="plc-connector plc-connector-{{ $i }}" style="transition: opacity 0.3s ease;"></line>
                                                    @endif
                                                @endfor
                                            </svg>
                                            </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endcomponent
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="tab-content" id="project_view_detail_tab_content">
                <div class="tab-pane active" id="tab_project_tasks">

    <div class="row">
        <div class="col-md-12">
            @component('components.widget', ['class' => 'box-success', 'title' => __('Tasks')])
                @slot('tool')
                    <a href="{{ route('project-checklists.single-export-excel', $project->id) }}" class="btn btn-success btn-sm" style="margin-right: 6px;">
                        <i class="fa fa-download"></i> @lang('Download Project Checklist')
                    </a>
                    @can('project_task.create')
                    <button type="button" class="btn add-task-action-btn" data-toggle="modal" data-target="#addTaskModal">
                        <i class="fa fa-plus"></i> @lang('Add Task')
                    </button>
                    @endcan
                @endslot

                <!-- Range Controls -->
                <div class="row" style="margin-bottom: 15px;">
                    <div class="col-md-2">
                        <div class="form-group">
                            <label for="entries_per_page">@lang('Show entries per page'):</label>
                            <select id="entries_per_page" class="form-control">
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                                <option value="250">250</option>
                                <option value="500">500</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>@lang('Filter by Status'):</label>
                            <select id="task_status_filter" class="form-control">
                                <option value="">@lang('All Statuses')</option>
                                <option value="complete">@lang('Complete')</option>
                                <option value="incomplete">@lang('Incomplete')</option>
                                <option value="inprogress">Inprogress</option>
                                <option value="in_review">In review</option>
                                <option value="correction_needed">Correction Needed</option>
                                <option value="to_be_tested">To Be tested</option>
                                <option value="cancelled">Canclled</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>@lang('Filter by Tag'):</label>
                            <select id="tag_filter" class="form-control">
                                <option value="">@lang('All Tags')</option>
                                @foreach(($task_tags_for_filter ?? []) as $tag_id => $tag_name)
                                    <option value="{{ $tag_id }}">{{ $tag_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>@lang('Filter by User'):</label>
                            <select id="task_user_filter" class="form-control">
                                <option value="">@lang('All Users')</option>
                                @foreach($users as $user_id => $user_name)
                                    <option value="{{ $user_id }}">{{ $user_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="project_tasks_table" class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>@lang('Task Code')</th>
                                <th>@lang('Task Name')</th>
                                <th>@lang('Status')</th>
                                <th>@lang('Priority')</th>
                                <th>@lang('Start Date')</th>
                                <th>@lang('End Date')</th>
                                <th>@lang('Due Date')</th>
                                <th>@lang('User Name')</th>
                                <th>@lang('Department')</th>
                                <th>@lang('Task-Update')</th>
                                <th>@lang('Task Description')</th>
                                <th>@lang('Timeline')</th>
                                <th>@lang('Document')</th>
                                <th>@lang('Status Timing')</th>
                                <th>@lang('Action')</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            @endcomponent
        </div>
    </div>
                </div>
                <div class="tab-pane" id="tab_project_dashboard">
                    <div class="row" style="margin-bottom: 10px;">
                        <div class="col-md-12 text-right">
                            <button type="button" class="btn widget-launch-btn" data-toggle="modal" data-target="#widget_shortcut_modal">
                                <i class="fa fa-th-large"></i> @lang('Widgets')
                            </button>
                        </div>
                    </div>

                    <div class="row">
                        <!-- In Progress Tasks Widget -->
                        <div class="col-md-4 project-dashboard-widget dashboard-widget" data-widget-key="inprogress_tasks_overview">
                            <div class="project-dashboard-panel">
                                <button type="button" class="dashboard-widget-close" data-widget-close="inprogress_tasks_overview">&times;</button>
                                <h4 class="project-dashboard-title">@lang('In Progress Tasks')</h4>
                                <div style="height:140px; margin-bottom:15px;">
                                    <canvas id="inprogressTasksChart"></canvas>
                                </div>
                                <div style="max-height:220px; overflow-y:auto; border:1px solid #e4edf5; border-radius:4px;">
                                    <ul class="list-group" style="margin-bottom:0;">
                                        @forelse(($inprogress_tasks_list ?? collect()) as $task_item)
                                            <li class="list-group-item" style="padding: 8px 10px; border-left:0; border-right:0; @if($loop->first) border-top:0; @endif">
                                                <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'showTaskView'], [$task_item->id]) }}" title="{{ $task_item->task_name }}">
                                                    {{ $task_item->task_name }}
                                                </a>
                                                <span class="label @if($task_item->priority == 'urgent') label-danger @elseif($task_item->priority == 'high') label-warning @elseif($task_item->priority == 'medium') label-info @else label-success @endif pull-right" style="font-size:10px; text-transform:capitalize;">
                                                    {{ $task_item->priority ?: 'medium' }}
                                                </span>
                                            </li>
                                        @empty
                                            <li class="list-group-item text-muted text-center" style="border:0; padding:15px;">@lang('No in-progress tasks found')</li>
                                        @endforelse
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Incomplete Tasks Widget -->
                        <div class="col-md-4 project-dashboard-widget dashboard-widget" data-widget-key="incomplete_tasks_overview">
                            <div class="project-dashboard-panel">
                                <button type="button" class="dashboard-widget-close" data-widget-close="incomplete_tasks_overview">&times;</button>
                                <h4 class="project-dashboard-title">@lang('Incomplete Tasks')</h4>
                                <div style="height:140px; margin-bottom:15px;">
                                    <canvas id="incompleteTasksPriorityChart"></canvas>
                                </div>
                                <div style="max-height:220px; overflow-y:auto; border:1px solid #e4edf5; border-radius:4px;">
                                    <ul class="list-group" style="margin-bottom:0;">
                                        @forelse(($incomplete_tasks_list ?? collect()) as $task_item)
                                            <li class="list-group-item" style="padding: 8px 10px; border-left:0; border-right:0; @if($loop->first) border-top:0; @endif">
                                                <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'showTaskView'], [$task_item->id]) }}" title="{{ $task_item->task_name }}">
                                                    {{ $task_item->task_name }}
                                                </a>
                                                <span class="label @if($task_item->priority == 'urgent') label-danger @elseif($task_item->priority == 'high') label-warning @elseif($task_item->priority == 'medium') label-info @else label-success @endif pull-right" style="font-size:10px; text-transform:capitalize;">
                                                    {{ $task_item->priority ?: 'medium' }}
                                                </span>
                                            </li>
                                        @empty
                                            <li class="list-group-item text-muted text-center" style="border:0; padding:15px;">@lang('No incomplete tasks found')</li>
                                        @endforelse
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Open Tickets Widget -->
                        <div class="col-md-4 project-dashboard-widget dashboard-widget" data-widget-key="open_tickets_overview">
                            <div class="project-dashboard-panel">
                                <button type="button" class="dashboard-widget-close" data-widget-close="open_tickets_overview">&times;</button>
                                <h4 class="project-dashboard-title">@lang('Open Tickets')</h4>
                                <div style="height:140px; margin-bottom:15px;">
                                    <canvas id="openTicketsStatusChart"></canvas>
                                </div>
                                <div style="max-height:220px; overflow-y:auto; border:1px solid #e4edf5; border-radius:4px;">
                                    <ul class="list-group" style="margin-bottom:0;">
                                        @forelse(($open_tickets_list ?? collect()) as $ticket_item)
                                            <li class="list-group-item" style="padding: 8px 10px; border-left:0; border-right:0; @if($loop->first) border-top:0; @endif">
                                                <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'showTaskView'], [$ticket_item->project_task_id]) }}#ticket" title="{{ $ticket_item->title }}">
                                                    {{ $ticket_item->title }}
                                                </a>
                                                <span class="label @if($ticket_item->status == 'open') label-danger @else label-warning @endif pull-right" style="font-size:10px; text-transform:capitalize;">
                                                    {{ $ticket_item->status == 'in_review' ? __('In Review') : __('Open') }}
                                                </span>
                                            </li>
                                        @empty
                                            <li class="list-group-item text-muted text-center" style="border:0; padding:15px;">@lang('No open tickets found')</li>
                                        @endforelse
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row project-dashboard-widget dashboard-widget" data-widget-key="cards_summary">
                        <div class="col-md-12">
                            <div class="project-dashboard-panel">
                                <button type="button" class="dashboard-widget-close" data-widget-close="cards_summary">&times;</button>
                                <div class="row">
                                    <div class="col-md-3 col-sm-6">
                                        <a class="dashboard-card-link project-dash-card" href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'ticketsIndex']) }}?status=open&project_id={{ $project->id }}">
                                            <h4>{{ $project_open_tickets ?? 0 }}</h4>
                                            <p>@lang('Open Tickets')</p>
                                        </a>
                                    </div>
                                    <div class="col-md-3 col-sm-6">
                                        <a class="dashboard-card-link project-dash-card" href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'ticketsIndex']) }}?status=closed&project_id={{ $project->id }}">
                                            <h4>{{ $project_closed_tickets ?? 0 }}</h4>
                                            <p>@lang('Closed Tickets')</p>
                                        </a>
                                    </div>
                                    <div class="col-md-3 col-sm-6">
                                        <a class="dashboard-card-link project-dash-card" href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'tasksIndex']) }}?status=completed&project_id={{ $project->id }}">
                                            <h4>{{ $project_tasks_complete ?? 0 }}</h4>
                                            <p>@lang('Complete Tasks')</p>
                                        </a>
                                    </div>
                                    <div class="col-md-3 col-sm-6">
                                        <a class="dashboard-card-link project-dash-card" href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'tasksIndex']) }}?status=incompleted&project_id={{ $project->id }}">
                                            <h4>{{ $project_tasks_incomplete ?? 0 }}</h4>
                                            <p>@lang('Incomplete Tasks')</p>
                                        </a>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-3 col-sm-6">
                                        <span class="project-dash-card">
                                            <h4>{{ $project_overdue_tasks ?? 0 }}</h4>
                                            <p>@lang('Overdue Tasks')</p>
                                        </span>
                                    </div>
                                    <div class="col-md-3 col-sm-6">
                                        <span class="project-dash-card">
                                            <h4>{{ $project_overdue_tickets ?? 0 }}</h4>
                                            <p>@lang('Overdue Tickets')</p>
                                        </span>
                                    </div>
                                    <div class="col-md-3 col-sm-6">
                                        <span class="project-dash-card">
                                            <h4>{{ $project_team_incomplete_tasks ?? 0 }}</h4>
                                            <p>@lang('Team Incomplete Tasks')</p>
                                        </span>
                                    </div>
                                    <div class="col-md-3 col-sm-6">
                                        <span class="project-dash-card">
                                            <h4>{{ $project_team_open_tickets ?? 0 }}</h4>
                                            <p>@lang('Team Open Tickets')</p>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 project-dashboard-widget dashboard-widget" data-widget-key="task_status_chart">
                            <div class="project-dashboard-panel">
                                <button type="button" class="dashboard-widget-close" data-widget-close="task_status_chart">&times;</button>
                                <h4 class="project-dashboard-title">@lang('Task Status')</h4>
                                <div style="height:260px;"><canvas id="projectTaskStatusChart"></canvas></div>
                            </div>
                        </div>
                        <div class="col-md-6 project-dashboard-widget dashboard-widget" data-widget-key="ticket_status_chart">
                            <div class="project-dashboard-panel">
                                <button type="button" class="dashboard-widget-close" data-widget-close="ticket_status_chart">&times;</button>
                                <h4 class="project-dashboard-title">@lang('Ticket Status')</h4>
                                <div style="height:260px;"><canvas id="projectTicketStatusChart"></canvas></div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 project-dashboard-widget dashboard-widget" data-widget-key="task_health_chart">
                            <div class="project-dashboard-panel">
                                <button type="button" class="dashboard-widget-close" data-widget-close="task_health_chart">&times;</button>
                                <h4 class="project-dashboard-title">@lang('Task Health (Project + Team)')</h4>
                                <div style="height:260px;"><canvas id="projectTaskHealthChart"></canvas></div>
                            </div>
                        </div>
                        <div class="col-md-6 project-dashboard-widget dashboard-widget" data-widget-key="ticket_health_chart">
                            <div class="project-dashboard-panel">
                                <button type="button" class="dashboard-widget-close" data-widget-close="ticket_health_chart">&times;</button>
                                <h4 class="project-dashboard-title">@lang('Ticket Health (Project + Team)')</h4>
                                <div style="height:260px;"><canvas id="projectTicketHealthChart"></canvas></div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 project-dashboard-widget dashboard-widget" data-widget-key="task_health_list">
                            <div class="project-dashboard-panel">
                                <button type="button" class="dashboard-widget-close" data-widget-close="task_health_list">&times;</button>
                                <h4 class="project-dashboard-title">@lang('Task Health List')</h4>
                                <ul class="list-group" style="margin-bottom: 0;">
                                    <li class="list-group-item">
                                        <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'tasksIndex']) }}?project_id={{ $project->id }}&status=incompleted">
                                            @lang('Incomplete Tasks') ({{ (int) ($project_tasks_incomplete ?? 0) }})
                                        </a>
                                    </li>
                                    <li class="list-group-item">
                                        <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'tasksIndex']) }}?project_id={{ $project->id }}&status=incompleted&overdue=1">
                                            @lang('Overdue Tasks') ({{ (int) ($project_overdue_tasks ?? 0) }})
                                        </a>
                                    </li>
                                    <li class="list-group-item">
                                        <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'tasksIndex']) }}?project_id={{ $project->id }}&status=incompleted&team_only=1">
                                            @lang('Team Incomplete Tasks') ({{ (int) ($project_team_incomplete_tasks ?? 0) }})
                                        </a>
                                    </li>
                                </ul>
                                <hr style="margin: 10px 0;">
                                <ul class="list-group" style="margin-bottom: 0;">
                                    @forelse(($project_overdue_tasks_list ?? collect()) as $task_item)
                                        <li class="list-group-item">
                                            <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'showTaskView'], [$task_item->id]) }}">
                                                {{ $task_item->task_name }}
                                            </a>
                                            <small class="text-muted pull-right">
                                                {{ $task_item->end_date ? display_format_datetime($task_item->end_date) : '-' }}
                                            </small>
                                        </li>
                                    @empty
                                        <li class="list-group-item text-muted">@lang('No overdue tasks found')</li>
                                    @endforelse
                                </ul>
                            </div>
                        </div>
                        <div class="col-md-6 project-dashboard-widget dashboard-widget" data-widget-key="ticket_health_list">
                            <div class="project-dashboard-panel">
                                <button type="button" class="dashboard-widget-close" data-widget-close="ticket_health_list">&times;</button>
                                <h4 class="project-dashboard-title">@lang('Ticket Health List')</h4>
                                <ul class="list-group" style="margin-bottom: 0;">
                                    <li class="list-group-item">
                                        <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'ticketsIndex']) }}?project_id={{ $project->id }}&status=open">
                                            @lang('Open Tickets') ({{ (int) ($project_open_tickets ?? 0) }})
                                        </a>
                                    </li>
                                    <li class="list-group-item">
                                        <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'ticketsIndex']) }}?project_id={{ $project->id }}&status=open&overdue=1">
                                            @lang('Overdue Tickets') ({{ (int) ($project_overdue_tickets ?? 0) }})
                                        </a>
                                    </li>
                                    <li class="list-group-item">
                                        <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'ticketsIndex']) }}?project_id={{ $project->id }}&status=open&team_only=1">
                                            @lang('Team Open Tickets') ({{ (int) ($project_team_open_tickets ?? 0) }})
                                        </a>
                                    </li>
                                </ul>
                                <hr style="margin: 10px 0;">
                                <ul class="list-group" style="margin-bottom: 0;">
                                    @forelse(($project_overdue_tickets_list ?? collect()) as $ticket_item)
                                        <li class="list-group-item">
                                            <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'showTaskView'], [$ticket_item->project_task_id]) }}#ticket">
                                                {{ $ticket_item->title }}
                                            </a>
                                            <small class="text-muted pull-right">
                                                {{ optional($ticket_item->task)->end_date ? display_format_datetime($ticket_item->task->end_date) : '-' }}
                                            </small>
                                        </li>
                                    @empty
                                        <li class="list-group-item text-muted">@lang('No overdue tickets found')</li>
                                    @endforelse
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 project-dashboard-widget dashboard-widget" data-widget-key="recent_tasks">
                            <div class="project-dashboard-panel">
                                <button type="button" class="dashboard-widget-close" data-widget-close="recent_tasks">&times;</button>
                                <h4 class="project-dashboard-title">@lang('Recent Tasks')</h4>
                                <ul class="list-group" style="margin-bottom:0;">
                                    @forelse(($project_recent_tasks ?? collect()) as $recent_task)
                                        <li class="list-group-item">
                                            <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'showTaskView'], [$recent_task->id]) }}">{{ $recent_task->task_name }}</a>
                                        </li>
                                    @empty
                                        <li class="list-group-item text-muted">@lang('No tasks found')</li>
                                    @endforelse
                                </ul>
                            </div>
                        </div>
                        <div class="col-md-6 project-dashboard-widget dashboard-widget" data-widget-key="recent_tickets">
                            <div class="project-dashboard-panel">
                                <button type="button" class="dashboard-widget-close" data-widget-close="recent_tickets">&times;</button>
                                <h4 class="project-dashboard-title">@lang('Recent Tickets')</h4>
                                <ul class="list-group" style="margin-bottom:0;">
                                    @forelse(($project_recent_tickets ?? collect()) as $recent_ticket)
                                        <li class="list-group-item">
                                            <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'showTaskView'], [$recent_ticket->project_task_id]) }}#ticket">{{ $recent_ticket->title }}</a>
                                        </li>
                                    @empty
                                        <li class="list-group-item text-muted">@lang('No tickets found')</li>
                                    @endforelse
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 project-dashboard-widget dashboard-widget" data-widget-key="project_tags_cloud">
                            <div class="project-dashboard-panel">
                                <button type="button" class="dashboard-widget-close" data-widget-close="project_tags_cloud">&times;</button>
                                <h4 class="project-dashboard-title">@lang('Task Tags Cloud')</h4>
                                <div id="projectTagsCloudCanvas" style="height: 260px; width: 100%;"></div>
                                <p class="text-muted" style="margin-top: 8px; margin-bottom: 0;">
                                    @lang('Click any tag to filter tasks by that tag')
                                </p>
                            </div>
                        </div>
                        <div class="col-md-6"></div>
                    </div>
                </div>
                <div class="tab-pane" id="tab_project_attachments">
                    <div class="row">
                        <div class="col-md-12">
                            @component('components.widget', ['class' => 'box-info', 'title' => __('All attachments')])
                                <p class="text-muted" style="margin-top: 0;">@lang('Project file, task documents, comment files, and ticket files for this project in one list.')</p>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped">
                                        <thead>
                                            <tr>
                                                <th>@lang('Type')</th>
                                                <th>@lang('Context')</th>
                                                <th>@lang('File')</th>
                                                <th>@lang('Action')</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse(($project_attachments ?? collect()) as $row)
                                                <tr>
                                                    <td><i class="fa {{ $row['icon'] ?? 'fa-file' }}"></i> {{ $row['source'] ?? '' }}</td>
                                                    <td>{{ $row['label'] ?? '—' }}</td>
                                                    <td>{{ $row['name'] ?? '—' }}</td>
                                                    <td>
                                                        <a href="{{ $row['url'] ?? '#' }}" class="btn btn-xs btn-primary" target="_blank" rel="noopener" @if(empty($row['url'])) style="pointer-events:none;opacity:0.5" @endif>
                                                            <i class="fa fa-download"></i> @lang('Open / Download')
                                                        </a>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="4" class="text-center text-muted">@lang('No attachments found for this project.')</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            @endcomponent
                        </div>
                    </div>
                </div>
                <div class="tab-pane" id="tab_project_tickets_list">
                    <div class="row">
                        <div class="col-md-12">
                            @component('components.widget', ['class' => 'box-warning', 'title' => __('All project tickets')])
                                <p class="text-muted" style="margin-top: 0;">
                                    <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'ticketsIndex']) }}?project_id={{ $project->id }}">@lang('Open full tickets page')</a>
                                </p>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped">
                                        <thead>
                                            <tr>
                                                <th>@lang('Title')</th>
                                                <th>@lang('Task')</th>
                                                <th>@lang('Status')</th>
                                                <th>@lang('Reported at')</th>
                                                <th>@lang('Created by')</th>
                                                <th>@lang('Assigned to')</th>
                                                <th>@lang('File')</th>
                                                <th>@lang('Action')</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse(($project_all_tickets ?? collect()) as $pticket)
                                                @php
                                                    $st = $pticket->status;
                                                    $badge = 'default';
                                                    if ($st === 'open') { $badge = 'warning'; }
                                                    elseif ($st === 'in_review') { $badge = 'info'; }
                                                    elseif ($st === 'closed') { $badge = 'success'; }
                                                @endphp
                                                <tr>
                                                    <td>{{ $pticket->title }}</td>
                                                    <td>
                                                        @if($pticket->task)
                                                            <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'showTaskView'], [$pticket->task->id]) }}">{{ $pticket->task->task_name }}</a>
                                                        @else
                                                            —
                                                        @endif
                                                    </td>
                                                    <td><span class="label label-{{ $badge }}">{{ ucfirst(str_replace('_', ' ', (string) $st)) }}</span></td>
                                                    <td>{{ $pticket->issue_at ? $pticket->issue_at->format('d/m/Y H:i') : '—' }}</td>
                                                    <td>{{ $pticket->createdBy ? $pticket->createdBy->user_full_name : '—' }}</td>
                                                    <td>{{ $pticket->assignedTo ? $pticket->assignedTo->user_full_name : '—' }}</td>
                                                    <td>
                                                        @if(!empty($pticket->file_path))
                                                            <a href="{{ route('project-tickets.download-file', $pticket->id) }}" class="btn btn-xs btn-default"><i class="fa fa-paperclip"></i></a>
                                                        @else
                                                            —
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'showTaskView'], [$pticket->project_task_id]) }}#ticket" class="btn btn-xs btn-primary">@lang('View')</a>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="8" class="text-center text-muted">@lang('No tickets for this project.')</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            @endcomponent
                        </div>
                    </div>
                </div>
                <div class="tab-pane" id="tab_project_assign_users">
                    <div class="row">
                        <div class="col-md-12">
                            <p class="text-muted" style="margin-top: 0;">
                                <i class="fa fa-info-circle"></i> @lang('Assigned users are shown in Project Information above. Click the names to add or remove users.')
                            </p>
                        </div>
                    </div>
                </div>
                <div class="tab-pane" id="tab_project_timeline">
                    <div class="row">
                        <div class="col-md-12">
                            @component('components.widget', ['class' => 'box-default', 'title' => __('Project activity timeline')])
                                <p class="text-muted" style="margin-top: 0;">@lang('Newest first: project, tasks, tickets, and comments across this project.')</p>
                                <ul class="project-timeline">
                                    @forelse(($project_timeline ?? collect()) as $ev)
                                        <li>
                                            <span class="timeline-dot" aria-hidden="true"></span>
                                            <div>
                                                <time>{{ $ev['at'] ? $ev['at']->format('d/m/Y H:i') : '—' }}</time>
                                                <div>
                                                    <i class="fa {{ $ev['icon'] ?? 'fa-circle' }} text-primary"></i>
                                                    <strong>{{ $ev['title'] ?? '' }}</strong>
                                                    @if(!empty($ev['detail']))
                                                        <div class="text-muted" style="margin-top: 4px;">{{ $ev['detail'] }}</div>
                                                    @endif
                                                    @if(!empty($ev['url']))
                                                        <div style="margin-top: 4px;"><a href="{{ $ev['url'] }}">@lang('View') &rarr;</a></div>
                                                    @endif
                                                </div>
                                            </div>
                                        </li>
                                    @empty
                                        <li class="text-muted">@lang('No activity to show.')</li>
                                    @endforelse
                                </ul>
                            @endcomponent
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="modal fade widget-modal" id="widget_shortcut_modal" tabindex="-1" role="dialog" aria-labelledby="projectViewWidgetModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('Close')"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="projectViewWidgetModalLabel">@lang('Project Dashboard Widgets')</h4>
            </div>
            <div class="modal-body">
                <button type="button" class="btn btn-primary btn-sm widget-show-all" style="margin-bottom:10px;"><i class="fa fa-eye"></i> @lang('Show All Widgets')</button>
                <div class="widget-category">
                    <h5 class="widget-category-title"><i class="fa fa-ticket"></i> @lang('Tickets')</h5>
                    <div class="widget-grid">
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="open_tickets_overview"><i class="fa fa-ticket"></i> @lang('Open Tickets Overview')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="ticket_status_chart"><i class="fa fa-pie-chart"></i> @lang('Ticket Status Chart')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="ticket_health_chart"><i class="fa fa-bar-chart"></i> @lang('Ticket Health Chart')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="ticket_health_list"><i class="fa fa-list-ul"></i> @lang('Ticket Health List')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="recent_tickets"><i class="fa fa-list"></i> @lang('Recent Tickets')</a>
                    </div>
                </div>
                <div class="widget-category">
                    <h5 class="widget-category-title"><i class="fa fa-tasks"></i> @lang('Tasks')</h5>
                    <div class="widget-grid">
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="inprogress_tasks_overview"><i class="fa fa-spinner"></i> @lang('In-Progress Tasks Overview')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="incomplete_tasks_overview"><i class="fa fa-tasks"></i> @lang('Incomplete Tasks Overview')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="task_status_chart"><i class="fa fa-pie-chart"></i> @lang('Task Status Chart')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="task_health_chart"><i class="fa fa-bar-chart"></i> @lang('Task Health Chart')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="task_health_list"><i class="fa fa-list-ul"></i> @lang('Task Health List')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="recent_tasks"><i class="fa fa-list"></i> @lang('Recent Tasks')</a>
                    </div>
                </div>
                <div class="widget-category">
                    <h5 class="widget-category-title"><i class="fa fa-folder-open"></i> @lang('Projects')</h5>
                    <div class="widget-grid">
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="cards_summary"><i class="fa fa-th-large"></i> @lang('Summary Cards')</a>
                        <a href="#" class="widget-shortcut-card widget-shortcut" data-widget-key="project_tags_cloud"><i class="fa fa-cloud"></i> @lang('Task Tags Cloud')</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@can('project_task.create')
<!-- Add Task Modal -->
<div class="modal fade" id="addTaskModal" tabindex="-1" role="dialog" aria-labelledby="addTaskModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            {!! Form::open(['url' => action([\App\Http\Controllers\ProjectChecklistController::class, 'addTask'], $project->id), 'method' => 'post', 'id' => 'add_task_form', 'files' => true]) !!}
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="addTaskModalLabel">@lang('Add Task')</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        {!! Form::label('user_ids', __('Assigned To') . ':') !!}
                        {!! Form::select('user_ids[]', $users, auth()->user()->id, ['class' => 'form-control select2', 'multiple', 'id' => 'task_user_ids', 'style' => 'width: 100%;']) !!}
                        <script type="application/json" id="project_task_user_meta_json">{!! json_encode($task_user_meta ?? [], JSON_UNESCAPED_UNICODE) !!}</script>
                        <script type="application/json" id="project_kras_by_designation_json">{!! json_encode($kras_by_designation ?? [], JSON_UNESCAPED_UNICODE) !!}</script>
                    </div>
                    <div class="form-group">
                        {!! Form::label('task_department_display', __('Department') . ':') !!}
                        <input type="text" id="task_department_display" class="form-control" readonly placeholder="@lang('Auto-fetched from Assigned To')">
                    </div>
                    <div class="form-group">
                        {!! Form::label('task_name', __('Task Name') . ':*') !!}
                        {!! Form::text('task_name', null, ['class' => 'form-control', 'required', 'placeholder' => __('Enter task name')]) !!}
                    </div>
                    <div class="form-group">
                        {!! Form::label('task_category', __('Task Category')) !!}
                        {!! Form::select('task_category', [
                            '' => __('Please Select'),
                            'Digital Marketing' => 'Digital Marketing',
                            'Website' => 'Website',
                            'Strategy' => 'Strategy',
                            'Content Writing' => 'Content Writing',
                            'Content Creation' => 'Content Creation',
                            'Content Editing' => 'Content Editing',
                            'Content Posting' => 'Content Posting',
                            'Meta/Google Ads' => 'Meta/Google Ads',
                            'IT' => 'IT',
                        ], '', ['class' => 'form-control']) !!}
                    </div>
                    <div class="form-group">
                        {!! Form::label('project_task_kra_select', 'KRA:') !!}
                        {!! Form::select('kra_area_select', $project_kras ?? [], null, ['class' => 'form-control select2', 'id' => 'project_task_kra_select', 'placeholder' => __('messages.please_select'), 'style' => 'width: 100%;']) !!}
                    </div>
                    <div class="form-group">
                        {!! Form::label('project_task_kra_kpi_id', 'KPI:') !!}
                        <select name="kra_kpi_id" id="project_task_kra_kpi_id" class="form-control select2" style="width: 100%;">
                            <option value="">@lang('messages.please_select')</option>
                        </select>
                        <script type="application/json" id="project_kpis_by_kra_json">{!! json_encode($project_kpis_by_kra ?? [], JSON_UNESCAPED_UNICODE) !!}</script>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                {!! Form::label('start_date', __('Start Date') . ' & ' . __('Time')) !!}
                                {!! Form::text('start_date', null, ['class' => 'form-control task-datetime-picker', 'id' => 'start_date', 'placeholder' => __('Select start date'), 'readonly']) !!}
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                {!! Form::label('end_date', __('End Date') . ' & ' . __('Time')) !!}
                                {!! Form::text('end_date', null, ['class' => 'form-control task-datetime-picker', 'id' => 'end_date', 'placeholder' => __('Select end date'), 'readonly']) !!}
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                {!! Form::label('due_date', __('Due Date')) !!}
                                <input type="date" name="due_date" id="due_date" class="form-control" value="">
                            </div>
                        </div>
                    </div>
                    @php
                        $modalWorkflowStatuses = $task_workflow_statuses ?? [
                            'incomplete' => 'Incomplete',
                            'inprogress' => 'Inprogress',
                            'complete' => 'Complete',
                            'in_review' => 'In review',
                            'correction_needed' => 'Correction Needed',
                            'to_be_tested' => 'To Be tested',
                            'cancelled' => 'Canclled',
                        ];
                    @endphp
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                {!! Form::label('priority', __('Priority')) !!}
                                {!! Form::select('priority', [
                                    'urgent' => __('Urgent'),
                                    'high' => __('High'),
                                    'medium' => __('Medium'),
                                    'low' => __('Low'),
                                ], 'medium', ['class' => 'form-control']) !!}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                {!! Form::label('add_workflow_status', __('Status')) !!}
                                <select name="workflow_status" id="add_workflow_status" class="form-control">
                                    @foreach($modalWorkflowStatuses as $statusKey => $statusLabel)
                                        @if($statusKey === 'complete' && empty($can_manage_task_status))
                                            @continue
                                        @endif
                                        <option value="{{ $statusKey }}" {{ $statusKey === 'incomplete' ? 'selected' : '' }}>{{ $statusLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="form-group" id="task_template_wrapper" style="display:none;">
                        {!! Form::label('task_template', __('Task Template') . ':') !!}
                        {!! Form::select('task_template', [
                            'Video editor' => 'Video editor',
                            'graphics designer' => 'graphics designer',
                            'content writter' => 'content writter',
                            'sharing' => 'sharing',
                            'News' => 'News',
                        ], null, ['class' => 'form-control', 'id' => 'task_template', 'placeholder' => __('Select task template')]) !!}
                    </div>
                    <div id="task_news_template_fields" style="display:none;">
                        <div class="row">
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_news_event_date', 'Event Date') !!}{!! Form::text('template_news_event_date', null, ['class' => 'form-control', 'id' => 'template_news_event_date']) !!}</div></div>
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_news_place', 'Place') !!}{!! Form::text('template_news_place', null, ['class' => 'form-control', 'id' => 'template_news_place']) !!}</div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_news_dist', 'Dist.') !!}{!! Form::text('template_news_dist', null, ['class' => 'form-control', 'id' => 'template_news_dist']) !!}</div></div>
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_news_block', 'Block') !!}{!! Form::text('template_news_block', null, ['class' => 'form-control', 'id' => 'template_news_block']) !!}</div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_news_assembly_name', 'Assembly Name') !!}{!! Form::text('template_news_assembly_name', null, ['class' => 'form-control', 'id' => 'template_news_assembly_name']) !!}</div></div>
                        </div>
                    </div>
                    <div id="task_video_template_fields" style="display:none;">
                        <div class="row">
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_video_place', 'Place') !!}{!! Form::text('template_video_place', null, ['class' => 'form-control', 'id' => 'template_video_place']) !!}</div></div>
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_video_date', 'Date') !!}{!! Form::text('template_video_date', null, ['class' => 'form-control', 'id' => 'template_video_date']) !!}</div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_video_program_name', 'Program Name') !!}{!! Form::text('template_video_program_name', null, ['class' => 'form-control', 'id' => 'template_video_program_name']) !!}</div></div>
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_video_total_video_lenth', 'Total video lenth') !!}{!! Form::text('template_video_total_video_lenth', null, ['class' => 'form-control', 'id' => 'template_video_total_video_lenth']) !!}</div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_video_edit_from', 'Edit from') !!}{!! Form::text('template_video_edit_from', null, ['class' => 'form-control', 'id' => 'template_video_edit_from']) !!}</div></div>
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_video_edit_to', 'Edit to') !!}{!! Form::text('template_video_edit_to', null, ['class' => 'form-control', 'id' => 'template_video_edit_to']) !!}</div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_video_color_grading', 'Color grading') !!}{!! Form::text('template_video_color_grading', null, ['class' => 'form-control', 'id' => 'template_video_color_grading']) !!}</div></div>
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_video_contras', 'Contras') !!}{!! Form::text('template_video_contras', null, ['class' => 'form-control', 'id' => 'template_video_contras']) !!}</div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_video_light', 'Light') !!}{!! Form::text('template_video_light', null, ['class' => 'form-control', 'id' => 'template_video_light']) !!}</div></div>
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_video_voice_over', 'Voice over') !!}{!! Form::text('template_video_voice_over', null, ['class' => 'form-control', 'id' => 'template_video_voice_over']) !!}</div></div>
                        </div>
                    </div>
                    <div id="task_graphics_template_fields" style="display:none;">
                        <div class="row">
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_graphics_topic_heading', 'Topic/heading') !!}{!! Form::text('template_graphics_topic_heading', null, ['class' => 'form-control', 'id' => 'template_graphics_topic_heading']) !!}</div></div>
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_graphics_color_theme', 'Color Theme') !!}{!! Form::text('template_graphics_color_theme', null, ['class' => 'form-control', 'id' => 'template_graphics_color_theme']) !!}</div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_graphics_font_style', 'Font Style') !!}{!! Form::text('template_graphics_font_style', null, ['class' => 'form-control', 'id' => 'template_graphics_font_style']) !!}</div></div>
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_graphics_language', 'Language') !!}{!! Form::text('template_graphics_language', null, ['class' => 'form-control', 'id' => 'template_graphics_language']) !!}</div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group reference-links-block">
                                    <label>Reference Links</label>
                                    <div id="template_graphics_reference_links_wrap" class="reference-links-wrap"></div>
                                    <button type="button" class="btn btn-primary btn-sm btn-add-reference-link" data-wrap="#template_graphics_reference_links_wrap" data-name="template_graphics_reference_links[]"><i class="fa fa-plus"></i> Add link</button>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12"><div class="form-group">{!! Form::label('template_graphics_design_brief', 'Design Brief / Instructions') !!}{!! Form::textarea('template_graphics_design_brief', null, ['class' => 'form-control', 'id' => 'template_graphics_design_brief', 'rows' => 3]) !!}</div></div>
                        </div>
                    </div>
                    <div id="task_content_template_fields" style="display:none;">
                        <div class="row">
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_content_topic_title', 'Topic / Title') !!}{!! Form::text('template_content_topic_title', null, ['class' => 'form-control', 'id' => 'template_content_topic_title']) !!}</div></div>
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_content_content_type', 'Content Type') !!}{!! Form::text('template_content_content_type', null, ['class' => 'form-control', 'id' => 'template_content_content_type', 'placeholder' => 'Blog, Caption, Script, Article, Ad Copy']) !!}</div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_content_platform', 'Platform') !!}{!! Form::text('template_content_platform', null, ['class' => 'form-control', 'id' => 'template_content_platform', 'placeholder' => 'Website, Instagram, Facebook, YouTube']) !!}</div></div>
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_content_language', 'Language') !!}{!! Form::text('template_content_language', null, ['class' => 'form-control', 'id' => 'template_content_language']) !!}</div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_content_word_limit', 'Word Limit') !!}{!! Form::text('template_content_word_limit', null, ['class' => 'form-control', 'id' => 'template_content_word_limit']) !!}</div></div>
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_content_target_audience', 'Target Audience') !!}{!! Form::text('template_content_target_audience', null, ['class' => 'form-control', 'id' => 'template_content_target_audience']) !!}</div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_content_keywords', 'Keywords') !!}{!! Form::text('template_content_keywords', null, ['class' => 'form-control', 'id' => 'template_content_keywords']) !!}</div></div>
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_content_tone_of_content', 'Tone of Content') !!}{!! Form::text('template_content_tone_of_content', null, ['class' => 'form-control', 'id' => 'template_content_tone_of_content', 'placeholder' => 'Professional, Casual, Emotional']) !!}</div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group reference-links-block">
                                    <label>Reference Links</label>
                                    <div id="template_content_reference_links_wrap" class="reference-links-wrap"></div>
                                    <button type="button" class="btn btn-primary btn-sm btn-add-reference-link" data-wrap="#template_content_reference_links_wrap" data-name="template_content_reference_links[]"><i class="fa fa-plus"></i> Add link</button>
                                </div>
                            </div>
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_content_competitor_reference', 'Competitor Reference') !!}{!! Form::text('template_content_competitor_reference', null, ['class' => 'form-control', 'id' => 'template_content_competitor_reference']) !!}</div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_content_hashtags_required', 'Hashtags Required') !!}{!! Form::text('template_content_hashtags_required', null, ['class' => 'form-control', 'id' => 'template_content_hashtags_required']) !!}</div></div>
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_content_content_purpose', 'Content Purpose') !!}{!! Form::text('template_content_content_purpose', null, ['class' => 'form-control', 'id' => 'template_content_content_purpose', 'placeholder' => 'Promotion, Awareness, Engagement']) !!}</div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-12"><div class="form-group">{!! Form::label('template_content_content_brief', 'Content Brief / Instructions') !!}{!! Form::textarea('template_content_content_brief', null, ['class' => 'form-control', 'id' => 'template_content_content_brief', 'rows' => 3]) !!}</div></div>
                        </div>
                    </div>
                    <div id="task_sharing_template_fields" style="display:none;">
                        <div class="row">
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_sharing_platform_name', 'Platform Name') !!}{!! Form::text('template_sharing_platform_name', null, ['class' => 'form-control', 'id' => 'template_sharing_platform_name', 'placeholder' => 'Facebook, Instagram, YouTube, Twitter, LinkedIn']) !!}</div></div>
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_sharing_post_type', 'Post Type') !!}{!! Form::text('template_sharing_post_type', null, ['class' => 'form-control', 'id' => 'template_sharing_post_type', 'placeholder' => 'Image, Reel, Video, Story, Carousel']) !!}</div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_sharing_post_title_campaign', 'Post Title / Campaign Name') !!}{!! Form::text('template_sharing_post_title_campaign', null, ['class' => 'form-control', 'id' => 'template_sharing_post_title_campaign']) !!}</div></div>
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_sharing_caption_status', 'Caption Status') !!}{!! Form::text('template_sharing_caption_status', null, ['class' => 'form-control', 'id' => 'template_sharing_caption_status']) !!}</div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_sharing_hashtags', 'Hashtags') !!}{!! Form::text('template_sharing_hashtags', null, ['class' => 'form-control', 'id' => 'template_sharing_hashtags']) !!}</div></div>
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_sharing_mentions_tags', 'Mentions / Tags') !!}{!! Form::text('template_sharing_mentions_tags', null, ['class' => 'form-control', 'id' => 'template_sharing_mentions_tags']) !!}</div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_sharing_posting_date_time', 'Posting Date & Time') !!}{!! Form::text('template_sharing_posting_date_time', null, ['class' => 'form-control', 'id' => 'template_sharing_posting_date_time']) !!}</div></div>
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_sharing_scheduled_or_manual', 'Scheduled or Manual Post') !!}{!! Form::text('template_sharing_scheduled_or_manual', null, ['class' => 'form-control', 'id' => 'template_sharing_scheduled_or_manual', 'placeholder' => 'Scheduled / Manual']) !!}</div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_sharing_thumbnail_cover_added', 'Thumbnail / Cover Added') !!}{!! Form::text('template_sharing_thumbnail_cover_added', null, ['class' => 'form-control', 'id' => 'template_sharing_thumbnail_cover_added', 'placeholder' => 'Yes / No']) !!}</div></div>
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_sharing_cta_link_added', 'CTA/LINK Added') !!}{!! Form::text('template_sharing_cta_link_added', null, ['class' => 'form-control', 'id' => 'template_sharing_cta_link_added']) !!}</div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_sharing_shared_groups_pages_count', 'Shared Groups / Pages Count') !!}{!! Form::text('template_sharing_shared_groups_pages_count', null, ['class' => 'form-control', 'id' => 'template_sharing_shared_groups_pages_count']) !!}</div></div>
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_sharing_boost_required', 'Boost Required') !!}{!! Form::text('template_sharing_boost_required', null, ['class' => 'form-control', 'id' => 'template_sharing_boost_required', 'placeholder' => 'Yes / No']) !!}</div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_sharing_boost_budget', 'Boost Budget') !!}{!! Form::text('template_sharing_boost_budget', null, ['class' => 'form-control', 'id' => 'template_sharing_boost_budget']) !!}</div></div>
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_sharing_audience_target', 'Audience Target') !!}{!! Form::text('template_sharing_audience_target', null, ['class' => 'form-control', 'id' => 'template_sharing_audience_target']) !!}</div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group">{!! Form::label('template_sharing_posting_status', 'Posting Status') !!}{!! Form::text('template_sharing_posting_status', null, ['class' => 'form-control', 'id' => 'template_sharing_posting_status']) !!}</div></div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="task_tag_names">@lang('Tags'):</label>
                        <select name="tag_names[]" id="task_tag_names" class="form-control select2" multiple style="width:100%;">
                            @foreach(($task_tag_options ?? []) as $tag_name => $tag_label)
                                <option value="{{ (string) $tag_name }}" data-color="{{ ($task_tag_colors[$tag_name] ?? '#3c8dbc') }}">{{ (string) $tag_label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        {!! Form::label('task_file', __('Upload File') . ':') !!}
                        {!! Form::file('task_file', ['class' => 'form-control']) !!}
                    </div>
                    <div id="task_template_common_fields" style="display:none;">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="template_raw_data_link">Raw Data Link</label>
                                    <input type="text" name="template_raw_data_link" id="template_raw_data_link" class="form-control" placeholder="https://">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="template_final_data_link">Final Data Link</label>
                                    <input type="text" name="template_final_data_link" id="template_final_data_link" class="form-control" placeholder="https://">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="remark" id="add_task_remark_label">@lang('Task Description')</label>
                        {!! Form::textarea('remark', null, ['class' => 'form-control', 'rows' => 3, 'id' => 'remark', 'placeholder' => __('Enter task description')]) !!}
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.cancel')</button>
                    <button type="submit" class="btn btn-primary" id="add_task_submit_btn">@lang('messages.save')</button>
                </div>
            {!! Form::close() !!}
        </div>
    </div>
</div>
@endcan

@can('project_task.update')
<!-- Edit Task Modal -->
<div class="modal fade" id="editTaskModal" tabindex="-1" role="dialog" aria-labelledby="editTaskModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="editTaskModalLabel">@lang('Edit Task')</h4>
            </div>
            <form id="edit_task_form" onsubmit="return handleEditTaskSubmit(event);">
                <div class="modal-body">
                    <input type="hidden" name="task_id" id="edit_task_id">

                    <div class="form-group">
                        <label for="edit_task_name">@lang('Task Name')</label>
                        <input type="text" class="form-control" name="task_name" id="edit_task_name" required>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="edit_start_date">@lang('Start Date') & @lang('Time')</label>
                                <input type="text" class="form-control task-datetime-picker" name="start_date" id="edit_start_date" placeholder="@lang('Select start date')" readonly>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="edit_end_date">@lang('End Date') & @lang('Time')</label>
                                <input type="text" class="form-control task-datetime-picker" name="end_date" id="edit_end_date" placeholder="@lang('Select end date')" readonly>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="edit_due_date">@lang('Due Date')</label>
                                <input type="date" class="form-control" name="due_date" id="edit_due_date" value="">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="edit_user_id">@lang('Assigned To')</label>
                        <select class="form-control select2" name="user_ids[]" id="edit_user_ids" multiple style="width: 100%;">
                            @foreach($users as $user_id => $user_name)
                                <option value="{{ $user_id }}">{{ $user_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_task_template">@lang('Task Template')</label>
                        <select class="form-control" name="task_template" id="edit_task_template">
                            <option value="">@lang('Select task template')</option>
                            <option value="Video editor">Video editor</option>
                            <option value="graphics designer">graphics designer</option>
                            <option value="content writter">content writter</option>
                            <option value="sharing">sharing</option>
                            <option value="News">News</option>
                        </select>
                    </div>
                    <div id="edit_task_news_template_fields" style="display:none;">
                        <div class="row">
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_news_event_date">Event Date</label><input type="text" class="form-control" id="edit_template_news_event_date"></div></div>
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_news_place">Place</label><input type="text" class="form-control" id="edit_template_news_place"></div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_news_dist">Dist.</label><input type="text" class="form-control" id="edit_template_news_dist"></div></div>
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_news_block">Block</label><input type="text" class="form-control" id="edit_template_news_block"></div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_news_assembly_name">Assembly Name</label><input type="text" class="form-control" id="edit_template_news_assembly_name"></div></div>
                        </div>
                    </div>
                    <div id="edit_task_video_template_fields" style="display:none;">
                        <div class="row">
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_video_place">Place</label><input type="text" class="form-control" id="edit_template_video_place"></div></div>
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_video_date">Date</label><input type="text" class="form-control" id="edit_template_video_date"></div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_video_program_name">Program Name</label><input type="text" class="form-control" id="edit_template_video_program_name"></div></div>
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_video_total_video_lenth">Total video lenth</label><input type="text" class="form-control" id="edit_template_video_total_video_lenth"></div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_video_edit_from">Edit from</label><input type="text" class="form-control" id="edit_template_video_edit_from"></div></div>
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_video_edit_to">Edit to</label><input type="text" class="form-control" id="edit_template_video_edit_to"></div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_video_color_grading">Color grading</label><input type="text" class="form-control" id="edit_template_video_color_grading"></div></div>
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_video_contras">Contras</label><input type="text" class="form-control" id="edit_template_video_contras"></div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_video_light">Light</label><input type="text" class="form-control" id="edit_template_video_light"></div></div>
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_video_voice_over">Voice over</label><input type="text" class="form-control" id="edit_template_video_voice_over"></div></div>
                        </div>
                    </div>
                    <div id="edit_task_graphics_template_fields" style="display:none;">
                        <div class="row">
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_graphics_topic_heading">Topic/heading</label><input type="text" class="form-control" id="edit_template_graphics_topic_heading"></div></div>
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_graphics_color_theme">Color Theme</label><input type="text" class="form-control" id="edit_template_graphics_color_theme"></div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_graphics_font_style">Font Style</label><input type="text" class="form-control" id="edit_template_graphics_font_style"></div></div>
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_graphics_language">Language</label><input type="text" class="form-control" id="edit_template_graphics_language"></div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group reference-links-block">
                                    <label>Reference Links</label>
                                    <div id="edit_template_graphics_reference_links_wrap" class="reference-links-wrap"></div>
                                    <button type="button" class="btn btn-primary btn-sm btn-add-reference-link" data-wrap="#edit_template_graphics_reference_links_wrap" data-name=""><i class="fa fa-plus"></i> Add link</button>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12"><div class="form-group"><label for="edit_template_graphics_design_brief">Design Brief / Instructions</label><textarea class="form-control" id="edit_template_graphics_design_brief" rows="3"></textarea></div></div>
                        </div>
                    </div>
                    <div id="edit_task_content_template_fields" style="display:none;">
                        <div class="row">
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_content_topic_title">Topic / Title</label><input type="text" class="form-control" id="edit_template_content_topic_title"></div></div>
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_content_content_type">Content Type</label><input type="text" class="form-control" id="edit_template_content_content_type" placeholder="Blog, Caption, Script, Article, Ad Copy"></div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_content_platform">Platform</label><input type="text" class="form-control" id="edit_template_content_platform" placeholder="Website, Instagram, Facebook, YouTube"></div></div>
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_content_language">Language</label><input type="text" class="form-control" id="edit_template_content_language"></div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_content_word_limit">Word Limit</label><input type="text" class="form-control" id="edit_template_content_word_limit"></div></div>
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_content_target_audience">Target Audience</label><input type="text" class="form-control" id="edit_template_content_target_audience"></div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_content_keywords">Keywords</label><input type="text" class="form-control" id="edit_template_content_keywords"></div></div>
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_content_tone_of_content">Tone of Content</label><input type="text" class="form-control" id="edit_template_content_tone_of_content" placeholder="Professional, Casual, Emotional"></div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group reference-links-block">
                                    <label>Reference Links</label>
                                    <div id="edit_template_content_reference_links_wrap" class="reference-links-wrap"></div>
                                    <button type="button" class="btn btn-primary btn-sm btn-add-reference-link" data-wrap="#edit_template_content_reference_links_wrap" data-name=""><i class="fa fa-plus"></i> Add link</button>
                                </div>
                            </div>
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_content_competitor_reference">Competitor Reference</label><input type="text" class="form-control" id="edit_template_content_competitor_reference"></div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_content_hashtags_required">Hashtags Required</label><input type="text" class="form-control" id="edit_template_content_hashtags_required"></div></div>
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_content_content_purpose">Content Purpose</label><input type="text" class="form-control" id="edit_template_content_content_purpose" placeholder="Promotion, Awareness, Engagement"></div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-12"><div class="form-group"><label for="edit_template_content_content_brief">Content Brief / Instructions</label><textarea class="form-control" id="edit_template_content_content_brief" rows="3"></textarea></div></div>
                        </div>
                    </div>
                    <div id="edit_task_sharing_template_fields" style="display:none;">
                        <div class="row">
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_sharing_platform_name">Platform Name</label><input type="text" class="form-control" id="edit_template_sharing_platform_name" placeholder="Facebook, Instagram, YouTube, Twitter, LinkedIn"></div></div>
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_sharing_post_type">Post Type</label><input type="text" class="form-control" id="edit_template_sharing_post_type" placeholder="Image, Reel, Video, Story, Carousel"></div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_sharing_post_title_campaign">Post Title / Campaign Name</label><input type="text" class="form-control" id="edit_template_sharing_post_title_campaign"></div></div>
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_sharing_caption_status">Caption Status</label><input type="text" class="form-control" id="edit_template_sharing_caption_status"></div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_sharing_hashtags">Hashtags</label><input type="text" class="form-control" id="edit_template_sharing_hashtags"></div></div>
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_sharing_mentions_tags">Mentions / Tags</label><input type="text" class="form-control" id="edit_template_sharing_mentions_tags"></div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_sharing_posting_date_time">Posting Date & Time</label><input type="text" class="form-control" id="edit_template_sharing_posting_date_time"></div></div>
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_sharing_scheduled_or_manual">Scheduled or Manual Post</label><input type="text" class="form-control" id="edit_template_sharing_scheduled_or_manual" placeholder="Scheduled / Manual"></div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_sharing_thumbnail_cover_added">Thumbnail / Cover Added</label><input type="text" class="form-control" id="edit_template_sharing_thumbnail_cover_added" placeholder="Yes / No"></div></div>
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_sharing_cta_link_added">CTA/LINK Added</label><input type="text" class="form-control" id="edit_template_sharing_cta_link_added"></div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_sharing_shared_groups_pages_count">Shared Groups / Pages Count</label><input type="text" class="form-control" id="edit_template_sharing_shared_groups_pages_count"></div></div>
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_sharing_boost_required">Boost Required</label><input type="text" class="form-control" id="edit_template_sharing_boost_required" placeholder="Yes / No"></div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_sharing_boost_budget">Boost Budget</label><input type="text" class="form-control" id="edit_template_sharing_boost_budget"></div></div>
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_sharing_audience_target">Audience Target</label><input type="text" class="form-control" id="edit_template_sharing_audience_target"></div></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6"><div class="form-group"><label for="edit_template_sharing_posting_status">Posting Status</label><input type="text" class="form-control" id="edit_template_sharing_posting_status"></div></div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="edit_tag_names">@lang('Tags')</label>
                        <select class="form-control select2" name="tag_names[]" id="edit_tag_names" multiple style="width: 100%;">
                            @foreach(($task_tag_options ?? []) as $tag_name => $tag_label)
                                <option value="{{ (string) $tag_name }}" data-color="{{ ($task_tag_colors[$tag_name] ?? '#3c8dbc') }}">{{ (string) $tag_label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="edit_priority">@lang('Priority')</label>
                                <select class="form-control" name="priority" id="edit_priority">
                                    <option value="urgent">@lang('Urgent')</option>
                                    <option value="high">@lang('High')</option>
                                    <option value="medium">@lang('Medium')</option>
                                    <option value="low">@lang('Low')</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="edit_workflow_status">@lang('Status')</label>
                                <select class="form-control" name="workflow_status" id="edit_workflow_status">
                                    @foreach(($task_workflow_statuses ?? ['incomplete' => 'Incomplete', 'inprogress' => 'Inprogress', 'complete' => 'Complete', 'in_review' => 'In review', 'correction_needed' => 'Correction Needed', 'to_be_tested' => 'To Be tested', 'cancelled' => 'Canclled']) as $statusKey => $statusLabel)
                                        <option value="{{ $statusKey }}">{{ $statusLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="edit_task_category">@lang('Task Category')</label>
                        <select class="form-control" name="task_category" id="edit_task_category">
                            <option value="">@lang('Please Select')</option>
                            <option value="Digital Marketing">Digital Marketing</option>
                            <option value="Website">Website</option>
                            <option value="Strategy">Strategy</option>
                            <option value="Content Writing">Content Writing</option>
                            <option value="Content Creation">Content Creation</option>
                            <option value="Content Editing">Content Editing</option>
                            <option value="Content Posting">Content Posting</option>
                            <option value="Meta/Google Ads">Meta/Google Ads</option>
                            <option value="IT">IT</option>
                        </select>
                    </div>

                    <div id="edit_task_template_common_fields" style="display:none;">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="edit_template_raw_data_link">Raw Data Link</label>
                                    <input type="text" class="form-control" id="edit_template_raw_data_link" placeholder="https://">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="edit_template_final_data_link">Final Data Link</label>
                                    <input type="text" class="form-control" id="edit_template_final_data_link" placeholder="https://">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="edit_task_remark" id="edit_task_remark_label">@lang('Task Description')</label>
                        <textarea class="form-control" name="remark" id="edit_task_remark" rows="3" placeholder="@lang('Enter task description')"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.cancel')</button>
                    <button type="submit" class="btn btn-primary" id="edit_task_submit_btn">@lang('messages.save')</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

<!-- Task status timing modal -->
<div class="modal fade" id="taskStatusTimingModal" tabindex="-1" role="dialog" aria-labelledby="taskStatusTimingModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="taskStatusTimingModalLabel">@lang('Status Timing')</h4>
            </div>
            <div class="modal-body" id="task_status_timing_modal_body">
                <p class="text-center text-muted"><i class="fa fa-spinner fa-spin"></i> @lang('Loading...')</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.close')</button>
            </div>
        </div>
    </div>
</div>

<!-- Add Comment Modal -->
<div class="modal fade" id="addCommentModal" tabindex="-1" role="dialog" aria-labelledby="addCommentModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="addCommentModalLabel">@lang('Add Task Comment')</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <div id="comments-container" style="max-height: 300px; overflow-y: auto; margin-bottom: 20px; border: 1px solid #ddd; padding: 15px; border-radius: 5px;">
                            <p class="text-center text-muted">@lang('Loading comments...')</p>
                        </div>
                    </div>
                </div>
                {!! Form::open(['url' => '', 'method' => 'post', 'id' => 'add_comment_form', 'enctype' => 'multipart/form-data']) !!}
                    <input type="hidden" name="task_id" id="comment_task_id">
                    <div class="form-group">
                        {!! Form::label('comment', __('Day by Day Progress / Comment') . ':*') !!}
                        {!! Form::textarea('comment', null, ['class' => 'form-control', 'required', 'rows' => 5, 'placeholder' => __('Enter your progress update or comment...')]) !!}
                    </div>
                    <div class="form-group">
                        {!! Form::label('document', __('Attach Document') . ' (Optional)') !!}
                        {!! Form::file('document', ['class' => 'form-control', 'accept' => '.pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png']) !!}
                        <small class="help-block">@lang('Maximum file size: 10MB. Allowed formats: PDF, DOC, DOCX, XLS, XLSX, JPG, JPEG, PNG')</small>
                    </div>
                {!! Form::close() !!}
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.cancel')</button>
                <button type="button" class="btn btn-primary" id="submit_comment_btn">@lang('messages.save')</button>
            </div>
        </div>
    </div>
</div>

<!-- Timeline View Modal -->
<div class="modal fade" id="timelineModal" tabindex="-1" role="dialog" aria-labelledby="timelineModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="timelineModalLabel">@lang('Task Timeline')</h4>
            </div>
            <div class="modal-body">
                <div id="timeline-container">
                    <p class="text-center text-muted">@lang('Loading timeline...')</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.close')</button>
            </div>
        </div>
    </div>
</div>

@endsection

@section('javascript')
<script type="text/javascript">
    function projectSafeErrorMessage(response, fallbackText) {
        var fallback = fallbackText || '@lang("messages.something_went_wrong")';
        if (response && typeof response.msg === 'string' && response.msg.trim() !== '') {
            return response.msg;
        }
        return fallback;
    }

    function parseReferenceLinksFromFields(templateFields) {
        if (!templateFields) {
            return [''];
        }
        if (Array.isArray(templateFields.reference_links) && templateFields.reference_links.length) {
            var links = templateFields.reference_links.map(function (v) {
                return String(v || '').trim();
            }).filter(Boolean);
            return links.length ? links : [''];
        }
        var legacy = templateFields.reference_link;
        if (!legacy) {
            return [''];
        }
        if (Array.isArray(legacy) && legacy.length) {
            var legacyLinks = legacy.map(function (v) {
                return String(v || '').trim();
            }).filter(Boolean);
            return legacyLinks.length ? legacyLinks : [''];
        }
        var legacyText = String(legacy).trim();
        if (!legacyText) {
            return [''];
        }
        var splitLinks = legacyText.split(/\r?\n/).map(function (v) {
            return v.trim();
        }).filter(Boolean);
        return splitLinks.length ? splitLinks : [''];
    }

    function referenceLinkRowHtml(inputName, value) {
        var safeValue = $('<div>').text(value || '').html();
        var nameAttr = inputName ? ' name="' + inputName + '"' : '';
        return '<div class="reference-link-row">' +
            '<input type="text" class="form-control reference-link-input"' + nameAttr + ' value="' + safeValue + '" placeholder="https://">' +
            '<button type="button" class="btn-remove-reference-link" title="Remove link" aria-label="Remove link"><span class="reference-link-remove-x">&times;</span></button>' +
            '</div>';
    }

    function populateReferenceLinksWrap($wrap, inputName, links) {
        if (!$wrap || !$wrap.length) {
            return;
        }
        links = links && links.length ? links : [''];
        $wrap.empty();
        links.forEach(function (link) {
            $wrap.append(referenceLinkRowHtml(inputName, link));
        });
    }

    function collectReferenceLinksFromWrap($wrap) {
        var links = [];
        if (!$wrap || !$wrap.length) {
            return links;
        }
        $wrap.find('.reference-link-input').each(function () {
            var value = $.trim($(this).val() || '');
            if (value !== '') {
                links.push(value);
            }
        });
        return links;
    }

    function appendReferenceLinksToFormData(formData, fieldName, links) {
        if (!formData || !fieldName) {
            return;
        }
        if (typeof formData.delete === 'function') {
            formData.delete(fieldName);
        }
        links.forEach(function (link) {
            formData.append(fieldName, link);
        });
    }

    function toggleTaskFormSaving(mode, isSaving) {
        var $btn = mode === 'add' ? $('#add_task_submit_btn') : $('#edit_task_submit_btn');
        var $form = mode === 'add' ? $('#add_task_form') : $('#edit_task_form');
        if (!$btn.length || !$form.length) {
            return;
        }
        $form.data('submitting', isSaving ? 1 : 0);
        $btn.prop('disabled', !!isSaving);
        if (isSaving) {
            if (!$btn.data('orig-html')) {
                $btn.data('orig-html', $btn.html());
            }
            $btn.html('<i class="fa fa-spinner fa-spin"></i> @lang("Saving...")');
        } else {
            $btn.html($btn.data('orig-html') || '@lang("messages.save")');
        }
    }

    function loadExternalScriptOnce(src, globalName) {
        return new Promise(function(resolve, reject) {
            if (globalName && typeof window[globalName] !== 'undefined') {
                resolve();
                return;
            }
            var existing = document.querySelector('script[data-dynamic-src="' + src + '"]');
            if (existing) {
                existing.addEventListener('load', function() { resolve(); });
                existing.addEventListener('error', function() { reject(); });
                return;
            }
            var script = document.createElement('script');
            script.src = src;
            script.async = true;
            script.setAttribute('data-dynamic-src', src);
            script.onload = function() { resolve(); };
            script.onerror = function() { reject(); };
            document.body.appendChild(script);
        });
    }

    function ensureDashboardAssets(callback) {
        Promise.all([
            loadExternalScriptOnce('https://cdn.jsdelivr.net/npm/chart.js', 'Chart'),
            loadExternalScriptOnce('https://cdn.jsdelivr.net/npm/wordcloud@1.2.3/src/wordcloud2.js', 'WordCloud')
        ]).then(function() {
            if (typeof callback === 'function') {
                callback();
            }
        }).catch(function() {
            if (typeof callback === 'function') {
                callback();
            }
        });
    }

    var canManageTaskStatusInModal = @json(!empty($can_manage_task_status));

    function syncEditWorkflowStatusField(workflowStatus) {
        var $statusSelect = $('#edit_workflow_status');
        if (!$statusSelect.length) {
            return;
        }
        var targetStatus = (workflowStatus || 'incomplete').toString();
        if (targetStatus === 'canclled') {
            targetStatus = 'cancelled';
        }
        var $completeOption = $statusSelect.find('option[value="complete"]');

        if (!canManageTaskStatusInModal) {
            if (targetStatus === 'complete') {
                $completeOption.prop('disabled', false);
                $statusSelect.prop('disabled', true);
            } else {
                $completeOption.prop('disabled', true);
                $statusSelect.prop('disabled', false);
            }
        } else {
            $completeOption.prop('disabled', false);
            $statusSelect.prop('disabled', false);
        }

        if ($statusSelect.find('option[value="' + targetStatus + '"]').length === 0) {
            targetStatus = 'incomplete';
        }
        $statusSelect.val(targetStatus);
    }

    function syncTaskRowStatusUi(taskId, workflowStatus, statusBarText, statusBarBg) {
        if (!taskId || !workflowStatus) {
            return;
        }
        var $rowSelect = $('.task-workflow-status[data-task-id="' + taskId + '"]');
        if ($rowSelect.length) {
            if ($rowSelect.find('option[value="' + workflowStatus + '"]').length) {
                $rowSelect.val(workflowStatus).data('previous', workflowStatus);
            }
            var $tr = $rowSelect.closest('tr');
            var $bar = $tr.find('.task-status-bar');
            if ($bar.length) {
                if (statusBarText) {
                    $bar.text(statusBarText);
                }
                if (statusBarBg) {
                    $bar.css('background-color', statusBarBg);
                }
            }
            var $editBtn = $tr.find('.edit-task-btn');
            if ($editBtn.length) {
                $editBtn.data('workflowStatus', workflowStatus).attr('data-workflow-status', workflowStatus);
                $editBtn.data('status', workflowStatus === 'complete' ? 1 : 0).attr('data-status', workflowStatus === 'complete' ? 1 : 0);
            }
        }
    }

    // Define global function for edit modal - MUST be before $(document).ready
    function editTaskNow(taskData) {
        // Set all form values
        $('#edit_task_id').val(taskData.id);
        $('#edit_task_name').val(taskData.name);
        $('#edit_task_remark').val(taskData.remark);
        $('#edit_start_date').val(taskData.start_date);
        $('#edit_end_date').val(taskData.end_date);
        var pickedUsers = taskData.user_ids || taskData.user_id || [];
        if (!Array.isArray(pickedUsers)) {
            if (typeof pickedUsers === 'string' && pickedUsers.trim().indexOf('[') === 0) {
                try {
                    pickedUsers = JSON.parse(pickedUsers);
                } catch (err) {
                    pickedUsers = [pickedUsers];
                }
            } else {
                pickedUsers = [pickedUsers];
            }
        }
        pickedUsers = pickedUsers.map(function(v) { return String(v); }).filter(function(v) { return v !== ''; });
        $('#edit_user_ids').val(pickedUsers).trigger('change');
        $('#edit_priority').val(taskData.priority || 'medium');
        syncEditWorkflowStatusField(taskData.workflow_status || (taskData.status == 1 ? 'complete' : 'incomplete'));
        
        // Show modal
        $('#editTaskModal').modal('show');
    }

    function getTaskDateTimeFormat() {
        var dateFmt = (typeof moment_date_format !== 'undefined') ? moment_date_format : 'DD/MM/YYYY';
        var timeFmt = (typeof moment_time_format !== 'undefined') ? moment_time_format : 'HH:mm';
        return dateFmt + ' ' + timeFmt;
    }

    function formatTaskDateTimeForServer(value) {
        if (!value) {
            return '';
        }
        var fmt = getTaskDateTimeFormat();
        var parsed = moment(value, fmt, true);
        if (!parsed.isValid()) {
            parsed = moment(value, (typeof moment_date_format !== 'undefined') ? moment_date_format : 'DD/MM/YYYY', true);
        }
        if (!parsed.isValid()) {
            return value;
        }
        return parsed.format('YYYY-MM-DD HH:mm:ss');
    }

    function handleEditTaskSubmit(e) {
        if (e) e.preventDefault();
        try {
            if ($('#edit_task_form').data('submitting')) {
                return false;
            }
            var taskId = ($('#edit_task_id').val() || '').toString().trim();
            var taskName = $.trim($('#edit_task_name').val() || '');
            if (!taskId) {
                toastr.error('@lang("Task not found. Please close and open edit again.")');
                return false;
            }
            if (!taskName) {
                toastr.error('@lang("Task name is required")');
                $('#edit_task_name').focus();
                return false;
            }

            var startDate = formatTaskDateTimeForServer($('#edit_start_date').val());
            var endDate = formatTaskDateTimeForServer($('#edit_end_date').val());
            
            var data = {
                task_name: $('#edit_task_name').val(),
                remark: $('#edit_task_remark').val(),
                start_date: startDate,
                end_date: endDate,
                due_date: $('#edit_due_date').val(),
                user_ids: $('#edit_user_ids').val(),
                tag_names: $('#edit_tag_names').val(),
                tag_names_present: 1,
                priority: $('#edit_priority').val(),
                task_template: $('#edit_task_template').val(),
                template_video_place: $('#edit_template_video_place').val(),
                template_video_date: $('#edit_template_video_date').val(),
                template_video_program_name: $('#edit_template_video_program_name').val(),
                template_video_total_video_lenth: $('#edit_template_video_total_video_lenth').val(),
                template_video_edit_from: $('#edit_template_video_edit_from').val(),
                template_video_edit_to: $('#edit_template_video_edit_to').val(),
                template_video_color_grading: $('#edit_template_video_color_grading').val(),
                template_video_contras: $('#edit_template_video_contras').val(),
                template_video_light: $('#edit_template_video_light').val(),
                template_video_voice_over: $('#edit_template_video_voice_over').val(),
                template_graphics_topic_heading: $('#edit_template_graphics_topic_heading').val(),
                template_graphics_color_theme: $('#edit_template_graphics_color_theme').val(),
                template_graphics_font_style: $('#edit_template_graphics_font_style').val(),
                template_graphics_reference_links: collectReferenceLinksFromWrap($('#edit_template_graphics_reference_links_wrap')),
                template_graphics_language: $('#edit_template_graphics_language').val(),
                template_graphics_design_brief: $('#edit_template_graphics_design_brief').val(),
                template_content_topic_title: $('#edit_template_content_topic_title').val(),
                template_content_content_type: $('#edit_template_content_content_type').val(),
                template_content_platform: $('#edit_template_content_platform').val(),
                template_content_language: $('#edit_template_content_language').val(),
                template_content_word_limit: $('#edit_template_content_word_limit').val(),
                template_content_target_audience: $('#edit_template_content_target_audience').val(),
                template_content_keywords: $('#edit_template_content_keywords').val(),
                template_content_tone_of_content: $('#edit_template_content_tone_of_content').val(),
                template_content_reference_links: collectReferenceLinksFromWrap($('#edit_template_content_reference_links_wrap')),
                template_content_competitor_reference: $('#edit_template_content_competitor_reference').val(),
                template_content_hashtags_required: $('#edit_template_content_hashtags_required').val(),
                template_content_content_purpose: $('#edit_template_content_content_purpose').val(),
                template_content_content_brief: $('#edit_template_content_content_brief').val(),
                template_sharing_platform_name: $('#edit_template_sharing_platform_name').val(),
                template_sharing_post_type: $('#edit_template_sharing_post_type').val(),
                template_sharing_post_title_campaign: $('#edit_template_sharing_post_title_campaign').val(),
                template_sharing_caption_status: $('#edit_template_sharing_caption_status').val(),
                template_sharing_hashtags: $('#edit_template_sharing_hashtags').val(),
                template_sharing_mentions_tags: $('#edit_template_sharing_mentions_tags').val(),
                template_sharing_posting_date_time: $('#edit_template_sharing_posting_date_time').val(),
                template_sharing_scheduled_or_manual: $('#edit_template_sharing_scheduled_or_manual').val(),
                template_sharing_thumbnail_cover_added: $('#edit_template_sharing_thumbnail_cover_added').val(),
                template_sharing_cta_link_added: $('#edit_template_sharing_cta_link_added').val(),
                template_sharing_shared_groups_pages_count: $('#edit_template_sharing_shared_groups_pages_count').val(),
                template_sharing_boost_required: $('#edit_template_sharing_boost_required').val(),
                template_sharing_boost_budget: $('#edit_template_sharing_boost_budget').val(),
                template_sharing_audience_target: $('#edit_template_sharing_audience_target').val(),
                template_sharing_posting_status: $('#edit_template_sharing_posting_status').val(),
                template_raw_data_link: $('#edit_template_raw_data_link').val(),
                template_final_data_link: $('#edit_template_final_data_link').val(),
                template_news_event_date: $('#edit_template_news_event_date').val(),
                template_news_place: $('#edit_template_news_place').val(),
                template_news_dist: $('#edit_template_news_dist').val(),
                template_news_block: $('#edit_template_news_block').val(),
                template_news_assembly_name: $('#edit_template_news_assembly_name').val(),
                _token: $('meta[name="csrf-token"]').attr('content')
            };
            if ($('#edit_workflow_status').length && !$('#edit_workflow_status').is(':disabled')) {
                data.workflow_status = $('#edit_workflow_status').val();
            }

            toggleTaskFormSaving('edit', true);
            $.ajax({
                url: '{{ url("project-tasks") }}/' + taskId + '/update',
                method: 'POST',
                dataType: 'json',
                data: data,
                success: function(response) {
                    if (response && response.success) {
                        toastr.success(response.msg);
                        syncTaskRowStatusUi(taskId, response.task_status_text || data.workflow_status, response.task_update_text, response.task_update_bg);
                        $('#editTaskModal').modal('hide');
                        if (window.project_tasks_table) {
                            window.project_tasks_table.ajax.reload(null, false);
                        }
                    } else {
                        toastr.error(projectSafeErrorMessage(response));
                    }
                },
                error: function(xhr) {
                    var errorMsg = '@lang("messages.something_went_wrong")';
                    if (xhr.responseJSON && xhr.responseJSON.msg) {
                        errorMsg = xhr.responseJSON.msg;
                    }
                    toastr.error(errorMsg);
                },
                complete: function() {
                    toggleTaskFormSaving('edit', false);
                }
            });
        } catch (err) {
            alert("JS Error: " + err.message + "\nStack: " + err.stack);
            console.error(err);
        }
        return false;
    }

    $(document).ready(function() {
        // Keep Project Information below the project tabs so it appears under
        // the task table while remaining available on the other project tabs.
        $('#project_info_section').insertAfter('#project_view_detail_tab_content');

        populateReferenceLinksWrap($('#template_graphics_reference_links_wrap'), 'template_graphics_reference_links[]', ['']);
        populateReferenceLinksWrap($('#template_content_reference_links_wrap'), 'template_content_reference_links[]', ['']);
        populateReferenceLinksWrap($('#edit_template_graphics_reference_links_wrap'), '', ['']);
        populateReferenceLinksWrap($('#edit_template_content_reference_links_wrap'), '', ['']);

        $(document).on('click', '.btn-add-reference-link', function () {
            var wrapSelector = $(this).data('wrap');
            var inputName = $(this).data('name') || '';
            var $wrap = $(wrapSelector);
            if ($wrap.length) {
                $wrap.append(referenceLinkRowHtml(inputName, ''));
            }
        });

        $(document).on('click', '.btn-remove-reference-link', function () {
            var $wrap = $(this).closest('.reference-links-wrap');
            var $row = $(this).closest('.reference-link-row');
            if ($wrap.find('.reference-link-row').length > 1) {
                $row.remove();
            } else {
                $row.find('.reference-link-input').val('');
            }
        });

        $(document).on('change', '.project-status-manual-select', function() {
            var $select = $(this);
            var projectId = $select.data('project-id');
            var manualStatus = $select.val() || '';
            if (!projectId) {
                return;
            }
            var updateUrl = '{{ route("project-checklists.manual-status", ["id" => "__ID__"]) }}'.replace('__ID__', projectId);
            $.ajax({
                method: 'POST',
                url: updateUrl,
                dataType: 'json',
                data: {
                    manual_status: manualStatus,
                    _token: $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (response && response.success) {
                        if (typeof toastr !== 'undefined') {
                            toastr.success(response.msg || '{{ __("Project status updated successfully") }}');
                        }
                    } else if (typeof toastr !== 'undefined') {
                        toastr.error((response && response.msg) ? response.msg : '{{ __("messages.something_went_wrong") }}');
                    }
                },
                error: function(xhr) {
                    if (typeof toastr !== 'undefined') {
                        var errMsg = '{{ __("messages.something_went_wrong") }}';
                        if (xhr && xhr.responseJSON && xhr.responseJSON.msg) {
                            errMsg = xhr.responseJSON.msg;
                        }
                        toastr.error(errMsg);
                    }
                }
            });
        });

        // Project life cycle: collapse (view all) + search (single task)
        (function() {
            var $toggle = $('.project-lifecycle-toggle');
            var $panel = $('#project_lifecycle_body');
            var $chevron = $('.project-lifecycle-chevron');
            var $chart = $('#plc_lifecycle_chart');
            var $noResults = $('#plc_no_results');
            var $search = $('#plc_search_input');
            if (!$toggle.length || !$panel.length) {
                return;
            }

            var animMs = 280;
            var animating = false;
            var plcExpanded = false;

            function setExpandedUi(isOpen) {
                $toggle.attr('aria-expanded', isOpen ? 'true' : 'false');
                $chevron.toggleClass('fa-chevron-up', isOpen).toggleClass('fa-chevron-down', !isOpen);
            }

            function isSearchActive() {
                return (($search.val() || '').toLowerCase().trim() !== '');
            }

            function applyPlcView() {
                var val = ($search.val() || '').toLowerCase().trim();
                var searchActive = val !== '';

                if (searchActive) {
                    var matchCount = 0;
                    $('.plc-node').each(function() {
                        var name = ($(this).attr('data-name') || '').toLowerCase();
                        var code = ($(this).attr('data-code') || '').toLowerCase();
                        var isMatch = name.indexOf(val) !== -1 || code.indexOf(val) !== -1;
                        $(this).toggle(isMatch);
                        if (isMatch) {
                            matchCount++;
                        }
                    });
                    $('.plc-connector').hide();

                    if (!$panel.is(':visible')) {
                        $panel.stop(true, true).slideDown(animMs, function() {
                            setExpandedUi(plcExpanded);
                        });
                    }

                    if (matchCount > 0) {
                        $chart.show();
                        $noResults.hide();
                    } else {
                        $chart.hide();
                        $noResults.show();
                    }
                    return;
                }

                $noResults.hide();

                if (plcExpanded) {
                    $('.plc-node').show();
                    $('.plc-connector').show();
                    $chart.show();
                    if (!$panel.is(':visible')) {
                        $panel.stop(true, true).slideDown(animMs);
                    }
                } else {
                    $panel.stop(true, true).slideUp(animMs);
                    $('.plc-node').show();
                    $('.plc-connector').hide();
                }
            }

            function toggleLifecyclePanel() {
                if (animating) {
                    return;
                }
                animating = true;
                plcExpanded = !plcExpanded;
                setExpandedUi(plcExpanded);

                if (plcExpanded) {
                    $search.val('');
                    $noResults.hide();
                    $('.plc-node').show();
                    $('.plc-connector').show();
                    $chart.show();
                    $panel.stop(true, true).slideDown(animMs, function() {
                        animating = false;
                    });
                } else {
                    $panel.stop(true, true).slideUp(animMs, function() {
                        animating = false;
                    });
                }
            }

            $toggle.on('click', function(e) {
                e.preventDefault();
                toggleLifecyclePanel();
            });
            $toggle.on('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    toggleLifecyclePanel();
                }
            });

            $search.on('input', function() {
                if (isSearchActive()) {
                    plcExpanded = false;
                    setExpandedUi(false);
                }
                applyPlcView();
            });

            setExpandedUi(false);
            $('.plc-connector').hide();
        })();

        function safeErrorMessage(response, fallbackText) {
            var fallback = fallbackText || '@lang("messages.something_went_wrong")';
            if (response && typeof response.msg === 'string' && response.msg.trim() !== '') {
                return response.msg;
            }
            return fallback;
        }

        // Assigned Users Edit Functionality
        $('#assigned_users_display').on('click', function() {
            $(this).hide();
            $('#assigned_users_edit').show();
            
            // Destroy existing select2 if any
            if ($('#assigned_users_select').hasClass('select2-hidden-accessible')) {
                $('#assigned_users_select').select2('destroy');
            }
            
            // Initialize select2 with proper configuration
            $('#assigned_users_select').select2({
                dropdownParent: $('#project_assign_users_section'),
                width: '100%',
                closeOnSelect: true
            });
            
            // Force close dropdown on select
            $('#assigned_users_select').on('select2:select', function (e) {
                var $select = $(this);
                // Small delay to allow selection to complete
                setTimeout(function() {
                    $select.select2('close');
                }, 10);
            });
        });
        
        $('#cancel_assigned_users').on('click', function() {
            $('#assigned_users_edit').hide();
            $('#assigned_users_display').show();
        });
        
        $('#save_assigned_users').on('click', function() {
            var selectedUsers = $('#assigned_users_select').val();
            var btn = $(this);
            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> @lang("Saving...")');
            
            $.ajax({
                url: '{{ action([\App\Http\Controllers\ProjectChecklistController::class, "updateAssignedUsers"], [$project->id]) }}',
                method: 'POST',
                data: {
                    assigned_users: selectedUsers || [],
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.success) {
                        toastr.success(response.msg);
                        // Update display
                        if (response.user_names && response.user_names.length > 0) {
                            $('#assigned_users_display').html(response.user_names.join(', '));
                        } else {
                            $('#assigned_users_display').html('<span class="text-muted">@lang("Click to assign users")</span>');
                        }
                        $('#assigned_users_edit').hide();
                        $('#assigned_users_display').show();
                    } else {
                        toastr.error(safeErrorMessage(response));
                    }
                    btn.prop('disabled', false).html('<i class="fa fa-save"></i> @lang("Save")');
                },
                error: function(xhr) {
                    var errorMsg = '@lang("Something went wrong. Please try again.")';
                    if (xhr.responseJSON && xhr.responseJSON.msg) {
                        errorMsg = xhr.responseJSON.msg;
                    }
                    toastr.error(errorMsg);
                    btn.prop('disabled', false).html('<i class="fa fa-save"></i> @lang("Save")');
                }
            });
        });
        var projectName = {!! json_encode($project->project_name) !!};
        var projectFileName = {!! json_encode(\Illuminate\Support\Str::slug($project->project_name)) !!};
        
        // Initialize DataTable for project tasks with server-side processing
        window.project_tasks_table = $('#project_tasks_table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'show'], [$project->id]) }}",
                type: 'GET',
                data: function(d) {
                    d.status_filter = $('#task_status_filter').val();
                    d.tag_id = $('#tag_filter').val();
                    d.user_filter = $('#task_user_filter').val();
                },
                error: function(xhr) {
                    if ((xhr && xhr.status === 0) || (xhr && xhr.statusText === 'abort')) {
                        return;
                    }
                    var errorMsg = '@lang("Unable to load tasks. Please refresh and try again.")';
                    if (xhr.responseJSON && xhr.responseJSON.msg) {
                        errorMsg = xhr.responseJSON.msg;
                    }
                    toastr.error(errorMsg);
                }
            },
            drawCallback: function(settings) {},
            columns: [
                { data: 'sr_no', name: 'sr_no', orderable: false, searchable: false },
                { data: 'task_name', name: 'task_name' },
                { data: 'status', name: 'status', orderable: false, searchable: false },
                { data: 'priority', name: 'priority', orderable: false, searchable: false },
                { data: 'start_date', name: 'start_date', orderable: false, searchable: false },
                { data: 'end_date', name: 'end_date', orderable: false, searchable: false },
                { data: 'due_date', name: 'due_date', orderable: false, searchable: false },
                { data: 'user_name', name: 'user_name', orderable: false, searchable: false },
                { data: 'department', name: 'department', orderable: false, searchable: false },
                { data: 'task_update', name: 'task_update', orderable: false, searchable: false },
                { data: 'remark', name: 'remark', orderable: false, searchable: false },
                { data: 'timeline', name: 'timeline', orderable: false, searchable: false },
                { data: 'file', name: 'file', orderable: false, searchable: false },
                { data: 'status_timing', name: 'status_timing', orderable: false, searchable: false },
                { data: 'action', name: 'action', orderable: false, searchable: false }
            ],
            pageLength: 10,
            lengthMenu: [10, 25, 50, 100, 250, 500],
            order: [[1, 'asc']], // Order by Task Name
            dom: 'Blfrtip',
            buttons: [
                {
                    extend: 'excelHtml5',
                    title: projectName,
                    filename: projectFileName,
                    exportOptions: {
                        // Export Sr No, Task Name, Status, Priority, Start Date, End Date, Due Date, User Name, Department, Task-Update, Remark and Timeline (exclude Action column)
                        columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11],
                        format: {
                            body: function (data, row, column, node) {
                                // Convert the Status checkbox HTML into human-readable text for export
                                if (column === 2) {
                                    var wrapper = $('<div>').html(data);
                                    var selectedStatusText = wrapper.find('select option:selected').text();
                                    if (selectedStatusText) {
                                        var badges = wrapper.find('.label').map(function() { return $(this).text().trim(); }).get().join(', ');
                                        return badges ? (selectedStatusText + ' (' + badges + ')') : selectedStatusText;
                                    }
                                }
                                // For other columns, strip HTML and return text
                                var txt = $('<div>').html(data).text();
                                return txt;
                            }
                        }
                    }
                },
                {
                    extend: 'csvHtml5',
                    title: projectName,
                    filename: projectFileName,
                    exportOptions: {
                        // Export Sr No, Task Name, Status, Priority, Start Date, End Date, Due Date, User Name, Department, Task-Update, Remark and Timeline (exclude Action column)
                        columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11],
                        format: {
                            body: function (data, row, column, node) {
                                if (column === 2) {
                                    var wrapper = $('<div>').html(data);
                                    var selectedStatusText = wrapper.find('select option:selected').text();
                                    if (selectedStatusText) {
                                        var badges = wrapper.find('.label').map(function() { return $(this).text().trim(); }).get().join(', ');
                                        return badges ? (selectedStatusText + ' (' + badges + ')') : selectedStatusText;
                                    }
                                }
                                var txt = $('<div>').html(data).text();
                                return txt;
                            }
                        }
                    }
                }
            ],
            language: {
                processing: 'Loading tasks...',
                lengthMenu: 'Show _MENU_ tasks per page',
                info: 'Showing _START_ to _END_ of _TOTAL_ tasks',
                infoEmpty: 'No tasks available',
                infoFiltered: '(filtered from _MAX_ total tasks)',
                search: 'Search tasks:',
                paginate: {
                    first: 'First',
                    last: 'Last',
                    next: 'Next',
                    previous: 'Previous'
                }
            }
        });

        // Custom entries per page control
        $('#entries_per_page').on('change', function() {
            var pageLength = parseInt($(this).val());
            window.project_tasks_table.page.len(pageLength).draw();
        });

        // Task status filter
        $('#task_status_filter').on('change', function() {
            window.project_tasks_table.draw();
        });

        // Tag filter
        $('#tag_filter').on('change', function() {
            window.project_tasks_table.draw();
        });

        // User filter
        $('#task_user_filter').on('change', function() {
            window.project_tasks_table.draw();
        });
        // Sync the custom dropdown with DataTable's length menu
        window.project_tasks_table.on('length.dt', function(e, settings, len) {
            $('#entries_per_page').val(len);
        });

        // Double-click to edit tags or assigned users in column directly
        $(document).on('dblclick', '#project_tasks_table tbody td', function() {
            var colIdx = $(this).index();
            if (colIdx === 1 || colIdx === 7) { // Task Name (contains tags) or User Name
                var $row = $(this).closest('tr');
                var $editBtn = $row.find('.edit-task-btn');
                if ($editBtn.length) {
                    $editBtn.trigger('click');
                    // Automatically focus and open the relevant select2 dropdown
                    setTimeout(function() {
                        if (colIdx === 1) { // Task Name -> Focus Tags
                            $('#edit_tag_names').select2('open');
                        } else if (colIdx === 7) { // User Name -> Focus Assigned Users
                            $('#edit_user_ids').select2('open');
                        }
                    }, 500); // 500ms delay to let the modal load and select2 initialize
                }
            }
        });

        // Show tooltip on hover
        $(document).on('mouseenter', '#project_tasks_table tbody td', function() {
            var colIdx = $(this).index();
            if (colIdx === 1 || colIdx === 7) {
                $(this).attr('title', 'Double click to edit');
            }
        });

        $(document).on('click', '.edit-task-btn', function(e) {
            e.preventDefault();
            var $b = $(this);
            var taskId = $b.data('taskId');
            $('#edit_task_id').val(taskId);
            $('#edit_task_name').val($b.data('taskName'));
            $('#edit_task_remark').val($b.data('remark'));
            $('#edit_priority').val($b.data('priority') || 'medium');
            var liveRowWorkflowStatus = $('.task-workflow-status[data-task-id="' + taskId + '"]').val();
            var resolvedWorkflowStatus = liveRowWorkflowStatus || $b.data('workflowStatus') || ($b.data('status') == 1 ? 'complete' : 'incomplete');
            syncEditWorkflowStatusField(resolvedWorkflowStatus);
            $('#edit_task_template').val($b.data('taskTemplate') || '');
            var templateFields = $b.data('taskTemplateFields') || {};
            if (typeof templateFields === 'string') {
                try {
                    templateFields = JSON.parse(templateFields);
                } catch (err) {
                    templateFields = {};
                }
            }
            $('#edit_template_video_place').val(templateFields.place || '');
            $('#edit_template_video_date').val(templateFields.date || '');
            $('#edit_template_video_program_name').val(templateFields.program_name || '');
            $('#edit_template_video_total_video_lenth').val(templateFields.total_video_lenth || '');
            $('#edit_template_video_edit_from').val(templateFields.edit_from || '');
            $('#edit_template_video_edit_to').val(templateFields.edit_to || '');
            $('#edit_template_video_color_grading').val(templateFields.color_grading || '');
            $('#edit_template_video_contras').val(templateFields.contras || '');
            $('#edit_template_video_light').val(templateFields.light || '');
            $('#edit_template_video_voice_over').val(templateFields.voice_over || '');
            $('#edit_template_graphics_topic_heading').val(templateFields.topic_heading || '');
            $('#edit_template_graphics_color_theme').val(templateFields.color_theme || '');
            $('#edit_template_graphics_font_style').val(templateFields.font_style || '');
            populateReferenceLinksWrap($('#edit_template_graphics_reference_links_wrap'), '', parseReferenceLinksFromFields(templateFields));
            $('#edit_template_graphics_language').val(templateFields.language || '');
            $('#edit_template_graphics_design_brief').val(templateFields.design_brief || '');
            $('#edit_template_content_topic_title').val(templateFields.topic_title || '');
            $('#edit_template_content_content_type').val(templateFields.content_type || '');
            $('#edit_template_content_platform').val(templateFields.platform || '');
            $('#edit_template_content_language').val(templateFields.language || '');
            $('#edit_template_content_word_limit').val(templateFields.word_limit || '');
            $('#edit_template_content_target_audience').val(templateFields.target_audience || '');
            $('#edit_template_content_keywords').val(templateFields.keywords || '');
            $('#edit_template_content_tone_of_content').val(templateFields.tone_of_content || '');
            populateReferenceLinksWrap($('#edit_template_content_reference_links_wrap'), '', parseReferenceLinksFromFields(templateFields));
            $('#edit_template_content_competitor_reference').val(templateFields.competitor_reference || '');
            $('#edit_template_content_hashtags_required').val(templateFields.hashtags_required || '');
            $('#edit_template_content_content_purpose').val(templateFields.content_purpose || '');
            $('#edit_template_content_content_brief').val(templateFields.content_brief || '');
            $('#edit_template_sharing_platform_name').val(templateFields.platform_name || '');
            $('#edit_template_sharing_post_type').val(templateFields.post_type || '');
            $('#edit_template_sharing_post_title_campaign').val(templateFields.post_title_campaign || '');
            $('#edit_template_sharing_caption_status').val(templateFields.caption_status || '');
            $('#edit_template_sharing_hashtags').val(templateFields.hashtags || '');
            $('#edit_template_sharing_mentions_tags').val(templateFields.mentions_tags || '');
            $('#edit_template_sharing_posting_date_time').val(templateFields.posting_date_time || '');
            $('#edit_template_sharing_scheduled_or_manual').val(templateFields.scheduled_or_manual || '');
            $('#edit_template_sharing_thumbnail_cover_added').val(templateFields.thumbnail_cover_added || '');
            $('#edit_template_sharing_cta_link_added').val(templateFields.cta_link_added || '');
            $('#edit_template_sharing_shared_groups_pages_count').val(templateFields.shared_groups_pages_count || '');
            $('#edit_template_sharing_boost_required').val(templateFields.boost_required || '');
            $('#edit_template_sharing_boost_budget').val(templateFields.boost_budget || '');
            $('#edit_template_sharing_audience_target').val(templateFields.audience_target || '');
            $('#edit_template_sharing_posting_status').val(templateFields.posting_status || '');
            $('#edit_template_raw_data_link').val(templateFields.raw_data_link || '');
            $('#edit_template_final_data_link').val(templateFields.final_data_link || '');
            $('#edit_template_news_event_date').val(templateFields.event_date || '');
            $('#edit_template_news_place').val(templateFields.place || '');
            $('#edit_template_news_dist').val(templateFields.dist || '');
            $('#edit_template_news_block').val(templateFields.block || '');
            $('#edit_template_news_assembly_name').val(templateFields.assembly_name || '');
            toggleEditTemplateFields();
            $('#edit_start_date').val($b.data('startDate'));
            $('#edit_end_date').val($b.data('endDate'));
            $('#edit_due_date').val($b.data('dueDate') || '');
            
            // Set User IDs (Multi-select)
            var userIds = $b.data('user-ids') || $b.data('userIds') || $b.data('user-id');
            if (!Array.isArray(userIds)) {
                if (typeof userIds === 'string' && userIds.trim().indexOf('[') === 0) {
                    try {
                        userIds = JSON.parse(userIds);
                    } catch (err) {
                        userIds = userIds ? [userIds] : [];
                    }
                } else {
                    userIds = userIds ? [userIds] : [];
                }
            }
            userIds = (userIds || []).map(function(v) { return String(v); });
            $('#edit_user_ids').val(userIds).trigger('change');

            // Set Tag Names (Multi-select)
            var tags = $b.data('tags');
            if (!Array.isArray(tags)) {
                if (typeof tags === 'string' && tags.trim().indexOf('[') === 0) {
                    try {
                        tags = JSON.parse(tags);
                    } catch (err) {
                        tags = tags ? [tags] : [];
                    }
                } else if (typeof tags === 'string') {
                    tags = tags ? tags.split(',') : [];
                } else {
                    tags = [];
                }
            }
            tags = (tags || []).map(function(v) { return (v || '').toString().trim(); }).filter(function(v) { return v !== ''; });
            var $editTagSelect = $('#edit_tag_names');
            tags.forEach(function(tagName) {
                if ($editTagSelect.find('option').filter(function() { return (($(this).val() || '').toString().trim()) === tagName; }).length === 0) {
                    $editTagSelect.append(new Option(tagName, tagName, false, false));
                }
            });
            $editTagSelect.val(tags).trigger('change');
            
            $('#editTaskModal').modal('show');
        });



        function initTaskDateTimePickers() {
            if (typeof $.fn.datetimepicker !== 'function') {
                return;
            }
            $('.task-datetime-picker').each(function () {
                var $field = $(this);
                if ($field.data('DateTimePicker')) {
                    $field.data('DateTimePicker').destroy();
                }
                $field.datetimepicker({
                    format: getTaskDateTimeFormat(),
                    ignoreReadonly: true,
                    showClear: true
                });
            });
        }

        function tempTagColorFromText(text) {
            var palette = ['#3c8dbc', '#00a65a', '#f39c12', '#dd4b39', '#605ca8', '#001f3f', '#39cccc', '#d81b60', '#ff851b', '#00c0ef', '#2ecc71', '#9b59b6'];
            var source = (text || '').toString();
            var hash = 0;
            for (var i = 0; i < source.length; i++) {
                hash = ((hash << 5) - hash) + source.charCodeAt(i);
                hash |= 0;
            }
            var idx = Math.abs(hash) % palette.length;
            return palette[idx];
        }

        function ensureTagOptionColor($select, rawTagValue) {
            var tagValue = (rawTagValue || '').toString().trim();
            if (!tagValue) {
                return;
            }
            var $option = $select.find('option').filter(function () {
                return ($(this).val() || '').toString().trim() === tagValue;
            }).first();
            if ($option.length && !$option.data('color')) {
                var assignedColor = tempTagColorFromText(tagValue);
                $option.attr('data-color', assignedColor).data('color', assignedColor);
            }
        }

        function colorizeTagChoices(selectSelector) {
            var $select = $(selectSelector);
            if (!$select.length) {
                return;
            }
            $select.find('option:selected').each(function () {
                ensureTagOptionColor($select, $(this).val());
            });
            var $chips = $select.next('.select2').find('.select2-selection__choice');
            $chips.each(function () {
                var raw = (($(this).attr('title') || '').toString().trim());
                ensureTagOptionColor($select, raw);
                var $opt = $select.find('option').filter(function () {
                    return (($(this).text() || '').toString().trim() === raw) || ((($(this).val() || '').toString().trim()) === raw);
                }).first();
                var color = ($opt.data('color') || tempTagColorFromText(raw)).toString();
                $(this).css({
                    'background-color': color,
                    'border-color': color,
                    'color': '#fff',
                    'border-radius': '14px',
                    'padding': '2px 8px'
                });
            });
        }

        function toggleTaskTemplateDropdown() {
            var selectedUsers = $('#task_user_ids').val() || [];
            if (selectedUsers.length > 0) {
                $('#task_template_wrapper').show();
            } else {
                $('#task_template_wrapper').hide();
                $('#task_template').val('');
                toggleAddTemplateFields();
            }
        }
        var taskRemarkLabelDefault = @json(__('Task Description'));
        var taskRemarkLabelVideo = @json(__('Task Description') . ' / video editing direction');

        function setTaskRemarkLabel(isVideo, mode) {
            var labelId = mode === 'edit' ? '#edit_task_remark_label' : '#add_task_remark_label';
            var textareaId = mode === 'edit' ? '#edit_task_remark' : '#remark';
            $(labelId).text(isVideo ? taskRemarkLabelVideo : taskRemarkLabelDefault);
            $(textareaId).attr('placeholder', isVideo ? taskRemarkLabelVideo : @json(__('Enter task description')));
        }

        function toggleAddTemplateFields() {
            var template = $('#task_template').val();
            var hasTemplate = !!template;
            var isVideo = template === 'Video editor';
            setTaskRemarkLabel(isVideo, 'add');
            var isGraphics = template === 'graphics designer';
            var isContent = template === 'content writter';
            var isSharing = template === 'sharing';
            var isNews = template === 'News';
            $('#task_template_common_fields').toggle(hasTemplate);
            $('#task_video_template_fields').toggle(isVideo);
            $('#task_graphics_template_fields').toggle(isGraphics);
            $('#task_content_template_fields').toggle(isContent);
            $('#task_sharing_template_fields').toggle(isSharing);
            $('#task_news_template_fields').toggle(isNews);
            if (!hasTemplate) {
                $('#task_template_common_fields').find('input').val('');
            }
            if (!isVideo) {
                $('#task_video_template_fields').find('input').val('');
            }
            if (!isGraphics) {
                $('#task_graphics_template_fields').find('input, textarea').val('');
            }
            if (!isContent) {
                $('#task_content_template_fields').find('input, textarea').val('');
            }
            if (!isSharing) {
                $('#task_sharing_template_fields').find('input').val('');
            }
            if (!isNews) {
                $('#task_news_template_fields').find('input').val('');
            }
        }
        function toggleEditTemplateFields() {
            var template = $('#edit_task_template').val();
            var hasTemplate = !!template;
            var isVideo = template === 'Video editor';
            setTaskRemarkLabel(isVideo, 'edit');
            var isGraphics = template === 'graphics designer';
            var isContent = template === 'content writter';
            var isSharing = template === 'sharing';
            var isNews = template === 'News';
            $('#edit_task_template_common_fields').toggle(hasTemplate);
            $('#edit_task_video_template_fields').toggle(isVideo);
            $('#edit_task_graphics_template_fields').toggle(isGraphics);
            $('#edit_task_content_template_fields').toggle(isContent);
            $('#edit_task_sharing_template_fields').toggle(isSharing);
            $('#edit_task_news_template_fields').toggle(isNews);
            if (!hasTemplate) {
                $('#edit_task_template_common_fields').find('input').val('');
            }
            if (!isVideo) {
                $('#edit_task_video_template_fields').find('input').val('');
            }
            if (!isGraphics) {
                $('#edit_task_graphics_template_fields').find('input, textarea').val('');
            }
            if (!isContent) {
                $('#edit_task_content_template_fields').find('input, textarea').val('');
            }
            if (!isSharing) {
                $('#edit_task_sharing_template_fields').find('input').val('');
            }
            if (!isNews) {
                $('#edit_task_news_template_fields').find('input').val('');
            }
        }

        function destroyAddTaskModalSelects() {
            ['#task_user_ids', '#task_tag_names', '#project_task_kra_select', '#project_task_kra_kpi_id'].forEach(function(selector) {
                var $el = $(selector);
                if ($el.length && $el.hasClass('select2-hidden-accessible')) {
                    $el.select2('destroy');
                }
            });
        }

        var projectTaskKpisByKra = {};
        (function initProjectTaskKpisCache() {
            var $jsonEl = $('#project_kpis_by_kra_json');
            if ($jsonEl.length) {
                try {
                    projectTaskKpisByKra = JSON.parse($jsonEl.text() || '{}');
                } catch (e) {
                    projectTaskKpisByKra = {};
                }
            }
        })();

        var projectTaskUserMeta = {};
        (function initProjectTaskUserMeta() {
            var $metaEl = $('#project_task_user_meta_json');
            if ($metaEl.length) {
                try {
                    projectTaskUserMeta = JSON.parse($metaEl.text() || '{}');
                } catch (e) {
                    projectTaskUserMeta = {};
                }
            }
        })();

        var projectKrasByDesignation = {};
        (function initProjectKrasByDesignation() {
            var $desigKraEl = $('#project_kras_by_designation_json');
            if ($desigKraEl.length) {
                try {
                    projectKrasByDesignation = JSON.parse($desigKraEl.text() || '{}');
                } catch (e) {
                    projectKrasByDesignation = {};
                }
            }
        })();

        function populateProjectTaskKpis(kraName) {
            var $kpiSelect = $('#project_task_kra_kpi_id');
            if (!$kpiSelect.length) return;
            var placeholderText = @json(__('messages.please_select'));
            $kpiSelect.empty().append($('<option>', {
                value: '',
                text: placeholderText,
                selected: true
            }));
            var list = kraName && projectTaskKpisByKra[kraName] ? projectTaskKpisByKra[kraName] : [];
            $.each(list, function(_, item) {
                $kpiSelect.append($('<option>', {
                    value: item.id,
                    text: item.label,
                    selected: false
                }));
            });
            $kpiSelect.val('').trigger('change.select2');
        }

        function populateProjectTaskKras(krasObj, newKpisByKra) {
            projectTaskKpisByKra = newKpisByKra || {};
            var $kraSelect = $('#project_task_kra_select');
            if (!$kraSelect.length) return;
            var placeholderText = @json(__('messages.please_select'));
            $kraSelect.empty().append($('<option>', {
                value: '',
                text: placeholderText,
                selected: true
            }));
            $.each(krasObj || {}, function(val, label) {
                $kraSelect.append($('<option>', {
                    value: val,
                    text: label
                }));
            });
            $kraSelect.val('').trigger('change.select2');
            populateProjectTaskKpis('');
        }

        function syncTaskDeptAndKrasFromAssignedUsers() {
            var selectedUsers = $('#task_user_ids').val() || [];
            var $deptInput = $('#task_department_display');
            if (!selectedUsers.length) {
                $deptInput.val('');
                populateProjectTaskKras({}, {});
                return;
            }

            var deptNames = [];
            var desigIds = [];
            selectedUsers.forEach(function(uid) {
                var meta = projectTaskUserMeta[String(uid)] || null;
                if (!meta) return;
                if (meta.department_name && deptNames.indexOf(meta.department_name) === -1) {
                    deptNames.push(meta.department_name);
                }
                var userDesigIds = Array.isArray(meta.designation_ids) && meta.designation_ids.length
                    ? meta.designation_ids
                    : (meta.designation_id ? [meta.designation_id] : []);
                userDesigIds.forEach(function(dId) {
                    var key = String(dId);
                    if (desigIds.indexOf(key) === -1) {
                        desigIds.push(key);
                    }
                });
            });

            $deptInput.val(deptNames.length ? deptNames.join(', ') : '-');

            var mergedKras = {};
            var mergedKpisByKra = {};
            desigIds.forEach(function(dId) {
                var dData = projectKrasByDesignation[dId];
                if (!dData) return;
                $.each(dData.kras || {}, function(kKey, kLabel) {
                    mergedKras[kKey] = kLabel;
                });
                $.each(dData.kpis_by_kra || {}, function(kKey, kpiList) {
                    if (!mergedKpisByKra[kKey]) {
                        mergedKpisByKra[kKey] = [];
                    }
                    (kpiList || []).forEach(function(item) {
                        var exists = mergedKpisByKra[kKey].some(function(x) { return String(x.id) === String(item.id); });
                        if (!exists) {
                            mergedKpisByKra[kKey].push(item);
                        }
                    });
                });
            });

            populateProjectTaskKras(mergedKras, mergedKpisByKra);
        }

        function initAddTaskModalSelects() {
            var $dropdownParent = $('#addTaskModal .modal-content');
            destroyAddTaskModalSelects();

            $('#task_user_ids').select2({
                dropdownParent: $dropdownParent,
                width: '100%'
            });

            if ($('#project_task_kra_select').length) {
                $('#project_task_kra_select').select2({
                    dropdownParent: $dropdownParent,
                    width: '100%',
                    placeholder: @json(__('messages.please_select')),
                    allowClear: true
                });
            }

            if ($('#project_task_kra_kpi_id').length) {
                $('#project_task_kra_kpi_id').select2({
                    dropdownParent: $dropdownParent,
                    width: '100%',
                    placeholder: @json(__('messages.please_select')),
                    allowClear: true
                });
                populateProjectTaskKpis($('#project_task_kra_select').val());
            }

            $('#task_tag_names').select2({
                dropdownParent: $dropdownParent,
                width: '100%',
                tags: true,
                tokenSeparators: [','],
                placeholder: @json(__('Add tags')),
                allowClear: true
            });

            colorizeTagChoices('#task_tag_names');
        }

        $(document).on('change', '#project_task_kra_select', function() {
            populateProjectTaskKpis($(this).val());
        });

        // Handle modal opens
        $('#addTaskModal').on('shown.bs.modal', function() {
            initTaskDateTimePickers();
            initAddTaskModalSelects();
            syncTaskDeptAndKrasFromAssignedUsers();
            toggleTaskTemplateDropdown();
            toggleAddTemplateFields();
        });

        $('#addTaskModal').on('hidden.bs.modal', function() {
            destroyAddTaskModalSelects();
        });

        $(document).on('change select2:select select2:unselect', '#task_user_ids', function () {
            syncTaskDeptAndKrasFromAssignedUsers();
            toggleTaskTemplateDropdown();
        });
        $(document).on('change', '#task_template', function () {
            toggleAddTemplateFields();
        });
        $(document).on('change', '#edit_task_template', function () {
            toggleEditTemplateFields();
        });

        $('#editTaskModal').on('shown.bs.modal', function() {
            initTaskDateTimePickers();
            initEditTaskModalSelects();
            toggleEditTemplateFields();
        });

        $('#editTaskModal').on('hidden.bs.modal', function() {
            destroyEditTaskModalSelects();
            toggleTaskFormSaving('edit', false);
        });

        $('#addTaskModal').on('hidden.bs.modal', function() {
            toggleTaskFormSaving('add', false);
        });
        ['#task_tag_names', '#edit_tag_names'].forEach(function (selector) {
            $(document).on('change select2:select select2:unselect', selector, function (e) {
                if (e && e.params && e.params.data && e.params.data.id) {
                    ensureTagOptionColor($(this), e.params.data.id);
                }
                setTimeout(function () { colorizeTagChoices(selector); }, 0);
            });
        });

        // Prevent accidental Enter-key submission inside Add Task modal inputs
        $('#add_task_form').on('keydown', 'input:not([type="submit"]), select', function(e) {
            if (e.key === 'Enter' || e.keyCode === 13) {
                e.preventDefault();
                return false;
            }
        });

        // Handle add task form submission with confirmation
        $('#add_task_form').on('submit', function(e) {
            e.preventDefault();
            var form = $(this);
            if (form.data('submitting')) {
                return false;
            }
            var taskName = $.trim(form.find('[name="task_name"]').val() || '');
            if (!taskName) {
                toastr.error('@lang("Task name is required")');
                form.find('[name="task_name"]').focus();
                return false;
            }

            var executeAddTask = function() {
                if (form.data('submitting')) {
                    return;
                }
                toggleTaskFormSaving('add', true);
                var formData = new FormData(form[0]);
                var cleanedTags = [];
                $('#task_tag_names').find('option:selected').each(function () {
                    var value = ($(this).val() || '').trim();
                    if (value !== '') {
                        cleanedTags.push(value);
                    }
                });
                formData.delete('tag_names[]');
                cleanedTags.forEach(function (tag) {
                    formData.append('tag_names[]', tag);
                });
                
                var startDate = formatTaskDateTimeForServer($('#start_date').val());
                var endDate = formatTaskDateTimeForServer($('#end_date').val());
                if (startDate) {
                    formData.set('start_date', startDate);
                }
                if (endDate) {
                    formData.set('end_date', endDate);
                }

                appendReferenceLinksToFormData(
                    formData,
                    'template_graphics_reference_links[]',
                    collectReferenceLinksFromWrap($('#template_graphics_reference_links_wrap'))
                );
                appendReferenceLinksToFormData(
                    formData,
                    'template_content_reference_links[]',
                    collectReferenceLinksFromWrap($('#template_content_reference_links_wrap'))
                );

                $.ajax({
                    url: form.attr('action'),
                    method: 'POST',
                    dataType: 'json',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response && response.success) {
                            toastr.success(response.msg);
                            $('#addTaskModal').modal('hide');
                            form[0].reset();
                            $('#add_workflow_status').val('incomplete');
                            // Reset select2
                            $('#addTaskModal #task_user_ids, #addTaskModal #task_tag_names').val(null).trigger('change');
                            destroyAddTaskModalSelects();
                            $('#task_template_wrapper').hide();
                            $('#task_template').val('');
                            $('#task_video_template_fields, #task_graphics_template_fields, #task_content_template_fields, #task_sharing_template_fields, #task_template_common_fields').hide();
                            $('#task_video_template_fields, #task_graphics_template_fields, #task_content_template_fields, #task_sharing_template_fields, #task_template_common_fields').find('input, textarea').val('');
                            populateReferenceLinksWrap($('#template_graphics_reference_links_wrap'), 'template_graphics_reference_links[]', ['']);
                            populateReferenceLinksWrap($('#template_content_reference_links_wrap'), 'template_content_reference_links[]', ['']);
                            // Reload task table
                            if (window.project_tasks_table) {
                                window.project_tasks_table.ajax.reload(null, false);
                            }
                        } else {
                            toastr.error(safeErrorMessage(response));
                        }
                    },
                    error: function(xhr) {
                        var errorMsg = 'Something went wrong. Please try again.';
                        if (xhr.responseJSON && xhr.responseJSON.msg) {
                            errorMsg = xhr.responseJSON.msg;
                        }
                        toastr.error(errorMsg);
                    },
                    complete: function() {
                        toggleTaskFormSaving('add', false);
                    }
                });
            };

            if (typeof swal === 'function') {
                swal({
                    title: '@lang("Are you sure?")',
                    text: '@lang("Do you want to add this task?") "' + taskName + '"',
                    icon: 'info',
                    buttons: ['@lang("messages.cancel")', '@lang("Yes, Save Task")'],
                }).then(function(confirmed) {
                    if (confirmed) {
                        executeAddTask();
                    }
                });
            } else if (window.confirm('@lang("Do you want to add this task?") "' + taskName + '"')) {
                executeAddTask();
            }
        });

        $(document).on('focus', '.task-workflow-status', function() {
            $(this).data('previous', $(this).val());
        });

        function escapeHtml(text) {
            return $('<div>').text(text == null ? '' : String(text)).html();
        }

        function renderStatusTimingModal(data) {
            if (!data || !data.success) {
                return '<p class="text-danger">' + escapeHtml((data && data.msg) ? data.msg : '@lang("messages.something_went_wrong")') + '</p>';
            }

            var correction = data.correction_needed || {};
            var review = data.in_review || {};
            var transitions = data.correction_to_in_review || [];
            var html = '';

            html += '<p><strong>@lang("Task"):</strong> ' + escapeHtml(data.task_code || '') + ' — ' + escapeHtml(data.task_name || '') + '</p>';
            html += '<p><strong>@lang("Current status"):</strong> ' + escapeHtml(data.current_status_label || data.current_status || '—') + '</p>';
            html += '<div class="row" style="margin-bottom:12px;">';
            html += '<div class="col-sm-6"><div class="alert alert-danger" style="margin-bottom:0;"><strong>Correction Needed</strong><br>'
                + 'Times: <strong>' + (correction.visit_count || 0) + '</strong><br>'
                + 'Total time: <strong>' + escapeHtml(correction.total_duration_human || '—') + '</strong></div></div>';
            html += '<div class="col-sm-6"><div class="alert alert-warning" style="margin-bottom:0;"><strong>In Review</strong><br>'
                + 'Times: <strong>' + (review.visit_count || 0) + '</strong><br>'
                + 'Total time: <strong>' + escapeHtml(review.total_duration_human || '—') + '</strong></div></div>';
            html += '</div>';

            html += '<h5><strong>Correction Needed — visit details</strong></h5>';
            html += '<div class="table-responsive"><table class="table table-bordered table-condensed"><thead><tr>'
                + '<th>#</th><th>Started</th><th>Ended</th><th>Duration</th></tr></thead><tbody>';
            if (correction.visits && correction.visits.length) {
                correction.visits.forEach(function (v) {
                    html += '<tr><td>' + v.visit + '</td><td>' + escapeHtml(v.started_at) + '</td><td>' + escapeHtml(v.ended_at) + '</td><td>' + escapeHtml(v.duration_human) + '</td></tr>';
                });
            } else {
                html += '<tr><td colspan="4" class="text-muted text-center">@lang("No correction visits recorded yet")</td></tr>';
            }
            html += '</tbody></table></div>';

            html += '<h5><strong>In Review — visit details</strong></h5>';
            html += '<div class="table-responsive"><table class="table table-bordered table-condensed"><thead><tr>'
                + '<th>#</th><th>Started</th><th>Ended</th><th>Duration</th></tr></thead><tbody>';
            if (review.visits && review.visits.length) {
                review.visits.forEach(function (v) {
                    html += '<tr><td>' + v.visit + '</td><td>' + escapeHtml(v.started_at) + '</td><td>' + escapeHtml(v.ended_at) + '</td><td>' + escapeHtml(v.duration_human) + '</td></tr>';
                });
            } else {
                html += '<tr><td colspan="4" class="text-muted text-center">@lang("No in review visits recorded yet")</td></tr>';
            }
            html += '</tbody></table></div>';

            html += '<h5><strong>Correction → In Review (time to move)</strong></h5>';
            html += '<div class="table-responsive"><table class="table table-bordered table-condensed"><thead><tr>'
                + '<th>Correction visit #</th><th>Left correction at</th><th>Entered in review at</th><th>Time taken</th></tr></thead><tbody>';
            if (transitions.length) {
                transitions.forEach(function (t) {
                    html += '<tr><td>' + t.correction_visit + '</td><td>' + escapeHtml(t.correction_ended_at) + '</td><td>' + escapeHtml(t.in_review_started_at) + '</td><td>' + escapeHtml(t.duration_human) + '</td></tr>';
                });
            } else {
                html += '<tr><td colspan="4" class="text-muted text-center">@lang("No correction to in review transition recorded yet")</td></tr>';
            }
            html += '</tbody></table></div>';

            html += '<h5><strong>@lang("Status change history")</strong></h5>';
            html += '<div class="table-responsive"><table class="table table-bordered table-condensed"><thead><tr>'
                + '<th>From</th><th>To</th><th>Changed at</th></tr></thead><tbody>';
            if (data.history && data.history.length) {
                data.history.forEach(function (h) {
                    html += '<tr><td>' + escapeHtml(h.from_label) + '</td><td>' + escapeHtml(h.to_label) + '</td><td>' + escapeHtml(h.changed_at) + '</td></tr>';
                });
            } else {
                html += '<tr><td colspan="3" class="text-muted text-center">@lang("Timing is tracked from the next status change onward")</td></tr>';
            }
            html += '</tbody></table></div>';

            return html;
        }

        $(document).on('click', '.view-task-status-timing-btn', function () {
            var taskId = $(this).data('task-id');
            var taskName = $(this).data('task-name') || '';
            $('#taskStatusTimingModalLabel').text('@lang("Status Timing")' + (taskName ? ' — ' + taskName : ''));
            $('#task_status_timing_modal_body').html('<p class="text-center text-muted"><i class="fa fa-spinner fa-spin"></i> @lang("Loading...")</p>');
            $('#taskStatusTimingModal').modal('show');

            $.ajax({
                url: '{{ url("project-tasks") }}/' + taskId + '/status-timing',
                method: 'GET',
                dataType: 'json',
                success: function (response) {
                    $('#task_status_timing_modal_body').html(renderStatusTimingModal(response));
                },
                error: function (xhr) {
                    var msg = '@lang("messages.something_went_wrong")';
                    if (xhr.responseJSON && xhr.responseJSON.msg) {
                        msg = xhr.responseJSON.msg;
                    }
                    $('#task_status_timing_modal_body').html('<p class="text-danger">' + escapeHtml(msg) + '</p>');
                }
            });
        });

        $(document).on('change', '.task-workflow-status', function() {
            var taskId = $(this).data('task-id');
            var dropdown = $(this);
            var previousValue = dropdown.data('previous');
            
            // Prevent any changes if dropdown is disabled
            if (dropdown.is(':disabled')) {
                if (previousValue !== undefined) {
                    dropdown.val(previousValue);
                }
                toastr.error('@lang("Only admin, project head/owner, or assignee can change task status.")');
                return;
            }

            var workflowStatus = dropdown.val();
            var remark = $('.task-remark[data-task-id="' + taskId + '"]').val();

            $.ajax({
                url: '{{ url("project-tasks") }}/' + taskId + '/update',
                method: 'POST',
                data: {
                    workflow_status: workflowStatus,
                    remark: remark,
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.success) {
                        toastr.success(response.msg);
                        dropdown.data('previous', workflowStatus);
                        syncTaskRowStatusUi(taskId, response.task_status_text || workflowStatus, response.task_update_text, response.task_update_bg);
                        if ($('#editTaskModal').hasClass('in') && String($('#edit_task_id').val() || '') === String(taskId)) {
                            syncEditWorkflowStatusField(response.task_status_text || workflowStatus);
                        }
                        window.project_tasks_table.ajax.reload(null, false);
                    } else {
                        toastr.error(safeErrorMessage(response));
                        if (previousValue !== undefined) {
                            dropdown.val(previousValue);
                        }
                    }
                },
                error: function(xhr) {
                    var errorMsg = 'Error updating task status';
                    if (xhr.responseJSON && xhr.responseJSON.msg) {
                        errorMsg = xhr.responseJSON.msg;
                    }
                    toastr.error(errorMsg);
                    if (previousValue !== undefined) {
                        dropdown.val(previousValue);
                    }
                }
            });
        });

        // Auto-save remark when edited directly in table
        $(document).on('blur', '.task-remark', function() {
            var taskId = $(this).data('task-id');
            var remark = $(this).val();

            $.ajax({
                url: '{{ url("project-tasks") }}/' + taskId + '/update',
                method: 'POST',
                data: {
                    remark: remark,
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.success) {
                        toastr.success(response.msg);
                    } else {
                        toastr.error(safeErrorMessage(response));
                    }
                },
                error: function(xhr) {
                    toastr.error('@lang("messages.something_went_wrong")');
                }
            });
        });

        function destroyEditTaskModalSelects() {
            ['#edit_user_ids', '#edit_tag_names'].forEach(function(selector) {
                var $el = $(selector);
                if ($el.length && $el.hasClass('select2-hidden-accessible')) {
                    $el.select2('destroy');
                }
            });
        }

        function initEditTaskModalSelects() {
            var $dropdownParent = $('#editTaskModal .modal-content');
            destroyEditTaskModalSelects();

            $('#edit_user_ids').select2({
                dropdownParent: $dropdownParent,
                width: '100%'
            });

            $('#edit_tag_names').select2({
                dropdownParent: $dropdownParent,
                width: '100%',
                tags: true,
                tokenSeparators: [','],
                placeholder: @json(__('Add tags')),
                allowClear: true
            });

            colorizeTagChoices('#edit_tag_names');
        }

        // Edit form submission is handled by inline handleEditTaskSubmit function

        $(document).on('click', '.delete-task', function() {
            var taskId = $(this).data('task-id');
            if (confirm('Are you sure you want to delete this task?')) {
                $.ajax({
                    url: '{{ url("project-tasks") }}/' + taskId,
                    method: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response && response.success) {
                            toastr.success(response.msg);
                            if (window.project_tasks_table) {
                                window.project_tasks_table.ajax.reload(null, false);
                            }
                        } else {
                            toastr.error(safeErrorMessage(response));
                        }
                    },
                    error: function(xhr) {
                        var errorMsg = '@lang("messages.something_went_wrong")';
                        if (xhr.responseJSON && xhr.responseJSON.msg) {
                            errorMsg = xhr.responseJSON.msg;
                        }
                        toastr.error(errorMsg);
                    }
                });
            }
        });

        // Handle comment button click
        $(document).on('click', '.add-comment-btn', function() {
            var taskId = $(this).data('task-id');
            var taskName = $(this).data('task-name');
            
            $('#add_comment_form')[0].reset();
            $('#comment_task_id').val(taskId);
            $('#addCommentModalLabel').text('@lang("Add Task Comment") - ' + taskName);
            $('#add_comment_form').attr('action', '{{ url("project-tasks") }}/' + taskId + '/comments');
            $('#submit_comment_btn').prop('disabled', false).data('submitting', false).html('@lang("messages.save")');
            
            // Load existing comments
            loadComments(taskId);
            
            $('#addCommentModal').modal('show');
        });

        // Load comments for a task
        function loadComments(taskId) {
            $('#comments-container').html('<p class="text-center text-muted">@lang("Loading comments...")</p>');
            
            $.ajax({
                url: '{{ url("project-tasks") }}/' + taskId + '/comments',
                method: 'GET',
                success: function(response) {
                    $('#comments-container').html(response);
                },
                error: function(xhr, status, error) {
                    console.error('Error loading comments:', xhr.responseText);
                    var errorMsg = '@lang("Error loading comments")';
                    if (xhr.responseJSON && xhr.responseJSON.msg) {
                        errorMsg = xhr.responseJSON.msg;
                    } else if (xhr.status === 404) {
                        errorMsg = '@lang("Comments route not found")';
                    } else if (xhr.status === 403) {
                        errorMsg = '@lang("You do not have permission to view comments")';
                    } else if (xhr.status === 500) {
                        errorMsg = '@lang("Server error. Please check the logs.")';
                    }
                    $('#comments-container').html('<p class="text-danger text-center">' + errorMsg + '</p>');
                }
            });
        }

        // Handle timeline view button click
        $(document).on('click', '.view-timeline-btn', function() {
            var taskId = $(this).data('task-id');
            var taskName = $(this).data('task-name');
            
            $('#timelineModalLabel').text('@lang("Task Timeline") - ' + taskName);
            
            // Load timeline
            loadTimeline(taskId);
            
            $('#timelineModal').modal('show');
        });

        // Load timeline for a task
        function loadTimeline(taskId) {
            $('#timeline-container').html('<p class="text-center text-muted">@lang("Loading timeline...")</p>');
            
            $.ajax({
                url: '{{ url("project-tasks") }}/' + taskId + '/timeline',
                method: 'GET',
                success: function(response) {
                    $('#timeline-container').html(response);
                },
                error: function(xhr, status, error) {
                    console.error('Error loading timeline:', xhr.responseText);
                    var errorMsg = '@lang("Error loading timeline")';
                    if (xhr.responseJSON && xhr.responseJSON.msg) {
                        errorMsg = xhr.responseJSON.msg;
                    } else if (xhr.status === 404) {
                        errorMsg = '@lang("Timeline route not found")';
                    } else if (xhr.status === 403) {
                        errorMsg = '@lang("You do not have permission to view timeline")';
                    } else if (xhr.status === 500) {
                        errorMsg = '@lang("Server error. Please check the logs.")';
                    }
                    $('#timeline-container').html('<p class="text-danger text-center">' + errorMsg + '</p>');
                }
            });
        }

        // Handle comment form submission (with double-submit guard & loading state)
        $('#add_comment_form').on('submit', function(e) {
            e.preventDefault();
            $('#submit_comment_btn').trigger('click');
        });

        $('#submit_comment_btn').on('click', function() {
            var $btn = $(this);
            if ($btn.prop('disabled') || $btn.data('submitting')) {
                return;
            }

            var form = $('#add_comment_form');
            var commentVal = $.trim(form.find('[name="comment"]').val() || '');
            if (!commentVal) {
                toastr.error('@lang("Please enter a comment.")');
                form.find('[name="comment"]').focus();
                return;
            }

            var taskId = $('#comment_task_id').val();
            var formData = new FormData(form[0]);
            var origHtml = $btn.data('orig-html') || $btn.html();
            $btn.data('orig-html', origHtml);
            $btn.data('submitting', true).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> @lang("Saving...")');

            $.ajax({
                url: form.attr('action'),
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        toastr.success(response.msg);
                        form[0].reset();
                        $('#comment_task_id').val(taskId);
                        if (taskId) {
                            loadComments(taskId);
                        }
                        if (window.project_tasks_table) {
                            window.project_tasks_table.ajax.reload(null, false);
                        }
                    } else {
                        toastr.error(safeErrorMessage(response));
                    }
                },
                error: function(xhr) {
                    var errorMsg = '@lang("Something went wrong. Please try again.")';
                    if (xhr.responseJSON && xhr.responseJSON.msg) {
                        errorMsg = xhr.responseJSON.msg;
                    }
                    toastr.error(errorMsg);
                },
                complete: function() {
                    $btn.data('submitting', false).prop('disabled', false).html(origHtml);
                }
            });
        });

        var projectDashboardWidgetKeys = ['inprogress_tasks_overview', 'incomplete_tasks_overview', 'open_tickets_overview', 'cards_summary', 'task_status_chart', 'ticket_status_chart', 'task_health_chart', 'ticket_health_chart', 'task_health_list', 'ticket_health_list', 'recent_tasks', 'recent_tickets', 'project_tags_cloud'];
        var projectDashboardHiddenWidgets = @json($project_dashboard_hidden_widgets ?? []);
        var projectDashboardSaveUrl = '{{ action([\App\Http\Controllers\ProjectChecklistController::class, "saveProjectViewDashboardWidgets"], [$project->id]) }}';
        var taskStatusChartInstance = null;
        var ticketStatusChartInstance = null;
        var taskHealthChartInstance = null;
        var ticketHealthChartInstance = null;
        var inprogressTasksChartInstance = null;
        var incompleteTasksPriorityChartInstance = null;
        var openTicketsStatusChartInstance = null;
        var projectTagCloudWords = @json($project_tag_cloud_words ?? []);

        function getProjectHiddenWidgets() {
            if (!Array.isArray(projectDashboardHiddenWidgets)) {
                return [];
            }
            return projectDashboardHiddenWidgets.filter(function (key) {
                return projectDashboardWidgetKeys.indexOf(key) > -1;
            });
        }

        function saveProjectHiddenWidgets() {
            $.ajax({
                url: projectDashboardSaveUrl,
                method: 'POST',
                data: {
                    hidden_widgets: getProjectHiddenWidgets(),
                    _token: '{{ csrf_token() }}'
                }
            });
        }

        function renderProjectDashboardWidgets() {
            var hidden = getProjectHiddenWidgets();
            $('.project-dashboard-widget').each(function () {
                var key = $(this).data('widgetKey');
                if (hidden.indexOf(key) > -1) {
                    $(this).hide();
                } else {
                    $(this).show();
                }
            });

            $('.widget-shortcut').each(function () {
                var key = $(this).data('widgetKey');
                if (hidden.indexOf(key) > -1) {
                    $(this).removeClass('active');
                } else {
                    $(this).addClass('active');
                }
            });
        }

        function initProjectDashboardCharts() {
            if (typeof Chart === 'undefined') {
                renderTaskTagCloud();
                return;
            }

            var inprogressTasksCanvas = document.getElementById('inprogressTasksChart');
            if (inprogressTasksCanvas && !inprogressTasksChartInstance) {
                var inprogressData = [
                    {{ (int) ($inprogress_tasks_priorities['urgent'] ?? 0) }},
                    {{ (int) ($inprogress_tasks_priorities['high'] ?? 0) }},
                    {{ (int) ($inprogress_tasks_priorities['medium'] ?? 0) }},
                    {{ (int) ($inprogress_tasks_priorities['low'] ?? 0) }}
                ];
                inprogressTasksChartInstance = new Chart(inprogressTasksCanvas.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: ['@lang("Urgent")', '@lang("High")', '@lang("Medium")', '@lang("Low")'],
                        datasets: [{
                            data: inprogressData,
                            backgroundColor: ['#dd4b39', '#f39c12', '#0073b7', '#00a65a'],
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'right',
                                labels: { boxWidth: 12, font: { size: 10 } }
                            }
                        }
                    }
                });
            }

            var incompleteTasksCanvas = document.getElementById('incompleteTasksPriorityChart');
            if (incompleteTasksCanvas && !incompleteTasksPriorityChartInstance) {
                var incompleteData = [
                    {{ (int) ($incomplete_tasks_priorities['urgent'] ?? 0) }},
                    {{ (int) ($incomplete_tasks_priorities['high'] ?? 0) }},
                    {{ (int) ($incomplete_tasks_priorities['medium'] ?? 0) }},
                    {{ (int) ($incomplete_tasks_priorities['low'] ?? 0) }}
                ];
                incompleteTasksPriorityChartInstance = new Chart(incompleteTasksCanvas.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: ['@lang("Urgent")', '@lang("High")', '@lang("Medium")', '@lang("Low")'],
                        datasets: [{
                            data: incompleteData,
                            backgroundColor: ['#dd4b39', '#f39c12', '#0073b7', '#00a65a'],
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'right',
                                labels: { boxWidth: 12, font: { size: 10 } }
                            }
                        }
                    }
                });
            }

            var openTicketsCanvas = document.getElementById('openTicketsStatusChart');
            if (openTicketsCanvas && !openTicketsStatusChartInstance) {
                var openTicketsData = [
                    {{ (int) ($open_tickets_statuses['open'] ?? 0) }},
                    {{ (int) ($open_tickets_statuses['in_review'] ?? 0) }}
                ];
                openTicketsStatusChartInstance = new Chart(openTicketsCanvas.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: ['@lang("Open")', '@lang("In Review")'],
                        datasets: [{
                            data: openTicketsData,
                            backgroundColor: ['#dd4b39', '#f39c12'],
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'right',
                                labels: { boxWidth: 12, font: { size: 10 } }
                            }
                        }
                    }
                });
            }

            var taskChartCanvas = document.getElementById('projectTaskStatusChart');
            if (taskChartCanvas && !taskStatusChartInstance) {
                taskStatusChartInstance = new Chart(taskChartCanvas.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: ['@lang("Incomplete")', '@lang("Complete")'],
                        datasets: [{
                            data: [{{ (int) ($project_tasks_incomplete ?? 0) }}, {{ (int) ($project_tasks_complete ?? 0) }}],
                            backgroundColor: ['#dc3545', '#28a745'],
                            borderWidth: 1,
                            barThickness: 26
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        onClick: function (evt, elements) {
                            if (!elements.length) {
                                return;
                            }
                            var idx = elements[0].index;
                            var status = idx === 1 ? 'completed' : 'incompleted';
                            window.location.href = '{{ action([\App\Http\Controllers\ProjectChecklistController::class, "tasksIndex"]) }}?project_id={{ $project->id }}&status=' + status;
                        },
                        plugins: { legend: { display: false } }
                    }
                });
            }

            var ticketChartCanvas = document.getElementById('projectTicketStatusChart');
            if (ticketChartCanvas && !ticketStatusChartInstance) {
                ticketStatusChartInstance = new Chart(ticketChartCanvas.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: ['@lang("Open")', '@lang("Closed")'],
                        datasets: [{
                            data: [{{ (int) ($project_open_tickets ?? 0) }}, {{ (int) ($project_closed_tickets ?? 0) }}],
                            backgroundColor: ['#dc3545', '#28a745'],
                            borderWidth: 1,
                            barThickness: 26
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        onClick: function (evt, elements) {
                            if (!elements.length) {
                                return;
                            }
                            var idx = elements[0].index;
                            var status = idx === 1 ? 'closed' : 'open';
                            window.location.href = '{{ action([\App\Http\Controllers\ProjectChecklistController::class, "ticketsIndex"]) }}?project_id={{ $project->id }}&status=' + status;
                        },
                        plugins: { legend: { display: false } }
                    }
                });
            }

            var taskHealthCanvas = document.getElementById('projectTaskHealthChart');
            if (taskHealthCanvas && !taskHealthChartInstance) {
                taskHealthChartInstance = new Chart(taskHealthCanvas.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: ['@lang("Incomplete Tasks")', '@lang("Overdue Tasks")', '@lang("Team Incomplete Tasks")'],
                        datasets: [{
                            data: [
                                {{ (int) ($project_tasks_incomplete ?? 0) }},
                                {{ (int) ($project_overdue_tasks ?? 0) }},
                                {{ (int) ($project_team_incomplete_tasks ?? 0) }}
                            ],
                            backgroundColor: ['#f39c12', '#dd4b39', '#00a65a'],
                            borderWidth: 1,
                            barThickness: 28
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        onClick: function (evt, elements) {
                            if (!elements.length) {
                                return;
                            }
                            var idx = elements[0].index;
                            var baseUrl = '{{ action([\App\Http\Controllers\ProjectChecklistController::class, "tasksIndex"]) }}?project_id={{ $project->id }}';
                            if (idx === 0) {
                                window.location.href = baseUrl + '&status=incompleted';
                            } else if (idx === 1) {
                                window.location.href = baseUrl + '&status=incompleted&overdue=1';
                            } else {
                                window.location.href = baseUrl + '&status=incompleted&team_only=1';
                            }
                        },
                        plugins: { legend: { display: false } }
                    }
                });
            }

            var ticketHealthCanvas = document.getElementById('projectTicketHealthChart');
            if (ticketHealthCanvas && !ticketHealthChartInstance) {
                ticketHealthChartInstance = new Chart(ticketHealthCanvas.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: ['@lang("Open Tickets")', '@lang("Overdue Tickets")', '@lang("Team Open Tickets")'],
                        datasets: [{
                            data: [
                                {{ (int) ($project_open_tickets ?? 0) }},
                                {{ (int) ($project_overdue_tickets ?? 0) }},
                                {{ (int) ($project_team_open_tickets ?? 0) }}
                            ],
                            backgroundColor: ['#f39c12', '#dd4b39', '#00a65a'],
                            borderWidth: 1,
                            barThickness: 28
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        onClick: function (evt, elements) {
                            if (!elements.length) {
                                return;
                            }
                            var idx = elements[0].index;
                            var baseUrl = '{{ action([\App\Http\Controllers\ProjectChecklistController::class, "ticketsIndex"]) }}?project_id={{ $project->id }}&status=open';
                            if (idx === 0) {
                                window.location.href = baseUrl;
                            } else if (idx === 1) {
                                window.location.href = baseUrl + '&overdue=1';
                            } else {
                                window.location.href = baseUrl + '&team_only=1';
                            }
                        },
                        plugins: { legend: { display: false } }
                    }
                });
            }

            renderTaskTagCloud();
        }

        function renderSimpleTagCloud(cloudElement, words, colorMap, idMap) {
            cloudElement.innerHTML = '';
            var $wrap = $('<div/>', {
                style: 'padding: 10px 6px; line-height: 2.2; text-align: center;'
            });
            words.forEach(function (item) {
                var text = (item && item[0]) ? item[0].toString() : '';
                var weight = (item && item[1]) ? parseInt(item[1], 10) : 1;
                if (!text) {
                    return;
                }
                var key = text.toLowerCase();
                var fontSize = Math.max(14, Math.min(58, 14 + (weight * 8)));
                var color = colorMap[key] || '#78909c';
                var tagId = idMap[key] || 0;
                var $tag = $('<span/>', {
                    text: text.toUpperCase(),
                    style: 'display:inline-block; margin: 6px 10px; font-weight: 700; cursor: pointer; color: ' + color + '; font-size:' + fontSize + 'px;'
                });
                $tag.on('click', function () {
                    if (tagId <= 0) {
                        return;
                    }
                    $('a[href="#tab_project_tasks"]').tab('show');
                    if ($('#tag_filter option[value="' + tagId + '"]').length === 0) {
                        $('#tag_filter').append('<option value="' + tagId + '">' + text + '</option>');
                    }
                    $('#tag_filter').val(String(tagId)).trigger('change');
                });
                $wrap.append($tag);
            });
            $(cloudElement).append($wrap);
        }

        function renderTaskTagCloud() {
            var cloudElement = document.getElementById('projectTagsCloudCanvas');
            if (!cloudElement || !$(cloudElement).is(':visible')) {
                return;
            }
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
                cloudElement.innerHTML = '<div class="text-muted text-center" style="padding-top:110px;">No tags found for this project tasks.</div>';
                return;
            }
            cloudElement.innerHTML = '';
            if (typeof WordCloud === 'undefined') {
                renderSimpleTagCloud(cloudElement, cloudList, cloudColorMap, cloudTagIdMap);
                return;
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

            WordCloud(cloudElement, {
                list: cloudList,
                gridSize: 8,
                weightFactor: weightFactorFunc,
                fontFamily: 'Arial, sans-serif',
                color: function (word) {
                    var key = (word || '').toString().trim().toLowerCase();
                    return cloudColorMap[key] || '#78909c';
                },
                backgroundColor: '#ffffff',
                rotateRatio: 0.08,
                minSize: 12,
                hover: function (item) {
                    if (cloudElement) {
                        cloudElement.style.cursor = item ? 'pointer' : 'default';
                    }
                },
                click: function (item) {
                    if (!item || !item[0]) {
                        return;
                    }
                    var key = (item[0] || '').toString().trim().toLowerCase();
                    var tagId = cloudTagIdMap[key] || 0;
                    if (tagId <= 0) {
                        return;
                    }
                    $('a[href="#tab_project_tasks"]').tab('show');
                    if ($('#tag_filter option[value="' + tagId + '"]').length === 0) {
                        $('#tag_filter').append('<option value="' + tagId + '">' + item[0] + '</option>');
                    }
                    $('#tag_filter').val(String(tagId)).trigger('change');
                }
            });
        }

        $(document).on('click', '[data-widget-close]', function () {
            var key = $(this).data('widgetClose');
            if (projectDashboardWidgetKeys.indexOf(key) === -1) {
                return;
            }
            if (projectDashboardHiddenWidgets.indexOf(key) === -1) {
                projectDashboardHiddenWidgets.push(key);
            }
            renderProjectDashboardWidgets();
            saveProjectHiddenWidgets();
        });

        $('.widget-shortcut').on('click', function (e) {
            e.preventDefault();
            var key = $(this).data('widgetKey');
            if (projectDashboardWidgetKeys.indexOf(key) === -1) {
                return;
            }
            projectDashboardHiddenWidgets = getProjectHiddenWidgets().filter(function (item) {
                return item !== key;
            });
            renderProjectDashboardWidgets();
            saveProjectHiddenWidgets();
            $('#widget_shortcut_modal').modal('hide');
            if (key === 'project_tags_cloud') {
                ensureDashboardAssets(function () {
                    setTimeout(function () {
                        renderTaskTagCloud();
                    }, 120);
                });
            }
        });

        $('.widget-show-all').on('click', function () {
            projectDashboardHiddenWidgets = [];
            renderProjectDashboardWidgets();
            saveProjectHiddenWidgets();
            $('#widget_shortcut_modal').modal('hide');
        });

        $('a[href="#tab_project_dashboard"]').on('shown.bs.tab', function () {
            $('#project_info_section').hide();
            ensureDashboardAssets(function () {
                initProjectDashboardCharts();
                setTimeout(function () {
                    renderTaskTagCloud();
                }, 120);
            });
        });
        $('a[href="#tab_project_tasks"]').on('shown.bs.tab', function () {
            $('#project_info_section').show();
        });
        $('a[href="#tab_project_assign_users"]').on('shown.bs.tab', function () {
            $('#project_info_section').show();
            var $target = $('#project_assign_users_section');
            if ($target.length) {
                $('html, body').animate({ scrollTop: $target.offset().top - 90 }, 300);
            }
        });
        if ($('#tab_project_dashboard').hasClass('active')) {
            $('#project_info_section').hide();
            ensureDashboardAssets(function () {
                initProjectDashboardCharts();
                setTimeout(function () {
                    renderTaskTagCloud();
                }, 120);
            });
        }

        renderProjectDashboardWidgets();
    });
</script>
@endsection
