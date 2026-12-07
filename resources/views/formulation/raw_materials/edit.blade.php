@extends('layouts.app')
@section('title', 'Edit Raw Material')

@section('content')
<section class="content-header"><h1>Edit Raw Material</h1></section>
<section class="content">
    {!! Form::open(['url' => route('formulation.raw-materials.update', $material->id), 'method' => 'put']) !!}
        @include('formulation.raw_materials.partials.form')
    {!! Form::close() !!}
</section>
@endsection
