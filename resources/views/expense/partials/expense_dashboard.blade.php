<!-- Expense Analytics & Overview Dashboard -->
<div class="expense-dashboard-wrapper" id="expenseDashboardContainer" style="margin-bottom: 25px;">
    <!-- Top Action / Quick Filter Header Bar -->
    <div class="exp-dash-header-bar">
        <div class="exp-dash-title-group">
            <h3 class="exp-dash-main-title">
                <i class="fas fa-chart-pie text-primary" style="margin-right: 8px;"></i> Expenses Dashboard
            </h3>
            <span class="exp-dash-subtitle">Overview, breakdown and pending approvals</span>
        </div>
        
        <div class="exp-dash-actions-group">
            <div id="exp_active_filter_tags" class="exp-filter-tags-container" style="display: none;"></div>

            <button type="button" class="btn btn-default btn-sm exp-btn-round" id="btn_reset_dash_filters" title="Reset all filters">
                <i class="fas fa-sync-alt"></i> Reset Filters
            </button>
            <button type="button" class="btn btn-primary btn-sm exp-btn-round" id="btn_toggle_dashboard" title="Toggle Dashboard Visibility">
                <i class="fas fa-chevron-up" id="dash_toggle_icon"></i> <span id="dash_toggle_text">Hide Dashboard</span>
            </button>
        </div>
    </div>

    <!-- Quick Inline Filter Bar (Date range, Payment account, Category) -->
    <div class="exp-quick-filters-card">
        <div class="row" style="margin-left: -5px; margin-right: -5px;">
            <div class="col-md-4 col-sm-4 col-xs-12" style="padding-left: 5px; padding-right: 5px;">
                <label class="exp-filter-label"><i class="far fa-calendar-alt text-primary"></i> Date Range</label>
                <div class="input-group" style="width: 100%;">
                    <input type="text" id="dash_expense_date_range" class="form-control exp-input" placeholder="Select date range" readonly>
                    <span class="input-group-addon exp-addon"><i class="fa fa-calendar"></i></span>
                </div>
            </div>
            <div class="col-md-4 col-sm-4 col-xs-12" style="padding-left: 5px; padding-right: 5px;">
                <label class="exp-filter-label"><i class="fas fa-tags text-primary"></i> Expense Category</label>
                <select id="dash_category_filter" class="form-control select2 exp-select" style="width: 100%;">
                    <option value="">All Categories</option>
                    @foreach($categories as $id => $category)
                        <option value="{{ $id }}">{{ $category }}</option>
                    @endforeach
                </select>
            </div>
            @if(!empty($accounts))
            <div class="col-md-4 col-sm-4 col-xs-12" style="padding-left: 5px; padding-right: 5px;">
                <label class="exp-filter-label"><i class="fas fa-university text-primary"></i> Payment Account</label>
                <select id="dash_account_filter" class="form-control select2 exp-select" style="width: 100%;">
                    <option value="">All Accounts</option>
                    @foreach($accounts as $id => $acc)
                        <option value="{{ $id }}">{{ $acc }}</option>
                    @endforeach
                </select>
            </div>
            @endif
        </div>
    </div>

    <div id="expenseDashboardBody">
        <!-- ROW 1: 4 KPI Cards -->
        <div class="row exp-kpi-row">
            <!-- Card 1: Total Expenses -->
            <div class="col-md-3 col-sm-6 col-xs-12">
                <div class="exp-kpi-card" id="kpi_card_total" data-filter="all" title="Click to view all expenses">
                    <div class="exp-kpi-icon-box bg-blue-soft">
                        <i class="fas fa-wallet text-blue"></i>
                    </div>
                    <div class="exp-kpi-info">
                        <span class="exp-kpi-label">Total Expenses</span>
                        <h3 class="exp-kpi-value" id="kpi_total_expenses">₹ 0</h3>
                        <div class="exp-kpi-subtext" id="kpi_total_pct_wrapper">
                            <span class="exp-badge exp-badge-success" id="kpi_total_pct_badge">
                                <i class="fas fa-arrow-up"></i> <span id="kpi_total_pct">0%</span>
                            </span>
                            <span class="exp-muted-text">vs last month</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 2: This Month Expenses -->
            <div class="col-md-3 col-sm-6 col-xs-12">
                <div class="exp-kpi-card" id="kpi_card_this_month" data-filter="this_month" title="Click to filter this month">
                    <div class="exp-kpi-icon-box bg-green-soft">
                        <i class="fas fa-calendar-alt text-green"></i>
                    </div>
                    <div class="exp-kpi-info">
                        <span class="exp-kpi-label">This Month Expenses</span>
                        <h3 class="exp-kpi-value" id="kpi_this_month_expenses">₹ 0</h3>
                        <div class="exp-kpi-subtext" id="kpi_month_pct_wrapper">
                            <span class="exp-badge exp-badge-success" id="kpi_month_pct_badge">
                                <i class="fas fa-arrow-up"></i> <span id="kpi_month_pct">0%</span>
                            </span>
                            <span class="exp-muted-text">vs last month</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 3: Pending Approvals -->
            <div class="col-md-3 col-sm-6 col-xs-12">
                <div class="exp-kpi-card" id="kpi_card_pending" data-filter="pending" title="Click to filter pending approvals">
                    <div class="exp-kpi-icon-box bg-orange-soft">
                        <i class="fas fa-clock text-orange"></i>
                    </div>
                    <div class="exp-kpi-info">
                        <span class="exp-kpi-label">Pending Approvals</span>
                        <h3 class="exp-kpi-value" id="kpi_pending_amount">₹ 0</h3>
                        <div class="exp-kpi-subtext">
                            <span class="exp-sub-count text-orange-dark" id="kpi_pending_count">0 requests</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 4: Unpaid Expenses -->
            <div class="col-md-3 col-sm-6 col-xs-12">
                <div class="exp-kpi-card" id="kpi_card_unpaid" data-filter="unpaid" title="Click to filter unpaid expenses">
                    <div class="exp-kpi-icon-box bg-red-soft">
                        <i class="fas fa-file-invoice-dollar text-red"></i>
                    </div>
                    <div class="exp-kpi-info">
                        <span class="exp-kpi-label">Unpaid Expenses</span>
                        <h3 class="exp-kpi-value" id="kpi_unpaid_amount">₹ 0</h3>
                        <div class="exp-kpi-subtext">
                            <span class="exp-sub-count text-red-dark" id="kpi_unpaid_count">0 bills</span>
                        </div>
                    </div>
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
                            <div class="exp-status-legend-item" data-status="paid">
                                <span class="exp-legend-dot" style="background-color: #10B981;"></span>
                                <div class="exp-status-info">
                                    <span class="exp-status-name">Paid <span id="leg_paid_pct" class="text-muted">0%</span></span>
                                    <span class="exp-status-val" id="leg_paid_amt">₹ 0</span>
                                </div>
                            </div>
                            <div class="exp-status-legend-item" data-status="due">
                                <span class="exp-legend-dot" style="background-color: #F59E0B;"></span>
                                <div class="exp-status-info">
                                    <span class="exp-status-name">Pending <span id="leg_due_pct" class="text-muted">0%</span></span>
                                    <span class="exp-status-val" id="leg_due_amt">₹ 0</span>
                                </div>
                            </div>
                            <div class="exp-status-legend-item" data-status="partial">
                                <span class="exp-legend-dot" style="background-color: #EF4444;"></span>
                                <div class="exp-status-info">
                                    <span class="exp-status-name">Overdue <span id="leg_partial_pct" class="text-muted">0%</span></span>
                                    <span class="exp-status-val" id="leg_partial_amt">₹ 0</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ROW 3: Expense Categories Grid Cards -->
        <div class="exp-categories-section">
            <div class="exp-section-header">
                <h4 class="exp-section-title">Expense Categories</h4>
                <a href="javascript:void(0)" class="exp-section-link" id="btn_view_all_categories">
                    View All Categories <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            
            <div class="exp-categories-grid" id="expenseCategoriesGrid">
                <!-- Dynamically loaded category cards -->
                <div class="exp-loading-placeholder">Loading categories...</div>
            </div>
        </div>

        <!-- ROW 4: Recent Expenses & Expense Approvals Tables -->
        <div class="row exp-tables-row">
            <!-- Recent Expenses -->
            <div class="col-md-6 col-sm-12">
                <div class="exp-table-card">
                    <div class="exp-table-header">
                        <h4 class="exp-table-title">Recent Expenses</h4>
                        <a href="#expense_table" class="exp-table-link">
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
                        <a href="javascript:void(0)" id="btn_filter_pending_approvals" class="exp-table-link">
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
    </div>
