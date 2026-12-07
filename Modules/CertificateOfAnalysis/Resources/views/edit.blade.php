@extends('layouts.app')

@section('title', __('messages.edit'))

@section('content')

<section class="content-header">
    <h1>@lang('messages.edit') — {{ $coa->product_name }}</h1>
</section>

<section class="content">
    {!! Form::model($coa, ['route' => ['certificate_of_analysis.update', $coa->id], 'method' => 'put', 'id' => 'coa_form']) !!}
        @component('components.widget', ['class' => 'box-primary'])
            @include('certificate_of_analysis::partials.form', ['coa' => $coa])
        @endcomponent

        <button type="submit" class="btn btn-primary">@lang('messages.update')</button>
        <a href="{{ route('certificate_of_analysis.show', $coa->id) }}" class="btn btn-default">@lang('messages.cancel')</a>
    {!! Form::close() !!}
</section>

@endsection

@section('javascript')
<script type="text/javascript">
$(document).ready(function () {
    $('#coa_form').validate();
    if (typeof datepicker_date_format !== 'undefined') {
        $('.datepicker').datepicker({ autoclose: true, format: datepicker_date_format, todayHighlight: true });
    } else {
        $('.datepicker').datepicker({ autoclose: true, format: 'dd/mm/yyyy', todayHighlight: true });
    }

    $('#coa_add_row').on('click', function () {
        var tbody = $('#coa_key_results_body');
        var n = tbody.find('tr').length;
        var row = $('<tr class="coa-row">' +
            '<td><input type="text" name="key_results[' + n + '][parameter]" class="form-control"></td>' +
            '<td><input type="text" name="key_results[' + n + '][specification]" class="form-control"></td>' +
            '<td><input type="text" name="key_results[' + n + '][result]" class="form-control"></td>' +
            '<td class="text-center"><button type="button" class="btn btn-danger btn-xs coa-remove-row">&times;</button></td>' +
            '</tr>');
        tbody.append(row);
    });

    $(document).on('click', '.coa-remove-row', function () {
        var tbody = $('#coa_key_results_body');
        if (tbody.find('tr').length > 1) {
            $(this).closest('tr').remove();
        }
    });
});
</script>
@endsection
