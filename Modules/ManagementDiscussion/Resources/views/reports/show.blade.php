@extends('layouts.app')
@section('title', $title)
@section('css')
    @include('management_discussion::partials.theme')
@endsection
@section('content')
<div class="md-page">
    <div class="md-top">
        <div>
            <h1>{{ $title }}</h1>
            <p>{{ \Carbon\Carbon::parse($start)->format('d-m-Y') }} – {{ \Carbon\Carbon::parse($end)->format('d-m-Y') }}</p>
        </div>
        <div class="md-filters">
            <a class="md-btn {{ $type === 'daily' ? 'active' : '' }}" href="{{ route('management_discussion.reports.show', 'daily') }}">Daily</a>
            <a class="md-btn {{ $type === 'weekly' ? 'active' : '' }}" href="{{ route('management_discussion.reports.show', 'weekly') }}">Weekly</a>
            <a class="md-btn {{ $type === 'monthly' ? 'active' : '' }}" href="{{ route('management_discussion.reports.show', 'monthly') }}">Monthly</a>
            <a class="md-btn {{ $type === 'overdue' ? 'active' : '' }}" href="{{ route('management_discussion.reports.show', 'overdue') }}">Overdue</a>
            <a class="md-btn {{ $type === 'register' ? 'active' : '' }}" href="{{ route('management_discussion.reports.show', 'register') }}">Register</a>
        </div>
    </div>
    <div class="md-kpis" style="display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:10px; margin-bottom:12px;">
        <div class="md-card"><div class="md-stat-lbl">Discussions</div><div class="md-stat-val">{{ $summary['discussions'] }}</div></div>
        <div class="md-card"><div class="md-stat-lbl">Decisions</div><div class="md-stat-val">{{ $summary['decisions'] }}</div></div>
        <div class="md-card"><div class="md-stat-lbl">Pending</div><div class="md-stat-val">{{ $summary['pending'] }}</div></div>
        <div class="md-card"><div class="md-stat-lbl">Approved</div><div class="md-stat-val">{{ $summary['approved'] }}</div></div>
        <div class="md-card"><div class="md-stat-lbl">Overdue tasks</div><div class="md-stat-val danger">{{ $summary['overdue_tasks'] }}</div></div>
    </div>
    <div class="md-card" style="margin-bottom:12px;">
        <h3>Discussions</h3>
        <table class="md-table">
            <thead><tr><th>ID</th><th>Date</th><th>Project</th><th>Subject</th><th>Topic</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($discussions as $row)
                    <tr>
                        <td><a href="{{ route('management_discussion.discussions.show', $row->id) }}">{{ $row->ref_no }}</a></td>
                        <td>{{ optional($row->discussion_date)->format('d-m-Y') }}</td>
                        <td>{{ optional($row->project)->project_name }}</td>
                        <td>{{ $row->subject }}</td>
                        <td>{{ $row->topic ?: '—' }}</td>
                        <td><span class="md-badge {{ $row->status }}">{{ $row->statusLabel() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="md-empty">No discussions in this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="md-card" style="margin-bottom:12px;">
        <h3>Decisions</h3>
        <table class="md-table">
            <thead><tr><th>No.</th><th>Date</th><th>Project</th><th>Subject</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($decisions as $row)
                    <tr>
                        <td><a href="{{ route('management_discussion.decisions.show', $row->id) }}">{{ $row->ref_no }}</a></td>
                        <td>{{ optional($row->decision_date)->format('d-m-Y') }}</td>
                        <td>{{ optional($row->project)->project_name }}</td>
                        <td>{{ $row->subject }}</td>
                        <td><span class="md-badge {{ $row->status }}">{{ $row->statusLabel() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="md-empty">No decisions in this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($type === 'overdue' || $type === 'weekly' || $type === 'monthly' || $type === 'daily')
    <div class="md-card">
        <h3>Overdue tasks (from Projects)</h3>
        <table class="md-table">
            <thead><tr><th>Task</th><th>Project</th><th>Due</th><th>Owner</th></tr></thead>
            <tbody>
                @forelse($overdue as $row)
                    <tr>
                        <td>{{ $row->task_name }}</td>
                        <td>{{ optional($row->project)->project_name }}</td>
                        <td>{{ $row->end_date ? \Carbon\Carbon::parse($row->end_date)->format('d-m-Y') : '—' }}</td>
                        <td>{{ optional($row->assignedUser)->first_name ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="md-empty">No overdue tasks.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @endif
</div>
@endsection
