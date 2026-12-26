@extends('layouts.app')
@section('title', __('Project Checklists'))

@section('css')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/fullcalendar/3.9.0/fullcalendar.min.css">
    <style>
        /* Show 4 Kanban columns at once; horizontal scroll for rest */
        #kanban_view .kanban-container {
            width: 100% !important;
            overflow-x: auto !important;
            overflow-y: hidden !important;
            align-items: stretch;
            flex-wrap: nowrap !important;
        }

        #kanban_view .kanban-column {
            flex: 0 0 calc((100% - 45px) / 4) !important;
            min-width: calc((100% - 45px) / 4) !important;
            max-width: calc((100% - 45px) / 4) !important;
            /* Fixed column height: scroll cards inside, not the whole page */
            display: flex !important;
            flex-direction: column !important;
            /* At least ~3 card blocks worth of room; still capped to viewport */
            min-height: min(760px, calc(100vh - 180px)) !important;
            max-height: calc(100vh - 180px) !important;
        }

        #kanban_view .kanban-column-header {
            flex: 0 0 auto;
        }
        #kanban_view .kanban-column-header .badge {
            background: rgba(0, 0, 0, 0.25) !important;
            color: #ffffff !important;
            border: 1px solid rgba(255, 255, 255, 0.22);
            font-weight: 700;
        }

        /* Dark Mode Styling for Project Kanban Columns, Cards, Progress & Tabs */
        html.akalp-dark #kanban_view .kanban-column {
            background: rgba(20, 18, 32, 0.58) !important;
            background-color: rgba(20, 18, 32, 0.58) !important;
            backdrop-filter: blur(20px) saturate(140%);
            border: 1px solid rgba(255, 255, 255, 0.14) !important;
            border-radius: 14px !important;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.10), 0 12px 30px rgba(0, 0, 0, 0.36) !important;
        }
        html.akalp-dark #kanban_view .kanban-column-header {
            border-radius: 10px !important;
        }
        html.akalp-dark #kanban_view .kanban-column[data-status="On Hold"] .kanban-column-header {
            background: linear-gradient(135deg, #d97706 0%, #f59e0b 100%) !important;
            color: #ffffff !important;
        }
        html.akalp-dark #kanban_view .kanban-column[data-status="Cancelled"] .kanban-column-header {
            background: linear-gradient(135deg, #7c3aed 0%, #9b8afb 100%) !important;
            color: #ffffff !important;
        }
        html.akalp-dark #kanban_view .kanban-card {
            background: rgba(255, 255, 255, 0.05) !important;
            background-color: rgba(255, 255, 255, 0.05) !important;
            border: 1px solid rgba(255, 255, 255, 0.12) !important;
            border-radius: 12px !important;
            color: #f4f4f5 !important;
        }
        html.akalp-dark #kanban_view .kanban-card:hover {
            background: rgba(255, 255, 255, 0.09) !important;
            border-color: rgba(244, 63, 94, 0.45) !important;
        }
        html.akalp-dark #kanban_view .progress {
            background-color: rgba(255, 255, 255, 0.12) !important;
            border-radius: 999px !important;
            overflow: hidden;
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

        #kanban_view .kanban-column-body {
            /* At least 3 cards visible; inner scroll for more. min(0) keeps flex scroll working. */
            flex: 1 1 0;
            min-height: min(550px, calc(100vh - 300px));
            overflow-y: auto;
            overflow-x: hidden;
            -webkit-overflow-scrolling: touch;
            padding-right: 4px; /* room for scrollbar */
        }

        /* Keep project list table horizontally scrollable. */
        #table_view {
            width: 100%;
            overflow-x: auto !important;
            overflow-y: hidden;
        }
        #table_view #project_checklist_table {
            min-width: 1550px;
        }
    </style>
@endsection

@php
    $calendar_events = $projects->map(function ($project) {
        $showUrl = action([\App\Http\Controllers\ProjectChecklistController::class, 'show'], [$project->id]);
        $start = $project->start_date ? \Carbon\Carbon::parse($project->start_date)->startOfDay() : null;
        if (! $start) {
            $start = $project->created_at ? \Carbon\Carbon::parse($project->created_at)->startOfDay() : null;
        }
        if (! $start) {
            return null;
        }

        return [
            'title' => $project->project_name,
            'start' => $start->format('Y-m-d'),
            'url' => $showUrl,
            'allDay' => true,
            'color' => '#3c8dbc',
        ];
    })->filter()->values();
@endphp

@section('content')
@php
    $hasManualProjectStatusColumn = \Illuminate\Support\Facades\Schema::hasColumn('project_checklists', 'manual_status');
    $projectStatusOptions = \App\ProjectChecklist::MANUAL_STATUS_OPTIONS;
@endphp

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1>@lang('Project List')
        <small>@lang('Manage your project checklists')</small>
    </h1>
</section>

