@php
    $discussion = $discussion ?? null;
    $tasks = $tasks ?? [];
    $isEdit = !empty($discussion);
@endphp
<div class="md-card">
    <div class="row">
        <div class="col-md-4">
            <div class="form-group">
                {!! Form::label('discussion_date', 'Date *') !!}
                {!! Form::text('discussion_date', $isEdit ? optional($discussion->discussion_date)->format('d-m-Y') : date('d-m-Y'), ['class' => 'form-control datepicker', 'required' => true]) !!}
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                {!! Form::label('project_checklist_id', 'Project *') !!}
                {!! Form::select('project_checklist_id', ['' => 'Select project'] + collect($projects)->toArray(), $isEdit ? $discussion->project_checklist_id : null, ['class' => 'form-control select2', 'id' => 'project_checklist_id', 'required' => true]) !!}
            </div>
        </div>
        <div class="col-md-4">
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
                {!! Form::label('approver_id', 'Approver') !!}
                {!! Form::select('approver_id', ['' => 'Select approver'] + collect($users)->toArray(), $isEdit ? $discussion->approver_id : null, ['class' => 'form-control select2']) !!}
            </div>
        </div>
        <div class="col-md-12">
            <div class="form-group">
                {!! Form::label('participants', 'Participants') !!}
                {!! Form::select('participants[]', collect($users)->toArray(), $isEdit ? $discussion->participants->pluck('id')->all() : null, ['class' => 'form-control select2', 'multiple' => true]) !!}
            </div>
        </div>
        <div class="col-md-12">
            <div class="form-group">
                {!! Form::label('minutes', 'Description') !!}
                {!! Form::textarea('minutes', $isEdit ? $discussion->minutes : null, ['class' => 'form-control', 'rows' => 4, 'placeholder' => 'Enter description / discussion details']) !!}
            </div>
        </div>
        <div class="col-md-12">
            <div class="form-group">
                {!! Form::label('document', 'Document (optional, Max 20MB)') !!}
                <input type="file" name="document" id="document" class="form-control">
                @if($isEdit && !empty($discussion->document_path))
                    <small class="text-muted" style="display:block; margin-top:4px;">
                        Current: <a href="{{ route('management_discussion.discussions.download_document', $discussion->id) }}" target="_blank">{{ $discussion->document_name ?: basename($discussion->document_path) }}</a>
                    </small>
                @endif
            </div>
        </div>
    </div>
</div>
