@extends('layouts.app')
@section('title', 'Payments & Collections')

@section('content')
@include('ecommerce.crm.styles')

<section class="content ecrm-page no-print">
    <div class="ecrm-header">
        <h1 class="ecrm-title">Payments &amp; Collections</h1>
        <div class="ecrm-header-actions">
            <a href="{{ action([\App\Http\Controllers\SellController::class, 'index']) }}" class="ecrm-btn-primary">
                <i class="fas fa-coins"></i> Record Receipt
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('ecommerce.payments') }}" class="ecrm-filter-bar">
        <div class="ecrm-search-wrap">
            <i class="fas fa-search"></i>
            <input type="text" name="q" value="{{ $q }}" placeholder="Search by invoice, buyer or order...">
        </div>
        <select name="status" class="ecrm-filter-select" onchange="this.form.submit()">
            <option value="">Status: All</option>
            @foreach(['Paid', 'Part Paid', 'Overdue', 'Due'] as $st)
                <option value="{{ $st }}" {{ $status === $st ? 'selected' : '' }}>{{ $st }}</option>
            @endforeach
        </select>
        <select name="period" class="ecrm-filter-select" onchange="this.form.submit()">
            <option value="this_month" {{ $period === 'this_month' ? 'selected' : '' }}>Invoice Period: This Month</option>
            <option value="last_30" {{ $period === 'last_30' ? 'selected' : '' }}>Last 30 Days</option>
            <option value="all" {{ $period === 'all' ? 'selected' : '' }}>All Time</option>
        </select>
        <button type="submit" class="ecrm-btn-outline">Filter</button>
    </form>

    {{-- 4 KPI Cards --}}
    <div class="ecrm-kpi-grid">
        <div class="ecrm-kpi-card accent-green">
            <div class="ecrm-kpi-icon ic-green"><i class="fas fa-file-invoice"></i></div>
            <div>
                <div class="ecrm-kpi-label">Invoiced Sales</div>
                <div class="ecrm-kpi-value"><span class="display_currency" data-currency_symbol="true">{{ $kpi['invoiced'] }}</span></div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-amber">
            <div class="ecrm-kpi-icon ic-amber"><i class="fas fa-coins"></i></div>
            <div>
                <div class="ecrm-kpi-label">Collected</div>
                <div class="ecrm-kpi-value"><span class="display_currency" data-currency_symbol="true">{{ $kpi['collected'] }}</span></div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-olive">
            <div class="ecrm-kpi-icon ic-olive"><i class="fas fa-hourglass-half"></i></div>
            <div>
                <div class="ecrm-kpi-label">Outstanding</div>
                <div class="ecrm-kpi-value"><span class="display_currency" data-currency_symbol="true">{{ $kpi['outstanding'] }}</span></div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-red">
            <div class="ecrm-kpi-icon ic-red"><i class="fas fa-exclamation-triangle"></i></div>
            <div>
                <div class="ecrm-kpi-label">Overdue</div>
                <div class="ecrm-kpi-value"><span class="display_currency" data-currency_symbol="true">{{ $kpi['overdue'] }}</span></div>
            </div>
        </div>
    </div>

    {{-- Invoice & Collection Register --}}
    <div class="ecrm-panel">
        <div class="ecrm-panel-head">
            <h3 class="ecrm-panel-title">Invoice &amp; Collection Register</h3>
        </div>
        <div class="table-responsive">
            <table class="ecrm-table">
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Buyer</th>
                        <th>Invoice Value</th>
                        <th>Received</th>
                        <th>Balance</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invoices->take(20) as $inv)
                        @php
                            $cCls = $inv->collection_status === 'Paid' ? 'pill-green' : ($inv->collection_status === 'Overdue' ? 'pill-red' : 'pill-amber');
                        @endphp
                        <tr>
                            <td>
                                <a href="#" data-href="{{ action([\App\Http\Controllers\SellController::class, 'show'], [$inv->id]) }}" class="btn-modal" data-container=".view_modal">
                                    <strong>{{ $inv->invoice_no }}</strong>
                                </a>
                            </td>
                            <td>{{ optional($inv->contact)->name ?: 'Retail Customer' }}</td>
                            <td><span class="display_currency" data-currency_symbol="true">{{ $inv->final_total }}</span></td>
                            <td><span class="display_currency" data-currency_symbol="true">{{ $inv->received_amt }}</span></td>
                            <td><span class="display_currency" data-currency_symbol="true">{{ $inv->balance_amt }}</span></td>
                            <td><span class="ecrm-pill {{ $cCls }}">{{ $inv->collection_status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted" style="padding:24px;">No invoices found for the selected period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Bottom Split --}}
    <div class="ecrm-bottom-grid">
        <div class="ecrm-panel">
            <div class="ecrm-panel-head">
                <h3 class="ecrm-panel-title">Collection Ageing</h3>
            </div>
            <div class="ecrm-list-row" style="margin-bottom:10px;">
                <div style="display:flex; align-items:center; gap:12px;">
                    <div class="ecrm-kpi-icon ic-green"><i class="far fa-calendar-check"></i></div>
                    <div>
                        <div class="ecrm-kpi-label">Not due</div>
                        <div class="ecrm-kpi-value" style="font-size:22px;"><span class="display_currency" data-currency_symbol="true">{{ $kpi['not_due'] }}</span></div>
                    </div>
                </div>
            </div>
            <div class="ecrm-list-row">
                <div style="display:flex; align-items:center; gap:12px;">
                    <div class="ecrm-kpi-icon ic-red"><i class="far fa-calendar-times"></i></div>
                    <div>
                        <div class="ecrm-kpi-label" style="color:#dc2626;">Overdue</div>
                        <div class="ecrm-kpi-value" style="font-size:22px;"><span class="display_currency" data-currency_symbol="true">{{ $kpi['overdue'] }}</span></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="ecrm-panel">
            <div class="ecrm-panel-head">
                <h3 class="ecrm-panel-title"><i class="far fa-bell text-danger"></i> Payment Follow-ups</h3>
            </div>
            <table class="ecrm-table">
                <thead>
                    <tr>
                        <th>Buyer</th>
                        <th>Due Date</th>
                        <th>Owner</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($followUps as $fu)
                        <tr>
                            <td><strong>{{ optional($fu->contact)->name ?: 'Customer' }}</strong></td>
                            <td>{{ $fu->due_date_obj->format('d M Y') }}</td>
                            <td>{{ $owners[$fu->created_by] ?? 'Accounts' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted">No pending payment follow-ups.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
