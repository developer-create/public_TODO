@extends('layouts.app')
@section('title', 'New Decision')
@section('css')
    @include('management_discussion::partials.theme')
@endsection
@section('content')
<div class="md-page">
    <div class="md-top"><div><h1>New Management Decision</h1><p>Raise an approval against a project / task</p></div></div>
    {!! Form::open(['route' => 'management_discussion.decisions.store', 'method' => 'post']) !!}
        @include('management_discussion::decisions.partials.form')
        <div style="margin-top:12px;">
            <button class="md-btn primary" type="submit">Save</button>
            <a class="md-btn" href="{{ route('management_discussion.decisions.index') }}">Cancel</a>
        </div>
    {!! Form::close() !!}
</div>
@endsection
@section('javascript')
    @include('management_discussion::partials.project_task_script')
@endsection
