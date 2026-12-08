<div class="modal-dialog" role="document">
  <style>
    .select2-container--open, .select2-dropdown { z-index: 99999 !important; }
    .modal-body .input-group .form-control { z-index: 1 !important; }
  </style>
  <div class="modal-content">
    {!! Form::open(['url' => action([\Modules\Essentials\Http\Controllers\ToDoController::class, 'update'], $todo->id), 'id' => 'task_form', 'method' => 'put']) !!}

    <div class="modal-header">
      <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      <h4 class="modal-title">@lang( 'essentials::lang.edit_to_do' )</h4>
    </div>

    <div class="modal-body">
    	<div class="row">
		    @can('essentials.assign_todos')
			<div class="col-md-12">
		        <div class="form-group">
					{!! Form::label('users', __('essentials::lang.assigned_to') . ':*') !!}
					<div class="input-group">
						<span class="input-group-addon">
							<i class="fa fa-user"></i>
						</span>
						{!! Form::select('users[]', $users, $todo->users->pluck('id'), ['class' => 'form-control select2', 'id' => 'todo_assigned_users', 'multiple', 'required', 'style' => 'width: 100%;']); !!}
					</div>
				</div>
			</div>
			@endcan
    		<div class="col-md-12">
		        <div class="form-group">
		            {!! Form::label('task', __('essentials::lang.task') . ":*")!!}
		            {!! Form::text('task', $todo->task, ['class' => 'form-control', 'required']) !!}
		         </div>
		    </div>
			<div class="col-md-12">
		        <div class="form-group">
					{!! Form::label('project_checklist_id', __('Project') . ':') !!}
					<div class="input-group">
						<span class="input-group-addon">
							<i class="fa fa-folder"></i>
						</span>
						{!! Form::select('project_checklist_id', $projects ?? [], $todo->project_checklist_id, ['class' => 'form-control select2', 'placeholder' => __('messages.please_select'), 'style' => 'width: 100%;']); !!}
					</div>
				</div>
			</div>
			@if(!empty($designations))
			<div class="col-md-12">
		        <div class="form-group">
					{!! Form::label('todo_designation_id', __('essentials::lang.designation') . ':') !!}
					<div class="input-group">
						<span class="input-group-addon">
							<i class="fa fa-id-badge"></i>
						</span>
						{!! Form::select('designation_id', $designations, $selected_designation_id ?? null, ['class' => 'form-control select2', 'id' => 'todo_designation_id', 'placeholder' => __('messages.please_select'), 'style' => 'width: 100%;', 'data-kra-url' => route('essentials.todo.designation_kras')]); !!}
					</div>
					<script type="application/json" id="todo_user_designations_json">{!! json_encode($user_designations ?? [], JSON_UNESCAPED_UNICODE) !!}</script>
				</div>
			</div>
			<div class="col-md-12">
		        <div class="form-group">
					{!! Form::label('kra_area_select', 'KRA:') !!}
					{!! Form::select('kra_area_select', $kras ?? [], $selected_kra ?? null, ['class' => 'form-control select2', 'id' => 'kra_area_select', 'placeholder' => __('messages.please_select'), 'style' => 'width: 100%;']); !!}
				</div>
			</div>
			<div class="col-md-12">
		        <div class="form-group">
					{!! Form::label('kra_kpi_id', 'KPI:') !!}
					<select name="kra_kpi_id" id="kra_kpi_id" class="form-control select2" style="width: 100%;" data-selected-kpi="{{ $todo->kra_kpi_id ?? '' }}">
						<option value="">@lang('messages.please_select')</option>
					</select>
					<script type="application/json" id="todo_kpis_by_kra_json">{!! json_encode($kpis_by_kra ?? [], JSON_UNESCAPED_UNICODE) !!}</script>
				</div>
			</div>
			@endif
			<div class="clearfix"></div>
			<div class="col-md-6">
		        <div class="form-group">
					{!! Form::label('priority', __('essentials::lang.priority') . ':') !!}
					{!! Form::select('priority', $priorities, $todo->priority, ['class' => 'form-control select2', 'placeholder' => __('messages.please_select'), 'style' => 'width: 100%;']); !!}
				</div>
			</div>
			<div class="col-md-6">
		        <div class="form-group">
					{!! Form::label('task_category', __('Task Category') . ':') !!}
					{!! Form::select('task_category', [
						'Digital Marketing' => 'Digital Marketing',
						'Website' => 'Website',
						'Strategy' => 'Strategy',
						'Content Writing' => 'Content Writing',
						'Content Creation' => 'Content Creation',
						'Content Editing' => 'Content Editing',
						'Content Posting' => 'Content Posting',
						'Meta/Google Ads' => 'Meta/Google Ads',
						'IT' => 'IT',
					], $todo->task_category, ['class' => 'form-control select2', 'placeholder' => __('messages.please_select'), 'style' => 'width: 100%;']); !!}
				</div>
			</div>
			<div class="col-md-6">
		        <div class="form-group">
					{!! Form::label('status', __('sale.status') . ':') !!}
					{!! Form::select('status', $task_statuses, $todo->status, ['class' => 'form-control select2', 'placeholder' => __('messages.please_select'), 'style' => 'width: 100%;']); !!}
				</div>
			</div>

		    <div class="clearfix"></div>
		    <div class="col-md-6">
		        <div class="form-group">
					{!! Form::label('date', __('business.start_date') . ':*') !!}
					<div class="input-group">
						<span class="input-group-addon">
							<i class="fa fa-calendar"></i>
						</span>
						{!! Form::text('date', !empty($todo->date) ? \Carbon\Carbon::parse($todo->date)->format(session('business.date_format') . ' ' . (session('business.time_format') == 24 ? 'H:i' : 'h:i A')) : null, ['class' => 'form-control datepicker text-center', 'required', 'readonly']); !!}
					</div>
				</div>
			</div>
			<div class="col-md-6">
		        <div class="form-group">
					{!! Form::label('end_date', __('essentials::lang.end_date') . ':') !!}
					<div class="input-group">
						<span class="input-group-addon">
							<i class="fa fa-calendar"></i>
						</span>
						{!! Form::text('end_date', !empty($todo->end_date) ? \Carbon\Carbon::parse($todo->end_date)->format(session('business.date_format') . ' ' . (session('business.time_format') == 24 ? 'H:i' : 'h:i A')) : '', ['class' => 'form-control datepicker text-center', 'readonly']); !!}
					</div>
				</div>
			</div>
			<div class="clearfix"></div>
			
			<div class="col-md-6">
		        <div class="form-group">
					{!! Form::label('estimated_hours', __('essentials::lang.estimated_hours') . ':') !!}
					<div class="input-group">
						<span class="input-group-addon">
							<i class="fas fa-clock"></i>
						</span>
						{!! Form::text('estimated_hours', $todo->estimated_hours, ['class' => 'form-control']); !!}
					</div>
				</div>
			</div>
			<div class="col-md-6">
		        <div class="form-group">
					{!! Form::label('due_date', 'Due Date:') !!}
					<div class="input-group">
						<span class="input-group-addon">
							<i class="fa fa-calendar-check"></i>
						</span>
						<input type="date" name="due_date" id="due_date" class="form-control" value="{{ !empty($todo->due_date) ? \Carbon\Carbon::parse($todo->due_date)->format('Y-m-d') : '' }}">
					</div>
				</div>
			</div>
			@if(!empty($todo->completed_at))
			<div class="col-md-6">
		        <div class="form-group">
					<label>Completed Date:</label>
					<div class="input-group">
						<span class="input-group-addon">
							<i class="fa fa-check-circle text-success"></i>
						</span>
						<input type="text" class="form-control" value="{{ \Carbon\Carbon::parse($todo->completed_at)->format('d-m-Y h:i A') }}" readonly>
					</div>
				</div>
			</div>
			@endif
		    <div class="clearfix"></div>
	    	<div class="col-md-12">
	    		<div class="form-group">
					{!! Form::label('to_do_description', __('lang_v1.description') . ':') !!}
					{!! Form::textarea('description', $todo->description, ['id' => 'to_do_description']); !!}
				</div>
	    	</div>
	    	<div class="col-md-12">
	        	<div class="form-group">
                    <label for="media_upload">
                        @lang('lang_v1.upload_documents'):
                    </label>
                    <div class="dropzone" id="media_upload"></div>
                    {{-- params for media upload --}}
				    <input type="hidden" id="media_upload_url" value="{{route('attach.medias.to.model')}}">
				    <input type="hidden" id="model_id" value="{{$todo->id}}">
				    <input type="hidden" id="model_type" value="Modules\Essentials\Entities\ToDo">
				    <input type="hidden" id="model_media_type" value="">
                </div>
	        </div>
    	</div>
    </div>

    <div class="modal-footer">
      <button type="submit" class="btn btn-primary ladda-button" data-style="expand-right">
      	<span class="ladda-label">@lang( 'messages.save' )</span>
      </button>
      <button type="button" class="btn btn-default" data-dismiss="modal">@lang( 'messages.close' )</button>
    </div>

    {!! Form::close() !!}

  </div><!-- /.modal-content -->
</div><!-- /.modal-dialog -->