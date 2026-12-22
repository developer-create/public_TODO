@php
    $taskRemarksManual = ! empty($dwr['task_remarks_manual']);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Work Report — {{ $dwr['header']['employee_name'] ?? '' }} ({{ $dwr['header']['date'] ?? $date_obj->format('d-m-Y') }})</title>
    <link rel="icon" type="image/png" href="{{ asset('img/akalp-logo.png') }}">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 24px 16px 40px;
            background: #eef2f6;
            color: #111827;
            font-family: 'Segoe UI', Roboto, Arial, sans-serif;
            font-size: 13px;
            line-height: 1.45;
        }
        .toolbar {
            max-width: 1020px;
            margin: 0 auto 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        .toolbar-right {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .toolbar a, .toolbar button {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #cbd5e1;
            background: #fff;
            color: #1e293b;
        }
        .toolbar .btn-edit {
            background: #245b80;
            color: #fff;
            border-color: #245b80;
        }
        .toolbar .btn-save {
            background: #10b981;
            color: #fff;
            border-color: #10b981;
        }
        .toolbar .btn-print {
            background: linear-gradient(135deg, #f5365c 0%, #245b80 100%);
            color: #fff;
            border: none;
        }
        .alert-saved {
            max-width: 1020px;
            margin: 0 auto 12px;
            padding: 10px 14px;
            border-radius: 8px;
            background: #ecfdf5;
            border: 1px solid #6ee7b7;
            color: #065f46;
            font-weight: 600;
        }
        .sheet {
            max-width: 1020px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 28px 34px 32px;
            box-shadow: 0 8px 28px rgba(15, 23, 42, 0.08);
        }
        .report-header {
            text-align: center;
            border-bottom: 2px solid #020254;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .report-header h1 {
            margin: 0;
            font-size: 20px;
            font-weight: 800;
            letter-spacing: 0.08em;
            color: #020254;
            text-transform: uppercase;
        }
        .report-header .sub-designation {
            margin-top: 4px;
            font-size: 14px;
            font-weight: 600;
            color: #245b80;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        th, td {
            border: 1px solid #94a3b8;
            padding: 7px 9px;
            vertical-align: top;
            text-align: left;
            font-size: 12.5px;
        }
        .meta-table td.label-cell {
            background: #f1f5f9;
            font-weight: 700;
            color: #0f172a;
            width: 18%;
        }
        .meta-table td.value-cell {
            width: 32%;
        }
        .section-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 14px 0 6px;
        }
        .section-title {
            font-size: 13.5px;
            font-weight: 700;
            color: #020254;
            margin: 0;
        }
        .btn-add-row {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #93c5fd;
            border-radius: 6px;
            padding: 3px 10px;
            font-size: 11.5px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-del-row {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
            border-radius: 4px;
            padding: 2px 7px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }
        .data-table thead th {
            background: #020254;
            color: #ffffff;
            font-weight: 600;
            font-size: 12px;
        }
        .summary-box, .remarks-box {
            border: 1px solid #94a3b8;
            min-height: 44px;
            padding: 8px 10px;
            margin-bottom: 14px;
            background: #fcfdff;
            white-space: pre-line;
        }
        .empty-row td { height: 26px; }
        .divider {
            border: none;
            border-top: 1.5px solid #334155;
            margin: 20px 0 14px;
        }
        .sig-table th {
            background: #f1f5f9;
            color: #0f172a;
            text-align: center;
            font-weight: 700;
            width: 33.33%;
        }
        .sig-table td {
            text-align: center;
            height: 54px;
            vertical-align: bottom;
            padding-bottom: 8px;
        }
        .sig-name {
            font-weight: 700;
            color: #0f172a;
            display: block;
        }
        .sig-sub {
            font-size: 11px;
            color: #64748b;
        }
        .footer-note {
            margin-top: 10px;
            font-size: 11.5px;
            font-style: italic;
            color: #475569;
        }

        /* Edit mode controls */
        .edit-only { display: none; }
        body.is-editing .view-only { display: none !important; }
        body.is-editing .edit-only { display: block; }
        body.is-editing .edit-only-inline { display: inline-flex; }
        body.is-editing td.edit-only-cell,
        body.is-editing th.edit-only-cell { display: table-cell; }
        .edit-only-inline, .edit-only-cell { display: none; }

        .dwr-input, .dwr-textarea {
            width: 100%;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 5px 7px;
            font-family: inherit;
            font-size: 12.5px;
            color: #0f172a;
            background: #ffffff;
        }
        .dwr-input:focus, .dwr-textarea:focus {
            outline: none;
            border-color: #245b80;
            box-shadow: 0 0 0 2px rgba(36, 91, 128, 0.16);
        }
        .dwr-textarea { min-height: 60px; resize: vertical; }

        @media print {
            @page { size: A4 portrait; margin: 10mm; }
            body { background: #fff; padding: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .toolbar, .alert-saved, .edit-only, .edit-only-inline, .edit-only-cell { display: none !important; }
            .view-only { display: block !important; }
            .sheet { box-shadow: none; border: none; padding: 0; max-width: none; }
        }
    </style>
</head>
<body class="{{ request()->boolean('edit') ? 'is-editing' : '' }}">
    @php
        $header = $dwr['header'] ?? [];
        $detailed_tasks = $dwr['detailed_tasks'] ?? [];
        $bugs_issues = $dwr['bugs_issues'] ?? [];
        $meetings = $dwr['meetings'] ?? [];
        $blockers = $dwr['blockers'] ?? [];
        $plan_tomorrow = $dwr['plan_for_tomorrow'] ?? [];
        $signatures = $dwr['signatures'] ?? [];

        $edit_tasks = !empty($detailed_tasks) ? $detailed_tasks : [['sr_no' => 1, 'task_module' => '', 'planned_work' => '', 'task_description' => '', 'actual_work_done' => '', 'status' => '', 'time_spend' => '', 'completion_date' => $date_obj->format('d-m-Y'), 'remarks' => '']];
        $edit_bugs = !empty($bugs_issues) ? $bugs_issues : [['ticket_id' => '', 'description' => '', 'priority' => '', 'action_taken' => '', 'status' => '']];
        $edit_meetings = !empty($meetings) ? $meetings : [['meeting' => '', 'participants' => '', 'key_points' => '', 'outcome' => '']];
        $edit_blockers = !empty($blockers) ? $blockers : [['blocker' => '', 'impact' => '', 'required_support' => '', 'owner_eta' => '']];
        $edit_plan = !empty($plan_tomorrow) ? $plan_tomorrow : [
            ['priority' => '', 'task_module' => '', 'expected_output' => '', 'estimated_time' => ''],
            ['priority' => '', 'task_module' => '', 'expected_output' => '', 'estimated_time' => ''],
            ['priority' => '', 'task_module' => '', 'expected_output' => '', 'estimated_time' => ''],
        ];
    @endphp

    @if(session('dwr_saved'))
        <div class="alert-saved">{{ session('dwr_saved') }}</div>
    @endif

    <form id="dwrForm" method="POST" action="{{ route('hrm.kra-kpi.eod-report.save', ['user_id' => $target_user->id, 'date' => $date_obj->toDateString()]) }}">
        @csrf

        <div class="toolbar">
            <a href="{{ route('hrm.eod-reports.index', ['date' => $date_obj->toDateString()]) }}">← Back to Reports</a>
            <div class="toolbar-right">
                <button type="button" class="btn-edit view-only" onclick="setEditMode(true)">✎ Edit Report</button>
                <button type="submit" class="btn-save edit-only-inline">✓ Save Report</button>
                <button type="button" class="edit-only-inline" onclick="setEditMode(false)">Cancel</button>
                <button type="button" class="btn-print" onclick="printReport()">Print / Save as PDF</button>
            </div>
        </div>

        <div class="sheet">
            <div class="report-header">
                <h1>DAILY WORK REPORT</h1>
                <div class="sub-designation">{{ $header['designation'] ?? 'Employee' }}</div>
            </div>

            <table class="meta-table">
                <tr>
                    <td class="label-cell">Employee Name</td>
                    <td class="value-cell">
                        <span class="view-only">{{ $header['employee_name'] ?? '-' }}</span>
                        <input type="hidden" name="header[employee_name]" value="{{ $header['employee_name'] ?? '' }}"><span class="edit-only">{{ $header['employee_name'] ?? '-' }}</span>
                    </td>
                    <td class="label-cell">Date</td>
                    <td class="value-cell">
                        <span class="view-only">{{ $header['date'] ?? $date_obj->format('d-m-Y') }}</span>
                        <input type="hidden" name="header[date]" value="{{ $header['date'] ?? $date_obj->format('d-m-Y') }}"><span class="edit-only">{{ $header['date'] ?? $date_obj->format('d-m-Y') }}</span>
                    </td>
                </tr>
                <tr>
                    <td class="label-cell">Designation</td>
                    <td class="value-cell">
                        <span class="view-only">{{ $header['designation'] ?? '-' }}</span>
                        <input type="hidden" name="header[designation]" value="{{ $header['designation'] ?? '' }}"><span class="edit-only">{{ $header['designation'] ?? '-' }}</span>
                    </td>
                    <td class="label-cell">Project / Client</td>
                    <td class="value-cell">
                        <span class="view-only">{{ $header['project_client'] ?? '-' }}</span>
                        <input type="hidden" name="header[project_client]" value="{{ $header['project_client'] ?? '' }}"><span class="edit-only">{{ $header['project_client'] ?? '-' }}</span>
                    </td>
                </tr>
                <tr>
                    <td class="label-cell">Reporting Manager</td>
                    <td class="value-cell">
                        <span class="view-only">{{ $header['reporting_manager'] ?? '-' }}</span>
                        <input type="hidden" name="header[reporting_manager]" value="{{ $header['reporting_manager'] ?? '' }}"><span class="edit-only">{{ $header['reporting_manager'] ?? '-' }}</span>
                    </td>
                    <td class="label-cell">Work Mode</td>
                    <td class="value-cell">
                        <span class="view-only">{{ $header['work_mode'] ?? 'Office' }}</span>
                        <input type="hidden" name="header[work_mode]" value="{{ $header['work_mode'] ?? 'Office' }}"><span class="edit-only">{{ $header['work_mode'] ?? 'Office' }}</span>
                    </td>
                </tr>
            </table>

            {{-- 1. Today's Work Summary --}}
            <div class="section-head">
                <div class="section-title">1. Today's Work Summary:</div>
            </div>
            <div class="summary-box view-only">{{ $dwr['work_summary'] ?? '' }}</div>
            <div class="edit-only" style="margin-bottom:14px;">
                <textarea name="work_summary" class="dwr-textarea" placeholder="Summarize today's key work and achievements...">{{ $dwr['work_summary'] ?? '' }}</textarea>
            </div>

            {{-- 2. Detailed Task Report --}}
            <div class="section-head">
                <div class="section-title">2. Detailed Task Report</div>
                <button type="button" class="btn-add-row edit-only-inline" onclick="addRow('tasks_body', 'detailed_tasks', ['sr_no','task_module','planned_work','actual_work_done','status','time_spend','completion_date','task_description','remarks'])">+ Add Row</button>
            </div>
            <table class="data-table view-only">
                <thead>
                    <tr>
                        <th style="width:5%;">Sr. No.</th>
                        <th style="width:12%;">Project / Module</th>
                        <th style="width:14%;">Task</th>
                        <th style="width:15%;">Actual Work Done</th>
                        <th style="width:9%;">Status</th>
                        <th style="width:8%;">Time Spend</th>
                        <th style="width:10%;">Project Completion Date</th>
                        <th style="width:15%;">Task Description</th>
                        <th style="width:12%;">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($detailed_tasks as $row)
                        <tr>
                            <td>{{ $row['sr_no'] ?? $loop->iteration }}</td>
                            <td>{{ $row['task_module'] ?? '-' }}</td>
                            <td>{{ $row['planned_work'] ?? '-' }}</td>
                            <td style="white-space:pre-wrap;">{{ $row['actual_work_done'] ?? '-' }}</td>
                            <td>{{ $row['status'] ?? '-' }}</td>
                            <td>{{ $row['time_spend'] ?? '-' }}</td>
                            <td>{{ $row['completion_date'] ?? '-' }}</td>
                            <td style="white-space:pre-wrap;">{{ $row['task_description'] ?? '' }}</td>
                            <td style="white-space:pre-wrap;">{{ $row['remarks'] ?? '' }}</td>
                        </tr>
                    @empty
                        <tr class="empty-row"><td>1</td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
                    @endforelse
                </tbody>
            </table>
            <table class="data-table edit-only">
                <thead>
                    <tr>
                        <th style="width:5%;">Sr.</th>
                        <th style="width:11%;">Project / Module</th>
                        <th style="width:13%;">Task</th>
                        <th style="width:15%;">Actual Work Done</th>
                        <th style="width:9%;">Status</th>
                        <th style="width:8%;">Time Spend</th>
                        <th style="width:10%;">Completion Date</th>
                        <th style="width:14%;">Task Description</th>
                        <th style="width:11%;">Remarks</th>
                        <th style="width:4%;"></th>
                    </tr>
                </thead>
                <tbody id="tasks_body">
                    @foreach($edit_tasks as $idx => $row)
                        <tr>
                            <td>
                                <input type="hidden" name="detailed_tasks[{{ $idx }}][sr_no]" value="{{ $row['sr_no'] ?? ($idx + 1) }}">{{ $row['sr_no'] ?? ($idx + 1) }}
                                <input type="hidden" name="detailed_tasks[{{ $idx }}][project_task_id]" value="{{ $row['project_task_id'] ?? '' }}">
                                <input type="hidden" name="detailed_tasks[{{ $idx }}][kpi_log_id]" value="{{ $row['kpi_log_id'] ?? '' }}">
                                <input type="hidden" name="detailed_tasks[{{ $idx }}][source]" value="{{ $row['source'] ?? '' }}">
                            </td>
                            <td><input type="hidden" name="detailed_tasks[{{ $idx }}][task_module]" value="{{ $row['task_module'] ?? '' }}">{{ $row['task_module'] ?? '' }}</td>
                            <td><input type="hidden" name="detailed_tasks[{{ $idx }}][planned_work]" value="{{ $row['planned_work'] ?? '' }}">{{ $row['planned_work'] ?? '' }}</td>
                            <td style="white-space:pre-wrap;"><input type="hidden" name="detailed_tasks[{{ $idx }}][actual_work_done]" value="{{ $row['actual_work_done'] ?? '' }}">{{ $row['actual_work_done'] ?? '' }}</td>
                            <td><input type="hidden" name="detailed_tasks[{{ $idx }}][status]" value="{{ $row['status'] ?? '' }}">{{ $row['status'] ?? '' }}</td>
                            <td><input type="hidden" name="detailed_tasks[{{ $idx }}][time_spend]" value="{{ $row['time_spend'] ?? '' }}">{{ $row['time_spend'] ?? '' }}</td>
                            <td><input type="hidden" name="detailed_tasks[{{ $idx }}][completion_date]" value="{{ $row['completion_date'] ?? '' }}">{{ $row['completion_date'] ?? '' }}</td>
                            <td style="white-space:pre-wrap;"><input type="hidden" name="detailed_tasks[{{ $idx }}][task_description]" value="{{ $row['task_description'] ?? '' }}">{{ $row['task_description'] ?? '' }}</td>
                            <td><textarea name="detailed_tasks[{{ $idx }}][remarks]" class="dwr-input" rows="1" style="min-height:28px;resize:vertical;">{{ $row['remarks'] ?? '' }}</textarea></td>
                            <td style="text-align:center;"><button type="button" class="btn-del-row" onclick="removeRow(this)">&times;</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{-- 3. Bugs / Issues / Support Work --}}
            <div class="section-head">
                <div class="section-title">3. Bugs / Issues / Support Work</div>
                <button type="button" class="btn-add-row edit-only-inline" onclick="addRow('bugs_body', 'bugs_issues', ['ticket_id','description','priority','action_taken','status'])">+ Add Row</button>
            </div>
            <table class="data-table view-only">
                <thead>
                    <tr>
                        <th style="width:15%;">Issue / Ticket ID</th>
                        <th style="width:32%;">Issue Description</th>
                        <th style="width:12%;">Priority</th>
                        <th style="width:27%;">Action Taken</th>
                        <th style="width:14%;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bugs_issues as $b)
                        <tr>
                            <td>{{ $b['ticket_id'] ?? '' }}</td>
                            <td>{{ $b['description'] ?? '' }}</td>
                            <td>{{ $b['priority'] ?? '' }}</td>
                            <td>{{ $b['action_taken'] ?? '' }}</td>
                            <td>{{ $b['status'] ?? '' }}</td>
                        </tr>
                    @empty
                        <tr class="empty-row"><td></td><td></td><td></td><td></td><td></td></tr>
                        <tr class="empty-row"><td></td><td></td><td></td><td></td><td></td></tr>
                    @endforelse
                </tbody>
            </table>
            <table class="data-table edit-only">
                <thead>
                    <tr>
                        <th style="width:14%;">Issue / Ticket ID</th>
                        <th style="width:30%;">Issue Description</th>
                        <th style="width:12%;">Priority</th>
                        <th style="width:26%;">Action Taken</th>
                        <th style="width:13%;">Status</th>
                        <th style="width:5%;"></th>
                    </tr>
                </thead>
                <tbody id="bugs_body">
                    @foreach($edit_bugs as $idx => $b)
                        <tr>
                            <td><input type="text" name="bugs_issues[{{ $idx }}][ticket_id]" class="dwr-input" value="{{ $b['ticket_id'] ?? '' }}"></td>
                            <td><input type="text" name="bugs_issues[{{ $idx }}][description]" class="dwr-input" value="{{ $b['description'] ?? '' }}"></td>
                            <td><input type="text" name="bugs_issues[{{ $idx }}][priority]" class="dwr-input" value="{{ $b['priority'] ?? '' }}" placeholder="High / Medium"></td>
                            <td><input type="text" name="bugs_issues[{{ $idx }}][action_taken]" class="dwr-input" value="{{ $b['action_taken'] ?? '' }}"></td>
                            <td><input type="text" name="bugs_issues[{{ $idx }}][status]" class="dwr-input" value="{{ $b['status'] ?? '' }}" placeholder="Resolved"></td>
                            <td style="text-align:center;"><button type="button" class="btn-del-row" onclick="removeRow(this)">&times;</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{-- 4. Meetings / Discussions --}}
            <div class="section-head">
                <div class="section-title">4. Meetings / Discussions</div>
                <button type="button" class="btn-add-row edit-only-inline" onclick="addRow('meetings_body', 'meetings', ['meeting','participants','key_points','outcome'])">+ Add Row</button>
            </div>
            <table class="data-table view-only">
                <thead>
                    <tr>
                        <th style="width:22%;">Meeting / Discussion</th>
                        <th style="width:22%;">Participants</th>
                        <th style="width:28%;">Key Points</th>
                        <th style="width:28%;">Outcome / Next Step</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($meetings as $m)
                        <tr>
                            <td>{{ $m['meeting'] ?? '' }}</td>
                            <td>{{ $m['participants'] ?? '' }}</td>
                            <td>{{ $m['key_points'] ?? '' }}</td>
                            <td>{{ $m['outcome'] ?? '' }}</td>
                        </tr>
                    @empty
                        <tr class="empty-row"><td></td><td></td><td></td><td></td></tr>
                        <tr class="empty-row"><td></td><td></td><td></td><td></td></tr>
                        <tr class="empty-row"><td></td><td></td><td></td><td></td></tr>
                    @endforelse
                </tbody>
            </table>
            <table class="data-table edit-only">
                <thead>
                    <tr>
                        <th style="width:21%;">Meeting / Discussion</th>
                        <th style="width:21%;">Participants</th>
                        <th style="width:27%;">Key Points</th>
                        <th style="width:26%;">Outcome / Next Step</th>
                        <th style="width:5%;"></th>
                    </tr>
                </thead>
                <tbody id="meetings_body">
                    @foreach($edit_meetings as $idx => $m)
                        <tr>
                            <td><input type="text" name="meetings[{{ $idx }}][meeting]" class="dwr-input" value="{{ $m['meeting'] ?? '' }}"></td>
                            <td><input type="text" name="meetings[{{ $idx }}][participants]" class="dwr-input" value="{{ $m['participants'] ?? '' }}"></td>
                            <td><input type="text" name="meetings[{{ $idx }}][key_points]" class="dwr-input" value="{{ $m['key_points'] ?? '' }}"></td>
                            <td><input type="text" name="meetings[{{ $idx }}][outcome]" class="dwr-input" value="{{ $m['outcome'] ?? '' }}"></td>
                            <td style="text-align:center;"><button type="button" class="btn-del-row" onclick="removeRow(this)">&times;</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{-- 5. Blockers / Dependencies --}}
            <div class="section-head">
                <div class="section-title">5. Blockers / Dependencies</div>
                <button type="button" class="btn-add-row edit-only-inline" onclick="addRow('blockers_body', 'blockers', ['blocker','impact','required_support','owner_eta'])">+ Add Row</button>
            </div>
            <table class="data-table view-only">
                <thead>
                    <tr>
                        <th style="width:26%;">Blocker / Dependency</th>
                        <th style="width:22%;">Impact</th>
                        <th style="width:28%;">Required Support</th>
                        <th style="width:24%;">Owner / ETA</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($blockers as $bl)
                        <tr>
                            <td>{{ $bl['blocker'] ?? '' }}</td>
                            <td>{{ $bl['impact'] ?? '' }}</td>
                            <td>{{ $bl['required_support'] ?? '' }}</td>
                            <td>{{ $bl['owner_eta'] ?? '' }}</td>
                        </tr>
                    @empty
                        <tr class="empty-row"><td></td><td></td><td></td><td></td></tr>
                        <tr class="empty-row"><td></td><td></td><td></td><td></td></tr>
                        <tr class="empty-row"><td></td><td></td><td></td><td></td></tr>
                    @endforelse
                </tbody>
            </table>
            <table class="data-table edit-only">
                <thead>
                    <tr>
                        <th style="width:25%;">Blocker / Dependency</th>
                        <th style="width:21%;">Impact</th>
                        <th style="width:27%;">Required Support</th>
                        <th style="width:22%;">Owner / ETA</th>
                        <th style="width:5%;"></th>
                    </tr>
                </thead>
                <tbody id="blockers_body">
                    @foreach($edit_blockers as $idx => $bl)
                        <tr>
                            <td><input type="text" name="blockers[{{ $idx }}][blocker]" class="dwr-input" value="{{ $bl['blocker'] ?? '' }}"></td>
                            <td><input type="text" name="blockers[{{ $idx }}][impact]" class="dwr-input" value="{{ $bl['impact'] ?? '' }}"></td>
                            <td><input type="text" name="blockers[{{ $idx }}][required_support]" class="dwr-input" value="{{ $bl['required_support'] ?? '' }}"></td>
                            <td><input type="text" name="blockers[{{ $idx }}][owner_eta]" class="dwr-input" value="{{ $bl['owner_eta'] ?? '' }}"></td>
                            <td style="text-align:center;"><button type="button" class="btn-del-row" onclick="removeRow(this)">&times;</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{-- 6. Plan for Tomorrow --}}
            <div class="section-head">
                <div class="section-title">6. Plan for Tomorrow</div>
                <button type="button" class="btn-add-row edit-only-inline" onclick="addRow('plan_body', 'plan_for_tomorrow', ['priority','task_module','expected_output','estimated_time'])">+ Add Row</button>
            </div>
            <table class="data-table view-only">
                <thead>
                    <tr>
                        <th style="width:14%;">Priority</th>
                        <th style="width:30%;">Task / Module</th>
                        <th style="width:40%;">Expected Output</th>
                        <th style="width:16%;">Estimated Time</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($plan_tomorrow as $pt)
                        <tr>
                            <td>{{ $pt['priority'] ?? '' }}</td>
                            <td>{{ $pt['task_module'] ?? '' }}</td>
                            <td>{{ $pt['expected_output'] ?? '' }}</td>
                            <td>{{ $pt['estimated_time'] ?? '' }}</td>
                        </tr>
                    @empty
                        <tr class="empty-row"><td></td><td></td><td></td><td></td></tr>
                        <tr class="empty-row"><td></td><td></td><td></td><td></td></tr>
                        <tr class="empty-row"><td></td><td></td><td></td><td></td></tr>
                    @endforelse
                </tbody>
            </table>
            <table class="data-table edit-only">
                <thead>
                    <tr>
                        <th style="width:14%;">Priority</th>
                        <th style="width:28%;">Task / Module</th>
                        <th style="width:38%;">Expected Output</th>
                        <th style="width:15%;">Estimated Time</th>
                        <th style="width:5%;"></th>
                    </tr>
                </thead>
                <tbody id="plan_body">
                    @foreach($edit_plan as $idx => $pt)
                        <tr>
                            <td><input type="text" name="plan_for_tomorrow[{{ $idx }}][priority]" class="dwr-input" value="{{ $pt['priority'] ?? '' }}" placeholder="High"></td>
                            <td><input type="text" name="plan_for_tomorrow[{{ $idx }}][task_module]" class="dwr-input" value="{{ $pt['task_module'] ?? '' }}"></td>
                            <td><input type="text" name="plan_for_tomorrow[{{ $idx }}][expected_output]" class="dwr-input" value="{{ $pt['expected_output'] ?? '' }}"></td>
                            <td><input type="text" name="plan_for_tomorrow[{{ $idx }}][estimated_time]" class="dwr-input" value="{{ $pt['estimated_time'] ?? '' }}" placeholder="4 hrs"></td>
                            <td style="text-align:center;"><button type="button" class="btn-del-row" onclick="removeRow(this)">&times;</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{-- 7. Remarks --}}
            <div class="section-head">
                <div class="section-title">7. Remarks</div>
            </div>
            <div class="remarks-box view-only">{{ $dwr['remarks'] ?? '' }}</div>
            <div class="edit-only" style="margin-bottom:14px;">
                <textarea name="remarks" class="dwr-textarea" placeholder="Add any additional remarks or notes for your reporting manager...">{{ $dwr['remarks'] ?? '' }}</textarea>
            </div>

            <hr class="divider">

            <table class="sig-table">
                <thead>
                    <tr>
                        <th>Prepared By</th>
                        <th>Reviewed By</th>
                        <th>Approved By</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="view-only">
                                <span class="sig-name">{{ $signatures['prepared_by'] ?? ($header['employee_name'] ?? '') }}</span>
                                <span class="sig-sub">Signature / Name</span>
                            </div>
                            <input type="text" name="signatures[prepared_by]" class="dwr-input edit-only" value="{{ $signatures['prepared_by'] ?? ($header['employee_name'] ?? '') }}" placeholder="Prepared By">
                        </td>
                        <td>
                            <div class="view-only">
                                <span class="sig-name">{{ $signatures['reviewed_by'] ?? ($header['reporting_manager'] ?? '') }}</span>
                                <span class="sig-sub">Signature / Name</span>
                            </div>
                            <input type="text" name="signatures[reviewed_by]" class="dwr-input edit-only" value="{{ $signatures['reviewed_by'] ?? ($header['reporting_manager'] ?? '') }}" placeholder="Reviewed By">
                        </td>
                        <td>
                            <div class="view-only">
                                <span class="sig-name">{{ $signatures['approved_by'] ?? ($header['reporting_manager'] ?? '') }}</span>
                                <span class="sig-sub">Signature / Name</span>
                            </div>
                            <input type="text" name="signatures[approved_by]" class="dwr-input edit-only" value="{{ $signatures['approved_by'] ?? ($header['reporting_manager'] ?? '') }}" placeholder="Approved By">
                        </td>
                    </tr>
                </tbody>
            </table>

            <div class="footer-note">
                Note: Update this report daily and submit it to the reporting manager before end of day.
            </div>
        </div>
    </form>

    <script>
        function setEditMode(editing) {
            document.body.classList.toggle('is-editing', !!editing);
        }

        function printReport() {
            var wasEditing = document.body.classList.contains('is-editing');
            if (wasEditing) {
                document.body.classList.remove('is-editing');
            }
            window.print();
            if (wasEditing) {
                document.body.classList.add('is-editing');
            }
        }

        function addRow(tbodyId, prefix, cols) {
            var tbody = document.getElementById(tbodyId);
            if (!tbody) return;
            var idx = tbody.querySelectorAll('tr').length;
            var tr = document.createElement('tr');
            cols.forEach(function (col) {
                var td = document.createElement('td');
                var input = document.createElement('input');
                input.type = 'text';
                input.className = 'dwr-input';
                input.name = prefix + '[' + idx + '][' + col + ']';
                if (col === 'sr_no') {
                    input.value = idx + 1;
                }
                td.appendChild(input);
                if (prefix === 'detailed_tasks' && col === 'sr_no') {
                    var srcInput = document.createElement('input');
                    srcInput.type = 'hidden';
                    srcInput.name = prefix + '[' + idx + '][source]';
                    srcInput.value = 'manual';
                    td.appendChild(srcInput);
                }
                tr.appendChild(td);
            });
            var tdDel = document.createElement('td');
            tdDel.style.textAlign = 'center';
            tdDel.innerHTML = '<button type="button" class="btn-del-row" onclick="removeRow(this)">&times;</button>';
            tr.appendChild(tdDel);
            tbody.appendChild(tr);
        }

        function removeRow(btn) {
            var tr = btn.closest('tr');
            var tbody = tr ? tr.parentNode : null;
            if (!tbody) return;
            if (tbody.querySelectorAll('tr').length > 1) {
                tbody.removeChild(tr);
            } else {
                tr.querySelectorAll('input').forEach(function (inp) { inp.value = ''; });
            }
        }
    </script>
</body>
</html>
