<div class="modal-dialog" role="document">
  <div class="modal-content">

    {!! Form::open(['url' => action([\Modules\Essentials\Http\Controllers\EssentialsLeaveController::class, 'store']), 'method' => 'post', 'id' => 'add_leave_form' ]) !!}

    <div class="modal-header">
      <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      <h4 class="modal-title">@lang( 'essentials::lang.add_leave' )</h4>
    </div>

    <div class="modal-body">
    	<div class="row">
    		@can('essentials.crud_all_leave')
    		<div class="form-group col-md-12">
		        {!! Form::label('employees', __('essentials::lang.select_employee') . ':') !!}
		        {!! Form::select('employees[]', $employees, null, ['class' => 'form-control select2', 'style' => 'width: 100%;', 'id' => 'employees', 'multiple', 'required' ]); !!}
    		</div>
    		@endcan
    		<div class="form-group col-md-12">
	        	{!! Form::label('essentials_leave_type_id', __( 'essentials::lang.leave_type' ) . ':*') !!}
	          	{!! Form::select('essentials_leave_type_id', $leave_types, null, ['class' => 'form-control select2', 'required', 'placeholder' => __( 'messages.please_select' ) ]); !!}
	      	</div>

	      	<div class="form-group col-md-6">
	        	{!! Form::label('start_date', __( 'essentials::lang.start_date' ) . ':*') !!}
	        	<div class="input-group data">
	        		{!! Form::text('start_date', null, ['class' => 'form-control', 'placeholder' => __( 'essentials::lang.start_date' ), 'readonly' ]); !!}
	        		<span class="input-group-addon"><i class="fa fa-calendar"></i></span>
	        	</div>
	      	</div>

	      	<div class="form-group col-md-6">
	        	{!! Form::label('end_date', __( 'essentials::lang.end_date' ) . ':*') !!}
		        	<div class="input-group data">
		          	{!! Form::text('end_date', null, ['class' => 'form-control', 'placeholder' => __( 'essentials::lang.end_date' ), 'readonly', 'required' ]); !!}
		          	<span class="input-group-addon"><i class="fa fa-calendar"></i></span>
	        	</div>
	      	</div>

	      	<!-- Leave Quota Status -->
	      	<div class="form-group col-md-12" id="quota_status_container" style="display: none;">
	      		<div class="alert" id="quota_status_alert" style="margin-bottom:6px;">
	      			<span id="quota_status_text"><i class="fa fa-spinner fa-spin"></i> Checking leave quota...</span>
	      		</div>
	      	</div>

	      	<!-- Policy Warnings (Extended Weekend / Medical Cert / Comp-Off / LWP) -->
	      	<div class="form-group col-md-12" id="policy_warnings_container" style="display: none;">
	      		<div class="alert alert-warning" style="margin-bottom:6px;font-size:12px;">
	      			<strong><i class="fa fa-info-circle"></i> Leave Policy Notice:</strong>
	      			<div id="policy_warnings_text" style="margin-top:4px;"></div>
	      		</div>
	      	</div>

	      	<div class="form-group col-md-12">
	        	{!! Form::label('reason', __( 'essentials::lang.reason' ) . ':') !!}
	          	{!! Form::textarea('reason', null, ['class' => 'form-control', 'placeholder' => __( 'essentials::lang.reason' ), 'rows' => 4, 'required' ]); !!}
	      	</div>
	      	<div class="col-md-12">
	      		<div class="callout callout-info" style="margin-bottom:10px;padding:10px 12px;font-size:12px;">
	      			<strong><i class="fa fa-book"></i> Company Leave Policy Reminder:</strong>
	      			<ul style="margin:4px 0 0 0;padding-left:18px;">
	      				<li><strong>Casual Leave:</strong> 6 Days/year (1 day every 2 months, valid till 31 Dec, no carry forward).</li>
	      				<li><strong>Probation (First 3 Months):</strong> Casual leave is not permitted; apply under <strong>LWP</strong>.</li>
	      				<li><strong>Extended Weekend / Holidays:</strong> Prior Management approval required; medical certificate required for weekend-adjoining sick leave.</li>
	      				<li>Informal requests (WhatsApp/verbal/phone) are not valid. <a href="{{ url('hrm/policy') }}" target="_blank" style="text-decoration:underline;font-weight:600;">Read Full Policy</a></li>
	      			</ul>
	      		</div>
	      	</div>
	      	@if(!empty($instructions))
	      	<hr>
	      	<div class="col-md-12">
    			{!! $instructions !!}
    		</div>
    		@endif
    	</div>
    </div>

    <div class="modal-footer">
      <button type="submit" class="btn btn-primary ladda-button add-leave-btn" data-style="expand-right">
      	<span class="ladda-label">@lang( 'messages.save' )</span>
      </button>
      <button type="button" class="btn btn-default" data-dismiss="modal">@lang( 'messages.close' )</button>
    </div>

    {!! Form::close() !!}

  </div><!-- /.modal-content -->
</div><!-- /.modal-dialog -->