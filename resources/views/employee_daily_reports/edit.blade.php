@extends('layouts.app')
@section('title', 'Edit Employee Daily Report')

@section('content')
<section class="content-header">
    <h1>Edit Employee Daily Report</h1>
</section>

<section class="content">
    {!! Form::open(['url' => action([\App\Http\Controllers\EmployeeDailyReportController::class, 'update'], [$report->id]), 'method' => 'put', 'id' => 'employee_daily_report_form']) !!}
        @include('employee_daily_reports.partials.form')
    {!! Form::close() !!}
</section>
@endsection

@section('javascript')
@include('employee_daily_reports.partials.items_script')
@endsection
