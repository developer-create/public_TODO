@extends('layouts.app')
@section('title', 'Management Discussions')
@section('css')
    @include('management_discussion::partials.theme')
@endsection
@section('content')
<div class="md-page">
    <div class="md-top">
        <div>
            <h1>Management Discussions</h1>
            <p>What was discussed with management on projects and tasks</p>
        </div>
        <div class="md-filters">
            <a class="md-btn primary" href="{{ route('management_discussion.discussions.create') }}"><i class="fa fa-plus"></i> New Discussion</a>
        </div>
    </div>
    <div class="md-card">
        <table class="md-table">
            <thead>
                <tr>
                    <th>ID</th><th>Date</th><th>Project</th><th>Task</th><th>Subject</th><th>Topic</th><th>Participants</th><th>Status</th><th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td><a href="{{ route('management_discussion.discussions.show', $row->id) }}">{{ $row->ref_no }}</a></td>
                        <td>{{ optional($row->discussion_date)->format('d-m-Y') }}</td>
                        <td>{{ optional($row->project)->project_name }}</td>
                        <td>{{ optional($row->task)->task_name ?: '—' }}</td>
                        <td>{{ $row->subject }}</td>
                        <td>{{ $row->topic ?: '—' }}</td>
                        <td>{{ $row->participants->count() }}</td>
                        <td><span class="md-badge {{ $row->status }}">{{ $row->statusLabel() }}</span></td>
                        <td>
                            <a class="md-btn" href="{{ route('management_discussion.discussions.edit', $row->id) }}">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="md-empty">No discussions yet. Create one linked to a project / task.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div style="margin-top:12px;">{{ $rows->links() }}</div>
    </div>
</div>
@endsection
