<html xmlns:o="urn:schemas-microsoft-com:office:office"
      xmlns:w="urn:schemas-microsoft-com:office:word"
      xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="ProgId" content="Word.Document">
    <meta name="Generator" content="Microsoft Word">
    <title>Employee Daily Report</title>
    <!--[if gte mso 9]>
    <xml>
        <w:WordDocument>
            <w:View>Print</w:View>
            <w:Zoom>100</w:Zoom>
        </w:WordDocument>
    </xml>
    <![endif]-->
    <style>
        @page { margin: 2cm; }
        body { font-family: Calibri, Arial, sans-serif; font-size: 11pt; color: #333; }
        .report-title { text-align: center; font-size: 16pt; font-weight: bold; margin: 0 0 12pt; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 14pt; }
        .meta-table td { width: 50%; padding: 3pt 6pt 3pt 0; vertical-align: top; border: none; }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th, .data-table td { border: 1pt solid #444; padding: 5pt 7pt; vertical-align: middle; }
        .data-table th { background: #1f4e78; color: #fff; font-weight: bold; }
        tr.heading td { background: #e8eef5; font-weight: bold; }
        .point-indent { padding-left: 14pt; }
        .status-cell { text-align: center; vertical-align: middle; }
    </style>
</head>
<body>
    <h2 class="report-title">Employee Daily Report</h2>

    <table class="meta-table">
        <tr>
            <td>
                <strong>Employee:</strong>
                @if($report->employee)
                    {{ trim($report->employee->user_full_name ?? '') ?: $report->employee->username }}
                @else
                    -
                @endif
            </td>
            <td>
                <strong>Report date:</strong>
                {{ $report->report_date ? $report->report_date->format('d-m-Y') : '-' }}
            </td>
        </tr>
        <tr>
            <td>
                <strong>Department:</strong>
                {{ $report->department_display }}
            </td>
            <td>
                <strong>Employee report:</strong>
                {{ $report->employeeReport->name ?? '-' }}
            </td>
        </tr>
        <tr>
            <td>
                <strong>Shift time:</strong>
                {{ $report->shift_time_display }}
            </td>
            <td>
                <strong>Created:</strong>
                {{ $report->created_at ? $report->created_at->format('d-m-Y h:i A') : '-' }}
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <strong>Created by:</strong>
                @if($report->createdBy)
                    {{ trim($report->createdBy->user_full_name ?? '') ?: $report->createdBy->username }}
                @else
                    -
                @endif
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 38%;">Point</th>
                <th style="width: 12%;">Status</th>
                <th style="width: 25%;">Remark</th>
                <th style="width: 25%;">Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse($report->items as $item)
                @if(($item->row_type ?? 'point') === 'heading')
                    <tr class="heading">
                        <td colspan="4">{{ $item->point_text }}</td>
                    </tr>
                @else
                    <tr>
                        <td class="point-indent">{{ $item->point_text }}</td>
                        <td class="status-cell">
                            <table cellspacing="0" cellpadding="0" align="center" style="border-collapse: collapse; margin: 0 auto;">
                                <tr>
                                    <td style="width: 13pt; height: 13pt; border: 1.25pt solid #222222; text-align: center; vertical-align: middle; font-family: Calibri, Arial, sans-serif; font-size: 11pt; font-weight: bold; line-height: 13pt; padding: 0; color: #1a7f37;">
                                        @if($item->is_checked)&#10003;@else&#160;@endif
                                    </td>
                                </tr>
                            </table>
                        </td>
                        <td>{{ $item->remark ?: '-' }}</td>
                        <td>{{ $item->action ?: '-' }}</td>
                    </tr>
                @endif
            @empty
                <tr>
                    <td colspan="4" style="text-align: center;">No checklist points recorded.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
