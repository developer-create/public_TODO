@extends('layouts.app')
@section('title', $decision->ref_no)
@section('css')
    @include('management_discussion::partials.theme')
@endsection
@section('content')
<div class="md-page">
    <div class="md-top">
        <div>
            <h1>{{ $decision->ref_no }} — {{ $decision->subject }}</h1>
            <p>{{ optional($decision->project)->project_name }}</p>
        </div>
        <div class="md-filters">
            <a class="md-btn" href="{{ route('management_discussion.decisions.edit', $decision->id) }}">Edit</a>
        </div>
    </div>
    <div class="md-card" style="margin-bottom:12px;">
        <p><span class="md-badge {{ $decision->status }}">{{ $decision->statusLabel() }}</span></p>
        <p><strong>Date:</strong> {{ optional($decision->decision_date)->format('d-m-Y') }}</p>
        <p><strong>Task:</strong> {{ optional($decision->task)->task_name ?: '—' }}</p>
        <p><strong>Discussion:</strong>
            @if($decision->discussion)
                <a href="{{ route('management_discussion.discussions.show', $decision->discussion->id) }}">{{ $decision->discussion->ref_no }}</a>
            @else — @endif
        </p>
        <p><strong>Recommendation:</strong></p>
        <div class="md-pre">{{ $decision->recommendation ?: '—' }}</div>
        <p><strong>Budget:</strong> {{ $decision->budget !== null ? '₹ '.number_format($decision->budget, 2) : '—' }}</p>
        <p><strong>Approver:</strong> {{ optional($decision->approver)->first_name ?: '—' }}</p>
        @if($decision->approval_note)
            <p><strong>Approval note:</strong> {{ $decision->approval_note }}</p>
        @endif
    </div>
    @if($canApprove && $decision->isPending())
        <div class="md-card">
            <h3>Take action</h3>
            {!! Form::open(['route' => ['management_discussion.decisions.approve', $decision->id], 'method' => 'post']) !!}
                {!! Form::textarea('approval_note', null, ['class' => 'form-control', 'rows' => 2, 'placeholder' => 'Optional note']) !!}
                <div style="margin-top:10px; display:flex; gap:8px;">
                    <button class="md-btn success" name="action" value="approved" type="submit">Approve</button>
                    <button class="md-btn danger" name="action" value="rejected" type="submit">Reject</button>
                    <button class="md-btn" name="action" value="action_assigned" type="submit">Action Assigned</button>
                </div>
            {!! Form::close() !!}
        </div>
    @endif
</div>
@endsection
