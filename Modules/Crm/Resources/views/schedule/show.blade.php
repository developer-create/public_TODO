@if(!request()->ajax())
    @extends('layouts.app')
    @section('title', __('crm::lang.schedule'))
    @section('content')
    @include('crm::layouts.nav')
    <section class="content-header no-print">
        <h1>@lang('crm::lang.schedule') <code>({{ $schedule->title }})</code></h1>
    </section>
    <section class="content no-print">
@else
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title">@lang('crm::lang.schedule') ({{ $schedule->title }})</h4>
            </div>
            <div class="modal-body" data-schedule-id="{{ $schedule->id }}">
@endif

<div class="row">
    <div class="col-md-12">
        <div class="nav-tabs-custom">
            <ul class="nav nav-tabs">
                <li class="active">
                    <a href="#schedule_info" data-toggle="tab" aria-expanded="true">
                        @lang('crm::lang.schedule_info')
                    </a>
                </li>
                <li>
                    <a href="#schedule_log" data-toggle="tab" aria-expanded="true">
                        @lang('crm::lang.schedule_log')
                    </a>
                </li>
            </ul>
            <div class="tab-content">
                <div class="tab-pane active" id="schedule_info">
                    @includeIf('crm::schedule.partial.schedule_info')
                </div>
                <div class="tab-pane" id="schedule_log">
                    @includeIf('crm::schedule_log.index')
                    <input type="hidden" name="schedule_id" id="schedule_id" value="{{$schedule->id}}">
                </div>
            </div>
        </div>
    </div>
</div>

@if(!request()->ajax())
    </section>
    <div class="modal fade edit_schedule" tabindex="-1" role="dialog"></div>
    <div class="modal fade schedule_log_modal" tabindex="-1" role="dialog"></div>
    <div class="modal fade change_status_modal" tabindex="-1" role="dialog"></div>
    @endsection
@else
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.close')</button>
            </div>
        </div>
    </div>
@endif

@if(!request()->ajax())
    @section('javascript')
	<script src="{{ asset('modules/crm/js/crm.js?v=' . $asset_v) }}"></script>
	<script type="text/javascript">
		$(document).ready(function(){
			getScheduleLog($("input#schedule_id").val());
		});
	</script>
    @endsection
@endif