@extends('layouts.app')
@section('title', 'Recruitment Dashboard')

@section('content')
<section class="content-header">
    <h1>Recruitment Dashboard</h1>
</section>

<div class="row">
    <div class="col-md-12">
        <div class="col-md-3 pull-right">
            {!! Form::select('location_id', $business_locations, auth()->user()->location_id, ['class' => 'form-control select2', 'id' => 'location_filter', 'placeholder' => __('report.all_locations')]); !!}
        </div>
    </div>
</div>

<section class="content">
    <style>
        .hover-zoom {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .hover-zoom:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.15) !important;
        }
        .recruitment-info-box {
            border-radius: 4px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            background: #fff;
        }
        .recruitment-info-box .info-box-icon {
            border-top-left-radius: 4px;
            border-bottom-left-radius: 4px;
        }
        .recruitment-info-box .info-box-text {
            color: #555;
            font-weight: 600;
        }
        .recruitment-info-box .info-box-number {
            font-size: 24px;
            font-weight: 700;
        }
    </style>

    <!-- Key metrics -->
    <div class="row">
        <div class="col-md-3 col-sm-6 col-xs-12">
            <a href="{{ route('admin.job_openings.index') }}" style="display: block; text-decoration: none; color: inherit;">
                <div class="info-box hover-zoom recruitment-info-box">
                    <span class="info-box-icon bg-aqua"><i class="fa fa-briefcase"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Job Openings</span>
                        <span class="info-box-number">{{ $totalJobOpenings }}</span>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-sm-6 col-xs-12">
            <a href="{{ route('admin.candidates.index') }}" style="display: block; text-decoration: none; color: inherit;">
                <div class="info-box hover-zoom recruitment-info-box">
                    <span class="info-box-icon bg-red"><i class="fa fa-users"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Candidates</span>
                        <span class="info-box-number">{{ $totalCandidates }}</span>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-sm-6 col-xs-12">
            <a href="{{ route('admin.candidates.index', ['stage_id' => $hiredStageId]) }}" style="display: block; text-decoration: none; color: inherit;">
                <div class="info-box hover-zoom recruitment-info-box">
                    <span class="info-box-icon bg-green"><i class="fa fa-check"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Hired Candidates</span>
                        <span class="info-box-number">{{ $hiredCandidates }}</span>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3 col-sm-6 col-xs-12">
            <a href="{{ route('admin.interviews.index') }}" style="display: block; text-decoration: none; color: inherit;">
                <div class="info-box hover-zoom recruitment-info-box">
                    <span class="info-box-icon bg-yellow"><i class="fa fa-calendar-check-o"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Today's Interviews</span>
                        <span class="info-box-number">{{ $interviewsToday }}</span>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- Performance KPIs -->
    <div class="row">
        <div class="col-md-4 col-sm-6 col-xs-12">
            <div class="info-box recruitment-info-box">
                <span class="info-box-icon bg-purple"><i class="fa fa-clock-o"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Avg Time to Hire</span>
                    <span class="info-box-number">{{ $avgTimeToHire }} <small style="font-size:14px;font-weight:600;">Days</small></span>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-sm-6 col-xs-12">
            <div class="info-box recruitment-info-box">
                <span class="info-box-icon bg-teal"><i class="fa fa-percent"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Offer Acceptance Rate</span>
                    <span class="info-box-number">{{ $offerAcceptanceRate }}%</span>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-sm-6 col-xs-12">
            <div class="info-box recruitment-info-box">
                <span class="info-box-icon bg-maroon"><i class="fa fa-calendar"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Avg Days Open</span>
                    <span class="info-box-number">{{ $avgDaysOpen }} <small style="font-size:14px;font-weight:600;">Days</small></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts & pipeline overview -->
    <div class="row">
        <div class="col-md-7">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-bar-chart"></i> Candidate Status Overview</h3>
                </div>
                <div class="box-body">
                    <div style="position: relative; height: 300px;">
                        <canvas id="candidateStatusOverviewChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-5">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Pipeline Summary</h3>
                </div>
                <div class="box-body">
                    <table class="table table-bordered table-striped">
                        <tr>
                            <th>Screening</th>
                            <td>{{ $screeningCandidates }}</td>
                        </tr>
                        <tr>
                            <th>Offers Given</th>
                            <td>{{ $offersGiven }}</td>
                        </tr>
                        <tr>
                            <th>Joined (Accepted)</th>
                            <td>{{ $joinedCandidates }}</td>
                        </tr>
                        <tr>
                            <th>Offer Pending</th>
                            <td>{{ $offerPending }}</td>
                        </tr>
                        <tr>
                            <th>Offer Declined</th>
                            <td>{{ $offerDeclined }}</td>
                        </tr>
                        <tr>
                            <th>Rejected (Overall)</th>
                            <td>{{ $rejectedCandidates }}</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Hiring Pipeline -->
    <div class="row" style="margin-bottom: 10px;">
        <div class="col-md-12">
            <h3 style="margin-top: 0; margin-bottom: 15px; font-weight: 600;">Hiring Pipeline</h3>
        </div>
        @php
            $icons = [
                'Applied' => 'fa-paper-plane',
                'Screening' => 'fa-filter',
                'Submissions' => 'fa-file-text-o',
                'Interview' => 'fa-comments',
                'Offered' => 'fa-envelope-o',
                'Hired' => 'fa-check-circle',
                'Rejected' => 'fa-times-circle',
                'Archived' => 'fa-archive'
            ];
        @endphp
        @foreach($allStages as $stage)
            <div class="col-md-3 col-sm-6 col-xs-12">
                <a href="{{ route('admin.candidates.index', ['stage_id' => $stage->id]) }}" style="display: block; text-decoration: none; color: inherit;">
                    <div class="info-box hover-zoom recruitment-info-box">
                        <span class="info-box-icon" style="background-color: {{ $stage->color_code ?? '#6c757d' }}; color: #fff;">
                            <i class="fa {{ $icons[$stage->name] ?? 'fa-users' }}"></i>
                        </span>
                        <div class="info-box-content">
                            <span class="info-box-text" style="text-transform: uppercase;">{{ $stage->name }}</span>
                            <span class="info-box-number">{{ $stage->candidates_count }}</span>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <!-- Department performance -->
    <div class="row">
        <div class="col-md-12">
            <div class="box box-success">
                <div class="box-header with-border">
                    <h3 class="box-title">Hiring Performance</h3>
                </div>
                <div class="box-body">
                    <div class="row">
                        <div class="col-md-4">
                            <p class="text-muted" style="margin-bottom:4px;">Average Time-to-Hire</p>
                            <p style="font-size: 20px; font-weight: 700; margin-top: 0;">{{ $avgTimeToHire }} Days</p>
                        </div>
                        <div class="col-md-4">
                            <p class="text-muted" style="margin-bottom:4px;">Offer Acceptance Rate</p>
                            <p style="font-size: 20px; font-weight: 700; margin-top: 0;">{{ $offerAcceptanceRate }}%</p>
                        </div>
                        <div class="col-md-4">
                            <p class="text-muted" style="margin-bottom:4px;">Avg Days Open (Jobs)</p>
                            <p style="font-size: 20px; font-weight: 700; margin-top: 0;">{{ $avgDaysOpen }} Days</p>
                        </div>
                    </div>
                    <hr>
                    <h4 style="margin-top: 0;">Department wise Hired</h4>
                    @if($departmentHiring->isEmpty())
                        <ul class="list-group">
                            <li class="list-group-item text-muted">No department hiring data available.</li>
                        </ul>
                    @else
                        <div class="row">
                            @php
                                $deptColumns = $departmentHiring->chunk(max(1, (int) ceil($departmentHiring->count() / 3)));
                            @endphp
                            @foreach($deptColumns as $column)
                                <div class="col-md-4">
                                    <ul class="list-group">
                                        @foreach($column as $dept)
                                            <li class="list-group-item">
                                                {{ $dept->name }}
                                                <span class="badge bg-green pull-right">{{ $dept->hired_count }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('javascript')
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script type="text/javascript">
    $(document).ready(function () {
        var canvas = document.getElementById('candidateStatusOverviewChart');
        if (!canvas || typeof Chart === 'undefined') {
            return;
        }

        var statusData = @json(array_values($candidateStatusOverview));
        var statusLabels = @json(array_keys($candidateStatusOverview));

        new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: statusLabels,
                datasets: [{
                    label: 'Candidates',
                    data: statusData,
                    backgroundColor: ['#3c8dbc', '#00a65a', '#00c0ef', '#605ca8', '#dd4b39'],
                    borderWidth: 0,
                    borderRadius: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        title: {
                            display: true,
                            text: 'Status'
                        }
                    },
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Candidates'
                        },
                        ticks: { precision: 0 }
                    }
                }
            }
        });
    });
</script>
@endsection
