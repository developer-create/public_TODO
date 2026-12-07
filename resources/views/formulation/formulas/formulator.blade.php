@extends('layouts.app')
@section('title', 'Formulator — '.$formula->name)

@section('content')
<section class="content-header">
    <h1>Formulator: {{ $formula->name }}</h1>
</section>
<section class="content">
    <div id="formulator_message"></div>
    <div class="box box-solid">
        <div class="box-header">
            <button type="button" class="btn btn-success" id="btn_formulate"><i class="fa fa-magic"></i> Formulate (optimize)</button>
            <button type="button" class="btn btn-info" id="btn_calculate"><i class="fa fa-calculator"></i> Calculate</button>
            <button type="button" class="btn btn-warning" id="btn_validate"><i class="fa fa-check"></i> Validate</button>
            <a href="{{ route('formulation.formulas.show', $formula->id) }}" class="btn btn-default pull-right">Back to formula</a>
        </div>
        <div class="box-body">
            <table class="table table-bordered" id="formulator_table">
                <thead>
                    <tr>
                        <th>Ingredient</th>
                        <th>Min %</th>
                        <th>Max %</th>
                        <th>Inclusion %</th>
                        <th>Price</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($formula->ingredients as $line)
                    @php $rm = $line->rawMaterial; @endphp
                    <tr data-rm-id="{{ $line->raw_material_id }}">
                        <td>{{ $rm->name ?? '—' }}</td>
                        <td>{{ $line->min_inclusion }}</td>
                        <td>{{ $line->max_inclusion }}</td>
                        <td>
                            <input type="text" class="form-control input_number inclusion_input"
                                   name="inclusions[{{ $line->raw_material_id }}]"
                                   value="{{ $line->inclusion_percent }}">
                        </td>
                        <td>{{ $rm ? number_format($rm->price_per_unit, 2) : '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <h4>Nutrient results</h4>
            <table class="table table-bordered" id="nutrient_results">
                <thead><tr><th>Nutrient</th><th>Min</th><th>Max</th><th>Calculated</th><th>Status</th></tr></thead>
                <tbody>
                @php $totals = $formula->nutrient_totals ?? []; @endphp
                @foreach($formula->constraints as $c)
                    @php
                        $val = $totals[$c->nutrient_id] ?? null;
                        $ok = true;
                        if ($val !== null) {
                            if ($c->min_value !== null && $val < $c->min_value) $ok = false;
                            if ($c->max_value !== null && $val > $c->max_value) $ok = false;
                        }
                    @endphp
                    <tr data-nutrient-id="{{ $c->nutrient_id }}">
                        <td>{{ optional($c->nutrient)->name }}</td>
                        <td class="c-min">{{ $c->min_value }}</td>
                        <td class="c-max">{{ $c->max_value }}</td>
                        <td class="c-val">{{ $val !== null ? number_format($val, 4) : '—' }}</td>
                        <td class="c-status">{!! $ok ? '<span class="label label-success">OK</span>' : '<span class="label label-danger">Fail</span>' !!}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <p><strong>Estimated cost per unit:</strong> <span id="formula_cost">{{ $formula->calculated_cost_per_unit !== null ? number_format($formula->calculated_cost_per_unit, 4) : '—' }}</span></p>
        </div>
    </div>
</section>
@endsection

@section('javascript')
<script>
$(function () {
    var formulaId = {{ $formula->id }};
    var token = $('meta[name="csrf-token"]').attr('content');

    function getInclusions() {
        var data = {};
        $('.inclusion_input').each(function () {
            var name = $(this).attr('name');
            var m = name.match(/inclusions\[(\d+)\]/);
            if (m) data[m[1]] = $(this).val();
        });
        return data;
    }

    function showMsg(type, msg) {
        $('#formulator_message').html('<div class="alert alert-'+type+'">'+msg+'</div>');
    }

    function refreshResults(data) {
        if (data.cost !== undefined) $('#formula_cost').text(parseFloat(data.cost).toFixed(4));
        if (data.nutrients) {
            $.each(data.nutrients, function (nid, val) {
                var $row = $('#nutrient_results tr[data-nutrient-id="'+nid+'"]');
                $row.find('.c-val').text(parseFloat(val).toFixed(4));
                var min = parseFloat($row.find('.c-min').text()) || null;
                var max = parseFloat($row.find('.c-max').text()) || null;
                var ok = true;
                if (min !== null && !isNaN(min) && val < min) ok = false;
                if (max !== null && !isNaN(max) && val > max) ok = false;
                $row.find('.c-status').html(ok ? '<span class="label label-success">OK</span>' : '<span class="label label-danger">Fail</span>');
            });
        }
    }

    $('#btn_calculate').click(function () {
        $.post('{{ route('formulation.formulas.calculate', $formula->id) }}', { _token: token, inclusions: getInclusions() }, function (r) {
            refreshResults(r);
            showMsg(r.valid ? 'success' : 'warning', 'Total inclusion: ' + (r.total_inclusion || 0).toFixed(2) + '%');
        }, 'json');
    });

    $('#btn_validate').click(function () {
        $.post('{{ route('formulation.formulas.validate', $formula->id) }}', { _token: token }, function (r) {
            refreshResults(r);
            showMsg(r.valid ? 'success' : 'danger', r.message);
        }, 'json');
    });

    $('#btn_formulate').click(function () {
        $.post('{{ route('formulation.formulas.formulate', $formula->id) }}', { _token: token }, function (r) {
            showMsg(r.success ? 'success' : 'danger', r.message);
            if (r.success && r.inclusions) {
                $.each(r.inclusions, function (id, pct) {
                    $('input[name="inclusions['+id+']"]').val(parseFloat(pct).toFixed(4));
                });
                refreshResults(r);
                setTimeout(function () { location.reload(); }, 1200);
            }
        }, 'json');
    });
});
</script>
@endsection
