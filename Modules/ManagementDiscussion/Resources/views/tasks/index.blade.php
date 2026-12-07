@extends('layouts.app')
@section('title', $title)
@section('css')
    @include('management_discussion::partials.theme')
@endsection
@section('content')
<div class="md-page">
    <div class="md-top">
        <div><h1>{{ $title }}</h1><p>Live from Projects module</p></div>
        <a class="md-btn" href="{{ route('management_discussion.dashboard') }}">Dashboard</a>
    </div>
    <div class="md-card">
        <table class="md-table">
            <thead>
                <tr><th>Task ID</th><th>Project</th><th>Task</th><th>Owner</th><th>Due</th><th>Priority</th><th>Status</th></tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr class="md-click" @if(optional($row->project)->id) data-href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'show'], [optional($row->project)->id]) }}" @endif>
                        <td>{{ $row->task_code }}</td>
                        <td>{{ optional($row->project)->project_name }}</td>
                        <td>{{ $row->task_name }}</td>
                        <td>{{ optional($row->assignedUser)->first_name ?: '—' }}</td>
                        <td>{{ $hasEnd && $row->end_date ? \Carbon\Carbon::parse($row->end_date)->format('d-m-Y') : '—' }}</td>
                        <td><span class="md-badge {{ $helper->priorityBucket($row->priority ?? null) }}">{{ $helper->priorityBucket($row->priority ?? null) }}</span></td>
                        <td>{{ $helper->isComplete($row) ? 'Completed' : 'Open' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="md-empty">No tasks in this view.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div style="margin-top:12px;">{{ $rows->links() }}</div>
    </div>
</div>
@endsection
@section('javascript')
<script>
    $('#md-dash, .md-page').on('click', 'tr.md-click', function () {
        var href = $(this).attr('data-href');
        if (href) window.location = href;
    });
</script>
@endsection
