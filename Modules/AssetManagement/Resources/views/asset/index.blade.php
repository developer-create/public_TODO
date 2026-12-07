@extends('layouts.app')
@section('title', __('assetmanagement::lang.assets'))
@section('content')
	@includeIf('assetmanagement::layouts.nav')
	<!-- Content Header (Page header) -->
	<section class="content-header no-print">
	    <h1>
	    	@lang('assetmanagement::lang.assets')
	    </h1>
	</section>
	<!-- Main content -->
	<section class="content no-print">
		@component('components.filters', ['title' => __('report.filters')])
        <div class="col-md-3">
            <div class="form-group">
                {!! Form::label('asset_list_filter_location_id',  __('purchase.business_location') . ':') !!}
                {!! Form::select('asset_list_filter_location_id', $business_locations, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('lang_v1.all')]); !!}
            </div>
        </div>
        <div class="col-md-3">
            {!! Form::label('asset_list_filter_category_id', __('assetmanagement::lang.asset_category') . ':' )!!}
            {!! Form::select('asset_list_filter_category_id', $asset_category, null, ['class' => 'form-control select2', 'placeholder' => __('lang_v1.all'), 'style' => 'width: 100%;']); !!}
        </div>
        <div class="col-md-3">
            {!! Form::label('asset_list_filter_purchase_type', __('assetmanagement::lang.purchase_type') . ':' )!!}
            {!! Form::select('asset_list_filter_purchase_type', $purchase_types, null, ['class' => 'form-control select2', 'placeholder' => __('lang_v1.all'), 'style' => 'width: 100%;']); !!}
        </div>
        <div class="col-md-3">
            {!! Form::label('asset_list_filter_department', __('lang_v1.department') . ':' )!!}
            {!! Form::select('asset_list_filter_department', $departments, null, ['class' => 'form-control select2', 'placeholder' => __('lang_v1.all'), 'style' => 'width: 100%;']); !!}
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <div class="checkbox">
                    <label>
                        <input type="checkbox" name="asset_list_filter_allocatable" value="1" class="input-icheck" id="asset_list_filter_allocatable">
                        @lang('assetmanagement::lang.is_allocatable')
                    </label>
                </div>
            </div>
        </div>
		@endcomponent
		<div class="box box-solid">
			<div class="box-header with-border">
				<h5 class="box-title">
					@lang('assetmanagement::lang.all_assets')
				</h5>
				@can('asset.create')
				<div class="box-tools pull-right">
					<a href="{{route('asset.import.index')}}" class="btn btn-sm btn-success">
					    <i class="fa fa-file-import"></i>
					    @lang('assetmanagement::lang.import_assets')
					</a>
					<a type="button" class="btn btn-sm btn-primary" data-href="{{action([\Modules\AssetManagement\Http\Controllers\AssetController::class, 'create'])}}" id="add_asset">
					    <i class="fa fa-plus"></i>
					    @lang('messages.add')
					</a>
				</div>
				@endcan
			</div>
			<div class="box-body">
				<div class="table-responsive">
					<table class="table table-bordered table-striped" id="assest_table">
						<thead>
							<tr>
								<th>@lang('messages.action')</th>
								<th>@lang('assetmanagement::lang.serial_no')</th>
								<th>@lang('assetmanagement::lang.asset_code')</th>
								<th>@lang('assetmanagement::lang.asset_name')</th>
								<th>Warehouse</th>
								<th>Store Name</th>
								<th>@lang('lang_v1.quantity')</th>
								<th>@lang('lang_v1.warranty')</th>
								<th>@lang('assetmanagement::lang.is_allocatable')</th>
								<th>@lang('purchase.purchase_date')</th>
								<th>@lang('assetmanagement::lang.allocated_qty')</th>
								<th>@lang('sale.unit_price')</th>
								<th>@lang('sale.total')</th>
								<th>@lang('assetmanagement::lang.series_model')</th>
								<th>
									@lang('lang_v1.image')
								</th>
								<th>
									Document
								</th>
								<th>@lang('business.business_location')</th>
								<th>@lang('assetmanagement::lang.asset_category')</th>
								<th>
									@lang('lang_v1.description')
								</th>
								<th class="hidden"></th>
							</tr>
						</thead>
						<tbody></tbody>
					</table>
				</div>
			</div>
		</div>
	</section>
	<div class="modal fade" id="asset_modal" tabindex="-1" role="dialog"></div>
	<div class="modal fade" id="allocate_asset_modal" tabindex="-1" role="dialog"></div>
	<div class="modal fade" id="asset_maintenance_modal" tabindex="-1" role="dialog"></div>
