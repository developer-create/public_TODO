@php
    $decision = $decision ?? null;
    $isEdit = !empty($decision);
    $tasks = $tasks ?? [];
    $discussionList = $discussionList ?? [];
    $discussionOptions = ['' => 'None'];
    foreach ($discussionList as $d) {
        $discussionOptions[$d->id] = $d->ref_no.' — '.$d->subject;
    }
@endphp
<div class="md-card">
    <div class="row">
        <div class="col-md-3">
            <div class="form-group">
                {!! Form::label('decision_date', 'Date *') !!}
                {!! Form::text('decision_date', $isEdit ? optional($decision->decision_date)->format('d-m-Y') : date('d-m-Y'), ['class' => 'form-control datepicker', 'required' => true]) !!}
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                {!! Form::label('project_checklist_id', 'Project *') !!}
                {!! Form::select('project_checklist_id', ['' => 'Select project'] + collect($projects)->toArray(), $isEdit ? $decision->project_checklist_id : null, ['class' => 'form-control select2', 'id' => 'project_checklist_id', 'required' => true]) !!}
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                {!! Form::label('project_task_id', 'Project Task') !!}
                {!! Form::select('project_task_id', ['' => 'Optional'] + collect($tasks)->toArray(), $isEdit ? $decision->project_task_id : null, ['class' => 'form-control select2', 'id' => 'project_task_id']) !!}
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                {!! Form::label('md_discussion_id', 'From discussion') !!}
                {!! Form::select('md_discussion_id', $discussionOptions, $isEdit ? $decision->md_discussion_id : ($selectedDiscussion ?? null), ['class' => 'form-control select2']) !!}
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                {!! Form::label('subject', 'Subject / Decision *') !!}
                {!! Form::text('subject', $isEdit ? $decision->subject : null, ['class' => 'form-control', 'required' => true]) !!}
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                {!! Form::label('status', 'Status *') !!}
                {!! Form::select('status', \Modules\ManagementDiscussion\Entities\MdDecision::STATUSES, $isEdit ? $decision->status : 'pending', ['class' => 'form-control']) !!}
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                {!! Form::label('approved_by', 'Approver') !!}
                {!! Form::select('approved_by', ['' => 'Select'] + collect($users)->toArray(), $isEdit ? $decision->approved_by : null, ['class' => 'form-control select2']) !!}
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                {!! Form::label('budget', 'Budget') !!}
                {!! Form::number('budget', $isEdit ? $decision->budget : null, ['class' => 'form-control', 'step' => '0.01']) !!}
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                {!! Form::label('due_date', 'Due date') !!}
                {!! Form::text('due_date', $isEdit && $decision->due_date ? $decision->due_date->format('d-m-Y') : null, ['class' => 'form-control datepicker']) !!}
            </div>
        </div>
        <div class="col-md-12">
            <div class="form-group">
                {!! Form::label('recommendation', 'Recommendation') !!}
                {!! Form::textarea('recommendation', $isEdit ? $decision->recommendation : null, ['class' => 'form-control', 'rows' => 4]) !!}
            </div>
        </div>
    </div>
</div>
