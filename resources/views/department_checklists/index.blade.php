@extends('layouts.app')
@section('title', __('Monthly Checklists - HR / Admin / Operations'))

@section('css')
<style>
    .chk-simple-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 10px 14px;
        margin-bottom: 12px;
    }
    .akalp-dark .chk-simple-bar {
        background: #1e293b;
        border-color: #334155;
        color: #f8fafc;
    }
    .dept-badge-HR { background: #EDE9FE; color: #5B21B6; border: 1px solid #C4B5FD; padding: 2px 7px; border-radius: 5px; font-weight: 700; font-size: 11px; display: inline-block; }
    .dept-badge-Admin { background: #FEF3C7; color: #92400E; border: 1px solid #FDE68A; padding: 2px 7px; border-radius: 5px; font-weight: 700; font-size: 11px; display: inline-block; }
    .dept-badge-Operations { background: #DBEAFE; color: #1E40AF; border: 1px solid #BFDBFE; padding: 2px 7px; border-radius: 5px; font-weight: 700; font-size: 11px; display: inline-block; }
    .chk-inline-input {
        width: 100%;
        padding: 4px 7px;
        font-size: 12px;
        border-radius: 5px;
        border: 1px solid #cbd5e1;
        background: #fff;
        color: #0f172a;
    }
    .akalp-dark .chk-inline-input {
        background: #0f172a;
        border-color: #475569;
        color: #f1f5f9;
    }
    .chk-row-saving { opacity: 0.7; }
    .chk-row-done { background-color: rgba(22, 163, 74, 0.08) !important; }
    .akalp-dark .chk-row-done { background-color: rgba(22, 163, 74, 0.16) !important; }
    .chk-row-done .chk-task-title { text-decoration: line-through; opacity: 0.78; }
    .chk-done-checkbox {
        width: 18px;
        height: 18px;
        cursor: pointer;
        accent-color: #16a34a;
        vertical-align: middle;
    }
    .chk-status-done { border-color: #16a34a; color: #15803d; font-weight: 700; }
    .chk-status-progress { border-color: #2563eb; color: #1d4ed8; font-weight: 700; }
    .chk-status-pending { border-color: #d97706; color: #b45309; font-weight: 700; }
    .chk-saved-tag {
        display: none;
        font-size: 11px;
        color: #16a34a;
        font-weight: 700;
        margin-left: 4px;
    }
</style>
@endsection

@php
    $periodCarbon = \Carbon\Carbon::createFromFormat('Y-m', $period);
    $activeDept = request('department', '');
@endphp

@section('content')
<section class="content-header" style="padding-bottom: 6px;">
    <h1>
        <i class="fas fa-clipboard-check text-primary"></i> @lang('Monthly Checklists')
        <small>{{ $periodCarbon->format('F Y') }} &middot; {{ $stats['done'] }}/{{ $stats['total'] }} Done ({{ $stats['progress_pct'] }}%)</small>
    </h1>
</section>

<section class="content">
    <!-- Clean Month Switcher & Action Bar -->
    <div class="chk-simple-bar">
        <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
            <a href="{{ route('checklists.index', array_merge(request()->except('period'), ['period' => $prevPeriod])) }}" class="btn btn-default btn-sm">
                <i class="fa fa-chevron-left"></i> {{ \Carbon\Carbon::createFromFormat('Y-m', $prevPeriod)->format('M Y') }}
            </a>
            <form method="GET" action="{{ route('checklists.index') }}" style="display:inline-flex; align-items:center; gap:6px;">
                @if($activeDept)
                    <input type="hidden" name="department" value="{{ $activeDept }}">
                @endif
                <input type="month" name="period" class="form-control input-sm" value="{{ $period }}" onchange="this.form.submit()">
            </form>
            <a href="{{ route('checklists.index', array_merge(request()->except('period'), ['period' => $nextPeriod])) }}" class="btn btn-default btn-sm">
                {{ \Carbon\Carbon::createFromFormat('Y-m', $nextPeriod)->format('M Y') }} <i class="fa fa-chevron-right"></i>
            </a>
            @if($period !== date('Y-m'))
                <a href="{{ route('checklists.index', array_merge(request()->except('period'), ['period' => date('Y-m')])) }}" class="btn btn-primary btn-xs">Today Month</a>
            @endif
            <span id="chk_header_done_pill" data-total="{{ $stats['total'] }}" class="label label-{{ $stats['progress_pct'] >= 100 ? 'success' : 'info' }}" style="font-size:12px; padding:4px 8px;">
                {{ $stats['done'] }}/{{ $stats['total'] }} Done
            </span>
            @if($stats['due_or_overdue'] > 0)
                <span class="label label-danger" style="font-size:12px; padding:4px 8px;">
                    {{ $stats['due_or_overdue'] }} Due / Overdue
                </span>
            @endif
        </div>

        <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
            @if(($popupData['total'] ?? 0) > 0)
                <button type="button" class="btn btn-danger btn-sm" id="open_checklist_reminders_btn">
                    <i class="fa fa-bell"></i> Reminders ({{ $popupData['total'] }})
                </button>
            @endif
            @if($canCombinedReport)
                <a href="{{ route('checklists.combined-report', ['period' => $period]) }}" class="btn btn-info btn-sm">
                    <i class="fa fa-chart-bar"></i> Monthly Report
                </a>
            @endif
            <a href="{{ route('checklists.export-excel', ['period' => $period]) }}" class="btn btn-success btn-sm">
                <i class="fa fa-file-excel"></i> Export Excel
            </a>
            @if($canCreate)
                <a href="{{ route('checklists.create', ['period' => $period, 'department' => $activeDept ?: 'HR']) }}" class="btn btn-primary btn-sm">
                    <i class="fa fa-plus"></i> Add Task
                </a>
            @endif
        </div>
    </div>

    <!-- Clean Excel-Style Department Tabs + Inline Editable Table -->
    <div class="nav-tabs-custom">
        <ul class="nav nav-tabs" style="display:flex; flex-wrap:wrap; align-items:center;">
            <li class="{{ $activeDept === '' ? 'active' : '' }}">
                <a href="{{ route('checklists.index', array_merge(request()->except('department'), ['department' => ''])) }}">
                    All ({{ $stats['total'] }})
                </a>
            </li>
            <li class="{{ $activeDept === 'HR' ? 'active' : '' }}">
                <a href="{{ route('checklists.index', array_merge(request()->except('department'), ['department' => 'HR'])) }}" style="border-top:3px solid #7c3aed;">
                    HR ({{ $stats['hr_done'] }}/{{ $stats['hr'] }})
                </a>
            </li>
            <li class="{{ $activeDept === 'Admin' ? 'active' : '' }}">
                <a href="{{ route('checklists.index', array_merge(request()->except('department'), ['department' => 'Admin'])) }}" style="border-top:3px solid #d97706;">
                    Admin ({{ $stats['admin_done'] }}/{{ $stats['admin'] }})
                </a>
            </li>
            <li class="{{ $activeDept === 'Operations' ? 'active' : '' }}">
                <a href="{{ route('checklists.index', array_merge(request()->except('department'), ['department' => 'Operations'])) }}" style="border-top:3px solid #2563eb;">
                    Operations ({{ $stats['operations_done'] }}/{{ $stats['operations'] }})
                </a>
            </li>
            <li class="pull-right" style="margin-left:auto; padding:6px 12px;">
                <form method="GET" action="{{ route('checklists.index') }}" class="form-inline" style="display:flex; gap:6px; align-items:center;">
                    <input type="hidden" name="period" value="{{ $period }}">
                    @if($activeDept)<input type="hidden" name="department" value="{{ $activeDept }}">@endif
                    <select name="status" class="form-control input-sm" onchange="this.form.submit()">
                        <option value="">All Status</option>
                        @foreach(\App\DepartmentChecklist::STATUSES as $st)
                            <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </form>
            </li>
        </ul>

        <div class="tab-content" style="padding: 10px 12px;">
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover" id="department_checklists_table" style="width:100%; font-size:13px;">
                    <thead>
                        <tr style="background:#1e3a8a; color:#ffffff;">
                            <th style="width:45px; text-align:center;">S No</th>
                            @if($activeDept === '')
                                <th style="width:75px;">Dept</th>
                            @endif
                            <th style="min-width:200px;">Task</th>
                            <th style="width:105px;">Due Date</th>
                            <th style="width:130px;">Assignee</th>
                            <th class="no-sort" style="min-width:230px;">Proof (Link / Note / File)</th>
                            <th class="no-sort" style="min-width:120px;">Status</th>
                            <th class="no-sort" style="min-width:70px;">Count</th>
                            <th class="no-sort" style="min-width:85px;">Amount (&#8377;)</th>
                            <th class="no-sort" style="min-width:160px;">Remarks</th>
                            <th class="no-sort" style="min-width:140px; text-align:center;">Check &amp; Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($checklists as $item)
                            @php
                                $isOverdue = $item->isOverdue();
                                $isDueToday = $item->isDueToday();
                                $isItemDone = $item->isDone();
                                $canEditRow = \App\Utils\DepartmentChecklistUtil::canUserEditChecklist($item, auth()->user(), (int) auth()->user()->business_id);
                                $canDeleteRow = $isAdmin || auth()->user()->can('dept_checklist.delete');
                                $proofLink = trim((string) ($item->proof_link ?? ''));
                                $isUrl = $proofLink !== '' && preg_match('/^https?:\/\//i', $proofLink);
                                $files = is_array($item->proof_files) ? $item->proof_files : [];
                                $dynProof = \App\Utils\DepartmentChecklistUtil::getDynamicProofInfo($item);
                                $statusCls = $item->status === 'Done' ? 'chk-status-done' : ($item->status === 'In progress' ? 'chk-status-progress' : 'chk-status-pending');
                            @endphp
                            <tr class="chk-inline-row {{ $isItemDone ? 'chk-row-done' : '' }}" data-id="{{ $item->id }}">
                                <td class="text-center">
                                    <strong>{{ $item->task_no ?: $loop->iteration }}</strong>
                                </td>
                                @if($activeDept === '')
                                    <td><span class="dept-badge-{{ $item->department }}">{{ $item->department }}</span></td>
                                @endif
                                <td>
                                    <a href="{{ route('checklists.show', $item->id) }}" class="chk-task-title" style="font-weight:700;">{{ $item->title }}</a>
                                    <div style="font-size:11px; opacity:0.78; margin-top:2px;">
                                        {{ $item->module_name ?: '-' }} &middot; {{ $item->frequency }} &middot;
                                        <span class="text-{{ $item->priority === 'High' ? 'danger' : ($item->priority === 'Medium' ? 'warning' : 'success') }}" style="font-weight:700;">{{ $item->priority }}</span>
                                    </div>
                                </td>
                                <td>
                                    @if($item->due_day)
                                        <span style="font-size:11px; font-weight:700;">Day {{ $item->due_day }}</span><br>
                                    @endif
                                    @if($item->due_date)
                                        <span style="font-size:12px; color: {{ $isOverdue ? '#dc2626' : ($isDueToday ? '#d97706' : 'inherit') }}; font-weight:600;">
                                            {{ $item->due_date->format('d-m-Y') }}
                                        </span>
                                        @if($isOverdue)
                                            <br><span class="label label-danger" style="font-size:10px;">Overdue</span>
                                        @elseif($isDueToday)
                                            <br><span class="label label-warning" style="font-size:10px;">Today</span>
                                        @endif
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    <span style="font-weight:600;">{{ $item->assignee_role ?: '-' }}</span>
                                    @if($item->assignee_display_names !== '')
                                        <div style="font-size:11px; opacity:0.8;">{{ $item->assignee_display_names }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="chk-proof-links-header" style="font-size:11px; margin-bottom:4px; display:flex; align-items:center; flex-wrap:wrap; gap:6px;">
                                        @if($item->proof_required)
                                            <span style="opacity:0.85;"><strong>Req:</strong> {{ $item->proof_required }}</span>
                                        @endif
                                        @if(!empty($dynProof['url']))
                                            <a href="{{ $dynProof['url'] }}" target="_blank" class="label label-primary" style="font-size:11px; text-decoration:none;" title="Open live portal data for this task">
                                                <i class="fa fa-link"></i> {{ $dynProof['label'] }} <i class="fa fa-external-link-alt"></i>
                                            </a>
                                        @endif
                                        @if($isUrl)
                                            <a href="{{ $proofLink }}" target="_blank" class="chk-proof-url-badge label label-success" style="font-size:11px; text-decoration:none;">
                                                <i class="fa fa-external-link-alt"></i> Custom Link
                                            </a>
                                        @endif
                                    </div>

                                    @if($canEditRow)
                                        <div style="display:flex; gap:4px; align-items:center;">
                                            <input type="text"
                                                   class="chk-inline-input chk-field-proof-link"
                                                   value="{{ $proofLink }}"
                                                   placeholder="Paste proof link or note...">
                                            <label class="btn btn-default btn-xs" title="Attach Proof File" style="margin-bottom:0; cursor:pointer; padding:4px 6px;">
                                                <i class="fa fa-paperclip"></i>
                                                <input type="file" class="chk-field-file" style="display:none;">
                                            </label>
                                        </div>
                                    @else
                                        <div>{{ $proofLink ?: '-' }}</div>
                                    @endif

                                    <div class="chk-files-list" style="margin-top:3px;">
                                        @foreach(array_values($files) as $fIdx => $f)
                                            <a href="{{ route('checklists.download-proof', ['id' => $item->id, 'index' => $fIdx]) }}" target="_blank" class="label label-info" style="font-size:10px; display:inline-block; margin-right:3px; margin-top:2px;" title="Open / Download {{ $f['name'] ?? 'File' }}">
                                                <i class="fa fa-download"></i> {{ \Illuminate\Support\Str::limit($f['name'] ?? 'File', 18) }}
                                            </a>
                                        @endforeach
                                    </div>
                                </td>
                                <td>
                                    @if($canEditRow)
                                        <select class="chk-inline-input chk-field-status {{ $statusCls }}" style="min-width:112px;">
                                            @foreach(\App\DepartmentChecklist::STATUSES as $st)
                                                <option value="{{ $st }}" {{ $item->status === $st ? 'selected' : '' }}>{{ $st }}</option>
                                            @endforeach
                                        </select>
                                    @else
                                        <span class="label label-{{ $item->status === 'Done' ? 'success' : ($item->status === 'In progress' ? 'info' : 'warning') }}">{{ $item->status }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($canEditRow)
                                        <input type="number" step="0.01" class="chk-inline-input chk-field-count"
                                               value="{{ $item->headcount_or_count !== null ? rtrim(rtrim(number_format((float)$item->headcount_or_count, 2, '.', ''), '0'), '.') : '' }}"
                                               placeholder="0">
                                    @else
                                        {{ $item->headcount_or_count ?? '-' }}
                                    @endif
                                </td>
                                <td>
                                    @if($canEditRow)
                                        <input type="number" step="0.01" class="chk-inline-input chk-field-amount"
                                               value="{{ $item->amount !== null ? rtrim(rtrim(number_format((float)$item->amount, 2, '.', ''), '0'), '.') : '' }}"
                                               placeholder="0">
                                    @else
                                        {{ $item->amount !== null ? number_format((float)$item->amount, 2) : '-' }}
                                    @endif
                                </td>
                                <td>
                                    @if($canEditRow)
                                        <input type="text" class="chk-inline-input chk-field-remarks"
                                               value="{{ $item->details_remarks }}"
                                               placeholder="Write remarks...">
                                    @else
                                        {{ $item->details_remarks ?: '-' }}
                                    @endif
                                </td>
                                <td class="text-center" style="white-space:nowrap;">
                                    <div style="display:inline-flex; align-items:center; justify-content:center; gap:5px;">
                                        @if($canEditRow)
                                            <input type="checkbox"
                                                   class="chk-done-checkbox"
                                                   {{ $isItemDone ? 'checked' : '' }}
                                                   title="{{ $isItemDone ? 'Done (uncheck to mark Pending)' : 'Mark as Done' }}"
                                                   style="margin:0 2px 0 0;">
                                            <button type="button" class="btn btn-success btn-xs chk-save-row-btn" title="Save Row">
                                                <i class="fa fa-check"></i> Save
                                            </button>
                                            <span class="chk-saved-tag">Saved</span>
                                        @else
                                            <i class="fa {{ $isItemDone ? 'fa-check-square text-success' : 'fa-square text-muted' }}"></i>
                                        @endif
                                        <a href="{{ route('checklists.show', $item->id) }}" class="btn btn-default btn-xs" title="View Details">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                        @if($canDeleteRow)
                                            <form action="{{ route('checklists.destroy', $item->id) }}" method="POST" style="display:inline-block; margin:0;" onsubmit="return confirm('Delete this item?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-xs" title="Delete"><i class="fa fa-trash"></i></button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
@endsection

@section('javascript')
<script>
$(function() {
    var chkTable = $('#department_checklists_table').DataTable({
        pageLength: 50,
        order: [],
        columnDefs: [
            { orderable: false, targets: 'no-sort' }
        ],
        language: {
            emptyTable: 'No checklists found for {{ $periodCarbon->format("F Y") }}.'
        }
    });

    function syncRowVisuals($row, statusVal) {
        var isDone = statusVal === 'Done';
        $row.toggleClass('chk-row-done', isDone);
        $row.find('.chk-done-checkbox').prop('checked', isDone);
        var $sel = $row.find('.chk-field-status');
        $sel.removeClass('chk-status-done chk-status-progress chk-status-pending');
        if (isDone) {
            $sel.addClass('chk-status-done');
        } else if (statusVal === 'In progress') {
            $sel.addClass('chk-status-progress');
        } else {
            $sel.addClass('chk-status-pending');
        }
    }

    function updateDoneCounterPill() {
        var $pill = $('#chk_header_done_pill');
        if (!$pill.length) return;
        var allNodes = chkTable ? $(chkTable.rows().nodes()) : $('.chk-inline-row');
        var visibleRows = allNodes.length;
        var doneRows = allNodes.find('.chk-field-status').filter(function() {
            return $(this).val() === 'Done';
        }).length;
        if (visibleRows > 0 && visibleRows === parseInt($pill.data('total'), 10)) {
            $pill.text(doneRows + '/' + visibleRows + ' Done');
            $pill.toggleClass('label-success', doneRows === visibleRows).toggleClass('label-info', doneRows !== visibleRows);
        }
    }

    function saveChecklistRow($row, fileObj) {
        var id = $row.data('id');
        if (!id) return;

        var url = '{{ route("checklists.inline-update", ["id" => "__ID__"]) }}'.replace('__ID__', id);
        var fd = new FormData();
        fd.append('_token', '{{ csrf_token() }}');
        fd.append('status', $row.find('.chk-field-status').val() || 'Pending');
        fd.append('proof_link', $row.find('.chk-field-proof-link').val() || '');
        fd.append('headcount_or_count', $row.find('.chk-field-count').val() || '');
        fd.append('amount', $row.find('.chk-field-amount').val() || '');
        fd.append('details_remarks', $row.find('.chk-field-remarks').val() || '');
        if (fileObj) {
            fd.append('proof_file', fileObj);
        }

        $row.addClass('chk-row-saving');
        $.ajax({
            url: url,
            method: 'POST',
            data: fd,
            processData: false,
            contentType: false
        }).done(function(res) {
            $row.removeClass('chk-row-saving');
            if (res && res.success) {
                var $saved = $row.find('.chk-saved-tag');
                $saved.fadeIn(120).delay(1400).fadeOut(300);

                // Update clickable Custom Link badge live if URL pasted
                var linkVal = $.trim(res.proof_link || '');
                $row.find('.chk-proof-url-badge').remove();
                if (/^https?:\/\//i.test(linkVal)) {
                    $row.find('.chk-proof-links-header').append(
                        '<a href="' + $('<div>').text(linkVal).html() + '" target="_blank" class="chk-proof-url-badge label label-success" style="font-size:11px; text-decoration:none;"><i class="fa fa-external-link-alt"></i> Custom Link</a>'
                    );
                }

                // Update attached file pills if file uploaded
                if (res.proof_files && res.proof_files.length) {
                    var html = '';
                    res.proof_files.forEach(function(f) {
                        var safeName = (f.name || 'File').substring(0, 18);
                        html += '<a href="' + f.url + '" target="_blank" class="label label-info" style="font-size:10px; display:inline-block; margin-right:3px; margin-top:2px;"><i class="fa fa-file"></i> ' + $('<div>').text(safeName).html() + '</a>';
                    });
                    $row.find('.chk-files-list').html(html);
                }

                if (typeof toastr !== 'undefined') {
                    toastr.success('Saved!');
                }
            }
        }).fail(function(xhr) {
            $row.removeClass('chk-row-saving');
            if (typeof toastr !== 'undefined') {
                toastr.error((xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'Save failed');
            }
        });
    }

    // Explicit Save button click
    $(document).on('click', '.chk-save-row-btn', function() {
        saveChecklistRow($(this).closest('.chk-inline-row'), null);
    });

    // Checkbox tick/untick syncs Status (Done <-> Pending) and auto-saves immediately
    $(document).on('change', '.chk-done-checkbox', function() {
        var $row = $(this).closest('.chk-inline-row');
        var nextStatus = $(this).is(':checked') ? 'Done' : 'Pending';
        $row.find('.chk-field-status').val(nextStatus);
        syncRowVisuals($row, nextStatus);
        updateDoneCounterPill();
        saveChecklistRow($row, null);
    });

    // Status dropdown syncs checkbox and auto-saves immediately
    $(document).on('change', '.chk-field-status', function() {
        var $row = $(this).closest('.chk-inline-row');
        var nextStatus = $(this).val() || 'Pending';
        syncRowVisuals($row, nextStatus);
        updateDoneCounterPill();
        saveChecklistRow($row, null);
    });

    $(document).on('change', '.chk-field-file', function() {
        var file = this.files && this.files[0] ? this.files[0] : null;
        if (file) {
            saveChecklistRow($(this).closest('.chk-inline-row'), file);
            this.value = '';
        }
    });

    // Also auto-save when pressing Enter inside any inline input
    $(document).on('keydown', '.chk-inline-row input[type="text"], .chk-inline-row input[type="number"]', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            saveChecklistRow($(this).closest('.chk-inline-row'), null);
        }
    });

    $('#open_checklist_reminders_btn').on('click', function() {
        if ($('#department_checklist_reminder_modal').length) {
            $('#department_checklist_reminder_modal').modal('show');
        }
    });
});
</script>
@endsection
