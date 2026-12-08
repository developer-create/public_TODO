@extends('layouts.app')
@section('title', 'Ecommerce Dashboard')

@section('content')
<style>
    .ecom-dash-wrap {
        padding: 10px 15px 30px;
    }
    .ecom-dash-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 18px;
    }
    .ecom-dash-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .ecom-dash-filters {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .ecom-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 18px;
    }
    @media (max-width: 1199px) {
        .ecom-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 600px) {
        .ecom-kpi-grid { grid-template-columns: 1fr; }
    }
    .ecom-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 18px;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .ecom-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
    }
    .ecom-kpi-label {
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        margin-bottom: 6px;
    }
    .ecom-kpi-val {
        font-size: 22px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.2;
    }
    .ecom-kpi-sub {
        font-size: 11.5px;
        color: #64748b;
        margin-top: 5px;
    }
    .ecom-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
        color: #ffffff;
    }
    .ecom-ic-sales { background: linear-gradient(135deg, #10b981, #059669); }
    .ecom-ic-net { background: linear-gradient(135deg, #3b82f6, #1d4ed8); }
    .ecom-ic-due { background: linear-gradient(135deg, #f59e0b, #d97706); }
    .ecom-ic-return { background: linear-gradient(135deg, #ef4444, #dc2626); }
    .ecom-ic-purchase { background: linear-gradient(135deg, #8b5cf6, #6d28d9); }
    .ecom-ic-pdue { background: linear-gradient(135deg, #ec4899, #be185d); }
    .ecom-ic-expense { background: linear-gradient(135deg, #f97316, #c2410c); }
    .ecom-ic-stock { background: linear-gradient(135deg, #06b6d4, #0891b2); }

    .ecom-mini-strip {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 18px;
    }
    @media (max-width: 991px) {
        .ecom-mini-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    .ecom-mini-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .ecom-mini-card span {
        font-size: 12.5px;
        color: #64748b;
        font-weight: 600;
    }
    .ecom-mini-card strong {
        font-size: 17px;
        color: #0f172a;
    }

    html.akalp-dark .ecom-kpi-card,
    html.akalp-dark .ecom-mini-card {
        background: rgba(255, 255, 255, 0.04) !important;
        border: 1px solid rgba(255, 255, 255, 0.1) !important;
        backdrop-filter: blur(12px);
    }
    html.akalp-dark .ecom-kpi-label,
    html.akalp-dark .ecom-kpi-sub,
    html.akalp-dark .ecom-mini-card span {
        color: #94a3b8 !important;
    }
    html.akalp-dark .ecom-kpi-val,
    html.akalp-dark .ecom-mini-card strong,
    html.akalp-dark .ecom-dash-title {
        color: #f8fafc !important;
    }
</style>

<section class="content ecom-dash-wrap no-print">
    <div class="ecom-dash-toolbar">
        <h1 class="ecom-dash-title">
            <i class="fas fa-shopping-cart text-primary"></i> Ecommerce Dashboard
        </h1>

        <div class="ecom-dash-filters">
            @if(count($all_locations) >= 1)
                @php
                    $selected_ecom_location = count($all_locations) == 1 ? collect($all_locations)->keys()->first() : null;
                @endphp
                <div style="min-width: 210px;">
                    {!! Form::select('ecom_dashboard_location', $all_locations, $selected_ecom_location, ['class' => 'form-control select2', 'placeholder' => __('lang_v1.select_location'), 'id' => 'ecom_dashboard_location', 'style' => 'width:100%;']) !!}
                </div>
            @endif

            <button type="button" class="btn btn-primary" id="ecom_date_filter">
                <span>
                    <i class="fa fa-calendar"></i> {{ __('messages.filter_by_date') }}
                </span>
                <i class="fa fa-caret-down"></i>
            </button>
        </div>
    </div>

    {{-- Row 1: Primary Sales & Profit KPIs --}}
    <div class="ecom-kpi-grid">
        <div class="ecom-kpi-card">
            <div>
                <div class="ecom-kpi-label">@lang('home.total_sell')</div>
                <div class="ecom-kpi-val total_sell"><i class="fas fa-sync fa-spin fa-xs"></i></div>
                <div class="ecom-kpi-sub">Today: <strong class="today_sell">-</strong> &middot; Month: <strong class="monthly_sell">-</strong></div>
            </div>
            <div class="ecom-kpi-icon ecom-ic-sales"><i class="fas fa-shopping-bag"></i></div>
        </div>

        <div class="ecom-kpi-card">
            <div>
                <div class="ecom-kpi-label">@lang('lang_v1.net')</div>
                <div class="ecom-kpi-val net"><i class="fas fa-sync fa-spin fa-xs"></i></div>
                <div class="ecom-kpi-sub">Sales &minus; Purchase &minus; Expense</div>
            </div>
            <div class="ecom-kpi-icon ecom-ic-net"><i class="fas fa-chart-line"></i></div>
        </div>

        <div class="ecom-kpi-card">
            <div>
                <div class="ecom-kpi-label">@lang('home.invoice_due')</div>
                <div class="ecom-kpi-val invoice_due"><i class="fas fa-sync fa-spin fa-xs"></i></div>
                <div class="ecom-kpi-sub">Pending customer receivables</div>
            </div>
            <div class="ecom-kpi-icon ecom-ic-due"><i class="fas fa-file-invoice-dollar"></i></div>
        </div>

        <div class="ecom-kpi-card">
            <div>
                <div class="ecom-kpi-label">@lang('lang_v1.total_sell_return')</div>
                <div class="ecom-kpi-val total_sell_return"><i class="fas fa-sync fa-spin fa-xs"></i></div>
                <div class="ecom-kpi-sub">Returns in selected range</div>
            </div>
            <div class="ecom-kpi-icon ecom-ic-return"><i class="fas fa-undo-alt"></i></div>
        </div>

        {{-- Row 2: Purchase, Expense & Stock KPIs --}}
        <div class="ecom-kpi-card">
            <div>
                <div class="ecom-kpi-label">@lang('home.total_purchase')</div>
                <div class="ecom-kpi-val total_purchase"><i class="fas fa-sync fa-spin fa-xs"></i></div>
                <div class="ecom-kpi-sub">Total purchases inc. tax</div>
            </div>
            <div class="ecom-kpi-icon ecom-ic-purchase"><i class="fas fa-arrow-circle-down"></i></div>
        </div>

        <div class="ecom-kpi-card">
            <div>
                <div class="ecom-kpi-label">@lang('home.purchase_due')</div>
                <div class="ecom-kpi-val purchase_due"><i class="fas fa-sync fa-spin fa-xs"></i></div>
                <div class="ecom-kpi-sub">Pending supplier payables</div>
            </div>
            <div class="ecom-kpi-icon ecom-ic-pdue"><i class="fas fa-exclamation-circle"></i></div>
        </div>

        <div class="ecom-kpi-card">
            <div>
                <div class="ecom-kpi-label">@lang('lang_v1.expense')</div>
                <div class="ecom-kpi-val total_expense"><i class="fas fa-sync fa-spin fa-xs"></i></div>
                <div class="ecom-kpi-sub">Operating expenses</div>
            </div>
            <div class="ecom-kpi-icon ecom-ic-expense"><i class="fas fa-minus-circle"></i></div>
        </div>

        <div class="ecom-kpi-card">
            <div>
                <div class="ecom-kpi-label">Closing Stock Value</div>
                <div class="ecom-kpi-val closing_stock_by_sp"><i class="fas fa-sync fa-spin fa-xs"></i></div>
                <div class="ecom-kpi-sub">Purchase Return: <strong class="total_purchase_return">-</strong></div>
            </div>
            <div class="ecom-kpi-icon ecom-ic-stock"><i class="fas fa-boxes"></i></div>
        </div>
    </div>

    {{-- Mini Catalog & Contacts Strip --}}
    <div class="ecom-mini-strip">
        <a href="{{ action([\App\Http\Controllers\ProductController::class, 'index']) }}" class="ecom-mini-card" style="text-decoration:none;">
            <span><i class="fas fa-cubes text-primary"></i> Total Products</span>
            <strong>{{ number_format($total_products) }}</strong>
        </a>
        <a href="{{ action([\App\Http\Controllers\ContactController::class, 'index'], ['type' => 'customer']) }}" class="ecom-mini-card" style="text-decoration:none;">
            <span><i class="fas fa-users text-success"></i> Total Customers</span>
            <strong>{{ number_format($total_customers) }}</strong>
        </a>
        <a href="{{ action([\App\Http\Controllers\ContactController::class, 'index'], ['type' => 'supplier']) }}" class="ecom-mini-card" style="text-decoration:none;">
            <span><i class="fas fa-truck text-warning"></i> Total Suppliers</span>
            <strong>{{ number_format($total_suppliers) }}</strong>
        </a>
        <a href="{{ action([\App\Http\Controllers\SellController::class, 'index']) }}" class="ecom-mini-card" style="text-decoration:none;">
            <span><i class="fas fa-list text-info"></i> View All Sales</span>
            <strong><i class="fas fa-arrow-right"></i></strong>
        </a>
    </div>

    {{-- Charts Row --}}
    <div class="row">
        <div class="col-md-7">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fas fa-chart-area"></i> Sales vs Purchases (Last 30 Days)</h3>
                </div>
                <div class="box-body">
                    <div style="position:relative; height:290px;">
                        <canvas id="ecomDailyChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-5">
            <div class="box box-success">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fas fa-chart-bar"></i> Monthly Sales (Last 12 Months)</h3>
                </div>
                <div class="box-body">
                    <div style="position:relative; height:290px;">
                        <canvas id="ecomMonthlyChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Recent Sales --}}
    <div class="row">
        <div class="col-md-12">
            <div class="box box-info">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fas fa-receipt"></i> Recent Sales</h3>
                    <div class="box-tools pull-right">
                        <a href="{{ action([\App\Http\Controllers\SellController::class, 'index']) }}" class="btn btn-xs btn-primary">All Sales</a>
                    </div>
                </div>
                <div class="box-body table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Invoice No.</th>
                                <th>Customer</th>
                                <th>Location</th>
                                <th>Payment Status</th>
                                <th class="text-right">Total Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recent_sales as $sale)
                                <tr>
                                    <td>{{ !empty($sale->transaction_date) ? \Carbon\Carbon::parse($sale->transaction_date)->format('d-m-Y H:i') : '-' }}</td>
                                    <td>
                                        <a href="#" data-href="{{ action([\App\Http\Controllers\SellController::class, 'show'], [$sale->id]) }}" class="btn-modal" data-container=".view_modal">
                                            <strong>{{ $sale->invoice_no }}</strong>
                                        </a>
                                    </td>
                                    <td>{{ optional($sale->contact)->name ?: 'Walk-In Customer' }}</td>
                                    <td>{{ optional($sale->location)->name ?: '-' }}</td>
                                    <td>
                                        @php
                                            $ps = strtolower((string) ($sale->payment_status ?? 'due'));
                                            $psClass = $ps === 'paid' ? 'bg-green' : ($ps === 'partial' ? 'bg-yellow' : 'bg-red');
                                        @endphp
                                        <span class="label {{ $psClass }}">{{ ucfirst($ps) }}</span>
                                    </td>
                                    <td class="text-right">
                                        <span class="display_currency" data-currency_symbol="true">{{ $sale->final_total }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted">No recent sales found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Sales Payment Due & Purchase Payment Due --}}
    <div class="row">
        <div class="col-md-6">
            <div class="box box-warning">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fas fa-exclamation-triangle text-yellow"></i> Sales Payment Due</h3>
                </div>
                <div class="box-body table-responsive">
                    <table class="table table-bordered table-striped" id="ecom_sales_payment_dues_table" style="width:100%;">
                        <thead>
                            <tr>
                                <th>@lang('contact.customer')</th>
                                <th>@lang('sale.invoice_no')</th>
                                <th>@lang('home.due_amount')</th>
                                <th>@lang('messages.action')</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="box box-danger">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fas fa-exclamation-triangle text-red"></i> Purchase Payment Due</h3>
                </div>
                <div class="box-body table-responsive">
                    <table class="table table-bordered table-striped" id="ecom_purchase_payment_dues_table" style="width:100%;">
                        <thead>
                            <tr>
                                <th>@lang('purchase.supplier')</th>
                                <th>@lang('purchase.ref_no')</th>
                                <th>@lang('home.due_amount')</th>
                                <th>@lang('messages.action')</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Product Stock Alert --}}
    <div class="row">
        <div class="col-md-12">
            <div class="box box-warning">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fas fa-box-open text-yellow"></i> @lang('home.product_stock_alert')</h3>
                </div>
                <div class="box-body table-responsive">
                    <table class="table table-bordered table-striped" id="ecom_stock_alert_table" style="width:100%;">
                        <thead>
                            <tr>
                                <th>@lang('sale.product')</th>
                                <th>@lang('business.location')</th>
                                <th>@lang('report.current_stock')</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('javascript')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script type="text/javascript">
$(document).ready(function() {
    if ($.fn.dataTable && $.fn.dataTable.ext) {
        $.fn.dataTable.ext.errMode = 'none';
    }
    var dailyChartInst = null;
    var monthlyChartInst = null;

    function fmtMoney(val) {
        return __currency_trans_from_en(parseFloat(val || 0), true);
    }

    function loadEcomTotals(start, end) {
        var location_id = $('#ecom_dashboard_location').length ? $('#ecom_dashboard_location').val() : '';
        var loader = '<i class="fas fa-sync fa-spin fa-xs"></i>';
        $('.total_sell, .net, .invoice_due, .total_sell_return, .total_purchase, .purchase_due, .total_expense, .closing_stock_by_sp').html(loader);

        $.ajax({
            method: 'get',
            url: '{{ url("/home/get-totals") }}',
            dataType: 'json',
            data: { start: start, end: end, location_id: location_id },
            success: function(data) {
                $('.total_sell').html(fmtMoney(data.total_sell));
                $('.today_sell').html(fmtMoney(data.today_sell));
                $('.monthly_sell').html(fmtMoney(data.monthly_sell));
                $('.net').html(fmtMoney(data.net));
                $('.invoice_due').html(fmtMoney(data.invoice_due));
                $('.total_sell_return').html(fmtMoney(data.total_sell_return));
                $('.total_purchase').html(fmtMoney(data.total_purchase));
                $('.purchase_due').html(fmtMoney(data.purchase_due));
                $('.total_purchase_return').html(fmtMoney(data.total_purchase_return));
                $('.total_expense').html(fmtMoney(data.total_expense));
                $('.closing_stock_by_sp').html(fmtMoney(data.closing_stock_by_sp));
            },
            error: function() {
                $('.total_sell, .today_sell, .monthly_sell, .net, .invoice_due, .total_sell_return, .total_purchase, .purchase_due, .total_purchase_return, .total_expense, .closing_stock_by_sp').html(fmtMoney(0));
            }
        });
    }

    function loadEcomCharts() {
        var location_id = $('#ecom_dashboard_location').length ? $('#ecom_dashboard_location').val() : '';
        var isDark = document.documentElement.classList.contains('akalp-dark');
        var tickColor = isDark ? '#cbd5e1' : '#475569';
        var gridColor = isDark ? 'rgba(255,255,255,0.08)' : 'rgba(15,23,42,0.08)';

        $.ajax({
            method: 'get',
            url: '{{ route("ecommerce.dashboard.chart_data") }}',
            dataType: 'json',
            data: { location_id: location_id },
            success: function(res) {
                if (typeof Chart === 'undefined') return;

                var dailyCtx = document.getElementById('ecomDailyChart');
                if (dailyCtx) {
                    if (dailyChartInst) dailyChartInst.destroy();
                    dailyChartInst = new Chart(dailyCtx, {
                        type: 'line',
                        data: {
                            labels: (res.daily && res.daily.labels) || [],
                            datasets: [
                                {
                                    label: 'Sales',
                                    data: (res.daily && res.daily.sales) || [],
                                    borderColor: '#10b981',
                                    backgroundColor: 'rgba(16, 185, 129, 0.16)',
                                    fill: true,
                                    tension: 0.35,
                                    borderWidth: 2
                                },
                                {
                                    label: 'Purchases',
                                    data: (res.daily && res.daily.purchases) || [],
                                    borderColor: '#8b5cf6',
                                    backgroundColor: 'rgba(139, 92, 246, 0.12)',
                                    fill: true,
                                    tension: 0.35,
                                    borderWidth: 2
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { labels: { color: tickColor } } },
                            scales: {
                                x: { ticks: { color: tickColor, maxTicksLimit: 10 }, grid: { color: gridColor } },
                                y: { ticks: { color: tickColor }, grid: { color: gridColor }, beginAtZero: true }
                            }
                        }
                    });
                }

                var monthlyCtx = document.getElementById('ecomMonthlyChart');
                if (monthlyCtx) {
                    if (monthlyChartInst) monthlyChartInst.destroy();
                    monthlyChartInst = new Chart(monthlyCtx, {
                        type: 'bar',
                        data: {
                            labels: (res.monthly && res.monthly.labels) || [],
                            datasets: [{
                                label: 'Monthly Sales',
                                data: (res.monthly && res.monthly.sales) || [],
                                backgroundColor: 'rgba(59, 130, 246, 0.78)',
                                borderColor: '#3b82f6',
                                borderWidth: 1,
                                borderRadius: 6
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { labels: { color: tickColor } } },
                            scales: {
                                x: { ticks: { color: tickColor }, grid: { color: gridColor } },
                                y: { ticks: { color: tickColor }, grid: { color: gridColor }, beginAtZero: true }
                            }
                        }
                    });
                }
            }
        });
    }

    // Initialize Date Range Picker (default: This Month)
    var initStart = moment().startOf('month');
    var initEnd = moment().endOf('month');
    if ($('#ecom_date_filter').length) {
        var ecomRangeSettings = $.extend(true, {}, dateRangeSettings, {
            startDate: initStart,
            endDate: initEnd
        });
        $('#ecom_date_filter').daterangepicker(ecomRangeSettings, function(start, end) {
            $('#ecom_date_filter span').html(
                '<i class="fa fa-calendar"></i> ' + start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format)
            );
            loadEcomTotals(start.format('YYYY-MM-DD'), end.format('YYYY-MM-DD'));
        });
        $('#ecom_date_filter span').html(
            '<i class="fa fa-calendar"></i> ' + initStart.format(moment_date_format) + ' ~ ' + initEnd.format(moment_date_format)
        );
        loadEcomTotals(initStart.format('YYYY-MM-DD'), initEnd.format('YYYY-MM-DD'));
    }

    loadEcomCharts();

    // DataTables for Dues & Stock Alerts
    var salesDuesTable = $('#ecom_sales_payment_dues_table').DataTable({
        processing: true,
        serverSide: true,
        ordering: false,
        searching: false,
        dom: 'tirp',
        ajax: {
            url: '{{ url("/home/sales-payment-dues") }}',
            data: function(d) {
                if ($('#ecom_dashboard_location').length) {
                    d.location_id = $('#ecom_dashboard_location').val();
                }
            }
        },
        fnDrawCallback: function() {
            __currency_convert_recursively($('#ecom_sales_payment_dues_table'));
        }
    });

    var purchaseDuesTable = $('#ecom_purchase_payment_dues_table').DataTable({
        processing: true,
        serverSide: true,
        ordering: false,
        searching: false,
        dom: 'tirp',
        ajax: {
            url: '{{ url("/home/purchase-payment-dues") }}',
            data: function(d) {
                if ($('#ecom_dashboard_location').length) {
                    d.location_id = $('#ecom_dashboard_location').val();
                }
            }
        },
        fnDrawCallback: function() {
            __currency_convert_recursively($('#ecom_purchase_payment_dues_table'));
        }
    });

    var stockAlertTable = $('#ecom_stock_alert_table').DataTable({
        processing: true,
        serverSide: true,
        ordering: true,
        searching: true,
        dom: 'ftirp',
        ajax: {
            url: '{{ url("/home/product-stock-alert") }}',
            data: function(d) {
                if ($('#ecom_dashboard_location').length) {
                    d.location_id = $('#ecom_dashboard_location').val();
                }
            }
        },
        fnDrawCallback: function() {
            __currency_convert_recursively($('#ecom_stock_alert_table'));
        }
    });

    $('#ecom_dashboard_location').on('change', function() {
        var drp = $('#ecom_date_filter').data('daterangepicker');
        if (drp) {
            loadEcomTotals(drp.startDate.format('YYYY-MM-DD'), drp.endDate.format('YYYY-MM-DD'));
        }
        loadEcomCharts();
        salesDuesTable.ajax.reload();
        purchaseDuesTable.ajax.reload();
        stockAlertTable.ajax.reload();
    });
});
</script>
@endsection
