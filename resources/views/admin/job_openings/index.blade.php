@extends('layouts.app')
@section('title', 'Job Openings')

@section('content')
<section class="content-header">
    <h1>Job Openings
        <a href="{{ route('admin.job_openings.create') }}" class="btn btn-primary pull-right"><i class="fa fa-plus"></i> Add Job Opening</a>
    </h1>
</section>

<section class="content">
    <div class="box">
        <div class="box-body">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @php
                $departments = $jobOpenings->pluck('department.name')->filter()->unique()->sort()->values();
                $jobTypes = $jobOpenings->pluck('job_type')->filter()->unique()->sort()->values();
                $statuses = $jobOpenings->pluck('status')->filter()->unique()->sort()->values();
            @endphp

            <div class="row" style="margin-bottom: 15px;">
                <div class="col-md-3">
                    <label for="filter_job_search">Search</label>
                    <input type="text" id="filter_job_search" class="form-control" placeholder="Search title, department...">
                </div>
                <div class="col-md-3">
                    <label for="filter_department">Department</label>
                    <select id="filter_department" class="form-control select2">
                        <option value="">All Departments</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept }}">{{ $dept }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="filter_job_type">Job Type</label>
                    <select id="filter_job_type" class="form-control select2">
                        <option value="">All Types</option>
                        @foreach($jobTypes as $type)
                            <option value="{{ $type }}">{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="filter_status">Status</label>
                    <select id="filter_status" class="form-control select2">
                        <option value="">All Status</option>
                        @foreach($statuses as $st)
                            <option value="{{ $st }}">{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2" style="padding-top: 25px;">
                    <button type="button" id="reset_job_filters" class="btn btn-default btn-block">Reset</button>
                </div>
            </div>

            <table class="table table-bordered table-striped" id="job_openings_table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Department</th>
                        <th>Job Type</th>
                        <th>Positions</th>
                        <th>Status</th>
                        <th>Candidates</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($jobOpenings as $job)
                    <tr>
                        <td>{{ $job->title }}</td>
                        <td>{{ $job->department->name ?? 'N/A' }}</td>
                        <td>{{ $job->job_type }}</td>
                        <td>{{ $job->no_of_positions }}</td>
                        <td>
                            @if($job->status == 'Open')
                                <span class="label label-success">Open</span>
                            @elseif($job->status == 'Closed')
                                <span class="label label-danger">Closed</span>
                            @else
                                <span class="label label-warning">{{ $job->status }}</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('admin.candidates.index', ['job_opening_id' => $job->id]) }}" title="View candidates for {{ $job->title }}">
                                {{ $job->candidates->count() }}
                            </a>
                        </td>
                        <td>
                            <a href="{{ route('admin.job_openings.edit', $job->id) }}" class="btn btn-xs btn-primary"><i class="fa fa-edit"></i> Edit</a>
                            <form action="{{ route('admin.job_openings.destroy', $job->id) }}" method="POST" style="display:inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm('Are you sure?')"><i class="fa fa-trash"></i> Delete</button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection

@section('javascript')
<script>
$(document).ready(function() {
    var table = $('#job_openings_table').DataTable({
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
        pageLength: 25,
        columnDefs: [
            { orderable: false, searchable: false, targets: 6 }
        ]
    });

    $('#filter_job_search').on('keyup change', function() {
        table.search(this.value).draw();
    });

    $('#filter_department').on('change', function() {
        var val = $.fn.dataTable.util.escapeRegex($(this).val());
        table.column(1).search(val ? '^' + val + '$' : '', true, false).draw();
    });

    $('#filter_job_type').on('change', function() {
        var val = $.fn.dataTable.util.escapeRegex($(this).val());
        table.column(2).search(val ? '^' + val + '$' : '', true, false).draw();
    });

    $('#filter_status').on('change', function() {
        var val = $.fn.dataTable.util.escapeRegex($(this).val());
        table.column(4).search(val ? '^' + val + '$' : '', true, false).draw();
    });

    $('#reset_job_filters').on('click', function() {
        $('#filter_job_search').val('');
        $('#filter_department').val('').trigger('change');
        $('#filter_job_type').val('').trigger('change');
        $('#filter_status').val('').trigger('change');
        table.search('').columns().search('').draw();
    });
});
</script>
@endsection
