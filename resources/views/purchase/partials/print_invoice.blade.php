@php
    $custom_labels = $custom_labels ?? json_decode(session('business.custom_labels'), true);
    $location_details = $location_details ?? $purchase->location;
    $invoice_layout = $invoice_layout ?? null;

    $taxes = $taxes ?? collect();

    $is_purchase_order = $purchase->type == 'purchase_order';
    $doc_title = $is_purchase_order ? __('lang_v1.purchase_order') : 'Purchase';

    $buyer_name = $location_details->name ?? ($purchase->business->name ?? '');
    $buyer_address_parts = array_filter([
        $location_details->landmark ?? null,
        $location_details->city ?? null,
        $location_details->state ?? null,
        $location_details->country ?? null,
    ]);
    $buyer_address = implode(', ', $buyer_address_parts);
    $buyer_pin = $location_details->zip_code ?? '';
    $buyer_gstin = $purchase->business->tax_number_1 ?? '';
    $buyer_iec = $purchase->iec_no ?? ($purchase->business->iec_no ?? '');
    $buyer_email = $location_details->email ?? ($purchase->business->email ?? '');
    $buyer_phone = $location_details->mobile ?? ($location_details->alternate_number ?? '');

    $po_no = $is_purchase_order ? $purchase->ref_no : (!empty($purchase_order_nos) ? $purchase_order_nos : $purchase->ref_no);
    $date_format = session('business.date_format', 'd-m-Y');
    $po_date = !empty($purchase->transaction_date)
        ? \Carbon\Carbon::parse($purchase->transaction_date)->format($date_format)
        : '';
    $delivery_date = !empty($purchase->delivery_date)
        ? \Carbon\Carbon::parse($purchase->delivery_date)->format($date_format)
        : '';

    $payment_terms = '';
    if (!empty($purchase->pay_term_number) && !empty($purchase->pay_term_type)) {
        $payment_terms = $purchase->pay_term_number.' '.__('lang_v1.'.$purchase->pay_term_type);
    } elseif (!empty($purchase->contact->pay_term_number) && !empty($purchase->contact->pay_term_type)) {
        $payment_terms = $purchase->contact->pay_term_number.' '.__('lang_v1.'.$purchase->contact->pay_term_type);
    }

    $supplier = $purchase->contact;
    $supplier_name = $supplier->supplier_business_name ?? $supplier->name ?? '';
    $supplier_gstin = $supplier->tax_number ?? '';
    $supplier_contact_person = $supplier->name ?? '';
    $supplier_phone = $supplier->mobile ?? '';
    $supplier_email = $supplier->email ?? '';
    $supplier_pin = $supplier->zip_code ?? '';
    $supplier_state = $supplier->state ?? '';
    $supplier_state_code = $supplier->custom_field1 ?? '';

    $transport_mode = '';
    if (!empty($purchase->shipping_custom_field_1)) {
        $transport_mode = $purchase->shipping_custom_field_1;
    } elseif (!empty($purchase->shipping_details)) {
        $transport_mode = $purchase->shipping_details;
    }

    $terms_and_conditions = '';
    if (!empty($invoice_layout->footer_text)) {
        $terms_and_conditions = $invoice_layout->footer_text;
    } elseif (!empty($purchase->additional_notes)) {
        $terms_and_conditions = $purchase->additional_notes;
    } elseif (!empty($purchase->shipping_details)) {
        $terms_and_conditions = $purchase->shipping_details;
    }
    if (!empty($terms_and_conditions)) {
        $terms_and_conditions = html_entity_decode(strip_tags($terms_and_conditions), ENT_QUOTES, 'UTF-8');
    }

    $total_before_tax = 0;
    foreach ($purchase->purchase_lines as $purchase_line) {
        $total_before_tax += ($purchase_line->quantity * $purchase_line->purchase_price);
    }

    $discount_amount = 0;
    if (!empty($purchase->discount_amount)) {
        if ($purchase->discount_type == 'percentage') {
            $discount_amount = ($purchase->discount_amount / 100) * $total_before_tax;
        } else {
            $discount_amount = $purchase->discount_amount;
        }
    }

    $purchase_taxes = $purchase_taxes ?? [];

    $total_in_words = trim((string) ($total_in_words ?? ''));
    if ($total_in_words === '' && ! empty($purchase->final_total)) {
        $word_util = app(\App\Utils\TransactionUtil::class);
        $amount_for_words = (float) $purchase->final_total;
        $word_format = 'indian';
        if (! empty($invoice_layout->common_settings['num_to_word_format'])) {
            $word_format = $invoice_layout->common_settings['num_to_word_format'];
        }
        $total_in_words = trim((string) $word_util->numToWord($amount_for_words, null, $word_format));
        if ($total_in_words === '') {
            $total_in_words = trim((string) $word_util->numToWord($amount_for_words, null, 'indian'));
        }
    }

    $order_left_lines = [
        [__('lang_v1.po_no').':', $po_no],
        ['PO Date:', $po_date],
    ];

    $order_right_lines = [
        [__('lang_v1.delivery_date').':', $delivery_date],
        ['Payment Terms:', $payment_terms],
        ['Transport Mode:', $transport_mode],
    ];

    $buyer_lines = [
        ['Buyer / Factory Name:', $buyer_name],
        [__('business.address').':', $buyer_address],
        ['PIN Code:', $buyer_pin],
        [($purchase->business->tax_label_1 ?? 'GSTIN').':', $buyer_gstin],
        ['IEC No:', $buyer_iec],
        [__('business.email').':', $buyer_email],
        [__('lang_v1.contact_no').':', $buyer_phone],
    ];

    $supplier_lines = [
        ['Supplier Name:', $supplier_name],
        ['Supplier GSTIN:', $supplier_gstin],
        ['Contact Person:', $supplier_contact_person],
        [__('lang_v1.contact_no').':', $supplier_phone],
        [__('business.email').':', $supplier_email],
        ['PIN Code:', $supplier_pin],
        ['State / State Code:', trim($supplier_state.' '.$supplier_state_code)],
    ];
