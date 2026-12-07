@php
    $purchase = $purchase ?? null;
    $custom_labels = $custom_labels ?? json_decode(session('business.custom_labels'), true);
    $shipping_statuses = $shipping_statuses ?? [];
    $currency_precision = $currency_precision ?? session('business.currency_precision', 2);

    $shipping_details_label = ! empty($custom_labels['purchase_shipping']['custom_field_1'])
        ? $custom_labels['purchase_shipping']['custom_field_1']
        : __('sale.shipping_details');

    $shipping_charges_value = 0;
    if (! empty($purchase) && ! empty($currency_details)) {
        $shipping_charges_value = number_format(
            $purchase->shipping_charges / $purchase->exchange_rate,
            $currency_precision,
            $currency_details->decimal_separator,
            $currency_details->thousand_separator
        );
    } elseif (! empty($currency_details)) {
        $shipping_charges_value = number_format(
            0,
            $currency_precision,
            $currency_details->decimal_separator,
            $currency_details->thousand_separator
        );
    }
@endphp

<div class="row">
    <div class="col-md-4">
        <div class="form-group">
            {!! Form::label('shipping_details', $shipping_details_label . ':') !!}
            {!! Form::textarea('shipping_details', $purchase?->shipping_details, ['class' => 'form-control', 'placeholder' => $shipping_details_label, 'rows' => 3]); !!}
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            {!! Form::label('shipping_address', __('lang_v1.shipping_address') . ':') !!}
            {!! Form::textarea('shipping_address', $purchase?->shipping_address, ['class' => 'form-control', 'placeholder' => __('lang_v1.shipping_address'), 'rows' => 3]); !!}
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            {!! Form::label('shipping_charges', '(+) ' . __('purchase.additional_shipping_charges') . ':') !!}
            <div class="input-group">
                <span class="input-group-addon">
                    <i class="fa fa-truck"></i>
                </span>
                {!! Form::text('shipping_charges', $shipping_charges_value, ['class' => 'form-control input_number', 'id' => 'shipping_charges', 'placeholder' => __('purchase.additional_shipping_charges')]); !!}
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-4">
        <div class="form-group">
            {!! Form::label('shipping_status', __('lang_v1.shipping_status') . ':') !!}
            {!! Form::select('shipping_status', $shipping_statuses, $purchase?->shipping_status, ['class' => 'form-control select2', 'placeholder' => __('messages.please_select')]); !!}
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            {!! Form::label('delivered_to', __('lang_v1.delivered_to') . ':') !!}
            {!! Form::text('delivered_to', $purchase?->delivered_to, ['class' => 'form-control', 'placeholder' => __('lang_v1.delivered_to')]); !!}
        </div>
    </div>
    @php
        $shipping_custom_label_2 = ! empty($custom_labels['purchase_shipping']['custom_field_2']) ? $custom_labels['purchase_shipping']['custom_field_2'] : '';
        $is_shipping_custom_field_2_required = ! empty($custom_labels['purchase_shipping']['is_custom_field_2_required']) && $custom_labels['purchase_shipping']['is_custom_field_2_required'] == 1;
        $shipping_custom_label_3 = ! empty($custom_labels['purchase_shipping']['custom_field_3']) ? $custom_labels['purchase_shipping']['custom_field_3'] : '';
        $is_shipping_custom_field_3_required = ! empty($custom_labels['purchase_shipping']['is_custom_field_3_required']) && $custom_labels['purchase_shipping']['is_custom_field_3_required'] == 1;
        $shipping_custom_label_4 = ! empty($custom_labels['purchase_shipping']['custom_field_4']) ? $custom_labels['purchase_shipping']['custom_field_4'] : '';
        $is_shipping_custom_field_4_required = ! empty($custom_labels['purchase_shipping']['is_custom_field_4_required']) && $custom_labels['purchase_shipping']['is_custom_field_4_required'] == 1;
        $shipping_custom_label_5 = ! empty($custom_labels['purchase_shipping']['custom_field_5']) ? $custom_labels['purchase_shipping']['custom_field_5'] : '';
        $is_shipping_custom_field_5_required = ! empty($custom_labels['purchase_shipping']['is_custom_field_5_required']) && $custom_labels['purchase_shipping']['is_custom_field_5_required'] == 1;
    @endphp
    @if(!empty($custom_labels['purchase_shipping']['custom_field_1']) && $shipping_details_label !== $custom_labels['purchase_shipping']['custom_field_1'])
        @php
            $label_1 = $custom_labels['purchase_shipping']['custom_field_1'] . ':';
            if (! empty($custom_labels['purchase_shipping']['is_custom_field_1_required'])) {
                $label_1 .= '*';
            }
        @endphp
        <div class="col-md-4">
            <div class="form-group">
                {!! Form::label('shipping_custom_field_1', $label_1) !!}
                {!! Form::text('shipping_custom_field_1', $purchase?->shipping_custom_field_1, ['class' => 'form-control', 'placeholder' => $custom_labels['purchase_shipping']['custom_field_1'], 'required' => ! empty($custom_labels['purchase_shipping']['is_custom_field_1_required'])]); !!}
            </div>
        </div>
    @endif
    @if(!empty($shipping_custom_label_2))
        @php
            $label_2 = $shipping_custom_label_2 . ':';
            if ($is_shipping_custom_field_2_required) {
                $label_2 .= '*';
            }
        @endphp
        <div class="col-md-4">
            <div class="form-group">
                {!! Form::label('shipping_custom_field_2', $label_2) !!}
                {!! Form::text('shipping_custom_field_2', $purchase?->shipping_custom_field_2, ['class' => 'form-control', 'placeholder' => $shipping_custom_label_2, 'required' => $is_shipping_custom_field_2_required]); !!}
            </div>
        </div>
    @endif
    @if(!empty($shipping_custom_label_3))
        @php
            $label_3 = $shipping_custom_label_3 . ':';
            if ($is_shipping_custom_field_3_required) {
                $label_3 .= '*';
            }
        @endphp
        <div class="col-md-4">
            <div class="form-group">
                {!! Form::label('shipping_custom_field_3', $label_3) !!}
                {!! Form::text('shipping_custom_field_3', $purchase?->shipping_custom_field_3, ['class' => 'form-control', 'placeholder' => $shipping_custom_label_3, 'required' => $is_shipping_custom_field_3_required]); !!}
            </div>
        </div>
    @endif
    @if(!empty($shipping_custom_label_4))
        @php
            $label_4 = $shipping_custom_label_4 . ':';
            if ($is_shipping_custom_field_4_required) {
                $label_4 .= '*';
            }
        @endphp
        <div class="col-md-4">
            <div class="form-group">
                {!! Form::label('shipping_custom_field_4', $label_4) !!}
                {!! Form::text('shipping_custom_field_4', $purchase?->shipping_custom_field_4, ['class' => 'form-control', 'placeholder' => $shipping_custom_label_4, 'required' => $is_shipping_custom_field_4_required]); !!}
            </div>
        </div>
    @endif
    @if(!empty($shipping_custom_label_5))
        @php
            $label_5 = $shipping_custom_label_5 . ':';
            if ($is_shipping_custom_field_5_required) {
                $label_5 .= '*';
            }
        @endphp
        <div class="col-md-4">
            <div class="form-group">
                {!! Form::label('shipping_custom_field_5', $label_5) !!}
                {!! Form::text('shipping_custom_field_5', $purchase?->shipping_custom_field_5, ['class' => 'form-control', 'placeholder' => $shipping_custom_label_5, 'required' => $is_shipping_custom_field_5_required]); !!}
            </div>
        </div>
    @endif
</div>
