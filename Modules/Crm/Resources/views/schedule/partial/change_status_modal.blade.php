<div class="modal-dialog" role="document">
    <div class="modal-content">
        {!! Form::open(['url' => $update_status_url, 'method' => 'put', 'id' => 'change_schedule_status_form']) !!}
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h4 class="modal-title">@lang('crm::lang.schedule_status') – @lang('messages.change')</h4>
        </div>
        <div class="modal-body">
            <input type="hidden" name="_method" value="PUT">
            <input type="hidden" name="schedule_id" value="{{ $schedule->id }}">
            <div class="form-group">
                {!! Form::label('status', __('crm::lang.schedule_status') . ':') !!}
                {!! Form::select('status', $statuses, $schedule->status, ['class' => 'form-control select2', 'style' => 'width: 100%;', 'required']); !!}
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.close')</button>
            <button type="submit" class="btn btn-primary">@lang('messages.save')</button>
        </div>
        {!! Form::close() !!}
    </div>
</div>
