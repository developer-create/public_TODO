@extends('layouts.app')
@section('title', 'Management Decisions')
@section('css')
    @include('management_discussion::partials.theme')
@endsection
@section('content')
<div class="md-page">
    <div class="md-top">
        <div>
            <h1>Management Decisions & Approvals</h1>
            <p>Pending vs approved decisions linked to projects</p>
        </div>
        <div class="md-filters">
            <a class="md-btn {{ request('status') === 'pending' ? 'active' : '' }}" href="{{ route('management_discussion.decisions.index', ['status' => 'pending']) }}">Pending</a>
            <a class="md-btn {{ request('status') === 'approved' ? 'active' : '' }}" href="{{ route('management_discussion.decisions.index', ['status' => 'approved']) }}">Approved</a>
            <a class="md-btn primary" href="{{ route('management_discussion.decisions.create') }}"><i class="fa fa-plus"></i> New Decision</a>
        </div>
    </div>
    <div class="md-card">
        <table class="md-table">
            <thead>
                <tr><th>No.</th><th>Date</th><th>Project</th><th>Subject</th><th>Recommendation</th><th>Approver</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td><a href="{{ route('management_discussion.decisions.show', $row->id) }}">{{ $row->ref_no }}</a></td>
                        <td>{{ optional($row->decision_date)->format('d-m-Y') }}</td>
                        <td>{{ optional($row->project)->project_name }}</td>
                        <td>{{ $row->subject }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($row->recommendation, 60) }}</td>
                        <td>{{ optional($row->approver)->first_name ?: '—' }}</td>
                        <td><span class="md-badge {{ $row->status }}">{{ $row->statusLabel() }}</span></td>
                        <td>
                            @if($canApprove && $row->isPending())
                                {!! Form::open(['route' => ['management_discussion.decisions.approve', $row->id], 'method' => 'post', 'style' => 'display:inline']) !!}
                                    <input type="hidden" name="action" value="approved">
                                    <button class="md-btn success" type="submit">Approve</button>
                                {!! Form::close() !!}
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="md-empty">No decisions yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div style="margin-top:12px;">{{ $rows->links() }}</div>
    </div>
</div>
@endsection
