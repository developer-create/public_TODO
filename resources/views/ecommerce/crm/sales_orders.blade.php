@extends('layouts.app')
@section('title', 'Sales Order Tracking')

@section('content')
@include('ecommerce.crm.styles')

<section class="content ecrm-page no-print">
    <div class="ecrm-header">
        <h1 class="ecrm-title">Sales Order Tracking</h1>
        <div class="ecrm-header-actions">
            <a href="{{ action([\App\Http\Controllers\SellController::class, 'create']) }}" class="ecrm-btn-primary">
                <i class="fas fa-plus"></i> New Sales Order
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('ecommerce.sales-orders') }}" class="ecrm-filter-bar">
        <div class="ecrm-search-wrap">
            <i class="fas fa-search"></i>
            <input type="text" name="q" value="{{ $q }}" placeholder="Search by Order, Buyer, PO Ref or Product">
        </div>
        <select name="status" class="ecrm-filter-select" onchange="this.form.submit()">
            <option value="">Status: All Statuses</option>
            @foreach(['ordered' => 'Ordered', 'packed' => 'Ready to Dispatch', 'shipped' => 'Shipped', 'delivered' => 'Delivered'] as $val => $lbl)
                <option value="{{ $val }}" {{ $status === $val ? 'selected' : '' }}>{{ $lbl }}</option>
            @endforeach
        </select>
        <button type="submit" class="ecrm-btn-outline">Filter</button>
    </form>

    {{-- 4 KPI Cards --}}
    <div class="ecrm-kpi-grid">
        <div class="ecrm-kpi-card accent-red">
            <div class="ecrm-kpi-icon ic-red"><i class="fas fa-shopping-bag"></i></div>
            <div>
                <div class="ecrm-kpi-label">Confirmed Orders</div>
                <div class="ecrm-kpi-value">{{ $kpi['confirmed'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-green">
            <div class="ecrm-kpi-icon ic-green"><i class="fas fa-boxes"></i></div>
            <div>
                <div class="ecrm-kpi-label">In Preparation</div>
                <div class="ecrm-kpi-value">{{ $kpi['in_preparation'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-amber">
            <div class="ecrm-kpi-icon ic-amber"><i class="fas fa-truck"></i></div>
            <div>
                <div class="ecrm-kpi-label">Ready to Dispatch</div>
                <div class="ecrm-kpi-value">{{ $kpi['ready_to_dispatch'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-red">
            <div class="ecrm-kpi-icon ic-red"><i class="fas fa-exclamation-triangle"></i></div>
            <div>
                <div class="ecrm-kpi-label">Orders at Risk</div>
                <div class="ecrm-kpi-value">{{ $kpi['at_risk'] }}</div>
            </div>
        </div>
    </div>

    {{-- Order Register --}}
    <div class="ecrm-panel">
        <div class="ecrm-panel-head">
            <h3 class="ecrm-panel-title">Order Register</h3>
        </div>
        <div class="table-responsive">
            <table class="ecrm-table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Buyer</th>
                        <th>Channel</th>
                        <th>PO Ref</th>
                        <th>Promised Date</th>
                        <th>Stage</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders->take(20) as $o)
                        @php
                            $st = strtolower((string) ($o->shipping_status ?: 'in_preparation'));
                            $stLabel = $st === 'delivered' ? 'Delivered' : ($st === 'shipped' ? 'Shipped' : ($st === 'packed' ? 'Ready to Dispatch' : 'In Preparation'));
                            $stCls = in_array($st, ['delivered', 'packed', 'shipped'], true) ? 'pill-green' : 'pill-amber';
                        @endphp
                        <tr>
                            <td>
                                <a href="#" data-href="{{ action([\App\Http\Controllers\SellController::class, 'show'], [$o->id]) }}" class="btn-modal" data-container=".view_modal">
                                    <strong>{{ $o->invoice_no }}</strong>
                                </a>
                            </td>
                            <td>{{ optional($o->contact)->name ?: 'Retail Customer' }}</td>
                            <td>{{ $o->is_direct_sale ? 'Direct' : 'POS / App' }}</td>
                            <td>{{ $o->ref_no ?: '—' }}</td>
                            <td>{{ \Carbon\Carbon::parse($o->transaction_date)->addDays(3)->format('d M') }}</td>
                            <td><span class="ecrm-pill {{ $stCls }}">{{ $stLabel }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted" style="padding:24px;">No sales orders found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Bottom Split --}}
    <div class="ecrm-bottom-grid">
        <div class="ecrm-panel">
            <div class="ecrm-panel-head">
                <h3 class="ecrm-panel-title">Orders at Risk</h3>
            </div>
            @forelse($ordersAtRisk as $ar)
                <div class="ecrm-list-row">
                    <div>
                        <strong>{{ $ar->invoice_no }}</strong>
                        <span class="ecrm-pill pill-red" style="margin-left:6px;">Payment {{ ucfirst($ar->payment_status ?: 'Due') }}</span><br>
                        <small class="text-muted">{{ optional($ar->contact)->name ?: 'Customer' }} &middot; <span class="display_currency" data-currency_symbol="true">{{ $ar->final_total }}</span></small>
                    </div>
                    <a href="{{ action([\App\Http\Controllers\SellController::class, 'edit'], [$ar->id]) }}" class="ecrm-btn-primary" style="padding:5px 12px; font-size:12px;">Resolve</a>
                </div>
            @empty
                <p class="text-muted" style="margin:12px 0;">No orders at risk.</p>
            @endforelse
        </div>

        <div class="ecrm-panel">
            <div class="ecrm-panel-head">
                <h3 class="ecrm-panel-title">Operations Handover</h3>
            </div>
            <table class="ecrm-table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Owner</th>
                        <th>Promised Date</th>
                        <th>Reserved Qty</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($handoverList as $ho)
                        <tr>
                            <td><strong>{{ $ho->invoice_no }}</strong></td>
                            <td>{{ $owners[$ho->created_by] ?? 'Operations' }}</td>
                            <td>{{ \Carbon\Carbon::parse($ho->transaction_date)->addDays(3)->format('d M') }}</td>
                            <td>{{ (int) $ho->sell_lines->sum('quantity') }} units</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted">No handover records.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
