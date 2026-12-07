@php
    $util = app(\App\Utils\TransactionUtil::class);

    $totals_taxable_uf = 0;
    $totals_gst_uf = 0;

    $invoice_left = [];
    $invoice_number_label = strip_tags($receipt_details->invoice_no_prefix ?? '');
    if ($invoice_number_label === '') {
        $invoice_number_label = strip_tags(__('sale.invoice_no'));
    }
    $invoice_no_display = trim($receipt_details->invoice_no ?? '');
    $invoice_left[] = [$invoice_number_label, $invoice_no_display];

    $company_name_header = trim(strip_tags($receipt_details->business_name ?? ''));
    if ($company_name_header === '') {
        $company_name_header = trim(strip_tags($receipt_details->registered_business_name ?? ''));
    }
    if ($company_name_header === '') {
        $company_name_header = trim(strip_tags($receipt_details->display_name ?? ''));
    }

    for ($i = 1; $i <= 4; $i++) {
        $label = $receipt_details->{'sell_custom_field_'.$i.'_label'} ?? null;
        $value = $receipt_details->{'sell_custom_field_'.$i.'_value'} ?? null;
        if (! empty($label)) {
            $invoice_left[] = [strip_tags($label), $value ?? ''];
        }
    }

    $invoice_right = [];
    if (! empty($receipt_details->date_label) || ! empty($receipt_details->invoice_date)) {
        $invoice_right[] = [strip_tags($receipt_details->date_label ?? 'Date'), $receipt_details->invoice_date ?? ''];
    }
    if (! empty($receipt_details->due_date_label) && ! empty($receipt_details->due_date)) {
        $invoice_right[] = [strip_tags($receipt_details->due_date_label), $receipt_details->due_date];
    }
    if (! empty($receipt_details->delivered_to)) {
        $invoice_right[] = [strip_tags(__('lang_v1.delivered_to')), $receipt_details->delivered_to];
    }
    for ($i = 1; $i <= 5; $i++) {
        $label = $receipt_details->{'shipping_custom_field_'.$i.'_label'} ?? null;
        $value = $receipt_details->{'shipping_custom_field_'.$i.'_value'} ?? null;
        if (! empty($label)) {
            $invoice_right[] = [strip_tags($label), $value ?? ''];
        }
    }

    $ship_to_html = '';
    if (! empty($receipt_details->shipping_address)) {
        $ship_to_html = nl2br(e($receipt_details->shipping_address));
    }

    $terms_and_conditions = trim((string) ($receipt_details->shipping_details ?? ''));

    $sell_note = trim((string) ($receipt_details->additional_notes ?? ''));
    $total_in_words = $receipt_details->total_in_words ?? '';
    if (empty($total_in_words) && ! empty($receipt_details->total_unformatted)) {
        $total_in_words = $util->numToWord($receipt_details->total_unformatted, null, 'indian');
    }

    $plain_amount = function ($value) {
        if ($value === null || $value === '') {
            return $value;
        }
        $text = html_entity_decode(strip_tags((string) $value), ENT_QUOTES, 'UTF-8');
        $text = preg_replace('/[\x{20B9}₹$€£¥]|Rs\.?\s*|INR\s*/iu', '', $text);

        return trim(preg_replace('/\s+/', ' ', $text));
    };

    $total_items_count = $receipt_details->total_items ?? count($receipt_details->lines ?? []);

    $footer_text = '';
    if (! empty($receipt_details->footer_text)) {
        $footer_text = html_entity_decode(strip_tags($receipt_details->footer_text), ENT_QUOTES, 'UTF-8');
    }
@endphp

