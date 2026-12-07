<div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
        {!! Form::open(['url' => action([\Modules\Crm\Http\Controllers\ScheduleController::class, 'update'], ['follow_up' => $schedule->id]), 'method' => 'put', 'id' => 'edit_schedule' ]) !!}
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="myModalLabel">
                    @lang('crm::lang.edit_schedule')
                </h4>
            </div>
            <div class="modal-body">
                @php
                    if($schedule_for == 'lead' || (isset($schedule->customer) && $schedule->customer && $schedule->customer->type == 'lead'))
                    {
                        $label = __('crm::lang.lead');
                    } else {
                        $label = __('contact.customer');
                    }
                @endphp
                <input type="hidden" name="schedule_for" value="{{$schedule_for}}" id="schedule_for">
                <div class="row">
                    <div class="col-md-8">
                       <div class="form-group">
                            {!! Form::label('title', __('crm::lang.title') . ':*' )!!}
                            {!! Form::text('title', $schedule->title, ['class' => 'form-control', 'required' ]) !!}
                       </div>
                    </div>
                    <div class="col-md-4">
                       <div class="form-group">
                            {!! Form::label('contact_id', $label .':*') !!}
                            {!! Form::select('contact_id', $customers, $schedule->contact_id, ['class' => 'form-control select2', 'placeholder' => __('messages.please_select'), 'required', 'style' => 'width: 100%;']); !!}
                       </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                       <div class="form-group">
                            {!! Form::label('status', __('sale.status') .':') !!}
                            {!! Form::select('status', $statuses, $schedule->status, ['class' => 'form-control select2', 'style' => 'width: 100%;', 'id' => 'follow_up_edit_status']); !!}
                       </div>
                    </div>
                    <div class="col-md-4">
                       <div class="form-group">
                            {!! Form::label('start_datetime', __('crm::lang.start_datetime') . ':*' )!!}
                            {!! Form::text('start_datetime', !empty($schedule->start_datetime) ? @format_datetime($schedule->start_datetime) : '', ['class' => 'form-control datetimepicker', 'required', 'readonly']) !!}
                       </div>
                    </div>
                    <div class="col-md-4">
                       <div class="form-group">
                            {!! Form::label('end_datetime', __('crm::lang.end_datetime') . ':*' )!!}
                            {!! Form::text('end_datetime', !empty($schedule->end_datetime) ? @format_datetime($schedule->end_datetime) : '', ['class' => 'form-control datetimepicker', 'required', 'readonly']) !!}
                       </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            {!! Form::label('description', __('lang_v1.description') . ':') !!}
                            {!! Form::textarea('description', $schedule->description, ['class' => 'form-control ', 'id' => 'schedule_description']); !!}
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            {!! Form::label('schedule_type', __('crm::lang.schedule_type') .':*') !!}
                            {!! Form::select('schedule_type', $follow_up_types, $schedule->schedule_type, ['class' => 'form-control select2', 'placeholder' => __('messages.please_select'), 'required', 'style' => 'width: 100%;']); !!}
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            {!! Form::label('followup_category_id', __('crm::lang.followup_category') .':*') !!}
                            {!! Form::select('followup_category_id', $followup_category, $schedule->followup_category_id, ['class' => 'form-control select2', 'required', 'style' => 'width: 100%;', 'placeholder' => __('messages.please_select')]); !!}
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            {!! Form::label('user_id', __('crm::lang.assgined') .':*') !!}
                            {!! Form::select('user_id[]', $users, $schedule->users ? $schedule->users->pluck('id')->toArray() : [], ['class' => 'form-control select2', 'multiple', 'required', 'style' => 'width: 100%;']); !!}
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>
                                {!! Form::checkbox('allow_notification', 1, $schedule->allow_notification, ['class' => 'input-icheck', 'id' => 'allow_notification']); !!}
                                @lang('crm::lang.send_notification')
                            </label>
                            @show_tooltip(__('crm::lang.send_schedule_notificatoion'))
                        </div>
                    </div>
                    <div class="clearfix"></div>
                    <div class="allow_notification_elements">
                        <div class="col-md-6">
                            {!! Form::label('notify_via', __('crm::lang.notify_via') .':*') !!} 
                            <div class="form-group checkbox-inline">
                                <label>
                                    {!! Form::checkbox('notify_via[sms]', 1, isset($schedule->notify_via['sms']) ? $schedule->notify_via['sms'] : 0, ['class' => 'input-icheck']); !!}
                                    @lang('crm::lang.sms')
                                </label>
                            </div>
                            <div class="form-group checkbox-inline">
                                <label>
                                    {!! Form::checkbox('notify_via[mail]', 1, isset($schedule->notify_via['mail']) ? $schedule->notify_via['mail'] : 0, ['class' => 'input-icheck']); !!}
                                    @lang('business.email')
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <div class="multi-input">
                                    {!! Form::label('notify_before', __('crm::lang.notify_before') . ':*') !!}
                                    <br/>
                                    {!! Form::number('notify_before', $schedule->notify_before, ['class' => 'form-control width-40 pull-left', 'placeholder' => __('crm::lang.notify_before'), 'required']); !!}

                                    {!! Form::select('notify_type', $notify_type, $schedule->notify_type, ['class' => 'form-control width-60 pull-left']); !!}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">
                @lang('messages.close')
                </button>
                <button type="submit" class="btn btn-primary">
                    @lang('messages.update')
                </button>
            </div>
        {!! Form::close() !!}
    </div>
