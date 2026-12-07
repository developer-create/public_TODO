<?php

namespace App\Http\Controllers;

use App\Brands;
use App\BusinessLocation;
use App\Category;
use App\Product;
use App\Transaction;
use App\VariationLocationDetails;
use App\Utils\BusinessUtil;
use App\Utils\ModuleUtil;
use App\Utils\ProductUtil;
use App\Utils\TransactionUtil;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsDashboardController extends Controller
{
    protected $businessUtil;
    protected $transactionUtil;
    protected $productUtil;
    protected $moduleUtil;

    public function __construct(
        BusinessUtil $businessUtil,
        TransactionUtil $transactionUtil,
        ProductUtil $productUtil,
        ModuleUtil $moduleUtil
    ) {
        $this->businessUtil = $businessUtil;
        $this->transactionUtil = $transactionUtil;
        $this->productUtil = $productUtil;
        $this->moduleUtil = $moduleUtil;
    }

    /**
     * Display the analytics dashboard view.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $business_id = request()->session()->get('user.business_id');
        $is_admin = auth()->user()->hasRole('Admin#' . $business_id);

        if (! auth()->user()->can('analytics_dashboard.view') && ! $is_admin && ! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        $business_locations = BusinessLocation::forDropdown($business_id, true);
        $categories = Category::forDropdown($business_id, 'product');
        $brands = Brands::forDropdown($business_id);

        return view('analytics_dashboard.index', compact('business_locations', 'categories', 'brands'));
    }

    /**
     * Fetch JSON dataset for the analytics dashboard with applied filters.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getDashboardData(Request $request)
    {
        $business_id = $request->session()->get('user.business_id');
        $is_admin = auth()->user()->hasRole('Admin#' . $business_id);

        if (! auth()->user()->can('analytics_dashboard.view') && ! $is_admin && ! auth()->user()->can('superadmin')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $permitted_locations = auth()->user()->permitted_locations();
        $location_id = $request->input('location_id');

        if (! empty($location_id) && $permitted_locations !== 'all' && ! in_array($location_id, $permitted_locations)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized location'], 403);
        }

        $category_id = $request->input('category_id');

        // Parse date range
        $start_date = $request->input('start_date');
        $end_date = $request->input('end_date');

        if (empty($start_date) || empty($end_date)) {
            $start_date = Carbon::now()->startOfMonth()->toDateString();
            $end_date = Carbon::now()->toDateString();
        }

        $today = Carbon::today()->toDateString();
        $month_start = Carbon::now()->startOfMonth()->toDateString();

        // -------------------------------------------------------------
        // 1. TODAY's KPIs
        // -------------------------------------------------------------
        $today_sales_q = Transaction::where('business_id', $business_id)
            ->where('type', 'sell')
            ->where('status', 'final')
            ->whereDate('transaction_date', $today);
        $this->applyFilters($today_sales_q, $permitted_locations, $location_id, $category_id, 'sell');
        $today_sale = (float) $today_sales_q->sum('final_total');
        $today_sale_count = (int) $today_sales_q->count();

        $today_purchases_q = Transaction::where('business_id', $business_id)
            ->where('type', 'purchase')
            ->where('status', 'received')
            ->whereDate('transaction_date', $today);
        $this->applyFilters($today_purchases_q, $permitted_locations, $location_id, $category_id, 'purchase');
        $today_purchase = (float) $today_purchases_q->sum('final_total');
        $today_purchase_count = (int) $today_purchases_q->count();

        // -------------------------------------------------------------
        // 2. THIS MONTH's KPIs
        // -------------------------------------------------------------
        $month_sales_q = Transaction::where('business_id', $business_id)
            ->where('type', 'sell')
            ->where('status', 'final')
            ->whereBetween(DB::raw('date(transaction_date)'), [$month_start, $today]);
        $this->applyFilters($month_sales_q, $permitted_locations, $location_id, $category_id, 'sell');
        $month_sale = (float) $month_sales_q->sum('final_total');
        $month_sale_count = (int) $month_sales_q->count();

        $month_purchases_q = Transaction::where('business_id', $business_id)
            ->where('type', 'purchase')
            ->where('status', 'received')
            ->whereBetween(DB::raw('date(transaction_date)'), [$month_start, $today]);
        $this->applyFilters($month_purchases_q, $permitted_locations, $location_id, $category_id, 'purchase');
        $month_purchase = (float) $month_purchases_q->sum('final_total');
        $month_purchase_count = (int) $month_purchases_q->count();

        // -------------------------------------------------------------
        // 3. PERIOD TOTALS (Selected Date Range)
        // -------------------------------------------------------------
        $period_sales_q = Transaction::where('business_id', $business_id)
            ->where('type', 'sell')
            ->where('status', 'final')
            ->whereBetween(DB::raw('date(transaction_date)'), [$start_date, $end_date]);
        $this->applyFilters($period_sales_q, $permitted_locations, $location_id, $category_id, 'sell');
        $total_sale = (float) $period_sales_q->sum('final_total');
        $total_sale_count = (int) $period_sales_q->count();
        $avg_order_value = $total_sale_count > 0 ? round($total_sale / $total_sale_count, 2) : 0;

        $period_purchases_q = Transaction::where('business_id', $business_id)
            ->where('type', 'purchase')
            ->where('status', 'received')
            ->whereBetween(DB::raw('date(transaction_date)'), [$start_date, $end_date]);
        $this->applyFilters($period_purchases_q, $permitted_locations, $location_id, $category_id, 'purchase');
        $total_purchase = (float) $period_purchases_q->sum('final_total');
        $total_purchase_count = (int) $period_purchases_q->count();

        $expenses_q = Transaction::where('business_id', $business_id)
            ->where('type', 'expense')
            ->where('status', 'final')
            ->whereBetween(DB::raw('date(transaction_date)'), [$start_date, $end_date]);
        if ($permitted_locations !== 'all') {
            $expenses_q->whereIn('location_id', $permitted_locations);
        }
        if (! empty($location_id)) {
            $expenses_q->where('location_id', $location_id);
        }
        $total_expenses = (float) $expenses_q->sum('final_total');
        $total_expense_count = (int) $expenses_q->count();

        $net_profit = $total_sale - $total_purchase - $total_expenses;
        $profit_margin = $total_sale > 0 ? round(($net_profit / $total_sale) * 100, 1) : 0;

        // -------------------------------------------------------------
        // 4. INVENTORY / STOCK SUMMARY
        // -------------------------------------------------------------
        $stock_q = VariationLocationDetails::join('variations as v', 'variation_location_details.variation_id', '=', 'v.id')
            ->join('products as p', 'v.product_id', '=', 'p.id')
            ->where('p.business_id', $business_id)
            ->where('p.enable_stock', 1)
            ->where('p.is_inactive', 0);

        if ($permitted_locations !== 'all') {
            $stock_q->whereIn('variation_location_details.location_id', $permitted_locations);
        }
        if (! empty($location_id)) {
            $stock_q->where('variation_location_details.location_id', $location_id);
        }
        if (! empty($category_id)) {
            $stock_q->where('p.category_id', $category_id);
        }

        $stock_summary = $stock_q->select(
            DB::raw('COALESCE(SUM(variation_location_details.qty_available), 0) as total_stock_qty'),
            DB::raw('COALESCE(SUM(variation_location_details.qty_available * v.default_purchase_price), 0) as stock_value_purchase'),
            DB::raw('COALESCE(SUM(variation_location_details.qty_available * v.default_sell_price), 0) as stock_value_sale'),
            DB::raw('COUNT(DISTINCT CASE WHEN variation_location_details.qty_available > 0 THEN p.id END) as in_stock_count'),
            DB::raw('COUNT(DISTINCT CASE WHEN variation_location_details.qty_available <= 0 THEN p.id END) as out_of_stock_count'),
            DB::raw('COUNT(DISTINCT CASE WHEN variation_location_details.qty_available > 0 AND variation_location_details.qty_available <= p.alert_quantity THEN p.id END) as low_stock_count')
        )->first();

        // -------------------------------------------------------------
        // 5. TIMELINE CHART (Sales vs Purchases vs Expenses vs Profit)
        // -------------------------------------------------------------
        $start = Carbon::parse($start_date);
        $end = Carbon::parse($end_date);
        $diff_days = $start->diffInDays($end);

        $period_format = $diff_days <= 31 ? '%Y-%m-%d' : '%Y-%m';
        $display_format = $diff_days <= 31 ? 'd M' : 'M Y';

        // Daily/Monthly Sales Timeline
        $timeline_sales_q = Transaction::where('business_id', $business_id)
            ->where('type', 'sell')
            ->where('status', 'final')
            ->whereBetween(DB::raw('date(transaction_date)'), [$start_date, $end_date]);
        $this->applyFilters($timeline_sales_q, $permitted_locations, $location_id, $category_id, 'sell');
        $timeline_sales = $timeline_sales_q->select(
            DB::raw("DATE_FORMAT(transaction_date, '{$period_format}') as period"),
            DB::raw('SUM(final_total) as total')
        )->groupBy('period')->pluck('total', 'period')->toArray();

        // Daily/Monthly Purchases Timeline
        $timeline_purchases_q = Transaction::where('business_id', $business_id)
            ->where('type', 'purchase')
            ->where('status', 'received')
            ->whereBetween(DB::raw('date(transaction_date)'), [$start_date, $end_date]);
        $this->applyFilters($timeline_purchases_q, $permitted_locations, $location_id, $category_id, 'purchase');
        $timeline_purchases = $timeline_purchases_q->select(
            DB::raw("DATE_FORMAT(transaction_date, '{$period_format}') as period"),
            DB::raw('SUM(final_total) as total')
        )->groupBy('period')->pluck('total', 'period')->toArray();

        // Daily/Monthly Expenses Timeline
        $timeline_expenses_q = Transaction::where('business_id', $business_id)
            ->where('type', 'expense')
            ->where('status', 'final')
            ->whereBetween(DB::raw('date(transaction_date)'), [$start_date, $end_date]);
        if ($permitted_locations !== 'all') {
            $timeline_expenses_q->whereIn('location_id', $permitted_locations);
        }
        if (! empty($location_id)) {
            $timeline_expenses_q->where('location_id', $location_id);
        }
        $timeline_expenses = $timeline_expenses_q->select(
            DB::raw("DATE_FORMAT(transaction_date, '{$period_format}') as period"),
            DB::raw('SUM(final_total) as total')
        )->groupBy('period')->pluck('total', 'period')->toArray();

        $chart_labels = [];
        $chart_sales = [];
        $chart_purchases = [];
        $chart_expenses = [];
        $chart_profit = [];

        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $key = $diff_days <= 31 ? $cursor->format('Y-m-d') : $cursor->format('Y-m');
            $label = $cursor->format($display_format);

            if (! in_array($label, $chart_labels)) {
                $chart_labels[] = $label;
                $s = (float) ($timeline_sales[$key] ?? 0);
                $p = (float) ($timeline_purchases[$key] ?? 0);
                $e = (float) ($timeline_expenses[$key] ?? 0);

                $chart_sales[] = round($s, 2);
                $chart_purchases[] = round($p, 2);
                $chart_expenses[] = round($e, 2);
                $chart_profit[] = round($s - $p - $e, 2);
            }

            if ($diff_days <= 31) {
                $cursor->addDay();
            } else {
                $cursor->addMonth();
            }
        }

        // -------------------------------------------------------------
        // 6. TOP 10 BEST SELLING / TRENDING PRODUCTS
        // -------------------------------------------------------------
        $trending_q = Transaction::join('transaction_sell_lines as tsl', 'transactions.id', '=', 'tsl.transaction_id')
            ->join('products as p', 'tsl.product_id', '=', 'p.id')
            ->leftJoin('categories as c', 'p.category_id', '=', 'c.id')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('transactions.business_id', $business_id)
            ->where('transactions.type', 'sell')
            ->where('transactions.status', 'final')
            ->whereBetween(DB::raw('date(transactions.transaction_date)'), [$start_date, $end_date]);

        if ($permitted_locations !== 'all') {
            $trending_q->whereIn('transactions.location_id', $permitted_locations);
        }
        if (! empty($location_id)) {
            $trending_q->where('transactions.location_id', $location_id);
        }
        if (! empty($category_id)) {
            $trending_q->where('p.category_id', $category_id);
        }

        $trending_products = $trending_q->select(
            'p.id as product_id',
            'p.name as product_name',
            'p.sku',
            'p.image',
            DB::raw("COALESCE(c.name, 'Uncategorized') as category_name"),
            DB::raw("COALESCE(u.short_name, 'Pc') as unit"),
            DB::raw('SUM(tsl.quantity - COALESCE(tsl.quantity_returned, 0)) as total_qty_sold'),
            DB::raw('SUM((tsl.quantity - COALESCE(tsl.quantity_returned, 0)) * tsl.unit_price_inc_tax) as total_revenue')
        )
        ->whereNull('tsl.parent_sell_line_id')
        ->groupBy('p.id')
        ->orderBy('total_qty_sold', 'desc')
        ->limit(10)
        ->get();

        foreach ($trending_products as $item) {
            $stock_check = VariationLocationDetails::join('variations as v', 'variation_location_details.variation_id', '=', 'v.id')
                ->where('v.product_id', $item->product_id);
            if ($permitted_locations !== 'all') {
                $stock_check->whereIn('variation_location_details.location_id', $permitted_locations);
            }
            if (! empty($location_id)) {
                $stock_check->where('variation_location_details.location_id', $location_id);
            }
            $item->current_stock = (float) $stock_check->sum('variation_location_details.qty_available');
            $item->total_qty_sold = (float) $item->total_qty_sold;
            $item->total_revenue = (float) $item->total_revenue;
        }

        // -------------------------------------------------------------
        // 7. DEAD PRODUCTS (Stock in Hand with 0 / Minimal Sales)
        // -------------------------------------------------------------
        $dead_q = Product::leftJoin('categories as c', 'products.category_id', '=', 'c.id')
            ->leftJoin('units as u', 'products.unit_id', '=', 'u.id')
            ->join('variations as v', 'products.id', '=', 'v.product_id')
            ->join('variation_location_details as vld', 'v.id', '=', 'vld.variation_id')
            ->where('products.business_id', $business_id)
            ->where('products.is_inactive', 0)
            ->where('products.not_for_selling', 0)
            ->where('products.enable_stock', 1);

        if ($permitted_locations !== 'all') {
            $dead_q->whereIn('vld.location_id', $permitted_locations);
        }
        if (! empty($location_id)) {
            $dead_q->where('vld.location_id', $location_id);
        }
        if (! empty($category_id)) {
            $dead_q->where('products.category_id', $category_id);
        }

        // Left join sell lines in date range
        $dead_q->leftJoin('transaction_sell_lines as tsl', function ($join) use ($start_date, $end_date) {
            $join->on('tsl.product_id', '=', 'products.id')
                 ->join('transactions as t', function($tjoin) use ($start_date, $end_date) {
                     $tjoin->on('t.id', '=', 'tsl.transaction_id')
                           ->where('t.type', 'sell')
                           ->where('t.status', 'final')
                           ->whereBetween(DB::raw('date(t.transaction_date)'), [$start_date, $end_date]);
                 });
        });

        $dead_products = $dead_q->select(
            'products.id as product_id',
            'products.name as product_name',
            'products.sku',
            DB::raw("COALESCE(c.name, 'Uncategorized') as category_name"),
            DB::raw("COALESCE(u.short_name, 'Pc') as unit"),
            DB::raw('SUM(vld.qty_available) as current_stock'),
            DB::raw('AVG(v.default_purchase_price) as avg_purchase_price'),
            DB::raw('SUM(vld.qty_available * v.default_purchase_price) as blocked_capital'),
            DB::raw('COALESCE(SUM(tsl.quantity - COALESCE(tsl.quantity_returned, 0)), 0) as total_qty_sold')
        )
        ->groupBy('products.id')
        ->havingRaw('SUM(vld.qty_available) > 0')
        ->orderBy('total_qty_sold', 'asc')
        ->orderBy('blocked_capital', 'desc')
        ->limit(12)
        ->get();

        foreach ($dead_products as $dp) {
            $dp->current_stock = (float) $dp->current_stock;
            $dp->avg_purchase_price = (float) $dp->avg_purchase_price;
            $dp->blocked_capital = (float) $dp->blocked_capital;
            $dp->total_qty_sold = (float) $dp->total_qty_sold;
        }

        // -------------------------------------------------------------
        // 8. TOP 10 CATEGORIES BY REVENUE
        // -------------------------------------------------------------
        $cat_q = Transaction::join('transaction_sell_lines as tsl', 'transactions.id', '=', 'tsl.transaction_id')
            ->join('products as p', 'tsl.product_id', '=', 'p.id')
            ->leftJoin('categories as c', 'p.category_id', '=', 'c.id')
            ->where('transactions.business_id', $business_id)
            ->where('transactions.type', 'sell')
            ->where('transactions.status', 'final')
            ->whereBetween(DB::raw('date(transactions.transaction_date)'), [$start_date, $end_date]);

        if ($permitted_locations !== 'all') {
            $cat_q->whereIn('transactions.location_id', $permitted_locations);
        }
        if (! empty($location_id)) {
            $cat_q->where('transactions.location_id', $location_id);
        }
        if (! empty($category_id)) {
            $cat_q->where('p.category_id', $category_id);
        }

        $top_categories = $cat_q->select(
            DB::raw("COALESCE(c.name, 'Uncategorized') as category_name"),
            DB::raw('SUM(tsl.quantity - COALESCE(tsl.quantity_returned, 0)) as total_qty'),
            DB::raw('SUM((tsl.quantity - COALESCE(tsl.quantity_returned, 0)) * tsl.unit_price_inc_tax) as total_revenue')
        )
        ->groupBy('c.id')
        ->orderBy('total_revenue', 'desc')
        ->limit(10)
        ->get();

        // -------------------------------------------------------------
        // 9. EXPENSES BREAKDOWN BY EXPENSE CATEGORY
        // -------------------------------------------------------------
        $exp_cat_q = Transaction::leftJoin('expense_categories as ec', 'transactions.expense_category_id', '=', 'ec.id')
            ->where('transactions.business_id', $business_id)
            ->where('transactions.type', 'expense')
            ->where('transactions.status', 'final')
            ->whereBetween(DB::raw('date(transactions.transaction_date)'), [$start_date, $end_date]);

        if ($permitted_locations !== 'all') {
            $exp_cat_q->whereIn('transactions.location_id', $permitted_locations);
        }
        if (! empty($location_id)) {
            $exp_cat_q->where('transactions.location_id', $location_id);
        }

        $expenses_by_category = $exp_cat_q->select(
            DB::raw("COALESCE(ec.name, 'General Expenses') as category_name"),
            DB::raw('SUM(transactions.final_total) as total')
        )
        ->groupBy('ec.id')
        ->orderBy('total', 'desc')
        ->limit(6)
        ->get();

        return response()->json([
            'success' => true,
            'kpis' => [
                'today_sale' => $today_sale,
                'today_sale_count' => $today_sale_count,
                'today_purchase' => $today_purchase,
                'today_purchase_count' => $today_purchase_count,
                'month_sale' => $month_sale,
                'month_sale_count' => $month_sale_count,
                'month_purchase' => $month_purchase,
                'month_purchase_count' => $month_purchase_count,
                'total_sale' => $total_sale,
                'total_sale_count' => $total_sale_count,
                'avg_order_value' => $avg_order_value,
                'total_purchase' => $total_purchase,
                'total_purchase_count' => $total_purchase_count,
                'total_expenses' => $total_expenses,
                'total_expense_count' => $total_expense_count,
                'net_profit' => $net_profit,
                'profit_margin' => $profit_margin,
                'total_stock_qty' => (float) ($stock_summary->total_stock_qty ?? 0),
                'stock_value_purchase' => (float) ($stock_summary->stock_value_purchase ?? 0),
                'stock_value_sale' => (float) ($stock_summary->stock_value_sale ?? 0),
                'in_stock_count' => (int) ($stock_summary->in_stock_count ?? 0),
                'low_stock_count' => (int) ($stock_summary->low_stock_count ?? 0),
                'out_of_stock_count' => (int) ($stock_summary->out_of_stock_count ?? 0),
            ],
            'chart_timeline' => [
                'labels' => $chart_labels,
                'sales' => $chart_sales,
                'purchases' => $chart_purchases,
                'expenses' => $chart_expenses,
                'profit' => $chart_profit,
            ],
            'trending_products' => $trending_products,
            'dead_products' => $dead_products,
            'top_categories' => $top_categories,
            'expenses_by_category' => $expenses_by_category,
            'currency_symbol' => session('currency')['symbol'] ?? '₹',
        ]);
    }

    /**
     * Helper to apply common filters to transaction queries.
     */
    protected function applyFilters(&$query, $permitted_locations, $location_id, $category_id, $type = 'sell')
    {
        if ($permitted_locations !== 'all') {
            $query->whereIn('location_id', $permitted_locations);
        }
        if (! empty($location_id)) {
            $query->where('location_id', $location_id);
        }
        if (! empty($category_id)) {
            if ($type === 'sell') {
                $query->whereHas('sell_lines.product', function ($q) use ($category_id) {
                    $q->where('category_id', $category_id);
                });
            } else {
                $query->whereHas('purchase_lines.product', function ($q) use ($category_id) {
                    $q->where('category_id', $category_id);
                });
            }
        }
    }
}