<style type="text/css">
    .sell-tax-invoice-doc {
        font-size: 12px;
        color: #000;
        font-family: DejaVu Sans, sans-serif;
    }
    .sell-tax-invoice-doc .doc-heading {
        text-align: center;
        font-size: 20px;
        font-weight: bold;
        margin: 0 0 8px;
        text-transform: uppercase;
    }
    .sell-tax-invoice-doc .company-header-box {
        text-align: center;
        border: 1px solid #000;
        padding: 10px 12px;
        margin-bottom: 10px;
    }
    .sell-tax-invoice-doc .company-name {
        font-size: 16px;
        font-weight: bold;
        margin-bottom: 6px;
    }
    .sell-tax-invoice-doc .company-meta {
        line-height: 1.5;
        font-size: 11px;
    }
    .sell-tax-invoice-doc .sti-table-outer {
        width: 100%;
        border: 1px solid #000;
        margin-bottom: 10px;
        box-sizing: border-box;
    }
    .sell-tax-invoice-doc table.sti-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 0;
        table-layout: fixed;
        border: 0;
    }
    .sell-tax-invoice-doc table.sti-table th,
    .sell-tax-invoice-doc table.sti-table td {
        border: 1px solid #000;
        padding: 8px 10px;
        vertical-align: top;
        box-sizing: border-box;
    }
    .sell-tax-invoice-doc table.sti-products-table thead th {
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
    .sell-tax-invoice-doc table.sti-products-table tbody td {
        font-size: 11px;
        padding: 6px 4px;
        vertical-align: middle;
        word-wrap: break-word;
    }
    .sell-tax-invoice-doc table.sti-products-table .col-num {
        text-align: center;
    }
    .sell-tax-invoice-doc table.sti-products-table .col-product {
        text-align: left;
    }
    .sell-tax-invoice-doc table.sti-products-table .col-amount {
        text-align: right;
        white-space: nowrap;
    }
    .sell-tax-invoice-doc .sti-half {
        width: 50%;
    }
    .sell-tax-invoice-doc .sti-half-header {
        width: 50%;
        text-align: left;
        font-weight: bold;
    }
    .sell-tax-invoice-doc td.sti-party-cell {
        text-align: left;
        vertical-align: top;
    }
    .sell-tax-invoice-doc .party-block .line {
        margin-bottom: 6px;
        line-height: 1.45;
        word-wrap: break-word;
    }
    .sell-tax-invoice-doc .party-block strong {
        font-weight: bold;
    }
    .sell-tax-invoice-doc .detail-line {
        margin-bottom: 5px;
        line-height: 1.4;
    }
    .sell-tax-invoice-doc .detail-line strong {
        font-weight: bold;
        margin-right: 4px;
    }
    .sell-tax-invoice-doc table.sti-footer-split td.sti-footer-left {
        vertical-align: top;
        text-align: left;
    }
    .sell-tax-invoice-doc table.sti-footer-split td.sti-totals-wrap {
        padding: 0 !important;
        vertical-align: top;
    }
    .sell-tax-invoice-doc .sign-box {
        border: 1px solid #000;
        padding: 12px 10px;
        text-align: center;
        margin-bottom: 8px;
        min-height: 48px;
    }
    .sell-tax-invoice-doc .sign-box .amount {
        font-size: 14px;
        font-weight: bold;
        color: #000;
    }
    .sell-tax-invoice-doc .signatory-label {
        font-weight: bold;
        margin-top: 36px;
        padding-top: 4px;
    }
    .sell-tax-invoice-doc .sti-totals-table {
        width: 100%;
        border-collapse: collapse;
        margin: 0;
        border: 0;
    }
    .sell-tax-invoice-doc .sti-totals-table th,
    .sell-tax-invoice-doc .sti-totals-table td {
        border: 1px solid #000;
        padding: 6px 8px;
        font-weight: bold;
        color: #000;
    }
    .sell-tax-invoice-doc .sti-totals-table th {
        text-align: left;
        width: 55%;
        font-weight: bold;
    }
    .sell-tax-invoice-doc .sti-totals-table td.amount {
        text-align: right;
        white-space: nowrap;
    }
    .sell-tax-invoice-doc .sti-totals-table tr.sti-total-final th,
    .sell-tax-invoice-doc .sti-totals-table tr.sti-total-final td {
        font-size: 13px;
    }
    .sell-tax-invoice-doc td.sti-totals-wrap .sti-totals-table tr:first-child th,
    .sell-tax-invoice-doc td.sti-totals-wrap .sti-totals-table tr:first-child td {
        border-top: none;
    }
    .sell-tax-invoice-doc td.sti-totals-wrap .sti-totals-table tr:last-child th,
    .sell-tax-invoice-doc td.sti-totals-wrap .sti-totals-table tr:last-child td {
        border-bottom: none;
    }
    .sell-tax-invoice-doc td.sti-totals-wrap .sti-totals-table th:first-child,
    .sell-tax-invoice-doc td.sti-totals-wrap .sti-totals-table td:first-child {
        border-left: none;
    }
    .sell-tax-invoice-doc td.sti-totals-wrap .sti-totals-table th:last-child,
    .sell-tax-invoice-doc td.sti-totals-wrap .sti-totals-table td:last-child {
        border-right: none;
    }
    .sell-tax-invoice-doc .amount-in-words {
        margin-top: 10px;
        text-align: left;
        line-height: 1.45;
        word-wrap: break-word;
    }
    .sell-tax-invoice-doc .sti-amount-words-row td {
        padding: 8px 10px;
        font-size: 12px;
    }
    @media print {
        .sell-tax-invoice-doc table.sti-products-table thead th {
            color: #000 !important;
            font-weight: bold !important;
            background: #fff !important;
        }
    }
</style>

<div class="sell-tax-invoice-doc">
    @if(!empty($receipt_details->letter_head))
        <div style="margin-bottom: 10px;">
            <img src="{{ $receipt_details->letter_head }}" style="width: 100%; max-height: 120px;">
        </div>
    @endif

    <div class="company-header-box">
        @if(!empty($receipt_details->invoice_heading))
            <div class="doc-heading" style="margin-bottom: 8px;">{!! $receipt_details->invoice_heading !!}</div>
        @endif
        @if(!empty($company_name_header))
            <div class="company-name">{{ $company_name_header }}</div>
        @endif
        <div class="company-meta">
            @if(!empty($receipt_details->address))
                {{ strip_tags($receipt_details->address) }}<br>
            @endif
            @if(!empty($receipt_details->contact))
                {!! preg_replace('/<\/?b>/', '', $receipt_details->contact) !!}
            @endif
            @if(!empty($receipt_details->tax_info1))
                <br>{{ $receipt_details->tax_label1 }}{{ $receipt_details->tax_info1 }}
            @endif
            @if(!empty($receipt_details->tax_info2))
                <br>{{ $receipt_details->tax_label2 }}{{ $receipt_details->tax_info2 }}
            @endif
            @if(!empty($receipt_details->iec_no))
                <br>IEC No: {{ $receipt_details->iec_no }}
            @endif
        </div>
    </div>

    <div class="sti-table-outer">
        <table class="sti-table">
            <tr>
                <td class="sti-half sti-party-cell">
                    @foreach($invoice_left as $line)
                        <div class="detail-line">
                            <strong>{{ $line[0] }}</strong>
                            @if(!empty(trim((string) ($line[1] ?? ''))))
                                <span>{{ $line[1] }}</span>
                            @endif
                        </div>
                    @endforeach
                </td>
                <td class="sti-half sti-party-cell">
                    @foreach($invoice_right as $line)
                        <div class="detail-line">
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

    <div class="sti-table-outer">
        <table class="sti-table">
            <tr>
                <th class="sti-half-header">Bill To</th>
                <th class="sti-half-header">Ship To</th>
            </tr>
            <tr>
                <td class="sti-half sti-party-cell">
                    <div class="party-block">
                        @if(!empty($receipt_details->customer_info))
                            {!! $receipt_details->customer_info !!}
                        @endif
                        @if(!empty($receipt_details->customer_tax_number))
                            <br><strong>{{ $receipt_details->customer_tax_label ?? 'GST NO' }}</strong> {{ $receipt_details->customer_tax_number }}
                        @endif
                        @if(!empty($receipt_details->customer_custom_fields))
                            <br>{!! $receipt_details->customer_custom_fields !!}
                        @endif
                    </div>
                </td>
                <td class="sti-half sti-party-cell">
                    <div class="party-block">
                        @if(!empty($ship_to_html))
                            {!! $ship_to_html !!}
                        @else
                            &nbsp;
                        @endif
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="sti-table-outer">
        <table class="sti-table sti-products-table">
            <colgroup>
                <col style="width: 4%;">
                <col style="width: 28%;">
                <col style="width: 12%;">
                <col style="width: 12%;">
                <col style="width: 12%;">
                <col style="width: 12%;">
                <col style="width: 10%;">
                <col style="width: 10%;">
            </colgroup>
            <thead>
                <tr>
                    <th>#</th>
                    <th class="col-product">{{ strip_tags($receipt_details->table_product_label ?? 'Product') }}</th>
                    <th>{{ strip_tags($receipt_details->table_qty_label ?? 'Quantity') }}</th>
                    <th>{{ strip_tags($receipt_details->table_unit_price_label ?? 'Unit Price') }}</th>
                    <th>{{ strip_tags($receipt_details->item_discount_label ?? 'Discount') }}</th>
                    <th>Taxable Value</th>
                    <th>GST</th>
                    <th>{{ strip_tags($receipt_details->table_subtotal_label ?? 'Subtotal') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($receipt_details->lines as $line)
                    @php
                        $line_gst_uf = 0;
                        if (! empty($line['group_tax_details'])) {
                            foreach ($line['group_tax_details'] as $tax_detail) {
                                $line_gst_uf += $tax_detail['calculated_tax'] ?? 0;
                            }
                        } elseif (! empty($line['tax_unformatted'])) {
                            $line_gst_uf = $line['tax_unformatted'] * ($line['quantity_uf'] ?? 1);
                        } else {
                            $line_gst_uf = ($line['line_total_uf'] ?? 0) - ($line['line_total_exc_tax_uf'] ?? 0);
                        }
                        $totals_taxable_uf += ($line['line_total_exc_tax_uf'] ?? 0);
                        $totals_gst_uf += $line_gst_uf;
                        $line_gst_display = $plain_amount($util->num_f($line_gst_uf, false, null, true));
                    @endphp
                    <tr>
                        <td class="col-num">{{ $loop->iteration }}</td>
                        <td class="col-product">
                            {{ $line['name'] }} {{ $line['product_variation'] ?? '' }} {{ $line['variation'] ?? '' }}
                            @if(!empty($line['sell_line_note']))
                                <br><small>{!! $line['sell_line_note'] !!}</small>
                            @endif
                        </td>
                        <td class="col-num">{{ $line['quantity'] }} {{ $line['units'] ?? '' }}</td>
                        <td class="col-amount">{{ $plain_amount($line['unit_price_before_discount'] ?? $line['unit_price'] ?? '') }}</td>
                        <td class="col-amount">
                            @if(!empty($line['total_line_discount']))
                                {{ $plain_amount($line['total_line_discount']) }}
                                @if(!empty($line['line_discount_percent']))
                                    ({{ $line['line_discount_percent'] }})
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td class="col-amount">{{ $plain_amount($line['line_total_exc_tax'] ?? '') }}</td>
                        <td class="col-amount">{{ $line_gst_display }}</td>
                        <td class="col-amount">{{ $plain_amount($line['line_total'] ?? '') }}</td>
                    </tr>
                @endforeach

                @php
                    $line_count = count($receipt_details->lines);
                    $empty_rows = max(0, 5 - $line_count);
                    $totals_taxable_display = $plain_amount($util->num_f($totals_taxable_uf, false, null, true));
                    $totals_gst_display = $plain_amount($util->num_f($totals_gst_uf, false, null, true));
                    $subtotal_display = $plain_amount($receipt_details->subtotal ?? '');
                @endphp

                @for ($i = 0; $i < $empty_rows; $i++)
                    <tr>
                        <td class="col-num">&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                    </tr>
                @endfor

                <tr>
                    <th colspan="5" class="col-amount" style="text-align: right; font-weight: bold;">Total</th>
                    <th class="col-amount" style="font-weight: bold;">{{ $totals_taxable_display }}</th>
                    <th class="col-amount" style="font-weight: bold;">{{ $totals_gst_display }}</th>
                    <th class="col-amount" style="font-weight: bold;">{{ $subtotal_display }}</th>
                </tr>
            </tbody>
        </table>
    </div>

    @if(!empty($total_in_words))
        <div class="sti-table-outer">
            <table class="sti-table sti-amount-words-row">
                <tr>
                    <td>
                        <strong>Amount in words:</strong>
                        {{ ucfirst($total_in_words) }} only
                    </td>
                </tr>
            </table>
        </div>
    @endif

    @if(!empty($sell_note))
        <div class="sti-table-outer">
            <table class="sti-table sti-amount-words-row">
                <tr>
                    <td>
                        <strong>@lang('sale.sell_note'):</strong><br>
                        {!! nl2br(e($sell_note)) !!}
                    </td>
                </tr>
            </table>
        </div>
    @endif

    <div class="sti-table-outer">
        <table class="sti-table sti-footer-split">
            <tr>
                <td class="sti-half sti-footer-left">
                    @if(!empty($terms_and_conditions))
                        <div class="amount-in-words" style="margin-bottom: 12px;">
                            <strong>@lang('lang_v1.terms_conditions'):</strong><br>
                            {!! nl2br(e($terms_and_conditions)) !!}
                        </div>
                    @endif
                    <div class="signatory-label">@lang('lang_v1.authorized_signatory')</div>
                    @if(!empty($footer_text))
                        <div class="amount-in-words">
                            {!! nl2br(e($footer_text)) !!}
                        </div>
                    @endif
                </td>
                <td class="sti-half sti-totals-wrap">
                    <table class="sti-totals-table">
                        <tr>
                            <th>{{ strip_tags($receipt_details->total_items_label ?? 'Total Items') }}</th>
                            <td class="amount">{{ $total_items_count }}</td>
                        </tr>
                        <tr>
                            <th>{{ strip_tags($receipt_details->subtotal_label ?? 'Subtotal') }}</th>
                            <td class="amount">{{ $plain_amount($receipt_details->subtotal) }}</td>
                        </tr>
                        @if(!empty($receipt_details->discount))
                            <tr>
                                <th>{{ strip_tags($receipt_details->discount_label ?? 'Discount') }}</th>
                                <td class="amount">(-) {{ $plain_amount($receipt_details->discount) }}</td>
                            </tr>
                        @endif
                        @if(!empty($receipt_details->total_line_discount))
                            <tr>
                                <th>{{ strip_tags($receipt_details->line_discount_label ?? 'Line discount') }}</th>
                                <td class="amount">(-) {{ $plain_amount($receipt_details->total_line_discount) }}</td>
                            </tr>
                        @endif
                        @if(!empty($receipt_details->tax))
                            <tr>
                                <th>{{ strip_tags($receipt_details->tax_label ?? 'Tax') }}</th>
                                <td class="amount">(+) {{ $plain_amount($receipt_details->tax) }}</td>
                            </tr>
                        @endif
                        @if(!empty($receipt_details->shipping_charges))
                            <tr>
                                <th>{{ strip_tags($receipt_details->shipping_charges_label ?? 'Shipping') }}</th>
                                <td class="amount">{{ $plain_amount($receipt_details->shipping_charges) }}</td>
                            </tr>
                        @endif
                        @if(!empty($receipt_details->round_off_amount) && $receipt_details->round_off_amount > 0)
                            <tr>
                                <th>{{ strip_tags($receipt_details->round_off_label ?? 'Round off') }}</th>
                                <td class="amount">{{ $plain_amount($receipt_details->round_off) }}</td>
                            </tr>
                        @endif
                        <tr class="sti-total-final">
                            <th>{{ strip_tags($receipt_details->total_label ?? 'Total') }}</th>
                            <td class="amount">{{ $plain_amount($receipt_details->total) }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>
</div>
