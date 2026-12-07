@extends('layouts.app')
@section('title', 'Formulation — Master Data')

@section('content')
<section class="content-header">
    <h1>Formulation Master Data</h1>
</section>

<section class="content">
    <div class="nav-tabs-custom">
        <ul class="nav nav-tabs">
            <li class="active"><a href="#tab_units" data-toggle="tab">Units</a></li>
            <li><a href="#tab_nutrient_groups" data-toggle="tab">Nutrient Groups</a></li>
            <li><a href="#tab_nutrients" data-toggle="tab">Nutrients</a></li>
            <li><a href="#tab_animal_groups" data-toggle="tab">Animal Groups</a></li>
        </ul>
        <div class="tab-content">
            <div class="tab-pane active" id="tab_units">
                <div class="row">
                    <div class="col-md-4">
                        {!! Form::open(['url' => route('formulation.master-data.units.store'), 'method' => 'post']) !!}
                        <div class="form-group">{!! Form::label('name', 'Name:*') !!}{!! Form::text('name', null, ['class' => 'form-control', 'required']) !!}</div>
                        <div class="form-group">{!! Form::label('symbol', 'Symbol:') !!}{!! Form::text('symbol', null, ['class' => 'form-control']) !!}</div>
                        <button type="submit" class="btn btn-primary">Add Unit</button>
                        {!! Form::close() !!}
                    </div>
                    <div class="col-md-8">
                        <table class="table table-bordered">
                            <thead><tr><th>Name</th><th>Symbol</th><th></th></tr></thead>
                            <tbody>
                            @foreach($units as $u)
                                <tr>
                                    <td>{{ $u->name }}</td>
                                    <td>{{ $u->symbol }}</td>
                                    <td>
                                        {!! Form::open(['url' => route('formulation.master-data.units.destroy', $u->id), 'method' => 'delete', 'style' => 'display:inline']) !!}
                                        <button class="btn btn-xs btn-danger" onclick="return confirm('Delete?')">Delete</button>
                                        {!! Form::close() !!}
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="tab-pane" id="tab_nutrient_groups">
                <div class="row">
                    <div class="col-md-4">
                        {!! Form::open(['url' => route('formulation.master-data.nutrient-groups.store'), 'method' => 'post']) !!}
                        <div class="form-group">{!! Form::label('name', 'Name:*') !!}{!! Form::text('name', null, ['class' => 'form-control', 'required']) !!}</div>
                        <div class="form-group">{!! Form::label('description', 'Description:') !!}{!! Form::textarea('description', null, ['class' => 'form-control', 'rows' => 2]) !!}</div>
                        <button type="submit" class="btn btn-primary">Add Group</button>
                        {!! Form::close() !!}
                    </div>
                    <div class="col-md-8">
                        <table class="table table-bordered">
                            <thead><tr><th>Name</th><th>Description</th><th></th></tr></thead>
                            <tbody>
                            @foreach($nutrient_groups as $g)
                                <tr>
                                    <td>{{ $g->name }}</td>
                                    <td>{{ $g->description }}</td>
                                    <td>
                                        {!! Form::open(['url' => route('formulation.master-data.nutrient-groups.destroy', $g->id), 'method' => 'delete', 'style' => 'display:inline']) !!}
                                        <button class="btn btn-xs btn-danger" onclick="return confirm('Delete?')">Delete</button>
                                        {!! Form::close() !!}
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="tab-pane" id="tab_nutrients">
                <div class="row">
                    <div class="col-md-4">
                        {!! Form::open(['url' => route('formulation.master-data.nutrients.store'), 'method' => 'post']) !!}
                        <div class="form-group">{!! Form::label('name', 'Name:*') !!}{!! Form::text('name', null, ['class' => 'form-control', 'required']) !!}</div>
                        <div class="form-group">{!! Form::label('nutrient_group_id', 'Group:') !!}
                            {!! Form::select('nutrient_group_id', $nutrient_groups->pluck('name','id'), null, ['class' => 'form-control', 'placeholder' => '—']) !!}
                        </div>
                        <div class="form-group">{!! Form::label('unit_id', 'Unit:') !!}
                            {!! Form::select('unit_id', $units->pluck('name','id'), null, ['class' => 'form-control', 'placeholder' => '—']) !!}
                        </div>
                        <div class="row">
                            <div class="col-xs-6">{!! Form::label('default_min', 'Default Min:') !!}{!! Form::text('default_min', null, ['class' => 'form-control']) !!}</div>
                            <div class="col-xs-6">{!! Form::label('default_max', 'Default Max:') !!}{!! Form::text('default_max', null, ['class' => 'form-control']) !!}</div>
                        </div>
                        <br><button type="submit" class="btn btn-primary">Add Nutrient</button>
                        {!! Form::close() !!}
                    </div>
                    <div class="col-md-8">
                        <table class="table table-bordered">
                            <thead><tr><th>Name</th><th>Group</th><th>Unit</th><th></th></tr></thead>
                            <tbody>
                            @foreach($nutrients as $n)
                                <tr>
                                    <td>{{ $n->name }}</td>
                                    <td>{{ optional($n->group)->name }}</td>
                                    <td>{{ optional($n->unit)->name }}</td>
                                    <td>
                                        {!! Form::open(['url' => route('formulation.master-data.nutrients.destroy', $n->id), 'method' => 'delete', 'style' => 'display:inline']) !!}
                                        <button class="btn btn-xs btn-danger" onclick="return confirm('Delete?')">Delete</button>
                                        {!! Form::close() !!}
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="tab-pane" id="tab_animal_groups">
                <div class="row">
                    <div class="col-md-4">
                        {!! Form::open(['url' => route('formulation.master-data.animal-groups.store'), 'method' => 'post']) !!}
                        <div class="form-group">{!! Form::label('name', 'Name:*') !!}{!! Form::text('name', null, ['class' => 'form-control', 'required']) !!}</div>
                        <div class="form-group">{!! Form::label('description', 'Description:') !!}{!! Form::textarea('description', null, ['class' => 'form-control', 'rows' => 2]) !!}</div>
                        <button type="submit" class="btn btn-primary">Add Animal Group</button>
                        {!! Form::close() !!}
                    </div>
                    <div class="col-md-8">
                        <table class="table table-bordered">
                            <thead><tr><th>Name</th><th>Description</th><th></th></tr></thead>
                            <tbody>
                            @foreach($animal_groups as $a)
                                <tr>
                                    <td>{{ $a->name }}</td>
                                    <td>{{ $a->description }}</td>
                                    <td>
                                        {!! Form::open(['url' => route('formulation.master-data.animal-groups.destroy', $a->id), 'method' => 'delete', 'style' => 'display:inline']) !!}
                                        <button class="btn btn-xs btn-danger" onclick="return confirm('Delete?')">Delete</button>
                                        {!! Form::close() !!}
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
