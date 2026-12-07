@php
    $total_amount = (float) $transaction->final_total;
    $payment_done = (float) $payments->sum('amount');
    $payment_due = $total_amount - $payment_done;

    if (in_array($transaction->type, ['sell_return', 'purchase_return', 'expense_refund'])) {
        $payment_due = -1 * $payment_due;
    }
@endphp
<div class="row">
    <div class="col-md-12">
        <div class="box box-solid m-0">
            <div class="box-header with-border" style="background-color: #d9edf7; padding: 8px 15px;">
                <h3 class="box-title" style="font-size: 16px; font-weight: 600; margin: 0;">@lang('lang_v1.payment_summary')</h3>
            </div>
            <div class="box-body" style="padding: 0;">
                <div class="row text-center" style="margin: 0;">
                    <div class="col-xs-4" style="padding: 15px 10px; border-right: 1px solid #ddd;">
                        <div style="font-weight: 600; margin-bottom: 8px;">@lang('sale.total_amount')</div>
                        <span class="display_currency text-primary" data-currency_symbol="true" style="font-size: 18px; font-weight: bold;">{{ $total_amount }}</span>
                    </div>
                    <div class="col-xs-4" style="padding: 15px 10px; border-right: 1px solid #ddd;">
                        <div style="font-weight: 600; margin-bottom: 8px;">@lang('lang_v1.payment_done')</div>
                        <span class="display_currency text-success" data-currency_symbol="true" style="font-size: 18px; font-weight: bold;">{{ $payment_done }}</span>
                    </div>
                    <div class="col-xs-4" style="padding: 15px 10px;">
                        <div style="font-weight: 600; margin-bottom: 8px;">@lang('purchase.payment_due')</div>
                        <span class="display_currency text-danger" data-currency_symbol="true" style="font-size: 18px; font-weight: bold;">{{ $payment_due }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<br>
