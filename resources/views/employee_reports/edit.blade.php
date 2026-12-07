@extends('layouts.app')
@section('title', 'Edit Employee Report')

@section('content')
<section class="content-header">
    <h1>Edit Employee Report</h1>
</section>

<section class="content">
    {!! Form::open(['url' => action([\App\Http\Controllers\EmployeeReportController::class, 'update'], [$employeeReport->id]), 'method' => 'put']) !!}
        @include('employee_reports.partials.form')
    {!! Form::close() !!}
</section>
@endsection

@section('javascript')
@include('employee_reports.partials.points_script')
@endsection
