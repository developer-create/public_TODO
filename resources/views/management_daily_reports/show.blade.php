@extends('layouts.app')
@section('title', 'View Management Daily Report')

@php
    $tasksCompleted = $report->tasks_completed ?? [];
    $ongoingTasks = $report->ongoing_tasks ?? [];
    $pendingTasks = $report->pending_tasks ?? [];
    $departmentUpdates = $report->department_updates ?? [];
    $issuesRisks = $report->issues_risks ?? [];
    $managementSupport = $report->management_support_required ?? [];
    $tomorrowPlan = $report->tomorrow_plan ?? [];
@endphp

@section('content')
<section class="content-header">
    <h1>Management Daily Report</h1>
</section>

<section class="content">
    <style>
        .mdr-page-title {
            background: #1f4e78;
            color: #fff;
            padding: 10px 14px;
            margin-bottom: 12px;
            border: 1px solid #163a59;
            text-align: center;
        }
        .mdr-page-title-main {
            font-weight: 700;
            font-size: 18px;
            line-height: 1.2;
            color: #fff !important;
        }
        .mdr-page-title-sub {
            font-weight: 700;
            font-size: 16px;
            line-height: 1.2;
            color: #fff !important;
        }
        .mdr-fixed-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
        }
        .mdr-fixed-table th,
        .mdr-fixed-table td {
            white-space: normal;
            word-break: break-word;
            vertical-align: top;
            min-height: 44px;
            font-size: 12px;
            font-weight: 600;
            border: 1px solid #3f3f3f !important;
            padding: 6px 8px !important;
        }
        .mdr-fixed-table th {
            background: #d9e2f3;
            color: #12324d;
            font-weight: 700;
        }
        .mdr-section-title {
            background: #e9eff8;
            color: #1f4e78;
            border-left: 4px solid #1f4e78;
            padding: 6px 10px;
            margin-top: 14px;
            margin-bottom: 8px;
            font-size: 16px;
            font-weight: 700;
        }
        .mdr-actions {
            margin-top: 20px;
            text-align: right;
        }
        @media print {
            @page { size: A4; margin: 10mm; }
            .mdr-page-title {
                background: #1f4e78 !important;
                color: #fff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
                border: 1px solid #000 !important;
            }
            .mdr-fixed-table th {
                background: #d9e2f3 !important;
                color: #000 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .mdr-section-title {
                background: #e9eff8 !important;
                color: #000 !important;
                border-left: 4px solid #000 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .mdr-fixed-table th,
            .mdr-fixed-table td {
                color: #000 !important;
                border: 1px solid #000 !important;
                font-size: 11px !important;
                font-weight: 700 !important;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>

    <div class="box box-solid">
        <div class="box-body">
            <div class="mdr-page-title">
                <div class="mdr-page-title-main">JITAL SOLUTION</div>
                <div class="mdr-page-title-sub">Management Daily Report (MDR)</div>
            </div>

            <h4 class="mdr-section-title"><b>1. Basic Details</b></h4>
            <table class="table table-bordered mdr-fixed-table">
                <colgroup>
                    <col style="width: 33.33%;">
                    <col style="width: 33.33%;">
                    <col style="width: 33.34%;">
                </colgroup>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Prepared By</th>
                        <th>Department</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>{{ display_format_date($report->report_date) }}</td>
                        <td>{{ optional($report->preparedBy)->user_full_name ?? '-' }}</td>
                        <td>{{ $report->department ?: '-' }}</td>
                    </tr>
                </tbody>
            </table>

            <h4 class="mdr-section-title"><b>2. Tasks Completed</b></h4>
            <table class="table table-bordered mdr-fixed-table">
                <colgroup>
                    <col style="width: 33.33%;">
                    <col style="width: 33.33%;">
                    <col style="width: 33.34%;">
                </colgroup>
                <thead><tr><th>Task</th><th>Description</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($tasksCompleted as $row)
                        <tr><td>{{ $row['task'] ?? '-' }}</td><td>{{ $row['description'] ?? '-' }}</td><td>{{ $row['status'] ?? '-' }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="text-center">No data</td></tr>
                    @endforelse
                </tbody>
            </table>

            <h4 class="mdr-section-title"><b>3. Ongoing Tasks</b></h4>
            <table class="table table-bordered mdr-fixed-table">
                <colgroup>
                    <col style="width: 25%;">
                    <col style="width: 25%;">
                    <col style="width: 25%;">
                    <col style="width: 25%;">
                </colgroup>
                <thead><tr><th>Task</th><th>Owner</th><th>Status</th><th>Expected Completion</th></tr></thead>
                <tbody>
                    @forelse($ongoingTasks as $row)
                        <tr><td>{{ $row['task'] ?? '-' }}</td><td>{{ $row['owner'] ?? '-' }}</td><td>{{ $row['status'] ?? '-' }}</td><td>{{ $row['expected_completion'] ?? '-' }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="text-center">No data</td></tr>
                    @endforelse
                </tbody>
            </table>

            <h4 class="mdr-section-title"><b>4. Pending / Delayed Tasks</b></h4>
            <table class="table table-bordered mdr-fixed-table">
                <colgroup>
                    <col style="width: 25%;">
                    <col style="width: 25%;">
                    <col style="width: 25%;">
                    <col style="width: 25%;">
                </colgroup>
                <thead><tr><th>Task</th><th>Responsible</th><th>Delay Reason</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse($pendingTasks as $row)
                        <tr><td>{{ $row['task'] ?? '-' }}</td><td>{{ $row['responsible'] ?? '-' }}</td><td>{{ $row['delay_reason'] ?? '-' }}</td><td>{{ $row['action'] ?? '-' }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="text-center">No data</td></tr>
                    @endforelse
                </tbody>
            </table>

            <h4 class="mdr-section-title"><b>5. Department Updates</b></h4>
            <table class="table table-bordered mdr-fixed-table">
                <colgroup>
                    <col style="width: 33.33%;">
                    <col style="width: 33.33%;">
                    <col style="width: 33.34%;">
                </colgroup>
                <thead><tr><th>Department</th><th>Update</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($departmentUpdates as $row)
                        <tr><td>{{ $row['department'] ?? '-' }}</td><td>{{ $row['update'] ?? '-' }}</td><td>{{ $row['status'] ?? '-' }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="text-center">No data</td></tr>
                    @endforelse
                </tbody>
            </table>

            <h4 class="mdr-section-title"><b>6. Issues & Risks</b></h4>
            <table class="table table-bordered mdr-fixed-table">
                <colgroup>
                    <col style="width: 33.33%;">
                    <col style="width: 33.33%;">
                    <col style="width: 33.34%;">
                </colgroup>
                <thead><tr><th>Issue</th><th>Impact</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse($issuesRisks as $row)
                        <tr><td>{{ $row['issue'] ?? '-' }}</td><td>{{ $row['impact'] ?? '-' }}</td><td>{{ $row['action'] ?? '-' }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="text-center">No data</td></tr>
                    @endforelse
                </tbody>
            </table>

            <h4 class="mdr-section-title"><b>7. Management Support Required</b></h4>
            <table class="table table-bordered mdr-fixed-table">
                <colgroup>
                    <col style="width: 50%;">
                    <col style="width: 50%;">
                </colgroup>
                <thead><tr><th>Requirement</th><th>Details</th></tr></thead>
                <tbody>
                    @forelse($managementSupport as $row)
                        <tr><td>{{ $row['requirement'] ?? '-' }}</td><td>{{ $row['details'] ?? '-' }}</td></tr>
                    @empty
                        <tr><td colspan="2" class="text-center">No data</td></tr>
                    @endforelse
                </tbody>
            </table>

            <h4 class="mdr-section-title"><b>8. Tomorrow Plan</b></h4>
            <table class="table table-bordered mdr-fixed-table">
                <colgroup>
                    <col style="width: 50%;">
                    <col style="width: 50%;">
                </colgroup>
                <thead><tr><th>Priority Task</th><th>Remarks</th></tr></thead>
                <tbody>
                    @forelse($tomorrowPlan as $row)
                        <tr><td>{{ $row['priority_task'] ?? '-' }}</td><td>{{ $row['remarks'] ?? '-' }}</td></tr>
                    @empty
                        <tr><td colspan="2" class="text-center">No data</td></tr>
                    @endforelse
                </tbody>
            </table>

            <div class="mdr-actions no-print">
                <button type="button" class="btn btn-success" onclick="window.print();">
                    <i class="fa fa-download"></i> Download
                </button>
            </div>
        </div>
    </div>
</section>
@endsection
