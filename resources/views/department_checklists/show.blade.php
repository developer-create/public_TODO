@extends('layouts.app')
@section('title', 'Checklist View - ' . $checklist->title)

@section('content')
<section class="content-header">
    <h1>
        <i class="fas fa-clipboard-list text-primary"></i> Checklist Detail View
        <small>{{ $checklist->checklist_code }} &middot; {{ $checklist->department }} Department</small>
    </h1>
</section>

<section class="content">
    <div class="row">
        <!-- Left Column: Full Checklist Metadata & Execution Form -->
        <div class="col-md-8">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title" style="font-weight:700;">
                        {{ $checklist->task_no ? '#' . $checklist->task_no . ' — ' : '' }}{{ $checklist->title }}
                    </h3>
                    <div class="box-tools pull-right" style="display:flex; gap:6px;">
                        <a href="{{ route('checklists.index', ['period' => $checklist->period_key, 'department' => $checklist->department]) }}" class="btn btn-default btn-sm">
                            <i class="fa fa-arrow-left"></i> Back to List
                        </a>
                        @if($canEdit)
                            <a href="{{ route('checklists.edit', $checklist->id) }}" class="btn btn-primary btn-sm">
                                <i class="fa fa-edit"></i> Full Edit
                            </a>
                        @endif
                    </div>
                </div>
                <div class="box-body">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <tbody>
                                <tr>
                                    <th style="width:22%;">Checklist Code</th>
                                    <td style="width:28%;"><strong>{{ $checklist->checklist_code ?: '-' }}</strong></td>
                                    <th style="width:22%;">Department</th>
                                    <td style="width:28%;"><span class="label label-primary">{{ $checklist->department }}</span></td>
                                </tr>
                                <tr>
                                    <th>Module / Area</th>
                                    <td>{{ $checklist->module_name ?: '-' }}</td>
                                    <th>Period (Month)</th>
                                    <td>{{ $checklist->period_key ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Frequency</th>
                                    <td>{{ $checklist->frequency }}</td>
                                    <th>Due Day / Due Date</th>
                                    <td>
                                        @if($checklist->due_day)
                                            Day {{ $checklist->due_day }} &middot;
                                        @endif
                                        @if($checklist->due_date)
                                            <strong>{{ $checklist->due_date->format('d-m-Y') }}</strong>
                                            @if($checklist->isOverdue())
                                                <span class="label label-danger">Overdue</span>
                                            @elseif($checklist->isDueToday())
                                                <span class="label label-warning">Due Today</span>
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Assignee Role</th>
                                    <td><span class="label label-info">{{ $checklist->assignee_role ?: '-' }}</span></td>
                                    <th>Assigned User(s)</th>
                                    <td>{{ $checklist->assignee_display_names !== '' ? $checklist->assignee_display_names : 'Role-based (All role members)' }}</td>
                                </tr>
                                <tr>
                                    <th>Approver Role</th>
                                    <td>{{ $checklist->approver_role ?: 'Director' }}</td>
                                    <th>Specific Approver</th>
                                    <td>{{ $checklist->approverUser ? trim($checklist->approverUser->first_name . ' ' . $checklist->approverUser->last_name) : '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Priority</th>
                                    <td>
                                        @php $pCls = $checklist->priority === 'High' ? 'danger' : ($checklist->priority === 'Medium' ? 'warning' : 'success'); @endphp
                                        <span class="label label-{{ $pCls }}">{{ $checklist->priority }}</span>
                                    </td>
                                    <th>Proof Required</th>
                                    <td>
                                        @php $dynProof = \App\Utils\DepartmentChecklistUtil::getDynamicProofInfo($checklist); @endphp
                                        <strong>{{ $checklist->proof_required ?: '-' }}</strong>
                                        @if(!empty($dynProof['url']))
                                            <div style="margin-top:4px;">
                                                <a href="{{ $dynProof['url'] }}" target="_blank" class="btn btn-xs btn-primary">
                                                    <i class="fa fa-link"></i> {{ $dynProof['label'] }} <i class="fa fa-external-link-alt"></i>
                                                </a>
                                            </div>
                                        @endif
                                        @if(!empty($checklist->proof_link))
                                            <div style="margin-top:4px;">
                                                @if(preg_match('/^https?:\/\//i', trim((string)$checklist->proof_link)))
                                                    <a href="{{ $checklist->proof_link }}" target="_blank" class="btn btn-xs btn-info"><i class="fa fa-external-link-alt"></i> Open Custom Proof Link</a>
                                                @else
                                                    <span class="text-info">{{ $checklist->proof_link }}</span>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Current Status</th>
                                    <td>
                                        @php $sCls = $checklist->status === 'Done' ? 'success' : ($checklist->status === 'In progress' ? 'info' : 'warning'); @endphp
                                        <span class="label label-{{ $sCls }}" style="font-size:13px;">{{ $checklist->status }}</span>
                                        @if($checklist->completed_at)
                                            <br><small class="text-muted">Completed {{ $checklist->completed_at->format('d-m-Y H:i') }} by {{ optional($checklist->completedByUser)->first_name }}</small>
                                        @endif
                                    </td>
                                    <th>Approval Status</th>
                                    <td>
                                        @php $aCls = $checklist->approval_status === 'Approved' ? 'success' : ($checklist->approval_status === 'Rejected' ? 'danger' : 'default'); @endphp
                                        <span class="label label-{{ $aCls }}" style="font-size:13px;">{{ $checklist->approval_status }}</span>
                                        @if($checklist->approved_at)
                                            <br><small class="text-muted">By {{ optional($checklist->approvedByUser)->first_name }} on {{ $checklist->approved_at->format('d-m-Y H:i') }}</small>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Headcount / Count</th>
                                    <td>{{ $checklist->headcount_or_count !== null ? rtrim(rtrim(number_format((float)$checklist->headcount_or_count, 2, '.', ''), '0'), '.') : '-' }}</td>
                                    <th>Amount (&#8377;)</th>
                                    <td>{{ $checklist->amount !== null ? '₹ ' . number_format((float)$checklist->amount, 2) : '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Details / Remarks</th>
                                    <td colspan="3">{{ $checklist->details_remarks ?: '-' }}</td>
                                </tr>
                                @if(!empty($checklist->approval_remarks))
                                    <tr>
                                        <th>Approver Remarks</th>
                                        <td colspan="3">{{ $checklist->approval_remarks }}</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Update Status, Count, Amount & Proof Upload -->
            @if($canEdit)
            <div class="box box-success">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-upload"></i> Update Execution, Metrics &amp; Upload Proof</h3>
                </div>
                <form action="{{ route('checklists.update', $checklist->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="box-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Status <span class="text-danger">*</span></label>
                                    <select name="status" class="form-control" required>
                                        @foreach(\App\DepartmentChecklist::STATUSES as $st)
                                            <option value="{{ $st }}" {{ $checklist->status === $st ? 'selected' : '' }}>{{ $st }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Headcount / Count</label>
                                    <input type="number" step="0.01" name="headcount_or_count" class="form-control" value="{{ old('headcount_or_count', $checklist->headcount_or_count) }}">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Amount (&#8377;)</label>
                                    <input type="number" step="0.01" name="amount" class="form-control" value="{{ old('amount', $checklist->amount) }}">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>Proof Link / Submission Note (Google Sheet, Drive URL, or Short Note)</label>
                                    <input type="text" name="proof_link" class="form-control" value="{{ old('proof_link', $checklist->proof_link ?? '') }}" placeholder="Paste URL or write proof note...">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Upload Proof ({{ $checklist->proof_required ?: 'Supporting Files' }})</label>
                                    <input type="file" name="proof_uploads[]" class="form-control" multiple>
                                    <small class="text-muted">Max 20MB per file</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Details / Remarks</label>
                                    <textarea name="details_remarks" class="form-control" rows="2">{{ old('details_remarks', $checklist->details_remarks) }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="box-footer text-right">
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-check"></i> Save Progress &amp; Proof
                        </button>
                    </div>
                </form>
            </div>
            @endif
        </div>

        <!-- Right Column: Proof Files, Director Approval & Activity Timeline -->
        <div class="col-md-4">
            <!-- Proof Attachments -->
            <div class="box box-info">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-paperclip"></i> Uploaded Proof Documents</h3>
                </div>
                <div class="box-body">
                    @php $files = is_array($checklist->proof_files) ? $checklist->proof_files : []; @endphp
                    @if(empty($files))
                        <p class="text-muted" style="margin-bottom:0;">No proof documents uploaded yet. Required: <strong>{{ $checklist->proof_required ?: 'Any supporting file' }}</strong>.</p>
                    @else
                        <ul class="list-group" style="margin-bottom:0;">
                            @foreach(array_values($files) as $idx => $file)
                                <li class="list-group-item" style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                                    <div style="overflow:hidden; text-overflow:ellipsis;">
                                        <a href="{{ route('checklists.download-proof', ['id' => $checklist->id, 'index' => $idx]) }}" target="_blank" style="font-weight:600;">
                                            <i class="fa fa-download"></i> {{ $file['name'] ?? 'Attachment' }}
                                        </a>
                                        @if(!empty($file['uploaded_at']))
                                            <div class="text-muted" style="font-size:11px;">{{ $file['uploaded_at'] }}</div>
                                        @endif
                                    </div>
                                    @if($canEdit)
                                        <form action="{{ route('checklists.delete-proof', ['id' => $checklist->id, 'index' => $idx]) }}" method="POST" onsubmit="return confirm('Remove this proof file?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-xs"><i class="fa fa-trash"></i></button>
                                        </form>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <!-- Approver / Director Action Box -->
            @if($canApprove)
            <div class="box box-warning">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-user-check"></i> Approver Review ({{ $checklist->approver_role ?: 'Director' }})</h3>
                </div>
                <form action="{{ route('checklists.approve', $checklist->id) }}" method="POST">
                    @csrf
                    <div class="box-body">
                        <div class="form-group">
                            <label>Approval Decision</label>
                            <select name="approval_status" class="form-control" required>
                                <option value="Approved" {{ $checklist->approval_status === 'Approved' ? 'selected' : '' }}>Approve</option>
                                <option value="Rejected" {{ $checklist->approval_status === 'Rejected' ? 'selected' : '' }}>Reject / Needs Revision</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Approver Remarks</label>
                            <textarea name="approval_remarks" class="form-control" rows="2" placeholder="Optional feedback for assignee...">{{ old('approval_remarks', $checklist->approval_remarks) }}</textarea>
                        </div>
                    </div>
                    <div class="box-footer text-right">
                        <button type="submit" class="btn btn-warning">
                            <i class="fa fa-gavel"></i> Submit Review
                        </button>
                    </div>
                </form>
            </div>
            @endif

            <!-- Activity Log Timeline -->
            <div class="box box-default">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-history"></i> Checklist Activity Log</h3>
                </div>
                <div class="box-body" style="max-height: 360px; overflow-y: auto;">
                    @forelse($checklist->logs as $log)
                        <div style="border-left: 3px solid #3b82f6; padding-left: 10px; margin-bottom: 12px;">
                            <div style="font-size:12px;">
                                <strong>{{ $log->user ? trim($log->user->first_name . ' ' . $log->user->last_name) : 'System' }}</strong>
                                <span class="label label-default">{{ strtoupper(str_replace('_', ' ', $log->action)) }}</span>
                            </div>
                            @if(!empty($log->remarks))
                                <div style="font-size:12px; margin-top:3px;">{{ $log->remarks }}</div>
                            @endif
                            <div class="text-muted" style="font-size:11px; margin-top:2px;">{{ $log->created_at ? $log->created_at->format('d-m-Y H:i') : '' }}</div>
                        </div>
                    @empty
                        <p class="text-muted" style="margin-bottom:0;">No activity recorded yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
