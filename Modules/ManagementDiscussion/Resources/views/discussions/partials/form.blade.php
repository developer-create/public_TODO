@php
    $discussion = $discussion ?? null;
    $tasks = $tasks ?? [];
    $isEdit = !empty($discussion);
@endphp
<div class="md-card">
    <div class="row">
        <div class="col-md-3">
            <div class="form-group">
                {!! Form::label('discussion_date', 'Date *') !!}
                {!! Form::text('discussion_date', $isEdit ? optional($discussion->discussion_date)->format('d-m-Y') : date('d-m-Y'), ['class' => 'form-control datepicker', 'required' => true]) !!}
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                {!! Form::label('project_checklist_id', 'Project *') !!}
                {!! Form::select('project_checklist_id', ['' => 'Select project'] + collect($projects)->toArray(), $isEdit ? $discussion->project_checklist_id : null, ['class' => 'form-control select2', 'id' => 'project_checklist_id', 'required' => true]) !!}
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                {!! Form::label('project_task_id', 'Project Task') !!}
                {!! Form::select('project_task_id', ['' => 'All / none'] + (is_array($tasks) || $tasks instanceof \Illuminate\Support\Collection ? collect($tasks)->toArray() : []), $isEdit ? $discussion->project_task_id : null, ['class' => 'form-control select2', 'id' => 'project_task_id']) !!}
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                {!! Form::label('status', 'Status *') !!}
                {!! Form::select('status', \Modules\ManagementDiscussion\Entities\MdDiscussion::STATUSES, $isEdit ? $discussion->status : 'under_discussion', ['class' => 'form-control']) !!}
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                {!! Form::label('subject', 'Subject *') !!}
                {!! Form::text('subject', $isEdit ? $discussion->subject : null, ['class' => 'form-control', 'required' => true, 'placeholder' => 'What is being discussed?']) !!}
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                {!! Form::label('topic', 'Topic') !!}
                {!! Form::text('topic', $isEdit ? $discussion->topic : null, ['class' => 'form-control', 'placeholder' => 'Agenda topic / heading']) !!}
            </div>
        </div>
        <div class="col-md-12">
            <div class="form-group">
                {!! Form::label('participants', 'Participants') !!}
                {!! Form::select('participants[]', collect($users)->toArray(), $isEdit ? $discussion->participants->pluck('id')->all() : null, ['class' => 'form-control select2', 'multiple' => true]) !!}
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                {!! Form::label('team_inputs', 'Team Inputs') !!}
                {!! Form::textarea('team_inputs', $isEdit ? $discussion->team_inputs : null, ['class' => 'form-control', 'rows' => 5, 'placeholder' => 'Points, issues, or suggestions from the team']) !!}
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                {!! Form::label('management_inputs', 'Management Inputs') !!}
                {!! Form::textarea('management_inputs', $isEdit ? $discussion->management_inputs : null, ['class' => 'form-control', 'rows' => 5, 'placeholder' => 'Guidance, decisions, or comments from management']) !!}
            </div>
        </div>
        <div class="col-md-12">
            <div class="form-group">
                {!! Form::label('minutes', 'What was discussed') !!}
                {!! Form::textarea('minutes', $isEdit ? $discussion->minutes : null, ['class' => 'form-control', 'rows' => 4, 'placeholder' => 'Minutes / discussion points']) !!}
            </div>
        </div>
    </div>
</div>
