@php
    $rows = old('key_results');
    if ($rows === null) {
        $rows = $coa->keyResultsRows();
    }
    if (! is_array($rows) || count($rows) === 0) {
        $rows = [['parameter' => '', 'specification' => '', 'result' => '']];
    }
@endphp

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            {!! Form::label('company_name', __('certificate_of_analysis::lang.company_name')) !!}
            {!! Form::text('company_name', old('company_name', $coa->company_name), ['class' => 'form-control']) !!}
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            {!! Form::label('document_title', __('certificate_of_analysis::lang.document_title')) !!}
            {!! Form::text('document_title', old('document_title', $coa->document_title), ['class' => 'form-control']) !!}
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            {!! Form::label('product_name', __('certificate_of_analysis::lang.product_name') . ':*') !!}
            {!! Form::text('product_name', old('product_name', $coa->product_name), ['class' => 'form-control', 'required']) !!}
        </div>
    </div>
    <div class="col-md-3">
        <div class="form-group">
            {!! Form::label('batch_no', __('certificate_of_analysis::lang.batch_no')) !!}
            {!! Form::text('batch_no', old('batch_no', $coa->batch_no), ['class' => 'form-control']) !!}
        </div>
    </div>
    <div class="col-md-3">
        <div class="form-group">
            {!! Form::label('report_no', __('certificate_of_analysis::lang.report_no')) !!}
            {!! Form::text('report_no', old('report_no', $coa->report_no), ['class' => 'form-control']) !!}
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="form-group">
            {!! Form::label('report_date', __('certificate_of_analysis::lang.report_date')) !!}
            {!! Form::text('report_date', old('report_date', ! empty($coa->report_date) ? \Carbon\Carbon::parse($coa->report_date)->format(session('business.date_format')) : null), ['class' => 'form-control datepicker', 'readonly']) !!}
        </div>
    </div>
</div>

<div class="form-group">
    {!! Form::label('footer_authorized_line', __('certificate_of_analysis::lang.footer_authorized_line')) !!}
    {!! Form::text('footer_authorized_line', old('footer_authorized_line', $coa->footer_authorized_line), ['class' => 'form-control']) !!}
</div>

<div class="form-group">
    <label>@lang('certificate_of_analysis::lang.key_results')</label>
    <div class="table-responsive">
        <table class="table table-bordered" id="coa_key_results_table">
            <thead>
                <tr>
                    <th style="width:33%">{{ __('certificate_of_analysis::lang.parameter') }}</th>
                    <th style="width:33%">{{ __('certificate_of_analysis::lang.specification') }}</th>
                    <th style="width:30%">{{ __('certificate_of_analysis::lang.result') }}</th>
                    <th style="width:4%"></th>
                </tr>
            </thead>
            <tbody id="coa_key_results_body">
                @foreach ($rows as $idx => $row)
                    <tr class="coa-row">
                        <td>
                            <input type="text" name="key_results[{{ $idx }}][parameter]" class="form-control" value="{{ old('key_results.'.$idx.'.parameter', $row['parameter'] ?? '') }}">
                        </td>
                        <td>
                            <input type="text" name="key_results[{{ $idx }}][specification]" class="form-control" value="{{ old('key_results.'.$idx.'.specification', $row['specification'] ?? '') }}">
                        </td>
                        <td>
                            <input type="text" name="key_results[{{ $idx }}][result]" class="form-control" value="{{ old('key_results.'.$idx.'.result', $row['result'] ?? '') }}">
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-danger btn-xs coa-remove-row" title="@lang('messages.delete')">&times;</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <button type="button" class="btn btn-default btn-sm" id="coa_add_row">
        <i class="fa fa-plus"></i> @lang('certificate_of_analysis::lang.add_row')
    </button>
</div>
