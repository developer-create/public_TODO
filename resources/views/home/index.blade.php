@extends('layouts.app')
@section('title', __('home.home'))

@section('content')
<style>
.dash-header-actions {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}
.dash-user-card .box-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 8px;
}
.dash-user-card .box-header::before,
.dash-user-card .box-header::after {
  display: none;
}
.dash-user-search {
  padding: 10px 14px;
  border-bottom: 1px solid #eef2f7;
  background: #f8fafc;
  position: relative;
}
.dash-user-search .fa-search {
  position: absolute;
  left: 26px;
  top: 50%;
  transform: translateY(-50%);
  color: #94a3b8;
  font-size: 13px;
  pointer-events: none;
}
.dash-user-search input {
  width: 100%;
  padding: 7px 12px 7px 32px;
  border: 1px solid #dbe2ea;
  border-radius: 8px;
  font-size: 13px;
  color: #1e293b;
  background: #ffffff;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.dash-user-search input:focus {
  outline: none;
  border-color: #245b80;
  box-shadow: 0 0 0 3px rgba(36, 91, 128, 0.12);
}
.dash-user-list {
  list-style: none;
  margin: 0;
  padding: 0;
  max-height: 340px;
  overflow-y: auto;
}
.dash-user-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 10px 14px;
  border-bottom: 1px solid #f1f5f9;
  transition: background-color 0.15s ease;
}
.dash-user-item:last-child {
  border-bottom: none;
}
.dash-user-item:hover {
  background-color: #f8fafc;
}
.dash-user-left {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 0;
  flex: 1;
}
.dash-user-avatar {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 12px;
  font-weight: 700;
  flex-shrink: 0;
  text-transform: uppercase;
}
.dash-user-avatar--present {
  background: #dcfce7;
  color: #15803d;
}
.dash-user-avatar--absent {
  background: #fee2e2;
  color: #b91c1c;
}
.dash-user-info {
  min-width: 0;
  flex: 1;
}
.dash-user-name {
  display: block;
  font-size: 13px;
  font-weight: 600;
  color: #0f172a;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.dash-user-meta {
  display: block;
  font-size: 11.5px;
  color: #64748b;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  margin-top: 2px;
}
.dash-view-details-btn {
  flex-shrink: 0;
  padding: 4px 10px;
  border-radius: 6px;
  font-size: 11.5px;
  font-weight: 600;
  border: 1px solid #dbe2ea;
  background: #ffffff;
  color: #245b80;
  text-decoration: none !important;
  transition: all 0.15s ease;
  white-space: nowrap;
}
.dash-view-details-btn:hover {
  background: #245b80;
  border-color: #245b80;
  color: #ffffff;
}
.dash-view-more-wrap {
  padding: 10px 14px;
  border-top: 1px solid #eef2f7;
  background: #f8fafc;
  text-align: center;
}
.dash-view-more-btn {
  width: 100%;
  padding: 6px 12px;
  border-radius: 7px;
  border: 1px solid #cbd5e1;
  background: #ffffff;
  color: #1e293b;
  font-size: 12.5px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.15s ease;
}
.dash-view-more-btn:hover {
  background: #f1f5f9;
  border-color: #94a3b8;
}
.dash-empty-state {
  padding: 20px 14px;
  text-align: center;
  color: #64748b;
  font-size: 13px;
  margin: 0;
}
</style>

<!-- Content Header (Page header) -->
<section class="content-header content-header-custom">
    <h1 style="display:flex;align-items:center;gap:8px;margin-bottom:2px;">
        {{ __('home.welcome_message', ['name' => Session::get('user.first_name')]) }} <span style="font-size:24px;">👋</span>
    </h1>
    <p class="akalp-welcome-sub" style="margin:2px 0 0;font-size:13.5px;opacity:0.78;">Here's what's happening today</p>
