<?php

namespace App\Http\Controllers;

use App\BusinessLocation;
use App\Contact;
use App\Product;
use App\Transaction;
use App\Utils\TransactionUtil;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EcommerceDashboardController extends Controller
{
    protected $transactionUtil;

    public function __construct(TransactionUtil $transactionUtil)
    {
        $this->transactionUtil = $transactionUtil;
    }

    /**
     * Ecommerce Dashboard: Total Sales, Purchases, Net, Dues, Expenses, Charts & Alerts.
     */
    public function index(Request $request)
    {
        $business_id = (int) $request->session()->get('user.business_id');
        $user = auth()->user();
        if (! $user->hasRole('Admin#'.$business_id) && ! $user->can('ecommerce.dashboard')) {
            abort(403, 'Unauthorized action.');
        }

        $all_locations = BusinessLocation::forDropdown($business_id);
        $permitted_locations = $user->permitted_locations();

        $total_products = Product::where('business_id', $business_id)->count();
        $total_customers = Contact::where('business_id', $business_id)
            ->whereIn('type', ['customer', 'both'])
            ->count();
        $total_suppliers = Contact::where('business_id', $business_id)
            ->whereIn('type', ['supplier', 'both'])
            ->count();

        $recent_sales_q = Transaction::with(['contact', 'location'])
            ->where('business_id', $business_id)
            ->where('type', 'sell')
            ->where('status', 'final')
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc');

        if ($permitted_locations !== 'all' && ! empty($permitted_locations)) {
            $recent_sales_q->whereIn('location_id', $permitted_locations);
        }

        $recent_sales = $recent_sales_q->limit(10)->get();

        return view('ecommerce.dashboard', compact(
            'all_locations',
            'total_products',
            'total_customers',
            'total_suppliers',
            'recent_sales'
        ));
    }

    /**
     * AJAX endpoint returning last-30-days daily sales & purchases + 12-month monthly sales for charts.
     */
    public function getChartData(Request $request)
    {
        $business_id = (int) $request->session()->get('user.business_id');
        $location_id = $request->input('location_id');
        $permitted_locations = auth()->user()->permitted_locations();

        $today = Carbon::today();
        $start30 = $today->copy()->subDays(29)->startOfDay();
        $end30 = $today->copy()->endOfDay();

        $dailySalesQ = Transaction::where('business_id', $business_id)
            ->where('type', 'sell')
            ->where('status', 'final')
            ->whereBetween('transaction_date', [$start30, $end30]);

        $dailyPurchasesQ = Transaction::where('business_id', $business_id)
            ->where('type', 'purchase')
            ->whereBetween('transaction_date', [$start30, $end30]);

        if ($permitted_locations !== 'all' && ! empty($permitted_locations)) {
            $dailySalesQ->whereIn('location_id', $permitted_locations);
            $dailyPurchasesQ->whereIn('location_id', $permitted_locations);
        }
        if (! empty($location_id)) {
            $dailySalesQ->where('location_id', (int) $location_id);
            $dailyPurchasesQ->where('location_id', (int) $location_id);
        }

        $salesByDay = $dailySalesQ
            ->select(DB::raw('DATE(transaction_date) as d'), DB::raw('SUM(final_total) as total'))
            ->groupBy('d')
            ->pluck('total', 'd')
            ->toArray();

        $purchasesByDay = $dailyPurchasesQ
            ->select(DB::raw('DATE(transaction_date) as d'), DB::raw('SUM(final_total) as total'))
            ->groupBy('d')
            ->pluck('total', 'd')
            ->toArray();

        $labels30 = [];
        $salesSeries30 = [];
        $purchasesSeries30 = [];
        for ($i = 29; $i >= 0; $i--) {
            $d = $today->copy()->subDays($i);
            $key = $d->toDateString();
            $labels30[] = $d->format('d M');
            $salesSeries30[] = round((float) ($salesByDay[$key] ?? 0), 2);
            $purchasesSeries30[] = round((float) ($purchasesByDay[$key] ?? 0), 2);
        }

        // Last 12 months monthly sales
        $start12 = $today->copy()->subMonths(11)->startOfMonth();
        $monthlySalesQ = Transaction::where('business_id', $business_id)
            ->where('type', 'sell')
            ->where('status', 'final')
            ->whereBetween('transaction_date', [$start12, $end30]);

        if ($permitted_locations !== 'all' && ! empty($permitted_locations)) {
            $monthlySalesQ->whereIn('location_id', $permitted_locations);
        }
        if (! empty($location_id)) {
            $monthlySalesQ->where('location_id', (int) $location_id);
        }

        $salesByMonth = $monthlySalesQ
            ->select(DB::raw("DATE_FORMAT(transaction_date, '%Y-%m') as ym"), DB::raw('SUM(final_total) as total'))
            ->groupBy('ym')
            ->pluck('total', 'ym')
            ->toArray();

        $labels12 = [];
        $salesSeries12 = [];
        for ($i = 11; $i >= 0; $i--) {
            $m = $today->copy()->subMonths($i);
            $key = $m->format('Y-m');
            $labels12[] = $m->format('M Y');
            $salesSeries12[] = round((float) ($salesByMonth[$key] ?? 0), 2);
        }

        return response()->json([
            'daily' => [
                'labels' => $labels30,
                'sales' => $salesSeries30,
                'purchases' => $purchasesSeries30,
            ],
            'monthly' => [
                'labels' => $labels12,
                'sales' => $salesSeries12,
            ],
        ]);
    }
}
