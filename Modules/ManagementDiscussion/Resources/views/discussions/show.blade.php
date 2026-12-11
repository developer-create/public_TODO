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
            <p>{{ optional($discussion->project)->project_name }}</p>
        </div>
        <div class="md-filters">
            <a class="md-btn" href="{{ route('management_discussion.discussions.edit', $discussion->id) }}">Edit</a>
            <a class="md-btn primary" href="{{ route('management_discussion.decisions.create', ['discussion_id' => $discussion->id]) }}">Raise Decision</a>
        </div>
    </div>
    <div class="md-card" style="margin-bottom:12px;">
        <p><strong>Date:</strong> {{ optional($discussion->discussion_date)->format('d-m-Y') }} &nbsp; <span class="md-badge {{ $discussion->status }}">{{ $discussion->statusLabel() }}</span></p>
        <p><strong>Approver:</strong> {{ optional(\App\User::find($discussion->approver_id))->user_full_name ?? optional(\App\User::find($discussion->approver_id))->first_name ?? '—' }}</p>
        <p><strong>Participants:</strong> {{ $discussion->participants->pluck('first_name')->filter()->implode(', ') ?: '—' }}</p>
        <p style="margin-top:10px;"><strong>Description:</strong></p>
        <div class="md-pre">{{ $discussion->minutes ?: '—' }}</div>
        @if(!empty($discussion->document_path))
            <p style="margin-top:10px;">
                <strong>Document:</strong>
                <a href="{{ route('management_discussion.discussions.download_document', $discussion->id) }}" target="_blank" class="btn btn-xs btn-info" style="color: #ffffff !important;">
                    <i class="fa fa-download"></i> {{ $discussion->document_name ?: basename($discussion->document_path) }}
                </a>
            </p>
        @endif
    </div>
    <div class="md-card" style="margin-bottom:12px;">
        <h3>Follow-up notes (what else was discussed)</h3>
        @forelse($discussion->notes as $note)
            <div class="md-note-item">
                <div class="md-note-meta">{{ optional($note->user)->first_name }} · {{ $note->created_at }}</div>
                <div>{{ $note->note }}</div>
                @if(!empty($note->document_path))
                    <div style="margin-top:6px;">
                        <a href="{{ route('management_discussion.notes.download_document', $note->id) }}" target="_blank" class="btn btn-xs btn-default">
                            <i class="fa fa-paperclip"></i> {{ $note->document_name ?: basename($note->document_path) }}
                        </a>
                    </div>
                @endif
            </div>
        @empty
            <div class="md-empty">No extra notes.</div>
        @endforelse
        @if($discussion->participants->contains('id', auth()->id()))
            {!! Form::open(['route' => ['management_discussion.discussions.notes', $discussion->id], 'method' => 'post', 'files' => true, 'style' => 'margin-top:12px']) !!}
                {!! Form::textarea('note', null, ['class' => 'form-control', 'rows' => 3, 'placeholder' => 'Add discussion note', 'required' => true]) !!}
                <div class="form-group" style="margin-top:8px; margin-bottom:0;">
                    <input type="file" name="document" class="form-control">
                </div>
                <button class="md-btn primary" type="submit" style="margin-top:8px;">Add note</button>
            {!! Form::close() !!}
        @else
            <p class="text-muted" style="margin-top:12px;">Only participants of this discussion can add comments.</p>
        @endif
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
