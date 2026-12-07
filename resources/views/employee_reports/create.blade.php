@extends('layouts.app')
@section('title', 'Add Employee Report')

@section('content')
<section class="content-header">
    <h1>Add Employee Report</h1>
</section>

<section class="content">
    {!! Form::open(['url' => action([\App\Http\Controllers\EmployeeReportController::class, 'store']), 'method' => 'post']) !!}
        @include('employee_reports.partials.form')
    {!! Form::close() !!}
</section>
@endsection

@section('javascript')
@include('employee_reports.partials.points_script')
@endsection
