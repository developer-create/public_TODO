@php
    $default_iec_no = $default_iec_no ?? optional(\App\Business::find(session('business.id')))->iec_no ?? '';
    $iec_no_value = $iec_no ?? optional($transaction ?? null)->iec_no ?? $default_iec_no;
@endphp
<div class="col-sm-3">
    <div class="form-group">
        {!! Form::label('iec_no', __('lang_v1.iec_no') . ':') !!}
        {!! Form::text('iec_no', $iec_no_value, ['class' => 'form-control', 'placeholder' => __('lang_v1.iec_no')]); !!}
    </div>
</div>
