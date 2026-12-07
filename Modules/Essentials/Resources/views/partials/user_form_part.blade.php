@component('components.widget', ['title' => __('essentials::lang.hrm_details')])
<div class="row">
	<div class="col-md-6">
		<div class="form-group">
              {!! Form::label('essentials_department_id', __('essentials::lang.department') . ':') !!}
              <div class="form-group">
                  {!! Form::select('essentials_department_id', $departments, !empty($user->essentials_department_id) ? $user->essentials_department_id : null, ['class' => 'form-control select2', 'style' => 'width: 100%;', 'placeholder' => __('messages.please_select') ]); !!}
              </div>
          </div>
	</div>
	<div class="col-md-6">
		<div class="form-group">
            {!! Form::label('essentials_designation_id', __('essentials::lang.designation') . ':') !!}
            <div class="form-group">
                {!! Form::select('essentials_designation_id', $designations, !empty($user->essentials_designation_id) ? $user->essentials_designation_id : null, ['class' => 'form-control select2', 'style' => 'width: 100%;', 'placeholder' => __('messages.please_select') ]); !!}
            </div>
        </div>
	</div>
	<div class="col-md-6">
		<div class="form-group">
            {!! Form::label('joining_date', __('Joining Date') . ':') !!}
            <div class="input-group">
                <span class="input-group-addon"><i class="fa fa-calendar"></i></span>
                {!! Form::text('joining_date', !empty($user->joining_date) ? display_format_date($user->joining_date) : null, ['class' => 'form-control date-picker', 'placeholder' => __('Joining Date'), 'readonly', 'id' => 'hrm_joining_date']); !!}
            </div>
        </div>
	</div>
	<div class="col-md-6">
		<div class="form-group">
            {!! Form::label('leaving_date', __('Leaving Date') . ':') !!}
            <div class="input-group">
                <span class="input-group-addon"><i class="fa fa-calendar"></i></span>
                {!! Form::text('leaving_date', !empty($user->leaving_date) ? display_format_date($user->leaving_date) : null, ['class' => 'form-control date-picker', 'placeholder' => __('Leaving Date'), 'readonly', 'id' => 'hrm_leaving_date']); !!}
            </div>
            <p class="help-block text-muted" style="margin-top: 4px;"><small>Leave blank if currently working. Setting a date marks employee as left.</small></p>
        </div>
	</div>
	<div class="col-md-6">
		<div class="form-group">
            {!! Form::label('signature_photo', 'Employee Signature:') !!}
            <input type="file" name="signature_photo" class="form-control" accept="image/*">
            @if(!empty($user->signature_photo))
                <div style="margin-top: 10px;">
                    <img src="{{ asset('uploads/user_signatures/' . $user->signature_photo) }}" style="max-width: 150px; max-height: 80px; border: 1px solid #ddd; padding: 5px;">
                    <p class="help-block">Current signature</p>
                </div>
            @endif
            <p class="help-block">Upload employee signature image (JPG, PNG) - Max 2MB</p>
        </div>
	</div>
    <div class="col-md-6">
        <div class="form-group">
            {!! Form::label('kpi_file', 'KPI File (PDF):') !!}
            <input type="file" name="kpi_file" class="form-control" accept=".pdf,application/pdf">
            @if(!empty($user->kpi_file))
                <p class="help-block" style="margin-top: 8px;">
                    Current: <a href="{{ route('hrm.user-docs.view', ['user_id' => $user->id, 'doc_type' => 'kpi_file']) }}" target="_blank">View KPI</a>
                </p>
            @endif
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            {!! Form::label('kra_file', 'KRA File (PDF):') !!}
            <input type="file" name="kra_file" class="form-control" accept=".pdf,application/pdf">
            @if(!empty($user->kra_file))
                <p class="help-block" style="margin-top: 8px;">
                    Current: <a href="{{ route('hrm.user-docs.view', ['user_id' => $user->id, 'doc_type' => 'kra_file']) }}" target="_blank">View KRA</a>
                </p>
            @endif
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            {!! Form::label('sop_file', 'SOP File (PDF):') !!}
            <input type="file" name="sop_file" class="form-control" accept=".pdf,application/pdf">
            @if(!empty($user->sop_file))
                <p class="help-block" style="margin-top: 8px;">
                    Current: <a href="{{ route('hrm.user-docs.view', ['user_id' => $user->id, 'doc_type' => 'sop_file']) }}" target="_blank">View SOP</a>
                </p>
            @endif
        </div>
    </div>
