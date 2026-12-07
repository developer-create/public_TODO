@extends('layouts.app')
@section('title', 'Follow-up & Tasks')

@section('content')
@include('ecommerce.crm.styles')

<section class="content ecrm-page no-print">
    <div class="ecrm-header">
        <h1 class="ecrm-title">Follow-up &amp; Tasks</h1>
        <div class="ecrm-header-actions">
            <button type="button" class="ecrm-btn-warm" data-toggle="modal" data-target="#newFollowupModal">
                <i class="fas fa-plus"></i> New Task
            </button>
        </div>
    </div>

    <form method="GET" action="{{ route('ecommerce.followups') }}" class="ecrm-filter-bar">
        <div class="ecrm-search-wrap">
            <i class="fas fa-search"></i>
            <input type="text" name="q" value="{{ $q }}" placeholder="Search tasks, buyers or keywords">
        </div>
        <select name="status" class="ecrm-filter-select" onchange="this.form.submit()">
            <option value="">Status: All</option>
            @foreach(['Open', 'Overdue', 'Completed'] as $st)
                <option value="{{ $st }}" {{ $status === $st ? 'selected' : '' }}>{{ $st }}</option>
            @endforeach
        </select>
        <select name="owner" class="ecrm-filter-select" onchange="this.form.submit()">
            <option value="">Owner: All</option>
            @foreach($owners as $oid => $oname)
                <option value="{{ $oid }}" {{ (string)$owner === (string)$oid ? 'selected' : '' }}>{{ $oname }}</option>
            @endforeach
        </select>
        <select name="priority" class="ecrm-filter-select" onchange="this.form.submit()">
            <option value="">Priority: All</option>
            @foreach(['High', 'Normal', 'Low'] as $pr)
                <option value="{{ $pr }}" {{ $priority === $pr ? 'selected' : '' }}>{{ $pr }}</option>
            @endforeach
        </select>
        <button type="submit" class="ecrm-btn-outline">Filter</button>
    </form>

    {{-- 4 KPI Cards --}}
    <div class="ecrm-kpi-grid">
        <div class="ecrm-kpi-card accent-amber">
            <div class="ecrm-kpi-icon ic-amber"><i class="fas fa-calendar-day"></i></div>
            <div>
                <div class="ecrm-kpi-label">Due Today</div>
                <div class="ecrm-kpi-value">{{ $kpi['due_today'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-red">
            <div class="ecrm-kpi-icon ic-red"><i class="fas fa-exclamation-triangle"></i></div>
            <div>
                <div class="ecrm-kpi-label">Overdue</div>
                <div class="ecrm-kpi-value">{{ $kpi['overdue'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-green">
            <div class="ecrm-kpi-icon ic-green"><i class="fas fa-check-circle"></i></div>
            <div>
                <div class="ecrm-kpi-label">Completed Today</div>
                <div class="ecrm-kpi-value">{{ $kpi['completed_today'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-olive">
            <div class="ecrm-kpi-icon ic-olive"><i class="fas fa-calendar-alt"></i></div>
            <div>
                <div class="ecrm-kpi-label">Upcoming</div>
                <div class="ecrm-kpi-value">{{ $kpi['upcoming'] }}</div>
            </div>
        </div>
    </div>

    {{-- Follow-up Queue --}}
    <div class="ecrm-panel">
        <div class="ecrm-panel-head">
            <h3 class="ecrm-panel-title">Follow-up Queue</h3>
        </div>
        <div class="table-responsive">
            <table class="ecrm-table">
                <thead>
                    <tr>
                        <th>Task</th>
                        <th>Buyer</th>
                        <th>Due</th>
                        <th>Owner</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tasks as $t)
                        @php
                            $pCls = $t->priority === 'High' ? 'pill-red' : ($t->priority === 'Normal' ? 'pill-green' : 'pill-gray');
                            $sCls = $t->computed_status === 'Overdue' ? 'pill-red' : ($t->computed_status === 'Completed' ? 'pill-blue' : 'pill-green');
                        @endphp
                        <tr>
                            <td><strong>{{ $t->title }}</strong></td>
                            <td>{{ $t->buyer_name ?: '-' }}</td>
                            <td>{{ !empty($t->due_at) ? \Carbon\Carbon::parse($t->due_at)->format('d M, h:i A') : '-' }}</td>
                            <td>{{ $owners[$t->owner_id] ?? 'Unassigned' }}</td>
                            <td><span class="ecrm-pill {{ $pCls }}">{{ $t->priority }}</span></td>
                            <td><span class="ecrm-pill {{ $sCls }}">{{ $t->computed_status }}</span></td>
                            <td>
                                <form method="POST" action="{{ route('ecommerce.followups.toggle', $t->id) }}" style="margin:0;">
                                    @csrf
                                    <button type="submit" class="ecrm-btn-outline" style="padding:3px 10px;">
                                        {{ $t->computed_status === 'Completed' ? 'Reopen' : 'Mark Done' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted" style="padding:24px;">No follow-up tasks yet. Click <strong>+ New Task</strong> to create one.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Bottom Split --}}
    <div class="ecrm-bottom-grid">
        <div class="ecrm-panel">
            <div class="ecrm-panel-head">
                <h3 class="ecrm-panel-title">Today's Agenda</h3>
            </div>
            @forelse($todaysAgenda as $ag)
                <div class="ecrm-list-row">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <form method="POST" action="{{ route('ecommerce.followups.toggle', $ag->id) }}" style="margin:0;">
                            @csrf
                            <input type="checkbox" onchange="this.form.submit()" {{ $ag->computed_status === 'Completed' ? 'checked' : '' }}>
                        </form>
                        <div>
                            <strong>{{ $ag->title }}</strong><br>
                            <small class="text-muted">{{ $ag->buyer_name ?: '-' }}</small>
                        </div>
                    </div>
                    <span class="ecrm-pill {{ $ag->priority === 'High' ? 'pill-red' : 'pill-amber' }}">
                        <i class="far fa-clock"></i> {{ !empty($ag->due_at) ? \Carbon\Carbon::parse($ag->due_at)->format('h:i A') : '-' }}
                    </span>
                </div>
            @empty
                <p class="text-muted" style="margin:12px 0;">No tasks scheduled for today.</p>
            @endforelse
        </div>

        <div class="ecrm-panel">
            <div class="ecrm-panel-head">
                <h3 class="ecrm-panel-title">Overdue by Owner</h3>
            </div>
            <table class="ecrm-table">
                <thead>
                    <tr>
                        <th>Owner</th>
                        <th style="text-align:right;">Overdue Tasks</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($overdueByOwner as $row)
                        <tr>
                            <td><strong>{{ $row['owner'] }}</strong></td>
                            <td style="text-align:right;"><span class="ecrm-pill pill-red">{{ $row['count'] }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="text-center text-muted">No overdue tasks.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>

{{-- New Task Modal --}}
<div class="modal fade" id="newFollowupModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form method="POST" action="{{ route('ecommerce.followups.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title">New Follow-up Task</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Task Title *</label>
                    <input type="text" name="title" class="form-control" required placeholder="e.g. Confirm quantity / Get sample feedback">
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Buyer</label>
                            <input type="text" name="buyer_name" class="form-control" list="ecom_buyers_list" placeholder="Buyer name">
                            <datalist id="ecom_buyers_list">
                                @foreach($buyersList as $bname)
                                    <option value="{{ $bname }}">
                                @endforeach
                            </datalist>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Due Date &amp; Time</label>
                            <input type="datetime-local" name="due_at" class="form-control" value="{{ now()->addHours(2)->format('Y-m-d\TH:i') }}">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Owner</label>
                            <select name="owner_id" class="form-control">
                                @foreach($owners as $oid => $oname)
                                    <option value="{{ $oid }}" {{ auth()->id() == $oid ? 'selected' : '' }}>{{ $oname }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Priority</label>
                            <select name="priority" class="form-control">
                                <option value="High">High</option>
                                <option value="Normal" selected>Normal</option>
                                <option value="Low">Low</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="submit" class="ecrm-btn-warm">Save Task</button>
            </div>
        </form>
    </div>
</div>
@endsection