<!-- Main content -->
<section class="content">
    <!-- Filter -->
    <div class="row">
        <div class="col-md-12">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">@lang('Filter Projects')</h3>
                </div>
                <div class="box-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>@lang('Filter by Status')</label>
                                <select class="form-control" id="status_filter">
                                    <option value="">@lang('All Projects')</option>
                                    <option value="Complete">@lang('Complete')</option>
                                    <option value="In Progress">@lang('In Progress')</option>
                                    <option value="Incomplete">@lang('Incomplete')</option>
                                    <option value="Not Started Yet">@lang('Not Started Yet')</option>
                                    <option value="Overdue">@lang('Overdue')</option>
                                    <option value="On Hold">@lang('On Hold')</option>
                                    <option value="Cancelled">@lang('Cancelled')</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>@lang('Filter by Project')</label>
                                <select class="form-control select2" id="project_name_filter" style="width: 100%;">
                                    <option value="">@lang('All Projects')</option>
                                    @foreach($projects->pluck('project_name')->filter()->unique()->sort()->values() as $project_name_option)
                                        <option value="{{ $project_name_option }}">{{ $project_name_option }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>@lang('Filter by User')</label>
                                <select class="form-control select2" id="user_filter" style="width: 100%;">
                                    <option value="">@lang('All Users')</option>
                                    @foreach(($project_user_filters ?? []) as $uid => $uname)
                                        <option value="{{ $uname }}">{{ $uname }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>@lang('Filter by Tag')</label>
                                <select class="form-control select2" id="tag_filter" style="width: 100%;">
                                    <option value="">@lang('All Tags')</option>
                                    @foreach(($project_tag_filters ?? collect()) as $tag_name)
                                        <option value="{{ $tag_name }}">{{ $tag_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>@lang('Filter by Department')</label>
                                <select class="form-control select2" id="department_filter" style="width: 100%;">
                                    <option value="">All Departments</option>
                                    @foreach(\App\Category::where('business_id', session('user.business_id'))->where('category_type', 'hrm_department')->pluck('name', 'id') as $dept_id => $dept_name)
                                        <option value="{{ $dept_id }}">{{ $dept_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>@lang('Filter by Priority')</label>
                                <select class="form-control select2" id="priority_filter" style="width: 100%;">
                                    <option value="">@lang('All Priorities')</option>
                                    @foreach(\App\ProjectChecklist::PRIORITY_OPTIONS as $pKey => $pLabel)
                                        <option value="{{ $pKey }}">{{ __($pLabel) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @component('components.widget', ['class' => 'box-primary', 'title' => __('All Projects')])
        @canany(['project_checklist.view', 'project_checklist.create'])
            @slot('tool')
                <div class="box-tools" style="display: flex; gap: 8px; align-items: center;">
                    <a href="{{ route('project-checklists.export-excel') }}" id="download_project_checklist_btn" data-base-url="{{ route('project-checklists.export-excel') }}" class="btn btn-success btn-sm">
                        <i class="fa fa-download"></i> @lang('Download Project Checklist')
                    </a>
                    @can('project_checklist.create')
                        <a href="{{action([\App\Http\Controllers\ProjectChecklistController::class, 'create'])}}" class="btn btn-primary btn-sm">
                            <i class="fa fa-plus"></i> @lang('Add Project')
                        </a>
                    @endcan
                </div>
            @endslot
        @endcanany
        @canany(['project_checklist.view', 'project_checklist.create'])
            <ul class="nav nav-tabs" id="project_view_tabs" role="tablist" style="margin-bottom: 15px;">
                <li class="active">
                    <a href="#tab_table_view" data-toggle="tab" data-view="table" aria-controls="tab_table_view" role="tab">
                        <i class="fa fa-table"></i> @lang('Table View')
                    </a>
                </li>
                <li>
                    <a href="#tab_kanban_view" data-toggle="tab" data-view="kanban" aria-controls="tab_kanban_view" role="tab">
                        <i class="fa fa-th-large"></i> @lang('Kanban View')
                    </a>
                </li>
                <li>
                    <a href="#tab_gantt_view" data-toggle="tab" data-view="gantt" aria-controls="tab_gantt_view" role="tab">
                        <i class="fa fa-bar-chart"></i> @lang('Gantt View')
                    </a>
                </li>
                <li>
                    <a href="#tab_calendar_view" data-toggle="tab" data-view="calendar" aria-controls="tab_calendar_view" role="tab">
                        <i class="fa fa-calendar"></i> @lang('Calendar View')
                    </a>
                </li>
            </ul>
            <div class="tab-content project-view-tab-content">
            <!-- Table View -->
            <div role="tabpanel" class="tab-pane active" id="tab_table_view">
            <div id="table_view" class="table-responsive">
                <table class="table table-bordered table-striped" id="project_checklist_table">
                    <thead>
                        <tr>
                            <th>@lang('Project Code')</th>
                            <th style="width: 5%;">@lang('Project Name')</th>
                            <th>@lang('Start Date')</th>
                            <th>@lang('End Date')</th>
                            <th>@lang('Project Head/Owner')</th>
                            <th style="width: 20%;">@lang('Assigned Users')</th>
                            <th>@lang('Created By')</th>
                            <th>@lang('Created At')</th>
                            <th>@lang('Project Status')</th>
                            <th>@lang('Priority')</th>
                            <th style="width: 100%;">@lang('Project Progress')</th>
                            <th>@lang('Action')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($projects as $project)
                            @php
                                $normalizedPriority = \App\ProjectChecklist::sanitizePriority($project->priority ?? 'medium');
                                // Calculate progress
                                $total_tasks = $project->tasks->count();
                                if ($total_tasks == 0) {
                                    $progress = 0;
                                } else {
                                    $completed_tasks = $project->tasks->where('status', 1)->count();
                                    $progress = round(($completed_tasks / $total_tasks) * 100);
                                }
                                
                                // Get project status using the model method
                                $statusData = $project->getProjectStatus();
                                $old_status = $statusData['old_status'];
                                $old_badge_color = $statusData['old_badge_color'];
                                $extra_status = $statusData['extra_status'];
                                $extra_badge_color = $statusData['extra_badge_color'];
                                
                                // Determine progress bar color
                                $progress_color = '#F56B62'; // Low progress
                                if ($progress > 70) {
                                    $progress_color = '#74CB80'; // High progress
                                } elseif ($progress >= 1) {
                                    $progress_color = '#5CB7E8'; // Medium progress
                                }
                            @endphp
                            <tr data-priority="{{ $normalizedPriority }}">
                                <td><span class="label label-primary">{{ $project->project_code }}</span></td>
                                <td style="word-wrap: break-word; overflow-wrap: break-word; max-width: 180px;" data-project-name="{{ mb_strtolower((string) $project->project_name) }}">
                                    <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'show'], [$project->id]) }}" style="color: #337ab7; font-weight: 600; text-decoration: none;" title="@lang('messages.view')">
                                        @php
                                            $projectName = (string) $project->project_name;
                                            $maxLength = 20;
                                            if (strlen($projectName) > $maxLength) {
                                                $wrappedName = '';
                                                for ($i = 0; $i < strlen($projectName); $i += $maxLength) {
                                                    $wrappedName .= e(substr($projectName, $i, $maxLength));
                                                    if ($i + $maxLength < strlen($projectName)) {
                                                        $wrappedName .= '<br>';
                                                    }
                                                }
                                                echo $wrappedName;
                                            } else {
                                                echo e($projectName);
                                            }
                                        @endphp
                                    </a>
                                    @php

                                        $rawProjectTags = array_values(array_filter(array_map('trim', explode(',', (string) ($project->project_tags ?? '')))));
                                        $seenProjectTagKeys = [];
                                        $projectTagBadges = [];
                                        foreach ($rawProjectTags as $rawTagName) {
                                            $normalizedTagName = mb_strtolower($rawTagName);
                                            if (isset($seenProjectTagKeys[$normalizedTagName])) {
                                                continue;
                                            }
                                            $seenProjectTagKeys[$normalizedTagName] = true;
                                            $projectTagBadges[] = $rawTagName;
                                        }
                                        $normalizedProjectTagColorMap = [];
                                        foreach ((array) ($project_tag_color_map ?? []) as $colorTagName => $colorHex) {
                                            $colorTagKey = mb_strtolower(trim((string) $colorTagName));
                                            $colorValue = trim((string) $colorHex);
                                            if ($colorTagKey === '' || $colorValue === '') {
                                                continue;
                                            }
                                            $normalizedProjectTagColorMap[$colorTagKey] = $colorValue;
                                        }
                                        $fallbackTagPalette = ['#3c8dbc', '#00a65a', '#f39c12', '#dd4b39', '#605ca8', '#001f3f', '#39cccc', '#d81b60', '#ff851b', '#00c0ef', '#2ecc71', '#9b59b6'];
                                    @endphp
                                    @if(!empty($projectTagBadges))
                                        <br>
                                        @foreach($projectTagBadges as $projectTagBadgeName)
                                            @php
                                                $projectTagColorKey = mb_strtolower(trim((string) $projectTagBadgeName));
                                                $projectTagColor = $normalizedProjectTagColorMap[$projectTagColorKey] ?? null;
                                                if (empty($projectTagColor)) {
                                                    $hash = abs(crc32($projectTagBadgeName));
                                                    $projectTagColor = $fallbackTagPalette[$hash % count($fallbackTagPalette)];
                                                }
                                            @endphp
                                            <span class="label" style="background-color: {{ $projectTagColor }} !important; color: #fff !important; margin-right: 2px; margin-top: 2px; padding: 2px 6px; border-radius: 3px; display: inline-block;">{{ $projectTagBadgeName }}</span>
                                        @endforeach
                                    @endif
                                </td>
                                <td>{{ $project->start_date ? display_format_date($project->start_date) : '-' }}</td>
                                <td>{{ $project->end_date ? display_format_date($project->end_date) : '-' }}</td>
                                <td>
                                    @if($project->projectLead)
                                        {{ $project->projectLead->user_full_name ?? trim(($project->projectLead->surname ?? '') . ' ' . ($project->projectLead->first_name ?? '') . ' ' . ($project->projectLead->last_name ?? '')) }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    @if($project->users && $project->users->count() > 0)
                                        {{ $project->users->pluck('user_full_name')->join(', ') }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>{{ $project->createdBy ? $project->createdBy->user_full_name : '' }}</td>
                                <td data-order="{{ $project->created_at ? $project->created_at->timestamp : 0 }}">
                                    {{ optional($project->created_at)->format('d/m/Y H:i') }}
                                </td>
                                <td>
                                    @php
                                        $statusData = $project->getProjectStatus();
                                        $displayStatus = $statusData['status'] ?? 'Incomplete';
                                        $selectedManualStatus = trim((string) ($project->manual_status ?? ''));
                                        if ($selectedManualStatus === '') {
                                            $selectedManualStatus = $displayStatus;
                                        }
                                        $canChangeManualStatus = auth()->user()->can('project_checklist.update')
                                            || ((int) auth()->id() === (int) ($project->created_by ?? 0))
                                            || auth()->user()->hasRole('Admin#'.session('business.id'));
                                    @endphp
                                    @if($hasManualProjectStatusColumn && $canChangeManualStatus)
                                        <select class="form-control input-sm project-status-manual-select" data-project-id="{{ $project->id }}" style="min-width: 145px;">
                                            @foreach($projectStatusOptions as $statusOptionValue)
                                                <option value="{{ $statusOptionValue }}" {{ ($selectedManualStatus === $statusOptionValue) ? 'selected' : '' }}>{{ __($statusOptionValue) }}</option>
                                            @endforeach
                                        </select>
                                    @else
                                        <span class="label label-{{ $statusData['badge_color'] ?? 'primary' }}">{{ $displayStatus }}</span>
                                    @endif
                                </td>
                                <td data-priority="{{ $normalizedPriority }}">
                                    {!! \App\ProjectChecklist::renderPriorityBadge($normalizedPriority) !!}
                                </td>
                                <td>
                                    <div class="progress" style="height: 25px; margin-bottom: 0; border: 1px solid #000;">
                                        <div class="progress-bar animated-progress" role="progressbar" 
                                             style="width: {{ $progress }}%; background-color: {{ $progress_color }}; color: white; line-height: 25px; font-weight: bold; transition: width 1.5s ease-in-out;" 
                                             aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100">
                                            {{ $progress }}%
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @can('project_checklist.update')
                                    <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'edit'], [$project->id]) }}" data-href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'edit'], [$project->id]) }}" class="btn btn-xs btn-primary edit_project_button"><i class="glyphicon glyphicon-edit"></i> @lang("messages.edit")</a>
                                    @endcan
                                    &nbsp;
                                    @if(auth()->user()->hasRole('Admin#'.session('business.id')))
                                        @can('project_checklist.delete')
                                        <button data-href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'destroy'], [$project->id]) }}" class="btn btn-xs btn-danger delete_project_button"><i class="glyphicon glyphicon-trash"></i> @lang("messages.delete")</button>
                                        @endcan
                                    @endif
                                    <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'show'], [$project->id]) }}" class="btn btn-xs btn-info"><i class="glyphicon glyphicon-eye-open"></i> @lang("messages.view")</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            </div>
            
            <!-- Kanban View -->
            <div role="tabpanel" class="tab-pane" id="tab_kanban_view">
            <div id="kanban_view">
                <div class="kanban-container" style="display: flex; gap: 15px; overflow-x: auto; padding: 10px; min-height: 500px;">
                    <!-- Not Started Yet Column -->
                    <div class="kanban-column" data-status="Not Started Yet" style="min-width: 280px; max-width: 280px; background-color: #f5f5f5; border-radius: 5px; padding: 10px;">
                        <div class="kanban-column-header" style="background-color: #74CB80; color: #ffffff; padding: 10px; border-radius: 5px; margin-bottom: 10px; font-weight: bold;">
                            <i class="fa fa-hourglass-start"></i> @lang('Not Started Yet')
                            <span class="badge pull-right" id="count_not_started">0</span>
                        </div>
                        <div class="kanban-column-body" id="kanban_not_started">
                            <!-- Projects will be loaded here -->
                        </div>
                    </div>
                    
                    <!-- Incomplete Column -->
                    <div class="kanban-column" data-status="Incomplete" style="min-width: 280px; max-width: 280px; background-color: #f5f5f5; border-radius: 5px; padding: 10px;">
                        <div class="kanban-column-header" style="background-color: #F56B62; color: #ffffff; padding: 10px; border-radius: 5px; margin-bottom: 10px; font-weight: bold;">
                            <i class="fa fa-times-circle"></i> @lang('Incomplete')
                            <span class="badge pull-right" id="count_incomplete">0</span>
                        </div>
                        <div class="kanban-column-body" id="kanban_incomplete">
                            <!-- Projects will be loaded here -->
                        </div>
                    </div>
                    
                    <!-- In Progress Column -->
                    <div class="kanban-column" data-status="In Progress" style="min-width: 280px; max-width: 280px; background-color: #f5f5f5; border-radius: 5px; padding: 10px;">
                        <div class="kanban-column-header" style="background-color: #5CB7E8; color: #ffffff; padding: 10px; border-radius: 5px; margin-bottom: 10px; font-weight: bold;">
                            <i class="fa fa-spinner"></i> @lang('In Progress')
                            <span class="badge pull-right" id="count_in_progress">0</span>
                        </div>
                        <div class="kanban-column-body" id="kanban_in_progress">
                            <!-- Projects will be loaded here -->
                        </div>
                    </div>
                    
                    <!-- Complete Column -->
                    <div class="kanban-column" data-status="Complete" style="min-width: 280px; max-width: 280px; background-color: #f5f5f5; border-radius: 5px; padding: 10px;">
                        <div class="kanban-column-header" style="background-color: #74CB80; color: #ffffff; padding: 10px; border-radius: 5px; margin-bottom: 10px; font-weight: bold;">
                            <i class="fa fa-check-circle"></i> @lang('Complete')
                            <span class="badge pull-right" id="count_complete">0</span>
                        </div>
                        <div class="kanban-column-body" id="kanban_complete">
                            <!-- Projects will be loaded here -->
                        </div>
                    </div>
                    
                    <!-- Overdue Column -->
                    <div class="kanban-column" data-status="Overdue" style="min-width: 280px; max-width: 280px; background-color: #f5f5f5; border-radius: 5px; padding: 10px;">
                        <div class="kanban-column-header" style="background-color: #F56B62; color: #ffffff; padding: 10px; border-radius: 5px; margin-bottom: 10px; font-weight: bold;">
                            <i class="fa fa-exclamation-triangle"></i> @lang('Overdue')
                            <span class="badge pull-right" id="count_overdue">0</span>
                        </div>
                        <div class="kanban-column-body" id="kanban_overdue">
                            <!-- Projects will be loaded here -->
                        </div>
                    </div>
                    
                    <!-- On Hold Column -->
                    <div class="kanban-column" data-status="On Hold" style="min-width: 280px; max-width: 280px; background-color: #f5f5f5; border-radius: 5px; padding: 10px;">
                        <div class="kanban-column-header" style="background-color: #F2C14E; color: #ffffff; padding: 10px; border-radius: 5px; margin-bottom: 10px; font-weight: bold;">
                            <i class="fa fa-pause-circle"></i> @lang('On Hold')
                            <span class="badge pull-right" id="count_on_hold">0</span>
                        </div>
                        <div class="kanban-column-body" id="kanban_on_hold">
                            <!-- Projects will be loaded here -->
                        </div>
                    </div>
                    
                    <!-- Cancelled Column -->
                    <div class="kanban-column" data-status="Cancelled" style="min-width: 280px; max-width: 280px; background-color: #f5f5f5; border-radius: 5px; padding: 10px;">
                        <div class="kanban-column-header" style="background-color: #9B8AFB; color: #ffffff; padding: 10px; border-radius: 5px; margin-bottom: 10px; font-weight: bold;">
                            <i class="fa fa-ban"></i> @lang('Cancelled')
                            <span class="badge pull-right" id="count_cancelled">0</span>
                        </div>
                        <div class="kanban-column-body" id="kanban_cancelled">
                            <!-- Projects will be loaded here -->
                        </div>
                    </div>
                </div>
            </div>
            </div>
            
            <!-- Gantt View -->
            <div role="tabpanel" class="tab-pane" id="tab_gantt_view">
            <div id="gantt_view">
                <div class="gantt-container" style="overflow-x: auto; padding: 20px;">
                    <div id="gantt_chart" style="min-width: 100%; position: relative;">
                        <!-- Gantt chart will be rendered here -->
                    </div>
                </div>
            </div>
            </div>

            <!-- Calendar View -->
            <div role="tabpanel" class="tab-pane" id="tab_calendar_view">
                <p class="text-muted" style="margin-bottom: 10px;">
                    @lang('Projects appear only on the start date. If start date is missing, the project creation date is used. Click an event to open the project.')
                </p>
                <div id="project_calendar"></div>
            </div>
            </div>
        @endcanany
    @endcomponent

    <div class="modal fade project_modal" tabindex="-1" role="dialog"
    	aria-labelledby="gridSystemModalLabel">
    </div>

