@extends('layouts.app')
@section('title', 'View Employee Report')

@section('content')
<section class="content-header">
    <h1>Employee Report</h1>
</section>

<section class="content">
    <div class="box box-solid">
        <div class="box-header with-border">
            <h3 class="box-title">{{ $employeeReport->name }}</h3>
            <div class="box-tools pull-right">
                <a href="{{ action([\App\Http\Controllers\EmployeeReportController::class, 'edit'], [$employeeReport->id]) }}" class="btn btn-warning btn-sm">
                    <i class="fa fa-edit"></i> Edit
                </a>
                <a href="{{ action([\App\Http\Controllers\EmployeeReportController::class, 'index']) }}" class="btn btn-default btn-sm">
                    <i class="fa fa-list"></i> Back to list
                </a>
            </div>
        </div>
        <div class="box-body">
            <div class="row">
                <div class="col-sm-6">
                    <p><strong>Report name:</strong> {{ $employeeReport->name }}</p>
                </div>
                <div class="col-sm-6">
                    <p><strong>Created:</strong> {{ $employeeReport->created_at ? $employeeReport->created_at->format('d-m-Y h:i A') : '-' }}</p>
                    @if($employeeReport->createdBy)
                        <p><strong>Created by:</strong> {{ trim($employeeReport->createdBy->user_full_name ?? '') ?: $employeeReport->createdBy->username }}</p>
                    @endif
                </div>
            </div>

            <h4><b>Report points</b></h4>
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th style="width: 60px;">#</th>
                            <th>Heading / Point</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $point_num = 0; @endphp
                        @forelse($employeeReport->points as $row)
                            @if(($row->row_type ?? 'point') === 'heading')
                                <tr class="active">
                                    <td></td>
                                    <td><strong><i class="fa fa-list-alt"></i> {{ $row->point }}</strong></td>
                                </tr>
                            @else
                                @php $point_num++; @endphp
                                <tr>
                                    <td>{{ $point_num }}</td>
                                    <td style="padding-left: 24px;">{{ $row->point }}</td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="2" class="text-center text-muted">No points defined.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
@endsection
