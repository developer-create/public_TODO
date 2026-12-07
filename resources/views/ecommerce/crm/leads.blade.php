@extends('layouts.app')
@section('title', 'Lead & Enquiry Inbox')

@section('content')
@include('ecommerce.crm.styles')

<section class="content ecrm-page no-print">
    <div class="ecrm-header">
        <h1 class="ecrm-title">Lead &amp; Enquiry Inbox</h1>
        <div class="ecrm-header-actions">
            <button type="button" class="ecrm-btn-primary" data-toggle="modal" data-target="#newLeadModal">
                <i class="fas fa-plus"></i> New Enquiry
            </button>
        </div>
    </div>

    <form method="GET" action="{{ route('ecommerce.leads') }}" class="ecrm-filter-bar">
        <div class="ecrm-search-wrap">
            <i class="fas fa-search"></i>
            <input type="text" name="q" value="{{ $q }}" placeholder="Search by Lead ID, Buyer, Product or Keyword">
        </div>
        <select name="status" class="ecrm-filter-select" onchange="this.form.submit()">
            <option value="">Status: All</option>
            @foreach(['New', 'Qualified', 'Proposal', 'Won', 'Lost'] as $st)
                <option value="{{ $st }}" {{ $status === $st ? 'selected' : '' }}>{{ $st }}</option>
            @endforeach
        </select>
        <select name="owner" class="ecrm-filter-select" onchange="this.form.submit()">
            <option value="">Owner: All</option>
            @foreach($owners as $oid => $oname)
                <option value="{{ $oid }}" {{ (string)$owner === (string)$oid ? 'selected' : '' }}>{{ $oname }}</option>
            @endforeach
        </select>
        <select name="source" class="ecrm-filter-select" onchange="this.form.submit()">
            <option value="">Source: All</option>
            @foreach(['WhatsApp', 'Exhibition', 'App', 'Referral'] as $src)
                <option value="{{ $src }}" {{ $source === $src ? 'selected' : '' }}>{{ $src }}</option>
            @endforeach
        </select>
        <button type="submit" class="ecrm-btn-outline">Filter</button>
    </form>

    {{-- 4 KPI Cards --}}
    <div class="ecrm-kpi-grid">
        <div class="ecrm-kpi-card accent-green">
            <div class="ecrm-kpi-icon ic-green"><i class="fas fa-users"></i></div>
            <div>
                <div class="ecrm-kpi-label">New Leads</div>
                <div class="ecrm-kpi-value">{{ $kpi['new_leads'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-red">
            <div class="ecrm-kpi-icon ic-red"><i class="fas fa-tag"></i></div>
            <div>
                <div class="ecrm-kpi-label">Unassigned</div>
                <div class="ecrm-kpi-value">{{ $kpi['unassigned'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-olive">
            <div class="ecrm-kpi-icon ic-olive"><i class="fas fa-check-square"></i></div>
            <div>
                <div class="ecrm-kpi-label">Qualified</div>
                <div class="ecrm-kpi-value">{{ $kpi['qualified'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-amber">
            <div class="ecrm-kpi-icon ic-amber"><i class="fas fa-clock"></i></div>
            <div>
                <div class="ecrm-kpi-label">Response Overdue</div>
                <div class="ecrm-kpi-value">{{ $kpi['overdue'] }}</div>
            </div>
        </div>
    </div>

    {{-- Main Register --}}
    <div class="ecrm-panel">
        <div class="ecrm-panel-head">
            <h3 class="ecrm-panel-title">Enquiry Register</h3>
        </div>
        <div class="table-responsive">
            <table class="ecrm-table">
                <thead>
                    <tr>
                        <th>Lead ID</th>
                        <th>Buyer</th>
                        <th>Source</th>
                        <th>Product / Qty</th>
                        <th>Owner</th>
                        <th>Stage</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($leads as $lead)
                        @php
                            $srcClass = $lead->source === 'Exhibition' ? 'pill-amber' : 'pill-green';
                            $stgClass = $lead->stage === 'Qualified' ? 'pill-red' : ($lead->stage === 'Won' ? 'pill-blue' : 'pill-green');
                        @endphp
                        <tr>
                            <td><strong>{{ $lead->lead_code }}</strong></td>
                            <td>{{ $lead->buyer_name }}</td>
                            <td><span class="ecrm-pill {{ $srcClass }}">{{ $lead->source }}</span></td>
                            <td>{{ $lead->product_name ?: '-' }} @if(!empty($lead->quantity)) / {{ $lead->quantity }} @endif</td>
                            <td>{{ $owners[$lead->owner_id] ?? 'Unassigned' }}</td>
                            <td><span class="ecrm-pill {{ $stgClass }}">{{ $lead->stage }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted" style="padding:24px;">No enquiries yet. Click <strong>+ New Enquiry</strong> to add your first lead.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Bottom Split --}}
    <div class="ecrm-bottom-grid">
        <div class="ecrm-panel">
            <div class="ecrm-panel-head">
                <h3 class="ecrm-panel-title">Leads by Source</h3>
            </div>
            <div style="position:relative; height:220px;">
                <canvas id="leadsBySourceChart"></canvas>
            </div>
        </div>

        <div class="ecrm-panel">
            <div class="ecrm-panel-head">
                <h3 class="ecrm-panel-title">Enquiries Needing Assignment</h3>
            </div>
            @forelse($unassignedList as $uLead)
                <div class="ecrm-list-row">
                    <div>
                        <span class="ecrm-pill pill-gray" style="margin-right:6px;">{{ $uLead->lead_code }}</span>
                        <strong>{{ $uLead->buyer_name }}</strong>
                        <span class="ecrm-pill {{ $uLead->source === 'Exhibition' ? 'pill-amber' : 'pill-green' }}" style="margin:0 6px;">{{ $uLead->source }}</span>
                        <span class="text-muted">{{ $uLead->product_name ?: '-' }} / {{ $uLead->quantity }}</span>
                    </div>
                    <form method="POST" action="{{ route('ecommerce.leads.assign', $uLead->id) }}" style="display:flex; gap:6px; align-items:center; margin:0;">
                        @csrf
                        <select name="owner_id" class="ecrm-filter-select" style="min-width:120px; padding:4px 8px; font-size:12px;" required>
                            <option value="">Select owner</option>
                            @foreach($owners as $oid => $oname)
                                <option value="{{ $oid }}">{{ $oname }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="ecrm-btn-warm" style="padding:5px 12px; font-size:12px;">Assign</button>
                    </form>
                </div>
            @empty
                <p class="text-muted" style="margin:12px 0;">All enquiries are assigned.</p>
            @endforelse
        </div>
    </div>
</section>

{{-- New Enquiry Modal --}}
<div class="modal fade" id="newLeadModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form method="POST" action="{{ route('ecommerce.leads.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title">New Enquiry</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Buyer Name *</label>
                    <input type="text" name="buyer_name" class="form-control" required placeholder="e.g. Gift Studio">
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Source *</label>
                            <select name="source" class="form-control" required>
                                <option value="WhatsApp">WhatsApp</option>
                                <option value="Exhibition">Exhibition</option>
                                <option value="App">App</option>
                                <option value="Referral">Referral</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Stage</label>
                            <select name="stage" class="form-control">
                                <option value="New">New</option>
                                <option value="Qualified">Qualified</option>
                                <option value="Proposal">Proposal</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label>Product</label>
                            <input type="text" name="product_name" class="form-control" list="ecom_prod_list" placeholder="Product name">
                            <datalist id="ecom_prod_list">
                                @foreach($products as $pname)
                                    <option value="{{ $pname }}">
                                @endforeach
                            </datalist>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Qty</label>
                            <input type="number" name="quantity" class="form-control" value="1" min="1">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Owner</label>
                            <select name="owner_id" class="form-control">
                                <option value="">Unassigned</option>
                                @foreach($owners as $oid => $oname)
                                    <option value="{{ $oid }}">{{ $oname }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Response Due Date</label>
                            <input type="date" name="response_due_at" class="form-control" value="{{ \Carbon\Carbon::tomorrow()->toDateString() }}">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="submit" class="ecrm-btn-primary">Save Enquiry</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('javascript')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
$(function() {
    var ctx = document.getElementById('leadsBySourceChart');
    if (ctx && typeof Chart !== 'undefined') {
        var isDark = document.documentElement.classList.contains('akalp-dark');
        var tickColor = isDark ? '#cbd5e1' : '#334155';
        var gridColor = isDark ? 'rgba(255,255,255,0.08)' : 'rgba(15,23,42,0.08)';
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: {!! json_encode(array_keys($leadsBySource)) !!},
                datasets: [{
                    data: {!! json_encode(array_values($leadsBySource)) !!},
                    backgroundColor: ['#1a472a', '#b8532a', '#d99b26', '#7b9a43'],
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { ticks: { color: tickColor }, grid: { display: false } },
                    y: { ticks: { color: tickColor, precision: 0 }, grid: { color: gridColor }, beginAtZero: true }
                }
            }
        });
    }
});
</script>
@endsection
