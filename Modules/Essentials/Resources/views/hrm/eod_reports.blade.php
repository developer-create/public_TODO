@extends('layouts.app')

@section('title', 'Reports — Daily & EOD Performance Reports')

@section('content')
<section class="content-header">
    <h1>
        Reports
        <small>Daily Report Details, Recent EOD Performance Reports &amp; Team EOD Scoring</small>
    </h1>
</section>

<section class="content">
    <div class="row" style="margin-bottom: 12px;">
        <div class="col-md-12 text-right">
            <a href="{{ route('hrm.kra-kpi.eod-report', ['user_id' => auth()->id(), 'date' => $selected_date]) }}" target="_blank" class="btn btn-primary btn-sm">
                <i class="fa fa-file-text-o"></i> View / Print My EOD Report ({{ $selected_date }})
            </a>
            @if(!empty($can_manage_team))
                <form method="POST" action="{{ route('hrm.kra-kpi.generate-eod') }}" style="display:inline-block; margin-left: 6px;">
                    @csrf
                    <input type="hidden" name="report_date" value="{{ $selected_date }}">
                    <button type="submit" class="btn btn-success btn-sm">
                        <i class="fa fa-refresh"></i> Generate EOD Reports ({{ $selected_date }})
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="nav-tabs-custom">
        <ul class="nav nav-tabs">
            <li class="active">
                <a href="#daily_report_details_tab" data-toggle="tab">
                    <i class="fa fa-edit"></i> Daily Report Details
                </a>
            </li>
            <li>
                <a href="#recent_eod_reports_tab" data-toggle="tab">
                    <i class="fa fa-history"></i> Recent EOD Performance Reports
                </a>
            </li>
            @if(!empty($can_manage_team))
                <li>
                    <a href="#team_eod_tab" data-toggle="tab">
                        <i class="fa fa-bar-chart"></i> EOD Performance Reports &amp; Scoring
                    </a>
                </li>
            @endif
        </ul>

        <div class="tab-content">
            {{-- TAB 1: Daily Report Details (Additional Sections 3 to 7) --}}
            <div class="tab-pane active" id="daily_report_details_tab">
                @if($my_eod_today)
                    <div class="callout callout-info">
                        <strong>EOD Snapshot ({{ $selected_date }}):</strong>
                        KPIs Logged: <strong>{{ $my_eod_today->kpis_logged_count }} / {{ $my_eod_today->total_kpis_count }}</strong> |
                        Tasks Completed: <strong>{{ $my_eod_today->tasks_completed_count }}</strong> |
                        Attendance: <strong>{{ $my_eod_today->attendance_status }}</strong> |
                        Auto KPI Score: <strong>{{ number_format($my_eod_today->kpi_score, 2) }} / 100</strong>
                        @if($my_eod_today->manager_final_score !== null)
                            | Manager Score: <strong>{{ number_format($my_eod_today->manager_final_score, 2) }} / 100</strong>
                        @endif
                        <a href="{{ route('hrm.kra-kpi.eod-report', ['user_id' => auth()->id(), 'date' => $selected_date]) }}" target="_blank" class="btn btn-xs btn-default pull-right" style="color:#020254;font-weight:600;">
                            <i class="fa fa-file-text-o"></i> View Daily Work Report
                        </a>
                    </div>
                @endif

                @php
                    $secBugs = !empty($my_dwr_sections['bugs_issues']) ? $my_dwr_sections['bugs_issues'] : [['ticket_id' => '', 'description' => '', 'priority' => '', 'action_taken' => '', 'status' => '']];
                    $secMeetings = !empty($my_dwr_sections['meetings']) ? $my_dwr_sections['meetings'] : [['meeting' => '', 'participants' => '', 'key_points' => '', 'outcome' => '']];
                    $secBlockers = !empty($my_dwr_sections['blockers']) ? $my_dwr_sections['blockers'] : [['blocker' => '', 'impact' => '', 'required_support' => '', 'owner_eta' => '']];
                    $secPlan = !empty($my_dwr_sections['plan_for_tomorrow']) ? $my_dwr_sections['plan_for_tomorrow'] : [
                        ['priority' => '', 'task_module' => '', 'expected_output' => '', 'estimated_time' => ''],
                        ['priority' => '', 'task_module' => '', 'expected_output' => '', 'estimated_time' => ''],
                        ['priority' => '', 'task_module' => '', 'expected_output' => '', 'estimated_time' => ''],
                    ];
                    $secRemarks = $my_dwr_sections['remarks'] ?? '';
                @endphp
                <div class="box box-default" style="margin-top: 8px; border-top: 3px solid #245b80;">
                    <div class="box-header with-border" style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px;">
                        <h3 class="box-title" style="font-weight:700;">
                            <i class="fa fa-edit text-primary"></i> Daily Work Report — Additional Sections ({{ $selected_date }})
                        </h3>
                        <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
                            <form method="GET" action="{{ route('hrm.eod-reports.index') }}" class="form-inline" style="display:inline-flex; align-items:center; gap:6px; margin:0;">
                                <label for="dwr_section_date" style="margin:0; font-weight:600; font-size:12.5px;"><i class="fa fa-calendar text-primary"></i> Report Date:</label>
                                <input type="date" name="date" id="dwr_section_date" class="form-control input-sm" value="{{ $selected_date }}" max="{{ \Carbon\Carbon::today()->toDateString() }}" style="width:150px;">
                                <button type="submit" class="btn btn-primary btn-xs"><i class="fa fa-check"></i> Load Date</button>
                            </form>
                            <a href="{{ route('hrm.kra-kpi.eod-report', ['user_id' => auth()->id(), 'date' => $selected_date]) }}" target="_blank" class="btn btn-xs btn-info">
                                <i class="fa fa-file-text-o"></i> Preview Daily Report
                            </a>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('hrm.kra-kpi.eod-sections.save') }}">
                        @csrf
                        <input type="hidden" name="report_date" value="{{ $selected_date }}">
                        <div class="box-body">
                            <p class="text-muted" style="margin-bottom: 14px;">
                                Fill in any Bugs/Issues, Meetings, Blockers, Plan for Tomorrow, or Remarks for <strong>{{ $selected_date }}</strong> — these will automatically appear in your Daily Work Report alongside your updated tasks.
                            </p>

                            {{-- 3. Bugs / Issues / Support Work --}}
                            <div style="margin-bottom: 16px;">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                                    <strong>3. Bugs / Issues / Support Work</strong>
                                    <button type="button" class="btn btn-xs btn-default js-add-dwr-row" data-section="bugs"><i class="fa fa-plus"></i> Add Row</button>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-condensed" style="margin-bottom:0;">
                                        <thead>
                                            <tr>
                                                <th style="width:14%;">Issue / Ticket ID</th>
                                                <th style="width:28%;">Issue Description</th>
                                                <th style="width:13%;">Priority</th>
                                                <th style="width:28%;">Action Taken</th>
                                                <th style="width:13%;">Status</th>
                                                <th style="width:4%;"></th>
                                            </tr>
                                        </thead>
                                        <tbody id="ws_bugs_tbody">
                                            @foreach($secBugs as $i => $b)
                                                <tr>
                                                    <td><input type="text" name="bugs_issues[{{ $i }}][ticket_id]" class="form-control input-sm" value="{{ $b['ticket_id'] ?? '' }}" placeholder="e.g. BUG-12"></td>
                                                    <td><input type="text" name="bugs_issues[{{ $i }}][description]" class="form-control input-sm" value="{{ $b['description'] ?? '' }}" placeholder="Describe bug or issue"></td>
                                                    <td><input type="text" name="bugs_issues[{{ $i }}][priority]" class="form-control input-sm" value="{{ $b['priority'] ?? '' }}" placeholder="High / Med / Low"></td>
                                                    <td><input type="text" name="bugs_issues[{{ $i }}][action_taken]" class="form-control input-sm" value="{{ $b['action_taken'] ?? '' }}" placeholder="Fix or action taken"></td>
                                                    <td><input type="text" name="bugs_issues[{{ $i }}][status]" class="form-control input-sm" value="{{ $b['status'] ?? '' }}" placeholder="Resolved / Open"></td>
                                                    <td class="text-center"><button type="button" class="btn btn-xs btn-danger js-del-dwr-row" title="Remove row">&times;</button></td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            {{-- 4. Meetings / Discussions --}}
                            <div style="margin-bottom: 16px;">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                                    <strong>4. Meetings / Discussions</strong>
                                    <button type="button" class="btn btn-xs btn-default js-add-dwr-row" data-section="meetings"><i class="fa fa-plus"></i> Add Row</button>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-condensed" style="margin-bottom:0;">
                                        <thead>
                                            <tr>
                                                <th style="width:22%;">Meeting / Discussion</th>
                                                <th style="width:22%;">Participants</th>
                                                <th style="width:28%;">Key Points</th>
                                                <th style="width:24%;">Outcome / Next Step</th>
                                                <th style="width:4%;"></th>
                                            </tr>
                                        </thead>
                                        <tbody id="ws_meetings_tbody">
                                            @foreach($secMeetings as $i => $m)
                                                <tr>
                                                    <td><input type="text" name="meetings[{{ $i }}][meeting]" class="form-control input-sm" value="{{ $m['meeting'] ?? '' }}" placeholder="Meeting topic"></td>
                                                    <td><input type="text" name="meetings[{{ $i }}][participants]" class="form-control input-sm" value="{{ $m['participants'] ?? '' }}" placeholder="Names / Team"></td>
                                                    <td><input type="text" name="meetings[{{ $i }}][key_points]" class="form-control input-sm" value="{{ $m['key_points'] ?? '' }}" placeholder="Key points discussed"></td>
                                                    <td><input type="text" name="meetings[{{ $i }}][outcome]" class="form-control input-sm" value="{{ $m['outcome'] ?? '' }}" placeholder="Decision / next step"></td>
                                                    <td class="text-center"><button type="button" class="btn btn-xs btn-danger js-del-dwr-row" title="Remove row">&times;</button></td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            {{-- 5. Blockers / Dependencies --}}
                            <div style="margin-bottom: 16px;">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                                    <strong>5. Blockers / Dependencies</strong>
                                    <button type="button" class="btn btn-xs btn-default js-add-dwr-row" data-section="blockers"><i class="fa fa-plus"></i> Add Row</button>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-condensed" style="margin-bottom:0;">
                                        <thead>
                                            <tr>
                                                <th style="width:28%;">Blocker / Dependency</th>
                                                <th style="width:20%;">Impact</th>
                                                <th style="width:28%;">Required Support</th>
                                                <th style="width:20%;">Owner / ETA</th>
                                                <th style="width:4%;"></th>
                                            </tr>
                                        </thead>
                                        <tbody id="ws_blockers_tbody">
                                            @foreach($secBlockers as $i => $bl)
                                                <tr>
                                                    <td><input type="text" name="blockers[{{ $i }}][blocker]" class="form-control input-sm" value="{{ $bl['blocker'] ?? '' }}" placeholder="Blocker description"></td>
                                                    <td><input type="text" name="blockers[{{ $i }}][impact]" class="form-control input-sm" value="{{ $bl['impact'] ?? '' }}" placeholder="High / Delay"></td>
                                                    <td><input type="text" name="blockers[{{ $i }}][required_support]" class="form-control input-sm" value="{{ $bl['required_support'] ?? '' }}" placeholder="Support needed"></td>
                                                    <td><input type="text" name="blockers[{{ $i }}][owner_eta]" class="form-control input-sm" value="{{ $bl['owner_eta'] ?? '' }}" placeholder="Owner / Date"></td>
                                                    <td class="text-center"><button type="button" class="btn btn-xs btn-danger js-del-dwr-row" title="Remove row">&times;</button></td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            {{-- 6. Plan for Tomorrow --}}
                            <div style="margin-bottom: 16px;">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                                    <strong>6. Plan for Tomorrow</strong>
                                    <button type="button" class="btn btn-xs btn-default js-add-dwr-row" data-section="plan"><i class="fa fa-plus"></i> Add Row</button>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-condensed" style="margin-bottom:0;">
                                        <thead>
                                            <tr>
                                                <th style="width:14%;">Priority</th>
                                                <th style="width:30%;">Task / Module</th>
                                                <th style="width:36%;">Expected Output</th>
                                                <th style="width:16%;">Estimated Time</th>
                                                <th style="width:4%;"></th>
                                            </tr>
                                        </thead>
                                        <tbody id="ws_plan_tbody">
                                            @foreach($secPlan as $i => $pl)
                                                <tr>
                                                    <td><input type="text" name="plan_for_tomorrow[{{ $i }}][priority]" class="form-control input-sm" value="{{ $pl['priority'] ?? '' }}" placeholder="High / Med"></td>
                                                    <td><input type="text" name="plan_for_tomorrow[{{ $i }}][task_module]" class="form-control input-sm" value="{{ $pl['task_module'] ?? '' }}" placeholder="Next task / module"></td>
                                                    <td><input type="text" name="plan_for_tomorrow[{{ $i }}][expected_output]" class="form-control input-sm" value="{{ $pl['expected_output'] ?? '' }}" placeholder="Expected deliverable"></td>
                                                    <td><input type="text" name="plan_for_tomorrow[{{ $i }}][estimated_time]" class="form-control input-sm" value="{{ $pl['estimated_time'] ?? '' }}" placeholder="e.g. 2 hrs"></td>
                                                    <td class="text-center"><button type="button" class="btn btn-xs btn-danger js-del-dwr-row" title="Remove row">&times;</button></td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            {{-- 7. Remarks --}}
                            <div class="form-group" style="margin-bottom: 0;">
                                <label for="ws_dwr_remarks"><strong>7. Remarks</strong></label>
                                <textarea name="remarks" id="ws_dwr_remarks" rows="2" class="form-control" placeholder="Any additional notes or remarks for today's Daily Work Report...">{{ $secRemarks }}</textarea>
                            </div>
                        </div>
                        <div class="box-footer text-right">
                            <button type="submit" class="btn btn-success btn-sm">
                                <i class="fa fa-save"></i> Save Daily Report Sections
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- TAB 2: Recent EOD Performance Reports --}}
            <div class="tab-pane" id="recent_eod_reports_tab">
                @if($my_eod_today)
                    <div class="callout callout-info">
                        <strong>EOD Snapshot ({{ $selected_date }}):</strong>
                        KPIs Logged: <strong>{{ $my_eod_today->kpis_logged_count }} / {{ $my_eod_today->total_kpis_count }}</strong> |
                        Tasks Completed: <strong>{{ $my_eod_today->tasks_completed_count }}</strong> |
                        Attendance: <strong>{{ $my_eod_today->attendance_status }}</strong> |
                        Auto KPI Score: <strong>{{ number_format($my_eod_today->kpi_score, 2) }} / 100</strong>
                        @if($my_eod_today->manager_final_score !== null)
                            | Manager Score: <strong>{{ number_format($my_eod_today->manager_final_score, 2) }} / 100</strong>
                        @endif
                        <a href="{{ route('hrm.kra-kpi.eod-report', ['user_id' => auth()->id(), 'date' => $selected_date]) }}" target="_blank" class="btn btn-xs btn-default pull-right" style="color:#020254;font-weight:600;">
                            <i class="fa fa-file-text-o"></i> View Daily Work Report
                        </a>
                    </div>
                @endif

                @php
                    $eod_months = $my_eod_history->map(function ($r) {
                        return \Carbon\Carbon::parse($r->report_date)->format('Y-m');
                    })->unique()->values();
                    $total_reports_cnt = $my_eod_history->count();
                    $total_tasks_done_sum = (int) $my_eod_history->sum('tasks_completed_count');
                    $avg_auto_score = $total_reports_cnt > 0 ? round((float) $my_eod_history->avg('kpi_score'), 2) : 0;
                    $mgr_scored = $my_eod_history->filter(fn($r) => $r->manager_final_score !== null);
                    $avg_mgr_score = $mgr_scored->isNotEmpty() ? round((float) $mgr_scored->avg('manager_final_score'), 2) : null;
                @endphp
                <div class="box box-default" style="border-top: 3px solid #245b80; margin-bottom: 16px;">
                    <div class="box-body" style="padding: 12px 16px;">
                        <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px;">
                            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
                                <label for="eod_particular_date" style="margin:0; font-weight:700;">
                                    <i class="fa fa-calendar text-primary"></i> Open Particular Date Report:
                                </label>
                                <input type="date" id="eod_particular_date" class="form-control input-sm" value="{{ $selected_date }}" max="{{ \Carbon\Carbon::today()->toDateString() }}" style="width:155px; display:inline-block;">
                                <button type="button" class="btn btn-primary btn-sm" id="btn_open_particular_eod">
                                    <i class="fa fa-file-text-o"></i> View / Print Report
                                </button>
                                <button type="button" class="btn btn-default btn-sm" id="btn_edit_particular_eod">
                                    <i class="fa fa-edit"></i> Edit Details for Date
                                </button>
                            </div>
                            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
                                <label for="eod_history_month_filter" style="margin:0; font-weight:600;">Filter Month:</label>
                                <select id="eod_history_month_filter" class="form-control input-sm" style="width:155px; display:inline-block;">
                                    <option value="">All Months ({{ $total_reports_cnt }})</option>
                                    @foreach($eod_months as $ym)
                                        <option value="{{ $ym }}">{{ \Carbon\Carbon::createFromFormat('Y-m', $ym)->format('F Y') }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div style="margin-top:12px; padding-top:10px; border-top:1px solid rgba(148,163,184,0.22); display:flex; flex-wrap:wrap; gap:10px;">
                            <span class="label bg-blue" style="padding:6px 12px; font-size:12.5px; border-radius:6px;">Total Reports: <strong>{{ $total_reports_cnt }}</strong></span>
                            <span class="label bg-green" style="padding:6px 12px; font-size:12.5px; border-radius:6px;">Total Tasks Completed: <strong>{{ $total_tasks_done_sum }}</strong></span>
                            <span class="label bg-purple" style="padding:6px 12px; font-size:12.5px; border-radius:6px;">Avg Auto KPI Score: <strong>{{ number_format($avg_auto_score, 2) }} / 100</strong></span>
                            <span class="label bg-yellow" style="padding:6px 12px; font-size:12.5px; border-radius:6px;">Avg Manager Score: <strong>{{ $avg_mgr_score !== null ? number_format($avg_mgr_score, 2) . ' / 100' : '-' }}</strong></span>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-condensed" id="my_recent_eod_table" style="width:100%;">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Day</th>
                                <th>KPIs Logged</th>
                                <th>Tasks Completed</th>
                                <th>Attendance</th>
                                <th>Auto KPI Score (/100)</th>
                                <th>Manager Score (/100)</th>
                                <th>Filled Details</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($my_eod_history as $rep)
                                @php
                                    $repDateObj = \Carbon\Carbon::parse($rep->report_date);
                                    $repIso = $repDateObj->toDateString();
                                    $repYm = $repDateObj->format('Y-m');
                                    $repJson = is_array($rep->summary_json) ? $rep->summary_json : [];
                                    $repDwr = is_array($repJson['daily_work_report'] ?? null) ? $repJson['daily_work_report'] : [];
                                    $bugsCnt = is_array($repDwr['bugs_issues'] ?? null) ? count($repDwr['bugs_issues']) : 0;
                                    $meetCnt = is_array($repDwr['meetings'] ?? null) ? count($repDwr['meetings']) : 0;
                                    $blkCnt = is_array($repDwr['blockers'] ?? null) ? count($repDwr['blockers']) : 0;
                                    $planCnt = is_array($repDwr['plan_for_tomorrow'] ?? null) ? count($repDwr['plan_for_tomorrow']) : 0;
                                    $hasRem = trim((string) ($repDwr['remarks'] ?? '')) !== '';
                                @endphp
                                <tr data-ym="{{ $repYm }}">
                                    <td data-order="{{ $repIso }}"><strong>{{ $repDateObj->format('d-m-Y') }}</strong></td>
                                    <td>{{ $repDateObj->format('D') }}</td>
                                    <td>{{ $rep->kpis_logged_count }} / {{ $rep->total_kpis_count }}</td>
                                    <td><strong>{{ $rep->tasks_completed_count }}</strong></td>
                                    <td>
                                        @php
                                            $attStr = (string) ($rep->attendance_status ?? '-');
                                            $attCls = stripos($attStr, 'Present') !== false || stripos($attStr, 'Full') !== false
                                                ? 'bg-green'
                                                : (stripos($attStr, 'Half') !== false ? 'bg-yellow' : (stripos($attStr, 'Leave') !== false ? 'bg-purple' : 'bg-red'));
                                        @endphp
                                        <span class="label {{ $attCls }}">{{ $attStr }}</span>
                                    </td>
                                    <td><strong>{{ number_format($rep->kpi_score, 2) }}</strong></td>
                                    <td>{{ $rep->manager_final_score !== null ? number_format($rep->manager_final_score, 2) : '-' }}</td>
                                    <td style="white-space:nowrap;">
                                        @if($bugsCnt > 0)<span class="label label-danger" title="Bugs / Issues">Bugs: {{ $bugsCnt }}</span> @endif
                                        @if($meetCnt > 0)<span class="label label-info" title="Meetings">Meet: {{ $meetCnt }}</span> @endif
                                        @if($blkCnt > 0)<span class="label label-warning" title="Blockers">Blk: {{ $blkCnt }}</span> @endif
                                        @if($planCnt > 0)<span class="label label-primary" title="Plan for Tomorrow">Plan: {{ $planCnt }}</span> @endif
                                        @if($hasRem)<span class="label label-default" title="Remarks added">Remarks</span> @endif
                                        @if($bugsCnt === 0 && $meetCnt === 0 && $blkCnt === 0 && $planCnt === 0 && !$hasRem)
                                            <span class="text-muted">Tasks Only</span>
                                        @endif
                                    </td>
                                    <td style="white-space:nowrap;">
                                        <a href="{{ route('hrm.kra-kpi.eod-report', ['user_id' => auth()->id(), 'date' => $repIso]) }}" target="_blank" class="btn btn-xs btn-primary" title="View / Print / Edit Full Report">
                                            <i class="fa fa-file-text-o"></i> View Report
                                        </a>
                                        <a href="{{ route('hrm.eod-reports.index', ['date' => $repIso]) }}" class="btn btn-xs btn-default" title="Edit Additional Sections for this date">
                                            <i class="fa fa-edit"></i> Edit
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- TAB 3: Team EOD Performance Reports & Scoring --}}
            @if(!empty($can_manage_team))
                <div class="tab-pane" id="team_eod_tab">
                    <div class="box box-default" style="border-top: 3px solid #245b80; margin-bottom: 14px;">
                        <div class="box-body" style="padding: 10px 14px;">
                            <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px;">
                                <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px; flex:1;">
                                    <input type="date" id="team_eod_date_filter" class="form-control input-sm" value="{{ $selected_date }}" max="{{ \Carbon\Carbon::today()->toDateString() }}" title="Filter Team EOD Reports by Date" style="width:150px; display:inline-block;">
                                    <input type="text" id="team_eod_search" class="form-control input-sm" placeholder="Search employee, designation, department..." style="width:225px; display:inline-block;">
                                    <select id="team_eod_desig_filter" class="form-control input-sm" style="width:190px; display:inline-block;">
                                        <option value="">All Designations</option>
                                        @foreach($designations as $d)
                                            <option value="{{ $d->name }}">{{ $d->name }}</option>
                                        @endforeach
                                    </select>
                                    <select id="team_eod_dept_filter" class="form-control input-sm" style="width:185px; display:inline-block;">
                                        <option value="">All Departments</option>
                                        @foreach($departments as $dept)
                                            <option value="{{ $dept->name }}">{{ $dept->name }}</option>
                                        @endforeach
                                    </select>
                                    <select id="team_eod_att_filter" class="form-control input-sm" style="width:155px; display:inline-block;">
                                        <option value="">All Attendance</option>
                                        <option value="Present">Present / Full Day</option>
                                        <option value="Half">Half Day</option>
                                        <option value="Leave">Leave</option>
                                        <option value="Absent">Absent</option>
                                    </select>
                                    <button type="button" class="btn btn-default btn-sm" id="team_eod_clear_filters" title="Reset all filters">
                                        Clear
                                    </button>
                                </div>
                                <div style="display:flex; align-items:center; gap:8px;">
                                    <small id="team_eod_sync_status" class="text-muted"><i class="fa fa-circle text-success" style="font-size:8px;"></i> Live Sync Ready</small>
                                    <button type="button" class="btn btn-success btn-xs" id="team_eod_sync_now_btn" title="Sync latest tasks, KPIs &amp; attendance now">
                                        <i class="fa fa-refresh"></i> Sync Live
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" id="team_eod_table" style="width:100%;">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Employee</th>
                                    <th>Designation</th>
                                    <th>Department</th>
                                    <th>KPIs Logged</th>
                                    <th>Tasks Completed</th>
                                    <th>Attendance</th>
                                    <th>Auto KPI Score (/100)</th>
                                    <th>Manager Score (/100)</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $team_date_display = \Carbon\Carbon::parse($selected_date)->format('d-m-Y');
                                @endphp
                                @foreach($team_users as $u)
                                    @php
                                        $u_name = trim(($u->surname ?? '') . ' ' . ($u->first_name ?? '') . ' ' . ($u->last_name ?? ''));
                                        $u_desig = isset($designations[$u->essentials_designation_id]) ? $designations[$u->essentials_designation_id]->name : '-';
                                        $u_dept = isset($departments[$u->essentials_department_id]) ? $departments[$u->essentials_department_id]->name : '-';
                                        $eod = $team_eods[$u->id] ?? null;
                                        $u_logs = $team_logs_by_user[$u->id] ?? collect();
                                        $logs_payload = $u_logs->map(function ($l) {
                                            return [
                                                'id' => $l->id,
                                                'kpi_title' => $l->kraKpi ? $l->kraKpi->kpi_title : 'KPI',
                                                'weight' => $l->kraKpi ? (float) $l->kraKpi->weight : 0,
                                                'work_summary' => $l->work_summary,
                                                'metric_achieved' => $l->metric_achieved,
                                                'completion_percent' => (float) $l->completion_percent,
                                                'self_score' => (float) $l->self_score,
                                                'manager_score' => $l->manager_score,
                                                'manager_remarks' => $l->manager_remarks,
                                            ];
                                        })->values()->all();
                                    @endphp
                                    <tr data-user-id="{{ $u->id }}">
                                        <td style="white-space:nowrap;">{{ $team_date_display }}</td>
                                        <td><strong>{{ $u_name }}</strong></td>
                                        <td>{{ $u_desig }}</td>
                                        <td>{{ $u_dept }}</td>
                                        <td>{{ $eod ? $eod->kpis_logged_count . ' / ' . $eod->total_kpis_count : $u_logs->count() . ' logged' }}</td>
                                        <td>{{ $eod ? $eod->tasks_completed_count : 0 }}</td>
                                        <td>{{ $eod ? $eod->attendance_status : '-' }}</td>
                                        <td><strong>{{ $eod ? number_format($eod->kpi_score, 2) : '0.00' }}</strong></td>
                                        <td>{{ $eod && $eod->manager_final_score !== null ? number_format($eod->manager_final_score, 2) : '-' }}</td>
                                        <td style="white-space:nowrap;">
                                            <a href="{{ route('hrm.kra-kpi.eod-report', ['user_id' => $u->id, 'date' => $selected_date]) }}" target="_blank" class="btn btn-xs btn-primary">
                                                <i class="fa fa-file-text-o"></i> EOD Report
                                            </a>
                                            @if($u_logs->isNotEmpty())
                                                <button type="button"
                                                    class="btn btn-xs btn-info btn-review-eod"
                                                    data-user-id="{{ $u->id }}"
                                                    data-user-name="{{ $u_name }}"
                                                    data-logs='@json($logs_payload)'>
                                                    <i class="fa fa-check-circle"></i> Review &amp; Score
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>

