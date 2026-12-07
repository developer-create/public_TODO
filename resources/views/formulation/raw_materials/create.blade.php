@extends('layouts.app')
@section('title', 'Add Raw Material')

@section('content')
<section class="content-header"><h1>Add Raw Material</h1></section>
<section class="content">
    {!! Form::open(['url' => route('formulation.raw-materials.store'), 'method' => 'post']) !!}
        @include('formulation.raw_materials.partials.form', ['material' => null])
    {!! Form::close() !!}
</section>
@endsection