</div>
@endcomponent
@component('components.widget', ['title' => __('essentials::lang.payroll')])
<div class="row">
    <div class="col-md-4">
        {!! Form::label('location_id', __('lang_v1.primary_work_location') . ':') !!}
        {!! Form::select('location_id', $locations, !empty($user->location_id) ? $user->location_id : null, ['class' => 'form-control select2', 'placeholder' => __('messages.please_select')]); !!}
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <div class="multi-input">
                {!! Form::label('essentials_salary', __('essentials::lang.salary') . ':') !!}
                <br/>
                {!! Form::number('essentials_salary', !empty($user->essentials_salary) ? $user->essentials_salary : null, ['class' => 'form-control width-40 pull-left', 'placeholder' => __('essentials::lang.salary')]); !!}

                {!! Form::select('essentials_pay_period', ['month' => __('essentials::lang.per'). ' '.__('lang_v1.month'), 'week' => __('essentials::lang.per'). ' '.__('essentials::lang.week'), 'day' => __('essentials::lang.per'). ' '.__('lang_v1.day')], !empty($user->essentials_pay_period) ? $user->essentials_pay_period : null, ['class' => 'form-control width-60 pull-left']); !!}
            </div>
        </div>
    </div>
    <div class="form-group col-md-4">
        {!! Form::label('pay_components', __('essentials::lang.pay_components') . ':') !!}
        {!! Form::select('pay_components[]', $pay_comoponenets, !empty($allowance_deduction_ids) ? $allowance_deduction_ids : [], ['class' => 'form-control select2', 'multiple' ]); !!}
    </div>
</div>
<div class="row">
    <div class="col-md-12">
        <h5><strong>Permanent Deduction Components</strong></h5>
        <p class="help-block">These values will be auto-applied in payroll (fixed amount or % of basic salary).</p>
    </div>
    @php
        $permanent_components = [
            'esic' => 'ESIC',
            'pf' => 'PF',
            'insurance' => 'Insurance',
            'loan' => 'Loan',
            'other' => 'Other',
        ];
    @endphp
    @foreach($permanent_components as $component_key => $component_label)
        @php
            $component_raw_value = !empty($user) && isset($user->{'essentials_'.$component_key.'_value'})
                ? (float) $user->{'essentials_'.$component_key.'_value'}
                : 0;
            $component_input_value = $component_raw_value == 0.0 ? 0 : $component_raw_value;
        @endphp
        <div class="col-md-6">
            <div class="form-group">
                {!! Form::label('essentials_'.$component_key.'_value', $component_label . ':') !!}
                <div class="row">
                    <div class="col-xs-5">
                        {!! Form::select(
                            'essentials_'.$component_key.'_type',
                            ['fixed' => __('lang_v1.fixed'), 'percent' => __('lang_v1.percentage')],
                            !empty($user) && !empty($user->{'essentials_'.$component_key.'_type'}) ? $user->{'essentials_'.$component_key.'_type'} : 'fixed',
                            ['class' => 'form-control']
                        ) !!}
                    </div>
                    <div class="col-xs-7">
                        {!! Form::number(
                            'essentials_'.$component_key.'_value',
                            $component_input_value,
                            ['class' => 'form-control', 'step' => '0.01', 'min' => '0']
                        ) !!}
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endcomponent