<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Employee Daily Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #333; }
        .report-title {
            text-align: center;
            margin: 0 0 14px;
            font-size: 18px;
            font-weight: bold;
        }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .meta-table td {
            width: 50%;
            padding: 4px 8px 4px 0;
            vertical-align: top;
            border: none;
        }
        .data-table { width: 100%; border-collapse: collapse; margin-top: 4px; }
        .data-table th, .data-table td { border: 1px solid #444; padding: 6px 8px; vertical-align: top; }
        .data-table th { background: #1f4e78; color: #fff; }
        tr.heading td { background: #e8eef5; font-weight: bold; }
        .point-indent { padding-left: 16px; }
        .text-center { text-align: center; }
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
                            <table cellpadding="0" cellspacing="0" align="center" style="border-collapse: collapse; margin: 0 auto;">
                                <tr>
                                    <td style="border: 1.2px solid #222; width: 12px; height: 12px; min-width: 12px; max-width: 12px; text-align: center; vertical-align: middle; font-size: 9pt; font-weight: bold; line-height: 10pt; padding: 0; color: #1a7f37;">
                                        @if($item->is_checked)&#10003;@endif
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
                    <td colspan="4" class="text-center">No checklist points recorded.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
