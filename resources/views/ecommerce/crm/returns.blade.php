@extends('layouts.app')
@section('title', 'Returns & Repeat Sales')

@section('content')
@include('ecommerce.crm.styles')

<section class="content ecrm-page no-print">
    <div class="ecrm-header">
        <h1 class="ecrm-title">Returns &amp; Repeat Sales</h1>
        <div class="ecrm-header-actions">
            <button type="button" class="ecrm-btn-primary" data-toggle="modal" data-target="#newReturnModal">
                <i class="fas fa-plus"></i> New Return
            </button>
        </div>
    </div>

    <form method="GET" action="{{ route('ecommerce.returns') }}" class="ecrm-filter-bar">
        <div class="ecrm-search-wrap">
            <i class="fas fa-search"></i>
            <input type="text" name="q" value="{{ $q }}" placeholder="Search by case, order, buyer or reason...">
        </div>
        <select name="status" class="ecrm-filter-select" onchange="this.form.submit()">
            <option value="">Status: All Statuses</option>
            @foreach(['Pending', 'In Progress', 'Closed'] as $st)
                <option value="{{ $st }}" {{ $status === $st ? 'selected' : '' }}>{{ $st }}</option>
            @endforeach
        </select>
        <button type="submit" class="ecrm-btn-outline">Filter</button>
    </form>

    {{-- 4 KPI Cards --}}
    <div class="ecrm-kpi-grid">
        <div class="ecrm-kpi-card accent-red">
            <div class="ecrm-kpi-icon ic-red"><i class="fas fa-box-open"></i></div>
            <div>
                <div class="ecrm-kpi-label">Open Returns</div>
                <div class="ecrm-kpi-value">{{ $kpi['open_returns'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-green">
            <div class="ecrm-kpi-icon ic-green"><i class="fas fa-coins"></i></div>
            <div>
                <div class="ecrm-kpi-label">Refunds Pending</div>
                <div class="ecrm-kpi-value">{{ $kpi['refunds_pending'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-amber">
            <div class="ecrm-kpi-icon ic-amber"><i class="fas fa-sync-alt"></i></div>
            <div>
                <div class="ecrm-kpi-label">Replacement Due</div>
                <div class="ecrm-kpi-value">{{ $kpi['replacement_due'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-red">
            <div class="ecrm-kpi-icon ic-red"><i class="fas fa-shopping-cart"></i></div>
            <div>
                <div class="ecrm-kpi-label">Reorder Leads</div>
                <div class="ecrm-kpi-value">{{ $kpi['reorder_leads'] }}</div>
            </div>
        </div>
    </div>

    {{-- Returns & Resolutions --}}
    <div class="ecrm-panel">
        <div class="ecrm-panel-head">
            <h3 class="ecrm-panel-title">Returns &amp; Resolutions</h3>
        </div>
        <div class="table-responsive">
            <table class="ecrm-table">
                <thead>
                    <tr>
                        <th>Case</th>
                        <th>Order</th>
                        <th>Buyer</th>
                        <th>Reason</th>
                        <th>Resolution</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($returns as $ret)
                        @php
                            $rCls = $ret->status === 'Pending' ? 'pill-amber' : ($ret->status === 'Closed' ? 'pill-green' : 'pill-blue');
                        @endphp
                        <tr>
                            <td><strong>{{ $ret->case_code }}</strong></td>
                            <td>{{ $ret->order_no ?: '-' }}</td>
                            <td>{{ $ret->buyer_name }}</td>
                            <td>{{ $ret->reason }}</td>
                            <td>{{ $ret->resolution }}</td>
                            <td><span class="ecrm-pill {{ $rCls }}">{{ $ret->status }}</span></td>
                            <td>
                                @if($ret->status !== 'Closed')
                                    <form method="POST" action="{{ route('ecommerce.returns.status', $ret->id) }}" style="margin:0;">
                                        @csrf
                                        <input type="hidden" name="status" value="Closed">
                                        <button type="submit" class="ecrm-btn-outline">Close Case</button>
                                    </form>
                                @else
                                    <span class="text-muted">Resolved</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted" style="padding:24px;">No return cases logged yet. Click <strong>+ New Return</strong> to create one.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Bottom Split --}}
    <div class="ecrm-bottom-grid">
        <div class="ecrm-panel">
            <div class="ecrm-panel-head">
                <h3 class="ecrm-panel-title">Repeat Order Opportunities</h3>
            </div>
            <table class="ecrm-table">
                <thead>
                    <tr>
                        <th>Buyer</th>
                        <th>Last Product</th>
                        <th>Next Contact</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($repeatOpps as $ro)
                        @php
                            $pName = optional(optional($ro->sell_lines->first())->product)->name ?: 'Previous Order';
                            $nextDt = \Carbon\Carbon::parse($ro->transaction_date)->addDays(30)->format('d M Y');
                        @endphp
                        <tr>
                            <td><strong>{{ optional($ro->contact)->name ?: 'Customer' }}</strong></td>
                            <td>{{ $pName }}</td>
                            <td><span class="ecrm-pill pill-green"><i class="far fa-calendar"></i> {{ $nextDt }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted">No repeat order leads yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="ecrm-panel">
            <div class="ecrm-panel-head">
                <h3 class="ecrm-panel-title">Resolution Queue</h3>
            </div>
            <div class="ecrm-list-row" style="margin-bottom:10px;">
                <div style="display:flex; align-items:center; gap:12px;">
                    <div class="ecrm-kpi-icon ic-amber"><i class="fas fa-coins"></i></div>
                    <div>
                        <strong>Refund</strong><br>
                        <small class="text-muted">{{ $kpi['refunds_pending'] }} case(s) awaiting refund</small>
                    </div>
                </div>
                <a href="{{ action([\App\Http\Controllers\SellReturnController::class, 'index']) }}" class="ecrm-btn-primary" style="padding:6px 12px; font-size:12px;">Process Refund &rarr;</a>
            </div>
            <div class="ecrm-list-row">
                <div style="display:flex; align-items:center; gap:12px;">
                    <div class="ecrm-kpi-icon ic-green"><i class="fas fa-sync-alt"></i></div>
                    <div>
                        <strong>Replacement</strong><br>
                        <small class="text-muted">{{ $kpi['replacement_due'] }} case(s) awaiting replacement</small>
                    </div>
                </div>
                <a href="{{ action([\App\Http\Controllers\SellController::class, 'create']) }}" class="ecrm-btn-primary" style="padding:6px 12px; font-size:12px;">Create Replacement &rarr;</a>
            </div>
        </div>
    </div>
</section>

{{-- New Return Modal --}}
<div class="modal fade" id="newReturnModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form method="POST" action="{{ route('ecommerce.returns.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title">New Return Case</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Order No.</label>
                            <input type="text" name="order_no" class="form-control" placeholder="e.g. AT-10528">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Buyer Name *</label>
                            <input type="text" name="buyer_name" class="form-control" required placeholder="e.g. Retail Customer">
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label>Reason *</label>
                    <input type="text" name="reason" class="form-control" required placeholder="e.g. Damaged item / Wrong item / Missing item">
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Resolution</label>
                            <select name="resolution" class="form-control">
                                <option value="Replacement">Replacement</option>
                                <option value="Refund">Refund</option>
                                <option value="Reshipment">Reshipment</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status" class="form-control">
                                <option value="Pending">Pending</option>
                                <option value="In Progress">In Progress</option>
                                <option value="Closed">Closed</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Amount</label>
                            <input type="number" step="0.01" name="amount" class="form-control" value="0">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="submit" class="ecrm-btn-primary">Save Case</button>
            </div>
        </form>
    </div>
</div>
@endsection