@stop
@section('javascript')
<script type="text/javascript">
	$(document).ready(function () {
        var initModalSelect2 = function(modalSelector) {
            var modalEl = $(modalSelector);
            modalEl.find('.select2').each(function () {
                var $select = $(this);
                if ($select.hasClass('select2-hidden-accessible')) {
                    $select.select2('destroy');
                }
                $select.select2({
                    dropdownParent: modalEl,
                    width: '100%'
                });
            });
        };

		assest_datatable = $("#assest_table").DataTable({
			processing: true,
            serverSide: true,
            scrollY:        "75vh",
            scrollX:        true,
            scrollCollapse: true,
            ajax:{
                url: '/asset/assets',
                "data": function ( d ) {
                    d.location_id = $('#asset_list_filter_location_id').val();
                    d.category_id = $('#asset_list_filter_category_id').val();
                    d.purchase_type = $('#asset_list_filter_purchase_type').val();
                    d.department = $('#asset_list_filter_department').val();
                    if ($('#asset_list_filter_allocatable').is(':checked')) {
                        d.is_allocatable = 1;
                    }
                }
            },
            aaSorting: [[19, 'desc']],
            columnDefs: [
                { targets: [19], visible: false, searchable: false }
            ],
            columns:[
                { data: 'action', name: 'action', searchable: false,  orderable: false},
                { data:'serial_no', name: 'assets.serial_no' },
                { data: 'asset_code', name: 'asset_code'},
                { data: 'asset', name: 'assets.name' },
                { data: 'warehouse', name: 'assets.warehouse' },
                { data: 'store_name', name: 'assets.store_name' },
                { data: 'quantity', name: 'assets.quantity' },
                { data: 'warranty', name: 'warranty', searchable: false,  orderable: false},
                { data: 'is_allocatable', name: 'is_allocatable' },
                { data: 'purchase_date', name : 'purchase_date' },
                { data: 'allocated_qty', name: 'allocated_qty', searchable: false},
                { data: 'unit_price', name: 'unit_price' },
                { data: 'total_amount', name: 'total_amount', searchable: false },
                { data:'model', name: 'model' },
                { data: 'image', name: 'image', searchable: false,  orderable: false },
                { data: 'document', name: 'document', searchable: false,  orderable: false },
                { data: 'location', name: 'BL.name' },
                { data: 'category', name: 'CAT.name' },
                { data: 'description', name: 'assets.description' },
                { data: 'created_at', name: 'assets.created_at', orderable: true, searchable: false },
            ],
            "fnDrawCallback": function (oSettings) {
                __currency_convert_recursively($('#assest_table'));
            }
		});

        $(document).on('change', '#asset_list_filter_location_id, #asset_list_filter_category_id, #asset_list_filter_purchase_type, #asset_list_filter_department', function(){
			assest_datatable.ajax.reload();
		});

		$(document).on('ifChanged', '#asset_list_filter_allocatable', function(){
			assest_datatable.ajax.reload();
		});

		$(document).on('click', '.delete_asset', function (e) {
			e.preventDefault();
			var url = $(this).data('href');
			swal({
		      title: LANG.sure,
		      icon: "warning",
		      buttons: true,
		      dangerMode: true,
		    }).then((confirmed) => {
		        if (confirmed) {
		            $.ajax({
		                method:'DELETE',
		                dataType: 'json',
		                url: url,
		                success: function(result){
		                    if (result.success) {
		                        toastr.success(result.msg);
		                        assest_datatable.ajax.reload();
		                    } else {
		                        toastr.error(result.msg);
		                    }
		                }
		            });
		        }
		    });
		});

		//add asset modal open
		$(document).on('click', '#add_asset', function () {
			var url = $(this).data('href');
			$.ajax({
				method: 'GET',
				dataType: 'html',
				url: url,
				success: function (response) {
					$("#asset_modal").html(response).modal('show');
				}
			});
		});

		//edit asset model open
		$(document).on('click', '.edit_asset', function (e) {
			e.preventDefault();
			var url = $(this).data('href');
			$.ajax({
				method: 'GET',
				dataType: 'html',
				url: url,
				success: function (response) {
					$("#asset_modal").html(response).modal('show');
				},
				error: function (xhr) {
					toastr.error(xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : LANG.something_went_wrong);
				}
			});
		});

		$('#asset_modal').on('shown.bs.modal', function () {

			$('form#asset_form .datepicker').datepicker({
		        autoclose: true,
		        format:datepicker_date_format
		    });

            initModalSelect2('#asset_modal');

		  	$("form#asset_form").validate({
		  		submitHandler: function(form) {
                    form.submit();
                }
		  	});

            $(document).off('click.asset_name_toggle', '#toggle_asset_name_input').on('click.asset_name_toggle', '#toggle_asset_name_input', function() {
                var dropdown = $('#asset_name_dropdown');
                var textInput = $('#asset_name_text');
                var icon = $(this).find('i');

                if (textInput.hasClass('hide')) {
                    // Switch to text input
                    textInput.removeClass('hide').prop('disabled', false).prop('required', true).attr('name', 'name');
                    dropdown.next('.select2-container').addClass('hide');
                    dropdown.prop('disabled', true).prop('required', false).attr('name', 'name_dropdown');
                    icon.removeClass('fa-plus-circle text-primary').addClass('fa-search text-success');
                    $(this).attr('title', 'Search Existing');
                } else {
                    // Switch to dropdown
                    textInput.addClass('hide').prop('disabled', true).prop('required', false).attr('name', 'name_text');
                    dropdown.next('.select2-container').removeClass('hide');
                    dropdown.prop('disabled', false).prop('required', true).attr('name', 'name');
                    icon.removeClass('fa-search text-success').addClass('fa-plus-circle text-primary');
                    $(this).attr('title', 'Add New Name');
                }
            });
            $(document).off('change.asset_name_dropdown', '#asset_name_dropdown').on('change.asset_name_dropdown', '#asset_name_dropdown', function() {
                var selectedText = $(this).find('option:selected').text();
                var selectedValue = $(this).val();
                if (selectedText && selectedText.indexOf(' - ') !== -1) {
                    var parts = selectedText.split(' - ');
                    var code = parts.shift();
                    var name = parts.join(' - ');
                    $('#asset_code').val(code);
                    
                    // If we are in the dropdown mode, the hidden input or name field should carry the name
                    // But currently the dropdown 'name' attribute is what gets submitted.
                    // We need to ensure the NAME is submitted, not the CODE, 
                    // or handle it in the controller.
                }
            });
            var calculateAssetTotalAmount = function() {
                var qty = 0;
                var unitPrice = 0;

                if ($('form#asset_form input[name="quantity"]').length) {
                    qty = parseFloat(__read_number($('form#asset_form input[name="quantity"]')));
                }
                if ($('form#asset_form input[name="unit_price"]').length) {
                    unitPrice = parseFloat(__read_number($('form#asset_form input[name="unit_price"]')));
                }

                var total = (isNaN(qty) ? 0 : qty) * (isNaN(unitPrice) ? 0 : unitPrice);
                $('form#asset_form input#asset_total_amount').val(__number_f(total));
            };

            $(document).off('input.asset_total_calc', 'form#asset_form input[name="quantity"], form#asset_form input[name="unit_price"]')
                .on('input.asset_total_calc', 'form#asset_form input[name="quantity"], form#asset_form input[name="unit_price"]', function() {
                    calculateAssetTotalAmount();
                });

            calculateAssetTotalAmount();

            $(document).off('click.asset_department_toggle', '#toggle_department_input').on('click.asset_department_toggle', '#toggle_department_input', function() {
                var dropdown = $('#department_dropdown');
                var textInput = $('#department_text');
                var icon = $(this).find('i');

                if (textInput.hasClass('hide')) {
                    textInput.removeClass('hide').prop('disabled', false).attr('name', 'department_text');
                    dropdown.next('.select2-container').addClass('hide');
                    dropdown.prop('disabled', true).attr('name', 'department_dropdown');
                    icon.removeClass('fa-plus-circle text-primary').addClass('fa-search text-success');
                    $(this).attr('title', 'Search Existing');
                } else {
                    textInput.addClass('hide').prop('disabled', true).attr('name', 'department_text');
                    dropdown.next('.select2-container').removeClass('hide');
                    dropdown.prop('disabled', false).attr('name', 'department');
                    icon.removeClass('fa-search text-success').addClass('fa-plus-circle text-primary');
                    $(this).attr('title', 'Add New Department');
                }
            });
		})

		$(document).on('click', '.allocate_asset', function (e) {
			e.preventDefault();
			var url = $(this).data('href');
			$.ajax({
				method: "GET",
				url: url,
				dataType: 'html',
				success: function (result) {
					$("#allocate_asset_modal").html(result).modal('show');
				}
			});
		});

		$('#allocate_asset_modal').on('shown.bs.modal', function () {
            initModalSelect2('#allocate_asset_modal');
			
			$('form#asset_allocation_form').validate({
                submitHandler: function(form) {
                    form.submit();
                }
            });

            $('#transaction_datetime').datetimepicker({
                format: moment_date_format + ' ' + moment_time_format,
                ignoreReadonly: true,
            });

            @if(!empty($asset_id))
                var quantity = $('select#asset_id').find(':selected').data('quantity');
                if (!_.isUndefined(quantity)) {
                    $("input#quantity").attr('max', parseInt(quantity));
                }
            @endif

            $(document).off('change.asset_allocate_from_asset', 'select#asset_id').on('change.asset_allocate_from_asset', 'select#asset_id', function () {
                var quantity = $(this).find(':selected').data('quantity');
                if (!_.isUndefined(quantity)) {
                    $("input#quantity").attr('max', parseInt(quantity));
                } else {
                    $("input#quantity").removeAttr('max');
                }
            });
		})
	});
	
	$(document).on('click', '#add_more_warranty', function() {
		var html = '<tr>\
			    <td>\
			        <input type="text" name="start_dates[]" class="form-control datepicker" readonly placeholder="{{__('business.start_date')}}" required>\
			    </td>\
			    <td>\
			        <input type="text" name="months[]" class="form-control input_number" placeholder="{{__('assetmanagement::lang.warranty_months')}}" required>\
			    </td>\
			    <td>\
			        <input type="text" name="additional_cost[]" class="form-control input_number" placeholder="{{__('assetmanagement::lang.additional_cost')}}" value="0">\
			    </td>\
			    <td>\
			    	<textarea name="additional_note[]" class="form-control" rows="3" placeholder="{{__('purchase.additional_notes')}}"></textarea>\
			    </td>\
			    <td><button type="button" class="btn btn-danger btn-sm remove-warranty"><i class="fas fa-times"></i></button></td>\
			</tr>';

			$('#asset_warranty_table tbody').append(html);
			var tr = $('#asset_warranty_table tbody').find('tr:last');

			tr.find('.datepicker').datepicker({
		        autoclose: true,
		        format:datepicker_date_format
		    });
	});

	$(document).on('click', '.remove-warranty', function(){
		$(this).closest('tr').remove();
	})

	$(document).on('click', '.send_to_maintenance', function (e) {
		e.preventDefault();
		var url = $(this).data('href');
		$.ajax({
			method: 'GET',
			dataType: 'html',
			url: url,
			success: function (response) {
				$("#asset_maintenance_modal").html(response).modal('show');
			}
		});
	});

	$('#asset_maintenance_modal').on('shown.bs.modal', function () {
		var fileinput_setting = {
	        showUpload: false,
	        showPreview: false,
	        browseLabel: LANG.file_browse_label,
	        removeLabel: LANG.remove,
	    };
		$('#attachments').fileinput(fileinput_setting);
	});
</script>
@endsection