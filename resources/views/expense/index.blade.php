@extends('layouts.app')
@section('title', __('expense.expenses'))

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1>@lang('expense.expenses')</h1>
</section>

<!-- Main content -->
<section class="content">
    <div class="row">
        <div class="col-md-12">
            @component('components.filters', ['title' => __('report.filters')])
                @if(auth()->user()->can('all_expense.access'))
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('location_id',  __('purchase.business_location') . ':') !!}
                            {!! Form::select('location_id', $business_locations, null, ['class' => 'form-control select2', 'style' => 'width:100%']); !!}
                        </div>
                    </div>

                    <div class="col-sm-3">
                        <div class="form-group">
                            {!! Form::label('expense_for', __('expense.expense_for').':') !!}
                            {!! Form::select('expense_for', $users, null, ['class' => 'form-control select2', 'style' => 'width:100%']); !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('expense_contact_filter',  __('contact.contact') . ':') !!}
                            {!! Form::select('expense_contact_filter', $contacts, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('lang_v1.all')]); !!}
                        </div>
                    </div>
                @endif
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('expense_category_id',__('expense.expense_category').':') !!}
                        {!! Form::select('expense_category_id', $categories, request()->get('expense_category_id'), ['placeholder' =>
                        __('report.all'), 'class' => 'form-control select2', 'style' => 'width:100%', 'id' => 'expense_category_id']); !!}
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('expense_sub_category_id_filter',__('product.sub_category').':') !!}
                        {!! Form::select('expense_sub_category_id_filter', $sub_categories, request()->get('expense_sub_category_id'), ['placeholder' =>
                        __('report.all'), 'class' => 'form-control select2', 'style' => 'width:100%', 'id' => 'expense_sub_category_id_filter']); !!}
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="form-group">
                        @php
                            $default_date_range = null;
                            if(request()->filled('start_date') && request()->filled('end_date')){
                                $b_format = session('business.date_format', 'd-m-Y');
                                try {
                                    $s_date = \Carbon\Carbon::parse(request()->get('start_date'))->format($b_format);
                                    $e_date = \Carbon\Carbon::parse(request()->get('end_date'))->format($b_format);
                                    $default_date_range = $s_date . ' ~ ' . $e_date;
                                } catch (\Exception $e) {
                                    $default_date_range = request()->get('start_date') . ' ~ ' . request()->get('end_date');
                                }
                            }
                        @endphp
                        {!! Form::label('expense_date_range', __('report.date_range') . ':') !!}
                        {!! Form::text('date_range', $default_date_range, ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control', 'id' => 'expense_date_range', 'readonly']); !!}
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('expense_payment_status',  __('purchase.payment_status') . ':') !!}
                        {!! Form::select('expense_payment_status', ['paid' => __('lang_v1.paid'), 'due' => __('lang_v1.due'), 'partial' => __('lang_v1.partial')], request()->get('payment_status'), ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('lang_v1.all')]); !!}
                    </div>
                </div>
                @if(!empty($accounts))
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('expense_payment_account_filter', __('lang_v1.payment_account') . ':') !!}
                        {!! Form::select('expense_payment_account_filter', $accounts, request()->get('payment_account_id'), ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('lang_v1.all'), 'id' => 'expense_payment_account_filter']); !!}
                    </div>
                </div>
                @endif
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('expense_status_filter', __('expense.expense_status') . ':') !!}
                        {!! Form::select('expense_status_filter', $expense_statuses, request()->get('expense_status'), ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('lang_v1.all'), 'id' => 'expense_status_filter']); !!}
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('expense_project_filter', __('expense.project_name') . ':') !!}
                        {!! Form::select('expense_project_filter', $expense_projects, request()->get('expense_project_id'), ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('lang_v1.all'), 'id' => 'expense_project_filter']); !!}
                    </div>
                </div>
            @endcomponent
        </div>
    </div>
    <div class="row">
        <div class="col-md-12">
            @component('components.widget', ['class' => 'box-primary', 'title' => __('expense.all_expenses')])
                @slot('tool')
                    <div class="box-tools" style="display: flex; gap: 8px;">
                        <a class="btn btn-sm btn-info" href="{{action([\App\Http\Controllers\ExpenseController::class, 'dashboard'])}}">
                            <i class="fa fa-chart-pie"></i> Expense Dashboard
                        </a>
                        @can('expense.add')
                            <a class="btn btn-sm btn-primary" href="{{action([\App\Http\Controllers\ExpenseController::class, 'create'])}}">
                            <i class="fa fa-plus"></i> @lang('messages.add')</a>
                        @endcan
                    </div>
                @endslot
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="expense_table">
                        <thead>
                            <tr>
                                <th>@lang('messages.action')</th>
                                <th>@lang('messages.date')</th>
                                <th>@lang('purchase.ref_no')</th>
                                <!--<th>@lang('lang_v1.recur_details')</th>-->
                                <th>@lang('expense.expense_category')</th>
                                <th>@lang('product.sub_category')</th>
                                <th>@lang('business.location')</th>
                                <th>@lang('sale.payment_status')</th>
                                <th>@lang('sale.total_amount')</th>
                                <th>@lang('expense.paid_amount')</th>
                                <th>@lang('purchase.payment_due')</th>
                                <th>@lang('expense.expense_note')</th>
                                <th>@lang('expense.expense_status')</th>
                                <th>@lang('expense.project_name')</th>
                                <th>@lang('lang_v1.payment_account')</th>
                                <th>@lang('lang_v1.added_by')</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            @endcomponent
        </div>
    </div>

