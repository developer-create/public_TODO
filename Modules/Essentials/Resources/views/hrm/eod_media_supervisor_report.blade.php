@php
    $header = $dwr['header'] ?? [];
    $detailed_tasks = $dwr['detailed_tasks'] ?? [];
    $taskRemarksManual = ! empty($dwr['task_remarks_manual']);
    $edit_tasks = !empty($detailed_tasks) ? $detailed_tasks : [
        ['sr_no' => 1, 'task_module' => '', 'planned_work' => '', 'task_description' => '', 'actual_work_done' => '', 'status' => '', 'time_spend' => '', 'completion_date' => '', 'remarks' => '']
    ];

    $defaultTargets = [
        ['sr_no' => 1,  'work_type' => 'News Research',                   'daily_target' => '20',       'time_line' => '', 'completed' => '', 'pending' => '', 'quality_remarks' => ''],
        ['sr_no' => 2,  'work_type' => 'News Selection & Prioritization', 'daily_target' => '10',       'time_line' => '', 'completed' => '', 'pending' => '', 'quality_remarks' => ''],
        ['sr_no' => 3,  'work_type' => 'News Verification',               'daily_target' => '10',       'time_line' => '', 'completed' => '', 'pending' => '', 'quality_remarks' => ''],
        ['sr_no' => 4,  'work_type' => 'Content Brief / Script Preparation', 'daily_target' => '8',     'time_line' => '', 'completed' => '', 'pending' => '', 'quality_remarks' => ''],
        ['sr_no' => 5,  'work_type' => 'Long Video Planning',             'daily_target' => '3',        'time_line' => '', 'completed' => '', 'pending' => '', 'quality_remarks' => ''],
        ['sr_no' => 6,  'work_type' => 'Short Content Planning',          'daily_target' => '5',        'time_line' => '', 'completed' => '', 'pending' => '', 'quality_remarks' => ''],
        ['sr_no' => 7,  'work_type' => 'Thumbnail Brief & Approval',      'daily_target' => '8',        'time_line' => '', 'completed' => '', 'pending' => '', 'quality_remarks' => ''],
        ['sr_no' => 8,  'work_type' => 'Video Title & Description SEO',   'daily_target' => '8',        'time_line' => '', 'completed' => '', 'pending' => '', 'quality_remarks' => ''],
        ['sr_no' => 9,  'work_type' => 'Final Video Quality Check',       'daily_target' => '8',        'time_line' => '', 'completed' => '', 'pending' => '', 'quality_remarks' => ''],
        ['sr_no' => 10, 'work_type' => 'Video Publishing / Scheduling',   'daily_target' => '8',        'time_line' => '', 'completed' => '', 'pending' => '', 'quality_remarks' => ''],
        ['sr_no' => 11, 'work_type' => 'Competitor Channel Analysis',     'daily_target' => '5',        'time_line' => '', 'completed' => '', 'pending' => '', 'quality_remarks' => ''],
        ['sr_no' => 12, 'work_type' => 'Analytics Monitoring',            'daily_target' => '2',        'time_line' => '', 'completed' => '', 'pending' => '', 'quality_remarks' => ''],
        ['sr_no' => 13, 'work_type' => 'Breaking News Monitoring',        'daily_target' => 'Full Day', 'time_line' => '', 'completed' => '', 'pending' => '', 'quality_remarks' => ''],
        ['sr_no' => 14, 'work_type' => 'End-of-Day Report',               'daily_target' => '1',        'time_line' => '', 'completed' => '', 'pending' => '', 'quality_remarks' => ''],
        ['sr_no' => 15, 'work_type' => 'Long News Videos',                'daily_target' => '3',        'time_line' => '', 'completed' => '', 'pending' => '', 'quality_remarks' => ''],
        ['sr_no' => 16, 'work_type' => 'YouTube Shorts',                  'daily_target' => '5',        'time_line' => '', 'completed' => '', 'pending' => '', 'quality_remarks' => ''],
        ['sr_no' => 17, 'work_type' => 'Breaking News Videos',            'daily_target' => '2',        'time_line' => '', 'completed' => '', 'pending' => '', 'quality_remarks' => ''],
        ['sr_no' => 18, 'work_type' => 'Live Coverage',                   'daily_target' => '1',        'time_line' => '', 'completed' => '', 'pending' => '', 'quality_remarks' => ''],
        ['sr_no' => 19, 'work_type' => 'Community Posts',                 'daily_target' => '2',        'time_line' => '', 'completed' => '', 'pending' => '', 'quality_remarks' => ''],
        ['sr_no' => 20, 'work_type' => 'Old Video Optimization',          'daily_target' => '3',        'time_line' => '', 'completed' => '', 'pending' => '', 'quality_remarks' => ''],
    ];
    $mediaTargets = !empty($dwr['media_targets']) ? $dwr['media_targets'] : $defaultTargets;

    $workSummaryFields = [
        'total_targeted_outputs'       => 'Total Targeted Outputs:',
        'total_completed_outputs'      => 'Total Completed Outputs:',
        'total_pending_outputs'        => 'Total Pending Outputs:',
        'total_long_short_video'       => 'How Much Total Long Video & Short Video',
        'video_seo_quality_check'      => 'Video SEO And Quality Check',
        'best_video'                   => 'Best Video',
        'major_content_news_covered'   => 'Major Content / News Covered:',
        'major_achievement'            => 'Major Achievement:',
        'major_issue_delay'            => 'Major Issue / Delay:',
        'reason_for_pending_work'      => 'Reason for Pending Work:',
        'support_required'             => 'Support Required:',
        'priority_next_working_day'    => 'Priority for Next Working Day:',
    ];
    $mediaWorkSummary = $dwr['media_work_summary'] ?? [];

    $mgmtSummaryFields = [
        'major_achievement'            => 'Major Achievement:',
        'major_video_project_completed'=> 'Major Video / Project Completed:',
        'major_issue_challenge'        => 'Major Issue / Challenge:',
        'revision_feedback_received'   => 'Revision / Feedback Received:',
        'support_required'             => 'Support Required:',
        'pending_videos'               => 'Pending Videos:',
        'tomorrows_priority'           => "Tomorrow's Priority:",
    ];
    $mediaMgmtSummary = $dwr['media_management_summary'] ?? [];

    $logoPath = public_path('img/Akalp-Png-2-e1774258833177.webp');
    $logoUrl = file_exists($logoPath) ? asset('img/Akalp-Png-2-e1774258833177.webp') : asset('img/akalp-logo.png');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>DAILY WORK REPORT – Media Supervisor — {{ $header['employee_name'] ?? 'Employee' }} ({{ $header['date'] ?? $date_obj->format('d-m-Y') }})</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 20px; background: #e2e8f0; font-family: Arial, Helvetica, sans-serif; color: #1e293b; font-size: 13px; }
        .dwr-toolbar { max-width: 960px; margin: 0 auto 14px auto; display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; }
        .dwr-btn { border: none; padding: 9px 16px; border-radius: 6px; font-weight: 700; cursor: pointer; font-size: 13px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
        .btn-back { background: #334155; color: #fff; }
        .btn-edit { background: #2563eb; color: #fff; }
        .btn-save { background: #16a34a; color: #fff; display: none; }
        .btn-cancel { background: #64748b; color: #fff; display: none; }
        .btn-print { background: #0f172a; color: #fff; }
        .dwr-sheet { max-width: 960px; margin: 0 auto; background: #fff; box-shadow: 0 10px 30px rgba(15,23,42,0.14); position: relative; overflow: hidden; }
        .watermark { position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); opacity: 0.08; pointer-events: none; z-index: 0; width: 420px; }
        .letterhead { padding: 18px 30px 10px 30px; display: flex; justify-content: space-between; align-items: center; border-bottom: 3px solid #60a5fa; position: relative; z-index: 1; }
        .letterhead img { height: 64px; object-fit: contain; }
        .letterhead-contact { text-align: right; font-size: 13px; line-height: 1.65; color: #1e293b; }
        .dwr-body { padding: 18px 30px 26px 30px; position: relative; z-index: 1; }
        .report-title { text-align: center; font-size: 20px; font-weight: 800; color: #1d3557; margin: 4px 0 2px 0; }
        .report-sub { text-align: center; font-size: 13px; font-style: italic; color: #475569; margin-bottom: 14px; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .meta-table td { border: 1px solid #94a3b8; padding: 7px 10px; font-size: 13px; }
        .meta-label { background: #f3e8f0; font-weight: 700; width: 18%; color: #1e293b; }
        .meta-val { width: 32%; background: #fff; }
        .section-head { display: flex; justify-content: space-between; align-items: center; margin: 16px 0 6px 0; border-bottom: 2px solid #1d3557; padding-bottom: 4px; }
        .section-title { font-size: 15px; font-weight: 800; color: #1d3557; text-transform: uppercase; }
        .btn-add-row { background: #0ea5e9; color: #fff; border: none; border-radius: 4px; padding: 4px 10px; font-size: 11px; font-weight: 700; cursor: pointer; }
        .btn-del-row { background: #ef4444; color: #fff; border: none; border-radius: 4px; padding: 3px 8px; font-size: 12px; cursor: pointer; }
        .data-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .data-table th { background: #1d3557; color: #fff; padding: 7px 8px; font-size: 12px; text-align: center; border: 1px solid #1d3557; }
        .data-table td { border: 1px solid #94a3b8; padding: 6px 8px; font-size: 12px; vertical-align: middle; }
        .kv-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .kv-table td { border: 1px solid #94a3b8; padding: 7px 10px; font-size: 12.5px; }
        .kv-label { width: 38%; background: #f3e8f0; font-weight: 700; color: #1e293b; }
        .dwr-input { width: 100%; border: 1px solid #cbd5e1; border-radius: 4px; padding: 5px 7px; font-size: 12px; font-family: inherit; }
        .dwr-footer { background: #9d174d; color: #fff; text-align: center; padding: 10px 16px; font-size: 12.5px; font-weight: 700; position: relative; z-index: 1; }
        .edit-only, .edit-only-inline { display: none; }
        body.is-editing .view-only { display: none; }
        body.is-editing .edit-only { display: table; }
        body.is-editing .edit-only-inline { display: inline-flex; }
        body.is-editing .btn-edit { display: none; }
        body.is-editing .btn-save, body.is-editing .btn-cancel { display: inline-flex; }
        @media print {
            body { background: #fff; padding: 0; }
            .dwr-toolbar { display: none !important; }
            .dwr-sheet { box-shadow: none; max-width: 100%; }
            .edit-only, .edit-only-inline { display: none !important; }
            .view-only { display: table !important; }
        }
    </style>
</head>
<body>
    <div class="dwr-toolbar">
        <a href="{{ url('/hrm/eod-reports') }}" class="dwr-btn btn-back">&larr; Back to EOD Reports</a>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <button type="button" class="dwr-btn btn-edit" onclick="toggleEdit(true)">Edit Report</button>
            <button type="button" class="dwr-btn btn-save" onclick="saveReport()">Save Report</button>
            <button type="button" class="dwr-btn btn-cancel" onclick="toggleEdit(false)">Cancel</button>
            <button type="button" class="dwr-btn btn-print" onclick="window.print()">Print / Save PDF</button>
        </div>
    </div>

    <div class="dwr-sheet">
        <img src="{{ $logoUrl }}" alt="Watermark" class="watermark">

        <div class="letterhead">
            <div><img src="{{ $logoUrl }}" alt="AKALP"></div>
            <div class="letterhead-contact">
                <div>&#127760; akalptechnomediasolutions.com</div>
                <div>&#9993; akalptechnomediasolutions@gmail.com</div>
                <div>&#128222; +91 8085504485, +91 98260684113</div>
            </div>
        </div>

        <form id="dwr_form">
            <div class="dwr-body">
                <div class="report-title">DAILY WORK REPORT &ndash; Media Supervisor</div>
                <div class="report-sub">Akalp Techno Media Solutions LLP</div>

                <table class="meta-table view-only">
                    <tr>
                        <td class="meta-label">Employee Name</td>
                        <td class="meta-val"><strong>{{ $header['employee_name'] ?? '' }}</strong></td>
                        <td class="meta-label">Date</td>
                        <td class="meta-val">{{ $header['date'] ?? $date_obj->format('d-m-Y') }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Designation</td>
                        <td class="meta-val"><strong>{{ $header['designation'] ?? 'Media Supervisor' }}</strong></td>
                        <td class="meta-label">Reporting Manager</td>
                        <td class="meta-val">{{ $header['reporting_manager'] ?? '' }}</td>
                    </tr>
                </table>

                <table class="meta-table edit-only">
                    <tr>
                        <td class="meta-label">Employee Name</td>
                        <td class="meta-val"><input type="hidden" name="header[employee_name]" value="{{ $header['employee_name'] ?? '' }}">{{ $header['employee_name'] ?? '' }}</td>
                        <td class="meta-label">Date</td>
                        <td class="meta-val"><input type="hidden" name="header[date]" value="{{ $header['date'] ?? $date_obj->format('d-m-Y') }}">{{ $header['date'] ?? $date_obj->format('d-m-Y') }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Designation</td>
                        <td class="meta-val"><input type="hidden" name="header[designation]" value="{{ $header['designation'] ?? 'Media Supervisor' }}">{{ $header['designation'] ?? 'Media Supervisor' }}</td>
                        <td class="meta-label">Reporting Manager</td>
                        <td class="meta-val"><input type="hidden" name="header[reporting_manager]" value="{{ $header['reporting_manager'] ?? '' }}">{{ $header['reporting_manager'] ?? '' }}</td>
                    </tr>
                </table>

                {{-- 1. DAILY TASK UPDATE (Auto-populated from Tasks) --}}
                <div class="section-head">
                    <div class="section-title">DAILY TASK UPDATE</div>
                    <button type="button" class="btn-add-row edit-only-inline" onclick="addTaskRow()">+ Add Row</button>
                </div>
                <table class="data-table view-only">
                    <thead>
                        <tr>
                            <th style="width:5%;">S. No.</th>
                            <th style="width:12%;">Project</th>
                            <th style="width:15%;">Task</th>
                            <th style="width:16%;">Actual Work Done</th>
                            <th style="width:15%;">Task Description</th>
                            <th style="width:13%;">Remarks</th>
                            <th style="width:8%;">Status</th>
                            <th style="width:8%;">Time Tracked</th>
                            <th style="width:8%;">Due Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($detailed_tasks as $row)
                            <tr>
                                <td style="text-align:center;">{{ $row['sr_no'] ?? $loop->iteration }}</td>
                                <td>{{ $row['task_module'] ?? '-' }}</td>
                                <td>{{ $row['planned_work'] ?? ($row['actual_work_done'] ?? '-') }}</td>
                                <td style="white-space:pre-wrap;">{{ $row['actual_work_done'] ?? '-' }}</td>
                                <td style="white-space:pre-wrap;">{{ $row['task_description'] ?? '' }}</td>
                                <td style="white-space:pre-wrap;">{{ $row['remarks'] ?? '' }}</td>
                                <td style="text-align:center;">{{ $row['status'] ?? '-' }}</td>
                                <td style="text-align:center;">{{ $row['time_spend'] ?? '-' }}</td>
                                <td style="text-align:center;">{{ $row['completion_date'] ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td>&nbsp;</td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
                        @endforelse
                    </tbody>
                </table>
                <table class="data-table edit-only">
                    <thead>
                        <tr>
                            <th style="width:5%;">S. No.</th>
                            <th style="width:11%;">Project</th>
                            <th style="width:14%;">Task</th>
                            <th style="width:15%;">Actual Work Done</th>
                            <th style="width:15%;">Task Description</th>
                            <th style="width:12%;">Remarks</th>
                            <th style="width:8%;">Status</th>
                            <th style="width:8%;">Time Tracked</th>
                            <th style="width:8%;">Due Date</th>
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
                                <td style="white-space:pre-wrap;"><input type="hidden" name="detailed_tasks[{{ $idx }}][actual_work_done]" value="{{ $row['actual_work_done'] ?? ($row['planned_work'] ?? '') }}">{{ $row['actual_work_done'] ?? ($row['planned_work'] ?? '') }}</td>
                                <td style="white-space:pre-wrap;"><input type="hidden" name="detailed_tasks[{{ $idx }}][task_description]" value="{{ $row['task_description'] ?? '' }}">{{ $row['task_description'] ?? '' }}</td>
                                <td><textarea name="detailed_tasks[{{ $idx }}][remarks]" class="dwr-input" rows="1" style="min-height:26px;resize:vertical;">{{ $row['remarks'] ?? '' }}</textarea></td>
                                <td><input type="hidden" name="detailed_tasks[{{ $idx }}][status]" value="{{ $row['status'] ?? '' }}">{{ $row['status'] ?? '' }}</td>
                                <td><input type="hidden" name="detailed_tasks[{{ $idx }}][time_spend]" value="{{ $row['time_spend'] ?? '' }}">{{ $row['time_spend'] ?? '' }}</td>
                                <td><input type="hidden" name="detailed_tasks[{{ $idx }}][completion_date]" value="{{ $row['completion_date'] ?? '' }}">{{ $row['completion_date'] ?? '' }}</td>
                                <td style="text-align:center;"><button type="button" class="btn-del-row" onclick="this.closest('tr').remove()">&times;</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                {{-- 2. DAILY TARGET VS. ACHIEVEMENT --}}
                <div class="section-head">
                    <div class="section-title">DAILY TARGET VS. ACHIEVEMENT</div>
                </div>
                <table class="data-table view-only">
                    <thead>
                        <tr>
                            <th style="width:6%;">S. No.</th>
                            <th style="width:28%;">Work / Content Type</th>
                            <th style="width:12%;">Time Line</th>
                            <th style="width:11%;">Daily Target</th>
                            <th style="width:11%;">Completed</th>
                            <th style="width:11%;">Pending</th>
                            <th style="width:21%;">Quality / Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($mediaTargets as $idx => $t)
                            <tr>
                                <td style="text-align:center;">{{ $t['sr_no'] ?? ($idx + 1) }}</td>
                                <td>{{ $t['work_type'] ?? '' }}</td>
                                <td style="text-align:center;">{{ $t['time_line'] ?? '' }}</td>
                                <td style="text-align:center;"><strong>{{ $t['daily_target'] ?? '' }}</strong></td>
                                <td style="text-align:center;">{{ $t['completed'] ?? '' }}</td>
                                <td style="text-align:center;">{{ $t['pending'] ?? '' }}</td>
                                <td>{{ $t['quality_remarks'] ?? '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <table class="data-table edit-only">
                    <thead>
                        <tr>
                            <th style="width:6%;">S. No.</th>
                            <th style="width:28%;">Work / Content Type</th>
                            <th style="width:12%;">Time Line</th>
                            <th style="width:11%;">Daily Target</th>
                            <th style="width:11%;">Completed</th>
                            <th style="width:11%;">Pending</th>
                            <th style="width:21%;">Quality / Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($mediaTargets as $idx => $t)
                            <tr>
                                <td style="text-align:center;">
                                    {{ $t['sr_no'] ?? ($idx + 1) }}
                                    <input type="hidden" name="media_targets[{{ $idx }}][sr_no]" value="{{ $t['sr_no'] ?? ($idx + 1) }}">
                                </td>
                                <td>
                                    {{ $t['work_type'] ?? '' }}
                                    <input type="hidden" name="media_targets[{{ $idx }}][work_type]" value="{{ $t['work_type'] ?? '' }}">
                                </td>
                                <td><input type="text" name="media_targets[{{ $idx }}][time_line]" class="dwr-input" value="{{ $t['time_line'] ?? '' }}"></td>
                                <td style="text-align:center;">
                                    <strong>{{ $t['daily_target'] ?? '' }}</strong>
                                    <input type="hidden" name="media_targets[{{ $idx }}][daily_target]" value="{{ $t['daily_target'] ?? '' }}">
                                </td>
                                <td><input type="text" name="media_targets[{{ $idx }}][completed]" class="dwr-input" value="{{ $t['completed'] ?? '' }}"></td>
                                <td><input type="text" name="media_targets[{{ $idx }}][pending]" class="dwr-input" value="{{ $t['pending'] ?? '' }}"></td>
                                <td><input type="text" name="media_targets[{{ $idx }}][quality_remarks]" class="dwr-input" value="{{ $t['quality_remarks'] ?? '' }}"></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                {{-- 3. DAILY WORK SUMMARY --}}
                <div class="section-head">
                    <div class="section-title">DAILY WORK SUMMARY</div>
                </div>
                <table class="kv-table view-only">
                    @foreach($workSummaryFields as $key => $label)
                        <tr>
                            <td class="kv-label">{{ $label }}</td>
                            <td>{{ $mediaWorkSummary[$key] ?? '' }}</td>
                        </tr>
                    @endforeach
                </table>
                <table class="kv-table edit-only">
                    @foreach($workSummaryFields as $key => $label)
                        <tr>
                            <td class="kv-label">{{ $label }}</td>
                            <td><input type="text" name="media_work_summary[{{ $key }}]" class="dwr-input" value="{{ $mediaWorkSummary[$key] ?? '' }}"></td>
                        </tr>
                    @endforeach
                </table>

                {{-- 4. DAILY MANAGEMENT SUMMARY --}}
                <div class="section-head">
                    <div class="section-title">DAILY MANAGEMENT SUMMARY</div>
                </div>
                <table class="kv-table view-only">
                    @foreach($mgmtSummaryFields as $key => $label)
                        <tr>
                            <td class="kv-label">{{ $label }}</td>
                            <td>{{ $mediaMgmtSummary[$key] ?? '' }}</td>
                        </tr>
                    @endforeach
                </table>
                <table class="kv-table edit-only">
                    @foreach($mgmtSummaryFields as $key => $label)
                        <tr>
                            <td class="kv-label">{{ $label }}</td>
                            <td><input type="text" name="media_management_summary[{{ $key }}]" class="dwr-input" value="{{ $mediaMgmtSummary[$key] ?? '' }}"></td>
                        </tr>
                    @endforeach
                </table>
            </div>
        </form>

        <div class="dwr-footer">
            3rd Floor, Platinum Plaza, B5-6, above Sagar Gaire, Bhopal, Madhya Pradesh 462001
        </div>
    </div>

    <script>
        function toggleEdit(enable) {
            document.body.classList.toggle('is-editing', !!enable);
        }

        function addTaskRow() {
            var tbody = document.getElementById('tasks_body');
            var idx = tbody.querySelectorAll('tr').length;
            var tr = document.createElement('tr');
            tr.innerHTML =
                '<td><input type="text" name="detailed_tasks[' + idx + '][sr_no]" class="dwr-input" value="' + (idx + 1) + '"><input type="hidden" name="detailed_tasks[' + idx + '][source]" value="manual"></td>' +
                '<td><input type="text" name="detailed_tasks[' + idx + '][task_module]" class="dwr-input"></td>' +
                '<td><input type="text" name="detailed_tasks[' + idx + '][planned_work]" class="dwr-input"></td>' +
                '<td><input type="text" name="detailed_tasks[' + idx + '][actual_work_done]" class="dwr-input"></td>' +
                '<td><input type="text" name="detailed_tasks[' + idx + '][task_description]" class="dwr-input"></td>' +
                '<td><input type="text" name="detailed_tasks[' + idx + '][remarks]" class="dwr-input"></td>' +
                '<td><input type="text" name="detailed_tasks[' + idx + '][status]" class="dwr-input"></td>' +
                '<td><input type="text" name="detailed_tasks[' + idx + '][time_spend]" class="dwr-input"></td>' +
                '<td><input type="text" name="detailed_tasks[' + idx + '][completion_date]" class="dwr-input"></td>' +
                '<td style="text-align:center;"><button type="button" class="btn-del-row" onclick="this.closest(\'tr\').remove()">&times;</button></td>';
            tbody.appendChild(tr);
        }

        function saveReport() {
            var form = document.getElementById('dwr_form');
            var formData = new FormData(form);
            fetch("{{ url('/hrm/kra-kpi-workspace/eod-report/' . $target_user->id . '/' . $date_obj->toDateString()) }}", {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (res && res.success) {
                    window.location.reload();
                } else {
                    alert((res && res.msg) ? res.msg : 'Failed to save report.');
                }
            })
            .catch(function() {
                alert('Error saving report.');
            });
        }
    </script>
</body>
</html>
