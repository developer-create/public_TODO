@extends('layouts.app')
@section('title', 'Expenses Dashboard')

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header" style="padding-bottom: 0;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
        <div>
            <h1 style="margin: 0; font-weight: 700; color: #0F172A; font-size: 24px;">
                <i class="fas fa-chart-pie text-primary" style="margin-right: 8px;"></i> Expenses Dashboard
            </h1>
            <p style="margin: 4px 0 0 0; color: #64748B; font-size: 13px;">
                Comprehensive analytics, category breakdowns, payment statuses, and approvals
            </p>
        </div>
        <div style="display: flex; gap: 10px; align-items: center;">
            <a href="{{ action([\App\Http\Controllers\ExpenseController::class, 'index']) }}" class="btn btn-default" style="border-radius: 8px; font-weight: 600; padding: 7px 16px; border-color: #CBD5E1;">
                <i class="fas fa-list text-muted" style="margin-right: 5px;"></i> @lang('lang_v1.list_expenses')
            </a>
            @can('expense.add')
                <a href="{{ action([\App\Http\Controllers\ExpenseController::class, 'create']) }}" class="btn btn-primary" style="border-radius: 8px; font-weight: 600; padding: 7px 18px; box-shadow: 0 2px 6px rgba(37,99,235,0.25);">
                    <i class="fas fa-plus" style="margin-right: 5px;"></i> @lang('messages.add')
                </a>
            @endcan
        </div>
    </div>
</section>

