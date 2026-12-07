@extends('layouts.app')
@section('title', 'Formula — '.$formula->name)

@section('content')
<section class="content-header">
    <h1>{{ $formula->name }} <small>v{{ $formula->version }}</small></h1>
</section>
<section class="content">
    <div class="box box-solid">
        <div class="box-header">
            <a href="{{ route('formulation.formulas.formulator', $formula->id) }}" class="btn btn-primary">Formulator</a>
            <a href="{{ route('formulation.formulas.print', $formula->id) }}" class="btn btn-default" target="_blank">Print / PDF</a>
            <a href="{{ route('formulation.formulas.duplicate', $formula->id) }}" class="btn btn-default">New version</a>
            <a href="{{ route('formulation.formulas.edit', $formula->id) }}" class="btn btn-warning">Edit</a>
        </div>
        <div class="box-body">
            <dl class="dl-horizontal">
                <dt>Feed type</dt><dd>{{ $formula->feed_type ?: '—' }}</dd>
                <dt>Animal group</dt><dd>{{ optional($formula->animalGroup)->name ?: '—' }}</dd>
                <dt>Status</dt><dd>{{ $formula->status }}</dd>
                <dt>Cost / unit</dt><dd>{{ $formula->calculated_cost_per_unit !== null ? number_format($formula->calculated_cost_per_unit, 4) : '—' }}</dd>
            </dl>
            <h4>Ingredients</h4>
            <table class="table table-bordered">
                <thead><tr><th>Material</th><th>Min %</th><th>Max %</th><th>Inclusion %</th></tr></thead>
                <tbody>
                @foreach($formula->ingredients as $line)
                    <tr>
                        <td>{{ optional($line->rawMaterial)->name }}</td>
                        <td>{{ $line->min_inclusion }}</td>
                        <td>{{ $line->max_inclusion }}</td>
                        <td>{{ $line->inclusion_percent !== null ? number_format($line->inclusion_percent, 2) : '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <h4>Nutrient constraints</h4>
            <table class="table table-bordered">
                <thead><tr><th>Nutrient</th><th>Min</th><th>Max</th><th>Result</th></tr></thead>
                <tbody>
                @php $totals = $formula->nutrient_totals ?? []; @endphp
                @foreach($formula->constraints as $c)
                    <tr>
                        <td>{{ optional($c->nutrient)->name }}</td>
                        <td>{{ $c->min_value }}</td>
                        <td>{{ $c->max_value }}</td>
                        <td>{{ isset($totals[$c->nutrient_id]) ? number_format($totals[$c->nutrient_id], 4) : '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
