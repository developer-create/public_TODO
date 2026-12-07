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
            <table class="table table-bordered table-striped">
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
                        <td>{{ $job->candidates->count() }}</td>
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
            {{ $jobOpenings->links() }}
        </div>
    </div>
</section>
@endsection