</section>
<!-- /.content -->

@push('js')
<script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.4/moment.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/fullcalendar/3.9.0/fullcalendar.min.js"></script>
<script type="text/javascript">
    var calendarEventsData = @json($calendar_events);
    $(document).ready(function() {
        // Animate progress bars on page load
        function animateProgressBars() {
            $('.progress-bar').each(function() {
                var $bar = $(this);
                var width = $bar.attr('aria-valuenow') || $bar.css('width');
                $bar.css('width', '0%');
                setTimeout(function() {
                    $bar.css('width', width + '%');
                }, 100);
            });
        }
        
        // Animate progress bars after a short delay
        setTimeout(animateProgressBars, 300);
        
        // View tabs (Table / Kanban / Gantt / Calendar)
        var currentView = localStorage.getItem('project_view') || 'table';

        function loadCalendarView() {
            var $cal = $('#project_calendar');
            if (!$cal.length) {
                return;
            }
            if ($cal.data('fullCalendar')) {
                $cal.fullCalendar('destroy');
            }
            if (!calendarEventsData || calendarEventsData.length === 0) {
                $cal.html('<div class="alert alert-info text-center">@lang("No projects with dates to display on the calendar.")</div>');
                return;
            }
            $cal.fullCalendar({
                header: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'month,agendaWeek,agendaDay'
                },
                height: 'auto',
                navLinks: true,
                editable: false,
                eventLimit: true,
                events: calendarEventsData,
                eventClick: function(event) {
                    if (event.url) {
                        window.location.href = event.url;
                        return false;
                    }
                }
            });
            setTimeout(function() {
                if ($cal.data('fullCalendar')) {
                    $cal.fullCalendar('render');
                }
            }, 50);
        }

        $('#project_view_tabs a[data-toggle="tab"]').on('shown.bs.tab', function(e) {
            var view = $(e.target).data('view');
            currentView = view;
            localStorage.setItem('project_view', view);
            if (view === 'kanban') {
                loadKanbanView();
            } else if (view === 'gantt') {
                loadGanttView();
            } else if (view === 'calendar') {
                loadCalendarView();
            } else if (view === 'table') {
                if (typeof project_checklist_table !== 'undefined') {
                    project_checklist_table.columns.adjust();
                }
            }
        });

        // Restore last tab from localStorage
        if (currentView === 'kanban') {
            $('#project_view_tabs a[href="#tab_kanban_view"]').tab('show');
            loadKanbanView();
        } else if (currentView === 'gantt') {
            $('#project_view_tabs a[href="#tab_gantt_view"]').tab('show');
            loadGanttView();
        } else if (currentView === 'calendar') {
            $('#project_view_tabs a[href="#tab_calendar_view"]').tab('show');
            loadCalendarView();
        } else {
            $('#project_view_tabs a[href="#tab_table_view"]').tab('show');
        }
        
        // Load Kanban View
        function loadKanbanView() {
            // Clear all columns
            $('.kanban-column-body').empty();
            $('.kanban-column-header .badge').text('0');
            
            // Get projects data
            var projects = {!! json_encode($projects->map(function($project) {
                $statusData = $project->getProjectStatus();
                $total_tasks = $project->tasks->count();
                $progress = 0;
                if ($total_tasks > 0) {
                    $completed_tasks = $project->tasks->where('status', 1)->count();
                    $progress = round(($completed_tasks / $total_tasks) * 100);
                }
                $progress_color = '#F56B62';
                if ($progress > 70) {
                    $progress_color = '#74CB80';
                } elseif ($progress >= 1) {
                    $progress_color = '#5CB7E8';
                }
                
                return [
                    'id' => $project->id,
                    'name' => $project->project_name,
                    'old_status' => $statusData['old_status'],
                    'extra_status' => $statusData['extra_status'],
                    'priority_badge' => \App\ProjectChecklist::renderPriorityBadge($project->priority ?? 'medium'),
                    'progress' => $progress,
                    'progress_color' => $progress_color,
                    'start_date' => $project->start_date ? display_format_date($project->start_date) : null,
                    'end_date' => $project->end_date ? display_format_date($project->end_date) : null,
                    'created_by' => $project->createdBy ? $project->createdBy->user_full_name : '',
                    'project_lead' => $project->projectLead ? ($project->projectLead->user_full_name ?? trim(($project->projectLead->surname ?? '') . ' ' . ($project->projectLead->first_name ?? '') . ' ' . ($project->projectLead->last_name ?? ''))) : null,
                    'assigned_users' => $project->users->pluck('user_full_name')->toArray()
                ];
            })) !!};
            
            // Group projects by status
            projects.forEach(function(project) {
                var status = project.extra_status || project.old_status;
                
                // Map status names to column IDs
                var statusMap = {
                    'Not Started Yet': 'kanban_not_started',
                    'Incomplete': 'kanban_incomplete',
                    'In Progress': 'kanban_in_progress',
                    'Complete': 'kanban_complete',
                    'Overdue': 'kanban_overdue',
                    'On Hold': 'kanban_on_hold',
                    'Cancelled': 'kanban_cancelled'
                };
                
                var countMap = {
                    'Not Started Yet': 'count_not_started',
                    'Incomplete': 'count_incomplete',
                    'In Progress': 'count_in_progress',
                    'Complete': 'count_complete',
                    'Overdue': 'count_overdue',
                    'On Hold': 'count_on_hold',
                    'Cancelled': 'count_cancelled'
                };
                
                var columnId = statusMap[status] || 'kanban_incomplete';
                var countId = countMap[status] || 'count_incomplete';
                
                if ($('#' + columnId).length) {
                    // Break long project names into multiple lines
                    var projectName = project.name;
                    var maxLength = 30; // Characters per line
                    var wrappedName = '';
                    if (projectName.length > maxLength) {
                        for (var i = 0; i < projectName.length; i += maxLength) {
                            wrappedName += projectName.substring(i, i + maxLength);
                            if (i + maxLength < projectName.length) {
                                wrappedName += '<br>';
                            }
                        }
                    } else {
                        wrappedName = projectName;
                    }
                    
                    var cardHtml = '<div class="kanban-card" data-project-id="' + project.id + '" style="background: white; border: 1px solid #ddd; border-radius: 5px; padding: 12px; margin-bottom: 10px; cursor: pointer; box-shadow: 0 2px 4px rgba(0,0,0,0.1); word-wrap: break-word; overflow-wrap: break-word;">' +
                        '<h4 style="margin-top: 0; margin-bottom: 6px; font-size: 14px; font-weight: bold; word-wrap: break-word; overflow-wrap: break-word; line-height: 1.4;">' + wrappedName + '</h4>' +
                        '<div style="margin-bottom: 8px;">' + (project.priority_badge || '') + '</div>' +
                        '<div style="margin-bottom: 8px;">' +
                        '<div class="progress" style="height: 20px; margin-bottom: 5px; border: 1px solid #000;">' +
                        '<div class="progress-bar animated-progress" role="progressbar" style="width: ' + project.progress + '%; background-color: ' + project.progress_color + '; color: white; line-height: 20px; font-weight: bold; font-size: 11px; transition: width 1.5s ease-in-out;">' +
                        project.progress + '%</div></div></div>';
                    
                    if (project.start_date || project.end_date) {
                        cardHtml += '<div style="font-size: 11px; color: #666; margin-bottom: 5px;">';
                        if (project.start_date) {
                            cardHtml += '<i class="fa fa-calendar"></i> Start: ' + project.start_date + '<br>';
                        }
                        if (project.end_date) {
                            cardHtml += '<i class="fa fa-calendar"></i> End: ' + project.end_date;
                        }
                        cardHtml += '</div>';
                    }
                    
                    if (project.project_lead) {
                        cardHtml += '<div style="font-size: 11px; color: #666; margin-bottom: 5px;"><i class="fa fa-user"></i> Head/Owner: ' + project.project_lead + '</div>';
                    }
                    
                    if (project.assigned_users && project.assigned_users.length > 0) {
                        cardHtml += '<div style="font-size: 11px; color: #666; margin-bottom: 5px;"><i class="fa fa-users"></i> ' + project.assigned_users.slice(0, 2).join(', ') + (project.assigned_users.length > 2 ? ' +' + (project.assigned_users.length - 2) : '') + '</div>';
                    }
                    
                    var editBtn = '';
                    @can('project_checklist.update')
                    editBtn = '<a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, "edit"], ["__ID__"]) }}" data-href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, "edit"], ["__ID__"]) }}" class="btn btn-xs btn-primary edit_project_button" style="margin-right: 5px;"><i class="fa fa-edit"></i> Edit</a>';
                    @endcan
                    
                    cardHtml += '<div style="margin-top: 8px; padding-top: 8px; border-top: 1px solid #eee;">' +
                        '<a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, "show"], ["__ID__"]) }}" class="btn btn-xs btn-info" style="margin-right: 5px;"><i class="fa fa-eye"></i> View</a>' +
                        editBtn +
                        '</div></div>';
                    
                    cardHtml = cardHtml.replace(/__ID__/g, project.id);
                    $('#' + columnId).append(cardHtml);
                    
                    // Animate progress bar after appending
                    var $progressBar = $('#' + columnId).find('.progress-bar').last();
                    if ($progressBar.length) {
                        var progressWidth = project.progress + '%';
                        $progressBar.css('width', '0%');
                        setTimeout(function() {
                            $progressBar.css('width', progressWidth);
                        }, 100);
                    }
                    
                    // Update count
                    var currentCount = parseInt($('#' + countId).text()) || 0;
                    $('#' + countId).text(currentCount + 1);
                }
            });
        }
        
        // Load Gantt View
        function loadGanttView() {
            var projects = {!! json_encode($projects->map(function($project) {
                $statusData = $project->getProjectStatus();
                $total_tasks = $project->tasks->count();
                $progress = 0;
                if ($total_tasks > 0) {
                    $completed_tasks = $project->tasks->where('status', 1)->count();
                    $progress = round(($completed_tasks / $total_tasks) * 100);
                }
                $progress_color = '#F56B62';
                if ($progress > 70) {
                    $progress_color = '#74CB80';
                } elseif ($progress >= 1) {
                    $progress_color = '#5CB7E8';
                }
                
                $start_date = $project->start_date ? \Carbon\Carbon::parse($project->start_date) : \Carbon\Carbon::parse($project->created_at);
                $end_date = $project->end_date ? \Carbon\Carbon::parse($project->end_date) : ($start_date->copy()->addDays(30));
                
                return [
                    'id' => $project->id,
                    'name' => $project->project_name,
                    'start_date' => $start_date->format('Y-m-d'),
                    'end_date' => $end_date->format('Y-m-d'),
                    'progress' => $progress,
                    'progress_color' => $progress_color,
                    'status' => $statusData['extra_status'] || $statusData['old_status']
                ];
            })) !!};
            
            if (projects.length === 0) {
                $('#gantt_chart').html('<div class="alert alert-info text-center">@lang("No projects found")</div>');
                return;
            }
            
            // Find min and max dates
            var minDate = new Date(projects[0].start_date);
            var maxDate = new Date(projects[0].end_date);
            
            projects.forEach(function(project) {
                var start = new Date(project.start_date);
                var end = new Date(project.end_date);
                if (start < minDate) minDate = start;
                if (end > maxDate) maxDate = end;
            });
            
            // Add padding
            minDate.setDate(minDate.getDate() - 7);
            maxDate.setDate(maxDate.getDate() + 7);
            
            // Calculate cell width
            var daysDiff = Math.ceil((maxDate - minDate) / (1000 * 60 * 60 * 24));
            var cellWidth = Math.max(20, Math.min(50, 1500 / daysDiff));
            
            // Generate month headers
            var monthHeaders = [];
            var currentDate = new Date(minDate);
            var currentMonth = '';
            
            while (currentDate <= maxDate) {
                var monthKey = currentDate.getFullYear() + '-' + (currentDate.getMonth() + 1);
                if (monthKey !== currentMonth) {
                    currentMonth = monthKey;
                    var monthStart = new Date(currentDate);
                    var monthEnd = new Date(currentDate.getFullYear(), currentDate.getMonth() + 1, 0);
                    monthEnd = monthEnd > maxDate ? maxDate : monthEnd;
                    var monthDays = Math.ceil((monthEnd - monthStart) / (1000 * 60 * 60 * 24)) + 1;
                    monthHeaders.push({
                        start: new Date(monthStart),
                        end: monthEnd,
                        days: monthDays,
                        label: currentDate.toLocaleDateString('en-US', { month: 'short', year: 'numeric' })
                    });
                }
                currentDate.setDate(currentDate.getDate() + 1);
            }
            
            // Build Gantt HTML
            var ganttHtml = '<div style="border: 1px solid #ddd; border-radius: 5px; overflow: hidden; background: white;">';
            
            // Month headers
            ganttHtml += '<div style="display: flex; background-color: #f8f9fa; border-bottom: 2px solid #ddd;">';
            ganttHtml += '<div style="width: 250px; padding: 10px; font-weight: bold; border-right: 1px solid #ddd; position: sticky; left: 0; background-color: #f8f9fa; z-index: 20;">@lang("Project")</div>';
            monthHeaders.forEach(function(month) {
                ganttHtml += '<div style="flex: ' + month.days + '; padding: 10px; text-align: center; border-right: 1px solid #ddd; font-weight: bold;">' + month.label + '</div>';
            });
            ganttHtml += '</div>';
            
            // Date headers
            ganttHtml += '<div style="display: flex; background-color: #e9ecef; border-bottom: 1px solid #ddd;">';
            ganttHtml += '<div style="width: 250px; padding: 5px; border-right: 1px solid #ddd; position: sticky; left: 0; background-color: #e9ecef; z-index: 20;"></div>';
            currentDate = new Date(minDate);
            var dayIndex = 0;
            while (currentDate <= maxDate) {
                var dayOfMonth = currentDate.getDate();
                var isWeekend = currentDate.getDay() === 0 || currentDate.getDay() === 6;
                var bgColor = isWeekend ? '#f0f0f0' : '#fff';
                ganttHtml += '<div style="width: ' + cellWidth + 'px; min-width: ' + cellWidth + 'px; padding: 5px; text-align: center; border-right: 1px solid #ddd; background-color: ' + bgColor + '; font-size: 11px;">' + dayOfMonth + '</div>';
                currentDate.setDate(currentDate.getDate() + 1);
                dayIndex++;
            }
            ganttHtml += '</div>';
            
            // Project rows
            projects.forEach(function(project) {
                var startDate = new Date(project.start_date);
                var endDate = new Date(project.end_date);
                
                var startOffset = Math.ceil((startDate - minDate) / (1000 * 60 * 60 * 24));
                var duration = Math.ceil((endDate - startDate) / (1000 * 60 * 60 * 24)) + 1;
                
                var barWidth = duration * cellWidth;
                var barLeft = startOffset * cellWidth;
                
                ganttHtml += '<div style="display: flex; border-bottom: 1px solid #eee; min-height: 35px; align-items: center; position: relative;">';
                
                // Project name (sticky)
                // Break long project names into multiple lines
                var projectName = project.name;
                var maxLength = 25; // Characters per line
                var wrappedProjectName = '';
                if (projectName.length > maxLength) {
                    for (var i = 0; i < projectName.length; i += maxLength) {
                        wrappedProjectName += projectName.substring(i, i + maxLength);
                        if (i + maxLength < projectName.length) {
                            wrappedProjectName += '<br>';
                        }
                    }
                } else {
                    wrappedProjectName = projectName;
                }
                
                ganttHtml += '<div style="width: 250px; padding: 10px; border-right: 1px solid #ddd; position: sticky; left: 0; background-color: white; z-index: 10; min-height: 35px; display: flex; flex-direction: column; justify-content: center; word-wrap: break-word; overflow-wrap: break-word;">';
                ganttHtml += '<div style="margin-bottom: 5px; font-size: 14px; font-weight: bold; word-wrap: break-word; overflow-wrap: break-word; line-height: 1.4;">' + wrappedProjectName + '</div>';
                ganttHtml += '<div style="font-size: 11px; color: #666;">' + project.start_date + ' - ' + project.end_date + '</div>';
                ganttHtml += '<div style="font-size: 11px; color: #666;">Progress: ' + project.progress + '%</div>';
                ganttHtml += '</div>';
                
                // Timeline
                ganttHtml += '<div style="flex: 1; position: relative; min-height: 35px; padding: 7px 0;">';
                
                // Grid background
                currentDate = new Date(minDate);
                dayIndex = 0;
                while (currentDate <= maxDate) {
                    var isWeekend = currentDate.getDay() === 0 || currentDate.getDay() === 6;
                    var bgColor = isWeekend ? '#f9f9f9' : '#fff';
                    ganttHtml += '<div style="position: absolute; left: ' + (dayIndex * cellWidth) + 'px; width: ' + cellWidth + 'px; height: 100%; background-color: ' + bgColor + '; border-right: 1px solid #eee;"></div>';
                    currentDate.setDate(currentDate.getDate() + 1);
                    dayIndex++;
                }
                
                // Project bar
                var barColor = project.progress_color;
                
                // Calculate max characters that can fit in the bar
                var maxChars = Math.floor(barWidth / 7); // Approximate 7px per character
                var displayName = project.name;
                var needsTruncation = false;
                
                if (project.name.length > maxChars && maxChars > 0) {
                    displayName = project.name.substring(0, Math.max(10, maxChars - 3)) + '...';
                    needsTruncation = true;
                }
                
                // If bar is too narrow, show only progress percentage
                if (barWidth < 60) {
                    displayName = project.progress + '%';
                }
                
                ganttHtml += '<div style="position: absolute; left: ' + barLeft + 'px; width: ' + barWidth + 'px; height: 25px; background-color: ' + barColor + '; border-radius: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.2); display: flex; align-items: center; justify-content: center; color: black; font-weight: bold; font-size: 11px; cursor: pointer; overflow: hidden; word-wrap: break-word; overflow-wrap: break-word;" title="' + project.name + ' (' + project.progress + '%)" onclick="window.location.href=\'{{ action([\App\Http\Controllers\ProjectChecklistController::class, "show"], ["__ID__"]) }}\'.replace(\'__ID__\', ' + project.id + ')">';
                
                if (barWidth >= 60) {
                    // For wider bars, show name with proper wrapping
                    ganttHtml += '<div style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap; padding: 0 5px; max-width: 100%; word-break: break-word;">' + displayName + '</div>';
                } else {
                    // For narrow bars, just show percentage
                    ganttHtml += '<div style="padding: 0 5px; text-align: center;">' + displayName + '</div>';
                }
                
                ganttHtml += '</div>';
                
                // Progress indicator
                if (project.progress > 0) {
                    var progressWidth = (project.progress / 100) * barWidth;
                    ganttHtml += '<div style="position: absolute; left: ' + barLeft + 'px; width: ' + progressWidth + 'px; height: 3px; background-color: rgba(0,0,0,0.4); bottom: 5px; border-radius: 2px;"></div>';
                }
                
                ganttHtml += '</div></div>';
            });
            
            ganttHtml += '</div>';
            $('#gantt_chart').html(ganttHtml);
        }
        
        //Project checklist table (client-side)
        var project_checklist_table = $('#project_checklist_table').DataTable({
            processing: true,
            // Default order: Created At column DESC
            order: [[7, 'desc']],
            columnDefs: [
                { width: "5%", targets: 1 },
                { width: "20%", targets: 5 },
                { width: "100%", targets: 10 },
                { orderable: true, targets: 7, type: 'num' }
            ],
            stateSave: false
        });
        setTimeout(function() {
            if (typeof project_checklist_table !== 'undefined') {
                project_checklist_table.columns.adjust();
            }
        }, 300);

        // Status, Project, User, Tag, Priority filters
        var statusFilter = '';
        var userFilter = '';
        var projectNameFilter = '';
        var tagFilter = '';
        var priorityFilter = '';
        $.fn.dataTable.ext.search.push(
            function(settings, data, dataIndex) {
                if (settings.nTable.id !== 'project_checklist_table') {
                    return true;
                }
                var $row = $(project_checklist_table.row(dataIndex).node());
                var statusMatched = true;
                var projectNameMatched = true;
                var userMatched = true;
                var tagMatched = true;
                var priorityMatched = true;

                if (statusFilter !== '') {
                    var rowStatusCell = $row.find('td:eq(8)');
                    var rowStatusText = rowStatusCell.find('.project-status-manual-select option:selected').text().trim() || rowStatusCell.find('.label').text().trim();
                    statusMatched = rowStatusText.indexOf(statusFilter) !== -1;
                }

                if (projectNameFilter !== '') {
                    var rowProjectName = ($row.find('td:eq(1)').attr('data-project-name') || $row.find('td:eq(1)').text() || '').toLowerCase();
                    projectNameMatched = rowProjectName.indexOf(projectNameFilter.toLowerCase()) !== -1;
                }

                if (userFilter !== '') {
                    var userText = (
                        $row.find('td:eq(4)').text() + ' ' +
                        $row.find('td:eq(5)').text() + ' ' +
                        $row.find('td:eq(6)').text()
                    ).toLowerCase();
                    userMatched = userText.indexOf(userFilter.toLowerCase()) !== -1;
                }

                if (tagFilter !== '') {
                    var rowTagText = $row.find('td:eq(1)').text().toLowerCase();
                    tagMatched = rowTagText.indexOf(tagFilter.toLowerCase()) !== -1;
                }

                if (priorityFilter !== '') {
                    var rowPriority = ($row.attr('data-priority') || $row.find('td:eq(9)').attr('data-priority') || '').toLowerCase();
                    priorityMatched = rowPriority === priorityFilter.toLowerCase();
                }

                return statusMatched && projectNameMatched && userMatched && tagMatched && priorityMatched;
            }
        );

        $('#status_filter').on('change', function() {
            statusFilter = $(this).val();
            project_checklist_table.draw();
        });
        $('#project_name_filter').on('change', function() {
            projectNameFilter = $(this).val();
            project_checklist_table.draw();
        });
        $('#user_filter').on('change', function() {
            userFilter = $(this).val();
            project_checklist_table.draw();
        });
        $('#tag_filter, #department_filter').on('change', function() {
            tagFilter = $(this).val();
            project_checklist_table.draw();
        });
        $('#priority_filter').on('change', function() {
            priorityFilter = $(this).val();
            project_checklist_table.draw();
        });
        var urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('status')) {
            var preStatus = urlParams.get('status');
            $('#status_filter').val(preStatus);
            statusFilter = preStatus;
        }
        if (urlParams.has('project_name')) {
            var preProjectName = urlParams.get('project_name');
            $('#project_name_filter').val(preProjectName).trigger('change.select2');
            projectNameFilter = preProjectName;
        }
        if (urlParams.has('user')) {
            var preUser = urlParams.get('user');
            $('#user_filter').val(preUser).trigger('change.select2');
            userFilter = preUser;
        }
        if (urlParams.has('tag')) {
            var preTag = urlParams.get('tag');
            $('#tag_filter').val(preTag).trigger('change.select2');
            tagFilter = preTag;
        }
        if (urlParams.has('priority')) {
            var prePriority = urlParams.get('priority');
            $('#priority_filter').val(prePriority).trigger('change.select2');
            priorityFilter = prePriority;
        }
        if (statusFilter !== '' || projectNameFilter !== '' || userFilter !== '' || tagFilter !== '' || priorityFilter !== '') {
            project_checklist_table.draw();
        }

        $('#download_project_checklist_btn').on('click', function(e) {
            e.preventDefault();
            var baseUrl = $(this).data('base-url') || $(this).attr('href');
            var params = new URLSearchParams(window.location.search);
            var setOrDelete = function(key, val) {
                if (val && $.trim(val) !== '') {
                    params.set(key, $.trim(val));
                } else {
                    params.delete(key);
                }
            };
            setOrDelete('status', $('#status_filter').val());
            setOrDelete('project_name', $('#project_name_filter').val());
            setOrDelete('user', $('#user_filter').val());
            setOrDelete('tag', $('#tag_filter').val() || $('#department_filter').val());
            setOrDelete('priority', $('#priority_filter').val());
            setOrDelete('search', project_checklist_table ? project_checklist_table.search() : '');
            var qs = params.toString();
            window.location.href = qs ? (baseUrl + '?' + qs) : baseUrl;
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

        $('.select2').select2({ width: '100%' });

        $(document).on('click', '.edit_project_button', function(e) {
            e.preventDefault();
            var href = $(this).data('href') || $(this).attr('href');
            if (!href) {
                return;
            }
            $.ajax({
                url: href,
                dataType: 'html',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                success: function(result) {
                    $('.project_modal').html(result).modal('show');
                },
                error: function() {
                    // Fallback: open full edit page if modal load fails.
                    window.location.href = href;
                }
            });
        });

        $(document).on('click', '.delete_project_button', function(e) {
            e.preventDefault();
            var href = $(this).data('href');
            // Ask for confirmation before deleting
            if (! confirm('@lang("messages.are_you_sure")')) {
                return;
            }
            $.ajax({
                url: href,
                method: 'DELETE',
                dataType: 'json',
                data: { _token: $('meta[name="csrf-token"]').attr('content') },
                success: function(result) {
                    if (result.success) {
                        toastr.success(result.msg);
                        // reload page to refresh table since it's client-side
                        location.reload();
                    } else {
                        toastr.error((result && result.msg) ? result.msg : '@lang("messages.something_went_wrong")');
                    }
                },
                error: function() {
                    toastr.error('@lang("messages.something_went_wrong")');
                }
            });
        });

        $('.project_modal').on('shown.bs.modal', function() {
            var $projectNameInput = $(this).find('input[name="project_name"]:visible:first');
            if ($projectNameInput.length) {
                $projectNameInput.trigger('focus');
            }
            
            // Re-initialize Select2 in modal if needed
            var $modal = $(this);
            setTimeout(function() {
                try {
                    // Destroy existing select2 if any
                    $('.select2', $modal).each(function() {
                        if ($(this).hasClass('select2-hidden-accessible')) {
                            $(this).select2('destroy');
                        }
                    });
                    
                    // Initialize select2 with proper configuration for modal
                    $('.select2', $modal).select2({ 
                        width: '100%', 
                        dropdownParent: $modal,
                        closeOnSelect: false
                    });
                    
                    // For multiple select (Assign Users), close dropdown after selection
                    $('select.select2[multiple]', $modal).off('select2:select select2:unselect').on('select2:select select2:unselect', function (e) {
                        var $select = $(this);
                        setTimeout(function() {
                            $select.select2('close');
                        }, 150);
                    });
                } catch (e) {
                    console.log('Select2 re-initialization error:', e);
                }
            }, 200);
        });

        // Handle project form submit inside modal via AJAX so we can redirect to index after update
        $(document).on('submit', 'form#project_form', function(e) {
            if (!$(this).closest('.project_modal').length) {
                return true;
            }
            e.preventDefault();
            var $form = $(this);
            var url = $form.attr('action');
            var data = new FormData($form[0]);
            var manualStatus = $form.find('[name="manual_status"]').val();
            if (manualStatus !== undefined && manualStatus !== null && manualStatus !== '') {
                data.set('manual_status', manualStatus);
            }

            $.ajax({
                url: url,
                method: 'POST',
                data: data,
                dataType: 'json',
                processData: false,
                contentType: false,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                success: function(result) {
                    if (result.success) {
                        $('.project_modal').modal('hide');
                        toastr.success(result.msg);
                        // Redirect to project checklist index
                        window.location.href = '{{ action([\App\Http\Controllers\ProjectChecklistController::class, "index"]) }}';
                    } else {
                        toastr.error((result && result.msg) ? result.msg : '@lang("messages.something_went_wrong")');
                    }
                },
                error: function() {
                    toastr.error('@lang("messages.something_went_wrong")');
                }
            });
        });
    });
</script>

<style>
    /* Progress bar animation */
    .animated-progress {
        animation: progressAnimation 1.5s ease-in-out;
        transition: width 1.5s ease-in-out, background-color 0.3s ease;
    }
    
    @keyframes progressAnimation {
        from {
            width: 0%;
        }
    }
    
    /* Smooth animation on load */
    .progress-bar {
        position: relative;
        overflow: hidden;
    }
    
    .progress-bar::after {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        bottom: 0;
        right: 0;
        background-image: linear-gradient(
            -45deg,
            rgba(255, 255, 255, 0.2) 25%,
            transparent 25%,
            transparent 50%,
            rgba(255, 255, 255, 0.2) 50%,
            rgba(255, 255, 255, 0.2) 75%,
            transparent 75%,
            transparent
        );
        background-size: 1rem 1rem;
        animation: progressBarStripes 1s linear infinite;
        opacity: 0.3;
    }
    
    @keyframes progressBarStripes {
        0% {
            background-position: 0 0;
        }
        100% {
            background-position: 1rem 0;
        }
    }
</style>
@endpush
@endsection