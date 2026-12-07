@extends('layouts.app')
@section('title', 'Add Formula')

@section('content')
<section class="content-header"><h1>Add Feed Formula</h1></section>
<section class="content">
    {!! Form::open(['url' => route('formulation.formulas.store'), 'method' => 'post']) !!}
        @include('formulation.formulas.partials.form')
    {!! Form::close() !!}
</section>
@endsection

@section('javascript')
@include('formulation.formulas.partials.form_scripts')
@endsection
