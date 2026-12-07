@extends('layouts.app')
@section('title', __('assetmanagement::lang.asset_consumption'))
@section('content')
    @php
        $can_manage_consumption = auth()->user()->can('superadmin') || auth()->user()->can('asset_consumption.update') || auth()->user()->can('asset_consumption.delete');
    @endphp
    @includeIf('assetmanagement::layouts.nav')

    <section class="content-header no-print">
        <h1>@lang('assetmanagement::lang.asset_consumption')</h1>
    </section>

    <section class="content no-print">
        <div class="box box-solid">
            <div class="box-header with-border">
                <div class="box-tools pull-right">
                    @if(auth()->user()->can('superadmin') || auth()->user()->can('asset_consumption.create'))
                    <a class="btn btn-sm btn-primary" id="add_asset_consumption" data-href="{{action([\Modules\AssetManagement\Http\Controllers\AssetConsumptionController::class, 'create'])}}">
                        <i class="fa fa-plus"></i>
                        @lang('messages.add')
                    </a>
                    @endif
                </div>
            </div>
            <div class="box-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="asset_consumption_table">
                        <thead>
                            <tr>
                                @if($can_manage_consumption)
                                <th>@lang('messages.action')</th>
                                @endif
                                <th>@lang('assetmanagement::lang.asset_code')</th>
                                <th>@lang('lang_v1.image')</th>
                                <th>@lang('assetmanagement::lang.asset_category')</th>
                                <th>@lang('assetmanagement::lang.asset_name')</th>
                                <th>@lang('lang_v1.quantity')</th>
                                <th>Warehouse</th>
                                <th>@lang('lang_v1.department')</th>
                                <th>@lang('assetmanagement::lang.remark')</th>
                                <th>@lang('assetmanagement::lang.consumption_date')</th>
                                <th>@lang('assetmanagement::lang.allocated_by')</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
    <div class="modal fade" id="asset_consumption_modal" tabindex="-1" role="dialog"></div>
@stop
@section('javascript')
<script type="text/javascript">
    $(document).ready(function () {
        asset_consumption_table = $("#asset_consumption_table").DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: '/asset/consumption'
            },
            aaSorting:[[{{ $can_manage_consumption ? 9 : 8 }}, 'desc']],
            columns: [
                @if($can_manage_consumption)
                { data: 'action', name: 'action', searchable: false, orderable: false },
                @endif
                { data: 'asset_code', name: 'assets.asset_code' },
                { data: 'image', name: 'image', searchable: false, orderable: false },
                { data: 'category', name: 'cat.name' },
                { data: 'asset_name', name: 'assets.name' },
                { data: 'quantity', name: 'asset_transactions.quantity' },
                { data: 'warehouse', name: 'assets.warehouse' },
                { data: 'department', name: 'asset_transactions.department' },
                { data: 'reason', name: 'asset_transactions.reason' },
                { data: 'transaction_datetime', name : 'asset_transactions.transaction_datetime' },
                { data: 'created_by_name', name: 'created_by_name', searchable: false, orderable: false },
            ]
        });

        $(document).on('click', '#add_asset_consumption', function () {
            var url = $(this).data('href');
            $.ajax({
                method: "GET",
                url: url,
                dataType: 'html',
                success: function (result) {
                    $("#asset_consumption_modal").html(result).modal('show');
                }
            });
        });

        $(document).on('click', '.edit_asset_consumption', function () {
            var url = $(this).data('href');
            $.ajax({
                method: "GET",
                url: url,
                dataType: 'html',
                success: function (result) {
                    $("#asset_consumption_modal").html(result).modal('show');
                }
            });
        });

        $(document).on('click', '.delete_asset_consumption', function () {
            var url = $(this).data('href');
            swal({
                title: LANG.sure,
                icon: "warning",
                buttons: true,
                dangerMode: true,
            }).then((confirmed) => {
                if (confirmed) {
                    $.ajax({
                        method: 'DELETE',
                        dataType: 'json',
                        url: url,
                        success: function(result) {
                            if (result.success) {
                                toastr.success(result.msg);
                                asset_consumption_table.ajax.reload();
                            } else {
                                toastr.error(result.msg);
                            }
                        }
                    });
                }
            });
        });

        $('#asset_consumption_modal').on('shown.bs.modal', function () {
            $('form#asset_consumption_form').validate({
                submitHandler: function(form) {
                    form.submit();
                }
            });

            var consumptionModal = $('#asset_consumption_modal');
            consumptionModal.find('.select2').each(function () {
                var $select = $(this);
                if ($select.hasClass('select2-hidden-accessible')) {
                    $select.select2('destroy');
                }
                $select.select2({
                    dropdownParent: consumptionModal,
                    width: '100%'
                });
            });

            $(document).on('change', '#consume_asset_id', function() {
                var asset_id = $(this).val();
                if (asset_id) {
                    var asset_code = $(this).find(':selected').data('asset-code');
                    var category = $(this).find(':selected').data('category');
                    var image_url = $(this).find(':selected').data('image-url');
                    var remaining_qty = $(this).find(':selected').data('remaining-qty');

                    $('#consume_asset_code').val(asset_code);
                    $('#consume_asset_category').val(category);
                    $('#consume_remaining_qty').val(remaining_qty);
                    
                    if (image_url) {
                        $('#consume_asset_image').attr('src', image_url).show();
                        $('#consume_asset_no_image').hide();
                    } else {
                        $('#consume_asset_image').hide();
                        $('#consume_asset_no_image').show();
                    }
                } else {
                    $('#consume_asset_code, #consume_asset_category, #consume_remaining_qty').val('');
                    $('#consume_asset_image').hide();
                    $('#consume_asset_no_image').show();
                }
            });

            $('#asset_consumption_modal').find('.datepicker').datepicker({
                autoclose: true,
                format: datepicker_date_format
            });

            $(document).off('change.asset_consumption', '#consume_asset_id').on('change.asset_consumption', '#consume_asset_id', function () {
                var selected = $(this).find(':selected');
                var assetCode = selected.data('asset-code') || '';
                var category = selected.data('category') || '';
                var imageUrl = selected.data('image-url') || '';
                var remainingQty = selected.data('remaining-qty') || '';
                var department = selected.data('department') || '';

                $('#consume_asset_code').val(assetCode);
                $('#consume_asset_category').val(category);
                $('#consume_remaining_qty').val(remainingQty);
                if (department !== '') {
                    $('#consume_department').val(department).trigger('change');
                }
                if (imageUrl !== '') {
                    $('#consume_asset_image').attr('src', imageUrl).show();
                    $('#consume_asset_no_image').hide();
                } else {
                    $('#consume_asset_image').attr('src', '').hide();
                    $('#consume_asset_no_image').show();
                }
                $('#consume_quantity').attr('max', parseFloat(remainingQty || 0));
            });

            $('#consume_asset_id').trigger('change');
        });
    });
</script>
@endsection