</section>
<!-- /.content -->
<div class="modal fade payment_modal" tabindex="-1" role="dialog" 
    aria-labelledby="gridSystemModalLabel">
</div>

<div class="modal fade edit_payment_modal" tabindex="-1" role="dialog" 
    aria-labelledby="gridSystemModalLabel">
</div>
@stop
@section('javascript')
 <script src="{{ asset('js/payment.js?v=' . $asset_v) }}"></script>
 <script>
    $(document).ready(function() {
        @if(request()->filled('start_date') && request()->filled('end_date'))
            if ($('#expense_date_range').data('daterangepicker')) {
                var sDate = moment('{{ request()->get('start_date') }}', 'YYYY-MM-DD');
                var eDate = moment('{{ request()->get('end_date') }}', 'YYYY-MM-DD');
                $('#expense_date_range').data('daterangepicker').setStartDate(sDate);
                $('#expense_date_range').data('daterangepicker').setEndDate(eDate);
                $('#expense_date_range').val(sDate.format(typeof moment_date_format !== 'undefined' ? moment_date_format : 'DD-MM-YYYY') + ' ~ ' + eDate.format(typeof moment_date_format !== 'undefined' ? moment_date_format : 'DD-MM-YYYY'));
                if (typeof expense_table !== 'undefined') {
                    expense_table.ajax.reload();
                }
            }
        @elseif(request()->filled('expense_category_id') && request()->has('all_time'))
            // If category clicked with all-time / past data
            if ($('#expense_date_range').data('daterangepicker')) {
                var allStart = moment('2024-01-01');
                var allEnd = moment().add(1, 'year').endOf('year');
                $('#expense_date_range').data('daterangepicker').setStartDate(allStart);
                $('#expense_date_range').data('daterangepicker').setEndDate(allEnd);
                $('#expense_date_range').val(allStart.format(typeof moment_date_format !== 'undefined' ? moment_date_format : 'DD-MM-YYYY') + ' ~ ' + allEnd.format(typeof moment_date_format !== 'undefined' ? moment_date_format : 'DD-MM-YYYY'));
                if (typeof expense_table !== 'undefined') {
                    expense_table.ajax.reload();
                }
            }
        @endif
    });
 </script>
@endsection