<div class="modal-dialog" role="document">
    <div class="modal-content">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h4 class="modal-title">@lang('essentials::lang.view') @lang('essentials::lang.policy_name')</h4>
        </div>
        <div class="modal-body">
            <div class="row">
                <div class="col-md-12">
                    <h4><strong>{{ $policy->name }}</strong></h4>
                    <hr>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <strong>@lang('essentials::lang.uploaded_by'):</strong>
                    {{ $policy->uploadedBy->first_name }} {{ $policy->uploadedBy->last_name }}
                </div>
                <div class="col-md-6">
                    <strong>@lang('essentials::lang.created_date'):</strong>
                    {{ \Carbon\Carbon::parse($policy->created_at)->format('d-m-Y H:i') }}
                </div>
            </div>
            
            <div class="row" style="margin-top: 15px;">
                <div class="col-md-12">
                    <strong>@lang('essentials::lang.description'):</strong>
                    <p>{{ $policy->description ?: __('essentials::lang.no_description') }}</p>
                </div>
            </div>
            
            @if($policy->file_name)
            <div class="row" style="margin-top: 15px;">
                <div class="col-md-12">
                    <strong>@lang('essentials::lang.attached_file'):</strong>
                    <div class="well well-sm" style="margin-top: 5px;">
                        <i class="fa fa-file"></i> {{ $policy->file_name }}
                        <a href="{{ route('company-policies.download', [$policy->id]) }}" class="btn btn-xs btn-success pull-right">
                            <i class="fa fa-download"></i> @lang('essentials::lang.download')
                        </a>
                    </div>
                </div>
            </div>
            @endif
        </div>
        <div class="modal-footer">
            <a href="#" data-href="{{ route('company-policies.edit', [$policy->id]) }}" data-container="#policy_modal" class="btn btn-primary btn-modal">
                <i class="fas fa-edit"></i> @lang('messages.edit')
            </a>
            <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.close')</button>
        </div>
    </div>
</div>