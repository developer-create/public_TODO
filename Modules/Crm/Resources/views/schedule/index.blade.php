@extends('layouts.app')
@section('title', __('crm::lang.follow_ups'))
@section('content')
	@include('crm::layouts.nav')
	<!-- Content Header (Page header) -->
	<section class="content-header no-print">
	   <h1>@lang('crm::lang.follow_ups')</h1>
	</section>
	<section class="content no-print">
		@component('components.filters', ['title' => __('report.filters')])
	        <div class="row">
	            <div class="col-md-4">
	                <div class="form-group">
	                    {!! Form::label('contact_id_filter', __('contact.contact') . ':') !!}
	                    {!! Form::select('contact_id_filter', $contacts, null, ['class' => 'form-control select2', 'id' => 'contact_id_filter', 'placeholder' => __('messages.all')]); !!}
	                </div>    
	            </div>
	            @if(auth()->user()->can('crm.access_all_schedule'))
		            <div class="col-md-4">
		                <div class="form-group">
		                    {!! Form::label('assgined_to_filter', __('crm::lang.assgined') . ':') !!}
		                    {!! Form::select('assgined_to_filter', $assigned_to, $default_user, ['class' => 'form-control select2', 'id' => 'assgined_to_filter', 'placeholder' => __('messages.all')]); !!}
		                </div>    
		            </div>
		        @endif
	            <div class="col-md-4">
	                <div class="form-group">
	                    {!! Form::label('status_filter', __('sale.status') . ':') !!}
	                    {!! Form::select('status_filter', $statuses, $default_status, ['class' => 'form-control select2', 'id' => 'status_filter', 'placeholder' => __('messages.all')]); !!}
	                </div>    
	            </div>
	            <div class="clearfix">
	            </div>
	            <div class="col-md-3">
	                <div class="form-group">
	                    {!! Form::label('schedule_type_filter', __('crm::lang.schedule_type') . ':') !!}
	                    {!! Form::select('schedule_type_filter', $follow_up_types, null, ['class' => 'form-control select2', 'id' => 'schedule_type_filter', 'placeholder' => __('messages.all')]); !!}
	                </div>    
	            </div>
	            <div class="col-md-3">
	            	<div class="form-group">
	            		{!! Form::label('follow_up_date_range', __('report.date_range') . ':') !!}
	            		{!! Form::text('follow_up_date_range', null, ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control', 'readonly']); !!}
	            	</div>
	            </div>
	            <div class="col-md-3">
	                <div class="form-group">
	                    {!! Form::label('follow_up_by_filter', __('crm::lang.follow_up_by') . ':') !!}
	                    {!! Form::select('follow_up_by_filter', ['payment_status' => __('sale.payment_status'), 'orders' => __('restaurant.orders')], null, ['class' => 'form-control select2', 'id' => 'follow_up_by_filter', 'placeholder' => __('messages.all')]); !!}
	                </div>    
	            </div>
	            <div class="col-md-3">
	                <div class="form-group">
	                    {!! Form::label('followup_category_id_filter', __('crm::lang.followup_category') . ':') !!}
	                    {!! Form::select('followup_category_id_filter', $followup_category, $default_followup_category_id, ['class' => 'form-control select2', 'id' => 'followup_category_id_filter', 'placeholder' => __('messages.all')]); !!}
	                </div>    
	            </div>
	        </div>
	    @endcomponent
		<div class="row">
			<div class="col-md-12">
				@component('components.widget', ['class' => 'box box-solid', 'title' => __('crm::lang.all_schedules')])
					@slot('tool')
			            <div class="box-tools">
			                <button type="button" class="btn btn-primary btn-add-schedule">
			                <i class="fa fa-plus"></i> @lang('messages.add')</button>

			                <button type="button" class="btn btn-success" data-toggle="modal" data-target="#advance_followup_modal">
			                <i class="fa fa-plus"></i> @lang('crm::lang.add_advance_follow_up')</button>
			            </div>
			            <input type="hidden" name="schedule_create_url" id="schedule_create_url" value="{{action([\Modules\Crm\Http\Controllers\ScheduleController::class, 'create'])}}">
		        	@endslot
			        <div class="col-sm-12">
			        	<div class="nav-tabs-custom">
			                <ul class="nav nav-tabs">
			                    <li class="active">
			                        <a href="#all_followup_tab" data-toggle="tab" aria-expanded="true"> @lang('crm::lang.follow_ups')</a>
			                    </li>
			                    <li>
			                        <a href="#recur_followup_tab" data-toggle="tab" aria-expanded="true"> @lang('crm::lang.recur_follow_ups')</a>
			                    </li>
			                </ul>
			                <div class="tab-content">
                    			<div class="tab-pane active" id="all_followup_tab">
                    				<div class="table-responsive">
						            	<table class="table table-bordered table-striped" id="follow_up_table" style="width: 100%">
									        <thead>
									            <tr>
									            	<th>@lang('messages.action')</th>
									            	<th>
									            		@lang('contact.contact')
									            	</th>
									            	<th>@lang('crm::lang.start_datetime')</th>
									                <th>@lang('crm::lang.end_datetime')</th>
									                <th>@lang('sale.status')</th>
									                <th>@lang('crm::lang.schedule_type')</th>
									                <th>@lang('crm::lang.followup_category')</th>
									                <th>@lang('lang_v1.assigned_to')</th>
									                <th>
									                	@lang('crm::lang.description')
									                </th>
									                <th>
									                	@lang('crm::lang.additional_info')
									                </th>
									                <th>@lang('crm::lang.title')</th>
									                <th>
									                	@lang('lang_v1.added_by')
									                </th>
									                <th>
									                	@lang('lang_v1.added_on')
									                </th>
									            </tr>
									        </thead>
									        <tbody></tbody>
									        <tfoot>
			                                    <tr class="bg-gray font-17 footer-total text-center">
			                                        <td colspan="5">
			                                            <strong>@lang('sale.total'):</strong>
			                                        </td>
			                                        <td class="footer_follow_up_status_count"></td>
			                                        <td class="footer_follow_up_type_count"></td>
			                                        <td colspan="6"></td>
			                                    </tr>
			                                </tfoot>
									    </table>
						            </div>
                    			</div>
                    			<div class="tab-pane" id="recur_followup_tab">
                    				<div class="table-responsive">
						            	<table class="table table-bordered table-striped" id="recursive_follow_up_table" style="width: 100%">
									        <thead>
									            <tr>
									            	<th>@lang('messages.action')</th>
									                <th>@lang('sale.status')</th>
									                <th>@lang('crm::lang.schedule_type')</th>
									                <th>@lang('crm::lang.followup_category')</th>
									                <th>@lang('crm::lang.follow_up_by')</th>
									                <th>@lang('crm::lang.in_days')</th>
									                <th>@lang('lang_v1.assigned_to')</th>
									                <th>
									                	@lang('crm::lang.description')
									                </th>
									                <th>
									                	@lang('crm::lang.additional_info')
									                </th>
									                <th>@lang('crm::lang.title')</th>
									                <th>
									                	@lang('lang_v1.added_by')
									                </th>
									                <th>
									                	@lang('lang_v1.added_on')
									                </th>
									            </tr>
									        </thead>
									    </table>
						            </div>
                    			</div>
                    		</div>
			            </div>
			        </div>
		    	@endcomponent
			</div>
		</div>
	</section>
	<div class="modal fade schedule" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel"></div>
    <div class="modal fade edit_schedule" tabindex="-1" role="dialog"></div>

	<div class="modal fade schedule_log_modal" tabindex="-1" role="dialog"></div>
	<div class="modal fade view_modal" tabindex="-1" role="dialog"></div>
	<div class="modal fade change_status_modal" tabindex="-1" role="dialog"></div>

    @include('crm::schedule.partial.advance_followup_modal')
@endsection
@section('css')
<style>
	/* Ensure nested modals stack properly */
	.modal.schedule {
		z-index: 999998 !important;
	}
	.modal.edit_schedule {
		z-index: 1000000 !important;
	}
	.modal.schedule_log_modal {
		z-index: 999998 !important;
	}
	/* Handle multiple modal backdrops */
	.modal-backdrop {
		z-index: 999997 !important;
	}
	.modal-backdrop:last-of-type {
		z-index: 999999 !important;
	}
</style>
@endsection
@section('javascript')
	<script src="{{ asset('modules/crm/js/crm.js?v=' . $asset_v) }}"></script>
	<script type="text/javascript">
		// Fallback: define getScheduleLog if crm.js failed to load (e.g. returned HTML)
		if (typeof window.getScheduleLog === 'undefined') {
			window.getScheduleLog = function(schedule_id, modal_content) {
				modal_content = modal_content || false;
				if (!schedule_id) { toastr && toastr.error('Schedule ID is missing'); return; }
				var data = { schedule_id: schedule_id, modal_content: modal_content };
				$.ajax({
					method: 'GET',
					url: '{{ url("/crm/follow-up-log") }}',
					dataType: 'json',
					data: data,
					success: function(result) {
						if (result.success) {
							if (modal_content) {
								$('div.schedule_log_modal').html(result.log).modal('show');
							} else {
								$(".followup_timeline").html(result.log);
							}
						} else {
							toastr && toastr.error(result.msg || 'Failed to load log');
						}
					},
					error: function(xhr) {
						toastr && toastr.error('Failed to load schedule log');
					}
				});
			};
		}
		$(function () {
			$('#follow_up_date_range').daterangepicker(
		        dateRangeSettings,
		        function (start, end) {
		            $('#follow_up_date_range').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
		            follow_up_datatable.ajax.reload();
		        }
		    );
		    $('#follow_up_date_range').on('cancel.daterangepicker', function(ev, picker) {
		        $('#follow_up_date_range').val('');
		        follow_up_datatable.ajax.reload();
		    });
		    $('#followup_category_id_filter').change(function(){
		    	follow_up_datatable.ajax.reload();
		    })

		    follow_up_datatable = $("#follow_up_table").DataTable({
				processing: true,
		        serverSide: true,
		        scrollY: "80vh",
				scrollX: true,
				scrollCollapse: true,
		        ajax: {
		            url: "/crm/follow-ups",
		            data:function(d) {
		            	d.contact_id = $("#contact_id_filter").val();
		            	d.assgined_to = $("#assgined_to_filter").val();
		            	d.status = $("#status_filter").val();
		            	d.schedule_type = $("#schedule_type_filter").val();
		            	d.follow_up_by = $("#follow_up_by_filter").val();
		            	d.followup_category_id = $("#followup_category_id_filter").val();

		            	if ($('#follow_up_date_range').val()) {
		            		d.start_date_time = $('#follow_up_date_range').data('daterangepicker').startDate.format('YYYY-MM-DD');
		            		d.end_date_time = $('#follow_up_date_range').data('daterangepicker').endDate.format('YYYY-MM-DD');
		            	}
		            }
		        },
		        columnDefs: [
		            {
		                targets: [0, 7, 9],
		                orderable: false,
		                searchable: false,
		            },
		        ],
		        aaSorting: [[2, 'desc']],
		        columns: [
		        	{ data: 'action', name: 'action' },
		        	{ data: 'contact', name: 'contacts.name' },
		        	{ data: 'start_datetime', name: 'start_datetime' },
		            { data: 'end_datetime', name: 'end_datetime' },
		            { data: 'status', name: 'crm_schedules.status' },
		            { data: 'schedule_type', name: 'schedule_type' },
		            { data: 'followup_category', name: 'C.name' },
		            { data: 'users', name: 'users' },
		            { data: 'description', name: 'description'},
		            { data: 'additional_info', name: 'additional_info' },
		            { data: 'title', name: 'title' },
		            { data: 'added_by', name: 'added_by' },
		            { data: 'added_on', name: 'crm_schedules.created_at' },
		        ],
		        "fnDrawCallback": function( oSettings ) {
		        	__show_date_diff_for_human($("#follow_up_table"));
		        },

			});

		// Permanent document-level event handlers - these won't be affected by modal interactions
		$(document).off('click', '#follow_up_table .view_schedule').on('click', '#follow_up_table .view_schedule', function(e) {
			e.preventDefault();
			var url = $(this).data('href');
			console.log('View Schedule clicked:', url);
			
			// Clean up any existing modal backdrops
			cleanupModals();
			
			$.ajax({
				method: 'GET',
				url: url,
				dataType: 'html',
				success: function(result) {
					$('.schedule').html(result).modal({
						show: true,
						backdrop: true,
						keyboard: true
					});
					// Force modal to top layer
					$('.schedule').css('z-index', '999998');
					$('.modal-backdrop').css('z-index', '999997');
					// Load schedule log (no inline script in response - avoid forceFocusFn / script errors)
					var scheduleId = $('.schedule .modal-body').data('schedule-id') || url.toString().replace(/.*\//, '');
					if (scheduleId && typeof window.getScheduleLog === 'function') {
						window.getScheduleLog(scheduleId, false);
					}
					$('.schedule').off('shown.bs.tab.crm-log').on('shown.bs.tab.crm-log', 'a[href="#schedule_log"]', function() {
						if (scheduleId && typeof window.getScheduleLog === 'function') {
							window.getScheduleLog(scheduleId, false);
						}
					});
					// Initialize event handlers for buttons inside the modal
					initializeModalButtons();
				},
				error: function(xhr) {
					console.error('Error loading schedule:', xhr.responseText);
				}
			});
		});

		$(document).off('click', '#follow_up_table .view_schedule_log').on('click', '#follow_up_table .view_schedule_log', function(e) {
			e.preventDefault();
			var url = $(this).data('href');
			console.log('View Schedule Log clicked:', url);
			
			// Clean up any existing modal backdrops
			cleanupModals();
			
			$.ajax({
				method: 'GET',
				url: url,
				dataType: 'json',
				success: function(result) {
					if (result.success) {
						$('.schedule_log_modal').html(result.log).modal({
							show: true,
							backdrop: true,
							keyboard: true
						});
						// Force modal to top layer
						$('.schedule_log_modal').css('z-index', '999998');
						$('.modal-backdrop').css('z-index', '999997');
						
						// Initialize event handlers for buttons inside the modal
						initializeModalButtons();
					}
				},
				error: function(xhr) {
					console.error('Error loading schedule log:', xhr.responseText);
				}
			});
		});

		$(document).off('click', '#follow_up_table .schedule_log_add').on('click', '#follow_up_table .schedule_log_add', function(e) {
			e.preventDefault();
			var url = $(this).data('href');
			console.log('Add Schedule Log clicked:', url);
			
			// Clean up any existing modal backdrops
			cleanupModals();
			
			$.ajax({
				method: 'GET',
				url: url,
				dataType: 'html',
				success: function(result) {
					$('.schedule_log_modal').html(result).modal({
						show: true,
						backdrop: true,
						keyboard: true
					});
					// Force modal to top layer
					$('.schedule_log_modal').css('z-index', '999998');
					$('.modal-backdrop').css('z-index', '999997');
					initModalFormControls($('.schedule_log_modal'));
					initializeModalButtons();
				}
			});
		});

		$(document).off('click', '#follow_up_table .schedule_edit').on('click', '#follow_up_table .schedule_edit', function(e) {
			e.preventDefault();
			var url = $(this).data('href');
			console.log('Edit Schedule clicked:', url);
			
			// Clean up any existing modal backdrops
			cleanupModals();
			
			$.ajax({
				method: 'GET',
				url: url,
				dataType: 'html',
				success: function(result) {
					$('.edit_schedule').html(result).modal({
						show: true,
						backdrop: true,
						keyboard: true
					});
					$('.edit_schedule').css('z-index', '999998');
					$('.modal-backdrop').css('z-index', '999997');
					initModalFormControls($('.edit_schedule'));
					initializeModalButtons();
				}
			});
		});

		$(document).off('click', '#follow_up_table .schedule_delete').on('click', '#follow_up_table .schedule_delete', function(e) {
			e.preventDefault();
			var url = $(this).data('href');
			console.log('Delete Schedule clicked:', url);
			swal({
				title: LANG.sure,
				icon: "warning",
				buttons: true,
				dangerMode: true,
			}).then((confirmed) => {
				if (confirmed) {
					$.ajax({
						method: 'DELETE',
						url: url,
						dataType: 'json',
						success: function(result) {
							if (result.success) {
								toastr.success(result.msg);
								follow_up_datatable.ajax.reload();
							} else {
								toastr.error(result.msg);
							}
						}
					});
				}
			});
		});

		// Cleanup function for modals
		function cleanupModals() {
			$('.modal-backdrop').remove();
			$('body').removeClass('modal-open');
			$('.modal').modal('hide');
			setTimeout(function() {
				$('.modal-backdrop').remove();
				$('body').removeClass('modal-open');
			}, 100);
		}

		// Add global modal cleanup handlers
		$(document).on('hidden.bs.modal', '.modal', function() {
			// Remove any leftover modal backdrops
			$('.modal-backdrop').remove();
			$('body').removeClass('modal-open').removeAttr('style');
			$(this).removeData('bs.modal');
			// Force cleanup
			setTimeout(function() {
				$('.modal-backdrop').remove();
				$('body').removeClass('modal-open').removeAttr('style');
			}, 200);
		});

		// Additional cleanup on modal hide
		$(document).on('hide.bs.modal', '.modal', function() {
			setTimeout(function() {
				$('.modal-backdrop').remove();
				$('body').removeClass('modal-open');
			}, 50);
		});

		// Force cleanup on page load
		$(window).on('load', function() {
			cleanupModals();
		});

		// Initialize dropdowns (Select2) and datetimepicker inside a modal (for Add Follow-up / Add Follow-up Log forms loaded via AJAX)
		function initModalFormControls(modal) {
			if (!modal || !modal.length) return;
			modal = $(modal);
			if (typeof $.fn.select2 === 'function') {
				modal.find('.select2').each(function() {
					var $el = $(this);
					try { if ($el.hasClass('select2-hidden-accessible')) $el.select2('destroy'); } catch (e) {}
					$el.select2({ dropdownParent: modal, width: '100%' });
				});
			}
			if (typeof $.fn.datetimepicker === 'function') {
				modal.find('.datetimepicker').each(function() {
					var $el = $(this);
					try { if ($el.data('DateTimePicker')) $el.datetimepicker('destroy'); } catch (e) {}
					$el.datetimepicker({
						ignoreReadonly: true,
						format: (typeof moment_date_format !== 'undefined' ? moment_date_format : 'YYYY-MM-DD') + ' ' + (typeof moment_time_format !== 'undefined' ? moment_time_format : 'HH:mm')
					});
				});
			}
			if (typeof $.fn.validate === 'function') {
				modal.find('form').each(function() { $(this).validate(); });
			}
		}
		$(document).on('shown.bs.modal', '.schedule, .edit_schedule, .schedule_log_modal', function() {
			var $modal = $(this);
			initModalFormControls($modal);
			
			// Handle z-index for nested modals
			if ($modal.hasClass('edit_schedule')) {
				// Edit modal should be on top
				$modal.css('z-index', '1000000');
				// Update backdrop z-index
				setTimeout(function() {
					$('.modal-backdrop').each(function() {
						var $backdrop = $(this);
						if ($('.modal-backdrop').length > 1) {
							// Multiple backdrops - last one is for edit modal
							if ($backdrop.is(':last')) {
								$backdrop.css('z-index', '999999');
							} else {
								$backdrop.css('z-index', '999997');
							}
						} else {
							$backdrop.css('z-index', '999999');
						}
					});
				}, 50);
			} else if ($modal.hasClass('schedule')) {
				// Schedule modal
				$modal.css('z-index', '999998');
				setTimeout(function() {
					$('.modal-backdrop').first().css('z-index', '999997');
				}, 50);
			}
			
			// Specifically ensure status dropdown is initialized for edit modal
			if ($modal.hasClass('edit_schedule')) {
				var $statusSelect = $modal.find('#follow_up_edit_status');
				if ($statusSelect.length && !$statusSelect.hasClass('select2-hidden-accessible')) {
					setTimeout(function() {
						try {
							$statusSelect.select2({
								dropdownParent: $modal,
								width: '100%'
							});
							console.log('Status dropdown force-initialized');
						} catch(e) {
							console.error('Status dropdown init failed:', e);
						}
					}, 100);
				}
			}
		});

		// Ensure clean state on DataTable redraws
		$('#follow_up_table').on('draw.dt', function() {
			// Small delay to allow DataTable to finish rendering
			setTimeout(function() {
				$('.modal-backdrop').remove();
				$('body').removeClass('modal-open');
			}, 100);
		});

		// View / Edit / Delete for Follow Up Log entries (delegate from body so dynamic content works)
		$('body').on('click', '.view_a_schedule_log', function(e) {
			e.preventDefault();
			e.stopImmediatePropagation();
			var url = $(this).attr('data-href') || $(this).data('href');
			if (!url) {
				console.error('View schedule log: No URL found');
				toastr.error('View URL not found');
				return;
			}
			console.log('View Schedule Log clicked:', url);
			$.ajax({ 
				method: 'GET', 
				url: url, 
				dataType: 'html', 
				success: function(result) {
					$('.view_modal').html(result).modal({ show: true, backdrop: true, keyboard: true });
					$('.view_modal').css('z-index', '999998');
					$('.modal-backdrop').css('z-index', '999997');
				}, 
				error: function(xhr, status, error) {
					console.error('View schedule log error:', error);
					console.error('Status:', status);
					console.error('Response:', xhr.responseText);
					var errorMsg = 'Failed to load view';
					if (xhr.responseJSON && xhr.responseJSON.msg) {
						errorMsg = xhr.responseJSON.msg;
					} else if (xhr.status === 500) {
						errorMsg = 'Server error. Please check logs.';
					}
					toastr.error(errorMsg);
				}
			});
		});
		$('body').on('click', '.edit_schedule_log', function(e) {
			e.preventDefault();
			e.stopImmediatePropagation();
			var url = $(this).attr('data-href') || $(this).data('href');
			if (!url) {
				console.error('Edit schedule log: No URL found');
				toastr.error('Edit URL not found');
				return;
			}
			console.log('Edit Schedule Log clicked:', url);
			$.ajax({ 
				method: 'GET', 
				url: url, 
				dataType: 'html', 
				success: function(result) {
					$('.schedule_log_modal').html(result).modal({ show: true, backdrop: true, keyboard: true });
					$('.schedule_log_modal').css('z-index', '999998');
					$('.modal-backdrop').css('z-index', '999997');
					initModalFormControls($('.schedule_log_modal'));
				}, 
				error: function(xhr, status, error) {
					console.error('Edit schedule log error:', error);
					console.error('Status:', status);
					console.error('Response:', xhr.responseText);
					var errorMsg = 'Failed to load edit form';
					if (xhr.responseJSON && xhr.responseJSON.msg) {
						errorMsg = xhr.responseJSON.msg;
					} else if (xhr.status === 500) {
						errorMsg = 'Server error. Please check logs.';
					}
					toastr.error(errorMsg);
				}
			});
		});
		$('body').on('click', '.delete_schedule_log', function(e) {
			e.preventDefault();
			e.stopImmediatePropagation();
			var url = $(this).attr('data-href') || $(this).data('href');
			if (!url) {
				console.error('Delete schedule log: No URL found');
				toastr.error('Delete URL not found');
				return;
			}
			console.log('Delete Schedule Log clicked:', url);
			var sureText = (typeof LANG !== 'undefined' && LANG.sure) ? LANG.sure : 'Are you sure?';
			if (typeof swal === 'undefined') { 
				if (confirm(sureText)) doDelete(); 
			} else {
				swal({ title: sureText, icon: 'warning', buttons: true, dangerMode: true }).then(function(confirmed) {
					if (confirmed) doDelete();
				});
			}
			function doDelete() {
				$.ajax({ 
					method: 'DELETE', 
					url: url, 
					dataType: 'json', 
					success: function(result) {
						if (result.success) {
							toastr.success(result.msg);
							var sid = $('.schedule_log_modal input#schedule_id').val() || 
									   $('.schedule .modal-body input#schedule_id').val() ||
									   $('input#schedule_id').val();
							if (sid && typeof window.getScheduleLog === 'function') {
								window.getScheduleLog(sid, false);
							} else {
								// Reload the modal content
								var scheduleId = url.match(/schedule_id=(\d+)/);
								if (scheduleId && scheduleId[1] && typeof window.getScheduleLog === 'function') {
									window.getScheduleLog(scheduleId[1], false);
								}
							}
						} else { 
							toastr.error(result.msg); 
						}
					}, 
					error: function(xhr, status, error) {
						console.error('Delete schedule log error:', error);
						console.error('Status:', status);
						console.error('Response:', xhr.responseText);
						var errorMsg = 'Failed to delete';
						if (xhr.responseJSON && xhr.responseJSON.msg) {
							errorMsg = xhr.responseJSON.msg;
						} else if (xhr.status === 500) {
							errorMsg = 'Server error. Please check logs.';
						}
						toastr.error(errorMsg);
					}
				});
			}
		});

		// Handle Edit and Delete buttons inside schedule info modal
		$(document).on('click', '.schedule .schedule_edit', function(e) {
			e.preventDefault();
			e.stopImmediatePropagation();
			var url = $(this).data('href');
			if (!url) {
				console.error('Edit schedule: No URL found');
				toastr.error('Edit URL not found');
				return;
			}
			console.log('Edit Schedule from schedule_info clicked:', url);
			
			// Get schedule_for from URL or default
			var schedule_for = 'schedule_info';
			if (url.indexOf('schedule_for=') > -1) {
				schedule_for = url.split('schedule_for=')[1].split('&')[0];
			}
			
			// Don't cleanup modals - we want to keep schedule modal open
			// Just ensure edit modal appears on top
			
			$.ajax({
				method: 'GET',
				url: url,
				dataType: 'html',
				success: function(result) {
					$('.edit_schedule').html(result).modal({
						show: true,
						backdrop: true,
						keyboard: true
					});
					
					// Set higher z-index for edit modal to appear above schedule modal
					// Use multiple timeouts to ensure Bootstrap has finished rendering
					setTimeout(function() {
						$('.edit_schedule').css('z-index', '1000000');
						
						// Update backdrop z-index - handle multiple backdrops
						var backdrops = $('.modal-backdrop');
						if (backdrops.length > 1) {
							// Multiple backdrops - last one is for edit_schedule
							backdrops.each(function(index) {
								var $backdrop = $(this);
								if (index === backdrops.length - 1) {
									// Last backdrop (for edit modal) - should be between schedule modal and edit modal
									$backdrop.css('z-index', '999999');
								} else {
									// Previous backdrop(s) - for schedule modal
									$backdrop.css('z-index', '999997');
								}
							});
						} else {
							// Single backdrop - set it between schedule and edit
							backdrops.css('z-index', '999999');
						}
						
						// Ensure schedule modal stays visible but below edit modal
						$('.schedule').css('z-index', '999998');
					}, 50);
					
					// Double-check after modal is fully shown
					setTimeout(function() {
						$('.edit_schedule').css('z-index', '1000000');
						var backdrops = $('.modal-backdrop');
						if (backdrops.length > 1) {
							backdrops.last().css('z-index', '999999');
							backdrops.not(':last').css('z-index', '999997');
						} else {
							backdrops.css('z-index', '999999');
						}
						$('.schedule').css('z-index', '999998');
					}, 300);
					
					initModalFormControls($('.edit_schedule'));
					initializeModalButtons();
				},
				error: function(xhr, status, error) {
					console.error('Edit schedule error:', error);
					console.error('Status:', status);
					console.error('Response:', xhr.responseText);
					var errorMsg = 'Failed to load edit form';
					if (xhr.responseJSON && xhr.responseJSON.msg) {
						errorMsg = xhr.responseJSON.msg;
					} else if (xhr.status === 500) {
						errorMsg = 'Server error. Please check logs.';
					}
					toastr.error(errorMsg);
				}
			});
		});
		
		$(document).on('click', '.schedule .schedule_delete', function(e) {
			e.preventDefault();
			e.stopImmediatePropagation();
			var url = $(this).data('href');
			if (!url) {
				console.error('Delete schedule: No URL found');
				toastr.error('Delete URL not found');
				return;
			}
			console.log('Delete Schedule from schedule_info clicked:', url);
			
			var view_type = $('.schedule #view_type').val() || 'schedule_info';
			var data = {'view_type': view_type};
			
			swal({
				title: (typeof LANG !== 'undefined' && LANG.sure) ? LANG.sure : 'Are you sure?',
				icon: "warning",
				buttons: true,
				dangerMode: true,
			}).then((confirmed) => {
				if (confirmed) {
					$.ajax({
						method: 'DELETE',
						url: url,
						dataType: 'json',
						data: data,
						success: function(result) {
							if (result.success) {
								toastr.success(result.msg);
								// Close the schedule modal
								$('.schedule').modal('hide');
								// Reload datatable
								if (typeof follow_up_datatable !== 'undefined') {
									follow_up_datatable.ajax.reload();
								}
								if (typeof recursive_follow_up_table !== 'undefined') {
									recursive_follow_up_table.ajax.reload();
								}
								// Redirect if needed
								if (result.view_type == 'schedule_info' && result.action) {
									setTimeout(() => {
										location.replace(result.action);
									}, 1000);
								}
							} else {
								toastr.error(result.msg);
							}
						},
						error: function(xhr, status, error) {
							console.error('Delete schedule error:', error);
							console.error('Status:', status);
							console.error('Response:', xhr.responseText);
							var errorMsg = 'Failed to delete';
							if (xhr.responseJSON && xhr.responseJSON.msg) {
								errorMsg = xhr.responseJSON.msg;
							} else if (xhr.status === 500) {
								errorMsg = 'Server error. Please check logs.';
							}
							toastr.error(errorMsg);
						}
					});
				}
			});
		});
		
		// Function to initialize buttons inside modals
		function initializeModalButtons() {
			// Handle schedule_log_add buttons inside modals
			$('.modal').off('click', '.schedule_log_add').on('click', '.schedule_log_add', function(e) {
				e.preventDefault();
				var url = $(this).data('href');
				console.log('Modal Schedule Log Add clicked:', url);
				
				$.ajax({
					method: 'GET',
					url: url,
					dataType: 'html',
					success: function(result) {
						$('.schedule_log_modal').html(result).modal({
							show: true,
							backdrop: true,
							keyboard: true
						});
						$('.schedule_log_modal').css('z-index', '999998');
						$('.modal-backdrop').css('z-index', '999997');
						initModalFormControls($('.schedule_log_modal'));
					}
				});
			});

			// Handle edit buttons inside modals
			$('.modal').off('click', '.schedule_edit').on('click', '.schedule_edit', function(e) {
				e.preventDefault();
				var url = $(this).data('href');
				console.log('Modal Schedule Edit clicked:', url);
				
				$.ajax({
					method: 'GET',
					url: url,
					dataType: 'html',
					success: function(result) {
						$('.edit_schedule').html(result).modal({
							show: true,
							backdrop: true,
							keyboard: true
						});
						$('.edit_schedule').css('z-index', '999998');
						$('.modal-backdrop').css('z-index', '999997');
						initModalFormControls($('.edit_schedule'));
					}
				});
			});

			// Handle any other action buttons inside modals
			$('.modal').off('click', 'a[data-href]').on('click', 'a[data-href]', function(e) {
				if (!$(this).hasClass('schedule_log_add') && !$(this).hasClass('schedule_edit')) {
					e.preventDefault();
					var url = $(this).data('href');
					var target = $(this).data('target') || '.view_modal';
					console.log('Modal Action Link clicked:', url, 'Target:', target);
					
					$.ajax({
						method: 'GET',
						url: url,
						dataType: 'html',
						success: function(result) {
							$(target).html(result).modal({
								show: true,
								backdrop: true,
								keyboard: true
							});
							$(target).css('z-index', '999998');
							$('.modal-backdrop').css('z-index', '999997');
						}
					});
				}
			});
		}

			recursive_follow_up_table = $("#recursive_follow_up_table").DataTable({
				processing: true,
		        serverSide: true,
		        scrollY: "80vh",
				scrollX: true,
				scrollCollapse: true,
		        ajax: {
		            url: "/crm/follow-ups",
		            data:function(d) {
		            	d.assgined_to = $("#assgined_to_filter").val();
		            	d.is_recursive = 1;
		            }
		        },
		        columnDefs: [
		            {
		                targets: [0, 6],
		                orderable: false,
		                searchable: false,
		            },
		        ],
		        aaSorting: [[2, 'desc']],
		        columns: [
		        	{ data: 'action', name: 'action' },
		            { data: 'status', name: 'crm_schedules.status' },
		            { data: 'schedule_type', name: 'schedule_type' },
		            { data: 'followup_category', name: 'C.name' },
		            { data: 'follow_up_by', name: 'crm_schedules.follow_up_by' },
		            { data: 'recursion_days', name: 'crm_schedules.recursion_days' },
		            { data: 'users', name: 'users' },
		            { data: 'description', name: 'description'},
		            { data: 'additional_info', name: 'additional_info' },
		            { data: 'title', name: 'title' },
		            { data: 'added_by', name: 'added_by' },
		            { data: 'added_on', name: 'crm_schedules.created_at' },
		        ]
			});

			$(document).on('change', '#contact_id_filter, #assgined_to_filter, #status_filter, #schedule_type_filter, #follow_up_by_filter', function() {
			    follow_up_datatable.ajax.reload();
			    recursive_follow_up_table.ajax.reload();
			});
			
			// Set default date from get parameter
	        @if(!empty($default_start_date) && !empty($default_end_date))
	            $('#follow_up_date_range').val({{$default_start_date . ' - ' . $default_end_date}});
	            $('#follow_up_date_range').data('daterangepicker').setStartDate('{{$default_start_date}}');
	            $('#follow_up_date_range').data('daterangepicker').setEndDate('{{$default_end_date}}');
	            follow_up_datatable.ajax.reload();
	        @endif

            // Add schedule
            $(document).on('click', '.btn-add-schedule', function() {
                var url = $(this).data('href') ? $(this).data('href') : $("#schedule_create_url").val();
                $.ajax({
                    method: 'GET',
                    url: url,
                    dataType: 'html',
                    success: function(result) {
                        $('.schedule').html(result).modal('show');
                        $('#advance_followup_modal').modal('hide');
                        initModalFormControls($('.schedule'));
                    }
                });
            });

            // Handle log form submission
            $(document).on('submit', 'form#schedule_log_form', function(e) {
                e.preventDefault();
                var data = $(this).serialize();
                var url = $(this).attr('action');
                var method = $(this).attr('method');

                $.ajax({
                    method: method,
                    url: url,
                    dataType: 'json',
                    data: data,
                    success: function(result) {
                        if (result.success == true) {
                            $('.schedule_log_modal').modal('hide');
                            toastr.success(result.msg);
                            if (typeof follow_up_datatable !== 'undefined') {
                                follow_up_datatable.ajax.reload();
                            }
                            if($("input#schedule_id").val() !== undefined){
                                getScheduleLog($("input#schedule_id").val());
                            }
                        } else {
                            toastr.error(result.msg);
                        }
                    },
                });
            });

            // Handle schedule form submission (Add/Edit)
            $(document).on('submit', 'form#add_schedule, form#edit_schedule', function(e) {
                e.preventDefault();
                var data = $(this).serialize();
                var url = $(this).attr('action');
                var method = $(this).attr('method');

                $.ajax({
                    method: method,
                    url: url,
                    dataType: 'json',
                    data: data,
                    success: function(result) {
                        if (result.success == true) {
                            $('.schedule, .edit_schedule').modal('hide');
                            toastr.success(result.msg);
                            if (typeof follow_up_datatable !== 'undefined') {
                                follow_up_datatable.ajax.reload();
                            }
                        } else {
                            toastr.error(result.msg);
                        }
                    },
                });
            });
		        
		});
	</script>
@endsection