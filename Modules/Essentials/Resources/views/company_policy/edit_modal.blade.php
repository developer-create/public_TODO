<div class="modal-dialog" role="document">
    <div class="modal-content">
        {!! Form::open(['route' => ['company-policies.update', $policy->id], 'method' => 'put', 'id' => 'policy_form', 'files' => true]) !!}
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h4 class="modal-title">@lang('essentials::lang.edit_policy')</h4>
        </div>
        <div class="modal-body">
            <div class="form-group">
                {!! Form::label('name', __('essentials::lang.policy_name') . ':*') !!}
                {!! Form::text('name', $policy->name, ['class' => 'form-control', 'placeholder' => __('essentials::lang.policy_name'), 'required', 'autocomplete' => 'off']) !!}
            </div>

            <div class="form-group">
                {!! Form::label('description', __('essentials::lang.description') . ':') !!}
                {!! Form::textarea('description', $policy->description, ['class' => 'form-control', 'placeholder' => __('essentials::lang.description'), 'rows' => 4, 'autocomplete' => 'off']) !!}
            </div>

            @if($policy->file_name)
            <div class="form-group">
                <label>@lang('essentials::lang.current_file')</label>
                <p>
                    <strong>{{ $policy->file_name }}</strong>
                    <a href="{{ route('company-policies.download', [$policy->id]) }}" class="btn btn-xs btn-info" target="_blank">
                        <i class="fa fa-download"></i> @lang('essentials::lang.download')
                    </a>
                </p>
            </div>
            @endif

            <div class="form-group">
                {!! Form::label('policy_file', __('essentials::lang.upload_new_file') . ':') !!}
                <input type="file" name="policy_file" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx,.txt,.zip">
                <small class="text-muted">@lang('essentials::lang.leave_empty_to_keep_current')</small>
            </div>
        </div>
        <div class="modal-footer">
            <button type="submit" class="btn btn-primary">@lang('messages.submit')</button>
            <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.close')</button>
        </div>
        {!! Form::close() !!}
    </div>
</div>
