@php
    $expense = $expense ?? null;
    $document_mimes = implode(',', array_keys(config('constants.document_upload_mimes_types')));
    $max_size_mb = config('constants.document_size_limit') / 1000000;
@endphp
<div class="col-sm-4">
    <div class="form-group">
        {!! Form::label('document', __('purchase.attach_document') . ':') !!}
        {!! Form::file('document', ['id' => 'upload_document', 'accept' => $document_mimes]); !!}
        <small><p class="help-block">@lang('purchase.max_file_size', ['size' => $max_size_mb])
        @includeIf('components.document_help_text')</p></small>
        @if(!empty($expense->document))
            <p class="help-block">
                <a href="{{ url('uploads/documents/'.$expense->document) }}" download="">
                    <i class="fa fa-download"></i> @lang('purchase.download_document')
                </a>
            </p>
        @endif
    </div>
</div>
<div class="col-sm-4">
    <div class="form-group">
        {!! Form::label('document_2', __('expense.attach_document_2') . ':') !!}
        {!! Form::file('document_2', ['id' => 'upload_document_2', 'accept' => $document_mimes]); !!}
        <small><p class="help-block">@lang('purchase.max_file_size', ['size' => $max_size_mb])
        @includeIf('components.document_help_text')</p></small>
        @if(!empty($expense->document_2))
            <p class="help-block">
                <a href="{{ url('uploads/documents/'.$expense->document_2) }}" download="">
                    <i class="fa fa-download"></i> @lang('purchase.download_document')
                </a>
            </p>
        @endif
    </div>
</div>
