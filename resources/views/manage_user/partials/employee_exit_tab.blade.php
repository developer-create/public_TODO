@php
    $exit = $employee_exit ?? null;
    $clearance = is_array($exit->clearance_data ?? null) ? $exit->clearance_data : (json_decode($exit->clearance_data ?? '{}', true) ?: []);
    $exitDocs = is_array($exit->exit_documents ?? null) ? $exit->exit_documents : (json_decode($exit->exit_documents ?? '{}', true) ?: []);

    $clearanceDepartments = [
        'hr' => 'HR',
        'accounts' => 'Accounts',
        'admin' => 'Admin',
        'it' => 'IT',
        'stores' => 'Stores',
        'reporting_manager' => 'Reporting Manager',
    ];

    $exitDocTypes = [
        'resignation_acceptance' => 'Resignation Acceptance Letter',
        'no_dues' => 'No-Dues Certificate',
        'fnf_statement' => 'Full & Final Statement',
        'relieving_letter' => 'Relieving Letter',
        'experience_letter' => 'Experience Letter',
    ];

    $empDeptName = optional($user->department)->name ?? '';
    $empDesigName = optional($user->designation)->name ?? '';
    $empJoiningDate = !empty($user->joining_date) ? \Carbon\Carbon::parse($user->joining_date)->format('d-m-Y') : '';
@endphp