</div>

<style>
/* Modern Expense Dashboard Styles - Matching Exact Theme */
.expense-dashboard-wrapper {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    color: #1E293B;
}

/* Header bar */
.exp-dash-header-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #FFFFFF;
    padding: 14px 20px;
    border-radius: 14px;
    border: 1px solid #E2E8F0;
    box-shadow: 0 1px 3px rgba(0,0,0,0.03);
    margin-bottom: 15px;
}

.exp-dash-main-title {
    margin: 0;
    font-size: 19px;
    font-weight: 700;
    color: #0F172A;
}

.exp-dash-subtitle {
    font-size: 12px;
    color: #64748B;
    margin-top: 2px;
    display: inline-block;
}

.exp-dash-actions-group {
    display: flex;
    align-items: center;
    gap: 10px;
}

.exp-btn-round {
    border-radius: 8px !important;
    font-weight: 600 !important;
    padding: 6px 14px !important;
    font-size: 12px !important;
    transition: all 0.2s ease !important;
}

.exp-filter-tags-container {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
    align-items: center;
}

.exp-filter-pill {
    background: #EFF6FF;
    color: #1D4ED8;
    border: 1px solid #BFDBFE;
    font-size: 11px;
    font-weight: 600;
    border-radius: 20px;
    padding: 3px 10px;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.exp-filter-pill-close {
    cursor: pointer;
    font-size: 12px;
    font-weight: 700;
    color: #2563EB;
}

.exp-filter-pill-close:hover {
    color: #1E40AF;
}

/* Quick Filter Card */
.exp-quick-filters-card {
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    padding: 12px 16px;
    margin-bottom: 16px;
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
    height: 36px !important;
    font-size: 13px !important;
}

.exp-addon {
    background: #FFFFFF !important;
    border-color: #CBD5E1 !important;
    border-radius: 0 8px 8px 0 !important;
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
    box-shadow: 0 10px 20px -5px rgba(0, 0, 0, 0.08);
    border-color: #CBD5E1;
}

.exp-kpi-card.active-card {
    border-color: #2563EB !important;
    background: #F0F7FF !important;
    box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.2) !important;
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
}

.exp-chart-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px;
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

/* Donut layouts */
.exp-donut-container {
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: relative;
    gap: 12px;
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
    padding: 3px 6px;
    border-radius: 6px;
    transition: background 0.15s ease;
}

.exp-cat-legend-item:hover {
    background: #F1F5F9;
}

.exp-cat-legend-item.active-legend {
    background: #EBF3FE;
    font-weight: 700;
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
    padding: 4px 6px;
    border-radius: 8px;
    transition: background 0.15s ease;
}

.exp-status-legend-item:hover {
    background: #F8FAFC;
}

.exp-status-legend-item.active-status {
    background: #F1F5F9;
    font-weight: 700;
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
}

.exp-category-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 14px -3px rgba(0, 0, 0, 0.08);
    border-color: #CBD5E1;
}

.exp-category-card.active-cat-card {
    border-color: #2563EB !important;
    background: #EFF6FF !important;
    box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.25) !important;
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
</style>
