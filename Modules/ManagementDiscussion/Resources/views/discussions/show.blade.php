@extends('layouts.app')
@section('title', $discussion->ref_no)
@section('css')
    @include('management_discussion::partials.theme')
@endsection
@section('content')
<div class="md-page">
    <div class="md-top">
        <div>
            <h1>{{ $discussion->ref_no }} — {{ $discussion->subject }}</h1>
            <p>{{ optional($discussion->project)->project_name }} @if($discussion->topic) · {{ $discussion->topic }} @endif @if($discussion->task) · {{ $discussion->task->task_name }} @endif</p>
        </div>
        <div class="md-filters">
            <a class="md-btn" href="{{ route('management_discussion.discussions.edit', $discussion->id) }}">Edit</a>
            <a class="md-btn primary" href="{{ route('management_discussion.decisions.create', ['discussion_id' => $discussion->id]) }}">Raise Decision</a>
        </div>
    </div>
    <div class="md-card" style="margin-bottom:12px;">
        <p><strong>Date:</strong> {{ optional($discussion->discussion_date)->format('d-m-Y') }} &nbsp; <span class="md-badge {{ $discussion->status }}">{{ $discussion->statusLabel() }}</span></p>
        <p><strong>Topic:</strong> {{ $discussion->topic ?: '—' }}</p>
        <p><strong>Participants:</strong> {{ $discussion->participants->pluck('first_name')->filter()->implode(', ') ?: '—' }}</p>
        <div class="row" style="margin-top:8px;">
            <div class="col-md-6">
                <p><strong>Team Inputs</strong></p>
                <div class="md-pre" style="min-height:60px;">{{ $discussion->team_inputs ?: '—' }}</div>
            </div>
            <div class="col-md-6">
                <p><strong>Management Inputs</strong></p>
                <div class="md-pre" style="min-height:60px;">{{ $discussion->management_inputs ?: '—' }}</div>
            </div>
        </div>
        <p style="margin-top:10px;"><strong>Minutes:</strong></p>
        <div class="md-pre">{{ $discussion->minutes ?: '—' }}</div>
    </div>
    <div class="md-card" style="margin-bottom:12px;">
        <h3>Follow-up notes (what else was discussed)</h3>
        @forelse($discussion->notes as $note)
            <div class="md-note-item">
                <div class="md-note-meta">{{ optional($note->user)->first_name }} · {{ $note->created_at }}</div>
                <div>{{ $note->note }}</div>
            </div>
        @empty
            <div class="md-empty">No extra notes.</div>
        @endforelse
        {!! Form::open(['route' => ['management_discussion.discussions.notes', $discussion->id], 'method' => 'post', 'style' => 'margin-top:12px']) !!}
            {!! Form::textarea('note', null, ['class' => 'form-control', 'rows' => 3, 'placeholder' => 'Add discussion note', 'required' => true]) !!}
            <button class="md-btn primary" type="submit" style="margin-top:8px;">Add note</button>
        {!! Form::close() !!}
    </div>
    <div class="md-card">
        <div class="md-card-h"><h3>Linked decisions</h3></div>
        <table class="md-table">
            <thead><tr><th>No.</th><th>Subject</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($discussion->decisions as $dec)
                    <tr>
                        <td><a href="{{ route('management_discussion.decisions.show', $dec->id) }}">{{ $dec->ref_no }}</a></td>
                        <td>{{ $dec->subject }}</td>
                        <td><span class="md-badge {{ $dec->status }}">{{ $dec->statusLabel() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="md-empty">No decisions raised from this discussion.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
