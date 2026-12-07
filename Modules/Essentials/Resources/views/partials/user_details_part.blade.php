<div class="clearfix"></div>
<hr>
<div class="col-md-12">
	<h4>@lang('essentials::lang.hrm_details'):</h4>
</div>
<div class="col-md-12">
	<p><strong>@lang('essentials::lang.department'):</strong> {{$user_department->name ?? ''}}</p>
	<p><strong>@lang('essentials::lang.designation'):</strong> {{$user_designstion->name ?? ''}}</p>
	<p><strong>Joining Date:</strong> @if(!empty($user->joining_date)) @format_date($user->joining_date) @else - @endif</p>
	<p><strong>Leaving Date:</strong> @if(!empty($user->leaving_date)) @format_date($user->leaving_date) @else - @endif</p>
	<p>
		<strong>@lang('essentials::lang.pay_cycle'):</strong>
		@if(!empty($user->essentials_pay_period))
			@if($user->essentials_pay_period == 'week')
				{{__('essentials::lang.week')}}
			@else
				{{__('lang_v1.month')}}
			@endif
		@endif
	</p>

	<p>
		<strong>@lang('lang_v1.primary_work_location'):</strong>
		@if(!empty($work_location))
			{{$work_location->name}}
		@else
			{{__('report.all_locations')}}
		@endif
	</p>

	@php
		$permanent_components = [
			'esic' => 'ESIC',
			'pf' => 'PF',
			'insurance' => 'Insurance',
			'loan' => 'Loan',
			'other' => 'Other',
		];
		$basic_salary = (float) ($user->essentials_salary ?? 0);
		$total_component_amount = 0.0;
		$selected_pay_components = $selected_pay_components ?? collect();
		$total_pay_components_amount = 0.0;
	@endphp
	<p><strong>Permanent payroll components:</strong></p>
	@foreach($permanent_components as $component_key => $component_label)
		@php
			$type = $user->{'essentials_'.$component_key.'_type'} ?? 'fixed';
			$value = $user->{'essentials_'.$component_key.'_value'} ?? 0;
			$component_amount = $type === 'percent'
				? (($basic_salary * (float) $value) / 100)
				: (float) $value;
			$total_component_amount += $component_amount;
		@endphp
		<p>
			<strong>{{ $component_label }}:</strong>
			@if($type === 'percent')
				{{ (float) $value }}%
			@else
				@format_currency($value)
			@endif
			({{ ucfirst($type) }})
		</p>
	@endforeach

	@foreach($selected_pay_components as $pay_component)
		@php
			$component_amount = $pay_component->amount_type === 'percent'
				? (($basic_salary * (float) $pay_component->amount) / 100)
				: (float) $pay_component->amount;
			$total_pay_components_amount += ($pay_component->type === 'deduction' ? -$component_amount : $component_amount);
		@endphp
	@endforeach

	<p>
		<strong>Total Salary (Basic + Components):</strong>
		@format_currency($basic_salary + $total_component_amount + $total_pay_components_amount)
		@if(!empty($user->essentials_pay_period))
			@lang('essentials::lang.per')
			@if($user->essentials_pay_period == 'week')
				{{__('essentials::lang.week')}}
			@else
				{{__('lang_v1.'.$user->essentials_pay_period)}}
			@endif
		@endif
	</p>

	<p><strong>KRA / KPI / SOP Documents:</strong></p>
	<p>
		<strong>KPI:</strong>
		@if(!empty($user->kpi_file) || !empty($designation_doc->kpi_file))
			<a href="{{ route('hrm.user-docs.view', ['user_id' => $user->id, 'doc_type' => 'kpi_file']) }}" target="_blank">View PDF</a>
		@else
			<span class="text-muted">Not uploaded</span>
		@endif
	</p>
	<p>
		<strong>KRA:</strong>
		@if(!empty($user->kra_file) || !empty($designation_doc->kra_file))
			<a href="{{ route('hrm.user-docs.view', ['user_id' => $user->id, 'doc_type' => 'kra_file']) }}" target="_blank">View PDF</a>
		@else
			<span class="text-muted">Not uploaded</span>
		@endif
	</p>
	<p>
		<strong>SOP:</strong>
		@if(!empty($user->sop_file) || !empty($designation_doc->sop_file))
			<a href="{{ route('hrm.user-docs.view', ['user_id' => $user->id, 'doc_type' => 'sop_file']) }}" target="_blank">View PDF</a>
		@else
			<span class="text-muted">Not uploaded</span>
		@endif
	</p>
</div>