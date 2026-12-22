@php
    $header = $dwr['header'] ?? [];
    $saved = $dwr['named_report'] ?? [];
    $savedTables = $saved['tables'] ?? [];
    $savedSummaries = $saved['summaries'] ?? [];
    $sections = $namedProfile['tables'] ?? [];
    $taskRemarksManual = ! empty($dwr['task_remarks_manual']);
    $autoTasks = array_values(array_filter((array) ($dwr['detailed_tasks'] ?? []), static function ($task) {
        return is_array($task) && (trim((string) ($task['planned_work'] ?? '')) !== '' || trim((string) ($task['actual_work_done'] ?? '')) !== '');
    }));
    $autoTaskSectionKeys = ['ido_tasks', 'developer_tasks'];
    $taskInputFields = [
        'sr_no' => 'sr_no', 'project' => 'task_module', 'project_name' => 'task_module',
        'task' => 'planned_work', 'task_name' => 'planned_work', 'planned' => 'planned_work',
        'task_description' => 'task_description',
        'actual' => 'actual_work_done', 'actual_work_done' => 'actual_work_done',
        'planned_work' => 'planned_work', 'status' => 'status', 'remark' => 'remarks', 'remarks' => 'remarks',
        'time_spend' => 'time_spend', 'time_spent' => 'time_spend', 'completion_date' => 'completion_date',
    ];
    $hasAutoTaskSection = collect($sections)->contains(static function ($section) use ($autoTaskSectionKeys) {
        return in_array(($section['key'] ?? ''), $autoTaskSectionKeys, true);
    });
    $metaFields = $namedProfile['meta_fields'] ?? [
        ['Employee Name', 'employee_name', $namedEmployeeName],
        ['Date', 'date', $date_obj->format('d-m-Y')],
        ['Designation', 'designation', $namedProfile['designation'] ?? 'Employee'],
        ['Reporting Manager', 'reporting_manager', $namedProfile['manager_default'] ?? ''],
    ];
    $metaValues = [];
    foreach ($metaFields as $metaField) {
        [$metaLabel, $metaKey, $metaDefault] = $metaField;
        $metaValue = ($metaKey === 'employee_name' && isset($namedProfile['employee_default']))
            ? $namedProfile['employee_default']
            : ($header[$metaKey] ?? ($metaKey === 'employee_name' ? $namedEmployeeName : $metaDefault));
        if ($metaKey === 'date' && empty($metaValue)) $metaValue = $date_obj->format('d-m-Y');
        if ($metaKey === 'reporting_manager' && empty($metaValue)) $metaValue = $namedProfile['manager_default'] ?? $metaDefault;
        $metaValues[] = ['label'=>$metaLabel, 'key'=>$metaKey, 'value'=>$metaValue];
    }
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $namedProfile['title'] }} — {{ $header['employee_name'] ?? $namedEmployeeName }}</title>
    <style>
        *{box-sizing:border-box}body{margin:0;padding:24px 16px 40px;background:#eef2f6;color:#111827;font:13px 'Segoe UI',Arial,sans-serif;line-height:1.4}.toolbar{max-width:1020px;margin:0 auto 14px;display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap}.toolbar a,.toolbar button{padding:9px 14px;border:1px solid #cbd5e1;border-radius:7px;background:#fff;color:#1e293b;font-weight:700;text-decoration:none;cursor:pointer}.toolbar .save{background:#10b981;color:#fff;border-color:#10b981;display:none}.editing .toolbar .save{display:inline-block}.toolbar .print{background:#245b80;color:#fff;border-color:#245b80}.sheet{max-width:1020px;margin:auto;padding:28px 34px 32px;background:#fff;border:1px solid #cbd5e1;box-shadow:0 8px 28px #0f172a12}.heading{text-align:center;color:#020254;border-bottom:2px solid #020254;padding-bottom:10px;margin-bottom:14px}.heading h1{font-size:20px;margin:0;letter-spacing:.05em}.heading small{display:block;margin-top:4px;color:#245b80;font-size:14px;font-weight:700}.meta,table{width:100%;border-collapse:collapse;margin:0 0 14px}td,th{border:1px solid #94a3b8;padding:6px 8px;text-align:left;vertical-align:top;font-size:12px}.meta th{width:17%;background:#e8f1f8}.meta td{width:33%}.meta.field-value th{width:35%;background:#e8f1f8}.meta.field-value td{width:65%}.section-title{margin:14px 0 6px;color:#020254;font-size:14px;font-weight:700}.data thead th{background:#020254;color:#fff}.data tbody tr:nth-child(even){background:#f8fafc}.edit{width:100%;min-height:25px;padding:3px 4px;border:1px solid transparent;background:transparent;color:inherit;font:inherit;resize:vertical}.editing .edit{border-color:#cbd5e1;border-radius:3px;background:#fff}.view-value{white-space:pre-wrap;min-height:18px}.locked-task-value{white-space:pre-wrap;min-height:18px}.editing .view-value{display:none}.edit{display:none}.editing .edit{display:block}.summary-row{display:grid;grid-template-columns:34% 66%;border:1px solid #94a3b8;min-height:36px}.summary-row+.summary-row{border-top:0}.summary-label{padding:8px;background:#e8f1f8;font-weight:700}.summary-value{padding:4px 8px}.footer{margin-top:24px;padding:8px;background:#fce7f3;text-align:center;color:#475569;font-size:11px}.status{max-width:1020px;margin:0 auto 10px;padding:10px 14px;background:#ecfdf5;border:1px solid #6ee7b7;color:#065f46}@media print{@page{size:A4 portrait;margin:10mm}body{padding:0;background:#fff}.toolbar,.status{display:none}.sheet{max-width:none;padding:0;border:0;box-shadow:none}.edit{display:none!important}.view-value,.locked-task-value{display:block!important}}
    </style>
</head>
<body>
@if(session('dwr_saved'))<div class="status">{{ session('dwr_saved') }}</div>@endif
<form method="POST" action="{{ route('hrm.kra-kpi.eod-report.save', ['user_id'=>$target_user->id,'date'=>$date_obj->toDateString()]) }}">
    @csrf
    <div class="toolbar">
        <a href="{{ route('hrm.eod-reports.index',['date'=>$date_obj->toDateString()]) }}">← Back to Reports</a>
        <div><button type="button" onclick="document.body.classList.add('editing')">✎ Edit Report</button> <button class="save" type="submit">✓ Save Report</button> <button class="print" type="button" onclick="window.print()">Print / Save as PDF</button></div>
    </div>
    <main class="sheet">
        @php
            $headingSubtitle = $namedProfile['subtitle'] ?? ($namedProfile['company'] ?? 'Akalp Techno Media Solutions LLP');
        @endphp
        <div class="heading"><h1>{{ $namedProfile['title'] }}</h1>@if($headingSubtitle !== '')<small>{{ $headingSubtitle }}</small>@endif</div>
        <table class="meta {{ ($namedProfile['meta_layout'] ?? '') === 'field_value' ? 'field-value' : '' }}"><tbody>
            @if(($namedProfile['meta_layout'] ?? '') === 'field_value')
                <tr><th>Field</th><th>Details</th></tr>
                @foreach($metaValues as $meta)
                    <tr><th>{{ $meta['label'] }}</th><td><input type="hidden" name="header[{{ $meta['key'] }}]" value="{{ $meta['value'] }}"><div class="locked-task-value">{{ $meta['value'] !== '' ? $meta['value'] : '-' }}</div></td></tr>
                @endforeach
            @else
                @foreach(array_chunk($metaValues, 2) as $metaRow)
                    <tr>@foreach($metaRow as $meta)
                        <th>{{ $meta['label'] }}</th><td><input type="hidden" name="header[{{ $meta['key'] }}]" value="{{ $meta['value'] }}"><div class="locked-task-value">{{ $meta['value'] !== '' ? $meta['value'] : '-' }}</div></td>
                    @endforeach</tr>
                @endforeach
            @endif
        </tbody></table>

        @if(!$hasAutoTaskSection)
            <div class="section-title">UPDATE FROM I-DO (Auto Fetch)</div>
            <table class="data"><thead><tr><th>S. No.</th><th>Project / Module</th><th>Task / Work</th><th>Actual Work Done</th><th>Status</th><th>Task Description</th><th>Remark</th></tr></thead><tbody>
                @forelse($autoTasks as $i => $task)
                    <tr>
                        <td>
                            <input type="hidden" name="detailed_tasks[{{ $i }}][sr_no]" value="{{ $i + 1 }}">
                            <input type="hidden" name="detailed_tasks[{{ $i }}][project_task_id]" value="{{ $task['project_task_id'] ?? '' }}">
                            <input type="hidden" name="detailed_tasks[{{ $i }}][kpi_log_id]" value="{{ $task['kpi_log_id'] ?? '' }}">
                            <input type="hidden" name="detailed_tasks[{{ $i }}][source]" value="{{ $task['source'] ?? '' }}">
                            <div class="locked-task-value">{{ $i + 1 }}</div>
                        </td>
                        <td><input type="hidden" name="detailed_tasks[{{ $i }}][task_module]" value="{{ $task['task_module'] ?? '' }}"><div class="locked-task-value">{{ $task['task_module'] ?? '' }}</div></td>
                        <td><input type="hidden" name="detailed_tasks[{{ $i }}][planned_work]" value="{{ $task['planned_work'] ?? $task['task_module'] ?? '' }}"><div class="locked-task-value">{{ $task['planned_work'] ?? $task['task_module'] ?? '' }}</div></td>
                        <td><input type="hidden" name="detailed_tasks[{{ $i }}][actual_work_done]" value="{{ $task['actual_work_done'] ?? '' }}"><div class="locked-task-value">{{ $task['actual_work_done'] ?? '' }}</div></td>
                        <td><input type="hidden" name="detailed_tasks[{{ $i }}][status]" value="{{ $task['status'] ?? '' }}"><div class="locked-task-value">{{ $task['status'] ?? '' }}</div></td>
                        <td><input type="hidden" name="detailed_tasks[{{ $i }}][task_description]" value="{{ $task['task_description'] ?? '' }}"><div class="locked-task-value">{{ $task['task_description'] ?? '' }}</div></td>
                        @php $remarkValue = (string) ($task['remarks'] ?? ''); @endphp
                        <td><textarea class="edit" name="detailed_tasks[{{ $i }}][remarks]">{{ $remarkValue }}</textarea><div class="view-value">{{ $remarkValue }}</div></td>
                    </tr>
                @empty
                    <tr><td colspan="7">No tasks recorded for this date.</td></tr>
                @endforelse
            </tbody></table>
        @endif

        @foreach($sections as $table)
            @if(in_array(($table['key'] ?? ''), $autoTaskSectionKeys, true))
                <div class="section-title">{{ $table['title'] }}</div>
                <table class="data"><thead><tr>@foreach($table['columns'] as $label)<th>{{ $label }}</th>@endforeach</tr></thead><tbody>
                    @if(count($autoTasks) > 0)
                    @foreach($autoTasks as $i => $task)
                        <tr>@foreach($table['columns'] as $field => $label)
                            @php
                                $taskValues = [
                                    'sr_no' => $i + 1,
                                    'project' => $task['task_module'] ?? '',
                                    'project_name' => $task['task_module'] ?? '',
                                    'task' => $task['planned_work'] ?? $task['task_module'] ?? '',
                                    'task_name' => $task['planned_work'] ?? '',
                                    'planned' => $task['planned_work'] ?? '',
                                    'task_description' => (string) ($task['task_description'] ?? ''),
                                    'actual' => $task['actual_work_done'] ?? '',
                                    'status' => $task['status'] ?? '',
                                    'remark' => (string) ($task['remarks'] ?? ''),
                                    'remarks' => (string) ($task['remarks'] ?? ''),
                                    'actual_work_done' => $task['actual_work_done'] ?? '',
                                    'planned_work' => $task['planned_work'] ?? '',
                                    'time_spend' => $task['time_spend'] ?? '',
                                    'time_spent' => $task['time_spend'] ?? '',
                                    'completion_date' => $task['completion_date'] ?? '',
                                ];
                                $value = $taskValues[$field] ?? '';
                            @endphp
                            @if(in_array($field, ['remark', 'remarks'], true))
                                <td><textarea class="edit" name="detailed_tasks[{{ $i }}][{{ $taskInputFields[$field] ?? $field }}]">{{ $value }}</textarea><div class="view-value">{{ $value !== '' ? $value : ' ' }}</div></td>
                            @else
                                <td>@if($loop->first)<input type="hidden" name="detailed_tasks[{{ $i }}][project_task_id]" value="{{ $task['project_task_id'] ?? '' }}"><input type="hidden" name="detailed_tasks[{{ $i }}][kpi_log_id]" value="{{ $task['kpi_log_id'] ?? '' }}"><input type="hidden" name="detailed_tasks[{{ $i }}][source]" value="{{ $task['source'] ?? '' }}">@endif<input type="hidden" name="detailed_tasks[{{ $i }}][{{ $taskInputFields[$field] ?? $field }}]" value="{{ $value }}"><div class="locked-task-value">{{ $value !== '' ? $value : ' ' }}</div></td>
                            @endif
                        @endforeach</tr>
                    @endforeach
                    @else
                        <tr><td colspan="{{ count($table['columns']) }}">No tasks recorded for this date.</td></tr>
                    @endif
                </tbody></table>
                @continue
            @endif
            @php $rows = $savedTables[$table['key']] ?? $table['rows']; @endphp
            <div class="section-title">{{ $table['title'] }}</div>
            <table class="data"><thead><tr>@foreach($table['columns'] as $label)<th>{{ $label }}</th>@endforeach</tr></thead><tbody>
                @foreach($rows as $i => $row)
                    <tr>@foreach($table['columns'] as $field => $label)
                        @php $value = $row[$field] ?? ''; @endphp
                        <td><input class="edit" name="named_report[tables][{{ $table['key'] }}][{{ $i }}][{{ $field }}]" value="{{ $value }}"><div class="view-value">{{ $value !== '' ? $value : ' ' }}</div></td>
                    @endforeach</tr>
                @endforeach
            </tbody></table>
        @endforeach

        @foreach(($namedProfile['summaries'] ?? []) as $section)
            <div class="section-title">{{ $section['title'] }}</div>
            @foreach($section['fields'] as $field => $label)
                @php $value = $savedSummaries[$section['key']][$field] ?? ($section['defaults'][$field] ?? ''); @endphp
                <div class="summary-row"><div class="summary-label">{{ $label }}</div><div class="summary-value"><textarea class="edit" name="named_report[summaries][{{ $section['key'] }}][{{ $field }}]">{{ $value }}</textarea><div class="view-value">{{ $value !== '' ? $value : ' ' }}</div></div></div>
            @endforeach
        @endforeach
        <div class="section-title">Employee Signature &nbsp;&nbsp;&nbsp; Reporting Manager &nbsp;&nbsp;&nbsp; Date</div>
        <div class="section-title">Operation's Remark -</div>
        <div class="footer">Hall No. 1, 2nd Floor (Northan Block) G.T.B. COMPLEX, Near New Market, Bhopal Madhya Pradesh. 462003</div>
    </main>
</form>
</body>
</html>
