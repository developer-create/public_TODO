@php
    $header = $dwr['header'] ?? [];
    $fallbackEmployeeName = ($header['employee_name'] ?? '') !== ''
        ? $header['employee_name']
        : (($namedEmployeeName ?? '') !== '' ? $namedEmployeeName : 'Princy Gupta');
    $summary = $dwr['recruitment_summary'] ?? [];
    $candidateRows = $dwr['candidate_interviews'] ?? [];
    $tomorrowRows = $dwr['tomorrow_interviews'] ?? [];
    $otherTasks = $dwr['other_tasks'] ?? [];
    $taskRemarksManual = ! empty($dwr['task_remarks_manual']);
    $baseRows = static function ($rows, $defaults) {
        return !empty($rows) ? $rows : $defaults;
    };
    $candidateRows = $baseRows($candidateRows, array_fill(0, 8, []));
    $tomorrowRows = $baseRows($tomorrowRows, [[]]);
    $otherTasks = $baseRows($otherTasks, array_fill(0, 17, []));
    $metrics = [
        'open_positions' => 'Total Open Positions',
        'applicants_received' => 'Total Applicants Received',
        'screened' => 'Applicants Screened / Reviewed',
        'shortlisted' => 'Shortlisted',
        'scheduled_tomorrow' => 'Interview Scheduled for Tomorrow',
        'interviews_today' => 'Interviews Conducted Today',
        'rejected' => 'Rejected',
        'selected_offered' => 'Selected / Offered',
        'on_hold' => 'On Hold / Awaiting Feedback',
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daily Recruitment Report — {{ $fallbackEmployeeName }}</title>
    <style>
        * { box-sizing:border-box; }
        body { margin:0; padding:22px 12px 36px; background:#eef2f6; color:#101827; font:13px Arial, sans-serif; }
        .toolbar { max-width:1020px; margin:0 auto 12px; display:flex; justify-content:space-between; gap:8px; }
        .toolbar a,.toolbar button { border:1px solid #cbd5e1; border-radius:6px; padding:9px 14px; background:#fff; color:#16304d; text-decoration:none; font-weight:700; cursor:pointer; }
        .toolbar .save { color:#fff; background:#10b981; border-color:#10b981; }
        .toolbar .print { color:#fff; background:#245b80; border-color:#245b80; }
        .sheet { max-width:1020px; margin:auto; background:white; border:1px solid #cbd5e1; padding:26px 32px 32px; box-shadow:0 8px 28px #0f172a12; }
        h1 { margin:0 0 12px; color:#020254; font-size:20px; text-align:center; letter-spacing:.06em; }
        h2 { margin:14px 0 5px; color:#020254; font-size:14px; }
        p { margin:4px 0 8px; }
        table { width:100%; border-collapse:collapse; margin:0 0 12px; }
        th,td { border:1px solid #94a3b8; padding:6px 8px; text-align:left; vertical-align:top; font-size:12px; }
        th { color:#fff; background:#245b80; }
        .meta th { width:17%; color:#101827; background:#dceaf4; }
        .meta td { width:33%; }
        .editable { width:100%; min-height:27px; border:0; padding:2px; background:transparent; font:inherit; color:inherit; resize:vertical; }
        body:not(.editing) .editable { pointer-events:none; }
        body:not(.editing) .edit-only { display:none; }
        .edit-only { display:none; }
        body.editing .edit-only { display:inline-block; }
        body.editing .save { display:inline-block; }
        .summary td:first-child { width:68%; font-weight:700; background:#e8f1f8; }
        .line { min-height:22px; }
        .footer { margin-top:22px; padding:8px; background:#fce7f3; text-align:center; color:#475569; font-size:11px; }
        @media print { @page { size:A4 portrait; margin:12mm; } body { padding:0; background:#fff; } .toolbar,.edit-only { display:none!important; } .sheet { border:0; box-shadow:none; padding:0; } }
    </style>
</head>
<body>
<form id="recruitmentReport" method="POST" action="{{ route('hrm.kra-kpi.eod-report.save', ['user_id' => $target_user->id, 'date' => $date_obj->toDateString()]) }}">
    @csrf
    <div class="toolbar">
        <a href="{{ route('hrm.eod-reports.index', ['date' => $date_obj->toDateString()]) }}">← Back to Reports</a>
        <div>
            <button type="button" onclick="document.body.classList.add('editing')">✎ Edit Report</button>
            <button class="save edit-only" type="submit">✓ Save Report</button>
            <button class="print" type="button" onclick="window.print()">Print / Save as PDF</button>
        </div>
    </div>
    <main class="sheet">
        <h1>DAILY RECRUITMENT REPORT</h1>
        <table class="meta">
            <tr><th>Report Date</th><td>{{ $header['date'] ?? $date_obj->format('d-m-Y') }}<input type="hidden" name="header[date]" value="{{ $header['date'] ?? $date_obj->format('d-m-Y') }}"></td><th>Filled By</th><td>{{ $fallbackEmployeeName }}<input type="hidden" name="header[employee_name]" value="{{ $fallbackEmployeeName }}"></td></tr>
            <tr><th>Hiring Manager</th><td>{{ $header['reporting_manager'] ?? 'Masiha Mustafa' }}<input type="hidden" name="header[reporting_manager]" value="{{ $header['reporting_manager'] ?? 'Masiha Mustafa' }}"></td><th>Designation</th><td>{{ $header['designation'] ?? 'HR Executive' }}<input type="hidden" name="header[designation]" value="{{ $header['designation'] ?? 'HR Executive' }}"></td></tr>
        </table>

        <h2>UPDATE FROM I-DO (Auto Fetch)</h2>
        <table><thead><tr><th>S. No.</th><th>Project</th><th>Task</th><th>Actual Work Done</th><th>Status</th><th>Task Description</th><th>Remark</th></tr></thead><tbody>
            @forelse(($dwr['detailed_tasks'] ?? []) as $i => $row)
            <tr>
                <td>
                    {{ $i + 1 }}
                    <input type="hidden" name="detailed_tasks[{{ $i }}][sr_no]" value="{{ $i + 1 }}">
                    <input type="hidden" name="detailed_tasks[{{ $i }}][project_task_id]" value="{{ $row['project_task_id'] ?? '' }}">
                    <input type="hidden" name="detailed_tasks[{{ $i }}][kpi_log_id]" value="{{ $row['kpi_log_id'] ?? '' }}">
                    <input type="hidden" name="detailed_tasks[{{ $i }}][source]" value="{{ $row['source'] ?? '' }}">
                </td>
                <td>{{ $row['task_module'] ?? '' }}<input type="hidden" name="detailed_tasks[{{ $i }}][task_module]" value="{{ $row['task_module'] ?? '' }}"></td>
                <td>{{ $row['planned_work'] ?? '' }}<input type="hidden" name="detailed_tasks[{{ $i }}][planned_work]" value="{{ $row['planned_work'] ?? '' }}"></td>
                <td><div style="white-space:pre-wrap;">{{ $row['actual_work_done'] ?? '' }}</div><input type="hidden" name="detailed_tasks[{{ $i }}][actual_work_done]" value="{{ $row['actual_work_done'] ?? '' }}"></td>
                <td>{{ $row['status'] ?? '' }}<input type="hidden" name="detailed_tasks[{{ $i }}][status]" value="{{ $row['status'] ?? '' }}"></td>
                <td><div style="white-space:pre-wrap;">{{ $row['task_description'] ?? '' }}</div><input type="hidden" name="detailed_tasks[{{ $i }}][task_description]" value="{{ $row['task_description'] ?? '' }}"></td>
                <td><textarea class="editable" name="detailed_tasks[{{ $i }}][remarks]">{{ $row['remarks'] ?? '' }}</textarea></td>
            </tr>
            @empty
            <tr><td colspan="7">No tasks recorded for this date.</td></tr>
            @endforelse
        </tbody></table>

        <h2>1. DAILY RECRUITMENT SUMMARY</h2>
        <table class="summary"><thead><tr><th>Metric</th><th>Today's Count</th></tr></thead><tbody>
            @foreach($metrics as $key => $label)
            <tr><td>{{ $label }}</td><td><input class="editable" name="recruitment_summary[{{ $key }}]" value="{{ $summary[$key] ?? '' }}"></td></tr>
            @endforeach
        </tbody></table>

        <h2>2. CANDIDATE / INTERVIEW DETAILS</h2><p>Record candidates who are shortlisted, scheduled for interview, selected, on hold, or rejected.</p>
        <table><thead><tr><th>S. No.</th><th>Project Name</th><th>Designation</th><th>Candidate Name</th><th>Interview Date &amp; Time</th><th>Remarks / Next Action</th></tr></thead><tbody>
            @foreach($candidateRows as $i => $row)
            <tr><td>{{ $i === 0 ? 1 : ($i + 2) }}</td><td><input class="editable" name="candidate_interviews[{{ $i }}][project]" value="{{ $row['project'] ?? '' }}"></td><td><input class="editable" name="candidate_interviews[{{ $i }}][designation]" value="{{ $row['designation'] ?? '' }}"></td><td><input class="editable" name="candidate_interviews[{{ $i }}][candidate_name]" value="{{ $row['candidate_name'] ?? '' }}"></td><td><input class="editable" name="candidate_interviews[{{ $i }}][interview_at]" value="{{ $row['interview_at'] ?? '' }}"></td><td><input class="editable" name="candidate_interviews[{{ $i }}][next_action]" value="{{ $row['next_action'] ?? '' }}"></td></tr>
            @endforeach
        </tbody></table>

        <h2>3. INTERVIEWS SCHEDULED FOR NEXT DAY</h2>
        <table><thead><tr><th>S. No.</th><th>Project Name</th><th>Designation</th><th>Candidate Name</th><th>Interview Date &amp; Time</th><th>Remarks / Next Action</th></tr></thead><tbody>
            @foreach($tomorrowRows as $i => $row)
            <tr><td>{{ $i + 1 }}</td><td><input class="editable" name="tomorrow_interviews[{{ $i }}][project]" value="{{ $row['project'] ?? '' }}"></td><td><input class="editable" name="tomorrow_interviews[{{ $i }}][designation]" value="{{ $row['designation'] ?? '' }}"></td><td><input class="editable" name="tomorrow_interviews[{{ $i }}][candidate_name]" value="{{ $row['candidate_name'] ?? '' }}"></td><td><input class="editable" name="tomorrow_interviews[{{ $i }}][interview_at]" value="{{ $row['interview_at'] ?? '' }}"></td><td><input class="editable" name="tomorrow_interviews[{{ $i }}][next_action]" value="{{ $row['next_action'] ?? '' }}"></td></tr>
            @endforeach
        </tbody></table>

        <h2>4. Other Task</h2>
        <table><thead><tr><th>#</th><th>Task</th><th>Team / Project</th><th>Status</th><th>Remarks</th></tr></thead><tbody>
            @foreach($otherTasks as $i => $row)
            <tr><td>{{ $i + 1 }}</td><td><input class="editable" name="other_tasks[{{ $i }}][task]" value="{{ $row['task'] ?? '' }}"></td><td><input class="editable" name="other_tasks[{{ $i }}][project]" value="{{ $row['project'] ?? '' }}"></td><td><input class="editable" name="other_tasks[{{ $i }}][status]" value="{{ $row['status'] ?? '' }}"></td><td><input class="editable" name="other_tasks[{{ $i }}][remarks]" value="{{ $row['remarks'] ?? '' }}"></td></tr>
            @endforeach
        </tbody></table>
        <table class="summary"><tbody>
            <tr><td>Pending Follow-ups / Candidate Feedback</td><td><textarea class="editable" name="remarks">{{ $dwr['remarks'] ?? '' }}</textarea></td></tr>
            <tr><td>Priority for Tomorrow</td><td><textarea class="editable" name="plan_for_tomorrow[0][task_module]">{{ $dwr['plan_for_tomorrow'][0]['task_module'] ?? '' }}</textarea></td></tr>
            <tr><td>Any Special Remark</td><td><textarea class="editable" name="blockers[0][blocker]">{{ $dwr['blockers'][0]['blocker'] ?? '' }}</textarea></td></tr>
        </tbody></table>
        <strong>Operation's Remark -</strong>
        <div class="footer">Hall No. 1, 2nd Floor (Northan Block) G.T.B. COMPLEX, Near New Market, Bhopal Madhya Pradesh. 462003</div>
    </main>
</form>
</body>
</html>