<!-- Main content -->
<section class="content" style="padding-top: 15px;">
    <!-- Top Filter Bar -->
    <div class="exp-filters-card">
        <div class="row" style="margin-left: -6px; margin-right: -6px; display: flex; align-items: flex-end; flex-wrap: wrap;">
            <div class="col-md-3 col-sm-6 col-xs-12" style="padding-left: 6px; padding-right: 6px; margin-bottom: 8px;">
                <label class="exp-filter-label"><i class="far fa-calendar-alt text-primary"></i> Date Range</label>
                <div class="input-group" style="width: 100%;">
                    <input type="text" id="dash_date_range" class="form-control exp-input" placeholder="Select date range" readonly>
                    <span class="input-group-addon exp-addon"><i class="fa fa-calendar"></i></span>
                </div>
            </div>

            <div class="col-md-3 col-sm-6 col-xs-12" style="padding-left: 6px; padding-right: 6px; margin-bottom: 8px;">
                <label class="exp-filter-label"><i class="fas fa-tags text-primary"></i> Expense Category</label>
                <select id="dash_category_id" class="form-control select2 exp-select" style="width: 100%;">
                    <option value="">All Categories</option>
                    @foreach($categories as $id => $category)
                        <option value="{{ $id }}">{{ $category }}</option>
                    @endforeach
                </select>
            </div>

            @if(!empty($accounts))
            <div class="col-md-2 col-sm-6 col-xs-12" style="padding-left: 6px; padding-right: 6px; margin-bottom: 8px;">
                <label class="exp-filter-label"><i class="fas fa-university text-primary"></i> Payment Account</label>
                <select id="dash_account_id" class="form-control select2 exp-select" style="width: 100%;">
                    <option value="">All Accounts</option>
                    @foreach($accounts as $id => $acc)
                        <option value="{{ $id }}">{{ $acc }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            @if(!empty($business_locations))
            <div class="col-md-2 col-sm-6 col-xs-12" style="padding-left: 6px; padding-right: 6px; margin-bottom: 8px;">
                <label class="exp-filter-label"><i class="fas fa-map-marker-alt text-primary"></i> Location</label>
                <select id="dash_location_id" class="form-control select2 exp-select" style="width: 100%;">
                    @foreach($business_locations as $id => $loc)
                        <option value="{{ $id }}">{{ $loc }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            <div class="col-md-{{ (!empty($accounts) && !empty($business_locations)) ? '2' : '3' }} col-sm-6 col-xs-12" style="padding-left: 6px; padding-right: 6px; margin-bottom: 8px;">
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <button type="button" class="btn btn-default btn-block exp-btn-reset" id="btn_reset_filters" title="Reset Filters">
                        <i class="fas fa-sync-alt"></i> Reset
                    </button>
                    <button type="button" class="btn btn-primary btn-block exp-btn-apply" id="btn_view_filtered_list" title="View filtered expenses list">
                        <i class="fas fa-external-link-alt"></i> View List
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Filter Tags Display -->
    <div id="exp_active_filter_chips" class="exp-chips-wrapper" style="display: none;"></div>

    <!-- ROW 1: 4 Top KPI Cards -->
    <div class="row exp-kpi-row">
        <!-- Card 1: Total Expenses -->
        <div class="col-md-3 col-sm-6 col-xs-12">
            <div class="exp-kpi-card" id="kpi_total_card" title="Click to view all expenses list">
                <div class="exp-kpi-icon-box bg-blue-soft">
                    <i class="fas fa-wallet text-blue"></i>
                </div>
                <div class="exp-kpi-info">
                    <span class="exp-kpi-label">Total Expenses</span>
                    <h3 class="exp-kpi-value" id="kpi_total_val">₹ 0</h3>
                    <div class="exp-kpi-subtext">
                        <span class="exp-badge exp-badge-success" id="kpi_total_pct_badge">
                            <i class="fas fa-arrow-up"></i> <span id="kpi_total_pct">0%</span>
                        </span>
                        <span class="exp-muted-text">vs last month</span>
                    </div>
                </div>
                <div class="exp-kpi-hover-hint"><i class="fas fa-chevron-right"></i></div>
            </div>
        </div>

        <!-- Card 2: This Month Expenses -->
        <div class="col-md-3 col-sm-6 col-xs-12">
            <div class="exp-kpi-card" id="kpi_month_card" title="Click to view this month's expenses list">
                <div class="exp-kpi-icon-box bg-green-soft">
                    <i class="fas fa-calendar-alt text-green"></i>
                </div>
                <div class="exp-kpi-info">
                    <span class="exp-kpi-label">This Month Expenses</span>
                    <h3 class="exp-kpi-value" id="kpi_month_val">₹ 0</h3>
                    <div class="exp-kpi-subtext">
                        <span class="exp-badge exp-badge-success" id="kpi_month_pct_badge">
                            <i class="fas fa-arrow-up"></i> <span id="kpi_month_pct">0%</span>
                        </span>
                        <span class="exp-muted-text">vs last month</span>
                    </div>
                </div>
                <div class="exp-kpi-hover-hint"><i class="fas fa-chevron-right"></i></div>
            </div>
        </div>

        <!-- Card 3: Pending Approvals -->
        <div class="col-md-3 col-sm-6 col-xs-12">
            <div class="exp-kpi-card" id="kpi_pending_card" title="Click to view pending requested expenses list">
                <div class="exp-kpi-icon-box bg-orange-soft">
                    <i class="fas fa-clock text-orange"></i>
                </div>
                <div class="exp-kpi-info">
                    <span class="exp-kpi-label">Pending Approvals</span>
                    <h3 class="exp-kpi-value" id="kpi_pending_val">₹ 0</h3>
                    <div class="exp-kpi-subtext">
                        <span class="exp-sub-count text-orange-dark" id="kpi_pending_count_val">0 requests</span>
                    </div>
                </div>
                <div class="exp-kpi-hover-hint"><i class="fas fa-chevron-right"></i></div>
            </div>
        </div>

        <!-- Card 4: Unpaid Expenses -->
        <div class="col-md-3 col-sm-6 col-xs-12">
            <div class="exp-kpi-card" id="kpi_unpaid_card" title="Click to view unpaid / due expenses list">
                <div class="exp-kpi-icon-box bg-red-soft">
                    <i class="fas fa-file-invoice-dollar text-red"></i>
                </div>
                <div class="exp-kpi-info">
                    <span class="exp-kpi-label">Unpaid Expenses</span>
                    <h3 class="exp-kpi-value" id="kpi_unpaid_val">₹ 0</h3>
                    <div class="exp-kpi-subtext">
                        <span class="exp-sub-count text-red-dark" id="kpi_unpaid_count_val">0 bills</span>
                    </div>
                </div>
                <div class="exp-kpi-hover-hint"><i class="fas fa-chevron-right"></i></div>
            </div>
        </div>
    </div>

    <!-- ROW 2: 3 Analytics Visualizations -->
    <div class="row exp-charts-row">
        <!-- Monthly Expense Trend -->
        <div class="col-md-5 col-sm-12">
            <div class="exp-chart-card">
                <div class="exp-chart-header">
                    <h4 class="exp-chart-title">Monthly Expense Trend</h4>
                    <div class="exp-chart-tools">
                        <select id="trend_year_select" class="form-control input-sm exp-year-select">
                            <option value="{{ date('Y') }}">{{ date('Y') }}</option>
                        </select>
                    </div>
                </div>
                <div class="exp-chart-body" style="position: relative; height: 260px;">
                    <canvas id="monthlyTrendChart"></canvas>
                </div>
                <div class="exp-chart-footer-note">
                    <i class="fas fa-info-circle"></i> Click on any month point to view that month's expense list
                </div>
            </div>
        </div>

        <!-- Expense by Category (Replacing Expense by Module) -->
        <div class="col-md-4 col-sm-12">
            <div class="exp-chart-card">
                <div class="exp-chart-header">
                    <h4 class="exp-chart-title">Expense by Category</h4>
                </div>
                <div class="exp-chart-body exp-donut-container" style="height: 260px;">
                    <div class="exp-donut-wrapper">
                        <canvas id="expenseCategoryChart"></canvas>
                        <div class="exp-donut-center" id="catDonutCenter">
                            <div class="exp-donut-center-val" id="catTotalCenter">₹ 0</div>
                            <div class="exp-donut-center-lbl">Total Expenses</div>
                        </div>
                    </div>
                    <div class="exp-donut-legend" id="catCustomLegend"></div>
                </div>
                <div class="exp-chart-footer-note">
                    <i class="fas fa-info-circle"></i> Click any category slice or legend to view its expenses in list
                </div>
            </div>
        </div>

        <!-- Payment Status -->
        <div class="col-md-3 col-sm-12">
            <div class="exp-chart-card">
                <div class="exp-chart-header">
                    <h4 class="exp-chart-title">Payment Status</h4>
                </div>
                <div class="exp-chart-body exp-donut-container" style="height: 260px;">
                    <div class="exp-donut-wrapper">
                        <canvas id="paymentStatusChart"></canvas>
                        <div class="exp-donut-center" id="paymentStatusCenter">
                            <div class="exp-donut-center-val" id="paidPctCenter">0%</div>
                            <div class="exp-donut-center-lbl">Paid</div>
                        </div>
                    </div>
                    <div class="exp-status-legend" id="paymentCustomLegend">
                        <div class="exp-status-legend-item" data-status="paid" title="Click to view Paid expenses in list">
                            <span class="exp-legend-dot" style="background-color: #10B981;"></span>
                            <div class="exp-status-info">
                                <span class="exp-status-name">Paid <span id="leg_paid_pct" class="text-muted">0%</span></span>
                                <span class="exp-status-val" id="leg_paid_amt">₹ 0</span>
                            </div>
                        </div>
                        <div class="exp-status-legend-item" data-status="due" title="Click to view Due expenses in list">
                            <span class="exp-legend-dot" style="background-color: #F59E0B;"></span>
                            <div class="exp-status-info">
                                <span class="exp-status-name">Pending <span id="leg_due_pct" class="text-muted">0%</span></span>
                                <span class="exp-status-val" id="leg_due_amt">₹ 0</span>
                            </div>
                        </div>
                        <div class="exp-status-legend-item" data-status="partial" title="Click to view Overdue/Partial expenses in list">
                            <span class="exp-legend-dot" style="background-color: #EF4444;"></span>
                            <div class="exp-status-info">
                                <span class="exp-status-name">Overdue <span id="leg_partial_pct" class="text-muted">0%</span></span>
                                <span class="exp-status-val" id="leg_partial_amt">₹ 0</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="exp-chart-footer-note">
                    <i class="fas fa-info-circle"></i> Click any status to view filtered list
                </div>
            </div>
        </div>
    </div>

    <!-- ROW 3: Expense Categories Grid Cards -->
    <div class="exp-categories-section">
        <div class="exp-section-header">
            <h4 class="exp-section-title">Expense Categories</h4>
            <a href="javascript:void(0)" class="exp-section-link" id="btn_view_all_cats_list">
                View All Categories in List <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        
        <div class="exp-categories-grid" id="expenseCategoriesGrid">
            <!-- Dynamically populated category cards -->
            <div class="text-center text-muted" style="grid-column: 1/-1; padding: 30px;">
                <i class="fas fa-spinner fa-spin fa-2x"></i><br><br>Loading categories...
            </div>
        </div>
    </div>

    <!-- ROW 4: Recent Expenses & Expense Approvals Tables -->
    <div class="row exp-tables-row">
        <!-- Recent Expenses -->
        <div class="col-md-6 col-sm-12">
            <div class="exp-table-card">
                <div class="exp-table-header">
                    <h4 class="exp-table-title">Recent Expenses</h4>
                    <a href="{{ action([\App\Http\Controllers\ExpenseController::class, 'index']) }}" class="exp-table-link">
                        View All <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                <div class="exp-table-responsive">
                    <table class="table exp-clean-table" id="dash_recent_table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Category</th>
                                <th>Description</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="dash_recent_tbody">
                            <tr><td colspan="5" class="text-center text-muted">No recent expenses found</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Expense Approvals -->
        <div class="col-md-6 col-sm-12">
            <div class="exp-table-card">
                <div class="exp-table-header">
                    <h4 class="exp-table-title">Expense Approvals</h4>
                    <a href="{{ action([\App\Http\Controllers\ExpenseController::class, 'index']) }}?expense_status=requested" class="exp-table-link">
                        View All <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                <div class="exp-table-responsive">
                    <table class="table exp-clean-table" id="dash_approvals_table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Requested By</th>
                                <th>Category</th>
                                <th>Amount</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="dash_approvals_tbody">
                            <tr><td colspan="5" class="text-center text-muted">No pending approvals</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
/* Modern Expense Dashboard Page Styles - Matching Screenshot 1 High Fidelity */
.exp-filters-card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 14px;
    padding: 14px 18px 8px 18px;
    margin-bottom: 18px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
}

.exp-filter-label {
    font-size: 12px;
    font-weight: 600;
    color: #475569;
    margin-bottom: 5px;
    display: block;
}

.exp-input, .exp-select {
    border-radius: 8px !important;
    border: 1px solid #CBD5E1 !important;
    height: 38px !important;
    font-size: 13px !important;
}

.exp-addon {
    background: #FFFFFF !important;
    border-color: #CBD5E1 !important;
    border-radius: 0 8px 8px 0 !important;
}

.exp-btn-reset {
    border-radius: 8px !important;
    font-weight: 600 !important;
    height: 30px !important;
    border-color: #CBD5E1 !important;
    font-size: 11px !important;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    padding: 4px 10px !important;
    margin: 0 !important;
}

.exp-btn-apply {
    border-radius: 8px !important;
    font-weight: 600 !important;
    height: 30px !important;
    font-size: 11px !important;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    padding: 4px 10px !important;
    margin: 0 !important;
    box-shadow: 0 1px 3px rgba(37, 99, 235, 0.2);
}

.exp-chips-wrapper {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    align-items: center;
    margin-bottom: 15px;
}

.exp-chip {
    background: #EFF6FF;
    color: #1D4ED8;
    border: 1px solid #BFDBFE;
    font-size: 12px;
    font-weight: 600;
    border-radius: 20px;
    padding: 3px 12px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.exp-chip-close {
    cursor: pointer;
    font-size: 13px;
    font-weight: 700;
    color: #2563EB;
}

/* KPI Cards */
.exp-kpi-row {
    margin-bottom: 20px;
}

.exp-kpi-card {
    background: #FFFFFF;
    border-radius: 16px;
    border: 1px solid #E2E8F0;
    padding: 18px 20px;
    display: flex;
    align-items: center;
    gap: 16px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    cursor: pointer;
    margin-bottom: 15px;
    position: relative;
    overflow: hidden;
}

.exp-kpi-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 22px -5px rgba(0, 0, 0, 0.09);
    border-color: #CBD5E1;
}

.exp-kpi-hover-hint {
    position: absolute;
    right: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #94A3B8;
    font-size: 12px;
    opacity: 0;
    transition: opacity 0.2s ease, transform 0.2s ease;
}

.exp-kpi-card:hover .exp-kpi-hover-hint {
    opacity: 1;
    transform: translateY(-50%) translateX(2px);
}

.exp-kpi-icon-box {
    width: 52px;
    height: 52px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    flex-shrink: 0;
}

.bg-blue-soft { background: #EBF3FE; }
.text-blue { color: #2563EB; }

.bg-green-soft { background: #E8F8F0; }
.text-green { color: #10B981; }

.bg-orange-soft { background: #FEF3E6; }
.text-orange { color: #F59E0B; }
.text-orange-dark { color: #D97706; }

.bg-red-soft { background: #FDE8E8; }
.text-red { color: #EF4444; }
.text-red-dark { color: #DC2626; }

.exp-kpi-info {
    flex-grow: 1;
    min-width: 0;
}

.exp-kpi-label {
    display: block;
    font-size: 13px;
    font-weight: 500;
    color: #64748B;
    margin-bottom: 3px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.exp-kpi-value {
    margin: 0 0 4px 0;
    font-size: 22px;
    font-weight: 700;
    color: #0F172A;
    letter-spacing: -0.5px;
}

.exp-kpi-subtext {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
}

.exp-badge {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    font-size: 11px;
    font-weight: 700;
    border-radius: 12px;
    padding: 2px 7px;
}

.exp-badge-success {
    background: #E8F8F0;
    color: #10B981;
}

.exp-badge-danger {
    background: #FDE8E8;
    color: #EF4444;
}

.exp-muted-text {
    color: #94A3B8;
    font-size: 11px;
}

.exp-sub-count {
    font-weight: 600;
    font-size: 12px;
}

/* Chart Cards */
.exp-charts-row {
    margin-bottom: 24px;
}

.exp-chart-card {
    background: #FFFFFF;
    border-radius: 16px;
    border: 1px solid #E2E8F0;
    padding: 20px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
    margin-bottom: 15px;
    height: calc(100% - 15px);
    display: flex;
    flex-direction: column;
}

.exp-chart-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 14px;
}

.exp-chart-title {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #1E293B;
}

.exp-year-select {
    width: 85px !important;
    height: 30px !important;
    border-radius: 8px !important;
    font-weight: 600 !important;
    font-size: 12px !important;
    border: 1px solid #CBD5E1 !important;
    padding: 4px 8px !important;
}

.exp-chart-footer-note {
    margin-top: 10px;
    font-size: 11px;
    color: #94A3B8;
    border-top: 1px solid #F1F5F9;
    padding-top: 8px;
}

/* Donut layouts */
.exp-donut-container {
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: relative;
    gap: 12px;
    flex-grow: 1;
}

.exp-donut-wrapper {
    position: relative;
    width: 50%;
    height: 220px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.exp-donut-center {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    text-align: center;
    pointer-events: none;
}

.exp-donut-center-val {
    font-size: 18px;
    font-weight: 800;
    color: #0F172A;
    line-height: 1.1;
}

.exp-donut-center-lbl {
    font-size: 11px;
    color: #64748B;
    margin-top: 2px;
}

.exp-donut-legend {
    width: 50%;
    max-height: 230px;
    overflow-y: auto;
    padding-right: 4px;
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.exp-cat-legend-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 12px;
    cursor: pointer;
    padding: 4px 6px;
    border-radius: 6px;
    transition: background 0.15s ease;
}

.exp-cat-legend-item:hover {
    background: #F1F5F9;
    color: #2563EB;
}

.exp-cat-legend-left {
    display: flex;
    align-items: center;
    gap: 8px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 70%;
}

.exp-legend-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    display: inline-block;
    flex-shrink: 0;
}

.exp-status-legend {
    width: 50%;
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.exp-status-legend-item {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    padding: 6px 8px;
    border-radius: 8px;
    transition: background 0.15s ease;
}

.exp-status-legend-item:hover {
    background: #F8FAFC;
    transform: translateX(3px);
}

.exp-status-info {
    display: flex;
    flex-direction: column;
}

.exp-status-name {
    font-size: 12px;
    font-weight: 600;
    color: #334155;
}

.exp-status-val {
    font-size: 13px;
    font-weight: 700;
    color: #0F172A;
}

/* Category Grid Section */
.exp-categories-section {
    background: #FFFFFF;
    border-radius: 16px;
    border: 1px solid #E2E8F0;
    padding: 20px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
    margin-bottom: 24px;
}

.exp-section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
}

.exp-section-title {
    margin: 0;
    font-size: 17px;
    font-weight: 700;
    color: #1E293B;
}

.exp-section-link {
    font-size: 13px;
    font-weight: 600;
    color: #2563EB;
    text-decoration: none !important;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.exp-section-link:hover {
    color: #1D4ED8;
}

.exp-categories-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(215px, 1fr));
    gap: 14px;
}

.exp-category-card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    padding: 12px 14px;
    display: flex;
    align-items: center;
    gap: 12px;
    cursor: pointer;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    user-select: none;
    position: relative;
}

.exp-category-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 14px -3px rgba(0, 0, 0, 0.08);
    border-color: #CBD5E1;
}

.exp-cat-icon {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
}

.exp-cat-info {
    flex-grow: 1;
    min-width: 0;
}

.exp-cat-title {
    font-size: 13px;
    font-weight: 700;
    color: #1E293B;
    margin: 0 0 2px 0;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.exp-cat-subtext {
    font-size: 11px;
    color: #64748B;
    margin: 0 0 3px 0;
}

.exp-cat-amount {
    font-size: 14px;
    font-weight: 700;
    color: #0F172A;
    margin: 0;
}

/* Tables row */
.exp-tables-row {
    margin-bottom: 20px;
}

.exp-table-card {
    background: #FFFFFF;
    border-radius: 16px;
    border: 1px solid #E2E8F0;
    padding: 20px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
    margin-bottom: 15px;
    height: calc(100% - 15px);
}

.exp-table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 14px;
}

.exp-table-title {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #1E293B;
}

.exp-table-link {
    font-size: 13px;
    font-weight: 600;
    color: #2563EB;
    text-decoration: none !important;
}

.exp-table-responsive {
    overflow-x: auto;
}

.exp-clean-table {
    margin-bottom: 0 !important;
    font-size: 13px;
}

.exp-clean-table thead th {
    background: #F8FAFC !important;
    color: #64748B !important;
    font-weight: 600 !important;
    border-bottom: 1px solid #E2E8F0 !important;
    padding: 10px 12px !important;
    font-size: 12px;
}

.exp-clean-table tbody td {
    padding: 11px 12px !important;
    border-top: 1px solid #F1F5F9 !important;
    vertical-align: middle !important;
    color: #334155;
}

.exp-clean-table tbody tr.clickable-row {
    cursor: pointer;
    transition: background 0.15s ease;
}

.exp-clean-table tbody tr.clickable-row:hover {
    background: #F8FAFC;
}

.exp-pill-badge {
    padding: 3px 9px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 700;
    text-transform: capitalize;
    display: inline-block;
}

.pill-paid {
    background: #E8F8F0;
    color: #10B981;
}

.pill-due, .pill-pending {
    background: #FEF3C7;
    color: #D97706;
}

.pill-overdue, .pill-partial {
    background: #FDE8E8;
    color: #EF4444;
}

.btn-exp-action {
    padding: 3px 10px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
}

.btn-exp-approve {
    background: #10B981 !important;
    border-color: #10B981 !important;
    color: #FFFFFF !important;
}

.btn-exp-approve:hover {
    background: #059669 !important;
    border-color: #059669 !important;
}

.btn-exp-reject {
    background: #FFFFFF !important;
    border: 1px solid #FECACA !important;
    color: #EF4444 !important;
}

.btn-exp-reject:hover {
    background: #FEE2E2 !important;
}

/* Custom scrollbars */
.exp-donut-legend::-webkit-scrollbar {
    width: 4px;
}
.exp-donut-legend::-webkit-scrollbar-thumb {
    background: #CBD5E1;
    border-radius: 4px;
}
/* Dark Theme Overrides */
html.akalp-dark .exp-filters-card,
html.akalp-dark .exp-kpi-card,
html.akalp-dark .exp-chart-card {
    background: #111827 !important;
    border-color: #1F2937 !important;
    color: #F8FAFC !important;
}

html.akalp-dark .exp-filter-label,
html.akalp-dark .exp-kpi-label {
    color: #CBD5E1 !important;
}

html.akalp-dark .exp-kpi-value,
html.akalp-dark .exp-chart-card h3,
html.akalp-dark .exp-chart-card h4,
html.akalp-dark .exp-chart-card .exp-chart-title,
html.akalp-dark .exp-chart-card .exp-legend-name,
html.akalp-dark .exp-chart-card .exp-legend-pct,
html.akalp-dark .exp-chart-card .exp-donut-center-val {
    color: #F8FAFC !important;
}

html.akalp-dark .exp-addon {
    background: #1F2937 !important;
    border-color: #374151 !important;
    color: #E2E8F0 !important;
}
</style>

@endsection

@section('javascript')
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>

<script>
$(document).ready(function() {
    let monthlyTrendChartInstance = null;
    let expenseCategoryChartInstance = null;
    let paymentStatusChartInstance = null;
    let dashboardCurrencySymbol = '₹';

    const EXPENSES_LIST_URL = "{{ action([\App\Http\Controllers\ExpenseController::class, 'index']) }}";

    // Format numbers
    function formatIndianCurrency(num) {
        if (num === null || num === undefined || isNaN(num)) return dashboardCurrencySymbol + ' 0';
        num = Math.round(Number(num));
        let numStr = Math.abs(num).toString();
        let lastThree = numStr.substring(numStr.length - 3);
        let otherNumbers = numStr.substring(0, numStr.length - 3);
        if (otherNumbers !== '') {
            lastThree = ',' + lastThree;
        }
        let res = otherNumbers.replace(/\B(?=(\d{2})+(?!\d))/g, ",") + lastThree;
        return (num < 0 ? '-' : '') + dashboardCurrencySymbol + ' ' + res;
    }

    function formatCompactCurrency(num) {
        if (num === null || num === undefined || isNaN(num)) return dashboardCurrencySymbol + ' 0';
        num = Number(num);
        if (Math.abs(num) >= 10000000) {
            return dashboardCurrencySymbol + ' ' + (num / 10000000).toFixed(2) + 'Cr';
        } else if (Math.abs(num) >= 100000) {
            return dashboardCurrencySymbol + ' ' + (num / 100000).toFixed(2) + 'L';
        } else if (Math.abs(num) >= 1000) {
            return dashboardCurrencySymbol + ' ' + (num / 1000).toFixed(1) + 'K';
        }
        return formatIndianCurrency(num);
    }

    // Helper: Build query parameters and redirect to List page
    function redirectToListPage(additionalParams) {
        let params = {};

        let rangeText = $('#dash_date_range').val();
        let skipDate = false;

        if (additionalParams && additionalParams.skip_date) {
            skipDate = true;
            delete additionalParams.skip_date;
        }

        // Only include date filters if not All Time and not skipDate
        if (!skipDate && rangeText !== 'All Time' && $('#dash_date_range').data('daterangepicker')) {
            let start = $('#dash_date_range').data('daterangepicker').startDate.format('YYYY-MM-DD');
            let end = $('#dash_date_range').data('daterangepicker').endDate.format('YYYY-MM-DD');
            params.start_date = start;
            params.end_date = end;
        } else if (rangeText === 'All Time' || skipDate) {
            // Signal list page to show all records without date restrictions
            params.all_time = 1;
        }

        let catId = $('#dash_category_id').val();
        if (catId) params.expense_category_id = catId;

        let accId = $('#dash_account_id').val();
        if (accId) params.payment_account_id = accId;

        let locId = $('#dash_location_id').val();
        if (locId) params.location_id = locId;

        // Merge overrides
        if (additionalParams) {
            $.extend(params, additionalParams);
        }

        let qs = $.param(params);
        let url = EXPENSES_LIST_URL + (qs ? ('?' + qs) : '');
        window.location.href = url;
    }

    // Build custom ranges for dashboard date range picker
    let dashRanges = {};
    if (typeof ranges !== 'undefined') {
        dashRanges = $.extend({}, ranges);
    }
    dashRanges['All Time'] = [moment('2024-01-01'), moment().add(1, 'year').endOf('year')];

    // Default Date Range: This Month
    let defaultStartDate = moment().startOf('month');
    let defaultEndDate = moment().endOf('month');

    // Initialize Date Range Picker
    $('#dash_date_range').daterangepicker(
        {
            ranges: dashRanges,
            startDate: typeof financial_year !== 'undefined' ? financial_year.start : moment().startOf('year'),
            endDate: typeof financial_year !== 'undefined' ? financial_year.end : moment().endOf('year'),
            startDate: defaultStartDate,
            endDate: defaultEndDate,
            autoUpdateInput: false,
            locale: {
                cancelLabel: typeof LANG !== 'undefined' && LANG.clear ? LANG.clear : 'Clear',
                applyLabel: typeof LANG !== 'undefined' && LANG.apply ? LANG.apply : 'Apply',
                customRangeLabel: typeof LANG !== 'undefined' && LANG.custom_range ? LANG.custom_range : 'Custom Range',
                format: typeof moment_date_format !== 'undefined' ? moment_date_format : 'DD-MM-YYYY',
                toLabel: '~'
            }
        },
        function(start, end, label) {
            if (label === 'All Time') {
                $('#dash_date_range').val('All Time');
            } else {
                let formatted = start.format(typeof moment_date_format !== 'undefined' ? moment_date_format : 'DD-MM-YYYY') + 
                    ' ~ ' + end.format(typeof moment_date_format !== 'undefined' ? moment_date_format : 'DD-MM-YYYY');
                $('#dash_date_range').val(formatted);
            }
            loadDashboardData();
        }
    );

    // Initial date range value: All Time so all categories show their full amounts by default
    $('#dash_date_range').val('All Time');
    // Initial date range value: This Month
    let initFormatted = defaultStartDate.format(typeof moment_date_format !== 'undefined' ? moment_date_format : 'DD-MM-YYYY') + 
        ' ~ ' + defaultEndDate.format(typeof moment_date_format !== 'undefined' ? moment_date_format : 'DD-MM-YYYY');
    $('#dash_date_range').val(initFormatted);

    // Filter change listeners
    $('#dash_category_id, #dash_account_id, #dash_location_id, #trend_year_select').on('change', function() {
        loadDashboardData();
    });

    // Reset button
    $('#btn_reset_filters').on('click', function() {
        $('#dash_category_id').val('').trigger('change.select2');
        if ($('#dash_account_id').length) $('#dash_account_id').val('').trigger('change.select2');
        if ($('#dash_location_id').length) $('#dash_location_id').val('').trigger('change.select2');

        $('#dash_date_range').val('All Time');
        if ($('#dash_date_range').data('daterangepicker')) {
            $('#dash_date_range').data('daterangepicker').setStartDate(defaultStartDate);
            $('#dash_date_range').data('daterangepicker').setEndDate(defaultEndDate);
        }
        $('#dash_date_range').val(initFormatted);

        loadDashboardData();
    });

    // Apply to List Button
    $('#btn_view_filtered_list').on('click', function() {
        redirectToListPage();
    });

    // KPI Cards Click Handlers -> Redirect to List with exact filter!
    $('#kpi_total_card').on('click', function() {
        redirectToListPage();
    });

    $('#kpi_month_card').on('click', function() {
        let start = moment().startOf('month').format('YYYY-MM-DD');
        let end = moment().endOf('month').format('YYYY-MM-DD');
        redirectToListPage({ start_date: start, end_date: end });
    });

    $('#kpi_pending_card').on('click', function() {
        redirectToListPage({ expense_status: 'requested' });
    });

    $('#kpi_unpaid_card').on('click', function() {
        redirectToListPage({ payment_status: 'due' });
    });

    // View All categories in list
    $('#btn_view_all_cats_list').on('click', function() {
        redirectToListPage({ expense_category_id: '' });
    });

    // Category Card in Grid Click -> Redirect to List with that category
    $(document).on('click', '.exp-category-card', function() {
        let catId = $(this).data('category-id');
        let periodAmt = parseFloat($(this).data('period-amount')) || 0;
        let allTimeAmt = parseFloat($(this).data('all-time-amount')) || 0;

        // If category has 0 in currently selected range but has expenses in other years, show all
        if (periodAmt === 0 && allTimeAmt > 0) {
            redirectToListPage({ expense_category_id: catId, skip_date: true });
        } else {
            redirectToListPage({ expense_category_id: catId });
        }
    });

    // Category Legend item click -> Redirect to List with category
    $(document).on('click', '.exp-cat-legend-item', function() {
        let catId = $(this).data('category-id');
        if (catId) {
            redirectToListPage({ expense_category_id: catId });
        }
    });

    // Payment Status Legend item click -> Redirect to List with payment status
    $(document).on('click', '.exp-status-legend-item', function() {
        let status = $(this).data('status');
        redirectToListPage({ payment_status: status });
    });

    // Click on Recent Expense row -> Redirect to List
    $(document).on('click', '.clickable-row', function() {
        redirectToListPage();
    });

    // Approve / Reject AJAX
    $(document).on('click', '.btn-approve-exp', function(e) {
        e.stopPropagation();
        let expId = $(this).data('id');
        let $btn = $(this);
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

        $.ajax({
            url: '/expenses/update-status/' + expId,
            type: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                status: 'approved'
            },
            success: function(res) {
                if (res.success) {
                    if (typeof toastr !== 'undefined') toastr.success(res.msg || 'Expense approved!');
                    loadDashboardData();
                } else {
                    if (typeof toastr !== 'undefined') toastr.error(res.msg || 'Failed');
                    $btn.prop('disabled', false).text('Approve');
                }
            },
            error: function() {
                if (typeof toastr !== 'undefined') toastr.error('An error occurred');
                $btn.prop('disabled', false).text('Approve');
            }
        });
    });

    $(document).on('click', '.btn-reject-exp', function(e) {
        e.stopPropagation();
        let expId = $(this).data('id');
        let $btn = $(this);

        let doReject = function() {
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');
            $.ajax({
                url: '/expenses/update-status/' + expId,
                type: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    status: 'rejected'
                },
                success: function(res) {
                    if (res.success) {
                        if (typeof toastr !== 'undefined') toastr.info(res.msg || 'Expense rejected');
                        loadDashboardData();
                    } else {
                        if (typeof toastr !== 'undefined') toastr.error(res.msg || 'Failed');
                        $btn.prop('disabled', false).text('Reject');
                    }
                },
                error: function() {
                    if (typeof toastr !== 'undefined') toastr.error('An error occurred');
                    $btn.prop('disabled', false).text('Reject');
                }
            });
        };

        if (typeof swal !== 'undefined') {
            swal({
                title: 'Reject this expense?',
                text: 'Are you sure you want to reject this expense request?',
                icon: 'warning',
                buttons: true,
                dangerMode: true,
            }).then(function(willReject) {
                if (willReject) doReject();
            });
        } else {
            if (confirm('Reject this expense request?')) doReject();
        }
    });

    // Main API loader
    function loadDashboardData() {
        let params = {
            expense_category_id: $('#dash_category_id').val(),
            payment_account_id: $('#dash_account_id').val(),
            location_id: $('#dash_location_id').val(),
            year: $('#trend_year_select').val() || new Date().getFullYear()
        };

        let rangeText = $('#dash_date_range').val();
        if (rangeText !== 'All Time' && $('#dash_date_range').data('daterangepicker')) {
            params.start_date = $('#dash_date_range').data('daterangepicker').startDate.format('YYYY-MM-DD');
            params.end_date = $('#dash_date_range').data('daterangepicker').endDate.format('YYYY-MM-DD');
        }

        updateFilterChips();

        $.ajax({
            url: '/expenses/dashboard-data',
            type: 'GET',
            data: params,
            dataType: 'json',
            success: function(response) {
                if (!response.success) return;

                if (response.currency_symbol) {
                    dashboardCurrencySymbol = response.currency_symbol;
                }

                renderKpis(response.kpis);
                renderYearOptions(response.years, response.selected_year);
                renderTrendChart(response.monthly_trend);
                renderCategoryChart(response.categories_distribution, response.categories_total);
                renderPaymentStatusChart(response.payment_status_distribution);
                renderCategoriesGrid(response.categories_grid);
                renderRecentExpenses(response.recent_expenses);
                renderPendingExpenses(response.pending_expenses);
            },
            error: function(err) {
                console.error("Dashboard error", err);
            }
        });
    }

    // Filter Chips
    function updateFilterChips() {
        let chips = '';
        let catText = $('#dash_category_id option:selected').text();
        let catVal = $('#dash_category_id').val();
        if (catVal && catText !== 'All Categories') {
            chips += `<span class="exp-chip">Category: ${catText} <span class="exp-chip-close" data-chip="cat">&times;</span></span>`;
        }

        let accText = $('#dash_account_id option:selected').text();
        let accVal = $('#dash_account_id').val();
        if (accVal && accText !== 'All Accounts') {
            chips += `<span class="exp-chip">Account: ${accText} <span class="exp-chip-close" data-chip="acc">&times;</span></span>`;
        }

        if (chips) {
            $('#exp_active_filter_chips').html(chips).show();
        } else {
            $('#exp_active_filter_chips').html('').hide();
        }
    }

    $(document).on('click', '.exp-chip-close', function() {
        let type = $(this).data('chip');
        if (type === 'cat') {
            $('#dash_category_id').val('').trigger('change.select2');
        } else if (type === 'acc') {
            $('#dash_account_id').val('').trigger('change.select2');
        }
        loadDashboardData();
    });

    // 1. KPIs
    function renderKpis(kpis) {
        if (!kpis) return;
        $('#kpi_total_val').text(formatIndianCurrency(kpis.total_expenses));
        $('#kpi_month_val').text(formatIndianCurrency(kpis.this_month_expenses));
        $('#kpi_pending_val').text(formatIndianCurrency(kpis.pending_approvals_amount));
        $('#kpi_unpaid_val').text(formatIndianCurrency(kpis.unpaid_expenses_amount));

        $('#kpi_pending_count_val').text(kpis.pending_approvals_count + ' requests');
        $('#kpi_unpaid_count_val').text(kpis.unpaid_bills_count + ' bills');

        let totalPct = Number(kpis.total_expenses_pct) || 0;
        if (totalPct >= 0) {
            $('#kpi_total_pct_badge').removeClass('exp-badge-danger').addClass('exp-badge-success')
                .html(`<i class="fas fa-arrow-up"></i> ${totalPct}%`);
        } else {
            $('#kpi_total_pct_badge').removeClass('exp-badge-success').addClass('exp-badge-danger')
                .html(`<i class="fas fa-arrow-down"></i> ${Math.abs(totalPct)}%`);
        }

        let monthPct = Number(kpis.this_month_pct) || 0;
        if (monthPct >= 0) {
            $('#kpi_month_pct_badge').removeClass('exp-badge-danger').addClass('exp-badge-success')
                .html(`<i class="fas fa-arrow-up"></i> ${monthPct}%`);
        } else {
            $('#kpi_month_pct_badge').removeClass('exp-badge-success').addClass('exp-badge-danger')
                .html(`<i class="fas fa-arrow-down"></i> ${Math.abs(monthPct)}%`);
        }
    }

    // 2. Year Dropdown
    function renderYearOptions(years, selectedYear) {
        if (!years || !years.length) return;
        let currentVal = $('#trend_year_select').val();
        let html = '';
        years.forEach(function(yr) {
            html += `<option value="${yr}" ${yr == selectedYear ? 'selected' : ''}>${yr}</option>`;
        });
        $('#trend_year_select').html(html);
        if (currentVal && years.includes(Number(currentVal))) {
            $('#trend_year_select').val(currentVal);
        }
    }

    // 3. Monthly Trend Line Chart
    function renderTrendChart(trendData) {
        let canvas = document.getElementById('monthlyTrendChart');
        if (!canvas) return;
        let ctx = canvas.getContext('2d');

        let labels = [];
        let dataPoints = [];
        trendData.forEach(function(item) {
            labels.push(item.label);
            dataPoints.push(item.amount);
        });

        let gradient = ctx.createLinearGradient(0, 0, 0, 240);
        gradient.addColorStop(0, 'rgba(37, 99, 235, 0.22)');
        gradient.addColorStop(1, 'rgba(37, 99, 235, 0.00)');

        if (monthlyTrendChartInstance) {
            monthlyTrendChartInstance.destroy();
        }

        monthlyTrendChartInstance = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Expenses',
                    data: dataPoints,
                    borderColor: '#2563EB',
                    borderWidth: 2.5,
                    backgroundColor: gradient,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#2563EB',
                    pointBorderColor: '#FFFFFF',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 7,
                    pointHoverBackgroundColor: '#1D4ED8',
                    pointHoverBorderColor: '#FFFFFF',
                    pointHoverBorderWidth: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0F172A',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: function(context) {
                                return ' ' + formatIndianCurrency(context.parsed.y);
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#64748B', font: { size: 11, weight: '500' } }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#F1F5F9' },
                        ticks: {
                            color: '#64748B',
                            font: { size: 11 },
                            callback: function(val) {
                                return formatCompactCurrency(val);
                            }
                        }
                    }
                },
                onClick: function(e, elements) {
                    if (elements.length > 0) {
                        let idx = elements[0].index;
                        let selectedYear = $('#trend_year_select').val() || new Date().getFullYear();
                        let startMonth = moment([selectedYear, idx]).startOf('month').format('YYYY-MM-DD');
                        let endMonth = moment([selectedYear, idx]).endOf('month').format('YYYY-MM-DD');
                        redirectToListPage({ start_date: startMonth, end_date: endMonth });
                    }
                }
            }
        });
    }

    // 4. Category Donut Chart
    function renderCategoryChart(categories, totalAmount) {
        let canvas = document.getElementById('expenseCategoryChart');
        if (!canvas) return;
        let ctx = canvas.getContext('2d');

        $('#catTotalCenter').text(formatCompactCurrency(totalAmount));

        let labels = [];
        let data = [];
        let bgColors = [];
        let legendHtml = '';

        if (!categories || categories.length === 0) {
            labels = ['No Expenses'];
            data = [1];
            bgColors = ['#E2E8F0'];
            legendHtml = '<div class="text-muted text-center" style="font-size: 12px; margin-top: 40px;">No expense data</div>';
        } else {
            categories.forEach(function(item) {
                labels.push(item.name);
                data.push(item.amount);
                bgColors.push(item.color);

                legendHtml += `
                    <div class="exp-cat-legend-item" data-category-id="${item.id || ''}" title="Click to view ${item.name} in list">
                        <div class="exp-cat-legend-left">
                            <span class="exp-legend-dot" style="background-color: ${item.color};"></span>
                            <span class="exp-cat-name">${item.name}</span>
                        </div>
                        <span class="exp-cat-pct text-muted">${item.percentage}%</span>
                    </div>
                `;
            });
        }

        $('#catCustomLegend').html(legendHtml);

        if (expenseCategoryChartInstance) {
            expenseCategoryChartInstance.destroy();
        }

        expenseCategoryChartInstance = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: data,
                    backgroundColor: bgColors,
                    borderWidth: 2,
                    borderColor: '#FFFFFF',
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0F172A',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: function(context) {
                                return ' ' + context.label + ': ' + formatIndianCurrency(context.parsed);
                            }
                        }
                    }
                },
                onClick: function(e, elements) {
                    if (elements.length > 0) {
                        let idx = elements[0].index;
                        if (categories && categories[idx] && categories[idx].id) {
                            redirectToListPage({ expense_category_id: categories[idx].id });
                        }
                    }
                }
            }
        });
    }

    // 5. Payment Status Donut Chart
    function renderPaymentStatusChart(statusDist) {
        let canvas = document.getElementById('paymentStatusChart');
        if (!canvas) return;
        let ctx = canvas.getContext('2d');

        let paidPct = statusDist ? statusDist.paid_percent_main : 0;
        $('#paidPctCenter').text(paidPct + '%');

        if (statusDist) {
            $('#leg_paid_pct').text(statusDist.paid.percentage + '%');
            $('#leg_paid_amt').text(formatIndianCurrency(statusDist.paid.amount));

            $('#leg_due_pct').text(statusDist.pending.percentage + '%');
            $('#leg_due_amt').text(formatIndianCurrency(statusDist.pending.amount));

            $('#leg_partial_pct').text(statusDist.overdue.percentage + '%');
            $('#leg_partial_amt').text(formatIndianCurrency(statusDist.overdue.amount));
        }

        let data = [
            statusDist ? statusDist.paid.amount : 0,
            statusDist ? statusDist.pending.amount : 0,
            statusDist ? statusDist.overdue.amount : 0
        ];

        let total = data.reduce((a, b) => a + b, 0);
        let chartData = total > 0 ? data : [1];
        let chartColors = total > 0 ? ['#10B981', '#F59E0B', '#EF4444'] : ['#E2E8F0'];

        if (paymentStatusChartInstance) {
            paymentStatusChartInstance.destroy();
        }

        paymentStatusChartInstance = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Paid', 'Pending', 'Overdue'],
                datasets: [{
                    data: chartData,
                    backgroundColor: chartColors,
                    borderWidth: 2,
                    borderColor: '#FFFFFF',
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0F172A',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: function(context) {
                                if (total === 0) return ' No transactions';
                                return ' ' + context.label + ': ' + formatIndianCurrency(context.parsed);
                            }
                        }
                    }
                },
                onClick: function(e, elements) {
                    if (elements.length > 0 && total > 0) {
                        let idx = elements[0].index;
                        let statuses = ['paid', 'due', 'partial'];
                        redirectToListPage({ payment_status: statuses[idx] });
                    }
                }
            }
        });
    }

    // 6. Categories Grid
    function renderCategoriesGrid(categories) {
        let container = $('#expenseCategoriesGrid');
        if (!categories || categories.length === 0) {
            container.html('<div class="text-muted text-center" style="grid-column: 1/-1; padding: 20px;">No categories found</div>');
            return;
        }

        let html = '';
        categories.forEach(function(cat) {
            let subText = cat.subcategories_count > 0 ? 
                (cat.subcategories_count + ' subcategories') : 'Direct Category';

            let allTimeNote = '';
            if (cat.total_amount === 0 && cat.all_time_amount > 0) {
                allTimeNote = `<div class="exp-cat-alltime" style="font-size: 11px; color: #2563EB; font-weight: 600; margin-top: 3px;" title="Past expenses exist">
                    <i class="fas fa-history"></i> All-time: ${formatIndianCurrency(cat.all_time_amount)}
                </div>`;
            }

            html += `
                <div class="exp-category-card" 
                     data-category-id="${cat.id}" 
                     data-period-amount="${cat.total_amount}"
                     data-all-time-amount="${cat.all_time_amount || 0}"
                     title="Click to view ${cat.name} expenses in list">
                    <div class="exp-cat-icon" style="background-color: ${cat.bg}; color: ${cat.color};">
                        <i class="${cat.icon}"></i>
                    </div>
                    <div class="exp-cat-info">
                        <h5 class="exp-cat-title">${cat.name}</h5>
                        <div class="exp-cat-subtext">${subText}</div>
                        <h4 class="exp-cat-amount">${formatIndianCurrency(cat.total_amount)}</h4>
                        ${allTimeNote}
                    </div>
                </div>
            `;
        });

        container.html(html);
    }

    // 7. Recent Expenses Table
    function renderRecentExpenses(expenses) {
        let tbody = $('#dash_recent_tbody');
        if (!expenses || expenses.length === 0) {
            tbody.html('<tr><td colspan="5" class="text-center text-muted">No recent expenses found</td></tr>');
            return;
        }

        let html = '';
        expenses.forEach(function(row) {
            let statusPillClass = 'pill-pending';
            if (row.status === 'paid') statusPillClass = 'pill-paid';
            else if (row.status === 'due') statusPillClass = 'pill-due';
            else if (row.status === 'partial') statusPillClass = 'pill-overdue';

            html += `
                <tr class="clickable-row" title="Click to view all expenses">
                    <td style="font-weight: 500;">${row.date}</td>
                    <td><span class="label label-default" style="border-radius: 4px; font-weight: normal;">${row.category}</span></td>
                    <td style="max-width: 140px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="${row.description}">${row.description}</td>
                    <td style="font-weight: 700; color: #0F172A;">${formatIndianCurrency(row.amount)}</td>
                    <td><span class="exp-pill-badge ${statusPillClass}">${row.status}</span></td>
                </tr>
            `;
        });
        tbody.html(html);
    }

    // 8. Expense Approvals Table
    function renderPendingExpenses(expenses) {
        let tbody = $('#dash_approvals_tbody');
        if (!expenses || expenses.length === 0) {
            tbody.html('<tr><td colspan="5" class="text-center text-muted" style="padding: 18px;">No pending approvals found</td></tr>');
            return;
        }

        let html = '';
        expenses.forEach(function(row) {
            html += `
                <tr>
                    <td style="font-weight: 500;">${row.date}</td>
                    <td><i class="far fa-user text-muted" style="margin-right: 4px;"></i> ${row.requested_by}</td>
                    <td><span class="label label-default" style="border-radius: 4px; font-weight: normal;">${row.category}</span></td>
                    <td style="font-weight: 700; color: #0F172A;">${formatIndianCurrency(row.amount)}</td>
                    <td style="text-align: right; white-space: nowrap;">
                        <button type="button" class="btn btn-xs btn-exp-action btn-exp-approve btn-approve-exp" data-id="${row.id}">
                            Approve
                        </button>
                        <button type="button" class="btn btn-xs btn-exp-action btn-exp-reject btn-reject-exp" data-id="${row.id}" style="margin-left: 4px;">
                            Reject
                        </button>
                    </td>
                </tr>
            `;
        });
        tbody.html(html);
    }

    // Initial load
    loadDashboardData();
});
</script>
@endsection
