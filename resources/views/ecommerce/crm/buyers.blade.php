@extends('layouts.app')
@section('title', 'Customer & Buyer Master')

@section('content')
@include('ecommerce.crm.styles')

<section class="content ecrm-page no-print">
    <div class="ecrm-header">
        <h1 class="ecrm-title">Customer &amp; Buyer Master</h1>
        <div class="ecrm-header-actions">
            <a href="{{ action([\App\Http\Controllers\ContactController::class, 'index'], ['type' => 'customer']) }}" class="ecrm-btn-primary">
                <i class="fas fa-plus"></i> Add Buyer
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('ecommerce.buyers') }}" class="ecrm-filter-bar">
        <div class="ecrm-search-wrap">
            <i class="fas fa-search"></i>
            <input type="text" name="q" value="{{ $q }}" placeholder="Search buyers by name, city or order no.">
        </div>
        <select name="status" class="ecrm-filter-select" onchange="this.form.submit()">
            <option value="">Status: All</option>
            <option value="Active" {{ $statusFilter === 'Active' ? 'selected' : '' }}>Active</option>
            <option value="Inactive" {{ $statusFilter === 'Inactive' ? 'selected' : '' }}>Inactive</option>
        </select>
        <select name="segment" class="ecrm-filter-select" onchange="this.form.submit()">
            <option value="">Segment: All</option>
            <option value="Wholesale" {{ $segmentFilter === 'Wholesale' ? 'selected' : '' }}>Wholesale</option>
            <option value="Corporate" {{ $segmentFilter === 'Corporate' ? 'selected' : '' }}>Corporate</option>
            <option value="Reseller" {{ $segmentFilter === 'Reseller' ? 'selected' : '' }}>Reseller</option>
        </select>
        <button type="submit" class="ecrm-btn-outline">Filter</button>
    </form>

    {{-- 4 KPI Cards --}}
    <div class="ecrm-kpi-grid">
        <div class="ecrm-kpi-card accent-red">
            <div class="ecrm-kpi-icon ic-red"><i class="fas fa-users"></i></div>
            <div>
                <div class="ecrm-kpi-label">Active Buyers</div>
                <div class="ecrm-kpi-value">{{ $kpi['active_buyers'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-green">
            <div class="ecrm-kpi-icon ic-green"><i class="fas fa-store"></i></div>
            <div>
                <div class="ecrm-kpi-label">Wholesale</div>
                <div class="ecrm-kpi-value">{{ $kpi['wholesale'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-amber">
            <div class="ecrm-kpi-icon ic-amber"><i class="fas fa-building"></i></div>
            <div>
                <div class="ecrm-kpi-label">Corporate</div>
                <div class="ecrm-kpi-value">{{ $kpi['corporate'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-red">
            <div class="ecrm-kpi-icon ic-red"><i class="fas fa-sync-alt"></i></div>
            <div>
                <div class="ecrm-kpi-label">Repeat Buyers</div>
                <div class="ecrm-kpi-value">{{ $kpi['repeat_buyers'] }}</div>
            </div>
        </div>
    </div>

    {{-- Buyer Directory --}}
    <div class="ecrm-panel">
        <div class="ecrm-panel-head">
            <h3 class="ecrm-panel-title">Buyer Directory</h3>
        </div>
        <div class="table-responsive">
            <table class="ecrm-table">
                <thead>
                    <tr>
                        <th>Buyer</th>
                        <th>Segment</th>
                        <th>City</th>
                        <th>Last Order</th>
                        <th>Owner</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($buyers->take(15) as $b)
                        @php
                            $segCls = stripos($b->segment_label, 'corporate') !== false ? 'pill-red' : (stripos($b->segment_label, 'wholesale') !== false ? 'pill-green' : 'pill-amber');
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('ecommerce.buyers', array_merge(request()->query(), ['buyer_id' => $b->id])) }}" style="font-weight:700;">
                                    {{ $b->supplier_business_name ?: $b->name }}
                                </a>
                            </td>
                            <td><span class="ecrm-pill {{ $segCls }}">{{ $b->segment_label }}</span></td>
                            <td>{{ $b->city ?: '-' }}</td>
                            <td>{{ $b->last_order_no }}</td>
                            <td>{{ $b->owner_name }}</td>
                            <td><span class="ecrm-pill {{ $b->buyer_status === 'Active' ? 'pill-green' : 'pill-gray' }}">{{ $b->buyer_status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted" style="padding:24px;">No buyers found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Bottom Split --}}
    <div class="ecrm-bottom-grid">
        <div class="ecrm-panel">
            <div class="ecrm-panel-head">
                <h3 class="ecrm-panel-title">Buyer Segments</h3>
            </div>
            <a href="{{ route('ecommerce.buyers', ['segment' => 'Wholesale']) }}" class="ecrm-list-row" style="text-decoration:none;">
                <div>
                    <strong>Wholesale</strong><br>
                    <small class="text-muted">Bulk &amp; trade buyers</small>
                </div>
                <span class="ecrm-pill pill-green" style="font-size:14px;">{{ $segmentCounts['Wholesale'] }} &rsaquo;</span>
            </a>
            <a href="{{ route('ecommerce.buyers', ['segment' => 'Corporate']) }}" class="ecrm-list-row" style="text-decoration:none;">
                <div>
                    <strong>Corporate</strong><br>
                    <small class="text-muted">Institutions &amp; organisations</small>
                </div>
                <span class="ecrm-pill pill-red" style="font-size:14px;">{{ $segmentCounts['Corporate'] }} &rsaquo;</span>
            </a>
            <a href="{{ route('ecommerce.buyers', ['segment' => 'Reseller']) }}" class="ecrm-list-row" style="text-decoration:none;">
                <div>
                    <strong>Reseller</strong><br>
                    <small class="text-muted">Retail &amp; multi-brand stores</small>
                </div>
                <span class="ecrm-pill pill-amber" style="font-size:14px;">{{ $segmentCounts['Reseller'] }} &rsaquo;</span>
            </a>
        </div>

        <div class="ecrm-panel">
            <div class="ecrm-panel-head">
                <h3 class="ecrm-panel-title">Selected Buyer: Recent Orders</h3>
            </div>
            @if($selectedBuyer)
                <div class="ecrm-list-row" style="margin-bottom:12px;">
                    <div>
                        <strong>{{ $selectedBuyer->supplier_business_name ?: $selectedBuyer->name }}</strong><br>
                        <small class="text-muted">Segment: {{ $selectedBuyer->segment_label }} | City: {{ $selectedBuyer->city ?: '-' }}</small>
                    </div>
                    <a href="{{ action([\App\Http\Controllers\ContactController::class, 'show'], [$selectedBuyer->id]) }}" class="ecrm-btn-primary" style="padding:6px 12px; font-size:12px;">
                        <i class="fas fa-phone"></i> View Profile
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="ecrm-table">
                        <thead>
                            <tr>
                                <th>Order No.</th>
                                <th>Order Date</th>
                                <th>Order Value</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($selectedOrders as $ord)
                                @php
                                    $ps = strtolower((string) ($ord->payment_status ?? 'due'));
                                    $psCls = $ps === 'paid' ? 'pill-green' : ($ps === 'partial' ? 'pill-amber' : 'pill-red');
                                @endphp
                                <tr>
                                    <td><strong>{{ $ord->invoice_no }}</strong></td>
                                    <td>{{ \Carbon\Carbon::parse($ord->transaction_date)->format('d M Y') }}</td>
                                    <td><span class="display_currency" data-currency_symbol="true">{{ $ord->final_total }}</span></td>
                                    <td><span class="ecrm-pill {{ $psCls }}">{{ ucfirst($ps) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted">No orders for this buyer yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted">Select a buyer from the directory to view recent orders.</p>
            @endif
        </div>
    </div>
</section>
@endsection