</section>
<!-- Main content -->
<section class="content content-custom no-print">
    <br>
    @if(!empty($show_in_review_section) && !empty($in_review_tasks) && $in_review_tasks->count() > 0)
        <div class="row">
            <div class="col-md-12">
                <div class="box box-warning">
                    <div class="box-header with-border">
                        <h3 class="box-title text-warning" style="font-weight: bold;"><i class="fas fa-eye"></i> @lang('Tasks In Review') ({{ $in_review_tasks->count() }})</h3>
                    </div>
                    <div class="box-body" style="max-height: 400px; overflow-y: auto; padding: 15px;">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" style="margin-bottom: 0;">
                                <thead>
                                    <tr>
                                        <th>@lang('Task Name')</th>
                                        <th>@lang('Project Name')</th>
                                        <th>@lang('Project Lead')</th>
                                        <th>@lang('Observer')</th>
                                        <th>@lang('Assignee')</th>
                                        <th>@lang('Status')</th>
                                        <th>@lang('Action')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($in_review_tasks as $task_row)
                                        @php
                                            $project = $task_row->project;
                                            $project_lead = optional($project)->projectLead;
                                            $project_lead_name = $project_lead ? ($project_lead->user_full_name ?? trim(($project_lead->surname ?? '') . ' ' . ($project_lead->first_name ?? '') . ' ' . ($project_lead->last_name ?? ''))) : '-';
                                            $project_lead_name = !empty(trim($project_lead_name)) ? $project_lead_name : '-';

                                            $observers = optional($project)->observers;
                                            $observer_names = ($observers && $observers->count() > 0)
                                                ? $observers->map(function($obs) {
                                                    return $obs->user_full_name ?? trim(($obs->surname ?? '') . ' ' . ($obs->first_name ?? '') . ' ' . ($obs->last_name ?? ''));
                                                })->filter()->join(', ')
                                                : '-';
                                            $observer_names = !empty(trim($observer_names)) ? $observer_names : '-';
                                        @endphp
                                        <tr>
                                            <td>
                                                <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'showTaskView'], [$task_row->id]) }}" style="font-weight: bold; color: #3c8dbc; text-decoration: none;">
                                                    {{ $task_row->task_name }}
                                                </a>
                                            </td>
                                            <td>{{ optional($project)->project_name ?? '-' }}</td>
                                            <td>{{ $project_lead_name }}</td>
                                            <td>{{ $observer_names }}</td>
                                            <td>{{ optional($task_row->assignedUser)->user_full_name ?? '-' }}</td>
                                            <td>
                                                <span class="label bg-yellow">@lang('In review')</span>
                                            </td>
                                            <td>
                                                <button type="button"
                                                    class="btn btn-xs btn-primary btn-notify-task-lead"
                                                    data-task-id="{{ $task_row->id }}"
                                                    title="Send notification to Project Lead / Team Lead via Team Chat">
                                                    <i class="fas fa-comment-dots"></i> Notify Lead
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="row">
        <!-- Calendar Widget -->
        <div class="col-md-4" style="display: none;">
            <div class="box box-primary dash-user-card">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fas fa-calendar-alt text-primary"></i> @lang('lang_v1.calendar')</h3>
                    <div class="dash-header-actions">
                        <a href="{{ route('calendar') }}" class="dash-view-details-btn">
                            <i class="fas fa-expand-alt"></i> @lang('messages.view')
                        </a>
                    </div>
                </div>
                <div class="box-body">
                    <style>
                        #dashboard_calendar .fc-month-view .fc-event-container,
                        #dashboard_calendar .fc-month-view .fc-more-cell {
                            display: none !important;
                        }
                        #dashboard_calendar .fc-month-view .fc-day-top {
                            text-align: center;
                            padding-top: 3px;
                            padding-bottom: 3px;
                        }
                        #dashboard_calendar .fc-month-view .fc-day-number {
                            float: none !important;
                            display: inline-block;
                        }
                        #dashboard_calendar .dashboard-cal-day-count-wrap {
                            display: flex;
                            justify-content: center;
                            margin-top: 3px;
                        }
                        #dashboard_calendar .dashboard-cal-day-count {
                            display: inline-flex;
                            align-items: center;
                            justify-content: center;
                            min-width: 20px;
                            height: 20px;
                            padding: 0 6px;
                            border-radius: 999px;
                            background: #6366f1;
                            color: #ffffff !important;
                            font-size: 11px;
                            font-weight: 700;
                            line-height: 1;
                            cursor: pointer;
                            box-shadow: 0 1px 3px rgba(99, 102, 241, 0.4);
                        }
                        #dashboard_calendar .dashboard-cal-day-count:hover {
                            background: #4f46e5;
                        }
                        .dash-user-work-mode {
                            color: #245b80;
                            font-size: 11.5px;
                        }
                        html.akalp-dark .dash-user-work-mode,
                        html.akalp-dark .dash-user-work-mode i,
                        html.akalp-dark #emp_past_month_label {
                            color: #ffffff !important;
                        }
                        #emp_att_summary_badges {
                            margin-top: 10px !important;
                            display: flex;
                            flex-wrap: wrap;
                            gap: 10px !important;
                        }
                        #emp_att_summary_badges .att-summary-rect-badge {
                            display: inline-flex;
                            align-items: center;
                            gap: 6px;
                            padding: 7px 14px !important;
                            border-radius: 6px !important;
                            font-size: 13.5px !important;
                            font-weight: 600 !important;
                            line-height: 1.25 !important;
                            color: #ffffff !important;
                            letter-spacing: 0.2px;
                            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.18);
                        }
                        #emp_att_summary_badges .att-summary-rect-badge strong {
                            font-size: 15px !important;
                            font-weight: 800 !important;
                            color: #ffffff !important;
                        }
                    </style>
                    <div id="dashboard_calendar"></div>
                </div>
            </div>
        </div>

        @if(!empty($can_view_all_attendance))
            <!-- Present Users -->
            <div class="col-md-4" style="display: none;">
                <div class="box box-success dash-user-card">
                    <div class="box-header with-border">
                        <h3 class="box-title text-success">
                            <i class="fas fa-user-check"></i> @lang('essentials::lang.present')
                            <span class="badge bg-green">{{ $present_users->count() }}</span>
                        </h3>
                    </div>
                    <div class="box-body" style="padding: 0;">
                        @if($present_users->count() > 0)
                            <div class="dash-user-search">
                                <i class="fas fa-search"></i>
                                <input type="text" id="present_users_search" placeholder="Search present users..." autocomplete="off">
                            </div>
                            <ul class="dash-user-list" id="present_users_list">
                                @foreach($present_users as $present_row)
                                    @php
                                        $emp = $present_row->employee;
                                        $full_name = optional($emp)->user_full_name ?: '-';
                                        $dept_name = optional(optional($emp)->department)->name;
                                        $work_mode = optional($emp)->work_mode_name ?: '-';
                                        $initials = strtoupper(substr(trim(optional($emp)->first_name ?: $full_name), 0, 1) . substr(trim(optional($emp)->last_name ?: ''), 0, 1));
                                    @endphp
                                    <li class="dash-user-item"
                                        data-name="{{ strtolower($full_name . ' ' . ($dept_name ?? '') . ' ' . $work_mode) }}"
                                        style="{{ $loop->index >= 5 ? 'display: none;' : '' }}">
                                        <div class="dash-user-left">
                                            <span class="dash-user-avatar dash-user-avatar--present">{{ $initials ?: 'U' }}</span>
                                            <div class="dash-user-info">
                                                <span class="dash-user-name" title="{{ $full_name }}">{{ $full_name }}</span>
                                                <span class="dash-user-meta text-success">
                                                    <i class="fas fa-clock"></i> @format_datetime($present_row->clock_in_time)
                                                    @if(!empty($dept_name)) &middot; {{ $dept_name }} @endif
                                                </span>
                                                <span class="dash-user-meta dash-user-work-mode">
                                                    <i class="fas fa-map-marker-alt"></i> Work Mode: {{ $work_mode }}
                                                </span>
                                            </div>
                                        </div>
                                        @if(!empty($emp) && auth()->user()->can('user.view'))
                                            <a href="{{ action([\App\Http\Controllers\ManageUserController::class, 'show'], [$emp->id]) }}" class="dash-view-details-btn">
                                                View Details
                                            </a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                            <p id="present_users_empty" class="dash-empty-state" style="display: none;">No matching present users found.</p>
                            @if($present_users->count() > 5)
                                <div class="dash-view-more-wrap">
                                    <button type="button" id="present_users_toggle" class="dash-view-more-btn" data-total="{{ $present_users->count() }}" data-expanded="false">
                                        View More ({{ $present_users->count() - 5 }} more)
                                    </button>
                                </div>
                            @endif
                        @else
                            <p class="dash-empty-state">@lang('essentials::lang.present'): 0</p>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Absent Users -->
            <div class="col-md-4" style="display: none;">
                <div class="box box-danger dash-user-card">
                    <div class="box-header with-border">
                        <h3 class="box-title text-danger">
                            <i class="fas fa-user-times"></i> @lang('essentials::lang.absent')
                            <span class="badge bg-red">{{ $absent_users->count() }}</span>
                        </h3>
                    </div>
                    <div class="box-body" style="padding: 0;">
                        @if($absent_users->count() > 0)
                            <div class="dash-user-search">
                                <i class="fas fa-search"></i>
                                <input type="text" id="absent_users_search" placeholder="Search absent users..." autocomplete="off">
                            </div>
                            <ul class="dash-user-list" id="absent_users_list">
                                @foreach($absent_users as $absent_user)
                                    @php
                                        $full_name = $absent_user->user_full_name ?: '-';
                                        $dept_name = optional($absent_user->department)->name;
                                        $work_mode = $absent_user->work_mode_name ?: '-';
                                        $initials = strtoupper(substr(trim($absent_user->first_name ?: $full_name), 0, 1) . substr(trim($absent_user->last_name ?: ''), 0, 1));
                                    @endphp
                                    <li class="dash-user-item"
                                        data-name="{{ strtolower($full_name . ' ' . ($dept_name ?? '') . ' ' . $work_mode) }}"
                                        style="{{ $loop->index >= 5 ? 'display: none;' : '' }}">
                                        <div class="dash-user-left">
                                            <span class="dash-user-avatar dash-user-avatar--absent">{{ $initials ?: 'U' }}</span>
                                            <div class="dash-user-info">
                                                <span class="dash-user-name" title="{{ $full_name }}">{{ $full_name }}</span>
                                                <span class="dash-user-meta">{{ $dept_name ?: 'Not clocked in today' }}</span>
                                                <span class="dash-user-meta dash-user-work-mode">
                                                    <i class="fas fa-map-marker-alt"></i> Work Mode: {{ $work_mode }}
                                                </span>
                                            </div>
                                        </div>
                                        @if(auth()->user()->can('user.view'))
                                            <a href="{{ action([\App\Http\Controllers\ManageUserController::class, 'show'], [$absent_user->id]) }}" class="dash-view-details-btn">
                                                View Details
                                            </a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                            <p id="absent_users_empty" class="dash-empty-state" style="display: none;">No matching absent users found.</p>
                            @if($absent_users->count() > 5)
                                <div class="dash-view-more-wrap">
                                    <button type="button" id="absent_users_toggle" class="dash-view-more-btn" data-total="{{ $absent_users->count() }}" data-expanded="false">
                                        View More ({{ $absent_users->count() - 5 }} more)
                                    </button>
                                </div>
                            @endif
                        @else
                            <p class="dash-empty-state">@lang('essentials::lang.absent'): 0</p>
                        @endif
                    </div>
                </div>
            </div>
        @else
            <!-- Attendance Widget (own) -->
            <div class="col-md-4">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">@lang('essentials::lang.attendance')</h3>
                    </div>
                    <div class="box-body text-center">
                        @if(!empty($attendance))
                            <h4 class="text-success"><i class="fas fa-check-circle"></i> @lang('essentials::lang.clock_in'): @format_datetime($attendance->clock_in_time)</h4>
                            @if(!empty($attendance->clock_out_time))
                                <h4 class="text-danger"><i class="fas fa-sign-out-alt"></i> @lang('essentials::lang.clock_out'): @format_datetime($attendance->clock_out_time)</h4>
                            @else
                                <h4 class="text-warning"><i class="fas fa-clock"></i> @lang('essentials::lang.clock_out'): --</h4>
                            @endif
                        @else
                            <h4 class="text-muted"><i class="fas fa-exclamation-circle"></i> @lang('essentials::lang.not_clocked_in')</h4>
                        @endif
                    </div>
                </div>
            </div>

            @include('home.partials.birthdays_widget')
            @if(auth()->user()->can('superadmin') || auth()->user()->hasRole('Admin#' . session('user.business_id')) || (int) (auth()->user()->roleId ?? 0) === 1 || auth()->user()->hasAnyPermission(['tutorial.view', 'tutorial.create', 'tutorial.update', 'tutorial.delete']))
                <div class="col-md-4 col-sm-6 col-xs-12" style="display:flex; justify-content:flex-end; align-items:flex-start;">
                    <a href="{{ route('tutorials.index') }}" class="btn btn-primary btn-sm" style="border-radius:8px; padding:8px 16px; font-weight:600; box-shadow:0 2px 6px rgba(0,0,0,0.15);">
                        <i class="fas fa-play-circle"></i> @lang('Tutorials')
                    </a>
                </div>
            @endif
        @endif
    </div>

    @if(!empty($can_view_all_attendance))
    <!-- All Employees Attendance Log (Today & Past Days) -->
    <div class="row">
        <div class="col-md-12">
            <div class="box box-primary">
                <div class="box-header with-border" style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px;">
                    <div>
                        <h3 class="box-title" style="font-weight:700;">
                            <i class="fas fa-user-clock text-primary"></i> Employee Attendance Log &amp; Past Status
                            <small id="emp_att_date_badge" style="margin-left:6px; color:#64748b;"></small>
                        </h3>
                        <div style="margin-top:10px; display:flex; flex-wrap:wrap; gap:10px;" id="emp_att_summary_badges">
                            <span class="label bg-green att-summary-rect-badge">Full Day (6h+): <strong id="att_cnt_present">0</strong></span>
                            <span class="label bg-yellow att-summary-rect-badge">Half Day (&lt; 5h): <strong id="att_cnt_half_day">0</strong></span>
                            <span class="label bg-purple att-summary-rect-badge">Leave: <strong id="att_cnt_leave">0</strong></span>
                            <span class="label bg-red att-summary-rect-badge">Absent: <strong id="att_cnt_absent">0</strong></span>
                        </div>
                    </div>
                    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:6px;">
                        <button type="button" class="btn btn-default btn-xs" id="emp_att_prev_day" title="Previous Day">
                            <i class="fas fa-chevron-left"></i> Prev Day
                        </button>
                        <input type="date" id="emp_att_date" class="form-control input-sm" value="{{ \Carbon\Carbon::today()->toDateString() }}" max="{{ \Carbon\Carbon::today()->toDateString() }}" style="width:145px; display:inline-block;">
                        <button type="button" class="btn btn-default btn-xs" id="emp_att_next_day" title="Next Day">
                            Next Day <i class="fas fa-chevron-right"></i>
                        </button>
                        <button type="button" class="btn btn-primary btn-xs" id="emp_att_today_btn">Today</button>
                        <select id="emp_att_status_filter" class="form-control input-sm" style="width:145px; display:inline-block;">
                            <option value="all">All Status</option>
                            <option value="present">Full Day / Present</option>
                            <option value="half_day">Half Day</option>
                            <option value="leave">Leave</option>
                            <option value="absent">Absent</option>
                        </select>
                        <input type="text" id="emp_att_search" class="form-control input-sm" placeholder="Search employee..." style="width:170px; display:inline-block;">
                    </div>
                </div>
                <div class="box-body" style="padding: 12px 16px;">
                    <!-- Attendance Summary Totals Table (Top of section, right below badges) -->
                    <div style="margin-bottom: 14px; padding-bottom: 14px; border-bottom: 1px solid rgba(148, 163, 184, 0.25);">
                        <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px; margin-bottom:8px;">
                            <h4 style="margin:0; font-size:14px; font-weight:700;">
                                <i class="fas fa-chart-bar text-primary"></i> Attendance Summary Totals
                                <small id="emp_att_totals_date_label" style="margin-left:6px; color:#64748b;"></small>
                            </h4>
                            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:6px;">
                                <button type="button" class="btn btn-default btn-xs" id="emp_summary_prev_month" title="Previous Month">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <input type="month" id="emp_att_summary_month" class="form-control input-sm" value="{{ \Carbon\Carbon::today()->format('Y-m') }}" max="{{ \Carbon\Carbon::today()->format('Y-m') }}" style="width:155px; display:inline-block;">
                                <button type="button" class="btn btn-default btn-xs" id="emp_summary_next_month" title="Next Month">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                                <button type="button" class="btn btn-info btn-xs" id="emp_summary_toggle_month_btn" title="View all days of the selected month">
                                    <i class="fas fa-calendar-alt"></i> View Month Days
                                </button>
                                <button type="button" class="btn btn-primary btn-xs js-download-month-att-summary" title="Download all days summary CSV for selected month">
                                    <i class="fas fa-file-download"></i> Download Month CSV
                                </button>
                                <button type="button" class="btn btn-success btn-xs js-download-daily-att-summary" title="Download selected day totals &amp; employee log CSV">
                                    <i class="fas fa-download"></i> Download Day CSV
                                </button>
                            </div>
                        </div>
                        <style>
                            #emp_att_totals_table tbody td {
                                font-size: 16px;
                                vertical-align: middle;
                                padding: 10px 12px;
                            }
                            #emp_att_totals_table tbody td strong {
                                font-size: 17px;
                                font-weight: 700;
                            }
                            #emp_att_totals_table tbody td .label {
                                font-size: 16px !important;
                                font-weight: 700;
                                padding: 6px 14px;
                                min-width: 48px;
                                display: inline-block;
                                text-align: center;
                                border-radius: 6px;
                                line-height: 1.25;
                            }
                        </style>
                        <div class="table-responsive" id="emp_att_totals_wrap" style="max-height: 260px; overflow-y: auto;">
                            <table class="table table-bordered table-striped table-condensed" id="emp_att_totals_table" style="margin-bottom:0;">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Total Employees</th>
                                        <th>Full Day / Present (9h)</th>
                                        <th>Half Day (&lt; 9h)</th>
                                        <th>On Leave</th>
                                        <th>Absent (&lt; 5h)</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody id="emp_att_totals_tbody">
                                    <tr>
                                        <td><strong id="tot_tbl_date">-</strong></td>
                                        <td><strong class="js-att-summary-filter" data-status="all" id="tot_tbl_total" style="cursor:pointer;" title="Click to view All employees">0</strong></td>
                                        <td><span class="label bg-green js-att-summary-filter" data-status="present" id="tot_tbl_present" style="cursor:pointer;" title="Click to view Full Day / Present employees">0</span></td>
                                        <td><span class="label bg-yellow js-att-summary-filter" data-status="half_day" id="tot_tbl_half_day" style="cursor:pointer;" title="Click to view Half Day employees">0</span></td>
                                        <td><span class="label bg-purple js-att-summary-filter" data-status="leave" id="tot_tbl_leave" style="cursor:pointer;" title="Click to view On Leave employees">0</span></td>
                                        <td><span class="label bg-red js-att-summary-filter" data-status="absent" id="tot_tbl_absent" style="cursor:pointer;" title="Click to view Absent employees">0</span></td>
                                        <td>
                                            <button type="button" class="btn btn-xs btn-success js-download-daily-att-summary">
                                                <i class="fas fa-download"></i> Download
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="table-responsive" style="max-height: 420px; overflow-y: auto;">
                        <table class="table table-bordered table-striped table-condensed" id="emp_att_log_table" style="margin-bottom:0;">
                            <thead>
                                <tr>
                                    <th>Employee</th>
                                    <th>Work Mode</th>
                                    <th>Login Time</th>
                                    <th>Logout Time</th>
                                    <th>Total Time</th>
                                    <th>Status</th>
                                    <th>Past Status</th>
                                </tr>
                            </thead>
                            <tbody id="emp_att_log_tbody">
                                <tr><td colspan="7" class="text-center text-muted"><i class="fas fa-spinner fa-spin"></i> Loading attendance log...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Employee Past Attendance History Modal (Any Previous Month / All Months) -->
    <div class="modal fade" id="emp_past_attendance_modal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header" style="background: linear-gradient(135deg, #245b80 0%, #f5365c 100%); color:#fff;">
                    <button type="button" class="close" data-dismiss="modal" style="color:#fff; opacity:0.9;"><span>&times;</span></button>
                    <h4 class="modal-title" id="emp_past_modal_title"><i class="fas fa-history"></i> Past Attendance History</h4>
                </div>
                <div class="modal-body">
                    <div style="margin-bottom:12px; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px; padding-bottom:10px; border-bottom:1px solid #e2e8f0;">
                        <div style="display:flex; flex-wrap:wrap; align-items:center; gap:6px;">
                            <button type="button" class="btn btn-default btn-xs" id="emp_past_prev_month"><i class="fas fa-chevron-left"></i> Prev Month</button>
                            <input type="month" id="emp_past_month" class="form-control input-sm" value="{{ \Carbon\Carbon::today()->format('Y-m') }}" max="{{ \Carbon\Carbon::today()->format('Y-m') }}" style="width:160px; display:inline-block;">
                            <button type="button" class="btn btn-default btn-xs" id="emp_past_next_month">Next Month <i class="fas fa-chevron-right"></i></button>
                            <button type="button" class="btn btn-primary btn-xs" id="emp_past_all_months">All Previous Months</button>
                            <button type="button" class="btn btn-success btn-xs js-download-emp-past-att" title="Download attendance CSV for selected month">
                                <i class="fas fa-download"></i> Download Attendance
                            </button>
                        </div>
                        <span id="emp_past_month_label" style="font-weight:700; color:#245b80;"></span>
                    </div>
                    <div id="emp_past_modal_meta" style="margin-bottom:10px; display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:8px;"></div>
                    <div class="table-responsive" style="max-height: 52vh; overflow-y: auto;">
                        <table class="table table-bordered table-striped table-condensed" style="margin-bottom:0;">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Day</th>
                                    <th>Login Time</th>
                                    <th>Logout Time</th>
                                    <th>Total Time</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="emp_past_modal_tbody"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-success js-download-emp-past-att">
                        <i class="fas fa-download"></i> Download Attendance
                    </button>
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Own Attendance -->
        <div class="col-md-4">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">@lang('essentials::lang.attendance')</h3>
                </div>
                <div class="box-body text-center">
                    @if(!empty($attendance))
                        <h4 class="text-success"><i class="fas fa-check-circle"></i> @lang('essentials::lang.clock_in'): @format_datetime($attendance->clock_in_time)</h4>
                        @if(!empty($attendance->clock_out_time))
                            <h4 class="text-danger"><i class="fas fa-sign-out-alt"></i> @lang('essentials::lang.clock_out'): @format_datetime($attendance->clock_out_time)</h4>
                        @else
                            <h4 class="text-warning"><i class="fas fa-clock"></i> @lang('essentials::lang.clock_out'): --</h4>
                        @endif
                    @else
                        <h4 class="text-muted"><i class="fas fa-exclamation-circle"></i> @lang('essentials::lang.not_clocked_in')</h4>
                    @endif
                </div>
            </div>
        </div>

        @include('home.partials.birthdays_widget')
    </div>
    @endif

    <div class="row" style="display: none;">
        <div class="col-md-12">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">@lang('lang_v1.notifications')</h3>
                </div>
                <div class="box-body">
                    <ul class="list-group" id="dashboard_notifications_list" style="max-height: 300px; overflow-y: auto;">
                        <!-- Notifications will be loaded here -->
                        <li class="text-center"><i class="fas fa-sync fa-spin"></i> Loading...</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>
{{-- Disabled legacy sales widgets
    @if(auth()->user()->can('dashboard.data'))
        <!--@if($is_admin)-->
        <!--	<div class="row">-->
        <!--        <div class="col-md-4 col-xs-12">-->
        <!--            @if(count($all_locations) > 1)-->
        <!--                {!! Form::select('dashboard_location', $all_locations, null, ['class' => 'form-control select2', 'placeholder' => __('lang_v1.select_location'), 'id' => 'dashboard_location']); !!}-->
        <!--            @endif-->
        <!--        </div>-->
        <!--		<div class="col-md-8 col-xs-12">-->
        <!--            <div class="form-group pull-right">-->
        <!--                  <div class="input-group">-->
        <!--                    <button type="button" class="btn btn-primary" id="dashboard_date_filter">-->
        <!--                      <span>-->
        <!--                        <i class="fa fa-calendar"></i> {{ __('messages.filter_by_date') }}-->
        <!--                      </span>-->
        <!--                      <i class="fa fa-caret-down"></i>-->
        <!--                    </button>-->
        <!--                  </div>-->
        <!--            </div>-->
        <!--		</div>-->
        <!--	</div>-->
    	   <!--<br>-->
    	   <!--<div class="row">-->
    	   <!--     <a href="{{route('sells.index')}}">-->
    	   <!--     <div class="col-md-3 col-sm-6 col-xs-12 col-custom"> -->
        <!--           <div class="info-box info-box-new-style">-->
        <!--                <span class="info-box-icon bg-aqua"><i class="ion ion-ios-cart-outline"></i></span>-->
                        
        <!--                <div class="info-box-content">-->
        <!--                  <span class="info-box-text">Today sell</span>-->
        <!--                  <span class="info-box-number today_sell"><i class="fas fa-sync fa-spin fa-fw margin-bottom"></i></span>-->
        <!--                </div>-->
                        <!-- /.info-box-content -->
        <!--           </div>-->
                  <!-- /.info-box -->
        <!--        </div>-->
        <!--        </a>-->
                <!-- /.col -->
        <!--        <a href="{{route('sells.index')}}">-->
                 
    	   <!--     <div class="col-md-3 col-sm-6 col-xs-12 col-custom"> -->
        <!--           <div class="info-box info-box-new-style">-->
        <!--                <span class="info-box-icon bg-aqua"><i class="ion ion-ios-cart-outline"></i></span>-->
                        
        <!--                <div class="info-box-content">-->
        <!--                  <span class="info-box-text">Monthly sale</span>-->
        <!--                  <span class="info-box-number monthly_sell"><i class="fas fa-sync fa-spin fa-fw margin-bottom"></i></span>-->
        <!--                </div>-->
                        <!-- /.info-box-content -->
        <!--           </div>-->
                  <!-- /.info-box -->
        <!--        </div>-->
                <!-- /.col -->
                
                
    	   <!--   </a>-->
                <!-- /.col -->
        <!--        <a href="{{route('stockproductreport')}}">-->
                 
    	   <!--     <div class="col-md-3 col-sm-6 col-xs-12 col-custom"> -->
        <!--           <div class="info-box info-box-new-style">-->
        <!--                <span class="info-box-icon bg-aqua"><i class="ion ion-ios-cart-outline"></i></span>-->
                        
        <!--                <div class="info-box-content">-->
        <!--                  <span class="info-box-text">Stock Check</span>-->
                          
        <!--                </div>-->
                        <!-- /.info-box-content -->
        <!--           </div>-->
                  <!-- /.info-box -->
        <!--        </div>-->
                <!-- /.col -->
                
                
    	   <!--   </a>-->
                <!-- /.col -->
        <!--        <div class="col-md-3 col-sm-6 col-xs-12 col-custom" >-->
        <!--           <div class="info-box info-box-new-style">-->
        <!--                <span class="info-box-icon bg-aqua"><i class="ion ion-ios-cart-outline"></i></span>-->

        <!--                <div class="info-box-content">-->
        <!--                  <span class="info-box-text">{{ __('home.total_sell') }}</span>-->
        <!--                  <span class="info-box-number total_sell"><i class="fas fa-sync fa-spin fa-fw margin-bottom"></i></span>-->
        <!--                </div>-->
                        <!-- /.info-box-content -->
        <!--           </div>-->
                  <!-- /.info-box -->
        <!--        </div>-->
        <!--        <div class="col-md-3 col-sm-6 col-xs-12 col-custom" style="display:none">-->
        <!--            <div class="info-box info-box-new-style">-->
        <!--               <span class="info-box-icon bg-green">-->
        <!--                    <i class="ion ion-ios-paper-outline"></i>-->
                            
        <!--               </span>-->

        <!--                <div class="info-box-content" style="display:none">-->
        <!--                  <span class="info-box-text">{{ __('lang_v1.net') }} @show_tooltip(__('lang_v1.net_home_tooltip'))</span>-->
        <!--                  <span class="info-box-number net"><i class="fas fa-sync fa-spin fa-fw margin-bottom"></i></span>-->
        <!--                </div>-->
                        <!-- /.info-box-content -->
        <!--            </div>-->
                  <!-- /.info-box -->
        <!--        </div>-->
        <!--        <div class="col-md-3 col-sm-6 col-xs-12 col-custom" style="display:none">-->
        <!--            <div class="info-box info-box-new-style">-->
        <!--               <span class="info-box-icon bg-yellow">-->
        <!--                    <i class="ion ion-ios-paper-outline"></i>-->
        <!--                    <i class="fa fa-exclamation"></i>-->
        <!--               </span>-->

        <!--                <div class="info-box-content">-->
        <!--                  <span class="info-box-text">{{ __('home.invoice_due') }}</span>-->
        <!--                  <span class="info-box-number invoice_due"><i class="fas fa-sync fa-spin fa-fw margin-bottom"></i></span>-->
        <!--                </div>-->
                        <!-- /.info-box-content -->
        <!--            </div>-->
                  <!-- /.info-box -->
        <!--        </div>-->

        <!--        <div class="col-md-3 col-sm-6 col-xs-12 col-custom" style="display:none">-->
        <!--            <div class="info-box info-box-new-style">-->
        <!--               <span class="info-box-icon bg-red text-white">-->
        <!--                    <i class="fas fa-exchange-alt"></i>-->
        <!--               </span>-->

        <!--                <div class="info-box-content">-->
        <!--                  <span class="info-box-text">{{ __('lang_v1.total_sell_return') }}</span>-->
        <!--                  <span class="info-box-number total_sell_return"><i class="fas fa-sync fa-spin fa-fw margin-bottom"></i></span>-->
        <!--                </div>-->
                        <!-- /.info-box-content -->
        <!--                <p class="mb-0 text-muted fs-10 mt-5">{{ __('lang_v1.total_sell_return')}}: <span class="total_sr"></span><br>-->
        <!--                    {{ __('lang_v1.total_sell_return_paid')}}<span class="total_srp"></span></p>-->
        <!--            </div>-->
                  <!-- /.info-box -->
        <!--        </div>-->
    	    <!-- /.col -->
        <!--    </div>-->
        <!--  	<div class="row">-->
        <!--        <div class="col-md-3 col-sm-6 col-xs-12 col-custom" style="display:none">-->
        <!--           <div class="info-box info-box-new-style">-->
        <!--                <span class="info-box-icon bg-aqua"><i class="ion ion-cash"></i></span>-->

        <!--                <div class="info-box-content">-->
        <!--                  <span class="info-box-text">{{ __('home.total_purchase') }}</span>-->
        <!--                  <span class="info-box-number total_purchase"><i class="fas fa-sync fa-spin fa-fw margin-bottom"></i></span>-->
        <!--                </div>-->
                        <!-- /.info-box-content -->
        <!--           </div>-->
                   <!-- /.info-box -->
        <!--        </div>-->
                <!-- /.col -->

        <!--        <div class="col-md-3 col-sm-6 col-xs-12 col-custom" style="display:none">-->
        <!--           <div class="info-box info-box-new-style">-->
        <!--                <span class="info-box-icon bg-yellow">-->
        <!--                    <i class="fa fa-dollar"></i>-->
        <!--                    <i class="fa fa-exclamation"></i>-->
        <!--                </span>-->

        <!--                <div class="info-box-content">-->
        <!--                  <span class="info-box-text">{{ __('home.purchase_due') }}</span>-->
        <!--                  <span class="info-box-number purchase_due"><i class="fas fa-sync fa-spin fa-fw margin-bottom"></i></span>-->
        <!--                </div>-->
                        <!-- /.info-box-content -->
        <!--           </div>-->
                  <!-- /.info-box -->
        <!--        </div>-->
                <!-- /.col -->
        <!--        <div class="col-md-3 col-sm-6 col-xs-12 col-custom" style="display:none">-->
        <!--            <div class="info-box info-box-new-style">-->
        <!--               <span class="info-box-icon bg-red text-white">-->
        <!--                    <i class="fas fa-undo-alt"></i>-->
        <!--               </span>-->

        <!--                <div class="info-box-content">-->
        <!--                  <span class="info-box-text">{{ __('lang_v1.total_purchase_return') }}</span>-->
        <!--                  <span class="info-box-number total_purchase_return"><i class="fas fa-sync fa-spin fa-fw margin-bottom"></i></span>-->
        <!--                </div>-->
                        <!-- /.info-box-content -->
        <!--                 <p class="mb-0 text-muted fs-10 mt-5">{{ __('lang_v1.total_purchase_return')}}: <span class="total_pr"></span><br>-->
        <!--                    {{ __('lang_v1.total_purchase_return_paid')}}<span class="total_prp"></span></p>-->
        <!--            </div>-->
                  <!-- /.info-box -->
        <!--        </div>-->

                <!-- expense -->
        <!--        <div class="col-md-3 col-sm-6 col-xs-12 col-custom" style="display:none">-->
        <!--            <div class="info-box info-box-new-style">-->
        <!--                <span class="info-box-icon bg-red">-->
        <!--                  <i class="fas fa-minus-circle"></i>-->
        <!--                </span>-->

        <!--                <div class="info-box-content">-->
        <!--                  <span class="info-box-text">-->
        <!--                    {{ __('lang_v1.expense') }}-->
        <!--                  </span>-->
        <!--                  <span class="info-box-number total_expense"><i class="fas fa-sync fa-spin fa-fw margin-bottom"></i></span>-->
        <!--                </div>-->
                        <!-- /.info-box-content -->
        <!--            </div>-->
                  <!-- /.info-box -->
        <!--        </div>-->
        <!--    </div>-->
        <!--    @if(!empty($widgets['after_sale_purchase_totals']))-->
        <!--        @foreach($widgets['after_sale_purchase_totals'] as $widget)-->
        <!--            {!! $widget !!}-->
        <!--        @endforeach-->
        <!--    @endif-->
        <!--@endif -->
        <!-- end is_admin check -->
<!--         @if(auth()->user()->can('sell.view') || auth()->user()->can('direct_sell.view'))-->
<!--            @if(!empty($all_locations))-->
              	<!-- sales chart start -->
<!--              		<div class="row" >-->
<!--                <div class="col-md-4 col-xs-12" >-->
<!--                    @if(count($all_locations) > 1)-->
<!--                        {!! Form::select('dashboard_location', $all_locations, null, ['class' => 'form-control select2', 'placeholder' => __('lang_v1.select_location'), 'id' => 'dashboard_location']); !!}-->
<!--                    @endif-->
<!--                </div>-->
<!--        		<div class="col-md-8 col-xs-12">-->
<!--                    <div class="form-group pull-right">-->
<!--                          <div class="input-group">-->
<!--                            <button type="button" class="btn btn-primary" id="dashboard_date_filter">-->
<!--                              <span>-->
<!--                                <i class="fa fa-calendar"></i> {{ __('messages.filter_by_date') }}-->
<!--                              </span>-->
<!--                              <i class="fa fa-caret-down"></i>-->
<!--                            </button>-->
<!--                          </div>-->
<!--                    </div>-->
<!--        		</div>-->
<!--        	</div>-->
<!--    	   <br>-->
<!--    	   <div class="row">-->
    	       
    	    
                
<!--    	        <a href="{{route('sell_list')}}">-->
<!--    	        <div class="col-md-3 col-sm-6 col-xs-12 col-custom"> -->
<!--                   <div class="info-box info-box-new-style">-->
<!--                        <span class="info-box-icon bg-aqua"><i class="ion ion-ios-cart-outline"></i></span>-->
                        
<!--                        <div class="info-box-content">-->
<!--                          <span class="info-box-text">Today sell</span>-->
<!--                          <span class="info-box-number today_sell"><i class="fas fa-sync fa-spin fa-fw margin-bottom"></i></span>-->
<!--                        </div>-->
                        <!-- /.info-box-content -->
<!--                   </div>-->
                  <!-- /.info-box -->
<!--                </div>-->
<!--                </a>-->
                <!-- /.col -->
<!--                <a href="{{route('sell_list')}}">-->
                 
<!--    	        <div class="col-md-3 col-sm-6 col-xs-12 col-custom"> -->
<!--                   <div class="info-box info-box-new-style">-->
<!--                        <span class="info-box-icon bg-aqua"><i class="ion ion-ios-cart-outline"></i></span>-->
                        
<!--                        <div class="info-box-content">-->
<!--                          <span class="info-box-text">Monthly sale</span>-->
<!--                          <span class="info-box-number monthly_sell"><i class="fas fa-sync fa-spin fa-fw margin-bottom"></i></span>-->
<!--                        </div>-->
                        <!-- /.info-box-content -->
<!--                   </div>-->
                  <!-- /.info-box -->
<!--                </div>-->
                <!-- /.col -->
                
                
<!--    	      </a>-->
                <!-- /.col -->
<!--                <a href="{{route('stockproductreport')}}">-->
                 
<!--    	        <div class="col-md-3 col-sm-6 col-xs-12 col-custom"> -->
<!--                   <div class="info-box info-box-new-style">-->
<!--                        <span class="info-box-icon bg-aqua"><i class="ion ion-ios-cart-outline"></i></span>-->
                        
<!--                        <div class="info-box-content">-->
<!--                          <span class="info-box-text">Stock Check</span>-->
<!--            <span class="info-box-number stock_check"><i class="fas fa-sync fa-spin fa-fw margin-bottom"></i></span>-->
    
<!--                        </div>-->
                        <!-- /.info-box-content -->
<!--                   </div>-->
                  <!-- /.info-box -->
<!--                </div>-->
                <!-- /.col -->
                
                
<!--    	      </a>-->
    	      

               <!-- /.col -->
<!--                <a href="{{route('pending-shipments')}}">-->
                 
<!--                <div class="col-md-3 col-sm-6 col-xs-12 col-custom"> -->
<!--                   <div class="info-box info-box-new-style">-->
<!--                        <span class="info-box-icon bg-aqua"><i class="ion ion-ios-cart-outline"></i></span>-->
                        
<!--                        <div class="info-box-content">-->
<!--                          <span class="info-box-text">Pending Shipments</span>-->
<!--                            <span class="info-box-number"><i class="fas margin-bottom">0.00</i></span>-->
<!--                        </div>-->
                        <!-- /.info-box-content -->
<!--                   </div>-->
                  <!-- /.info-box -->
<!--                </div>-->
                <!-- /.col -->

<!--              </a>-->
                <!-- /.col -->
<!--                <a href="{{route('product-stock-alert')}}">-->
                 
<!--                <div class="col-md-3 col-sm-6 col-xs-12 col-custom"> -->
<!--                   <div class="info-box info-box-new-style">-->
<!--                        <span class="info-box-icon bg-aqua"><i class="ion ion-ios-cart-outline"></i></span>-->
                        
<!--                        <div class="info-box-content">-->
<!--                          <span class="info-box-text">Product stock alert</span>-->
<!--                            <span class="info-box-number"><i class="fas margin-bottom">0.00</i></span>-->
    
<!--                        </div>-->
                        <!-- /.info-box-content -->
<!--                   </div>-->
                  <!-- /.info-box -->
<!--                </div>-->
                <!-- /.col -->

<!--              </a>-->


<!--    	      <a href="{{url('reports/profit-loss')}}">-->
<!--    	        <div class="col-md-3 col-sm-6 col-xs-12 col-custom" style="display:none;"> -->
<!--                   <div class="info-box info-box-new-style">-->
<!--                        <span class="info-box-icon bg-aqua"><i class="ion ion-ios-cart-outline"></i></span>-->
                        
<!--                        <div class="info-box-content">-->
<!--                          <span class="info-box-text">Gross Profit</span>-->
<!--                          <span class="info-box-number gross_profit"><i class="fas fa-sync fa-spin fa-fw margin-bottom"></i></span>-->
<!--                        </div>-->
                       
<!--                   </div>-->
          
<!--                </div>-->
<!--                </a>-->
                
<!--                  <a href="{{url('reports/profit-loss')}}">-->
<!--    	        <div class="col-md-3 col-sm-6 col-xs-12 col-custom" style="display:none;"> -->
<!--                   <div class="info-box info-box-new-style">-->
<!--                        <span class="info-box-icon bg-aqua"><i class="ion ion-ios-cart-outline"></i></span>-->
                        
<!--                        <div class="info-box-content">-->
<!--                          <span class="info-box-text">Net Profit</span>-->
<!--                          <span class="info-box-number net_profit"><i class="fas fa-sync fa-spin fa-fw margin-bottom"></i></span>-->
<!--                        </div>-->
                       
<!--                   </div>-->
          
<!--                </div>-->
<!--                </a> -->
                
                
         
         
<!--                <div class="col-md-3 col-sm-6 col-xs-12 col-custom" style="display:none;" >-->
<!--                   <div class="info-box info-box-new-style">-->
<!--                        <span class="info-box-icon bg-aqua"><i class="ion ion-ios-cart-outline"></i></span>-->

<!--                        <div class="info-box-content">-->
<!--                          <span class="info-box-text">{{ __('home.total_sell') }}</span>-->
<!--                          <span class="info-box-number total_sell"><i class="fas fa-sync fa-spin fa-fw margin-bottom"></i></span>-->
<!--                        </div>-->
                       
<!--                   </div>-->
          
<!--                </div>-->
<!--                <div class="col-md-3 col-sm-6 col-xs-12 col-custom" style="display:none">-->
<!--                   <div class="info-box info-box-new-style">-->
<!--                        <span class="info-box-icon bg-aqua"><i class="ion ion-ios-cart-outline"></i></span>-->

<!--                        <div class="info-box-content">-->
<!--                          <span class="info-box-text">{{ __('home.total_sell') }}</span>-->
<!--                          <span class="info-box-number total_sell"><i class="fas fa-sync fa-spin fa-fw margin-bottom"></i></span>-->
<!--                        </div>-->
                       
<!--                   </div>-->
          
<!--                </div>-->
<!--                <div class="col-md-3 col-sm-6 col-xs-12 col-custom" style="display:none">-->
<!--                    <div class="info-box info-box-new-style">-->
<!--                       <span class="info-box-icon bg-green">-->
<!--                            <i class="ion ion-ios-paper-outline"></i>-->
                            
<!--                       </span>-->

<!--                        <div class="info-box-content" style="display:none">-->
<!--                          <span class="info-box-text">{{ __('lang_v1.net') }} @show_tooltip(__('lang_v1.net_home_tooltip'))</span>-->
<!--                          <span class="info-box-number net"><i class="fas fa-sync fa-spin fa-fw margin-bottom"></i></span>-->
<!--                        </div>-->
                       
<!--                    </div>-->
          
<!--                </div>-->
<!--                <div class="col-md-3 col-sm-6 col-xs-12 col-custom" style="display:none">-->
<!--                    <div class="info-box info-box-new-style">-->
<!--                       <span class="info-box-icon bg-yellow">-->
<!--                            <i class="ion ion-ios-paper-outline"></i>-->
<!--                            <i class="fa fa-exclamation"></i>-->
<!--                       </span>-->

<!--                        <div class="info-box-content" >-->
<!--                          <span class="info-box-text">{{ __('home.invoice_due') }}</span>-->
<!--                          <span class="info-box-number invoice_due"><i class="fas fa-sync fa-spin fa-fw margin-bottom"></i></span>-->
<!--                        </div>-->
                       
<!--                    </div>-->
          
<!--                </div>-->

<!--                <div class="col-md-3 col-sm-6 col-xs-12 col-custom" style="display:none">-->
<!--                    <div class="info-box info-box-new-style">-->
<!--                       <span class="info-box-icon bg-red text-white">-->
<!--                            <i class="fas fa-exchange-alt"></i>-->
<!--                       </span>-->

<!--                        <div class="info-box-content">-->
<!--                          <span class="info-box-text">{{ __('lang_v1.total_sell_return') }}</span>-->
<!--                          <span class="info-box-number total_sell_return"><i class="fas fa-sync fa-spin fa-fw margin-bottom"></i></span>-->
<!--                        </div>-->
                       
<!--                        <p class="mb-0 text-muted fs-10 mt-5">{{ __('lang_v1.total_sell_return')}}: <span class="total_sr"></span><br>-->
<!--                            {{ __('lang_v1.total_sell_return_paid')}}<span class="total_srp"></span></p>-->
<!--                    </div>-->
          
<!--                </div>-->
    	    
<!--            </div>-->
<!--          	<div class="row" style="display:none;">-->
<!--                <div class="col-md-3 col-sm-6 col-xs-12 col-custom" style="display:none">-->
<!--                   <div class="info-box info-box-new-style">-->
<!--                        <span class="info-box-icon bg-aqua"><i class="ion ion-cash"></i></span>-->

<!--                        <div class="info-box-content">-->
<!--                          <span class="info-box-text">{{ __('home.total_purchase') }}</span>-->
<!--                          <span class="info-box-number total_purchase"><i class="fas fa-sync fa-spin fa-fw margin-bottom"></i></span>-->
<!--                        </div>-->
                       
<!--                   </div>-->
           
<!--                </div>-->
         

<!--                <div class="col-md-3 col-sm-6 col-xs-12 col-custom" style="display:none">-->
<!--                   <div class="info-box info-box-new-style">-->
<!--                        <span class="info-box-icon bg-yellow">-->
<!--                            <i class="fa fa-dollar"></i>-->
<!--                            <i class="fa fa-exclamation"></i>-->
<!--                        </span>-->

<!--                        <div class="info-box-content">-->
<!--                          <span class="info-box-text">{{ __('home.purchase_due') }}</span>-->
<!--                          <span class="info-box-number purchase_due"><i class="fas fa-sync fa-spin fa-fw margin-bottom"></i></span>-->
<!--                        </div>-->
                       
<!--                   </div>-->
          
<!--                </div>-->
         
<!--                <div class="col-md-3 col-sm-6 col-xs-12 col-custom" style="display:none">-->
<!--                    <div class="info-box info-box-new-style">-->
<!--                       <span class="info-box-icon bg-red text-white">-->
<!--                            <i class="fas fa-undo-alt"></i>-->
<!--                       </span>-->

<!--                        <div class="info-box-content">-->
<!--                          <span class="info-box-text">{{ __('lang_v1.total_purchase_return') }}</span>-->
<!--                          <span class="info-box-number total_purchase_return"><i class="fas fa-sync fa-spin fa-fw margin-bottom"></i></span>-->
<!--                        </div>-->
                       
<!--                         <p class="mb-0 text-muted fs-10 mt-5">{{ __('lang_v1.total_purchase_return')}}: <span class="total_pr"></span><br>-->
<!--                            {{ __('lang_v1.total_purchase_return_paid')}}<span class="total_prp"></span></p>-->
<!--                    </div>-->
          
<!--                </div>-->

                 <!-- expense  -->
<!--                <div class="col-md-3 col-sm-6 col-xs-12 col-custom" style="display:none">-->
<!--                    <div class="info-box info-box-new-style">-->
<!--                        <span class="info-box-icon bg-red">-->
<!--                          <i class="fas fa-minus-circle"></i>-->
<!--                        </span>-->

<!--                        <div class="info-box-content">-->
<!--                          <span class="info-box-text">-->
<!--                            {{ __('lang_v1.expense') }}-->
<!--                          </span>-->
<!--                          <span class="info-box-number total_expense"><i class="fas fa-sync fa-spin fa-fw margin-bottom"></i></span>-->
<!--                        </div>-->
                       
<!--                    </div>-->
          
<!--                </div>-->
<!--            </div>-->
<!--              	<div class="row">-->
<!--              		<div class="col-sm-12" style="display:none;">-->
<!--                        @component('components.widget', ['class' => 'box-primary', 'title' => 'Last 7 Day Sales'])-->
<!--                          {!! $sells_chart_1->container() !!}-->
<!--                        @endcomponent-->
<!--              		</div>-->
<!--              	</div>-->
<!--            @endif-->
<!--            @if(!empty($widgets['after_sales_last_30_days']))-->
<!--                @foreach($widgets['after_sales_last_30_days'] as $widget)-->
<!--                    {!! $widget !!}-->
<!--                @endforeach-->
<!--            @endif-->
<!--            @if(!empty($all_locations))-->
<!--              	<div class="row">-->
<!--              		<div class="col-sm-12" style="display:none;">-->
<!--                        @component('components.widget', ['class' => 'box-primary', 'title' => __('home.sells_current_fy')])-->
<!--                          {!! $sells_chart_2->container() !!}-->
<!--                        @endcomponent-->
<!--              		</div>-->
<!--              	</div>-->
<!--            @endif-->
<!--        @endif-->
        
        
<!--         <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>-->
<!--	<div class="row" >-->
<!--<div class="col-md-6 col-sm-6 col-xs-12 col-custom" style="display:none">-->
<!--                        @component('components.widget', ['class' => 'box-primary', 'title' => __('home.income_current_fy')])-->
                   
<!--        <canvas id="pieChart"></canvas>-->
<!--    @endcomponent-->
<!--  </div>  -->
<!--    <script>-->
<!--        var ctx = document.getElementById('pieChart').getContext('2d');-->
<!--        var myChart = new Chart(ctx, {-->
<!--            type: 'pie',-->
<!--            data: {-->
<!--                labels: @json($data['labels']),-->
<!--                datasets: [{-->
<!--                    data: @json($data['data']),-->
<!--                    backgroundColor: [-->
<!--                        'rgba(255, 99, 132, 0.7)',-->
<!--                        'rgba(54, 162, 235, 0.7)',-->
                        
<!--                    ],-->
<!--                    borderColor: [-->
<!--                        'rgba(255, 99, 132, 1)',-->
<!--                        'rgba(54, 162, 235, 1)', -->
<!--                    ],-->
<!--                    borderWidth: 1-->
<!--                }]-->
<!--            },-->
<!--        });-->
<!--        $(document).on('click', '.js-att-summary-filter', function() {
            var st = $(this).data('status') || 'all';
            var targetDate = $(this).data('date');
            if (targetDate && targetDate !== $('#emp_att_date').val()) {
                $('#emp_att_status_filter').val(st);
                $('#emp_att_date').val(targetDate).trigger('change');
            } else {
                $('#emp_att_status_filter').val(st).trigger('change');
            }
        });
    </script>-->
 

 
<!--<div class="col-md-6 col-sm-6 col-xs-12 col-custom" style="display:none">-->
<!--                        @component('components.widget', ['class' => 'box-primary', 'title' => __('home.sells_current_fy')])-->
                   
<!--        <canvas id="barChart"></canvas>-->
<!--        @endcomponent-->
<!--    </div>-->
<!--</div>-->
<!--    <script>-->
<!--        var ctx = document.getElementById('barChart').getContext('2d');-->
<!--        var myChart = new Chart(ctx, {-->
<!--            type: 'bar',-->
<!--            data: {-->
<!--                labels: @json($data2['labels']),-->
                
                 
<!--                datasets: [{-->
<!--                    label: 'Data',-->
<!--                    data: @json($data2['data']),-->
<!--                    backgroundColor: 'rgba(255, 99, 132, 0.7)',-->
<!--                    borderColor: 'rgba(75, 192, 192, 1)',-->
<!--                    borderWidth: 1-->
<!--                },-->
<!--                {-->
<!--                    label: 'Data',-->
<!--                    data: @json($data2['data']),-->
<!--                    backgroundColor: 'rgba(54, 162, 235, 0.7)',-->
<!--                    borderColor: 'rgba(75, 192, 192, 1)',-->
<!--                    borderWidth: 1-->
<!--                }-->
<!--                ,-->
<!--                {-->
<!--                    label: 'Data',-->
<!--                    data: @json($data2['data']),-->
<!--                    backgroundColor: 'rgba(255, 206, 86, 0.7)',-->
<!--                    borderColor: 'rgba(75, 192, 192, 1)',-->
<!--                    borderWidth: 1-->
<!--                },-->
<!--                {-->
<!--                    label: 'Data',-->
<!--                    data: @json($data2['data']),-->
<!--                    backgroundColor: 'rgba(153, 102, 255, 0.7)',-->
<!--                    borderColor: 'rgba(75, 192, 192, 1)',-->
<!--                    borderWidth: 1-->
<!--                }-->
<!--                ]-->
<!--            },-->
<!--            options: {-->
<!--                scales: {-->
<!--                    y: {-->
<!--                        beginAtZero: true-->
<!--                    }-->
<!--                }-->
<!--            }-->
<!--        });-->
<!--        $(document).on('click', '.js-att-summary-filter', function() {
            var st = $(this).data('status') || 'all';
            var targetDate = $(this).data('date');
            if (targetDate && targetDate !== $('#emp_att_date').val()) {
                $('#emp_att_status_filter').val(st);
                $('#emp_att_date').val(targetDate).trigger('change');
            } else {
                $('#emp_att_status_filter').val(st).trigger('change');
            }
        });
    </script>-->
    
    
      	 <!--sales chart end -->
        <!--@if(!empty($widgets['after_sales_current_fy']))-->
        <!--    @foreach($widgets['after_sales_current_fy'] as $widget)-->
        <!--        {!! $widget !!}-->
        <!--    @endforeach-->
        <!--@endif-->
      	 <!--products less than alert quntity -->
<!--      	<div class="row" style="display:none;">-->
<!--            @if(auth()->user()->can('sell.view') || auth()->user()->can('direct_sell.view'))-->
<!--                <div class="col-sm-6" style="display:none;">-->
<!--                    @component('components.widget', ['class' => 'box-warning'])-->
<!--                      @slot('icon')-->
<!--                        <i class="fa fa-exclamation-triangle text-yellow" aria-hidden="true"></i>-->
<!--                      @endslot-->
<!--                      @slot('title')-->
<!--                        {{ __('lang_v1.sales_payment_dues') }} @show_tooltip(__('lang_v1.tooltip_sales_payment_dues'))-->
<!--                      @endslot-->
<!--                        <div class="row">-->
<!--                            @if(count($all_locations) > 1)-->
<!--                                <div class="col-md-6 col-sm-6 col-md-offset-6 mb-10">-->
<!--                                    {!! Form::select('sales_payment_dues_location', $all_locations, null, ['class' => 'form-control select2', 'placeholder' => __('lang_v1.select_location'), 'id' => 'sales_payment_dues_location']); !!}-->
<!--                                </div>-->
<!--                            @endif-->
<!--                            <div class="col-md-12">-->
<!--                                <table class="table table-bordered table-striped" id="sales_payment_dues_table" style="width: 100%;">-->
<!--                                    <thead>-->
<!--                                      <tr>-->
<!--                                        <th>@lang( 'contact.customer' )</th>-->
<!--                                        <th>@lang( 'sale.invoice_no' )</th>-->
<!--                                        <th>@lang( 'home.due_amount' )</th>-->
<!--                                        <th>@lang( 'messages.action' )</th>-->
<!--                                      </tr>-->
<!--                                    </thead>-->
<!--                                </table>-->
<!--                            </div>-->
<!--                        </div>-->
<!--                    @endcomponent-->
<!--                </div>-->
<!--            @endif-->
<!--            @can('purchase.view')-->
<!--                <div class="col-sm-6">-->
<!--                    @component('components.widget', ['class' => 'box-warning'])-->
<!--                    @slot('icon')-->
<!--                    <i class="fa fa-exclamation-triangle text-yellow" aria-hidden="true"></i>-->
<!--                    @endslot-->
<!--                    @slot('title')-->
<!--                    {{ __('lang_v1.purchase_payment_dues') }} @show_tooltip(__('tooltip.payment_dues'))-->
<!--                    @endslot-->
<!--                    <div class="row">-->
<!--                        @if(count($all_locations) > 1)-->
<!--                            <div class="col-md-6 col-sm-6 col-md-offset-6 mb-10">-->
<!--                                {!! Form::select('purchase_payment_dues_location', $all_locations, null, ['class' => 'form-control select2', 'placeholder' => __('lang_v1.select_location'), 'id' => 'purchase_payment_dues_location']); !!}-->
<!--                            </div>-->
<!--                        @endif-->
<!--                        <div class="col-md-12">-->
<!--                            <table class="table table-bordered table-striped" id="purchase_payment_dues_table" style="width: 100%;">-->
<!--                                <thead>-->
<!--                                  <tr>-->
<!--                                    <th>@lang( 'purchase.supplier' )</th>-->
<!--                                    <th>@lang( 'purchase.ref_no' )</th>-->
<!--                                    <th>@lang( 'home.due_amount' )</th>-->
<!--                                    <th>@lang( 'messages.action' )</th>-->
<!--                                  </tr>-->
<!--                                </thead>-->
<!--                            </table>-->
<!--                        </div>-->
<!--                    </div>-->
<!--                    @endcomponent-->
<!--                </div>-->
<!--            @endcan-->
<!--        </div>-->
        <!--@if(auth()->user()->can('access_pending_shipments_only') || auth()->user()->can('access_shipping') || auth()->user()->can('access_own_shipping') )-->
        <!--    @component('components.widget', ['class' => 'box-warning'])-->
        <!--      @slot('icon')-->
        <!--          <i class="fas fa-list-alt text-yellow fa-lg" aria-hidden="true"></i>-->
        <!--      @endslot-->
        <!--      @slot('title')-->
        <!--          @lang('lang_v1.pending_shipments')-->
        <!--      @endslot-->
<!--                <div class="row " style="display:none">-->
<!--                    @if(count($all_locations) > 1)-->
<!--                        <div class="col-md-4 col-sm-6 col-md-offset-8 mb-10">-->
<!--                            {!! Form::select('pending_shipments_location', $all_locations, null, ['class' => 'form-control select2', 'placeholder' => __('lang_v1.select_location'), 'id' => 'pending_shipments_location']); !!}-->
<!--                        </div>-->
<!--                    @endif-->
<!--                    <div class="col-md-12">  -->
<!--                        <div class="table-responsive">-->
<!--                            <table class="table table-bordered table-striped ajax_view" id="shipments_table">-->
<!--                                <thead>-->
<!--                                    <tr>-->
<!--                                        <th>@lang('messages.action')</th>-->
<!--                                        <th>@lang('messages.date')</th>-->
<!--                                        <th>@lang('sale.invoice_no')</th>-->
<!--                                        <th>@lang('sale.customer_name')</th>-->
<!--                                        <th>@lang('lang_v1.contact_no')</th>-->
<!--                                        <th>@lang('sale.location')</th>-->
<!--                                        <th>@lang('lang_v1.shipping_status')</th>-->
<!--                                        @if(!empty($custom_labels['shipping']['custom_field_1']))-->
<!--                                            <th>-->
<!--                                                {{$custom_labels['shipping']['custom_field_1']}}-->
<!--                                            </th>-->
<!--                                        @endif-->
<!--                                        @if(!empty($custom_labels['shipping']['custom_field_2']))-->
<!--                                            <th>-->
<!--                                                {{$custom_labels['shipping']['custom_field_2']}}-->
<!--                                            </th>-->
<!--                                        @endif-->
<!--                                        @if(!empty($custom_labels['shipping']['custom_field_3']))-->
<!--                                            <th>-->
<!--                                                {{$custom_labels['shipping']['custom_field_3']}}-->
<!--                                            </th>-->
<!--                                        @endif-->
<!--                                        @if(!empty($custom_labels['shipping']['custom_field_4']))-->
<!--                                            <th>-->
<!--                                                {{$custom_labels['shipping']['custom_field_4']}}-->
<!--                                            </th>-->
<!--                                        @endif-->
<!--                                        @if(!empty($custom_labels['shipping']['custom_field_5']))-->
<!--                                            <th>-->
<!--                                                {{$custom_labels['shipping']['custom_field_5']}}-->
<!--                                            </th>-->
<!--                                        @endif-->
<!--                                        <th>@lang('sale.payment_status')</th>-->
<!--                                        <th>@lang('restaurant.service_staff')</th>-->
<!--                                    </tr>-->
<!--                                </thead>-->
<!--                            </table>-->
<!--                        </div>-->
<!--                    </div> -->
<!--                </div>-->
<!--            @endcomponent-->
<!--        @endif-->
<!--        @can('stock_report.view')-->
<!--            <div class="row">-->
<!--                <div class="@if((session('business.enable_product_expiry') != 1) && auth()->user()->can('stock_report.view')) col-sm-12 @else col-sm-12 @endif" style="display:none">-->
<!--                    @component('components.widget', ['class' => 'box-warning'])-->
<!--                      @slot('icon')-->
<!--                        <i class="fa fa-exclamation-triangle text-yellow" aria-hidden="true"></i>-->
<!--                      @endslot-->
<!--                      @slot('title')-->
<!--                        {{ __('home.product_stock_alert') }} @show_tooltip(__('tooltip.product_stock_alert'))-->
<!--                      @endslot-->
<!--                      <div class="row">-->
<!--                            @if(count($all_locations) > 1)-->
<!--                                <div class="col-md-6 col-sm-6 col-md-offset-6 mb-10">-->
<!--                                    {!! Form::select('stock_alert_location', $all_locations, null, ['class' => 'form-control select2', 'placeholder' => __('lang_v1.select_location'), 'id' => 'stock_alert_location']); !!}-->
<!--                                </div>-->
<!--                            @endif-->
<!--                            <div class="col-md-12">-->
<!--                                <table class="table table-bordered table-striped" id="stock_alert_table" style="width: 100%;">-->
<!--                                    <thead>-->
<!--                                      <tr>-->
<!--                                        <th>@lang( 'sale.product' )</th>-->
<!--                                        <th>@lang( 'business.location' )</th>-->
<!--                                        <th>@lang( 'report.current_stock' )</th>-->
<!--                                      </tr>-->
<!--                                    </thead>-->
<!--                                </table>-->
<!--                            </div>-->
<!--                      </div>-->
<!--                    @endcomponent-->
<!--                </div>-->
<!--                @if(session('business.enable_product_expiry') == 1)-->
<!--                    <div class="col-sm-12" style="display:none;">-->
<!--                        @component('components.widget', ['class' => 'box-warning'])-->
<!--                          @slot('icon')-->
<!--                            <i class="fa fa-exclamation-triangle text-yellow" aria-hidden="true"></i>-->
<!--                          @endslot-->
<!--                          @slot('title')-->
<!--                            {{ __('home.stock_expiry_alert') }} @show_tooltip( __('tooltip.stock_expiry_alert', [ 'days' =>session('business.stock_expiry_alert_days', 30) ]) )-->
<!--                          @endslot-->
<!--                          <input type="hidden" id="stock_expiry_alert_days" value="{{ \Carbon::now()->addDays(session('business.stock_expiry_alert_days', 30))->format('Y-m-d') }}">-->
<!--                          <table class="table table-bordered table-striped" id="stock_expiry_alert_table">-->
<!--                            <thead>-->
<!--                              <tr>-->
<!--                                  <th>@lang('business.product')</th>-->
<!--                                  <th>@lang('business.location')</th>-->
<!--                                  <th>@lang('report.stock_left')</th>-->
<!--                                  <th>@lang('product.expires_in')</th>-->
<!--                              </tr>-->
<!--                            </thead>-->
<!--                          </table>-->
<!--                        @endcomponent-->
<!--                    </div>-->
<!--                @endif-->
<!--      	    </div>-->
<!--        @endcan-->
<!--        @if(auth()->user()->can('so.view_all') || auth()->user()->can('so.view_own'))-->
<!--            <div class="row" @if(!auth()->user()->can('dashboard.data'))style="margin-top: 190px !important;"@endif>-->
<!--                <div class="col-sm-12" style="display:none;">-->
<!--                    @component('components.widget', ['class' => 'box-warning'])-->
<!--                        @slot('icon')-->
<!--                            <i class="fas fa-list-alt text-yellow fa-lg" aria-hidden="true"></i>-->
<!--                        @endslot-->
<!--                        @slot('title')-->
<!--                            {{__('lang_v1.sales_order')}}-->
<!--                        @endslot-->
<!--                        <div class="row" style="display:none;">-->
<!--                        @if(count($all_locations) > 1)-->
<!--                            <div class="col-md-4 col-sm-6 col-md-offset-8 mb-10">-->
<!--                                {!! Form::select('so_location', $all_locations, null, ['class' => 'form-control select2', 'placeholder' => __('lang_v1.select_location'), 'id' => 'so_location']); !!}-->
<!--                            </div>-->
<!--                        @endif-->
<!--                            <div class="col-md-12">-->
<!--                                <div class="table-responsive">-->
<!--                                    <table class="table table-bordered table-striped ajax_view" id="sales_order_table">-->
<!--                                        <thead>-->
<!--                                            <tr>-->
<!--                                                <th>@lang('messages.action')</th>-->
<!--                                                <th>@lang('messages.date')</th>-->
<!--                                                <th>@lang('restaurant.order_no')</th>-->
<!--                                                <th>@lang('sale.customer_name')</th>-->
<!--                                                <th>@lang('lang_v1.contact_no')</th>-->
<!--                                                <th>@lang('sale.location')</th>-->
<!--                                                <th>@lang('sale.status')</th>-->
<!--                                                <th>@lang('lang_v1.shipping_status')</th>-->
<!--                                                <th>@lang('lang_v1.quantity_remaining')</th>-->
<!--                                                <th>@lang('lang_v1.added_by')</th>-->
<!--                                            </tr>-->
<!--                                        </thead>-->
<!--                                    </table>-->
<!--                                </div>-->
<!--                            </div>-->
<!--                        </div>-->
<!--                    @endcomponent-->
<!--                </div>-->
<!--            </div>-->
<!--        @endif-->

<!--        @if(!empty($common_settings['enable_purchase_requisition']) && (auth()->user()->can('purchase_requisition.view_all') || auth()->user()->can('purchase_requisition.view_own')) )-->
<!--            <div class="row" @if(!auth()->user()->can('dashboard.data'))style="margin-top: 190px !important;"@endif>-->
<!--                <div class="col-sm-12" style="display:none;">-->
<!--                    @component('components.widget', ['class' => 'box-warning'])-->
<!--                      @slot('icon')-->
<!--                          <i class="fas fa-list-alt text-yellow fa-lg" aria-hidden="true"></i>-->
<!--                      @endslot-->
<!--                      @slot('title')-->
<!--                          @lang('lang_v1.purchase_requisition')-->
<!--                      @endslot-->
<!--                        <div class="row">-->
<!--                        @if(count($all_locations) > 1)-->
<!--                            <div class="col-md-4 col-sm-6 col-md-offset-8 mb-10">-->
<!--                                {!! Form::select('pr_location', $all_locations, null, ['class' => 'form-control select2', 'placeholder' => __('lang_v1.select_location'), 'id' => 'pr_location']); !!}-->
<!--                            </div>-->
<!--                        @endif-->
<!--                            <div class="col-md-12">-->
<!--                                <div class="table-responsive">-->
<!--                                    <table class="table table-bordered table-striped ajax_view" id="purchase_requisition_table" style="width: 100%;">-->
<!--                                      <thead>-->
<!--                                          <tr>-->
<!--                                            <th>@lang('messages.action')</th>-->
<!--                                            <th>@lang('messages.date')</th>-->
<!--                                            <th>@lang('purchase.ref_no')</th>-->
<!--                                            <th>@lang('purchase.location')</th>-->
<!--                                            <th>@lang('sale.status')</th>-->
<!--                                            <th>@lang('lang_v1.required_by_date')</th>-->
<!--                                            <th>@lang('lang_v1.added_by')</th>-->
<!--                                          </tr>-->
<!--                                      </thead>-->
<!--                                    </table>-->
<!--                                </div>-->
<!--                            </div>-->
<!--                        </div>-->
<!--                    @endcomponent-->
<!--                </div>-->
<!--            </div>-->
<!--        @endif-->

<!--        @if(!empty($common_settings['enable_purchase_order']) && (auth()->user()->can('purchase_order.view_all') || auth()->user()->can('purchase_order.view_own')) )-->
<!--            <div class="row" @if(!auth()->user()->can('dashboard.data'))style="margin-top: 190px !important;"@endif>-->
<!--                <div class="col-sm-12" style="display:none;">-->
<!--                    @component('components.widget', ['class' => 'box-warning'])-->
<!--                      @slot('icon')-->
<!--                          <i class="fas fa-list-alt text-yellow fa-lg" aria-hidden="true"></i>-->
<!--                      @endslot-->
<!--                      @slot('title')-->
<!--                          @lang('lang_v1.purchase_order')-->
<!--                      @endslot-->
<!--                        <div class="row">-->
<!--                        @if(count($all_locations) > 1)-->
<!--                            <div class="col-md-4 col-sm-6 col-md-offset-8 mb-10">-->
<!--                                {!! Form::select('po_location', $all_locations, null, ['class' => 'form-control select2', 'placeholder' => __('lang_v1.select_location'), 'id' => 'po_location']); !!}-->
<!--                            </div>-->
<!--                        @endif-->
<!--                            <div class="col-md-12">-->
<!--                                <div class="table-responsive">-->
<!--                                    <table class="table table-bordered table-striped ajax_view" id="purchase_order_table" style="width: 100%;">-->
<!--                                      <thead>-->
<!--                                          <tr>-->
<!--                                              <th>@lang('messages.action')</th>-->
<!--                                              <th>@lang('messages.date')</th>-->
<!--                                              <th>@lang('purchase.ref_no')</th>-->
<!--                                              <th>@lang('purchase.location')</th>-->
<!--                                              <th>@lang('purchase.supplier')</th>-->
<!--                                              <th>@lang('sale.status')</th>-->
<!--                                              <th>@lang('lang_v1.quantity_remaining')</th>-->
<!--                                              <th>@lang('lang_v1.added_by')</th>-->
<!--                                          </tr>-->
<!--                                      </thead>-->
<!--                                    </table>-->
<!--                                </div>-->
<!--                            </div>-->
<!--                        </div>-->
<!--                    @endcomponent-->
<!--                </div>-->
<!--            </div>-->
<!--        @endif-->

        

<!--        @if(auth()->user()->can('account.access') && config('constants.show_payments_recovered_today') == true)-->
<!--            @component('components.widget', ['class' => 'box-warning'])-->
<!--              @slot('icon')-->
<!--                  <i class="fas fa-money-bill-alt text-yellow fa-lg" aria-hidden="true"></i>-->
<!--              @endslot-->
<!--              @slot('title')-->
<!--                  @lang('lang_v1.payment_recovered_today')-->
<!--              @endslot-->
<!--                <div class="table-responsive">-->
<!--                    <table class="table table-bordered table-striped" id="cash_flow_table">-->
<!--                        <thead>-->
<!--                            <tr>-->
<!--                                <th>@lang( 'messages.date' )</th>-->
<!--                                <th>@lang( 'account.account' )</th>-->
<!--                                <th>@lang( 'lang_v1.description' )</th>-->
<!--                                <th>@lang( 'lang_v1.payment_method' )</th>-->
<!--                                <th>@lang( 'lang_v1.payment_details' )</th>-->
<!--                                <th>@lang('account.credit')</th>-->
<!--                                <th>@lang( 'lang_v1.account_balance' ) @show_tooltip(__('lang_v1.account_balance_tooltip'))</th>-->
<!--                                <th>@lang( 'lang_v1.total_balance' ) @show_tooltip(__('lang_v1.total_balance_tooltip'))</th>-->
<!--                            </tr>-->
<!--                        </thead>-->
<!--                        <tfoot>-->
<!--                            <tr class="bg-gray font-17 footer-total text-center">-->
<!--                                <td colspan="5"><strong>@lang('sale.total'):</strong></td>-->
<!--                                <td class="footer_total_credit"></td>-->
<!--                                <td colspan="2"></td>-->
<!--                            </tr>-->
<!--                        </tfoot>-->
<!--                    </table>-->
<!--                </div>-->
<!--            @endcomponent-->
<!--        @endif-->

<!--        @if(!empty($widgets['after_dashboard_reports']))-->
<!--          @foreach($widgets['after_dashboard_reports'] as $widget)-->
<!--            {!! $widget !!}-->
<!--          @endforeach-->
<!--        @endif-->

<!--    @endif-->
   <!-- can('dashboard.data') end -->
<!--</section>-->
<!-- /.content -->
<!--<div class="modal fade payment_modal" tabindex="-1" role="dialog" -->
<!--    aria-labelledby="gridSystemModalLabel">-->
<!--</div>-->
<!--<div class="modal fade edit_pso_status_modal" tabindex="-1" role="dialog"></div>-->
<!--<div class="modal fade edit_payment_modal" tabindex="-1" role="dialog" -->
<!--    aria-labelledby="gridSystemModalLabel">-->
<!--</div>-->
--}}
<div class="modal fade" id="birthday_wish_modal" tabindex="-1" role="dialog" aria-labelledby="birthdayWishModalLabel">
    <div class="modal-dialog" role="document" style="max-width: 480px;">
        <div class="modal-content" style="border-radius: 12px; overflow: hidden;">
            <form id="birthday_wish_form">
                <div class="modal-header" style="background: linear-gradient(135deg, #245b80 0%, #f5365c 100%); color: #ffffff;">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #ffffff; opacity: 0.9;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title" id="birthdayWishModalLabel">
                        🎂🎉 Wish Happy Birthday in Team Chat
                    </h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="birthday_wish_user_id" value="">
                    <p class="text-muted" style="margin-bottom: 10px;">
                        Sending direct Team Chat message to <strong id="birthday_wish_user_name"></strong> 🥳
                    </p>
                    <div class="form-group" style="margin-bottom: 10px;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 5px;">
                            <label for="birthday_wish_message" style="margin-bottom: 0;">Message</label>
                            <button type="button" class="btn btn-xs btn-default" id="shuffle_birthday_wish_btn" title="Pick another random wish">
                                🔀 Another Wish
                            </button>
                        </div>
                        <textarea id="birthday_wish_message" class="form-control" rows="3" maxlength="5000" required></textarea>
                    </div>
                    <div>
                        <div style="font-size: 11.5px; color: #64748b; margin-bottom: 6px; font-weight: 600;">Add Emojis:</div>
                        <div id="birthday_emoji_bar" style="display: flex; flex-wrap: wrap; gap: 6px;">
                            @foreach(['🎂', '🥳', '🎉', '🎈', '🎁', '💐', '✨', '🌟', '🎊', '🙌', '❤️', '🥂'] as $bEmoji)
                                <button type="button" class="btn btn-xs btn-default js-birthday-emoji-btn" data-emoji="{{ $bEmoji }}" style="font-size: 16px; line-height: 1.2; padding: 4px 8px; border-radius: 6px;">{{ $bEmoji }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.cancel')</button>
                    <button type="submit" id="birthday_wish_submit_btn" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Send Wish 🎉
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@stop
@section('javascript')
{{-- Disabled legacy sales scripts
<!--    <script src="{{ asset('js/home.js?v=' . $asset_v) }}"></script>-->
<!--    <script src="{{ asset('js/payment.js?v=' . $asset_v) }}"></script>-->
<!--    @includeIf('sales_order.common_js')-->
<!--    @includeIf('purchase_order.common_js')-->
<!--    @if(!empty($all_locations))-->
<!--        {!! $sells_chart_1->script() !!}-->
<!--        {!! $sells_chart_2->script() !!}-->
<!--    @endif-->
<!--    <script type="text/javascript">-->
<!--        $(document).ready( function(){-->
<!--        sales_order_table = $('#sales_order_table').DataTable({-->
<!--          processing: true,-->
<!--          serverSide: true,-->
<!--          scrollY: "75vh",-->
<!--          scrollX:        true,-->
<!--          scrollCollapse: true,-->
<!--          aaSorting: [[1, 'desc']],-->
<!--          "ajax": {-->
<!--              "url": '{{action([\App\Http\Controllers\SellController::class, 'index'])}}?sale_type=sales_order',-->
<!--              "data": function ( d ) {-->
<!--                    d.for_dashboard_sales_order = true;-->

<!--                    if ($('#so_location').length > 0) {-->
<!--                        d.location_id = $('#so_location').val();-->
<!--                    }-->
<!--                }-->
<!--          },-->
<!--          columnDefs: [ {-->
<!--              "targets": 7,-->
<!--              "orderable": false,-->
<!--              "searchable": false-->
<!--          } ],-->
<!--          columns: [-->
<!--              { data: 'action', name: 'action'},-->
<!--              { data: 'transaction_date', name: 'transaction_date'  },-->
<!--              { data: 'invoice_no', name: 'invoice_no'},-->
<!--              { data: 'conatct_name', name: 'conatct_name'},-->
<!--              { data: 'mobile', name: 'contacts.mobile'},-->
<!--              { data: 'business_location', name: 'bl.name'},-->
<!--              { data: 'status', name: 'status'},-->
<!--              { data: 'shipping_status', name: 'shipping_status'},-->
<!--              { data: 'so_qty_remaining', name: 'so_qty_remaining', "searchable": false},-->
<!--              { data: 'added_by', name: 'u.first_name'},-->
<!--          ]-->
<!--        });-->

<!--        @if(auth()->user()->can('account.access') && config('constants.show_payments_recovered_today') == true)-->

            // Cash Flow Table
<!--            cash_flow_table = $('#cash_flow_table').DataTable({-->
<!--                processing: true,-->
<!--                serverSide: true,-->
<!--                "ajax": {-->
<!--                        "url": "{{action([\App\Http\Controllers\AccountController::class, 'cashFlow'])}}",-->
<!--                        "data": function ( d ) {-->
<!--                            d.type = 'credit';-->
<!--                            d.only_payment_recovered = true;-->
<!--                        }-->
<!--                    },-->
<!--                "ordering": false,-->
<!--                "searching": false,-->
<!--                columns: [-->
<!--                    {data: 'operation_date', name: 'operation_date'},-->
<!--                    {data: 'account_name', name: 'account_name'},-->
<!--                    {data: 'sub_type', name: 'sub_type'},-->
<!--                    {data: 'method', name: 'TP.method'},-->
<!--                    {data: 'payment_details', name: 'payment_details', searchable: false},-->
<!--                    {data: 'credit', name: 'amount'},-->
<!--                    {data: 'balance', name: 'balance'},-->
<!--                    {data: 'total_balance', name: 'total_balance'},-->
<!--                ],-->
<!--                "fnDrawCallback": function (oSettings) {-->
<!--                    __currency_convert_recursively($('#cash_flow_table'));-->
<!--                },-->
<!--                "footerCallback": function ( row, data, start, end, display ) {-->
<!--                    var footer_total_credit = 0;-->

<!--                    for (var r in data){-->
<!--                        footer_total_credit += $(data[r].credit).data('orig-value') ? parseFloat($(data[r].credit).data('orig-value')) : 0;-->
<!--                    }-->
<!--                    $('.footer_total_credit').html(__currency_trans_from_en(footer_total_credit));-->
<!--                }-->
<!--            });-->
<!--        @endif-->

<!--        $('#so_location').change( function(){-->
<!--            sales_order_table.ajax.reload();-->
<!--        });-->
<!--        @if(!empty($common_settings['enable_purchase_order']))-->
          //Purchase table
<!--          purchase_order_table = $('#purchase_order_table').DataTable({-->
<!--              processing: true,-->
<!--              serverSide: true,-->
<!--              aaSorting: [[1, 'desc']],-->
<!--              scrollY: "75vh",-->
<!--              scrollX:        true,-->
<!--              scrollCollapse: true,-->
<!--              ajax: {-->
<!--                  url: '{{action([\App\Http\Controllers\PurchaseOrderController::class, 'index'])}}',-->
<!--                  data: function(d) {-->
<!--                      d.from_dashboard = true;-->

<!--                        if ($('#po_location').length > 0) {-->
<!--                            d.location_id = $('#po_location').val();-->
<!--                        }-->
<!--                  },-->
<!--              },-->
<!--              columns: [-->
<!--                  { data: 'action', name: 'action', orderable: false, searchable: false },-->
<!--                  { data: 'transaction_date', name: 'transaction_date' },-->
<!--                  { data: 'ref_no', name: 'ref_no' },-->
<!--                  { data: 'location_name', name: 'BS.name' },-->
<!--                  { data: 'name', name: 'contacts.name' },-->
<!--                  { data: 'status', name: 'transactions.status' },-->
<!--                  { data: 'po_qty_remaining', name: 'po_qty_remaining', "searchable": false},-->
<!--                  { data: 'added_by', name: 'u.first_name' }-->
<!--              ]-->
<!--            })-->

<!--            $('#po_location').change( function(){-->
<!--                purchase_order_table.ajax.reload();-->
<!--            });-->
<!--        @endif-->

<!--        @if(!empty($common_settings['enable_purchase_requisition']))-->
          //Purchase table
<!--          purchase_requisition_table = $('#purchase_requisition_table').DataTable({-->
<!--              processing: true,-->
<!--              serverSide: true,-->
<!--              aaSorting: [[1, 'desc']],-->
<!--              scrollY: "75vh",-->
<!--              scrollX:        true,-->
<!--              scrollCollapse: true,-->
<!--              ajax: {-->
<!--                  url: '{{action([\App\Http\Controllers\PurchaseRequisitionController::class, 'index'])}}',-->
<!--                  data: function(d) {-->
<!--                      d.from_dashboard = true;-->

<!--                        if ($('#pr_location').length > 0) {-->
<!--                            d.location_id = $('#pr_location').val();-->
<!--                        }-->
<!--                  },-->
<!--              },-->
<!--              columns: [-->
<!--                    { data: 'action', name: 'action', orderable: false, searchable: false },-->
<!--                    { data: 'transaction_date', name: 'transaction_date' },-->
<!--                    { data: 'ref_no', name: 'ref_no' },-->
<!--                    { data: 'location_name', name: 'BS.name' },-->
<!--                    { data: 'status', name: 'status' },-->
<!--                    { data: 'delivery_date', name: 'delivery_date' },-->
<!--                    { data: 'added_by', name: 'u.first_name' },-->
<!--              ]-->
<!--            })-->

<!--            $('#pr_location').change( function(){-->
<!--                purchase_requisition_table.ajax.reload();-->
<!--            });-->

<!--            $(document).on('click', 'a.delete-purchase-requisition', function(e) {-->
<!--                e.preventDefault();-->
<!--                swal({-->
<!--                    title: LANG.sure,-->
<!--                    icon: 'warning',-->
<!--                    buttons: true,-->
<!--                    dangerMode: true,-->
<!--                }).then(willDelete => {-->
<!--                    if (willDelete) {-->
<!--                        var href = $(this).attr('href');-->
<!--                        $.ajax({-->
<!--                            method: 'DELETE',-->
<!--                            url: href,-->
<!--                            dataType: 'json',-->
<!--                            success: function(result) {-->
<!--                                if (result.success == true) {-->
<!--                                    toastr.success(result.msg);-->
<!--                                    purchase_requisition_table.ajax.reload();-->
<!--                                } else {-->
<!--                                    toastr.error(result.msg);-->
<!--                                }-->
<!--                            },-->
<!--                        });-->
<!--                    }-->
<!--                });-->
<!--            });-->
<!--        @endif-->

<!--        sell_table = $('#shipments_table').DataTable({-->
<!--            processing: true,-->
<!--            serverSide: true,-->
<!--            aaSorting: [[1, 'desc']],-->
<!--            scrollY:        "75vh",-->
<!--            scrollX:        true,-->
<!--            scrollCollapse: true,-->
<!--            "ajax": {-->
<!--                "url": '{{action([\App\Http\Controllers\SellController::class, 'index'])}}',-->
<!--                "data": function ( d ) {-->
<!--                    d.only_pending_shipments = true;-->
<!--                    if ($('#pending_shipments_location').length > 0) {-->
<!--                        d.location_id = $('#pending_shipments_location').val();-->
<!--                    }-->
<!--                }-->
<!--            },-->
<!--            columns: [-->
<!--                { data: 'action', name: 'action', searchable: false, orderable: false},-->
<!--                { data: 'transaction_date', name: 'transaction_date'  },-->
<!--                { data: 'invoice_no', name: 'invoice_no'},-->
<!--                { data: 'conatct_name', name: 'conatct_name'},-->
<!--                { data: 'mobile', name: 'contacts.mobile'},-->
<!--                { data: 'business_location', name: 'bl.name'},-->
<!--                { data: 'shipping_status', name: 'shipping_status'},-->
<!--                @if(!empty($custom_labels['shipping']['custom_field_1']))-->
<!--                    { data: 'shipping_custom_field_1', name: 'shipping_custom_field_1'},-->
<!--                @endif-->
<!--                @if(!empty($custom_labels['shipping']['custom_field_2']))-->
<!--                    { data: 'shipping_custom_field_2', name: 'shipping_custom_field_2'},-->
<!--                @endif-->
<!--                @if(!empty($custom_labels['shipping']['custom_field_3']))-->
<!--                    { data: 'shipping_custom_field_3', name: 'shipping_custom_field_3'},-->
<!--                @endif-->
<!--                @if(!empty($custom_labels['shipping']['custom_field_4']))-->
<!--                    { data: 'shipping_custom_field_4', name: 'shipping_custom_field_4'},-->
<!--                @endif-->
<!--                @if(!empty($custom_labels['shipping']['custom_field_5']))-->
<!--                    { data: 'shipping_custom_field_5', name: 'shipping_custom_field_5'},-->
<!--                @endif-->
<!--                { data: 'payment_status', name: 'payment_status'},-->
<!--                { data: 'waiter', name: 'ss.first_name', @if(empty($is_service_staff_enabled)) visible: false @endif }-->
<!--            ],-->
<!--            "fnDrawCallback": function (oSettings) {-->
<!--                __currency_convert_recursively($('#sell_table'));-->
<!--            },-->
<!--            createdRow: function( row, data, dataIndex ) {-->
<!--                $( row ).find('td:eq(4)').attr('class', 'clickable_td');-->
<!--            }-->
<!--        });-->

<!--        $('#pending_shipments_location').change( function(){-->
<!--            sell_table.ajax.reload();-->
<!--        });-->
<!--    });-->
<!--        $(document).on('click', '.js-att-summary-filter', function() {
            var st = $(this).data('status') || 'all';
            var targetDate = $(this).data('date');
            if (targetDate && targetDate !== $('#emp_att_date').val()) {
                $('#emp_att_status_filter').val(st);
                $('#emp_att_date').val(targetDate).trigger('change');
            } else {
                $('#emp_att_status_filter').val(st).trigger('change');
            }
        });
    </script>-->
--}}
<style>
    #dashboard_notifications_list .notification-li {
        list-style: none;
        border-bottom: 1px solid #f4f4f4;
        padding: 10px 0;
    }
    #dashboard_notifications_list .notification-li:last-child {
        border-bottom: none;
    }
    #dashboard_notifications_list .notification-li a {
        display: flex;
        align-items: flex-start;
        text-decoration: none;
        color: #333;
    }
    #dashboard_notifications_list .notif-icon {
        margin-right: 15px;
        font-size: 24px;
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        color: #fff;
    }
    /* Default colors for icons if not set by class */
    #dashboard_notifications_list .notif-icon.bg-aqua { background-color: #00c0ef !important; }
    #dashboard_notifications_list .notif-icon.bg-green { background-color: #00a65a !important; }
    #dashboard_notifications_list .notif-icon.bg-yellow { background-color: #f39c12 !important; }
    #dashboard_notifications_list .notif-icon.bg-red { background-color: #dd4b39 !important; }

    #dashboard_notifications_list .notif-info {
        flex: 1;
        font-size: 14px;
        line-height: 1.4;
    }
    #dashboard_notifications_list .time {
        font-size: 12px;
        color: #999;
        margin-top: 5px;
        display: block;
    }
    #dashboard_notifications_list .unread {
        background-color: #f9f9f9;
        font-weight: bold;
    }
