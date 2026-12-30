@extends('layouts.app')
@section('title', $definition['title'] . ' - ' . $period)

@php
    $periodCarbon = \Carbon\Carbon::createFromFormat('Y-m', $period);
    $fields = $definition['fields'];
@endphp

@section('content')
<section class="content-header" style="padding-bottom:6px;">
    <h1>
        <i class="fas {{ $definition['icon'] ?? 'fa-clipboard-list' }}" style="color: {{ $definition['accent'] ?? '#2563eb' }};"></i>
        {{ $definition['title'] }}
        <small>{{ $definition['department'] }} &middot; {{ $periodCarbon->format('F Y') }}</small>
    </h1>
</section>

<section class="content">
    <!-- Top Month & Sync Bar -->
    <div class="box box-default" style="border-top: 3px solid {{ $definition['accent'] ?? '#2563eb' }}; margin-bottom:12px;">
        <div class="box-body" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; padding:10px 14px;">
            <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                <a href="{{ route('checklists.tracker', ['slug' => $slug, 'period' => $prevPeriod]) }}" class="btn btn-default btn-sm">
                    <i class="fa fa-chevron-left"></i> {{ \Carbon\Carbon::createFromFormat('Y-m', $prevPeriod)->format('M Y') }}
                </a>
                <form method="GET" action="{{ route('checklists.tracker', ['slug' => $slug]) }}" style="display:inline-flex; gap:6px;">
                    <input type="month" name="period" class="form-control input-sm" value="{{ $period }}" onchange="this.form.submit()">
                </form>
                <a href="{{ route('checklists.tracker', ['slug' => $slug, 'period' => $nextPeriod]) }}" class="btn btn-default btn-sm">
                    {{ \Carbon\Carbon::createFromFormat('Y-m', $nextPeriod)->format('M Y') }} <i class="fa fa-chevron-right"></i>
                </a>
                <span class="label label-primary" style="font-size:12px; padding:4px 8px;">Entries: {{ $summary['count'] }}</span>
                @if($summary['total_amount'] > 0)
                    <span class="label label-info" style="font-size:12px; padding:4px 8px;">Total: &#8377; {{ number_format($summary['total_amount'], 2) }}</span>
                @endif
                @if(!empty($definition['is_petty_cash']))
                    <span class="label label-{{ $summary['petty_balance'] >= 0 ? 'success' : 'danger' }}" style="font-size:12px; padding:4px 8px;">
                        Balance: &#8377; {{ number_format($summary['petty_balance'], 2) }}
                    </span>
                @endif
            </div>
            <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                @if($canEdit && $parentChecklist)
                    <form action="{{ route('checklists.tracker.sync', ['slug' => $slug]) }}" method="POST" style="display:inline-block;">
                        @csrf
                        <input type="hidden" name="period" value="{{ $period }}">
                        <button type="submit" class="btn btn-success btn-sm" title="Push monthly count & total amount to Checklist row">
                            <i class="fa fa-sync"></i> Sync to Checklist
                        </button>
                    </form>
                @endif
                <a href="{{ route('checklists.index', ['period' => $period, 'department' => $definition['department']]) }}" class="btn btn-default btn-sm">
                    <i class="fa fa-arrow-left"></i> Back to {{ $definition['department'] }} Checklist
                </a>
            </div>
        </div>
    </div>

    <!-- Optional Live ERP Data Panel (Joiners/Exits OR Live PM Projects) -->
    @if($slug === 'onboarding-exit' && (!empty($liveContext['joiners']) || !empty($liveContext['exits'])))
        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-database"></i> Portal Employees &amp; Exits for {{ $periodCarbon->format('F Y') }}</h3>
            </div>
            <div class="box-body">
                <div class="row">
                    <div class="col-md-6">
                        <strong>New Joiners Added in {{ $periodCarbon->format('M Y') }} ({{ $liveContext['joiners']->count() }})</strong>
                        <ul class="list-group" style="margin-top:6px;">
                            @forelse($liveContext['joiners'] as $j)
                                <li class="list-group-item" style="padding:6px 10px;">
                                    <a href="{{ url('users/' . $j->id . '/edit') }}" target="_blank"><strong>{{ trim($j->first_name . ' ' . $j->last_name) }}</strong></a>
                                    <span class="pull-right text-muted">{{ \Carbon\Carbon::parse($j->created_at)->format('d-m-Y') }}</span>
                                </li>
                            @empty
                                <li class="list-group-item text-muted" style="padding:6px 10px;">No new employees created this month.</li>
                            @endforelse
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <strong>Employee Exits / Rejoinings ({{ $liveContext['exits']->count() + $liveContext['rejoinings']->count() }})</strong>
                        <ul class="list-group" style="margin-top:6px;">
                            @foreach($liveContext['exits'] as $ex)
                                <li class="list-group-item" style="padding:6px 10px;">
                                    <span class="label label-danger">Exit</span>
                                    <a href="{{ url('users/' . $ex->user_id . '/edit') }}" target="_blank"><strong>{{ trim(($ex->first_name ?? '') . ' ' . ($ex->last_name ?? '')) }}</strong></a>
                                    <span class="pull-right">{{ $ex->final_exit_status ?? 'Pending' }}</span>
                                </li>
                            @endforeach
                            @foreach($liveContext['rejoinings'] as $rj)
                                <li class="list-group-item" style="padding:6px 10px;">
                                    <span class="label label-success">Rejoin</span>
                                    <a href="{{ url('users/' . $rj->user_id . '/edit') }}" target="_blank"><strong>{{ trim(($rj->first_name ?? '') . ' ' . ($rj->last_name ?? '')) }}</strong></a>
                                    <span class="pull-right">{{ $rj->rejoining_status ?? 'Pending' }}</span>
                                </li>
                            @endforeach
                            @if($liveContext['exits']->isEmpty() && $liveContext['rejoinings']->isEmpty())
                                <li class="list-group-item text-muted" style="padding:6px 10px;">No exit or rejoining records for this month.</li>
                            @endif
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    @elseif($slug === 'pm-targets' && !empty($liveContext['projects']) && $liveContext['projects']->isNotEmpty())
        <div class="box box-info collapsed-box">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-project-diagram"></i> Live Portal Projects &amp; Completion ({{ $liveContext['projects']->count() }})</h3>
                <div class="box-tools pull-right">
                    <button type="button" class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-plus"></i></button>
                </div>
            </div>
            <div class="box-body table-responsive">
                <table class="table table-bordered table-condensed table-striped">
                    <thead>
                        <tr><th>Code</th><th>Project</th><th>PM / Lead</th><th>Tasks</th><th>Progress</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        @foreach($liveContext['projects'] as $lp)
                            <tr>
                                <td><span class="label label-primary">{{ $lp['code'] }}</span></td>
                                <td><a href="{{ url('project-checklists/' . $lp['id']) }}" target="_blank">{{ $lp['name'] }}</a></td>
                                <td>{{ $lp['lead'] }}</td>
                                <td>{{ $lp['done_tasks'] }} / {{ $lp['total_tasks'] }}</td>
                                <td><strong>{{ $lp['progress'] }}%</strong></td>
                                <td>{{ $lp['status'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Quick Add Monthly Entry Form -->
    @if($canEdit)
    <div class="box box-primary">
        <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-plus-circle"></i> Add {{ $periodCarbon->format('F Y') }} Entry</h3>
        </div>
        <form action="{{ route('checklists.tracker.store', ['slug' => $slug]) }}" method="POST">
            @csrf
            <input type="hidden" name="period_key" value="{{ $period }}">
            <div class="box-body">
                <div class="row">
                    @if(isset($fields['entry_date']))
                        <div class="col-md-2 col-sm-6">
                            <div class="form-group">
                                <label>{{ $fields['entry_date'] }}</label>
                                <input type="date" name="entry_date" class="form-control input-sm" value="{{ $period === date('Y-m') ? date('Y-m-d') : $period . '-01' }}">
                            </div>
                        </div>
                    @endif
                    @if(isset($fields['category']))
                        <div class="col-md-2 col-sm-6">
                            <div class="form-group">
                                <label>{{ $fields['category'] }}</label>
                                <select name="category" class="form-control input-sm">
                                    @foreach(($definition['categories'] ?? []) as $cat)
                                        <option value="{{ $cat }}">{{ $cat }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    @endif
                    <div class="col-md-3 col-sm-6">
                        <div class="form-group">
                            <label>{{ $fields['title'] ?? 'Title' }} <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control input-sm" required placeholder="Enter {{ strtolower($fields['title'] ?? 'details') }}...">
                        </div>
                    </div>
                    @if(isset($fields['sub_text']))
                        <div class="col-md-2 col-sm-6">
                            <div class="form-group">
                                <label>{{ $fields['sub_text'] }}</label>
                                <input type="text" name="sub_text" class="form-control input-sm">
                            </div>
                        </div>
                    @endif
                    @if(isset($fields['reference_no']))
                        <div class="col-md-2 col-sm-6">
                            <div class="form-group">
                                <label>{{ $fields['reference_no'] }}</label>
                                <input type="text" name="reference_no" class="form-control input-sm">
                            </div>
                        </div>
                    @endif
                    @if(isset($fields['qty_opening']))
                        <div class="col-md-1 col-sm-4">
                            <div class="form-group">
                                <label>{{ $fields['qty_opening'] }}</label>
                                <input type="number" step="0.01" name="qty_opening" class="form-control input-sm" value="0">
                            </div>
                        </div>
                    @endif
                    @if(isset($fields['qty_added']))
                        <div class="col-md-2 col-sm-4">
                            <div class="form-group">
                                <label>{{ $fields['qty_added'] }}</label>
                                <input type="number" step="0.01" name="qty_added" class="form-control input-sm" value="0">
                            </div>
                        </div>
                    @endif
                    @if(isset($fields['qty_used']))
                        <div class="col-md-1 col-sm-4">
                            <div class="form-group">
                                <label>{{ $fields['qty_used'] }}</label>
                                <input type="number" step="0.01" name="qty_used" class="form-control input-sm" value="0">
                            </div>
                        </div>
                    @endif
                    @if(isset($fields['amount']))
                        <div class="col-md-2 col-sm-6">
                            <div class="form-group">
                                <label>{{ $fields['amount'] }}</label>
                                <input type="number" step="0.01" name="amount" class="form-control input-sm" placeholder="0.00">
                            </div>
                        </div>
                    @endif
                    @if(isset($fields['status']))
                        <div class="col-md-2 col-sm-6">
                            <div class="form-group">
                                <label>{{ $fields['status'] }}</label>
                                <select name="status" class="form-control input-sm">
                                    @foreach(($definition['statuses'] ?? ['Pending', 'Done']) as $st)
                                        <option value="{{ $st }}">{{ $st }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    @endif
                    @if(isset($fields['proof_url']))
                        <div class="col-md-3 col-sm-6">
                            <div class="form-group">
                                <label>{{ $fields['proof_url'] }}</label>
                                <input type="text" name="proof_url" class="form-control input-sm" placeholder="Paste Drive/Doc URL or ref...">
                            </div>
                        </div>
                    @endif
                    <div class="col-md-3 col-sm-6">
                        <div class="form-group">
                            <label>{{ $fields['remarks'] ?? 'Remarks' }}</label>
                            <input type="text" name="remarks" class="form-control input-sm" placeholder="Notes...">
                        </div>
                    </div>
                </div>
            </div>
            <div class="box-footer text-right" style="padding:8px 15px;">
                <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-plus"></i> Add Entry</button>
            </div>
        </form>
    </div>
    @endif

    <!-- Entries Table -->
    <div class="box box-default">
        <div class="box-header with-border">
            <h3 class="box-title">{{ $periodCarbon->format('F Y') }} Records ({{ $entries->count() }})</h3>
        </div>
        <div class="box-body table-responsive">
            <table class="table table-bordered table-striped" id="tracker_entries_table" style="width:100%; font-size:13px;">
                <thead>
                    <tr style="background:#1e3a8a; color:#fff;">
                        <th>#</th>
                        @if(isset($fields['entry_date']))<th>{{ $fields['entry_date'] }}</th>@endif
                        @if(isset($fields['category']))<th>{{ $fields['category'] }}</th>@endif
                        <th>{{ $fields['title'] ?? 'Item' }}</th>
                        @if(isset($fields['sub_text']))<th>{{ $fields['sub_text'] }}</th>@endif
                        @if(isset($fields['reference_no']))<th>{{ $fields['reference_no'] }}</th>@endif
                        @if(isset($fields['qty_opening']))<th>{{ $fields['qty_opening'] }}</th>@endif
                        @if(isset($fields['qty_added']))<th>{{ $fields['qty_added'] }}</th>@endif
                        @if(isset($fields['qty_used']))<th>{{ $fields['qty_used'] }}</th>@endif
                        @if(isset($fields['qty_closing']))<th>{{ $fields['qty_closing'] }}</th>@endif
                        @if(isset($fields['amount']))<th>{{ $fields['amount'] }}</th>@endif
                        @if(isset($fields['status']))<th>{{ $fields['status'] }}</th>@endif
                        @if(isset($fields['proof_url']))<th>{{ $fields['proof_url'] }}</th>@endif
                        <th>{{ $fields['remarks'] ?? 'Remarks' }}</th>
                        @if($canEdit)<th style="width:105px;">Action</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($entries as $entry)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            @if(isset($fields['entry_date']))<td>{{ $entry->entry_date ? $entry->entry_date->format('d-m-Y') : '-' }}</td>@endif
                            @if(isset($fields['category']))<td><span class="label label-info">{{ $entry->category ?: '-' }}</span></td>@endif
                            <td><strong>{{ $entry->title }}</strong></td>
                            @if(isset($fields['sub_text']))<td>{{ $entry->sub_text ?: '-' }}</td>@endif
                            @if(isset($fields['reference_no']))<td>{{ $entry->reference_no ?: '-' }}</td>@endif
                            @if(isset($fields['qty_opening']))<td>{{ $entry->qty_opening ?? 0 }}</td>@endif
                            @if(isset($fields['qty_added']))<td>{{ $entry->qty_added ?? 0 }}</td>@endif
                            @if(isset($fields['qty_used']))<td>{{ $entry->qty_used ?? 0 }}</td>@endif
                            @if(isset($fields['qty_closing']))<td><strong>{{ $entry->qty_closing ?? 0 }}</strong></td>@endif
                            @if(isset($fields['amount']))<td><strong>{{ $entry->amount !== null ? '₹ ' . number_format((float)$entry->amount, 2) : '-' }}</strong></td>@endif
                            @if(isset($fields['status']))<td><span class="label label-default">{{ $entry->status ?: '-' }}</span></td>@endif
                            @if(isset($fields['proof_url']))
                                <td>
                                    @if(!empty($entry->proof_url) && preg_match('/^https?:\/\//i', trim((string)$entry->proof_url)))
                                        <a href="{{ $entry->proof_url }}" target="_blank" class="label label-success"><i class="fa fa-external-link-alt"></i> Open</a>
                                    @else
                                        {{ $entry->proof_url ?: '-' }}
                                    @endif
                                </td>
                            @endif
                            <td>{{ $entry->remarks ?: '-' }}</td>
                            @if($canEdit)
                                <td style="white-space:nowrap;">
                                    <form action="{{ route('checklists.tracker.destroy', ['slug' => $slug, 'entryId' => $entry->id]) }}" method="POST" style="display:inline-block;" onsubmit="return confirm('Delete this entry?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-xs"><i class="fa fa-trash"></i></button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection

@section('javascript')
<script>
$(function() {
    $('#tracker_entries_table').DataTable({
        pageLength: 25,
        order: [],
        language: {
            emptyTable: 'No entries added yet for {{ $periodCarbon->format("F Y") }}. Use the form above to add entries.'
        }
    });
});
</script>
@endsection
