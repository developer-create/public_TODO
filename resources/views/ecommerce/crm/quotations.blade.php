@extends('layouts.app')
@section('title', 'Quotation & Approval')

@section('content')
@include('ecommerce.crm.styles')

<section class="content ecrm-page no-print">
    <div class="ecrm-header">
        <h1 class="ecrm-title">Quotation &amp; Approval</h1>
        <div class="ecrm-header-actions">
            <a href="{{ action([\App\Http\Controllers\SellController::class, 'create'], ['status' => 'quotation']) }}" class="ecrm-btn-warm">
                <i class="fas fa-plus"></i> New Quotation
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('ecommerce.quotations') }}" class="ecrm-filter-bar">
        <div class="ecrm-search-wrap">
            <i class="fas fa-search"></i>
            <input type="text" name="q" value="{{ $q }}" placeholder="Search by quote no., buyer or product...">
        </div>
        <select name="status" class="ecrm-filter-select" onchange="this.form.submit()">
            <option value="">Status: All</option>
            <option value="draft" {{ $status === 'draft' ? 'selected' : '' }}>Draft</option>
            <option value="quotation" {{ $status === 'quotation' ? 'selected' : '' }}>Sent / Quotation</option>
        </select>
        <button type="submit" class="ecrm-btn-outline">Filter</button>
    </form>

    {{-- 4 KPI Cards --}}
    <div class="ecrm-kpi-grid">
        <div class="ecrm-kpi-card accent-red">
            <div class="ecrm-kpi-icon ic-red"><i class="fas fa-file-alt"></i></div>
            <div>
                <div class="ecrm-kpi-label">Draft Quotes</div>
                <div class="ecrm-kpi-value">{{ $kpi['draft_quotes'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-green">
            <div class="ecrm-kpi-icon ic-green"><i class="fas fa-certificate"></i></div>
            <div>
                <div class="ecrm-kpi-label">Awaiting Approval</div>
                <div class="ecrm-kpi-value">{{ $kpi['awaiting_approval'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-amber">
            <div class="ecrm-kpi-icon ic-amber"><i class="fas fa-paper-plane"></i></div>
            <div>
                <div class="ecrm-kpi-label">Quotes Sent</div>
                <div class="ecrm-kpi-value">{{ $kpi['quotes_sent'] }}</div>
            </div>
        </div>
        <div class="ecrm-kpi-card accent-red">
            <div class="ecrm-kpi-icon ic-red"><i class="fas fa-coins"></i></div>
            <div>
                <div class="ecrm-kpi-label">Accepted Value</div>
                <div class="ecrm-kpi-value"><span class="display_currency" data-currency_symbol="true">{{ $kpi['accepted_value'] }}</span></div>
            </div>
        </div>
    </div>

    {{-- Quotation Register --}}
    <div class="ecrm-panel">
        <div class="ecrm-panel-head">
            <h3 class="ecrm-panel-title">Quotation Register</h3>
        </div>
        <div class="table-responsive">
            <table class="ecrm-table">
                <thead>
                    <tr>
                        <th>Quote</th>
                        <th>Buyer</th>
                        <th>Version</th>
                        <th>Quote Value</th>
                        <th>Valid Until</th>
                        <th>Approval / Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($quotes as $qt)
                        @php
                            $validDate = \Carbon\Carbon::parse($qt->transaction_date)->addDays(15)->format('d M');
                            $isPending = (float) ($qt->discount_amount ?? 0) > 0 && $qt->status === 'quotation';
                            $badgeLabel = $isPending ? 'Approval Pending' : ($qt->status === 'quotation' ? 'Sent' : 'Draft');
                            $badgeCls = $isPending ? 'pill-amber' : ($qt->status === 'quotation' ? 'pill-green' : 'pill-gray');
                        @endphp
                        <tr>
                            <td>
                                <a href="#" data-href="{{ action([\App\Http\Controllers\SellController::class, 'show'], [$qt->id]) }}" class="btn-modal" data-container=".view_modal">
                                    <strong>{{ $qt->invoice_no }}</strong>
                                </a>
                            </td>
                            <td>{{ optional($qt->contact)->name ?: 'Walk-In Customer' }}</td>
                            <td>V1</td>
                            <td><span class="display_currency" data-currency_symbol="true">{{ $qt->final_total }}</span></td>
                            <td>{{ $validDate }}</td>
                            <td><span class="ecrm-pill {{ $badgeCls }}">{{ $badgeLabel }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted" style="padding:24px;">No quotations or drafts found. Click <strong>+ New Quotation</strong> to create one.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Bottom Split --}}
    <div class="ecrm-bottom-grid">
        <div class="ecrm-panel">
            <div class="ecrm-panel-head">
                <h3 class="ecrm-panel-title">Approval Queue: Discount review</h3>
            </div>
            @forelse($approvalQueue as $aq)
                <div class="ecrm-list-row">
                    <div>
                        <strong>{{ $aq->invoice_no }}</strong> — {{ optional($aq->contact)->name ?: 'Buyer' }}<br>
                        <small class="text-muted">Value: <span class="display_currency" data-currency_symbol="true">{{ $aq->final_total }}</span> &middot; Discount: {{ $aq->discount_amount }}{{ $aq->discount_type === 'percentage' ? '%' : '' }}</small>
                    </div>
                    <a href="{{ action([\App\Http\Controllers\SellController::class, 'edit'], [$aq->id]) }}" class="ecrm-btn-warm" style="padding:6px 12px; font-size:12px;">
                        Review Discount &rarr;
                    </a>
                </div>
            @empty
                <p class="text-muted" style="margin:12px 0;">No discounted quotes pending approval.</p>
            @endforelse
        </div>

        <div class="ecrm-panel">
            <div class="ecrm-panel-head">
                <h3 class="ecrm-panel-title">Quote Expiry: Upcoming validity dates</h3>
            </div>
            @forelse($expiringQuotes as $eq)
                <div class="ecrm-list-row">
                    <div><strong>{{ $eq->invoice_no }}</strong> &mdash; {{ optional($eq->contact)->name ?: 'Buyer' }}</div>
                    <span class="ecrm-pill pill-amber">{{ \Carbon\Carbon::parse($eq->transaction_date)->addDays(15)->format('d M') }}</span>
                </div>
            @empty
                <p class="text-muted" style="margin:12px 0;">No upcoming expiring quotes.</p>
            @endforelse
        </div>
    </div>
</section>
@endsection
