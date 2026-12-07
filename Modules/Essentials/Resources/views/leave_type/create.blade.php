<div class="modal fade" id="add_leave_type_modal" tabindex="-1" role="dialog" 
    	aria-labelledby="gridSystemModalLabel">
	<div class="modal-dialog" role="document">
	  <div class="modal-content">

	    {!! Form::open(['url' => action([\Modules\Essentials\Http\Controllers\EssentialsLeaveTypeController::class, 'store']), 'method' => 'post', 'id' => 'add_leave_type_form' ]) !!}

	    <div class="modal-header">
	      <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
	      <h4 class="modal-title">@lang( 'essentials::lang.add_leave_type' )</h4>
	    </div>

	    <div class="modal-body">
	      	<div class="form-group">
	        	{!! Form::label('leave_type', __( 'essentials::lang.leave_type' ) . ':*') !!}
	          	{!! Form::text('leave_type', null, ['class' => 'form-control', 'required', 'placeholder' => __( 'essentials::lang.leave_type' ) ]); !!}
	      	</div>

	      	<div class="form-group">
	        	{!! Form::label('max_leave_count', __( 'essentials::lang.max_leave_count' ) . ':') !!}
	          	{!! Form::number('max_leave_count', null, ['class' => 'form-control', 'placeholder' => __( 'essentials::lang.max_leave_count' ) ]); !!}
	      	</div>

	      	<div class="form-group">
	        	{!! Form::label('max_leaves_per_month', 'Max Leaves Per Month:') !!}
	        	<div class="input-group">
	          		{!! Form::number('max_leaves_per_month', null, ['class' => 'form-control', 'placeholder' => 'e.g., 1 for Casual Leave', 'min' => '0']); !!}
	          		<span class="input-group-addon">
	          			<i class="fa fa-info-circle" data-toggle="tooltip" title="Leave empty for no monthly limit."></i>
	          		</span>
	        	</div>
	      	</div>

	      	<div class="row">
	      		<div class="col-md-4">
	      			<div class="form-group">
	      				{!! Form::label('is_paid', 'Leave Category:') !!}
	      				{!! Form::select('is_paid', ['1' => 'Paid', '0' => 'Unpaid (LWP)'], '1', ['class' => 'form-control']); !!}
	      			</div>
	      		</div>
	      		<div class="col-md-4">
	      			<div class="form-group">
	      				{!! Form::label('frequency_limit_count', 'Cycle Limit (Days):') !!}
	      				{!! Form::number('frequency_limit_count', null, ['class' => 'form-control', 'placeholder' => 'e.g., 1', 'min' => '0']); !!}
	      			</div>
	      		</div>
	      		<div class="col-md-4">
	      			<div class="form-group">
	      				{!! Form::label('frequency_limit_interval', 'Cycle Interval:') !!}
	      				{!! Form::select('frequency_limit_interval', ['' => 'None', '2_months' => 'Every 2 Months', 'month' => 'Per Month', 'quarter' => 'Per Quarter', 'year' => 'Per Year'], '', ['class' => 'form-control']); !!}
	      			</div>
	      		</div>
	      	</div>

	      	<div class="form-group">
	      		<strong>@lang('essentials::lang.leave_count_interval')</strong><br>
	      		<label class="radio-inline">
	      			{!! Form::radio('leave_count_interval', 'month', false); !!} @lang('essentials::lang.current_month')
	      		</label>
	      		<label class="radio-inline">
	      			{!! Form::radio('leave_count_interval', 'year', false); !!} @lang('essentials::lang.current_fy')
	      		</label>
	      		<label class="radio-inline">
	      			{!! Form::radio('leave_count_interval', null, false); !!} @lang('lang_v1.none')
	      		</label>
	      	</div>
	    </div>

	    <div class="modal-footer">
	      <button type="submit" class="btn btn-primary">@lang( 'messages.save' )</button>
	      <button type="button" class="btn btn-default" data-dismiss="modal">@lang( 'messages.close' )</button>
	    </div>

	    {!! Form::close() !!}

	  </div><!-- /.modal-content -->
	</div><!-- /.modal-dialog -->
</div>