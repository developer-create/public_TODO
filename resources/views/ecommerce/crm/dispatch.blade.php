@extends('layouts.app')
@section('title', 'Dispatch & Delivery')

@section('content')
@include('ecommerce.crm.styles')

<section class="content ecrm-page no-print">
    <div class="ecrm-header">
        <h1 class="ecrm-title">Dispatch &amp; Delivery</h1>
        <div class="ecrm-header-actions">
            <a href="{{ action([\App\Http\Controllers\SellController::class, 'shipments']) }}" class="ecrm-btn-warm">
                <i class="fas fa-truck"></i> All Shipments
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('ecommerce.dispatch') }}" class="ecrm-filter-bar">
        <div class="ecrm-search-wrap">
            <i class="fas fa-search"></i>
            <input type="text" name="q" value="{{ $q }}" placeholder="Search by shipment, sales order or tracking no.">
        </div>
        <select name="status" class="ecrm-filter-select" onchange="this.form.submit()">
            <option value="">Delivery Status: All</option>
            @foreach(['ordered' => 'Ready to Ship', 'packed' => 'Packed', 'shipped' => 'In Transit', 'delivered' => 'Delivered', 'cancelled' => 'Exception / Cancelled'] as $val => $lbl)
                <option value="{{ $val }}" {{ $status === $val ? 'selected' : '' }}>{{ $lbl }}</option>
            @endforeach
        </select>
        <button type="submit" class="ecrm-btn-outline">Filter</button>
    </form>

    {{-- 4 KPI Cards --}}
    <div class="ecrm-kpi-grid">
        <div class="ecrm-kpi-card accent-amber">
            <div class="ecrm-kpi-icon ic-amber"><i class="fas fa-box"></i></div>
            <div>
                <div class="ecrm-kpi-label">Ready to Ship</div>
                <div class="ecrm-kpi-value">{{ $kpi['ready_to_ship'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-green">
            <div class="ecrm-kpi-icon ic-green"><i class="fas fa-shipping-fast"></i></div>
            <div>
                <div class="ecrm-kpi-label">In Transit</div>
                <div class="ecrm-kpi-value">{{ $kpi['in_transit'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-olive">
            <div class="ecrm-kpi-icon ic-olive"><i class="fas fa-check-circle"></i></div>
            <div>
                <div class="ecrm-kpi-label">Delivered Today</div>
                <div class="ecrm-kpi-value">{{ $kpi['delivered_today'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-red">
            <div class="ecrm-kpi-icon ic-red"><i class="fas fa-exclamation-triangle"></i></div>
            <div>
                <div class="ecrm-kpi-label">Exceptions</div>
                <div class="ecrm-kpi-value">{{ $kpi['exceptions'] }}</div>
            </div>
        </div>
    </div>

    {{-- Shipment Register --}}
    <div class="ecrm-panel">
        <div class="ecrm-panel-head">
            <h3 class="ecrm-panel-title">Shipment Register</h3>
        </div>
        <div class="table-responsive">
            <table class="ecrm-table">
                <thead>
                    <tr>
                        <th>Shipment</th>
                        <th>Sales Order</th>
                        <th>Courier / Details</th>
                        <th>Buyer</th>
                        <th>ETA</th>
                        <th>Delivery Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($shipments->take(20) as $sh)
                        @php
                            $st = strtolower((string) ($sh->shipping_status ?: 'ordered'));
                            $stLabel = $st === 'delivered' ? 'Delivered' : ($st === 'shipped' ? 'In Transit' : ($st === 'cancelled' ? 'Delayed' : 'Ready to Ship'));
                            $stCls = $st === 'delivered' || $st === 'shipped' ? 'pill-green' : ($st === 'cancelled' ? 'pill-red' : 'pill-amber');
                        @endphp
                        <tr>
                            <td><strong>SH-{{ $sh->id }}</strong></td>
                            <td>{{ $sh->invoice_no }}</td>
                            <td>{{ $sh->shipping_details ?: 'Standard Courier' }}</td>
                            <td>{{ optional($sh->contact)->name ?: 'Customer' }}</td>
                            <td>{{ \Carbon\Carbon::parse($sh->transaction_date)->addDays(4)->format('d M') }}</td>
                            <td><span class="ecrm-pill {{ $stCls }}">{{ $stLabel }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted" style="padding:24px;">No shipments found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Bottom Split --}}
    <div class="ecrm-bottom-grid">
        <div class="ecrm-panel">
            <div class="ecrm-panel-head">
                <h3 class="ecrm-panel-title">Dispatch Schedule</h3>
            </div>
            <table class="ecrm-table">
                <thead>
                    <tr>
                        <th>Sales Order</th>
                        <th>Product</th>
                        <th>Qty</th>
                        <th>Dispatch Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dispatchSchedule as $ds)
                        @php
                            $firstLine = $ds->sell_lines->first();
                            $prodName = optional(optional($firstLine)->product)->name ?: 'Order Items';
                            $totQty = (int) $ds->sell_lines->sum('quantity');
                        @endphp
                        <tr>
                            <td><strong>{{ $ds->invoice_no }}</strong></td>
                            <td>{{ $prodName }}</td>
                            <td>{{ $totQty }}</td>
                            <td>{{ \Carbon\Carbon::parse($ds->transaction_date)->format('d M') }}</td>
                            <td>
                                <form method="POST" action="{{ route('ecommerce.dispatch.status', $ds->id) }}" style="margin:0;">
                                    @csrf
                                    <input type="hidden" name="shipping_status" value="shipped">
                                    <button type="submit" class="ecrm-btn-warm" style="padding:4px 10px; font-size:12px;">Dispatch</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">No pending dispatches.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="ecrm-panel">
            <div class="ecrm-panel-head">
                <h3 class="ecrm-panel-title">Delivery Exceptions</h3>
            </div>
            <div class="ecrm-list-row">
                <div style="display:flex; align-items:center; gap:10px;">
                    <div class="ecrm-kpi-icon ic-red"><i class="far fa-clock"></i></div>
                    <div>
                        <strong style="color:#dc2626;">Delayed</strong><br>
                        <small class="text-muted">Shipments past ETA</small>
                    </div>
                </div>
                <div style="display:flex; align-items:center; gap:10px;">
                    <strong style="font-size:18px;">{{ $delayedCount }}</strong>
                    <a href="{{ route('ecommerce.dispatch', ['status' => 'shipped']) }}" class="ecrm-btn-outline">View &amp; Resolve &rsaquo;</a>
                </div>
            </div>
            <div class="ecrm-list-row">
                <div style="display:flex; align-items:center; gap:10px;">
                    <div class="ecrm-kpi-icon ic-olive"><i class="fas fa-sync-alt"></i></div>
                    <div>
                        <strong>Delivery Reattempt</strong><br>
                        <small class="text-muted">Shipments to be re-delivered</small>
                    </div>
                </div>
                <div style="display:flex; align-items:center; gap:10px;">
                    <strong style="font-size:18px;">{{ $reattemptCount }}</strong>
                    <a href="{{ route('ecommerce.dispatch', ['status' => 'cancelled']) }}" class="ecrm-btn-outline">View &amp; Resolve &rsaquo;</a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
