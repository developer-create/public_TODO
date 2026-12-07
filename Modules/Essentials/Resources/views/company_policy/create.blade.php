<div class="modal-dialog" role="document">
    <div class="modal-content">
        {!! Form::open(['url' => action([\Modules\Essentials\Http\Controllers\CompanyPolicyController::class, 'store']), 'method' => 'post', 'id' => 'policy_form', 'files' => true]) !!}
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h4 class="modal-title">@lang('essentials::lang.add_policy')</h4>
        </div>
        <div class="modal-body">
            <div class="form-group">
                {!! Form::label('name', __('essentials::lang.policy_name') . ':*') !!}
                {!! Form::text('name', null, ['class' => 'form-control', 'placeholder' => __('essentials::lang.policy_name'), 'required']) !!}
            </div>

            <div class="form-group">
                {!! Form::label('description', __('essentials::lang.description') . ':') !!}
                {!! Form::textarea('description', null, ['class' => 'form-control', 'placeholder' => __('essentials::lang.description'), 'rows' => 4]) !!}
            </div>

            <div class="form-group">
                {!! Form::label('policy_file', __('essentials::lang.upload_file') . ':*') !!}
                <input type="file" name="policy_file" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx,.txt,.zip" required>
                <small class="text-muted">@lang('essentials::lang.allowed_file_types'): PDF, DOC, DOCX, XLS, XLSX, TXT, ZIP</small>
            </div>
        </div>
        <div class="modal-footer">
            <button type="submit" class="btn btn-primary">@lang('messages.submit')</button>
            <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.close')</button>
        </div>
        {!! Form::close() !!}
    </div>
</div>
