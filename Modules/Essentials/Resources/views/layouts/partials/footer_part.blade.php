@if(Module::has('Essentials'))
  @include('essentials::attendance.clock_in_clock_out_modal')
  @include('essentials::attendance.break_reason_modal')
@endif
<script type="text/javascript">
    window.updateBreakButtonUi = window.updateBreakButtonUi || function(onBreak) {
        var breakLabel = onBreak ? '{{ __("essentials::lang.end_break") }}' : '{{ __("essentials::lang.break_time") }}';
        $('.break_time_btn').each(function() {
            var $btn = $(this);
            $btn.removeClass('bg-red bg-green');
            if (onBreak) {
                $btn.addClass('bg-red').data('on-break', '1');
            } else {
                $btn.addClass('bg-green').data('on-break', '0');
            }
            $btn.attr('title', breakLabel);
            if ($btn.data('bs.tooltip')) {
                $btn.tooltip('dispose').tooltip();
            }
            $btn.find('.break_time_btn_text').text(breakLabel);
        });
    };

    window.closeBreakReasonModal = window.closeBreakReasonModal || function() {
        var $modal = $('#break_reason_modal');
        if (!$modal.length) {
            return;
        }
        $modal.modal('hide');
        $('#break_reason_input').val('');
        $('#break_attendance_id').val('');
        $('body').removeClass('modal-open').css({ paddingRight: '', overflow: '' });
        $('.modal-backdrop').remove();
    };

    window.postAttendanceBreak = function(payload, callback) {
        $.ajax({
            method: 'POST',
            url: "{{ action([\Modules\Essentials\Http\Controllers\AttendanceController::class, 'toggleBreak']) }}",
            dataType: 'json',
            data: Object.assign({_token: '{{ csrf_token() }}'}, payload || {}),
            success: function(result) {
                try {
                    if (result.success) {
                        toastr.success(result.msg);
                        updateBreakButtonUi(result.on_break === true);
                        if (typeof attendance_table !== 'undefined' && attendance_table && attendance_table.ajax) {
                            attendance_table.ajax.reload(null, false);
                        }
                        if (payload && payload.reason) {
                            closeBreakReasonModal();
                        }
                    } else {
                        toastr.error(result.msg);
                    }
                } catch (e) {
                    if (result && result.success && payload && payload.reason) {
                        closeBreakReasonModal();
                    }
                }
                if (typeof callback === 'function') {
                    callback(result);
                }
            },
            error: function(xhr) {
                var msg = '{{ __("messages.something_went_wrong") }}';
                if (xhr.responseJSON && xhr.responseJSON.msg) {
                    msg = xhr.responseJSON.msg;
                }
                toastr.error(msg);
                if (typeof callback === 'function') {
                    callback({ success: false, msg: msg });
                }
            },
        });
    };

	$(document).ready( function(){
        $('#essentials_dob').datepicker();
		$('.clock_in_btn, .clock_out_btn').click( function() {
            var type = $(this).data('type');
            if (type == 'clock_in') {
                $('#clock_in_clock_out_modal').find('#clock_in_text').removeClass('hide');
                $('#clock_in_clock_out_modal').find('#clock_out_text').addClass('hide');
                $('#clock_in_clock_out_modal').find('.clock_in_note').removeClass('hide');
                $('#clock_in_clock_out_modal').find('.clock_out_note').addClass('hide');
            } else if (type == 'clock_out') {
                $('#clock_in_clock_out_modal').find('#clock_in_text').addClass('hide');
                $('#clock_in_clock_out_modal').find('#clock_out_text').removeClass('hide');
                $('#clock_in_clock_out_modal').find('.clock_in_note').addClass('hide');
                $('#clock_in_clock_out_modal').find('.clock_out_note').removeClass('hide');
            }
            $('#clock_in_clock_out_modal').find('input#type').val(type);

            $('#clock_in_clock_out_modal').modal('show');
        });
	});

	$(document).on('submit', 'form#clock_in_clock_out_form', function(e) {
        e.preventDefault();
        var $form = $(this);
        var $submitBtn = $form.find('button[type="submit"]');

        @if(auth()->check() && (int)auth()->user()->id === 61)
            $form.find('#clock_in_out_location').val('');
        @else
            if (typeof window.validateClockInOutLocation === 'function' && !window.validateClockInOutLocation()) {
                return false;
            }
        @endif

        $submitBtn.attr('disabled', true);
        var data = $form.serialize();

        $.ajax({
            method: $form.attr('method'),
            url: $form.attr('action'),
            dataType: 'json',
            data: data,
            success: function(result) {
                if (result && result.success == true) {
                    $('div#clock_in_clock_out_modal').modal('hide');

                    var shift_details = document.createElement("div");
                    if (result.current_shift) {
                        shift_details.innerHTML = result.current_shift;
                    }

                    swal({
                        title: result.msg,
                        content: shift_details,
                        icon: 'success'
                    });

                    if (typeof attendance_table !== 'undefined' && attendance_table && attendance_table.ajax) {
                        attendance_table.ajax.reload();
                    }
                    if (result.type == 'clock_in') {
                        $('.clock_in_btn').addClass('hide');
                        $('.clock_out_btn').removeClass('hide');
                        $('.break_time_btn').removeClass('hide');
                        updateBreakButtonUi(false);
                    } else if(result.type == 'clock_out') {
                        $('.clock_out_btn').addClass('hide');
                        $('.clock_in_btn').removeClass('hide');
                        $('.break_time_btn').addClass('hide');
                        updateBreakButtonUi(false);
                    }
                    $form[0].reset();
                } else {
                    var shift_details = document.createElement("p");
                    if (result && result.shift_details) {
                        shift_details.innerHTML = result.shift_details;
                    }

                    swal({
                        title: (result && result.msg) ? result.msg : '{{ __("messages.something_went_wrong") }}',
                        content: shift_details,
                        icon: 'error'
                    });
                }
                $submitBtn.removeAttr('disabled');
            },
            error: function(xhr) {
                var msg = '{{ __("messages.something_went_wrong") }}';
                if (xhr.responseJSON && (xhr.responseJSON.msg || xhr.responseJSON.message)) {
                    msg = xhr.responseJSON.msg || xhr.responseJSON.message;
                }
                swal({
                    title: msg,
                    icon: 'error'
                });
                $submitBtn.removeAttr('disabled');
            }
        });
    });

    $(document).on('click', '.break_time_btn', function() {
        if ($(this).data('on-break') == '1') {
            postAttendanceBreak({});
            return;
        }
        $('#break_attendance_id').val('');
        $('#break_reason_input').val('');
        $('#break_reason_modal').modal('show');
    });

    $(document).on('click', '#confirm_break_start_btn', function() {
        var $btn = $(this);
        var reason = $('#break_reason_input').val().trim();
        if (!reason) {
            toastr.error("{{ __('essentials::lang.break_reason_required') }}");
            return;
        }
        $btn.prop('disabled', true);
        postAttendanceBreak({
            reason: reason,
            attendance_id: $('#break_attendance_id').val() || ''
        }, function(result) {
            $btn.prop('disabled', false);
            if (result && result.success) {
                closeBreakReasonModal();
            }
        });
    });

    function getFullAddress() {
        @if(auth()->check() && (int)auth()->user()->id === 61)
            $("div.ask_location").show();
            $("span.location_required").html('<span class="text-danger" style="color: red !important; font-weight: bold;"><i class="fas fa-exclamation-triangle"></i> No location available</span>');
            $("span.clock_in_out_location").text('');
            $("input#clock_in_out_location").val('');
            return;
        @endif
        if (navigator.geolocation) {
          navigator.geolocation.getCurrentPosition(
            (position) => {
                var latitude = position.coords.latitude;
                var longitude = position.coords.longitude;

                $.ajax({
                    url: '/user-location/' + latitude + ',' + longitude,
                    dataType: 'json',
                    success: function(result) {
                        if (typeof result.address !== 'undefined') {

                            $("input#clock_in_out_location").val(result.address);
                            $("span.clock_in_out_location").text(result.address);
                            $("div.ask_location").hide();
                        } else if (typeof result.error_message !== 'undefined') {
                            console.log(result.error_message);
                        }
                    }
                });

            },
            () => {
                $("div.ask_location").show();
                $("span.location_required").text("{{__('essentials::lang.you_must_enable_location')}}")
              console.log( "Error: The Geolocation service failed.");
            }
          );
        } else {
            $("div.ask_location").show();
            $("span.location_required").text("{{__('essentials::lang.you_must_enable_location')}}")
          // Browser doesn't support Geolocation
          console.log("Browser doesn't support Geolocation");
        }
    }
</script>