{{-- Review & Score Modal --}}
@if(!empty($can_manage_team))
<div class="modal fade" id="review_eod_modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <form action="{{ route('hrm.kra-kpi.review') }}" method="POST" class="modal-content">
            @csrf
            <input type="hidden" name="user_id" id="review_user_id">
            <input type="hidden" name="report_date" value="{{ $selected_date }}">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title">Review &amp; Score EOD — <span id="review_user_name"></span> ({{ $selected_date }})</h4>
            </div>
            <div class="modal-body" id="review_logs_container"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.close')</button>
                <button type="submit" class="btn btn-success"><i class="fa fa-check"></i> Save Scores</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@section('javascript')
<script type="text/javascript">
    $(document).ready(function() {
        function safeInitDataTable(selector, opts) {
            var $tbl = $(selector);
            if (!$tbl.length || $tbl.find('tbody td[colspan]').length > 0) {
                return null;
            }
            try {
                return $tbl.DataTable(opts || { pageLength: 25 });
            } catch (e) {
                return null;
            }
        }

        var teamEodDt = safeInitDataTable('#team_eod_table', { pageLength: 25 });
        var myRecentEodDt = safeInitDataTable('#my_recent_eod_table', {
            pageLength: 25,
            order: [[0, 'desc']]
        });

        function decodeText(val) {
            return $('<div>').html(val || '').text().trim().toLowerCase();
        }

        if ($.fn.dataTable && $.fn.dataTable.ext && $.fn.dataTable.ext.search) {
            $.fn.dataTable.ext.search.push(function(settings, data) {
                if (!settings || !settings.nTable || settings.nTable.id !== 'team_eod_table') {
                    return true;
                }
                var q = ($('#team_eod_search').val() || '').trim().toLowerCase();
                var desig = ($('#team_eod_desig_filter').val() || '').trim().toLowerCase();
                var dept = ($('#team_eod_dept_filter').val() || '').trim().toLowerCase();
                var att = ($('#team_eod_att_filter').val() || '').trim().toLowerCase();

                var rowDate = decodeText(data[0]);
                var rowName = decodeText(data[1]);
                var rowDesig = decodeText(data[2]);
                var rowDept = decodeText(data[3]);
                var rowAtt = decodeText(data[6]);

                if (desig && rowDesig !== desig) return false;
                if (dept && rowDept !== dept) return false;
                if (att && rowAtt.indexOf(att) === -1) return false;
                if (q) {
                    var hay = rowDate + ' ' + rowName + ' ' + rowDesig + ' ' + rowDept + ' ' + rowAtt;
                    if (hay.indexOf(q) === -1) return false;
                }
                return true;
            });
        }

        function applyTeamEodFilters() {
            if (teamEodDt) {
                teamEodDt.draw();
                return;
            }
            var q = ($('#team_eod_search').val() || '').trim().toLowerCase();
            var desig = ($('#team_eod_desig_filter').val() || '').trim().toLowerCase();
            var dept = ($('#team_eod_dept_filter').val() || '').trim().toLowerCase();
            var att = ($('#team_eod_att_filter').val() || '').trim().toLowerCase();

            $('#team_eod_table tbody tr').each(function() {
                var $tds = $(this).find('td');
                var rowDate = ($tds.eq(0).text() || '').trim().toLowerCase();
                var rowName = ($tds.eq(1).text() || '').trim().toLowerCase();
                var rowDesig = ($tds.eq(2).text() || '').trim().toLowerCase();
                var rowDept = ($tds.eq(3).text() || '').trim().toLowerCase();
                var rowAtt = ($tds.eq(6).text() || '').trim().toLowerCase();
                var ok = true;
                if (desig && rowDesig !== desig) ok = false;
                if (dept && rowDept !== dept) ok = false;
                if (att && rowAtt.indexOf(att) === -1) ok = false;
                if (q && (rowDate + ' ' + rowName + ' ' + rowDesig + ' ' + rowDept + ' ' + rowAtt).indexOf(q) === -1) ok = false;
                $(this).toggle(ok);
            });
        }

        $('#team_eod_search').on('input', applyTeamEodFilters);
        $('#team_eod_desig_filter, #team_eod_dept_filter, #team_eod_att_filter').on('change', applyTeamEodFilters);
        $('#team_eod_clear_filters').on('click', function() {
            $('#team_eod_search').val('');
            $('#team_eod_desig_filter, #team_eod_dept_filter, #team_eod_att_filter').val('');
            var todayStr = "{{ \Carbon\Carbon::today()->toDateString() }}";
            if ($('#team_eod_date_filter').val() !== todayStr) {
                $('#team_eod_date_filter').val(todayStr);
                syncTeamEodLive();
            } else {
                applyTeamEodFilters();
            }
        });

        $('#team_eod_date_filter').on('change', function() {
            if ($(this).val()) {
                syncTeamEodLive();
            }
        });

        var teamEodLiveLoading = false;
        function syncTeamEodLive() {
            if (!teamEodDt || teamEodLiveLoading) return;
            teamEodLiveLoading = true;
            var activeDate = $('#team_eod_date_filter').val() || "{{ $selected_date }}";
            var $icon = $('#team_eod_sync_now_btn i');
            $icon.addClass('fa-spin');
            $('#team_eod_sync_status').html('<i class="fa fa-spinner fa-spin"></i> Syncing ' + activeDate + '...');

            $.get("{{ route('hrm.kra-kpi.team-eod-live') }}", { date: activeDate, _t: Date.now() }, function(res) {
                if (!res || !res.success || !Array.isArray(res.rows)) return;
                var currentPage = teamEodDt.page();
                teamEodDt.clear();
                res.rows.forEach(function(r) {
                    var actionHtml = '<a href="' + r.report_url + '" target="_blank" class="btn btn-xs btn-primary"><i class="fa fa-file-text-o"></i> EOD Report</a>';
                    if (r.logs && r.logs.length) {
                        var safeLogs = $('<div>').text(JSON.stringify(r.logs)).html();
                        var safeName = $('<div>').text(r.name).html();
                        actionHtml += ' <button type="button" class="btn btn-xs btn-info btn-review-eod" data-user-id="' + r.user_id + '" data-user-name="' + safeName + '" data-logs="' + safeLogs + '"><i class="fa fa-check-circle"></i> Review &amp; Score</button>';
                    }
                    teamEodDt.row.add([
                        $('<div>').text(r.date || activeDate).html(),
                        '<strong>' + $('<div>').text(r.name).html() + '</strong>',
                        $('<div>').text(r.designation).html(),
                        $('<div>').text(r.department).html(),
                        $('<div>').text(r.kpis_logged).html(),
                        r.tasks_completed,
                        $('<div>').text(r.attendance_status).html(),
                        '<strong>' + $('<div>').text(r.kpi_score).html() + '</strong>',
                        $('<div>').text(r.manager_score).html(),
                        actionHtml
                    ]);
                });
                applyTeamEodFilters();
                teamEodDt.page(currentPage).draw('page');
                $('#team_eod_sync_status').html('<i class="fa fa-circle text-success" style="font-size:8px;"></i> Live Synced ' + (res.synced_at || ''));
            }).fail(function() {
                $('#team_eod_sync_status').html('<i class="fa fa-exclamation-triangle text-warning"></i> Sync failed');
            }).always(function() {
                $icon.removeClass('fa-spin');
                teamEodLiveLoading = false;
            });
        }

        $('#team_eod_sync_now_btn').on('click', syncTeamEodLive);

        $('a[href="#team_eod_tab"]').on('shown.bs.tab', function() {
            syncTeamEodLive();
        });

        setInterval(function() {
            if ($('#team_eod_tab').hasClass('active')) {
                syncTeamEodLive();
            }
        }, 30000);

        $('#eod_history_month_filter').on('change', function() {
            if (!myRecentEodDt) return;
            var ym = $(this).val() || '';
            if (!ym) {
                myRecentEodDt.column(0).search('').draw();
            } else {
                var parts = ym.split('-');
                var suffix = '-' + parts[1] + '-' + parts[0];
                myRecentEodDt.column(0).search(suffix, false, false).draw();
            }
        });

        var eodReportBaseUrl = "{{ route('hrm.kra-kpi.eod-report', ['user_id' => auth()->id(), 'date' => '__DATE__']) }}";
        var reportsBaseUrl = "{{ route('hrm.eod-reports.index') }}";

        $('#btn_open_particular_eod').on('click', function() {
            var d = $('#eod_particular_date').val();
            if (!d) return;
            window.open(eodReportBaseUrl.replace('__DATE__', encodeURIComponent(d)), '_blank');
        });

        $('#btn_edit_particular_eod').on('click', function() {
            var d = $('#eod_particular_date').val();
            if (!d) return;
            window.location.href = reportsBaseUrl + '?date=' + encodeURIComponent(d);
        });

        $('a[data-toggle="tab"]').on('shown.bs.tab', function() {
            $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
        });

        $(document).on('click', '.js-add-dwr-row', function() {
            var sec = $(this).data('section');
            var idx = Date.now() + Math.floor(Math.random() * 1000);
            var rowHtml = '';
            if (sec === 'bugs') {
                rowHtml = '<tr>' +
                    '<td><input type="text" name="bugs_issues[' + idx + '][ticket_id]" class="form-control input-sm" placeholder="e.g. BUG-12"></td>' +
                    '<td><input type="text" name="bugs_issues[' + idx + '][description]" class="form-control input-sm" placeholder="Describe bug or issue"></td>' +
                    '<td><input type="text" name="bugs_issues[' + idx + '][priority]" class="form-control input-sm" placeholder="High / Med / Low"></td>' +
                    '<td><input type="text" name="bugs_issues[' + idx + '][action_taken]" class="form-control input-sm" placeholder="Fix or action taken"></td>' +
                    '<td><input type="text" name="bugs_issues[' + idx + '][status]" class="form-control input-sm" placeholder="Resolved / Open"></td>' +
                    '<td class="text-center"><button type="button" class="btn btn-xs btn-danger js-del-dwr-row" title="Remove row">&times;</button></td>' +
                '</tr>';
                $('#ws_bugs_tbody').append(rowHtml);
            } else if (sec === 'meetings') {
                rowHtml = '<tr>' +
                    '<td><input type="text" name="meetings[' + idx + '][meeting]" class="form-control input-sm" placeholder="Meeting topic"></td>' +
                    '<td><input type="text" name="meetings[' + idx + '][participants]" class="form-control input-sm" placeholder="Names / Team"></td>' +
                    '<td><input type="text" name="meetings[' + idx + '][key_points]" class="form-control input-sm" placeholder="Key points discussed"></td>' +
                    '<td><input type="text" name="meetings[' + idx + '][outcome]" class="form-control input-sm" placeholder="Decision / next step"></td>' +
                    '<td class="text-center"><button type="button" class="btn btn-xs btn-danger js-del-dwr-row" title="Remove row">&times;</button></td>' +
                '</tr>';
                $('#ws_meetings_tbody').append(rowHtml);
            } else if (sec === 'blockers') {
                rowHtml = '<tr>' +
                    '<td><input type="text" name="blockers[' + idx + '][blocker]" class="form-control input-sm" placeholder="Blocker description"></td>' +
                    '<td><input type="text" name="blockers[' + idx + '][impact]" class="form-control input-sm" placeholder="High / Delay"></td>' +
                    '<td><input type="text" name="blockers[' + idx + '][required_support]" class="form-control input-sm" placeholder="Support needed"></td>' +
                    '<td><input type="text" name="blockers[' + idx + '][owner_eta]" class="form-control input-sm" placeholder="Owner / Date"></td>' +
                    '<td class="text-center"><button type="button" class="btn btn-xs btn-danger js-del-dwr-row" title="Remove row">&times;</button></td>' +
                '</tr>';
                $('#ws_blockers_tbody').append(rowHtml);
            } else if (sec === 'plan') {
                rowHtml = '<tr>' +
                    '<td><input type="text" name="plan_for_tomorrow[' + idx + '][priority]" class="form-control input-sm" placeholder="High / Med"></td>' +
                    '<td><input type="text" name="plan_for_tomorrow[' + idx + '][task_module]" class="form-control input-sm" placeholder="Next task / module"></td>' +
                    '<td><input type="text" name="plan_for_tomorrow[' + idx + '][expected_output]" class="form-control input-sm" placeholder="Expected deliverable"></td>' +
                    '<td><input type="text" name="plan_for_tomorrow[' + idx + '][estimated_time]" class="form-control input-sm" placeholder="e.g. 2 hrs"></td>' +
                    '<td class="text-center"><button type="button" class="btn btn-xs btn-danger js-del-dwr-row" title="Remove row">&times;</button></td>' +
                '</tr>';
                $('#ws_plan_tbody').append(rowHtml);
            }
        });

        $(document).on('click', '.js-del-dwr-row', function() {
            var $tbody = $(this).closest('tbody');
            if ($tbody.find('tr').length > 1) {
                $(this).closest('tr').remove();
            } else {
                $(this).closest('tr').find('input').val('');
            }
        });

        $(document).on('click', '.btn-review-eod', function() {
            var userId = $(this).data('user-id');
            var userName = $(this).data('user-name');
            var logs = $(this).data('logs') || [];
            $('#review_user_id').val(userId);
            $('#review_user_name').text(userName);

            var html = '<table class="table table-bordered table-condensed"><thead><tr><th>KPI</th><th>Work Summary</th><th>Self Score</th><th>Manager Score</th><th>Remarks</th></tr></thead><tbody>';
            logs.forEach(function(l) {
                var mgrVal = (l.manager_score !== null && l.manager_score !== undefined) ? l.manager_score : l.self_score;
                var remVal = l.manager_remarks || '';
                html += '<tr>' +
                    '<td><strong>' + $('<div>').text(l.kpi_title).html() + '</strong><br><small>Max: ' + l.weight + '</small></td>' +
                    '<td>' + $('<div>').text(l.work_summary).html() + '</td>' +
                    '<td>' + l.self_score + ' / ' + l.weight + '</td>' +
                    '<td><input type="number" step="0.01" min="0" max="' + l.weight + '" name="scores[' + l.id + ']" value="' + mgrVal + '" class="form-control input-sm"></td>' +
                    '<td><input type="text" name="remarks[' + l.id + ']" value="' + $('<div>').text(remVal).html() + '" class="form-control input-sm"></td>' +
                    '</tr>';
            });
            html += '</tbody></table>';
            $('#review_logs_container').html(html);
            $('#review_eod_modal').modal('show');
        });
    });
</script>
@endsection
