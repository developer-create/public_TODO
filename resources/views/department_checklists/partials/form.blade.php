@php
    $isEdit = isset($checklist);
    $selectedAssigneeIds = old('assigned_user_ids', $isEdit ? $checklist->all_assignee_ids : []);
@endphp

<div class="row">
    <div class="col-md-3">
        <div class="form-group">
            <label for="department">Department <span class="text-danger">*</span></label>
            <select name="department" id="department" class="form-control" required>
                @foreach(\App\DepartmentChecklist::DEPARTMENTS as $dept)
                    <option value="{{ $dept }}" {{ old('department', $isEdit ? $checklist->department : ($defaultDept ?? 'HR')) === $dept ? 'selected' : '' }}>
                        {{ $dept }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="col-md-2">
        <div class="form-group">
            <label for="task_no">S No / Task ID</label>
            <input type="number" name="task_no" id="task_no" class="form-control" min="1"
                   value="{{ old('task_no', $isEdit ? $checklist->task_no : '') }}" placeholder="Auto">
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label for="module_name">Module / Sub-Area</label>
            <input type="text" name="module_name" id="module_name" class="form-control"
                   value="{{ old('module_name', $isEdit ? $checklist->module_name : '') }}"
                   placeholder="e.g. Attendance, Payroll, Bills, Projects">
        </div>
    </div>

    <div class="col-md-3">
        <div class="form-group">
            <label for="period_key">Checklist Month <span class="text-danger">*</span></label>
            <input type="month" name="period_key" id="period_key" class="form-control"
                   value="{{ old('period_key', $isEdit ? $checklist->period_key : ($defaultPeriod ?? date('Y-m'))) }}" required>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="form-group">
            <label for="title">Checklist Task Name <span class="text-danger">*</span></label>
            <input type="text" name="title" id="title" class="form-control" required
                   value="{{ old('title', $isEdit ? $checklist->title : '') }}"
                   placeholder="e.g. Finalise attendance and leave">
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label for="proof_required">Proof Required</label>
            <input type="text" name="proof_required" id="proof_required" class="form-control"
                   value="{{ old('proof_required', $isEdit ? $checklist->proof_required : '') }}"
                   placeholder="e.g. Attendance report, Salary sheet, Receipts">
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="form-group">
            <label for="proof_link">Proof Link / Submission Note (Google Sheet, Drive URL, or Short Note)</label>
            <input type="text" name="proof_link" id="proof_link" class="form-control"
                   value="{{ old('proof_link', $isEdit ? ($checklist->proof_link ?? '') : '') }}"
                   placeholder="Paste Google Drive / Sheet URL or type proof note...">
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-3">
        <div class="form-group">
            <label for="frequency">Frequency <span class="text-danger">*</span></label>
            <select name="frequency" id="frequency" class="form-control" required>
                @foreach(\App\DepartmentChecklist::FREQUENCIES as $freq)
                    <option value="{{ $freq }}" {{ old('frequency', $isEdit ? $checklist->frequency : 'Monthly') === $freq ? 'selected' : '' }}>
                        {{ $freq }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="col-md-2">
        <div class="form-group">
            <label for="due_day">Due Day (1–31)</label>
            <input type="number" name="due_day" id="due_day" class="form-control" min="1" max="31"
                   value="{{ old('due_day', $isEdit ? $checklist->due_day : '') }}" placeholder="e.g. 5">
        </div>
    </div>

    <div class="col-md-3">
        <div class="form-group">
            <label for="due_date">Exact Due Date</label>
            <input type="date" name="due_date" id="due_date" class="form-control"
                   value="{{ old('due_date', ($isEdit && $checklist->due_date) ? $checklist->due_date->format('Y-m-d') : '') }}">
            <small class="text-muted">Auto-calculated from Month &amp; Due Day if left blank</small>
        </div>
    </div>

    <div class="col-md-2">
        <div class="form-group">
            <label for="priority">Priority <span class="text-danger">*</span></label>
            <select name="priority" id="priority" class="form-control" required>
                @foreach(\App\DepartmentChecklist::PRIORITIES as $prio)
                    <option value="{{ $prio }}" {{ old('priority', $isEdit ? $checklist->priority : 'High') === $prio ? 'selected' : '' }}>
                        {{ $prio }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="col-md-2">
        <div class="form-group">
            <label for="status">Status</label>
            <select name="status" id="status" class="form-control">
                @foreach(\App\DepartmentChecklist::STATUSES as $st)
                    <option value="{{ $st }}" {{ old('status', $isEdit ? $checklist->status : 'Pending') === $st ? 'selected' : '' }}>
                        {{ $st }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-3">
        <div class="form-group">
            <label for="assignee_role">Assignee Role</label>
            <select name="assignee_role" id="assignee_role" class="form-control select2" style="width:100%;">
                <option value="">-- Select Role --</option>
                @foreach($assigneeRoles as $roleOpt)
                    <option value="{{ $roleOpt }}" {{ old('assignee_role', $isEdit ? $checklist->assignee_role : '') === $roleOpt ? 'selected' : '' }}>
                        {{ $roleOpt }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label for="assigned_user_ids">Assign Specific User(s)</label>
            <select name="assigned_user_ids[]" id="assigned_user_ids" class="form-control select2" multiple style="width:100%;" data-placeholder="Select Users for alerts & popup reminders">
                @foreach($usersList as $uid => $uname)
                    <option value="{{ $uid }}" {{ in_array((int) $uid, array_map('intval', (array) $selectedAssigneeIds), true) ? 'selected' : '' }}>
                        {{ $uname }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="col-md-2">
        <div class="form-group">
            <label for="approver_role">Approver Role</label>
            <select name="approver_role" id="approver_role" class="form-control select2" style="width:100%;">
                @foreach($approverRoles as $appRole)
                    <option value="{{ $appRole }}" {{ old('approver_role', $isEdit ? $checklist->approver_role : 'Director') === $appRole ? 'selected' : '' }}>
                        {{ $appRole }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="col-md-3">
        <div class="form-group">
            <label for="approver_user_id">Specific Approver User</label>
            <select name="approver_user_id" id="approver_user_id" class="form-control select2" style="width:100%;">
                <option value="">-- Any Matching Approver Role --</option>
                @foreach($usersList as $uid => $uname)
                    <option value="{{ $uid }}" {{ (int) old('approver_user_id', $isEdit ? $checklist->approver_user_id : 0) === (int) $uid ? 'selected' : '' }}>
                        {{ $uname }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-3">
        <div class="form-group">
            <label for="headcount_or_count">Headcount / Count</label>
            <input type="number" step="0.01" name="headcount_or_count" id="headcount_or_count" class="form-control"
                   value="{{ old('headcount_or_count', $isEdit ? $checklist->headcount_or_count : '') }}" placeholder="0">
        </div>
    </div>

    <div class="col-md-3">
        <div class="form-group">
            <label for="amount">Amount (&#8377;)</label>
            <input type="number" step="0.01" name="amount" id="amount" class="form-control"
                   value="{{ old('amount', $isEdit ? $checklist->amount : '') }}" placeholder="0.00">
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label for="proof_uploads">Upload Proof Files (Images, PDF, Excel, Docs)</label>
            <input type="file" name="proof_uploads[]" id="proof_uploads" class="form-control" multiple>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="form-group">
            <label for="details_remarks">Details / Remarks</label>
            <textarea name="details_remarks" id="details_remarks" class="form-control" rows="3"
                      placeholder="Notes, observations, or remarks...">{{ old('details_remarks', $isEdit ? $checklist->details_remarks : '') }}</textarea>
        </div>
    </div>
</div>
