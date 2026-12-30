@extends('layouts.app')
@section('title', 'Combined Monthly Report - ' . $reportMonth)

@section('content')
<section class="content-header">
    <h1>
        <i class="fas fa-chart-bar text-primary"></i> Combined Monthly Report
        <small>{{ \Carbon\Carbon::createFromFormat('Y-m', $reportMonth)->format('F Y') }} (HR, Admin &amp; Operations)</small>
    </h1>
</section>

<section class="content">
    <div class="box box-primary">
        <div class="box-header with-border">
            <h3 class="box-title">Select Month &amp; Actions</h3>
            <div class="box-tools pull-right" style="display:flex; gap:8px; align-items:center;">
                <a href="{{ route('checklists.export-excel', ['period' => $reportMonth]) }}" class="btn btn-success btn-sm">
                    <i class="fa fa-file-excel"></i> Export Workbook Excel
                </a>
                <a href="{{ route('checklists.index', ['period' => $reportMonth]) }}" class="btn btn-default btn-sm">
                    <i class="fa fa-arrow-left"></i> Back to Checklists
                </a>
            </div>
        </div>
        <div class="box-body">
            <form method="GET" action="{{ route('checklists.combined-report') }}" class="form-inline" style="margin-bottom:15px;">
                <div class="form-group">
                    <label for="period" style="margin-right:8px;">Report Month:</label>
                    <input type="month" id="period" name="period" class="form-control" value="{{ $reportMonth }}">
                </div>
                <button type="submit" class="btn btn-primary btn-sm" style="margin-left:6px;">
                    <i class="fa fa-sync"></i> Load Month
                </button>
            </form>

            <form action="{{ route('checklists.combined-report.save') }}" method="POST">
                @csrf
                <input type="hidden" name="report_month" value="{{ $reportMonth }}">

                <div class="table-responsive">
                    <table class="table table-bordered table-striped" style="width:100%;">
                        <thead>
                            <tr style="background:#D9EAD3; color:#1e293b;">
                                <th style="width:14%;">Department</th>
                                <th style="width:30%;">Particular</th>
                                <th style="width:24%;">Value</th>
                                <th style="width:32%;">Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($reportData['rows'] as $row)
                                @php
                                    $deptBg = $row['department'] === 'HR' ? '#F3E8FF' : ($row['department'] === 'Admin' ? '#FEF9C3' : '#DBEAFE');
                                    $deptColor = $row['department'] === 'HR' ? '#5B21B6' : ($row['department'] === 'Admin' ? '#92400E' : '#1E40AF');
                                @endphp
                                <tr>
                                    <td>
                                        <span class="label" style="background:{{ $deptBg }}; color:{{ $deptColor }}; font-weight:700; padding:4px 8px; display:inline-block;">
                                            {{ $row['department'] }}
                                        </span>
                                    </td>
                                    <td>
                                        <strong>{{ $row['label'] }}</strong>
                                        @if(!empty($row['is_auto']))
                                            <span class="label" style="background:#dcfce7; color:#166534; font-size:10px; margin-left:6px;">
                                                {{ $row['source_label'] }}
                                            </span>
                                        @elseif(!empty($row['is_saved']))
                                            <span class="label" style="background:#e0f2fe; color:#075985; font-size:10px; margin-left:6px;">
                                                {{ $row['source_label'] }}
                                            </span>
                                        @else
                                            <span class="label" style="background:#f1f5f9; color:#64748b; font-size:10px; margin-left:6px;">
                                                Manual
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($row['type'] === 'text')
                                            <input type="text"
                                                   name="values[{{ $row['key'] }}]"
                                                   class="form-control input-sm"
                                                   value="{{ $row['value'] }}"
                                                   {{ $canSave ? '' : 'readonly' }}>
                                        @else
                                            <input type="number"
                                                   step="0.01"
                                                   name="values[{{ $row['key'] }}]"
                                                   class="form-control input-sm {{ $row['is_expense'] ? 'cmr-expense-input' : '' }}"
                                                   value="{{ $row['value'] }}"
                                                   placeholder="{{ $row['type'] === 'currency' ? '0.00' : '0' }}"
                                                   {{ $canSave ? '' : 'readonly' }}>
                                        @endif
                                    </td>
                                    <td>
                                        <input type="text"
                                               name="remarks[{{ $row['key'] }}]"
                                               class="form-control input-sm"
                                               value="{{ $row['remarks'] }}"
                                               placeholder="Remarks..."
                                               {{ $canSave ? '' : 'readonly' }}>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr style="background:#f1f5f9; font-weight:800; font-size:15px;">
                                <td>Total</td>
                                <td>Total expenses (&#8377;)</td>
                                <td colspan="2" style="color:#0f766e;">
                                    &#8377; <span id="cmr_total_expenses">{{ number_format((float) $reportData['total_expenses'], 2) }}</span>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                @if($canSave)
                    <div class="text-right" style="margin-top:15px;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save"></i> Save Combined Monthly Report
                        </button>
                    </div>
                @endif
            </form>
        </div>
    </div>
</section>
@endsection

@section('javascript')
<script>
$(function() {
    function recalcCombinedExpenses() {
        var total = 0;
        $('.cmr-expense-input').each(function() {
            var val = parseFloat($(this).val());
            if (!isNaN(val)) {
                total += val;
            }
        });
        $('#cmr_total_expenses').text(total.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    }

    $(document).on('input change', '.cmr-expense-input', recalcCombinedExpenses);
});
</script>
@endsection
