@extends('layouts.app')
@section('title', 'Edit Discussion')
@section('css')
    @include('management_discussion::partials.theme')
@endsection
@section('content')
<div class="md-page">
    <div class="md-top">
        <div><h1>Edit {{ $discussion->ref_no }}</h1></div>
    </div>
    {!! Form::open(['route' => ['management_discussion.discussions.update', $discussion->id], 'method' => 'put', 'files' => true]) !!}
        @include('management_discussion::discussions.partials.form', ['discussion' => $discussion, 'tasks' => $tasks])
        <div style="margin-top:12px;">
            <button class="md-btn primary" type="submit"><i class="fa fa-save"></i> Update</button>
            <a class="md-btn" href="{{ route('management_discussion.discussions.show', $discussion->id) }}">Cancel</a>
        </div>
    {!! Form::close() !!}
</div>
@endsection
@section('javascript')
    @include('management_discussion::partials.project_task_script')
@endsection
