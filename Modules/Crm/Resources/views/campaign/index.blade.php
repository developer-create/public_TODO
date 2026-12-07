@extends('layouts.app')

@section('title', __('crm::lang.campaigns'))

@section('content')
@include('crm::layouts.nav')
<!-- Content Header (Page header) -->
<section class="content-header no-print">
   <h1>@lang('crm::lang.campaigns')</h1>
</section>
<section class="content no-print">
	@component('components.filters', ['title' => __('report.filters')])
        <div class="row">
            <div class="col-md-4">
                <div class="form-group">
                    {!! Form::label('campaign_status', __('lang_v1.status') . ':') !!}
                    {!! Form::select('campaign_status', [
                        '' => __('messages.all'),
                        'draft' => __('sale.draft'),
                        'sent' => __('crm::lang.sent'),
                    ], null, ['class' => 'form-control select2', 'id' => 'campaign_status_filter', 'placeholder' => __('messages.all')]); !!}
                </div>
            </div>
        </div>
    @endcomponent
	@component('components.widget', ['class' => 'box-primary', 'title' => __('crm::lang.all_campaigns')])
        @slot('tool')
        	<div class="box-tools">
                <a class="btn btn-sm btn-primary pull-right m-5" href="{{action([\Modules\Crm\Http\Controllers\CampaignController::class, 'create'])}}">
                    <i class="fa fa-plus"></i> @lang('messages.add')
                </a>
            </div>
        @endslot
        <div class="table-responsive">
        	<table class="table table-bordered table-striped" id="campaigns_table">
		        <thead>
		            <tr>
		                <th> @lang('messages.action')</th>
		                <th>@lang('crm::lang.campaign_name')</th>
		                <th>@lang('crm::lang.campaign_type')</th>
		                <th>@lang('business.created_by')</th>
                        <th>@lang('lang_v1.created_at')</th>
		            </tr>
		        </thead>
		    </table>
        </div>
    @endcomponent
    <div class="modal fade campaign_modal" tabindex="-1" role="dialog"></div>
    <div class="modal fade campaign_view_modal" tabindex="-1" role="dialog"></div>
</section>
@endsection
@section('javascript')
	<script type="text/javascript">
		// Campaign list URL – same as current page so AJAX works with index.php in path
		window.crm_campaigns_index_url = "{{ url()->current() }}";
		// Inline init so list loads even if crm.js fails (e.g. script returns HTML)
		window.initializeCampaignDatatable = function() {
			if (typeof window.campaigns_datatable === 'undefined') {
				window.campaigns_datatable = $("#campaigns_table").DataTable({
					processing: true,
					serverSide: true,
					ajax: {
						url: window.crm_campaigns_index_url || window.location.href.split('?')[0],
						data: function(d) {
						d.campaign_type = $("#campaign_type_filter").val();
						d.campaign_status = $("#campaign_status_filter").val();
					},
						headers: { 'X-Requested-With': 'XMLHttpRequest' }
					},
					columnDefs: [{ targets: [0, 3], orderable: false, searchable: false }],
					aaSorting: [[4, 'desc']],
					columns: [
						{ data: 'action', name: 'action' },
						{ data: 'name', name: 'name' },
						{ data: 'campaign_type', name: 'campaign_type' },
						{ data: 'createdBy', name: 'createdBy' },
						{ data: 'created_at', name: 'created_at' }
					]
				});
			} else {
				window.campaigns_datatable.ajax.reload();
			}
		};
		$(document).ready(function() {
			initializeCampaignDatatable();
			$(document).on('change', '#campaign_status_filter', function() {
				if (typeof window.campaigns_datatable !== 'undefined') {
					window.campaigns_datatable.ajax.reload();
				}
			});
		});
	</script>
	<script src="{{ asset('modules/crm/js/crm.js?v=' . $asset_v) }}"></script>
	<script type="text/javascript">
		$(document).ready(function() {
			if (typeof window.campaigns_datatable !== 'undefined') {
				window.campaigns_datatable.ajax.reload();
			}
		});
	</script>
@endsection