</div>

<script type="text/javascript">
    // CRITICAL: Initialize status dropdown - works independently of crm.js
    (function() {
        'use strict';
        
        function initStatusDropdown() {
            // Check if jQuery and Select2 are available
            if (typeof window.jQuery === 'undefined' || typeof window.jQuery.fn.select2 === 'undefined') {
                console.log('Waiting for jQuery/Select2...');
                return false;
            }
            
            var $ = window.jQuery;
            var $statusSelect = $('#follow_up_edit_status');
            
            if (!$statusSelect.length) {
                return false; // Element not found yet
            }
            
            // Check if already initialized
            if ($statusSelect.hasClass('select2-hidden-accessible')) {
                console.log('Status dropdown already initialized');
                return true;
            }
            
            // Find modal parent
            var $modal = $statusSelect.closest('.modal');
            if (!$modal.length) {
                $modal = $('.edit_schedule');
            }
            if (!$modal.length) {
                $modal = $('body');
            }
            
            try {
                // Destroy existing instance if any
                try {
                    if ($statusSelect.data('select2')) {
                        $statusSelect.select2('destroy');
                    }
                } catch(e) {}
                
                // Initialize Select2
                $statusSelect.select2({
                    dropdownParent: $modal,
                    width: '100%',
                    allowClear: false
                });
                
                console.log('✅ Status dropdown initialized! Value:', $statusSelect.val());
                return true;
            } catch(e) {
                console.error('❌ Status dropdown init failed:', e);
                return false;
            }
        }
        
        // Try initialization multiple times
        var attempts = 0;
        var maxAttempts = 20;
        
        function tryInit() {
            attempts++;
            if (initStatusDropdown()) {
                return; // Success
            }
            
            if (attempts < maxAttempts) {
                setTimeout(tryInit, 200);
            } else {
                console.error('❌ Failed to initialize status dropdown after', maxAttempts, 'attempts');
            }
        }
        
        // Start trying when DOM is ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                setTimeout(tryInit, 100);
            });
        } else {
            setTimeout(tryInit, 100);
        }
        
        // Also try when modal is shown (for AJAX-loaded modals)
        if (typeof window.jQuery !== 'undefined') {
            window.jQuery(document).on('shown.bs.modal', '.edit_schedule', function() {
                attempts = 0; // Reset attempts
                setTimeout(tryInit, 50);
            });
        }
    })();
    
    // Form initialization
    jQuery(document).ready(function($){
        // Initialize iCheck for checkboxes
        $('input.input-icheck').iCheck({
            checkboxClass: 'icheckbox_square-blue'
        });
        
        // Handle notification checkbox visibility
        $('#allow_notification').on('ifChanged', function(event){
            if($(this).is(':checked')){
                $('.allow_notification_elements').removeClass('hide');
            } else {
                $('.allow_notification_elements').addClass('hide');
            }
        });
        
        if($('#allow_notification').is(':checked')){
            $('.allow_notification_elements').removeClass('hide');
        }
        
        // Initialize form validation
        $('#edit_schedule').validate();

        // Handle AJAX submission
        $('#edit_schedule').on('submit', function(e){
            e.preventDefault();
            e.stopImmediatePropagation();

            if (!$(this).valid()) { return false; }

            // Ensure Select2 values are synced before serialization
            $(this).find('.select2').each(function() {
                var $select = $(this);
                // Force Select2 to sync with underlying select
                if ($select.hasClass('select2-hidden-accessible')) {
                    $select.trigger('change.select2');
                }
            });

            var data = $(this).serialize();
            var url = $(this).attr('action');

            // Explicitly ensure status is included
            var statusValue = $('#follow_up_edit_status').val();
            console.log('Status value before submit:', statusValue);
            
            if (statusValue) {
                // Add status to data if not already present
                if (data.indexOf('status=') === -1) {
                    data += '&status=' + encodeURIComponent(statusValue);
                } else {
                    // Replace existing status value
                    data = data.replace(/status=[^&]*/, 'status=' + encodeURIComponent(statusValue));
                }
            }
            
            console.log('Form data being sent:', data);

            $.ajax({
                method: 'POST',
                url: url,
                dataType: 'json',
                data: data,
                success: function(result) {
                    if (result.success) {
                        $('.edit_schedule').modal('hide');
                        toastr.success(result.msg);
                        if (typeof follow_up_datatable !== 'undefined') {
                            follow_up_datatable.ajax.reload();
                        }
                        if (typeof recursive_follow_up_table !== 'undefined') {
                            recursive_follow_up_table.ajax.reload();
                        }
                    } else {
                        toastr.error(result.msg);
                    }
                },
                error: function(xhr) {
                    console.error('Error:', xhr);
                    toastr.error('Failed to update follow-up');
                }
            });
        });
    });
</script>