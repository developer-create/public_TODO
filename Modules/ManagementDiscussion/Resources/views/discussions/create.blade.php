@extends('layouts.app')
@section('title', 'New Discussion')
@section('css')
    @include('management_discussion::partials.theme')
@endsection
@section('content')
<div class="md-page">
    <div class="md-top">
        <div><h1>New Management Discussion</h1><p>Link a project and optional task from the Projects module</p></div>
    </div>
    {!! Form::open(['route' => 'management_discussion.discussions.store', 'method' => 'post', 'files' => true]) !!}
        @include('management_discussion::discussions.partials.form')
        <div style="margin-top:12px;">
            <button class="md-btn primary" type="submit"><i class="fa fa-save"></i> Save</button>
            <a class="md-btn" href="{{ route('management_discussion.discussions.index') }}">Cancel</a>
        </div>
    {!! Form::close() !!}
</div>
@endsection
@section('javascript')
    @include('management_discussion::partials.project_task_script')
@endsection