{{-- 1. Employee & Resignation Details --}}
<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">1. Employee &amp; Resignation Details</h3>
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
                    <label>Department</label>
                    <input type="text" class="form-control" value="{{ $empDeptName }}" readonly>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Designation</label>
                    <input type="text" class="form-control" value="{{ $empDesigName }}" readonly>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Date of Joining</label>
                    <input type="text" class="form-control" value="{{ $empJoiningDate }}" readonly>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Separation Type</label>
                    <select name="exit[separation_type]" class="form-control">
                        <option value="">Please select</option>
                        @foreach(['Resignation', 'Termination', 'Retirement', 'Absconding', 'Contract End', 'Mutual Separation', 'Other'] as $opt)
                            <option value="{{ $opt }}" {{ ($exit->separation_type ?? '') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Date of Resignation</label>
                    <input type="date" name="exit[date_of_resignation]" class="form-control" value="{{ !empty($exit->date_of_resignation) ? \Carbon\Carbon::parse($exit->date_of_resignation)->format('Y-m-d') : '' }}">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Reason for Leaving</label>
                    <select name="exit[reason_for_leaving]" class="form-control">
                        <option value="">Please select</option>
                        @foreach(['Better Opportunity', 'Personal Reasons', 'Health Issues', 'Relocation', 'Higher Studies', 'Compensation', 'Work Environment', 'Performance', 'Other'] as $opt)
                            <option value="{{ $opt }}" {{ ($exit->reason_for_leaving ?? '') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Notice Period (days)</label>
                    <input type="number" name="exit[notice_period_days]" class="form-control" min="0" value="{{ $exit->notice_period_days ?? '' }}" placeholder="e.g. 30">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Last Working Day</label>
                    <input type="date" name="exit[last_working_day]" class="form-control" value="{{ !empty($exit->last_working_day) ? \Carbon\Carbon::parse($exit->last_working_day)->format('Y-m-d') : '' }}">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Resignation Letter</label>
                    <input type="file" name="exit_resignation_letter" class="form-control">
                    @if(!empty($exit->resignation_letter_path))
                        <p class="help-block">
                            <a href="{{ asset('uploads/employee_exit/' . $exit->resignation_letter_path) }}" target="_blank">
                                <i class="fa fa-file"></i> View Uploaded Resignation Letter
                            </a>
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

{{-- 2. Exit Clearance --}}
<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">2. Exit Clearance</h3>
    </div>
    <div class="box-body table-responsive no-padding">
        <table class="table table-bordered table-striped">
            <thead>
                <tr class="bg-primary">
                    <th style="width: 70px;">S. No.</th>
                    <th style="width: 220px;">Department</th>
                    <th style="width: 200px;">Clearance Status</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                @php $i = 1; @endphp
                @foreach($clearanceDepartments as $key => $label)
                    @php
                        $cStatus = $clearance[$key]['status'] ?? 'Pending';
                        $cRemarks = $clearance[$key]['remarks'] ?? '';
                    @endphp
                    <tr>
                        <td>{{ $i++ }}</td>
                        <td><strong>{{ $label }}</strong></td>
                        <td>
                            <select name="exit[clearance][{{ $key }}][status]" class="form-control input-sm">
                                @foreach(['Pending', 'Cleared', 'Hold', 'N/A'] as $st)
                                    <option value="{{ $st }}" {{ $cStatus === $st ? 'selected' : '' }}>{{ $st }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <input type="text" name="exit[clearance][{{ $key }}][remarks]" class="form-control input-sm" value="{{ $cRemarks }}" placeholder="Enter remarks">
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- 3. Full & Final Settlement --}}
<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">3. Full &amp; Final Settlement</h3>
    </div>
    <div class="box-body">
        <div class="row">
            <div class="col-md-4">
                <div class="form-group">
                    <label>Pending Salary</label>
                    <input type="number" step="0.01" name="exit[pending_salary]" id="exit_pending_salary" class="form-control exit-fnf-calc" value="{{ $exit->pending_salary ?? '0.00' }}">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Leave Encashment</label>
                    <input type="number" step="0.01" name="exit[leave_encashment]" id="exit_leave_encashment" class="form-control exit-fnf-calc" value="{{ $exit->leave_encashment ?? '0.00' }}">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Other Payments</label>
                    <input type="number" step="0.01" name="exit[other_payments]" id="exit_other_payments" class="form-control exit-fnf-calc" value="{{ $exit->other_payments ?? '0.00' }}">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Deductions / Recoveries</label>
                    <input type="number" step="0.01" name="exit[deductions_recoveries]" id="exit_deductions_recoveries" class="form-control exit-fnf-calc" value="{{ $exit->deductions_recoveries ?? '0.00' }}">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Net F&amp;F Amount</label>
                    <input type="number" step="0.01" name="exit[net_fnf_amount]" id="exit_net_fnf_amount" class="form-control" value="{{ $exit->net_fnf_amount ?? '0.00' }}" readonly>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>F&amp;F Payment Status</label>
                    <select name="exit[fnf_payment_status]" class="form-control">
                        @foreach(['Pending', 'Processed', 'Paid', 'Hold'] as $st)
                            <option value="{{ $st }}" {{ ($exit->fnf_payment_status ?? 'Pending') === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Payment Date</label>
                    <input type="date" name="exit[fnf_payment_date]" class="form-control" value="{{ !empty($exit->fnf_payment_date) ? \Carbon\Carbon::parse($exit->fnf_payment_date)->format('Y-m-d') : '' }}">
                </div>
            </div>
        </div>
    </div>
</div>

{{-- 4. Exit Documents --}}
<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">4. Exit Documents</h3>
    </div>
    <div class="box-body table-responsive no-padding">
        <table class="table table-bordered table-striped">
            <thead>
                <tr class="bg-primary">
                    <th style="width: 70px;">S. No.</th>
                    <th style="width: 260px;">Document</th>
                    <th>Upload</th>
                    <th style="width: 180px;">Status</th>
                </tr>
            </thead>
            <tbody>
                @php $d = 1; @endphp
                @foreach($exitDocTypes as $docKey => $docLabel)
                    @php $docPath = $exitDocs[$docKey] ?? null; @endphp
                    <tr>
                        <td>{{ $d++ }}</td>
                        <td><strong>{{ $docLabel }}</strong></td>
                        <td>
                            <input type="file" name="exit_documents[{{ $docKey }}]" class="form-control input-sm">
                            @if(!empty($docPath))
                                <small class="help-block" style="margin-bottom: 0;">
                                    <a href="{{ asset('uploads/employee_exit/' . $docPath) }}" target="_blank">
                                        <i class="fa fa-download"></i> View Uploaded File
                                    </a>
                                </small>
                            @endif
                        </td>
                        <td>
                            @if(!empty($docPath))
                                <span class="label label-success">Uploaded</span>
                            @else
                                <span class="label label-default">Not uploaded</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- 5. Final Exit Status --}}
<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">5. Final Exit Status</h3>
    </div>
    <div class="box-body">
        <div class="row">
            <div class="col-md-4">
                <div class="form-group">
                    <label>Exit Interview</label>
                    <select name="exit[exit_interview]" class="form-control">
                        @foreach(['Pending', 'Completed', 'Skipped'] as $st)
                            <option value="{{ $st }}" {{ ($exit->exit_interview ?? 'Pending') === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Company Assets Returned</label>
                    <select name="exit[company_assets_returned]" class="form-control">
                        @foreach(['No', 'Yes', 'Partial', 'N/A'] as $st)
                            <option value="{{ $st }}" {{ ($exit->company_assets_returned ?? 'No') === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Official Email Deactivated</label>
                    <select name="exit[official_email_deactivated]" class="form-control">
                        @foreach(['No', 'Yes', 'N/A'] as $st)
                            <option value="{{ $st }}" {{ ($exit->official_email_deactivated ?? 'No') === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>HRMS Access Deactivated</label>
                    <select name="exit[hrms_access_deactivated]" class="form-control">
                        @foreach(['No', 'Yes'] as $st)
                            <option value="{{ $st }}" {{ ($exit->hrms_access_deactivated ?? 'No') === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Final Exit Status</label>
                    <select name="exit[final_exit_status]" class="form-control">
                        @foreach(['Initiated', 'In Progress', 'Completed', 'Cancelled'] as $st)
                            <option value="{{ $st }}" {{ ($exit->final_exit_status ?? 'Initiated') === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label>Exit Closure Date</label>
                    <input type="date" name="exit[exit_closure_date]" class="form-control" value="{{ !empty($exit->exit_closure_date) ? \Carbon\Carbon::parse($exit->exit_closure_date)->format('Y-m-d') : '' }}">
                </div>
            </div>
            <div class="col-md-12">
                <div class="form-group">
                    <label>HR Remarks</label>
                    <textarea name="exit[hr_remarks]" class="form-control" rows="3" placeholder="Enter HR remarks">{{ $exit->hr_remarks ?? '' }}</textarea>
                </div>
            </div>
        </div>
    </div>
</div>
