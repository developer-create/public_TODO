@php
    $header = $dwr['header'] ?? [];
    $saved = $dwr['named_report'] ?? [];
    $savedTables = $saved['tables'] ?? [];
    $savedSummaries = $saved['summaries'] ?? [];
    $sections = $namedProfile['tables'] ?? [];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $namedProfile['title'] }} — {{ $header['employee_name'] ?? $namedEmployeeName }}</title>
    <style>
        *{box-sizing:border-box}body{margin:0;padding:24px 16px 40px;background:#eef2f6;color:#111827;font:13px 'Segoe UI',Arial,sans-serif;line-height:1.4}.toolbar{max-width:1020px;margin:0 auto 14px;display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap}.toolbar a,.toolbar button{padding:9px 14px;border:1px solid #cbd5e1;border-radius:7px;background:#fff;color:#1e293b;font-weight:700;text-decoration:none;cursor:pointer}.toolbar .save{background:#10b981;color:#fff;border-color:#10b981;display:none}.editing .toolbar .save{display:inline-block}.toolbar .print{background:#245b80;color:#fff;border-color:#245b80}.sheet{max-width:1020px;margin:auto;padding:28px 34px 32px;background:#fff;border:1px solid #cbd5e1;box-shadow:0 8px 28px #0f172a12}.heading{text-align:center;color:#020254;border-bottom:2px solid #020254;padding-bottom:10px;margin-bottom:14px}.heading h1{font-size:20px;margin:0;letter-spacing:.05em}.heading small{display:block;margin-top:4px;color:#245b80;font-size:14px;font-weight:700}.meta,table{width:100%;border-collapse:collapse;margin:0 0 14px}td,th{border:1px solid #94a3b8;padding:6px 8px;text-align:left;vertical-align:top;font-size:12px}.meta th{width:17%;background:#e8f1f8}.meta td{width:33%}.section-title{margin:14px 0 6px;color:#020254;font-size:14px;font-weight:700}.data thead th{background:#020254;color:#fff}.data tbody tr:nth-child(even){background:#f8fafc}.edit{width:100%;min-height:25px;padding:3px 4px;border:1px solid transparent;background:transparent;color:inherit;font:inherit;resize:vertical}.editing .edit{border-color:#cbd5e1;border-radius:3px;background:#fff}.view-value{white-space:pre-wrap;min-height:18px}.editing .view-value{display:none}.edit{display:none}.editing .edit{display:block}.summary-row{display:grid;grid-template-columns:34% 66%;border:1px solid #94a3b8;min-height:36px}.summary-row+.summary-row{border-top:0}.summary-label{padding:8px;background:#e8f1f8;font-weight:700}.summary-value{padding:4px 8px}.footer{margin-top:24px;padding:8px;background:#fce7f3;text-align:center;color:#475569;font-size:11px}.status{max-width:1020px;margin:0 auto 10px;padding:10px 14px;background:#ecfdf5;border:1px solid #6ee7b7;color:#065f46;font-weight:700}@media print{@page{size:A4 portrait;margin:10mm}body{padding:0;background:#fff}.toolbar,.status{display:none}.sheet{max-width:none;padding:0;border:0;box-shadow:none}.edit{display:none!important}.view-value{display:block!important}}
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
        <div class="heading"><h1>{{ $namedProfile['title'] }}</h1><small>{{ $namedProfile['designation'] ?? ($header['designation'] ?? 'Employee') }}</small></div>
        <table class="meta"><tbody>
            <tr><th>Employee Name</th><td><input class="edit" name="header[employee_name]" value="{{ $header['employee_name'] ?? $namedEmployeeName }}"><div class="view-value">{{ $header['employee_name'] ?? $namedEmployeeName }}</div></td><th>Date</th><td><input class="edit" name="header[date]" value="{{ $header['date'] ?? $date_obj->format('d-m-Y') }}"><div class="view-value">{{ $header['date'] ?? $date_obj->format('d-m-Y') }}</div></td></tr>
            <tr><th>Designation</th><td><input class="edit" name="header[designation]" value="{{ $header['designation'] ?? ($namedProfile['designation'] ?? 'Employee') }}"><div class="view-value">{{ $header['designation'] ?? ($namedProfile['designation'] ?? 'Employee') }}</div></td><th>Project / Client</th><td><input class="edit" name="header[project_client]" value="{{ $header['project_client'] ?? 'General / Internal' }}"><div class="view-value">{{ $header['project_client'] ?? 'General / Internal' }}</div></td></tr>
            <tr><th>Reporting Manager</th><td><input class="edit" name="header[reporting_manager]" value="{{ $header['reporting_manager'] ?? '' }}"><div class="view-value">{{ $header['reporting_manager'] ?? '-' }}</div></td><th>Work Mode</th><td><input class="edit" name="header[work_mode]" value="{{ $header['work_mode'] ?? 'Akalp Techno Media Solutions' }}"><div class="view-value">{{ $header['work_mode'] ?? 'Akalp Techno Media Solutions' }}</div></td></tr>
        </tbody></table>

        @foreach($sections as $table)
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
                @php $value = $savedSummaries[$section['key']][$field] ?? ''; @endphp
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
