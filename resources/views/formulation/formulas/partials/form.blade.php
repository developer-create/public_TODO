@php
    $formula = $formula ?? null;
    $ingredient_rows = old('ingredients', isset($formula) ? $formula->ingredients->map(function ($l) {
        return [
            'raw_material_id' => $l->raw_material_id,
            'min_inclusion' => $l->min_inclusion,
            'max_inclusion' => $l->max_inclusion,
            'inclusion_percent' => $l->inclusion_percent,
        ];
    })->toArray() : [['raw_material_id' => '', 'min_inclusion' => 0, 'max_inclusion' => 100]]);
    $constraint_rows = old('constraints', isset($formula) ? $formula->constraints->map(function ($c) {
        return ['nutrient_id' => $c->nutrient_id, 'min_value' => $c->min_value, 'max_value' => $c->max_value];
    })->toArray() : [['nutrient_id' => '', 'min_value' => '', 'max_value' => '']]);
@endphp

<div class="box box-solid">
    <div class="box-body">
        <div class="row">
            <div class="col-md-4">
                <div class="form-group">{!! Form::label('name', 'Formula name:*') !!}{!! Form::text('name', $formula->name ?? null, ['class' => 'form-control', 'required']) !!}</div>
            </div>
            <div class="col-md-3">
                <div class="form-group">{!! Form::label('feed_type', 'Feed type:') !!}{!! Form::text('feed_type', $formula->feed_type ?? null, ['class' => 'form-control', 'placeholder' => 'Broiler, Layer, BSF...']) !!}</div>
            </div>
            <div class="col-md-3">
                <div class="form-group">{!! Form::label('animal_group_id', 'Animal group:') !!}
                    {!! Form::select('animal_group_id', $animal_groups, $formula->animal_group_id ?? null, ['class' => 'form-control select2', 'placeholder' => '—']) !!}
                </div>
            </div>
            <div class="col-md-2">
                <div class="form-group">{!! Form::label('status', 'Status:') !!}
                    {!! Form::select('status', ['draft' => 'Draft', 'formulated' => 'Formulated', 'final' => 'Final'], $formula->status ?? 'draft', ['class' => 'form-control']) !!}
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">{!! Form::label('production_weight_kg', 'Production weight (kg):') !!}
                    {!! Form::text('production_weight_kg', $formula->production_weight_kg ?? null, ['class' => 'form-control input_number']) !!}
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">{!! Form::label('classification', 'Classification:') !!}
                    {!! Form::text('classification', $formula->classification ?? null, ['class' => 'form-control']) !!}
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">{!! Form::label('notes', 'Notes:') !!}{!! Form::textarea('notes', $formula->notes ?? null, ['class' => 'form-control', 'rows' => 2]) !!}</div>
            </div>
        </div>

        <h4>Ingredients</h4>
        <table class="table table-bordered" id="formula_ingredients_table">
            <thead>
                <tr>
                    <th>Raw material</th>
                    <th>Min %</th>
                    <th>Max %</th>
                    <th>Inclusion %</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @foreach($ingredient_rows as $idx => $row)
                <tr>
                    <td>{!! Form::select('ingredients['.$idx.'][raw_material_id]', $raw_materials->pluck('name','id'), $row['raw_material_id'] ?? null, ['class' => 'form-control select2', 'placeholder' => 'Select']) !!}</td>
                    <td>{!! Form::text('ingredients['.$idx.'][min_inclusion]', $row['min_inclusion'] ?? 0, ['class' => 'form-control input_number']) !!}</td>
                    <td>{!! Form::text('ingredients['.$idx.'][max_inclusion]', $row['max_inclusion'] ?? 100, ['class' => 'form-control input_number']) !!}</td>
                    <td>{!! Form::text('ingredients['.$idx.'][inclusion_percent]', $row['inclusion_percent'] ?? null, ['class' => 'form-control input_number']) !!}</td>
                    <td><button type="button" class="btn btn-xs btn-danger remove_ingredient_row">×</button></td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <button type="button" class="btn btn-default btn-sm" id="add_ingredient_row"><i class="fa fa-plus"></i> Add ingredient</button>

        <h4>Nutrient constraints</h4>
        <table class="table table-bordered" id="formula_constraints_table">
            <thead><tr><th>Nutrient</th><th>Min</th><th>Max</th><th></th></tr></thead>
            <tbody>
            @foreach($constraint_rows as $idx => $row)
                <tr>
                    <td>{!! Form::select('constraints['.$idx.'][nutrient_id]', $nutrients->pluck('name','id'), $row['nutrient_id'] ?? null, ['class' => 'form-control select2', 'placeholder' => 'Select']) !!}</td>
                    <td>{!! Form::text('constraints['.$idx.'][min_value]', $row['min_value'] ?? null, ['class' => 'form-control input_number']) !!}</td>
                    <td>{!! Form::text('constraints['.$idx.'][max_value]', $row['max_value'] ?? null, ['class' => 'form-control input_number']) !!}</td>
                    <td><button type="button" class="btn btn-xs btn-danger remove_constraint_row">×</button></td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <button type="button" class="btn btn-default btn-sm" id="add_constraint_row"><i class="fa fa-plus"></i> Add constraint</button>
    </div>
    <div class="box-footer">
        <button type="submit" class="btn btn-primary">Save</button>
        <a href="{{ route('formulation.formulas.index') }}" class="btn btn-default">Cancel</a>
    </div>
</div>
