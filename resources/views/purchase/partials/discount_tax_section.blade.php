@php
    $transaction = $transaction ?? null;
    $discount_type = old('discount_type', $transaction->discount_type ?? '');
    $discount_amount_value = old('discount_amount', 0);

    if ($transaction && $discount_amount_value === 0 && $transaction->discount_amount) {
        if ($transaction->discount_type == 'fixed') {
            $discount_amount_value = number_format(
                $transaction->discount_amount / $transaction->exchange_rate,
                $currency_precision ?? session('business.currency_precision', 2),
                $currency_details->decimal_separator ?? '.',
                $currency_details->thousand_separator ?? ','
            );
        } else {
            $discount_amount_value = number_format(
                $transaction->discount_amount,
                $currency_precision ?? session('business.currency_precision', 2),
                $currency_details->decimal_separator ?? '.',
                $currency_details->thousand_separator ?? ','
            );
        }
    }

    $tax_amount_value = old('tax_amount', $transaction->tax_amount ?? 0);
    $additional_notes_value = old('additional_notes', $transaction->additional_notes ?? null);
@endphp

@component('components.widget', ['class' => 'box-primary'])
    <div class="row">
        <div class="col-sm-12">
            <table class="table no-border">
                <tr>
                    <td class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('discount_type', __('purchase.discount_type') . ':') !!}
                            {!! Form::select(
                                'discount_type',
                                ['' => __('lang_v1.none'), 'fixed' => __('lang_v1.fixed'), 'percentage' => __('lang_v1.percentage')],
                                $discount_type,
                                ['class' => 'form-control select2', 'placeholder' => __('messages.please_select')]
                            ) !!}
                        </div>
                    </td>
                    <td class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('discount_amount', __('purchase.discount_amount') . ':') !!}
                            {!! Form::text('discount_amount', $discount_amount_value, ['class' => 'form-control input_number', 'required']) !!}
                        </div>
                    </td>
                    <td class="col-md-3">&nbsp;</td>
                    <td class="col-md-3">
                        <b>@lang('purchase.discount'):</b>(-)
                        <span id="discount_calculated_amount" class="display_currency">0</span>
                    </td>
                </tr>
                <tr>
                    <td>
                        <div class="form-group">
                            {!! Form::label('tax_id', __('sale.order_tax') . ':') !!}
                            <select name="tax_id" id="tax_id" class="form-control select2" placeholder="'Please Select'">
                                <option value="" data-tax_amount="0" data-tax_type="fixed" @if(empty($transaction) || empty($transaction->tax_id)) selected @endif>@lang('lang_v1.none')</option>
                                @foreach($taxes as $tax)
                                    <option value="{{ $tax->id }}"
                                        data-tax_amount="{{ $tax->amount }}"
                                        data-tax_type="{{ $tax->calculation_type }}"
                                        @if(!empty($transaction) && $transaction->tax_id == $tax->id) selected @endif>
                                        {{ $tax->name }}
                                    </option>
                                @endforeach
                            </select>
                            {!! Form::hidden('tax_amount', $tax_amount_value, ['id' => 'tax_amount']) !!}
                        </div>
                    </td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>
                        <b>@lang('sale.order_tax'):</b>(+)
                        <span id="tax_calculated_amount" class="display_currency">0</span>
                    </td>
                </tr>
                <tr>
                    <td colspan="4">
                        <div class="form-group">
                            {!! Form::label('additional_notes', __('purchase.additional_notes')) !!}
                            {!! Form::textarea('additional_notes', $additional_notes_value, ['class' => 'form-control', 'rows' => 3]) !!}
                        </div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
@endcomponent
