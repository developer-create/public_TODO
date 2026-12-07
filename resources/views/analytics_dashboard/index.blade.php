@extends('layouts.app')
@section('title', 'Sales, Purchase & Stock Analytics Dashboard')

@section('css')
<style>
    .analytics-card {
        border-radius: 8px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.06);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        margin-bottom: 20px;
        background: #fff;
        border: none;
        overflow: hidden;
        position: relative;
    }
    .analytics-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.12);
    }
    .analytics-stat-card {
        padding: 18px 20px;
        border-radius: 8px;
        color: #fff;
        position: relative;
        cursor: pointer;
        min-height: 110px;
    }
    .analytics-stat-card .inner h3 {
        font-size: 24px;
        font-weight: 700;
        margin: 0 0 5px 0;
        white-space: nowrap;
    }
    .analytics-stat-card .inner p {
        font-size: 13px;
        font-weight: 600;
        margin: 0;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        opacity: 0.9;
    }
    .analytics-stat-card .sub-text {
        font-size: 11px;
        margin-top: 6px;
        opacity: 0.85;
    }
    .analytics-stat-card .icon {
        position: absolute;
        top: 15px;
        right: 18px;
        font-size: 42px;
        opacity: 0.25;
        transition: all 0.3s linear;
    }
    .analytics-stat-card:hover .icon {
        font-size: 48px;
        opacity: 0.35;
    }
    .bg-grad-green {
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
    }
    .bg-grad-blue {
        background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
    }
    .bg-grad-purple {
        background: linear-gradient(135deg, #654ea3 0%, #eaafc8 100%);
    }
    .bg-grad-orange {
        background: linear-gradient(135deg, #ff8008 0%, #ffc837 100%);
    }
    .bg-grad-red {
        background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%);
    }
    .bg-grad-teal {
        background: linear-gradient(135deg, #0ba360 0%, #3cba92 100%);
    }
    .bg-grad-navy {
        background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
    }
    .bg-grad-gold {
        background: linear-gradient(135deg, #f7971e 0%, #ffd200 100%);
    }
    .chart-container-box {
        position: relative;
        height: 320px;
        width: 100%;
    }
    .badge-rank {
        display: inline-block;
        width: 24px;
        height: 24px;
        line-height: 24px;
        text-align: center;
        border-radius: 50%;
        font-weight: bold;
        font-size: 12px;
    }
    .rank-1 { background: #ffd700; color: #333; }
    .rank-2 { background: #c0c0c0; color: #333; }
    .rank-3 { background: #cd7f32; color: #fff; }
    .rank-default { background: #e0e0e0; color: #555; }
    .loading-overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(255,255,255,0.75);
        z-index: 50;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
    }
    .filter-btn-pill {
        margin-right: 5px;
        border-radius: 20px;
        font-size: 12px;
        padding: 4px 14px;
    }
    .table-striped > tbody > tr:nth-of-type(odd) {
        background-color: #fafbfc;
    }
    .dead-stock-alert {
        background: #fff5f5;
        border-left: 4px solid #e53e3e;
    }
</style>
@endsection

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1 style="font-weight: 700;">
        <i class="fa fa-chart-line text-primary"></i> Sales, Purchase & Stock Analytics Dashboard
        <small>Real-time performance indicators, trending items, dead stock & financial metrics</small>
    </h1>
</section>

<!-- Main content -->
<section class="content">

    <!-- Filter Card -->
    <div class="box box-solid box-primary" style="border-radius: 8px; margin-bottom: 20px;">
        <div class="box-header with-border" style="background-color: #f8fafc; color: #333;">
            <h3 class="box-title" style="font-size: 15px; font-weight: 600;">
                <i class="fa fa-filter text-primary"></i> Interactive Analytics Filters
            </h3>
            <div class="box-tools pull-right">
                <button type="button" class="btn btn-default btn-xs filter-btn-pill quick-date-btn" data-range="today">Today</button>
                <button type="button" class="btn btn-default btn-xs filter-btn-pill quick-date-btn" data-range="this_month">This Month</button>
                <button type="button" class="btn btn-default btn-xs filter-btn-pill quick-date-btn" data-range="last_30_days">Last 30 Days</button>
                <button type="button" class="btn btn-default btn-xs filter-btn-pill quick-date-btn" data-range="this_year">This FY</button>
                <button type="button" class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
            </div>
        </div>
        <div class="box-body" style="padding: 15px 20px 10px;">
            <div class="row">
                <div class="col-md-4 col-sm-6">
                    <div class="form-group">
                        <label for="analytics_date_range"><i class="fa fa-calendar"></i> Date Range:</label>
                        <div class="input-group">
                            <span class="input-group-addon"><i class="fa fa-calendar-alt"></i></span>
                            <input type="text" id="analytics_date_range" class="form-control" readonly placeholder="Select Date Range">
                        </div>
                    </div>
                </div>

                <div class="col-md-3 col-sm-6">
                    <div class="form-group">
                        <label for="analytics_location_id"><i class="fa fa-map-marker-alt"></i> Business Location:</label>
                        <select id="analytics_location_id" class="form-control select2" style="width: 100%;">
                            @foreach($business_locations as $key => $value)
                                <option value="{{ $key }}">{{ $value }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="col-md-3 col-sm-6">
                    <div class="form-group">
                        <label for="analytics_category_id"><i class="fa fa-tags"></i> Product Category:</label>
                        <select id="analytics_category_id" class="form-control select2" style="width: 100%;">
                            <option value="">@lang('lang_v1.all')</option>
                            @foreach($categories as $key => $value)
                                <option value="{{ $key }}">{{ $value }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="col-md-2 col-sm-6" style="padding-top: 25px;">
                    <button type="button" id="btn_apply_filter" class="btn btn-primary btn-block" style="border-radius: 4px; font-weight: 600;">
                        <i class="fa fa-sync-alt"></i> Refresh Data
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- KPI Section: Quick Totals (Today & Month) -->
    <div class="row">
        <!-- Today Sale -->
        <div class="col-lg-3 col-md-6 col-sm-6 col-xs-12">
            <div class="analytics-card analytics-stat-card bg-grad-green" onclick="window.open('{{ action([\App\Http\Controllers\SellController::class, 'index']) }}', '_blank')">
                <div class="inner">
                    <h3 id="val_today_sale">₹ 0.00</h3>
                    <p>Today Sale</p>
                    <div class="sub-text"><span id="val_today_sale_count">0</span> Invoices finalized today</div>
                </div>
                <div class="icon"><i class="fa fa-shopping-cart"></i></div>
            </div>
        </div>

        <!-- Today Purchase -->
        <div class="col-lg-3 col-md-6 col-sm-6 col-xs-12">
            <div class="analytics-card analytics-stat-card bg-grad-blue" onclick="window.open('{{ action([\App\Http\Controllers\PurchaseController::class, 'index']) }}', '_blank')">
                <div class="inner">
                    <h3 id="val_today_purchase">₹ 0.00</h3>
                    <p>Today Purchase</p>
                    <div class="sub-text"><span id="val_today_purchase_count">0</span> Inwards received today</div>
                </div>
                <div class="icon"><i class="fa fa-truck-loading"></i></div>
            </div>
        </div>

        <!-- This Month Sale -->
        <div class="col-lg-3 col-md-6 col-sm-6 col-xs-12">
            <div class="analytics-card analytics-stat-card bg-grad-purple">
                <div class="inner">
                    <h3 id="val_month_sale">₹ 0.00</h3>
                    <p>This Month Sale</p>
                    <div class="sub-text"><span id="val_month_sale_count">0</span> Total orders this month</div>
                </div>
                <div class="icon"><i class="fa fa-calendar-check"></i></div>
            </div>
        </div>

        <!-- This Month Purchase -->
        <div class="col-lg-3 col-md-6 col-sm-6 col-xs-12">
            <div class="analytics-card analytics-stat-card bg-grad-orange">
                <div class="inner">
                    <h3 id="val_month_purchase">₹ 0.00</h3>
                    <p>This Month Purchase</p>
                    <div class="sub-text"><span id="val_month_purchase_count">0</span> Inward bills this month</div>
                </div>
                <div class="icon"><i class="fa fa-boxes"></i></div>
            </div>
        </div>
    </div>

    <!-- KPI Section 2: Selected Period Totals & Profit Loss -->
    <div class="row">
        <!-- Total Sale in Filter Range -->
        <div class="col-lg-3 col-md-6 col-sm-6 col-xs-12">
            <div class="analytics-card analytics-stat-card bg-grad-teal">
                <div class="inner">
                    <h3 id="val_total_sale">₹ 0.00</h3>
                    <p>Period Total Sale</p>
                    <div class="sub-text">Invoices: <span id="val_total_sale_count">0</span> | Avg: <span id="val_avg_order">₹ 0</span></div>
                </div>
                <div class="icon"><i class="fa fa-chart-line"></i></div>
            </div>
        </div>

        <!-- Total Purchase in Filter Range -->
        <div class="col-lg-3 col-md-6 col-sm-6 col-xs-12">
            <div class="analytics-card analytics-stat-card bg-grad-navy">
                <div class="inner">
                    <h3 id="val_total_purchase">₹ 0.00</h3>
                    <p>Period Total Purchase</p>
                    <div class="sub-text">Purchase Bills: <span id="val_total_purchase_count">0</span></div>
                </div>
                <div class="icon"><i class="fa fa-receipt"></i></div>
            </div>
        </div>

        <!-- Total Expenses -->
        <div class="col-lg-3 col-md-6 col-sm-6 col-xs-12">
            <div class="analytics-card analytics-stat-card bg-grad-red" onclick="window.open('{{ action([\App\Http\Controllers\ExpenseController::class, 'index']) }}', '_blank')">
                <div class="inner">
                    <h3 id="val_total_expenses">₹ 0.00</h3>
                    <p>Total Expenses</p>
                    <div class="sub-text">Recorded Entries: <span id="val_total_expense_count">0</span></div>
                </div>
                <div class="icon"><i class="fa fa-money-bill-wave"></i></div>
            </div>
        </div>

        <!-- Estimated Gross Profit -->
        <div class="col-lg-3 col-md-6 col-sm-6 col-xs-12">
            <div class="analytics-card analytics-stat-card bg-grad-gold">
                <div class="inner">
                    <h3 id="val_net_profit">₹ 0.00</h3>
                    <p>Net Profit / Margin</p>
                    <div class="sub-text">Net Margin: <span id="val_profit_margin">0%</span> (Sale - Buy - Exp)</div>
                </div>
                <div class="icon"><i class="fa fa-coins"></i></div>
            </div>
        </div>
    </div>

    <!-- Stock Valuation Banner -->
    <div class="row">
        <div class="col-md-12">
            <div class="box box-solid" style="border-radius: 8px; border-left: 4px solid #3c8dbc; background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.04);">
                <div class="box-body" style="padding: 12px 20px;">
                    <div class="row text-center">
                        <div class="col-sm-3 col-xs-6" style="border-right: 1px solid #f0f0f0;">
                            <span class="text-muted" style="font-size: 12px; font-weight: 600;">TOTAL STOCK QUANTITY</span>
                            <h4 id="val_total_stock_qty" style="margin: 5px 0 0; font-weight: 700; color: #2c3e50;">0 Units</h4>
                        </div>
                        <div class="col-sm-3 col-xs-6" style="border-right: 1px solid #f0f0f0;">
                            <span class="text-muted" style="font-size: 12px; font-weight: 600;">STOCK VALUE (AT PURCHASE COST)</span>
                            <h4 id="val_stock_value_purchase" style="margin: 5px 0 0; font-weight: 700; color: #1e3c72;">₹ 0.00</h4>
                        </div>
                        <div class="col-sm-3 col-xs-6" style="border-right: 1px solid #f0f0f0;">
                            <span class="text-muted" style="font-size: 12px; font-weight: 600;">STOCK VALUE (AT SELLING PRICE)</span>
                            <h4 id="val_stock_value_sale" style="margin: 5px 0 0; font-weight: 700; color: #11998e;">₹ 0.00</h4>
                        </div>
                        <div class="col-sm-3 col-xs-6">
                            <span class="text-muted" style="font-size: 12px; font-weight: 600;">STOCK HEALTH STATUS</span>
                            <h4 style="margin: 5px 0 0;">
                                <span class="label label-success" id="val_in_stock_count">0 In Stock</span>
                                <span class="label label-warning" id="val_low_stock_count">0 Low</span>
                                <span class="label label-danger" id="val_out_of_stock_count">0 Out</span>
                            </h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row 1: Sales, Purchases, Expenses Trend & Profit/Loss -->
    <div class="row">
        <!-- Sales vs Purchase vs Expenses Timeline -->
        <div class="col-md-8 col-sm-12">
            <div class="box box-primary analytics-card">
                <div class="box-header with-border">
                    <h3 class="box-title" style="font-weight: 600;">
                        <i class="fa fa-chart-area text-primary"></i> Sales, Purchase & Expense Timeline Analysis
                    </h3>
                </div>
                <div class="box-body">
                    <div class="chart-container-box">
                        <canvas id="timelineChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Profit & Loss Trend -->
        <div class="col-md-4 col-sm-12">
            <div class="box box-info analytics-card">
                <div class="box-header with-border">
                    <h3 class="box-title" style="font-weight: 600;">
                        <i class="fa fa-balance-scale text-info"></i> Profit / Loss Margin Curve
                    </h3>
                </div>
                <div class="box-body">
                    <div class="chart-container-box">
                        <canvas id="profitChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row 2: Top Categories & Expense Distribution -->
    <div class="row">
        <!-- Top 10 Categories -->
        <div class="col-md-6 col-sm-12">
            <div class="box box-success analytics-card">
                <div class="box-header with-border">
                    <h3 class="box-title" style="font-weight: 600;">
                        <i class="fa fa-pie-chart text-success"></i> Top 10 Sales Categories (Revenue Share)
                    </h3>
                </div>
                <div class="box-body">
                    <div class="chart-container-box">
                        <canvas id="categoryChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Expenses by Category -->
        <div class="col-md-6 col-sm-12">
            <div class="box box-danger analytics-card">
                <div class="box-header with-border">
                    <h3 class="box-title" style="font-weight: 600;">
                        <i class="fa fa-chart-pie text-danger"></i> Expense Breakdown by Category
                    </h3>
                </div>
                <div class="box-body">
                    <div class="chart-container-box">
                        <canvas id="expenseCategoryChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tables Row: Trending Products & Dead Products -->
    <div class="row">
        <!-- Trending Products (Fast Moving) -->
        <div class="col-md-6 col-sm-12">
            <div class="box box-success analytics-card">
                <div class="box-header with-border">
                    <h3 class="box-title" style="font-weight: 700; color: #0ba360;">
                        <i class="fa fa-fire text-warning"></i> Trending Products (Top 10 Fast Moving)
                    </h3>
                    <div class="box-tools pull-right">
                        <span class="label label-success">High Demand</span>
                    </div>
                </div>
                <div class="box-body no-padding">
                    <div class="table-responsive" style="max-height: 480px;">
                        <table class="table table-striped table-hover table-condensed" id="trending_products_table">
                            <thead>
                                <tr class="bg-gray" style="font-size: 12px;">
                                    <th style="width: 40px;">#</th>
                                    <th>Product Name</th>
                                    <th>Category</th>
                                    <th class="text-center">Sold Qty</th>
                                    <th class="text-right">Revenue</th>
                                    <th class="text-center">Current Stock</th>
                                </tr>
                            </thead>
                            <tbody id="trending_products_body">
                                <tr><td colspan="6" class="text-center text-muted" style="padding: 20px;">Loading trending products...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Dead Products (Slow / Non-Moving with Blocked Capital) -->
        <div class="col-md-6 col-sm-12">
            <div class="box box-danger analytics-card">
                <div class="box-header with-border">
                    <h3 class="box-title" style="font-weight: 700; color: #eb3349;">
                        <i class="fa fa-exclamation-triangle text-danger"></i> Dead Products (Stock With 0 Sales in Period)
                    </h3>
                    <div class="box-tools pull-right">
                        <span class="label label-danger">Capital Blocked</span>
                    </div>
                </div>
                <div class="box-body no-padding">
                    <div class="table-responsive" style="max-height: 480px;">
                        <table class="table table-striped table-hover table-condensed" id="dead_products_table">
                            <thead>
                                <tr class="bg-gray" style="font-size: 12px;">
                                    <th>Product Name</th>
                                    <th>Category</th>
                                    <th class="text-center">Stock In Hand</th>
                                    <th class="text-right">Avg Buy Price</th>
                                    <th class="text-right">Blocked Capital</th>
                                    <th class="text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody id="dead_products_body">
                                <tr><td colspan="6" class="text-center text-muted" style="padding: 20px;">Loading dead products...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

</section>
<!-- /.content -->

<div class="modal fade view_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel"></div>

@endsection

@section('javascript')
<!-- Chart.js 3+ for modern responsive visuals -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script type="text/javascript">
$(document).ready(function() {
    var timelineChart = null;
    var profitChart = null;
    var categoryChart = null;
    var expenseCategoryChart = null;
    var currencySymbol = '₹';

    // Initialize Select2 dropdowns
    $('#analytics_location_id, #analytics_category_id').select2();

    // Default dates: First day of current month to today
    var defaultStartDate = moment().startOf('month');
    var defaultEndDate = moment();

    // Setup Date Range Picker
    $('#analytics_date_range').daterangepicker(
        dateRangeSettings,
        function (start, end) {
            $('#analytics_date_range').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
            loadAnalyticsData();
        }
    );

    // Initial value for daterangepicker
    $('#analytics_date_range').val(defaultStartDate.format(moment_date_format) + ' ~ ' + defaultEndDate.format(moment_date_format));

    // Quick range pill buttons
    $('.quick-date-btn').click(function() {
        var range = $(this).data('range');
        var start, end;

        if (range === 'today') {
            start = moment();
            end = moment();
        } else if (range === 'this_month') {
            start = moment().startOf('month');
            end = moment();
        } else if (range === 'last_30_days') {
            start = moment().subtract(29, 'days');
            end = moment();
        } else if (range === 'this_year') {
            start = financial_year.start;
            end = financial_year.end;
        }

        $('#analytics_date_range').data('daterangepicker').setStartDate(start);
        $('#analytics_date_range').data('daterangepicker').setEndDate(end);
        $('#analytics_date_range').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
        loadAnalyticsData();
    });

    // Event listeners
    $('#btn_apply_filter').click(function() {
        loadAnalyticsData();
    });

    $('#analytics_location_id, #analytics_category_id').change(function() {
        loadAnalyticsData();
    });

    // Initial Data Load
    loadAnalyticsData();

    function formatMoney(amount) {
        var num = parseFloat(amount || 0);
        return currencySymbol + ' ' + num.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function loadAnalyticsData() {
        var picker = $('#analytics_date_range').data('daterangepicker');
        var startDate = picker ? picker.startDate.format('YYYY-MM-DD') : defaultStartDate.format('YYYY-MM-DD');
        var endDate = picker ? picker.endDate.format('YYYY-MM-DD') : defaultEndDate.format('YYYY-MM-DD');
        var locationId = $('#analytics_location_id').val();
        var categoryId = $('#analytics_category_id').val();

        $('#btn_apply_filter').html('<i class="fa fa-spinner fa-spin"></i> Loading...').prop('disabled', true);

        $.ajax({
            url: '{{ action([\App\Http\Controllers\AnalyticsDashboardController::class, 'getDashboardData']) }}',
            type: 'GET',
            dataType: 'json',
            data: {
                start_date: startDate,
                end_date: endDate,
                location_id: locationId,
                category_id: categoryId
            },
            success: function(response) {
                $('#btn_apply_filter').html('<i class="fa fa-sync-alt"></i> Refresh Data').prop('disabled', false);

                if (response.success) {
                    currencySymbol = response.currency_symbol || '₹';
                    var k = response.kpis;

                    // Update KPI text values
                    $('#val_today_sale').text(formatMoney(k.today_sale));
                    $('#val_today_sale_count').text(k.today_sale_count);

                    $('#val_today_purchase').text(formatMoney(k.today_purchase));
                    $('#val_today_purchase_count').text(k.today_purchase_count);

                    $('#val_month_sale').text(formatMoney(k.month_sale));
                    $('#val_month_sale_count').text(k.month_sale_count);

                    $('#val_month_purchase').text(formatMoney(k.month_purchase));
                    $('#val_month_purchase_count').text(k.month_purchase_count);

                    $('#val_total_sale').text(formatMoney(k.total_sale));
                    $('#val_total_sale_count').text(k.total_sale_count);
                    $('#val_avg_order').text(formatMoney(k.avg_order_value));

                    $('#val_total_purchase').text(formatMoney(k.total_purchase));
                    $('#val_total_purchase_count').text(k.total_purchase_count);

                    $('#val_total_expenses').text(formatMoney(k.total_expenses));
                    $('#val_total_expense_count').text(k.total_expense_count);

                    $('#val_net_profit').text(formatMoney(k.net_profit));
                    $('#val_profit_margin').text(k.profit_margin + '%');

                    $('#val_total_stock_qty').text(parseFloat(k.total_stock_qty || 0).toLocaleString('en-IN') + ' Units');
                    $('#val_stock_value_purchase').text(formatMoney(k.stock_value_purchase));
                    $('#val_stock_value_sale').text(formatMoney(k.stock_value_sale));

                    $('#val_in_stock_count').text(k.in_stock_count + ' In Stock');
                    $('#val_low_stock_count').text(k.low_stock_count + ' Low Stock');
                    $('#val_out_of_stock_count').text(k.out_of_stock_count + ' Out of Stock');

                    // Render Charts
                    renderTimelineChart(response.chart_timeline);
                    renderProfitChart(response.chart_timeline);
                    renderCategoryChart(response.top_categories);
                    renderExpenseCategoryChart(response.expenses_by_category);

                    // Render Tables
                    renderTrendingTable(response.trending_products);
                    renderDeadProductsTable(response.dead_products);
                }
            },
            error: function(err) {
                $('#btn_apply_filter').html('<i class="fa fa-sync-alt"></i> Refresh Data').prop('disabled', false);
                toastr.error('Failed to load analytics dashboard data.');
            }
        });
    }

    // 1. Sales vs Purchases vs Expenses Timeline Chart
    function renderTimelineChart(timeline) {
        var ctx = document.getElementById('timelineChart').getContext('2d');
        if (timelineChart) {
            timelineChart.destroy();
        }

        timelineChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: timeline.labels,
                datasets: [
                    {
                        label: 'Sales (' + currencySymbol + ')',
                        data: timeline.sales,
                        backgroundColor: 'rgba(56, 239, 125, 0.75)',
                        borderColor: '#11998e',
                        borderWidth: 1,
                        borderRadius: 4
                    },
                    {
                        label: 'Purchases (' + currencySymbol + ')',
                        data: timeline.purchases,
                        backgroundColor: 'rgba(52, 152, 219, 0.75)',
                        borderColor: '#2980b9',
                        borderWidth: 1,
                        borderRadius: 4
                    },
                    {
                        label: 'Expenses (' + currencySymbol + ')',
                        data: timeline.expenses,
                        backgroundColor: 'rgba(235, 51, 73, 0.75)',
                        borderColor: '#f45c43',
                        borderWidth: 1,
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top' },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ' + formatMoney(context.raw);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(val) {
                                return currencySymbol + ' ' + (val >= 1000 ? (val/1000).toFixed(0) + 'k' : val);
                            }
                        }
                    }
                }
            }
        });
    }

    // 2. Profit / Loss Curve Chart
    function renderProfitChart(timeline) {
        var ctx = document.getElementById('profitChart').getContext('2d');
        if (profitChart) {
            profitChart.destroy();
        }

        profitChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: timeline.labels,
                datasets: [{
                    label: 'Net Margin / Profit (' + currencySymbol + ')',
                    data: timeline.profit,
                    borderColor: '#f7971e',
                    backgroundColor: 'rgba(247, 151, 30, 0.15)',
                    fill: true,
                    tension: 0.35,
                    borderWidth: 2,
                    pointRadius: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top' },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'Profit: ' + formatMoney(context.raw);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: false,
                        ticks: {
                            callback: function(val) {
                                return currencySymbol + ' ' + (val >= 1000 ? (val/1000).toFixed(0) + 'k' : val);
                            }
                        }
                    }
                }
            }
        });
    }

    // 3. Top Categories Doughnut Chart
    function renderCategoryChart(categories) {
        var ctx = document.getElementById('categoryChart').getContext('2d');
        if (categoryChart) {
            categoryChart.destroy();
        }

        var labels = [];
        var data = [];
        var colors = [
            '#2ecc71', '#3498db', '#9b59b6', '#f1c40f', '#e67e22',
            '#e74c3c', '#1abc9c', '#34495e', '#fd79a8', '#00b894'
        ];

        categories.forEach(function(c) {
            labels.push(c.category_name);
            data.push(parseFloat(c.total_revenue || 0));
        });

        if (labels.length === 0) {
            labels = ['No Sales Data'];
            data = [0];
        }

        categoryChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: data,
                    backgroundColor: colors.slice(0, labels.length)
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'right' },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.label + ': ' + formatMoney(context.raw);
                            }
                        }
                    }
                }
            }
        });
    }

    // 4. Expenses Breakdown Chart
    function renderExpenseCategoryChart(expCategories) {
        var ctx = document.getElementById('expenseCategoryChart').getContext('2d');
        if (expenseCategoryChart) {
            expenseCategoryChart.destroy();
        }

        var labels = [];
        var data = [];
        var colors = ['#eb3349', '#f45c43', '#f39c12', '#e74c3c', '#8e44ad', '#34495e'];

        expCategories.forEach(function(ec) {
            labels.push(ec.category_name);
            data.push(parseFloat(ec.total || 0));
        });

        if (labels.length === 0) {
            labels = ['No Expenses Recorded'];
            data = [0];
        }

        expenseCategoryChart = new Chart(ctx, {
            type: 'pie',
            data: {
                labels: labels,
                datasets: [{
                    data: data,
                    backgroundColor: colors.slice(0, labels.length)
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'right' },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.label + ': ' + formatMoney(context.raw);
                            }
                        }
                    }
                }
            }
        });
    }

    // 5. Render Trending Products Table
    function renderTrendingTable(products) {
        var tbody = $('#trending_products_body');
        tbody.empty();

        if (!products || products.length === 0) {
            tbody.append('<tr><td colspan="6" class="text-center text-muted" style="padding: 25px;">No sales found in this period.</td></tr>');
            return;
        }

        products.forEach(function(item, idx) {
            var rank = idx + 1;
            var rankClass = rank === 1 ? 'rank-1' : (rank === 2 ? 'rank-2' : (rank === 3 ? 'rank-3' : 'rank-default'));
            var stockBadge = item.current_stock > 0 
                ? '<span class="badge bg-green">' + item.current_stock + ' ' + item.unit + '</span>' 
                : '<span class="badge bg-red">Out of Stock</span>';

            var row = '<tr>' +
                '<td><span class="badge-rank ' + rankClass + '">' + rank + '</span></td>' +
                '<td><strong><a href="/products/view-modal/' + item.product_id + '" class="btn-modal text-primary" data-container=".view_modal">' + item.product_name + '</a></strong><br><small class="text-muted">SKU: ' + item.sku + '</small></td>' +
                '<td><span class="label label-default">' + item.category_name + '</span></td>' +
                '<td class="text-center"><strong class="text-success" style="font-size: 14px;">' + item.total_qty_sold + ' ' + item.unit + '</strong></td>' +
                '<td class="text-right"><strong>' + formatMoney(item.total_revenue) + '</strong></td>' +
                '<td class="text-center">' + stockBadge + '</td>' +
                '</tr>';
            tbody.append(row);
        });
    }

    // 6. Render Dead Products Table
    function renderDeadProductsTable(products) {
        var tbody = $('#dead_products_body');
        tbody.empty();

        if (!products || products.length === 0) {
            tbody.append('<tr><td colspan="6" class="text-center text-success" style="padding: 25px;"><i class="fa fa-check-circle"></i> Great job! No stagnant dead stock detected in this filter range.</td></tr>');
            return;
        }

        products.forEach(function(item) {
            var row = '<tr class="dead-stock-alert">' +
                '<td><strong><a href="/products/view-modal/' + item.product_id + '" class="btn-modal text-danger" data-container=".view_modal">' + item.product_name + '</a></strong><br><small class="text-muted">SKU: ' + item.sku + '</small></td>' +
                '<td><span class="label label-default">' + item.category_name + '</span></td>' +
                '<td class="text-center"><strong style="color: #2c3e50;">' + item.current_stock + ' ' + item.unit + '</strong></td>' +
                '<td class="text-right">' + formatMoney(item.avg_purchase_price) + '</td>' +
                '<td class="text-right"><strong class="text-danger">' + formatMoney(item.blocked_capital) + '</strong></td>' +
                '<td class="text-center"><span class="label label-danger" title="0 Sales in selected period"><i class="fa fa-pause"></i> Zero Sales</span></td>' +
                '</tr>';
            tbody.append(row);
        });
    }
});
</script>
@endsection

