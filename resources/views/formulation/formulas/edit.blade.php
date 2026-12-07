@extends('layouts.app')
@section('title', 'Edit Formula')

@section('content')
<section class="content-header"><h1>Edit Feed Formula</h1></section>
<section class="content">
    {!! Form::open(['url' => route('formulation.formulas.update', $formula->id), 'method' => 'put']) !!}
        @include('formulation.formulas.partials.form')
    {!! Form::close() !!}
</section>
@endsection

@section('javascript')
@include('formulation.formulas.partials.form_scripts')
@endsection
