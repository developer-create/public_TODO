@php
    $points = old('points');
    if ($points === null) {
        if (isset($employeeReport) && $employeeReport->points->count()) {
            $points = $employeeReport->points->map(function ($p) {
                return [
                    'row_type' => $p->row_type ?? 'point',
                    'text' => $p->point,
                ];
            })->values()->all();
        } else {
            $points = [
                ['row_type' => 'heading', 'text' => ''],
                ['row_type' => 'point', 'text' => ''],
            ];
        }
    }
    if (empty($points)) {
        $points = [
            ['row_type' => 'heading', 'text' => ''],
            ['row_type' => 'point', 'text' => ''],
        ];
    }
@endphp

<div class="box box-solid">
    <div class="box-body">
        <div class="row">
            <div class="col-sm-6">
                <div class="form-group">
                    {!! Form::label('name', 'Report name:*') !!}
                    {!! Form::text('name', old('name', $employeeReport->name ?? null), ['class' => 'form-control', 'required', 'placeholder' => 'Enter report name']) !!}
                </div>
            </div>
        </div>

        <h4><b>Report points</b></h4>
        <p class="text-muted">Add a <strong>heading</strong> (section title), then add <strong>points</strong> under it. Example: Heading "Morning" → 3 points, then Heading "Evening" → more points.</p>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th style="width: 110px;">Type</th>
                        <th>Heading / Point</th>
                        <th style="width: 140px;">Action</th>
                    </tr>
                </thead>
                <tbody id="employee_report_points_body" data-name="points">
                    @foreach($points as $i => $row)
                        @php
                            $row_type = ($row['row_type'] ?? 'point') === 'heading' ? 'heading' : 'point';
                            $text = $row['text'] ?? $row['point'] ?? '';
                        @endphp
                        <tr class="er-row er-row-{{ $row_type }}" data-row-type="{{ $row_type }}">
                            <td>
                                <input type="hidden" data-field="row_type" name="points[{{ $i }}][row_type]" value="{{ $row_type }}">
                                @if($row_type === 'heading')
                                    <span class="label label-primary">Heading</span>
                                @else
                                    <span class="label label-default">Point</span>
                                @endif
                            </td>
                            <td>
                                @if($row_type === 'heading')
                                    <input type="text" class="form-control input-sm er-heading-input" data-field="text" name="points[{{ $i }}][text]" value="{{ $text }}" placeholder="Enter section heading (e.g. Morning tasks)">
                                @else
                                    <input type="text" class="form-control input-sm" data-field="text" name="points[{{ $i }}][text]" value="{{ $text }}" placeholder="Enter report point">
                                @endif
                            </td>
                            <td>
                                <button type="button" class="btn btn-xs btn-primary er-add-heading" title="Add heading below"><i class="fa fa-list-alt"></i> H</button>
                                <button type="button" class="btn btn-xs btn-info er-add-point" title="Add point below"><i class="fa fa-plus"></i> P</button>
                                <button type="button" class="btn btn-xs btn-danger er-remove-row" title="Remove row"><i class="fa fa-times"></i></button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="text-center">
    <button type="submit" class="btn btn-primary btn-lg">@lang('messages.save')</button>
</div>
