@php
    $rejoin = $employee_rejoining ?? null;
@endphp

<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">Employee Rejoining Details</h3>
    </div>
    <div class="box-body">
        <div class="row">
            <div class="col-md-4">
                <div class="form-group">
                    <label>Employee ID</label>
                    <input type="text" class="form-control" value="{{ $user->id }}" readonly>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Employee Name</label>
                    <input type="text" class="form-control" value="{{ trim(($user->surname ?? '') . ' ' . ($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) }}" readonly>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Previous Exit Date</label>
                    <input type="date" name="rejoining[previous_exit_date]" class="form-control" value="{{ !empty($rejoin->previous_exit_date) ? \Carbon\Carbon::parse($rejoin->previous_exit_date)->format('Y-m-d') : '' }}">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Rejoining Date</label>
                    <input type="date" name="rejoining[rejoining_date]" class="form-control" value="{{ !empty($rejoin->rejoining_date) ? \Carbon\Carbon::parse($rejoin->rejoining_date)->format('Y-m-d') : '' }}">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Rejoining Type</label>
                    <select name="rejoining[rejoining_type]" class="form-control">
                        <option value="">Please select</option>
                        @foreach(['Rehire', 'Contract Renewal', 'Transfer Back', 'Other'] as $opt)
                            <option value="{{ $opt }}" {{ ($rejoin->rejoining_type ?? '') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Previous Employee ID / Reference</label>
                    <input type="text" name="rejoining[previous_employee_ref]" class="form-control" value="{{ $rejoin->previous_employee_ref ?? '' }}" placeholder="e.g. EMP-001">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Rejoining Department</label>
                    <input type="text" name="rejoining[rejoining_department]" class="form-control" value="{{ $rejoin->rejoining_department ?? (optional($user->department)->name ?? '') }}" placeholder="Department">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Rejoining Designation</label>
                    <input type="text" name="rejoining[rejoining_designation]" class="form-control" value="{{ $rejoin->rejoining_designation ?? (optional($user->designation)->name ?? '') }}" placeholder="Designation">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Offered CTC / Salary</label>
                    <input type="number" step="0.01" name="rejoining[offered_ctc]" class="form-control" value="{{ $rejoin->offered_ctc ?? '' }}" placeholder="0.00">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Rejoining Status</label>
                    <select name="rejoining[rejoining_status]" class="form-control">
                        @foreach(['Pending', 'Approved', 'Completed', 'Cancelled'] as $st)
                            <option value="{{ $st }}" {{ ($rejoin->rejoining_status ?? 'Pending') === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Reactivate HRMS &amp; Login Access</label>
                    <select name="rejoining[reactivate_hrms_access]" class="form-control">
                        @foreach(['No', 'Yes'] as $st)
                            <option value="{{ $st }}" {{ ($rejoin->reactivate_hrms_access ?? 'No') === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Rejoining / Offer Letter</label>
                    <input type="file" name="rejoining_letter" class="form-control">
                    @if(!empty($rejoin->rejoining_letter_path))
                        <p class="help-block">
                            <a href="{{ asset('uploads/employee_rejoining/' . $rejoin->rejoining_letter_path) }}" target="_blank">
                                <i class="fa fa-file"></i> View Uploaded Rejoining Letter
                            </a>
                        </p>
                    @endif
                </div>
            </div>
            <div class="col-md-12">
                <div class="form-group">
                    <label>HR Remarks</label>
                    <textarea name="rejoining[hr_remarks]" class="form-control" rows="3" placeholder="Enter HR remarks">{{ $rejoin->hr_remarks ?? '' }}</textarea>
                </div>
            </div>
        </div>
    </div>
</div>
