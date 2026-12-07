<div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
        {!! Form::open(['url' => action([\Modules\Crm\Http\Controllers\ScheduleLogController::class, 'update'], ['follow_up_log' => $schedule_log->id]), 'method' => 'put', 'id' => 'schedule_log_form' ]) !!}
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="myModalLabel">
                    @lang('crm::lang.edit_schedule_log')
                </h4>
            </div>
            <div class="modal-body">
                <!-- schedule id -->
                <input type="hidden" name="schedule_id" value="{{$schedule->id}}">
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            {!! Form::label('subject', __('crm::lang.subject') . ':*') !!}
                            {!! Form::text('subject', $schedule_log->subject, ['class' => 'form-control', 'required']); !!}
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            {!! Form::label('log_type', __('crm::lang.log_type') .':*') !!}
                            {!! Form::select('log_type', ['call' => __('crm::lang.call'), 'sms' => __('crm::lang.sms'), 'meeting' => __('crm::lang.meeting'), 'email' => __('business.email')], $schedule_log->log_type, ['class' => 'form-control select2', 'placeholder' => __('messages.please_select'), 'required', 'style' => 'width: 100%;']); !!}
                        </div>
                    </div>
                    <div class="col-md-4">
                       <div class="form-group">
                            {!! Form::label('start_datetime', __('crm::lang.start_datetime') . ':*' )!!}
                            {!! Form::text('start_datetime', !empty($schedule_log->start_datetime) ? @format_datetime($schedule_log->start_datetime) : '', ['class' => 'form-control datetimepicker', 'required', 'readonly']) !!}
                       </div>
                    </div>
                    <div class="col-md-4">
                       <div class="form-group">
                            {!! Form::label('end_datetime', __('crm::lang.end_datetime') . ':*' )!!}
                            {!! Form::text('end_datetime', !empty($schedule_log->end_datetime) ? @format_datetime($schedule_log->end_datetime) : '', ['class' => 'form-control datetimepicker', 'required', 'readonly']) !!}
                       </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            {!! Form::label('description', __('lang_v1.description') . ':') !!}
                            {!! Form::textarea('description', $schedule_log->description, ['class' => 'form-control ', 'id' => 'description']); !!}
                        </div>
                    </div>
                </div>
                <hr>
                <div class="row">
                    <div class="col-md-4">
                       <div class="form-group">
                            {!! Form::label('status', __('crm::lang.schedule_status') .':') !!}
                            {!! Form::select('status', $statuses, $schedule->status, ['class' => 'form-control select2', 'placeholder' => __('messages.please_select'), 'style' => 'width: 100%;']); !!}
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
    $(document).ready(function(){
        var $modal = $('.schedule_log_modal');
        $('#schedule_log_form').validate();
        $('.datetimepicker').datetimepicker({
            ignoreReadonly: true,
            format: moment_date_format + ' ' + moment_time_format
        });
        // Initialize Select2 with dropdownParent for modal compatibility
        $modal.find('.select2').each(function() {
            var $select = $(this);
            // Destroy existing instance if any
            if ($select.hasClass('select2-hidden-accessible')) {
                try {
                    $select.select2('destroy');
                } catch(e) {}
            }
            // Initialize with dropdownParent set to modal
            $select.select2({
                dropdownParent: $modal,
                width: '100%'
            });
        });

        // Handle form submission via AJAX to prevent JSON from showing
        $('#schedule_log_form').on('submit', function(e){
            e.preventDefault();
            e.stopImmediatePropagation();
            
            if (!$(this).valid()) {
                return false;
            }

            var data = $(this).serialize();
            var url = $(this).attr('action');

            $.ajax({
                method: 'POST',
                url: url,
                dataType: 'json',
                data: data,
                success: function(result) {
                    if (result.success) {
                        $('.schedule_log_modal').modal('hide');
                        toastr.success(result.msg);
                        // Reload table if it exists
                        if (typeof follow_up_datatable !== 'undefined') {
                            follow_up_datatable.ajax.reload();
                        }
                        // Reload schedule log if function exists
                        if (typeof getScheduleLog === 'function') {
                            getScheduleLog($("input#schedule_id").val());
                        }
                    } else {
                        toastr.error(result.msg);
                    }
                }
            });
        });
    });
</script>