<div class="modal fade" id="break_reason_modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title">@lang('essentials::lang.start_break')</h4>
            </div>
            <div class="modal-body">
                <input type="hidden" id="break_attendance_id" value="">
                <div class="form-group">
                    <label>@lang('essentials::lang.break_reason') *</label>
                    <textarea id="break_reason_input" class="form-control" rows="3" placeholder="@lang('essentials::lang.break_reason_placeholder')"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.cancel')</button>
                <button type="button" class="btn btn-danger" id="confirm_break_start_btn">@lang('essentials::lang.start_break')</button>
            </div>
        </div>
    </div>
</div>