@endphp

<style type="text/css">
    .purchase-print-doc {
        font-size: 12px;
        color: #000;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .purchase-print-doc .ppd-header-box {
        width: 100%;
        border: 1px solid #000;
        margin-bottom: 0;
        padding: 10px 12px;
        box-sizing: border-box;
        text-align: center;
    }
    .purchase-print-doc .ppd-header-box .doc-heading {
        text-align: center;
        font-size: 20px;
        font-weight: bold;
        margin: 0 0 8px;
        text-transform: uppercase;
    }
    .purchase-print-doc .ppd-header-box .company-name {
        font-size: 16px;
        font-weight: bold;
        margin-bottom: 6px;
    }
    .purchase-print-doc .ppd-header-box .company-meta {
        line-height: 1.5;
        font-size: 11px;
    }
    .purchase-print-doc .ppd-table-outer {
        width: 100%;
        border: 1px solid #000;
        margin-bottom: 0;
        box-sizing: border-box;
    }
    .purchase-print-doc .ppd-detail-line {
        margin-bottom: 5px;
        line-height: 1.4;
        text-align: left;
    }
    .purchase-print-doc .ppd-detail-line strong {
        font-weight: bold;
        margin-right: 4px;
    }
    .purchase-print-doc table.ppd-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 0;
        table-layout: fixed;
        border: 0;
    }
    .purchase-print-doc table.ppd-table th,
    .purchase-print-doc table.ppd-table td {
        border: 1px solid #000;
        padding: 8px 10px;
        vertical-align: top;
        box-sizing: border-box;
    }
    .purchase-print-doc table.ppd-table tr > th:last-child,
    .purchase-print-doc table.ppd-table tr > td:last-child {
        border-right: 1px solid #000 !important;
    }
    .purchase-print-doc table.ppd-table th {
        font-weight: bold;
        color: #000;
        background: #f5f5f5;
    }
    .purchase-print-doc table.ppd-products-table thead th {
        text-align: center;
        color: #000 !important;
        font-weight: bold !important;
        background: #fff !important;
        white-space: nowrap;
        font-size: 11px;
        padding: 6px 4px;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    .purchase-print-doc table.ppd-products-table tbody td {
        font-size: 11px;
        padding: 6px 4px;
        vertical-align: middle;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }
    .purchase-print-doc table.ppd-products-table .col-num {
        text-align: center;
        white-space: nowrap;
    }
    .purchase-print-doc table.ppd-products-table .col-product {
        text-align: left;
    }
    .purchase-print-doc table.ppd-table thead th {
        text-align: center;
    }
    .purchase-print-doc .ppd-half {
        width: 50%;
    }
    .purchase-print-doc .ppd-half-header {
        width: 50%;
        text-align: center;
        font-weight: bold;
    }
    .purchase-print-doc td.ppd-party-cell {
        text-align: left;
        vertical-align: top;
    }
    .purchase-print-doc .party-block {
        text-align: left;
    }
    .purchase-print-doc .party-block .line {
        margin-bottom: 6px;
        text-align: left;
        line-height: 1.45;
        word-wrap: break-word;
        overflow-wrap: break-word;
        word-break: break-word;
    }
    .purchase-print-doc .party-block strong {
        display: inline;
        font-weight: bold;
        margin-right: 4px;
    }
    .purchase-print-doc .party-block .field-value {
        display: inline;
        word-wrap: break-word;
        overflow-wrap: break-word;
        word-break: break-word;
    }
    .purchase-print-doc th.terms-header {
        text-align: left !important;
    }
    .purchase-print-doc td.terms-box {
        min-height: 120px;
        text-align: left !important;
        width: 50%;
        max-width: 50%;
        overflow: hidden;
        word-wrap: break-word;
        overflow-wrap: anywhere;
        word-break: break-word;
    }
    .purchase-print-doc .terms-content {
        display: block;
        width: 100%;
        max-width: 100%;
        overflow: hidden;
        text-align: left !important;
        word-wrap: break-word;
        overflow-wrap: anywhere;
        word-break: break-word;
        white-space: pre-wrap;
        box-sizing: border-box;
    }
    .purchase-print-doc .amount-in-words {
        display: block;
        width: 100%;
        max-width: 100%;
        overflow: hidden;
        text-align: left !important;
        word-wrap: break-word;
        overflow-wrap: anywhere;
        word-break: break-word;
        white-space: pre-wrap;
        box-sizing: border-box;
    }
    .purchase-print-doc .ppd-amount-words-block {
        text-align: left !important;
        line-height: 1.45;
        word-wrap: break-word;
        overflow-wrap: break-word;
        word-break: break-word;
        padding: 8px 10px;
    }
    .purchase-print-doc .ppd-signatory-label {
        font-weight: bold;
        margin-top: 56px;
        padding-top: 4px;
        text-align: left !important;
    }
    .purchase-print-doc table.ppd-split-table td.totals-wrap {
        width: 50%;
        max-width: 50%;
        overflow: hidden;
    }
    .purchase-print-doc .totals-wrap {
        text-align: center;
        padding: 0 !important;
        border-right: 1px solid #000 !important;
    }
    .purchase-print-doc .totals-table {
        width: 100%;
        border-collapse: collapse;
        margin: 0;
        border: 0;
    }
    .purchase-print-doc .totals-table th,
    .purchase-print-doc .totals-table td {
        border: 1px solid #000;
        padding: 6px 8px;
        text-align: center;
        font-weight: bold;
    }
    .purchase-print-doc .totals-table td.amount {
        white-space: nowrap;
    }
    .purchase-print-doc .ppd-footer-half {
        width: 50%;
        text-align: left;
    }
    @media print {
        .purchase-print-doc {
            display: flex !important;
            flex-direction: column !important;
            gap: 10px !important;
        }
        .purchase-print-doc .ppd-header-box,
        .purchase-print-doc .ppd-table-outer {
            border: 1px solid #000 !important;
            margin-bottom: 0 !important;
        }
        .purchase-print-doc table.ppd-table th,
        .purchase-print-doc table.ppd-table td {
            border: 1px solid #000 !important;
        }
        .purchase-print-doc table.ppd-table tr > th:last-child,
        .purchase-print-doc table.ppd-table tr > td:last-child {
            border-right: 1px solid #000 !important;
        }
        .purchase-print-doc table.ppd-products-table thead th {
            color: #000 !important;
            font-weight: bold !important;
            background: #fff !important;
        }
        .purchase-print-doc td.terms-box,
        .purchase-print-doc th.terms-header,
        .purchase-print-doc .terms-content,
        .purchase-print-doc .ppd-amount-words-block,
        .purchase-print-doc .ppd-signatory-label,
        .purchase-print-doc .amount-in-words {
            text-align: left !important;
            overflow: hidden !important;
            word-break: break-word !important;
            overflow-wrap: anywhere !important;
        }
    }
</style>

<div class="purchase-print-doc">
    <div class="ppd-header-box">
        <div class="doc-heading">{{ $doc_title }}</div>
        @if(!empty($buyer_name))
            <div class="company-name">{{ $buyer_name }}</div>
        @endif
        <div class="company-meta">
            @if(!empty($buyer_address))
                {{ $buyer_address }}@if(!empty($buyer_pin)), PIN: {{ $buyer_pin }}@endif<br>
            @endif
            @if(!empty($buyer_phone))
                @lang('lang_v1.contact_no'): {{ $buyer_phone }}@if(!empty($buyer_email)) | @lang('business.email'): {{ $buyer_email }}@endif<br>
            @elseif(!empty($buyer_email))
                @lang('business.email'): {{ $buyer_email }}<br>
            @endif
            @if(!empty($buyer_gstin))
                {{ $purchase->business->tax_label_1 ?? 'GSTIN' }}: {{ $buyer_gstin }}<br>
            @endif
            @if(!empty($buyer_iec))
                IEC No: {{ $buyer_iec }}
            @endif
        </div>
    </div>

    <div class="ppd-table-outer">
    <table class="ppd-table ppd-split-table">
        <tr>
            <td class="ppd-half ppd-party-cell">
                @foreach($order_left_lines as $line)
                    <div class="ppd-detail-line">
                        <strong>{{ $line[0] }}</strong>
                        @if(!empty(trim((string) ($line[1] ?? ''))))
                            <span>{{ $line[1] }}</span>
                        @endif
                    </div>
                @endforeach
            </td>
            <td class="ppd-half ppd-party-cell">
                @foreach($order_right_lines as $line)
                    <div class="ppd-detail-line">
                        <strong>{{ $line[0] }}</strong>
                        @if(!empty(trim((string) ($line[1] ?? ''))))
                            <span>{{ $line[1] }}</span>
                        @endif
                    </div>
                @endforeach
            </td>
        </tr>
    </table>
    </div>

    <div class="ppd-table-outer">
    <table class="ppd-table ppd-split-table">
        <tr>
            <th class="ppd-half-header">Buyer / Factory</th>
            <th class="ppd-half-header">@lang('purchase.supplier')</th>
        </tr>
        <tr>
            <td class="ppd-half ppd-party-cell">
                <div class="party-block">
                    @foreach($buyer_lines as $line)
                        <div class="line">
                            <strong>{{ $line[0] }}</strong>
                            @if(!empty(trim((string) ($line[1] ?? ''))))
                                <span class="field-value"> {{ $line[1] }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </td>
            <td class="ppd-half ppd-party-cell">
                <div class="party-block">
                    @foreach($supplier_lines as $line)
                        <div class="line">
                            <strong>{{ $line[0] }}</strong>
                            @if(!empty(trim((string) ($line[1] ?? ''))))
                                <span class="field-value"> {{ $line[1] }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </td>
        </tr>
    </table>
    </div>

    <div class="ppd-table-outer">
    <table class="ppd-table ppd-products-table">
        @if($is_purchase_order)
        <colgroup>
            <col style="width: 5%;">
            <col style="width: 26%;">
            <col style="width: 9%;">
            <col style="width: 8%;">
            <col style="width: 8%;">
            <col style="width: 10%;">
            <col style="width: 8%;">
            <col style="width: 10%;">
            <col style="width: 16%;">
        </colgroup>
        @else
        <colgroup>
            <col style="width: 5%;">
            <col style="width: 30%;">
            <col style="width: 10%;">
            <col style="width: 10%;">
            <col style="width: 10%;">
            <col style="width: 8%;">
            <col style="width: 10%;">
            <col style="width: 12%;">
        </colgroup>
        @endif
        <thead>
            <tr>
                <th>@lang('S.No.')</th>
                <th>@lang('product.product_name')</th>
                <th>@lang('HSN/SAC')</th>
                @if($is_purchase_order)
                    <th>Rem. Qty</th>
                @endif
                <th>Quantity</th>
                <th>@lang('sale.unit_price')</th>
                <th>@lang('receipt.discount')</th>
                <th>@lang('sale.tax')</th>
                <th>@lang('sale.subtotal')</th>
            </tr>
        </thead>
        <tbody>
            @foreach($purchase->purchase_lines as $purchase_line)
                <tr>
                    <td class="col-num">{{ $loop->iteration }}</td>
                    <td class="col-product">
                        {{ $purchase_line->product->name }}
                        @if($purchase_line->product->type == 'variable')
                            - {{ $purchase_line->variations->product_variation->name }}
                            - {{ $purchase_line->variations->name }}
                        @endif
                    </td>
                    <td class="col-num">{{ $purchase_line->product->hsn_code ?? $purchase_line->product->hsn ?? $purchase_line->product->sku ?? $purchase_line->variations->sub_sku ?? '-' }}</td>
                    @if($is_purchase_order)
                        <td class="col-num">
                            <span class="display_currency" data-is_quantity="true" data-currency_symbol="false">{{ $purchase_line->quantity - $purchase_line->po_quantity_purchased }}</span>
                            @if(!empty($purchase_line->sub_unit))
                                {{ $purchase_line->sub_unit->short_name }}
                            @else
                                {{ $purchase_line->product->unit->short_name }}
                            @endif
                        </td>
                    @endif
                    <td class="col-num">
                        <span class="display_currency" data-is_quantity="true" data-currency_symbol="false">{{ $purchase_line->quantity }}</span>
                        @if(!empty($purchase_line->sub_unit))
                            {{ $purchase_line->sub_unit->short_name }}
                        @else
                            {{ $purchase_line->product->unit->short_name }}
                        @endif
                    </td>
                    <td class="col-num"><span class="display_currency" data-currency_symbol="true">{{ $purchase_line->pp_without_discount }}</span></td>
                    <td class="col-num"><span class="display_currency">{{ $purchase_line->discount_percent }}</span> %</td>
                    <td class="col-num">
                        <span class="display_currency" data-currency_symbol="true">{{ $purchase_line->item_tax * $purchase_line->quantity }}</span>
                        @if(!empty($purchase_line->tax_id) && !empty($taxes[$purchase_line->tax_id]))
                            <br><small>{{ $taxes[$purchase_line->tax_id] }}</small>
                        @endif
                    </td>
                    <td class="col-num"><span class="display_currency" data-currency_symbol="true">{{ $purchase_line->purchase_price_inc_tax * $purchase_line->quantity }}</span></td>
                </tr>
            @endforeach
        </tbody>
    </table>
    </div>

    <div class="ppd-table-outer">
    <table class="ppd-table">
        <tr>
            <td class="ppd-amount-words-block">
                <strong>Amount in words:</strong>
                @if($total_in_words !== '')
                    <span class="amount-in-words">{{ ucfirst($total_in_words) }} only</span>
                @else
                    <span class="amount-in-words">--</span>
                @endif
            </td>
        </tr>
    </table>
    </div>

    <div class="ppd-table-outer">
    <table class="ppd-table ppd-split-table">
        <tr>
            <th class="ppd-half-header terms-header">@lang('lang_v1.terms_conditions')</th>
            <th class="ppd-half-header">Charges &amp; Total</th>
        </tr>
        <tr>
            <td class="ppd-half ppd-party-cell terms-box" align="left" style="text-align: left !important;">
                <div class="terms-content" style="text-align: left !important;">
                    @if(!empty($terms_and_conditions))
                        {!! nl2br(e($terms_and_conditions)) !!}
                    @else
                        --
                    @endif
                </div>
                <div class="ppd-signatory-label">@lang('lang_v1.authorized_signatory')</div>
            </td>
            <td class="ppd-half totals-wrap">
                <table class="totals-table">
                    <tr>
                        <th>@lang('purchase.net_total_amount')</th>
                        <td class="amount">
                            <span class="display_currency" data-currency_symbol="true">{{ $total_before_tax }}</span>
                        </td>
                    </tr>
                    @if($discount_amount > 0)
                        <tr>
                            <th>@lang('purchase.discount') (-)</th>
                            <td class="amount">
                                <span class="display_currency" data-currency_symbol="true">{{ $discount_amount }}</span>
                            </td>
                        </tr>
                    @endif
                    @if(!empty($purchase_taxes))
                        @foreach($purchase_taxes as $tax_name => $tax_value)
                            <tr>
                                <th>{{ $tax_name }} (+)</th>
                                <td class="amount">
                                    <span class="display_currency" data-currency_symbol="true">{{ $tax_value }}</span>
                                </td>
                            </tr>
                        @endforeach
                    @elseif(!empty($purchase->tax_amount))
                        <tr>
                            <th>@lang('purchase.purchase_tax') (+)</th>
                            <td class="amount">
                                <span class="display_currency" data-currency_symbol="true">{{ $purchase->tax_amount }}</span>
                            </td>
                        </tr>
                    @endif
                    <tr>
                        <th>@lang('sale.shipping_charges') (+)</th>
                        <td class="amount">
                            <span class="display_currency" data-currency_symbol="true">{{ $purchase->shipping_charges }}</span>
                        </td>
                    </tr>
                    @foreach([1, 2, 3, 4] as $i)
                        @php
                            $exp_key = 'additional_expense_key_'.$i;
                            $exp_val = 'additional_expense_value_'.$i;
                        @endphp
                        @if(!empty($purchase->$exp_val) && !empty($purchase->$exp_key))
                            <tr>
                                <th>{{ $purchase->$exp_key }} (+)</th>
                                <td class="amount">
                                    <span class="display_currency" data-currency_symbol="true">{{ $purchase->$exp_val }}</span>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                    <tr>
                        <th style="font-size: 13px;">@lang('purchase.purchase_total')</th>
                        <td class="amount" style="font-size: 13px;">
                            <strong><span class="display_currency" data-currency_symbol="true">{{ $purchase->final_total }}</span></strong>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
    </div>

    @if(!empty($purchase->shipping_address) || !empty($purchase->delivered_to))
        <div class="ppd-table-outer">
        <table class="ppd-table ppd-split-table">
            <tr>
                @if(!empty($purchase->shipping_address))
                    <td class="ppd-footer-half">
                        <strong>@lang('lang_v1.shipping_address')</strong><br>
                        @if(method_exists($purchase, 'shipping_address') && !empty($purchase->shipping_address()))
                            {{ $purchase->shipping_address() }}
                        @else
                            {{ $purchase->shipping_address }}
                        @endif
                    </td>
                @endif
                @if(!empty($purchase->delivered_to))
                    <td class="ppd-footer-half">
                        <strong>@lang('lang_v1.delivered_to')</strong><br>
                        {{ $purchase->delivered_to }}
                    </td>
                @endif
            </tr>
        </table>
        </div>
    @endif
</div>
