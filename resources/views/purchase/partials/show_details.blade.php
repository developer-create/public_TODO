@php
  $custom_labels = json_decode(session('business.custom_labels'), true);
  $shipping_statuses = $shipping_statuses ?? [];
  $shipping_status_colors = $shipping_status_colors ?? [];
  $location_details = $location_details ?? $purchase->location;
  $invoice_layout = $invoice_layout ?? null;
  $purchase_taxes = $purchase_taxes ?? [];
  $purchase_order_nos = $purchase_order_nos ?? '';
@endphp
<div>
    <button type="button" class="close no-print" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
</div>
<div class="modal-body">
  @if($purchase->document_path)
    <div class="no-print" style="margin-bottom: 10px;">
      <a href="{{$purchase->document_path}}"
        download="{{$purchase->document_name}}" class="btn btn-sm btn-success pull-left">
        <i class="fa fa-download"></i>
        &nbsp;{{ __('purchase.download_document') }}
      </a>
    </div>
  @endif

  @include('purchase.partials.print_invoice')

  @if(!empty($purchase->type == 'purchase'))
    <div class="row no-print" style="margin-top: 15px;">
      <div class="col-sm-12 col-xs-12">
        <h4>{{ __('sale.payment_info') }}:</h4>
      </div>
      <div class="col-md-12 col-sm-12 col-xs-12">
        <div class="table-responsive">
          <table class="table">
            <tr class="bg-green">
              <th>#</th>
              <th>{{ __('messages.date') }}</th>
              <th>{{ __('purchase.ref_no') }}</th>
              <th>{{ __('sale.amount') }}</th>
              <th>{{ __('sale.payment_mode') }}</th>
              <th>{{ __('sale.payment_note') }}</th>
            </tr>
            @forelse($purchase->payment_lines as $payment_line)
              <tr>
                <td>{{ $loop->iteration }}</td>
                <td>@format_date($payment_line->paid_on)</td>
                <td>{{ $payment_line->payment_ref_no }}</td>
                <td><span class="display_currency" data-currency_symbol="true">{{ $payment_line->amount }}</span></td>
                <td>{{ $payment_methods[$payment_line->method] ?? '' }}</td>
                <td>
                  @if($payment_line->note)
                    {{ ucfirst($payment_line->note) }}
                  @else
                    --
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="6" class="text-center">
                  @lang('purchase.no_payments')
                </td>
              </tr>
            @endforelse
          </table>
        </div>
      </div>
    </div>
  @endif

  @if(!empty($activities))
    <div class="row no-print" style="margin-top: 15px;">
      <div class="col-md-12">
        <strong>{{ __('lang_v1.activities') }}:</strong><br>
        @includeIf('activity_log.activities', ['activity_type' => 'purchase'])
      </div>
    </div>
  @endif
</div>
