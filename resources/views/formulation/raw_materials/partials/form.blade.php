<div class="box box-solid">
    <div class="box-body">
        <div class="row">
            <div class="col-md-3">
                <div class="form-group">{!! Form::label('code', 'Code:') !!}{!! Form::text('code', $material->code ?? null, ['class' => 'form-control']) !!}</div>
            </div>
            <div class="col-md-5">
                <div class="form-group">{!! Form::label('name', 'Name:*') !!}{!! Form::text('name', $material->name ?? null, ['class' => 'form-control', 'required']) !!}</div>
            </div>
            <div class="col-md-4">
                <div class="form-group">{!! Form::label('category', 'Category:') !!}{!! Form::text('category', $material->category ?? null, ['class' => 'form-control', 'placeholder' => 'e.g. cereals, by-products']) !!}</div>
            </div>
            <div class="col-md-3">
                <div class="form-group">{!! Form::label('price_per_unit', 'Price per unit:') !!}{!! Form::text('price_per_unit', $material->price_per_unit ?? 0, ['class' => 'form-control input_number']) !!}</div>
            </div>
            <div class="col-md-3">
                <div class="form-group">{!! Form::label('min_inclusion', 'Min inclusion %:') !!}{!! Form::text('min_inclusion', $material->min_inclusion ?? 0, ['class' => 'form-control input_number']) !!}</div>
            </div>
            <div class="col-md-3">
                <div class="form-group">{!! Form::label('max_inclusion', 'Max inclusion %:') !!}{!! Form::text('max_inclusion', $material->max_inclusion ?? 100, ['class' => 'form-control input_number']) !!}</div>
            </div>
            <div class="col-md-3">
                <div class="form-group"><br>
                    <label>{!! Form::checkbox('is_available', 1, $material->is_available ?? true, ['class' => 'input-icheck']) !!} Available</label>
                </div>
            </div>
            <div class="col-md-12">
                <div class="form-group">{!! Form::label('notes', 'Notes:') !!}{!! Form::textarea('notes', $material->notes ?? null, ['class' => 'form-control', 'rows' => 2]) !!}</div>
            </div>
        </div>
        <h4>Nutritional profile</h4>
        <table class="table table-bordered">
            <thead><tr><th>Nutrient</th><th>Value</th></tr></thead>
            <tbody>
            @php $profile = $material->nutrient_profile ?? []; @endphp
            @forelse($nutrients as $n)
                <tr>
                    <td>{{ $n->name }}</td>
                    <td>{!! Form::text('nutrient_profile['.$n->id.']', $profile[$n->id] ?? null, ['class' => 'form-control input_number']) !!}</td>
                </tr>
            @empty
                <tr><td colspan="2">Add nutrients in Master Data first.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="box-footer">
        <button type="submit" class="btn btn-primary">Save</button>
        <a href="{{ route('formulation.raw-materials.index') }}" class="btn btn-default">Cancel</a>
    </div>
</div>
