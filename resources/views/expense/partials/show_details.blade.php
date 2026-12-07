<div>
    <button type="button" class="close no-print" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
</div>
<div class="modal-body">
    <div class="row">
        <div class="col-sm-12">
            <h4 class="modal-title">@lang('expense.expense')</h4>
        </div>
    </div>
    <div class="row" style="margin-top: 10px;">
        <div class="col-sm-6">
            <p>
                <b>@lang('purchase.ref_no'):</b> {{ $expense->ref_no }}<br>
                <b>@lang('messages.date'):</b> @format_datetime($expense->transaction_date)<br>
                <b>@lang('business.location'):</b> {{ optional($expense->location)->name ?? '-' }}<br>
                <b>@lang('sale.payment_status'):</b> {{ __('lang_v1.' . $expense->payment_status) }}
            </p>
        </div>
        <div class="col-sm-6">
            <p>
                <b>@lang('contact.contact'):</b> {{ optional($expense->contact)->name ?? '-' }}<br>
                <b>@lang('expense.expense_for'):</b> {{ optional($expense->transaction_for)->user_full_name ?? '-' }}<br>
                <b>@lang('expense.expense_status'):</b>
                @if($expense->expense_status === 'approved')
                    @lang('expense.status_approved')
                @elseif($expense->expense_status === 'requested')
                    @lang('expense.status_requested')
                @else
                    -
                @endif
                <br>
                <b>@lang('sale.total_amount'):</b> <span class="display_currency" data-currency_symbol="true">{{ $expense->final_total }}</span>
            </p>
            @if(!empty($expense->expense_project_id) && $expense->expenseProject)
                <p><b>@lang('expense.project_name'):</b> {{ $expense->expenseProject->name }}</p>
            @endif
        </div>
    </div>

    @if(!empty($expense->additional_notes))
        <div class="row">
            <div class="col-sm-12">
                <b>@lang('brand.note'):</b>
                <p class="well well-sm no-shadow bg-gray" style="border-radius: 0;">
                    {{ $expense->additional_notes }}
                </p>
            </div>
        </div>
    @endif

    @if(!empty($expense->document) || !empty($expense->document_2))
        <div class="row">
            <div class="col-sm-12">
                <b>@lang('purchase.attach_document'):</b>
                @if(!empty($expense->document))
                    <a href="{{ url('uploads/documents/'.$expense->document) }}" download="" class="btn btn-xs btn-success">
                        <i class="fa fa-download"></i> @lang('purchase.download_document')
                    </a>
                @endif
                @if(!empty($expense->document_2))
                    <a href="{{ url('uploads/documents/'.$expense->document_2) }}" download="" class="btn btn-xs btn-success" style="margin-left: 5px;">
                        <i class="fa fa-download"></i> @lang('expense.attach_document_2')
                    </a>
                @endif
            </div>
        </div>
    @endif

    <div class="row">
        <div class="col-sm-12">
            <h4>@lang('purchase.view_payments')</h4>
            <div class="table-responsive">
                <table class="table table-striped">
                    <tr>
                        <th>@lang('messages.date')</th>
                        <th>@lang('purchase.ref_no')</th>
                        <th>@lang('purchase.payment_method')</th>
                        <th>@lang('sale.amount')</th>
                        <th>@lang('sale.payment_note')</th>
                    </tr>
                    @forelse($expense->payment_lines as $payment_line)
                        <tr>
                            <td>@format_datetime($payment_line->paid_on)</td>
                            <td>{{ $payment_line->payment_ref_no }}</td>
                            <td>{{ $payment_types[$payment_line->method] ?? $payment_line->method }}</td>
                            <td><span class="display_currency" data-currency_symbol="true">{{ $payment_line->amount }}</span></td>
                            <td>{{ $payment_line->note ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center">@lang('purchase.no_records_found')</td>
                        </tr>
                    @endforelse
                </table>
            </div>
        </div>
    </div>
</div>
