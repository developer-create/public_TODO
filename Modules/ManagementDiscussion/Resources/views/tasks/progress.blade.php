@extends('layouts.app')
@section('title', $title)
@section('css')
    @include('management_discussion::partials.theme')
@endsection
@section('content')
<div class="md-page">
    <div class="md-top">
        <div><h1>{{ $title }}</h1></div>
        <a class="md-btn" href="{{ route('management_discussion.dashboard') }}">Dashboard</a>
    </div>
    <div class="md-card">
        @forelse($projects as $row)
            <a class="md-progress-item" href="{{ $row['href'] }}">
                <div class="row-l">
                    <span>{{ $row['name'] }}</span>
                    <span>{{ $row['status'] }} · {{ $row['progress'] }}%</span>
                </div>
                <div class="md-progress-track">
                    <i style="width:{{ $row['progress'] }}%;"></i>
                </div>
            </a>
        @empty
            <div class="md-empty">No projects found.</div>
        @endforelse
    </div>
</div>
@endsection