</style>

<script>
    $(document).ready(function() {
        console.log("Dashboard notification script loaded (inline)");

        // Initial load of notifications
        loadDashboardNotifications();

        // Initialize unread count
        var currentUnreadCount = 0;
        $.get("{{ url('/get-total-unread') }}", function(data) {
            console.log("Initial unread count data:", data);
            if(data && data.total_unread !== undefined) {
                currentUnreadCount = parseInt(data.total_unread);
            } else {
                currentUnreadCount = parseInt(data); // Fallback if it returns just a number
            }
        });

        // Poll for new notifications every 60 seconds when tab is active
        setInterval(function() {
            if (!document.hidden) {
                checkNewNotifications();
            }
        }, 60000);

        function loadDashboardNotifications() {
            console.log("Loading dashboard notifications...");
            $.ajax({
                url: "{{ url('/load-more-notifications') }}?page=1",
                dataType: 'html',
                success: function(result) {
                    console.log("Notifications loaded successfully");
                    $('#dashboard_notifications_list').html(result);
                },
                error: function(xhr, status, error) {
                    console.error("Error loading notifications:", error);
                    $('#dashboard_notifications_list').html('<li class="text-center text-danger">Error loading notifications. Please try refreshing.</li>');
                }
            });
        }

        // Initialize Dashboard Calendar
        $('#dashboard_calendar').fullCalendar({
            defaultView: 'month',
            contentHeight: 'auto',
            eventLimit: false,
            header: {
                left: 'prev,next today',
                center: 'title',
                right: 'month,agendaWeek,agendaDay'
            },
            eventSources: [
                {
                    url: "{{ route('calendar') }}",
                    type: 'get',
                    data: {
                        events: ['todo', 'holiday', 'leaves', 'reminder', 'bookings']
                    }
                }
            ],
            eventRender: function (event, element) {
                if (event.title_html) {
                    element.find('.fc-title').html(event.title_html);
                }
                if (event.event_url) {
                    element.attr('href', event.event_url);
                }
            },
            eventAfterAllRender: function(view) {
                var $cal = $('#dashboard_calendar');
                $cal.find('.dashboard-cal-day-count-wrap').remove();

                if (view.name !== 'month') {
                    return;
                }

                var events = $cal.fullCalendar('clientEvents') || [];
                var countsByDate = {};
                var titlesByDate = {};

                events.forEach(function(ev) {
                    if (!ev.start) {
                        return;
                    }
                    var cursor = ev.start.clone().startOf('day');
                    var lastDay = ev.end
                        ? (ev.allDay ? ev.end.clone().subtract(1, 'days').startOf('day') : ev.end.clone().startOf('day'))
                        : cursor.clone();
                    if (lastDay.isBefore(cursor)) {
                        lastDay = cursor.clone();
                    }

                    var safety = 0;
                    while (cursor.isSameOrBefore(lastDay) && safety < 62) {
                        var key = cursor.format('YYYY-MM-DD');
                        countsByDate[key] = (countsByDate[key] || 0) + 1;
                        if (!titlesByDate[key]) {
                            titlesByDate[key] = [];
                        }
                        if (ev.title) {
                            titlesByDate[key].push(ev.title);
                        }
                        cursor.add(1, 'days');
                        safety++;
                    }
                });

                Object.keys(countsByDate).forEach(function(dateKey) {
                    var count = countsByDate[dateKey];
                    var $cell = $cal.find('.fc-day-top[data-date="' + dateKey + '"]');
                    if (!$cell.length) {
                        return;
                    }
                    var label = count + (count === 1 ? ' task' : ' tasks');
                    var tooltip = label + (titlesByDate[dateKey] && titlesByDate[dateKey].length ? ': ' + titlesByDate[dateKey].join(', ') : '');
                    var $badge = $('<span class="dashboard-cal-day-count"></span>')
                        .text(count)
                        .attr('title', tooltip)
                        .on('click', function(e) {
                            e.stopPropagation();
                            $cal.fullCalendar('changeView', 'agendaDay', moment(dateKey));
                        });
                    $cell.append($('<div class="dashboard-cal-day-count-wrap"></div>').append($badge));
                });
            },
            dayClick: function(date) {
                $('#dashboard_calendar').fullCalendar('changeView', 'agendaDay', date);
            }
        });

        function initUserFilterWidget(searchSelector, listSelector, toggleSelector, emptySelector, previewLimit) {
            var $search = $(searchSelector);
            var $list = $(listSelector);
            var $toggle = $(toggleSelector);
            var $empty = $(emptySelector);

            if (!$list.length) {
                return;
            }

            function renderList() {
                var query = ($search.val() || '').toLowerCase().trim();
                var isExpanded = $toggle.length ? $toggle.data('expanded') === true : true;
                var $items = $list.find('.dash-user-item');
                var matchCount = 0;

                $items.each(function() {
                    var $item = $(this);
                    var haystack = ($item.attr('data-name') || '').toLowerCase();
                    var matches = !query || haystack.indexOf(query) !== -1;

                    if (matches) {
                        matchCount++;
                        if (query || isExpanded || matchCount <= previewLimit) {
                            $item.show();
                        } else {
                            $item.hide();
                        }
                    } else {
                        $item.hide();
                    }
                });

                $empty.toggle(matchCount === 0);

                if ($toggle.length) {
                    if (query || matchCount <= previewLimit) {
                        $toggle.parent().hide();
                    } else {
                        $toggle.parent().show();
                        if (isExpanded) {
                            $toggle.text('Show Less');
                        } else {
                            $toggle.text('View More (' + (matchCount - previewLimit) + ' more)');
                        }
                    }
                }
            }

            $search.on('input', renderList);

            $toggle.on('click', function() {
                var expanded = $toggle.data('expanded') === true;
                $toggle.data('expanded', !expanded);
                renderList();
            });
        }

        initUserFilterWidget('#present_users_search', '#present_users_list', '#present_users_toggle', '#present_users_empty', 5);
        initUserFilterWidget('#absent_users_search', '#absent_users_list', '#absent_users_toggle', '#absent_users_empty', 5);

        var $activeWishBtn = null;
        var activeBirthdayFirstName = '';
        var lastBirthdayWishIdx = -1;
        var birthdayWishTemplates = [
            function(name) { return '🎂🥳 Happy Birthday, ' + name + '! 🎉🎈 Wishing you a wonderful day filled with joy, good health, laughter, and great success ahead! ✨🎁🌟'; },
            function(name) { return '🎉🎈 Wishing you a very Happy Birthday, ' + name + '! 🎂✨ May this year bring exciting milestones, happiness, and prosperity your way! 🥳🌟'; },
            function(name) { return '🥳🎁 Happy Birthday, ' + name + '! 🎂💐 Hope your special day is packed with smiles, celebration, and unforgettable memories! 🎉✨'; },
            function(name) { return '🌟🎂 Many happy returns of the day — Happy Birthday, ' + name + '! 🥳🎊 Wishing you endless positivity, growth, and success in the year ahead! 🎈🙌'; },
            function(name) { return '🎊🥂 Happy Birthday, ' + name + '! 🎂🎈 Thank you for being an awesome part of the team — have a fantastic celebration today! 🥳🎁✨'; }
        ];

        function pickRandomBirthdayWish(name) {
            var idx = Math.floor(Math.random() * birthdayWishTemplates.length);
            if (birthdayWishTemplates.length > 1 && idx === lastBirthdayWishIdx) {
                idx = (idx + 1) % birthdayWishTemplates.length;
            }
            lastBirthdayWishIdx = idx;
            return birthdayWishTemplates[idx](name);
        }

        $(document).on('click', '.js-wish-birthday-btn', function() {
            $activeWishBtn = $(this);
            var userId = $activeWishBtn.data('user-id');
            var fullName = $activeWishBtn.data('user-name');
            activeBirthdayFirstName = $activeWishBtn.data('first-name') || fullName;

            $('#birthday_wish_user_id').val(userId);
            $('#birthday_wish_user_name').text(fullName);
            $('#birthday_wish_message').val(pickRandomBirthdayWish(activeBirthdayFirstName));
            $('#birthday_wish_modal').modal('show');
        });

        $(document).on('click', '#shuffle_birthday_wish_btn', function() {
            $('#birthday_wish_message').val(pickRandomBirthdayWish(activeBirthdayFirstName || 'there'));
        });

        $(document).on('click', '.js-birthday-emoji-btn', function() {
            var emoji = $(this).data('emoji') || '';
            var $ta = $('#birthday_wish_message');
            var el = $ta[0];
            if (!el || !emoji) {
                return;
            }
            var start = typeof el.selectionStart === 'number' ? el.selectionStart : el.value.length;
            var end = typeof el.selectionEnd === 'number' ? el.selectionEnd : el.value.length;
            el.value = el.value.substring(0, start) + emoji + el.value.substring(end);
            el.focus();
            var nextPos = start + emoji.length;
            if (el.setSelectionRange) {
                el.setSelectionRange(nextPos, nextPos);
            }
        });

        $('#birthday_wish_form').on('submit', function(e) {
            e.preventDefault();
            var userId = $('#birthday_wish_user_id').val();
            var message = $.trim($('#birthday_wish_message').val());
            var $submitBtn = $('#birthday_wish_submit_btn');

            if (!userId || !message) {
                return;
            }

            $submitBtn.prop('disabled', true);
            $.ajax({
                url: "{{ route('chat.birthday-wish') }}",
                method: 'POST',
                dataType: 'json',
                data: {
                    _token: "{{ csrf_token() }}",
                    target_id: userId,
                    message: message
                },
                success: function(res) {
                    if (res && res.success) {
                        $('#birthday_wish_modal').modal('hide');
                        toastr.success(res.msg || '🎉 Birthday greeting sent via Team Chat!');
                        if ($activeWishBtn && $activeWishBtn.length) {
                            var chatUrl = "{{ route('chat.index') }}?type=user&id=" + encodeURIComponent(userId);
                            $activeWishBtn.replaceWith(
                                '<a href="' + chatUrl + '" class="btn btn-xs btn-success" title="View Birthday Greeting in Team Chat">' +
                                '🎉 Wished</a>'
                            );
                        }
                    } else {
                        toastr.error((res && res.msg) ? res.msg : 'Failed to send birthday wish.');
                    }
                },
                error: function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'Failed to send birthday wish.';
                    toastr.error(msg);
                },
                complete: function() {
                    $submitBtn.prop('disabled', false);
                }
            });
        });

        function checkNewNotifications() {
            $.get("{{ url('/get-total-unread') }}", function(data) {
                var newCount = 0;
                if(data && data.total_unread !== undefined) {
                    newCount = parseInt(data.total_unread);
                } else {
                    newCount = parseInt(data);
                }
                
                if (newCount > currentUnreadCount) {
                    console.log("New notification detected! Old:", currentUnreadCount, "New:", newCount);
                    // Play audio
                    var audio = new Audio('{{ asset("audio/success.ogg") }}');
                    audio.play().catch(function(error) {
                        console.log("Audio play failed: " + error);
                    });
                    
                    // Refresh list
                    loadDashboardNotifications();
                    
                    // Update count
                    currentUnreadCount = newCount;
                } else if (newCount < currentUnreadCount) {
                    // Just update count if it decreased (read elsewhere)
                    currentUnreadCount = newCount;
                    loadDashboardNotifications();
                }
            });
        }

        $(document).on('click', '.btn-notify-task-lead', function() {
            var $btn = $(this);
            var $cell = $btn.closest('td');
            var taskId = $btn.data('task-id');
            if (!taskId || $btn.prop('disabled')) return;

            var origHtml = $btn.html();
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Sending...');

            $.ajax({
                url: "{{ route('chat.notify-task-lead') }}",
                type: 'POST',
                dataType: 'json',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    task_id: taskId
                },
                success: function(res) {
                    if (res && res.success) {
                        if (typeof toastr !== 'undefined') {
                            toastr.success(res.msg || 'Notification sent via Team Chat.');
                        }
                        $cell.html(
                            '<span class="label bg-green" style="margin-right: 6px; display: inline-block; padding: 4px 8px;">' +
                                '<i class="fas fa-check"></i> Notification Sent' +
                            '</span>' +
                            '<button type="button" class="btn btn-xs btn-primary btn-notify-task-lead" data-task-id="' + taskId + '" title="Send reminder again via Team Chat">' +
                                '<i class="fas fa-redo"></i> Notify Again' +
                            '</button>'
                        );
                    } else {
                        if (typeof toastr !== 'undefined') {
                            toastr.error((res && res.msg) ? res.msg : 'Failed to send notification.');
                        }
                        $btn.prop('disabled', false).html(origHtml);
                    }
                },
                error: function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'Failed to send notification.';
                    if (typeof toastr !== 'undefined') {
                        toastr.error(msg);
                    }
                    $btn.prop('disabled', false).html(origHtml);
                }
            });
        });

        // Home Employee Attendance Log (Today & Past Days + 8h 50m Half Day rule)
        if ($('#emp_att_log_table').length) {
            var empAttRowsCache = [];
            var todayIso = "{{ \Carbon\Carbon::today()->toDateString() }}";

            function renderStatusBadge(statusKey, statusLabel) {
                var cls = 'bg-red';
                if (statusKey === 'present' || statusLabel === 'Present') cls = 'bg-green';
                else if (statusKey === 'half_day' || statusLabel === 'Half Day') cls = 'bg-yellow';
                else if (statusKey === 'leave' || String(statusLabel).indexOf('Leave') === 0) cls = 'bg-purple';
                return '<span class="label ' + cls + '">' + $('<div>').text(statusLabel).html() + '</span>';
            }

            function renderEmpAttRows() {
                var q = ($('#emp_att_search').val() || '').toLowerCase().trim();
                var stFilter = $('#emp_att_status_filter').val() || 'all';
                var filtered = empAttRowsCache.filter(function(r) {
                    if (stFilter !== 'all' && r.status_key !== stFilter) return false;
                    if (q) {
                        var hay = (r.name + ' ' + r.department + ' ' + r.work_mode + ' ' + r.status_label).toLowerCase();
                        if (hay.indexOf(q) === -1) return false;
                    }
                    return true;
                });

                if (!filtered.length) {
                    $('#emp_att_log_tbody').html('<tr><td colspan="7" class="text-center text-muted">No matching employees found for this date.</td></tr>');
                    return;
                }

                var html = '';
                filtered.forEach(function(r) {
                    html += '<tr>' +
                        '<td><strong>' + $('<div>').text(r.name).html() + '</strong><br><small class="text-muted">' + $('<div>').text(r.department).html() + '</small></td>' +
                        '<td>' + $('<div>').text(r.work_mode).html() + '</td>' +
                        '<td>' + $('<div>').text(r.login_time).html() + '</td>' +
                        '<td>' + $('<div>').text(r.logout_time).html() + '</td>' +
                        '<td><strong>' + $('<div>').text(r.total_time).html() + '</strong></td>' +
                        '<td>' + renderStatusBadge(r.status_key, r.status_label) + '</td>' +
                        '<td><button type="button" class="btn btn-xs btn-info btn-view-past-att" data-user-id="' + r.user_id + '"><i class="fas fa-history"></i> View History</button></td>' +
                        '</tr>';
                });
                $('#emp_att_log_tbody').html(html);
            }

            var isMonthlySummaryOpen = false;
            var currentSummaryMonthIso = "{{ \Carbon\Carbon::today()->format('Y-m') }}";

            function renderSingleDaySummaryRow(dateStr, dispDate, cnt) {
                $('#emp_att_totals_date_label').text('(' + dispDate + ')');
                $('#emp_att_totals_tbody').html(
                    '<tr>' +
                        '<td><strong>' + $('<div>').text(dispDate).html() + '</strong></td>' +
                        '<td><strong class="js-att-summary-filter" data-status="all" style="cursor:pointer;" title="Click to view All employees">' + (cnt.total || 0) + '</strong></td>' +
                        '<td><span class="label bg-green js-att-summary-filter" data-status="present" style="cursor:pointer;" title="Click to view Full Day / Present employees">' + (cnt.present || 0) + '</span></td>' +
                        '<td><span class="label bg-yellow js-att-summary-filter" data-status="half_day" style="cursor:pointer;" title="Click to view Half Day employees">' + (cnt.half_day || 0) + '</span></td>' +
                        '<td><span class="label bg-purple js-att-summary-filter" data-status="leave" style="cursor:pointer;" title="Click to view On Leave employees">' + (cnt.leave || 0) + '</span></td>' +
                        '<td><span class="label bg-red js-att-summary-filter" data-status="absent" style="cursor:pointer;" title="Click to view Absent employees">' + (cnt.absent || 0) + '</span></td>' +
                        '<td>' +
                            '<button type="button" class="btn btn-xs btn-success js-download-day-row" data-date="' + $('<div>').text(dateStr).html() + '">' +
                                '<i class="fas fa-download"></i> Download' +
                            '</button>' +
                        '</td>' +
                    '</tr>'
                );
            }

            function loadMonthlySummaryTable(monthVal) {
                var m = monthVal || $('#emp_att_summary_month').val() || currentSummaryMonthIso;
                if (m > currentSummaryMonthIso) m = currentSummaryMonthIso;
                $('#emp_att_summary_month').val(m);
                $('#emp_summary_next_month').prop('disabled', m >= currentSummaryMonthIso);
                isMonthlySummaryOpen = true;
                $('#emp_summary_toggle_month_btn').html('<i class="fas fa-compress-alt"></i> Show Selected Day Only');
                $('#emp_att_totals_tbody').html('<tr><td colspan="7" class="text-center text-muted"><i class="fas fa-spinner fa-spin"></i> Loading ' + m + ' daily attendance summary...</td></tr>');

                $.get("{{ route('home.employee-attendance-log') }}", { monthly_summary: 1, month: m }, function(res) {
                    if (!res || !res.success) return;
                    $('#emp_att_totals_date_label').text('(' + (res.month_label || m) + ' — All Days)');
                    var rowsHtml = '';
                    (res.days || []).forEach(function(d) {
                        var safeDate = $('<div>').text(d.date).html();
                        rowsHtml += '<tr>' +
                            '<td><strong>' + $('<div>').text(d.date_display).html() + '</strong></td>' +
                            '<td><strong class="js-att-summary-filter" data-status="all" data-date="' + safeDate + '" style="cursor:pointer;" title="Click to view All employees">' + (d.total || 0) + '</strong></td>' +
                            '<td><span class="label bg-green js-att-summary-filter" data-status="present" data-date="' + safeDate + '" style="cursor:pointer;" title="Click to view Full Day / Present employees">' + (d.present || 0) + '</span></td>' +
                            '<td><span class="label bg-yellow js-att-summary-filter" data-status="half_day" data-date="' + safeDate + '" style="cursor:pointer;" title="Click to view Half Day employees">' + (d.half_day || 0) + '</span></td>' +
                            '<td><span class="label bg-purple js-att-summary-filter" data-status="leave" data-date="' + safeDate + '" style="cursor:pointer;" title="Click to view On Leave employees">' + (d.leave || 0) + '</span></td>' +
                            '<td><span class="label bg-red js-att-summary-filter" data-status="absent" data-date="' + safeDate + '" style="cursor:pointer;" title="Click to view Absent employees">' + (d.absent || 0) + '</span></td>' +
                            '<td style="white-space:nowrap;">' +
                                '<button type="button" class="btn btn-xs btn-info js-view-day-row" data-date="' + safeDate + '" title="Load this day in Employee Log below" style="margin-right:4px;">' +
                                    '<i class="fas fa-eye"></i> View' +
                                '</button>' +
                                '<button type="button" class="btn btn-xs btn-success js-download-day-row" data-date="' + safeDate + '" title="Download CSV for this day">' +
                                    '<i class="fas fa-download"></i> Download' +
                                '</button>' +
                            '</td>' +
                        '</tr>';
                    });
                    $('#emp_att_totals_tbody').html(rowsHtml || '<tr><td colspan="7" class="text-center text-muted">No days found for this month.</td></tr>');
                }).fail(function() {
                    $('#emp_att_totals_tbody').html('<tr><td colspan="7" class="text-center text-danger">Failed to load monthly summary.</td></tr>');
                });
            }

            function shiftSummaryMonth(delta) {
                var cur = $('#emp_att_summary_month').val() || currentSummaryMonthIso;
                var parts = cur.split('-');
                var dt = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1 + delta, 1);
                var nextM = dt.getFullYear() + '-' + String(dt.getMonth() + 1).padStart(2, '0');
                if (nextM > currentSummaryMonthIso) nextM = currentSummaryMonthIso;
                loadMonthlySummaryTable(nextM);
            }

            function loadEmpAttLog(dateStr) {
                $('#emp_att_date').val(dateStr);
                $('#emp_att_next_day').prop('disabled', dateStr >= todayIso);
                $('#emp_att_log_tbody').html('<tr><td colspan="7" class="text-center text-muted"><i class="fas fa-spinner fa-spin"></i> Loading attendance for ' + dateStr + '...</td></tr>');

                $.get("{{ route('home.employee-attendance-log') }}", { date: dateStr }, function(res) {
                    if (res && res.success) {
                        empAttRowsCache = res.rows || [];
                        var dispDate = res.date_display || dateStr;
                        var cnt = res.counts || {};
                        $('#emp_att_date_badge').text('(' + dispDate + ')');
                        $('#att_cnt_present').text(cnt.present || 0);
                        $('#att_cnt_half_day').text(cnt.half_day || 0);
                        $('#att_cnt_leave').text(cnt.leave || 0);
                        $('#att_cnt_absent').text(cnt.absent || 0);

                        if (!isMonthlySummaryOpen) {
                            renderSingleDaySummaryRow(dateStr, dispDate, cnt);
                        }

                        renderEmpAttRows();
                    }
                }).fail(function() {
                    $('#emp_att_log_tbody').html('<tr><td colspan="7" class="text-center text-danger">Failed to load attendance log.</td></tr>');
                });
            }

            $('#emp_att_summary_month').on('change', function() {
                if ($(this).val()) loadMonthlySummaryTable($(this).val());
            });
            $('#emp_summary_prev_month').on('click', function() { shiftSummaryMonth(-1); });
            $('#emp_summary_next_month').on('click', function() { shiftSummaryMonth(1); });
            $('#emp_summary_next_month').prop('disabled', true);

            $('#emp_summary_toggle_month_btn').on('click', function() {
                if (isMonthlySummaryOpen) {
                    isMonthlySummaryOpen = false;
                    $(this).html('<i class="fas fa-calendar-alt"></i> View Month Days');
                    loadEmpAttLog($('#emp_att_date').val() || todayIso);
                } else {
                    loadMonthlySummaryTable($('#emp_att_summary_month').val() || currentSummaryMonthIso);
                }
            });

            $(document).on('click', '.js-view-day-row', function() {
                var d = $(this).data('date');
                if (d) loadEmpAttLog(d);
            });

            $(document).on('click', '.js-download-day-row', function() {
                var d = $(this).data('date') || $('#emp_att_date').val() || todayIso;
                window.location.href = "{{ route('home.employee-attendance-log') }}?date=" + encodeURIComponent(d) + "&download=1";
            });

            $(document).on('click', '.js-download-daily-att-summary', function() {
                var selDate = $('#emp_att_date').val() || todayIso;
                window.location.href = "{{ route('home.employee-attendance-log') }}?date=" + encodeURIComponent(selDate) + "&download=1";
            });

            $(document).on('click', '.js-download-month-att-summary', function() {
                var selMonth = $('#emp_att_summary_month').val() || currentSummaryMonthIso;
                window.location.href = "{{ route('home.employee-attendance-log') }}?monthly_summary=1&month=" + encodeURIComponent(selMonth) + "&download=1";
            });

            function shiftAttDate(deltaDays) {
                var cur = $('#emp_att_date').val() || todayIso;
                var d = new Date(cur + 'T00:00:00');
                d.setDate(d.getDate() + deltaDays);
                var nextStr = d.toISOString().slice(0, 10);
                if (nextStr > todayIso) nextStr = todayIso;
                loadEmpAttLog(nextStr);
            }

            $('#emp_att_date').on('change', function() {
                if ($(this).val()) loadEmpAttLog($(this).val());
            });
            $('#emp_att_prev_day').on('click', function() { shiftAttDate(-1); });
            $('#emp_att_next_day').on('click', function() { shiftAttDate(1); });
            $('#emp_att_today_btn').on('click', function() { loadEmpAttLog(todayIso); });
            $('#emp_att_search').on('input', renderEmpAttRows);
            $('#emp_att_status_filter').on('change', renderEmpAttRows);

            var activePastUid = null;
            var currentMonthIso = "{{ \Carbon\Carbon::today()->format('Y-m') }}";
            var activePastMonth = currentMonthIso;

            function loadEmployeePastHistory(uid, monthVal) {
                if (!uid) return;
                activePastUid = uid;
                var m = monthVal || currentMonthIso;
                activePastMonth = m;
                if (m !== 'all') {
                    $('#emp_past_month').val(m);
                    $('#emp_past_next_month').prop('disabled', m >= currentMonthIso);
                } else {
                    $('#emp_past_next_month').prop('disabled', true);
                }

                $('#emp_past_modal_tbody').html('<tr><td colspan="6" class="text-center text-muted"><i class="fas fa-spinner fa-spin"></i> Loading attendance history...</td></tr>');

                $.get("{{ route('home.employee-attendance-log') }}", { user_id: uid, month: m }, function(res) {
                    if (!res || !res.success) return;
                    $('#emp_past_modal_title').html('<i class="fas fa-history"></i> Past Attendance — ' + $('<div>').text(res.user_name).html());
                    $('#emp_past_month_label').text(res.month_label || m);
                    $('#emp_past_modal_meta').html(
                        '<div><strong>Department:</strong> ' + $('<div>').text(res.department).html() + ' &middot; <strong>Work Mode:</strong> ' + $('<div>').text(res.work_mode).html() + '</div>' +
                        '<div style="display:flex; gap:6px; flex-wrap:wrap;">' +
                            '<span class="label bg-green">Full Day: ' + (res.summary.present || 0) + '</span>' +
                            '<span class="label bg-yellow">Half Day: ' + (res.summary.half_day || 0) + '</span>' +
                            '<span class="label bg-purple">Leave: ' + (res.summary.leave || 0) + '</span>' +
                            '<span class="label bg-red">Absent: ' + (res.summary.absent || 0) + '</span>' +
                        '</div>'
                    );
                    var hHtml = '';
                    (res.history || []).forEach(function(h) {
                        var sk = (h.status === 'Full Day' || h.status === 'Present' || h.status === 'Clocked In')
                            ? 'present'
                            : (h.status === 'Half Day' ? 'half_day' : (String(h.status).indexOf('Leave') === 0 ? 'leave' : 'absent'));
                        hHtml += '<tr>' +
                            '<td><strong>' + h.date + '</strong></td>' +
                            '<td>' + h.day + '</td>' +
                            '<td>' + $('<div>').text(h.login_time).html() + '</td>' +
                            '<td>' + $('<div>').text(h.logout_time).html() + '</td>' +
                            '<td><strong>' + $('<div>').text(h.total_time).html() + '</strong></td>' +
                            '<td>' + renderStatusBadge(sk, h.status) + '</td>' +
                            '</tr>';
                    });
                    $('#emp_past_modal_tbody').html(hHtml || '<tr><td colspan="6" class="text-center text-muted">No records found.</td></tr>');
                });
            }

            function shiftPastMonth(delta) {
                var cur = $('#emp_past_month').val() || currentMonthIso;
                var parts = cur.split('-');
                var dt = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1 + delta, 1);
                var nextM = dt.getFullYear() + '-' + String(dt.getMonth() + 1).padStart(2, '0');
                if (nextM > currentMonthIso) nextM = currentMonthIso;
                loadEmployeePastHistory(activePastUid, nextM);
            }

            $('#emp_past_month').on('change', function() {
                if ($(this).val() && activePastUid) loadEmployeePastHistory(activePastUid, $(this).val());
            });
            $('#emp_past_prev_month').on('click', function() { shiftPastMonth(-1); });
            $('#emp_past_next_month').on('click', function() { shiftPastMonth(1); });
            $('#emp_past_all_months').on('click', function() { loadEmployeePastHistory(activePastUid, 'all'); });

            $(document).on('click', '.js-download-emp-past-att', function() {
                if (!activePastUid) return;
                var m = activePastMonth || $('#emp_past_month').val() || currentMonthIso;
                var dlUrl = "{{ route('home.employee-attendance-log') }}?user_id=" + encodeURIComponent(activePastUid) + "&month=" + encodeURIComponent(m) + "&download=1";
                window.location.href = dlUrl;
            });

            $(document).on('click', '.btn-view-past-att', function() {
                var uid = $(this).data('user-id');
                if (!uid) return;
                $('#emp_past_modal_title').html('<i class="fas fa-history"></i> Loading Past Attendance...');
                $('#emp_past_modal_meta').html('');
                $('#emp_past_attendance_modal').modal('show');
                loadEmployeePastHistory(uid, currentMonthIso);
            });

            loadEmpAttLog(todayIso);
        }

        $(document).on('click', '.js-att-summary-filter', function() {
            var st = $(this).data('status') || 'all';
            var targetDate = $(this).data('date');
            if (targetDate && targetDate !== $('#emp_att_date').val()) {
                $('#emp_att_status_filter').val(st);
                $('#emp_att_date').val(targetDate).trigger('change');
            } else {
                $('#emp_att_status_filter').val(st).trigger('change');
            }
        });
    });
</script>
@endsection

