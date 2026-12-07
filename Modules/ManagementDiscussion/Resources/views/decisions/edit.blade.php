@extends('layouts.app')
@section('title', 'Edit Decision')
@section('css')
    @include('management_discussion::partials.theme')
@endsection
@section('content')
<div class="md-page">
    <div class="md-top"><div><h1>Edit {{ $decision->ref_no }}</h1></div></div>
    {!! Form::open(['route' => ['management_discussion.decisions.update', $decision->id], 'method' => 'put']) !!}
        @include('management_discussion::decisions.partials.form', ['decision' => $decision, 'tasks' => $tasks])
        <div style="margin-top:12px;">
            <button class="md-btn primary" type="submit">Update</button>
            <a class="md-btn" href="{{ route('management_discussion.decisions.show', $decision->id) }}">Cancel</a>
        </div>
    {!! Form::close() !!}
</div>
@endsection
@section('javascript')
    @include('management_discussion::partials.project_task_script')
@endsection
