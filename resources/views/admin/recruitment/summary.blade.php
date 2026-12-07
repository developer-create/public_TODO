@extends('layouts.app')
@section('title', 'Recruitment Summary')

@section('content')
@php
    $summaryDrillUrl = function (string $metric, int $count, ?int $month = null, ?int $jobOpeningId = null) use ($reportYear) {
        if ($count <= 0) {
            return null;
        }

        return route('admin.candidates.index', array_filter([
            'report_metric' => $metric,
            'report_year' => $reportYear,
            'report_month' => $month,
            'job_opening_id' => $jobOpeningId,
        ], fn ($value) => $value !== null && $value !== ''));
    };

    $summaryDrillCell = function (string $metric, int $count, ?int $month = null, ?int $jobOpeningId = null) use ($summaryDrillUrl) {
        $url = $summaryDrillUrl($metric, $count, $month, $jobOpeningId);

        if (! $url) {
            return e($count > 0 ? $count : '');
        }

        return '<a href="' . e($url) . '" class="summary-drill-link" title="View candidates">' . e($count) . '</a>';
    };
@endphp

<section class="content-header">
    <h1>Recruitment Summary</h1>
</section>

<section class="content">
    <style>
        .summary-drill-link {
            color: #3c8dbc;
            font-weight: 600;
            text-decoration: none;
            border-bottom: 1px dashed #3c8dbc;
        }
        .summary-drill-link:hover,
        .summary-drill-link:focus {
            color: #23527c;
            text-decoration: none;
            border-bottom-style: solid;
        }
        #recruitmentMonthlyChart {
            cursor: pointer;
        }
    </style>

    <div class="row">
        <div class="col-md-12">
            @component('components.widget', ['class' => 'box-primary', 'title' => 'Recruitment Activity Report'])
                @slot('tool')
                    <form method="GET" action="{{ route('admin.recruitment.summary') }}" class="form-inline" style="margin: 0;">
                        <label for="report_year" style="margin-right: 6px; font-weight: normal;">Year</label>
                        <select name="report_year" id="report_year" class="form-control input-sm" onchange="this.form.submit()">
                            @foreach($reportYears as $y)
                                <option value="{{ $y }}" {{ (int) $reportYear === (int) $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endforeach
                        </select>
                    </form>
                @endslot

                <div class="row">
                    <div class="col-md-5">
                        <h4 style="margin-top: 0;">Monthly Summary</h4>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" style="margin-bottom: 0;">
                                <thead>
                                    <tr>
                                        <th>Month</th>
                                        <th class="text-center">Calling</th>
                                        <th class="text-center">Offers</th>
                                        <th class="text-center">Joins</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($monthlyReport['rows'] as $row)
                                        <tr>
                                            <td>{{ $row['month'] }}</td>
                                            <td class="text-center">{!! $summaryDrillCell('calling', $row['calling'], $row['month_num']) !!}</td>
                                            <td class="text-center">{!! $summaryDrillCell('offers', $row['offers'], $row['month_num']) !!}</td>
                                            <td class="text-center">{!! $summaryDrillCell('joins', $row['joins'], $row['month_num']) !!}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr style="font-weight:700;background:#f9f9f9;">
                                        <td>Total</td>
                                        <td class="text-center">{!! $summaryDrillCell('calling', $monthlyReport['totals']['calling']) !!}</td>
                                        <td class="text-center">{!! $summaryDrillCell('offers', $monthlyReport['totals']['offers']) !!}</td>
                                        <td class="text-center">{!! $summaryDrillCell('joins', $monthlyReport['totals']['joins']) !!}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <p class="help-block" style="margin-top:8px;margin-bottom:0;">
                            Click a number to view filtered candidates. &nbsp;|&nbsp;
                            <strong>Calling</strong> = applied &nbsp;|&nbsp;
                            <strong>Offers</strong> = offer given &nbsp;|&nbsp;
                            <strong>Joins</strong> = joined
                        </p>
                    </div>
                    <div class="col-md-7">
                        <h4 style="margin-top: 0;">Calling, Offers, Joins</h4>
                        <p class="text-muted" style="margin-top:0;font-size:12px;">Click a bar to open filtered candidates</p>
                        <div style="position:relative;height:340px;">
                            <canvas id="recruitmentMonthlyChart"></canvas>
                        </div>
                    </div>
                </div>
            @endcomponent
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            @component('components.widget', ['class' => 'box-primary', 'title' => 'Opening Date Count'])
                <p class="text-muted" style="margin-top: 0;">Candidates applied per job position by month ({{ $reportYear }}) — click count to filter</p>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-condensed" style="font-size:12px;">
                        <thead>
                            <tr>
                                <th style="min-width:180px;">Position</th>
                                @foreach($openingDateMatrix['month_headers'] as $monthNum => $header)
                                    <th class="text-center" style="min-width:72px;">{{ $header }}</th>
                                @endforeach
                                <th class="text-center" style="min-width:60px;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($openingDateMatrix['rows'] as $matrixRow)
                                <tr>
                                    <td><strong>{{ $matrixRow['position'] }}</strong></td>
                                    @foreach($matrixRow['months'] as $monthNum => $count)
                                        <td class="text-center">{!! $summaryDrillCell('calling', $count, $monthNum, $matrixRow['job_opening_id'] ?? null) !!}</td>
                                    @endforeach
                                    <td class="text-center" style="font-weight:700;">
                                        {!! $summaryDrillCell('calling', $matrixRow['row_total'], null, $matrixRow['job_opening_id'] ?? null) !!}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="14" class="text-center text-muted">No candidate data for {{ $reportYear }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endcomponent
        </div>
    </div>
</section>
@endsection

@section('javascript')
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script type="text/javascript">
    $(document).ready(function () {
        var canvas = document.getElementById('recruitmentMonthlyChart');
        if (!canvas || typeof Chart === 'undefined') {
            return;
        }

        var chartData = @json($monthlyReport['chart']);
        var monthNums = @json(array_column($monthlyReport['rows'], 'month_num'));
        var reportYear = {{ (int) $reportYear }};
        var metrics = ['calling', 'offers', 'joins'];
        var baseCandidatesUrl = @json(route('admin.candidates.index'));

        function buildDrillUrl(metric, monthIndex) {
            var count = chartData[metric][monthIndex];
            if (!count || count <= 0) {
                return null;
            }

            var params = new URLSearchParams({
                report_metric: metric,
                report_year: String(reportYear),
                report_month: String(monthNums[monthIndex])
            });

            return baseCandidatesUrl + '?' + params.toString();
        }

        var chart = new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: chartData.labels,
                datasets: [
                    {
                        label: 'Calling',
                        data: chartData.calling,
                        backgroundColor: '#3c8dbc',
                        stack: 'activity'
                    },
                    {
                        label: 'Offers',
                        data: chartData.offers,
                        backgroundColor: '#f39c12',
                        stack: 'activity'
                    },
                    {
                        label: 'Joins',
                        data: chartData.joins,
                        backgroundColor: '#00a65a',
                        stack: 'activity'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                onHover: function (event, elements) {
                    event.native.target.style.cursor = elements.length ? 'pointer' : 'default';
                },
                plugins: {
                    legend: {
                        position: 'bottom'
                    },
                    tooltip: {
                        callbacks: {
                            footer: function (items) {
                                if (!items.length || !items[0].raw) {
                                    return '';
                                }
                                return 'Click to view candidates';
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        stacked: true,
                        grid: { display: false },
                        ticks: {
                            maxRotation: 45,
                            minRotation: 45
                        }
                    },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    }
                },
                onClick: function (event, elements) {
                    if (!elements.length) {
                        return;
                    }

                    var element = elements[0];
                    var metric = metrics[element.datasetIndex];
                    var url = buildDrillUrl(metric, element.index);

                    if (url) {
                        window.location.href = url;
                    }
                }
            }
        });
    });
</script>
@endsection
