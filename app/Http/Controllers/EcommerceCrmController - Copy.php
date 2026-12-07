<?php

namespace App\Http\Controllers;

use App\Contact;
use App\Product;
use App\Transaction;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EcommerceCrmController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $user = auth()->user();
            $business_id = (int) $request->session()->get('user.business_id');
            if ($user && $user->hasRole('Admin#'.$business_id)) {
                return $next($request);
            }

            $action = optional($request->route())->getActionMethod();
            $map = [
                'leads'                => ['ecommerce.leads', false],
                'storeLead'            => ['ecommerce.leads', true],
                'assignLead'           => ['ecommerce.leads', true],
                'buyers'               => ['ecommerce.buyers', false],
                'followups'            => ['ecommerce.followups', false],
                'storeFollowup'        => ['ecommerce.followups', true],
                'toggleFollowup'       => ['ecommerce.followups', true],
                'productArtisan'       => ['ecommerce.product_artisan', false],
                'storeProductArtisan'  => ['ecommerce.product_artisan', true],
                'catalogueSamples'     => ['ecommerce.catalogue_samples', false],
                'storeSample'          => ['ecommerce.catalogue_samples', true],
                'recordSampleFeedback' => ['ecommerce.catalogue_samples', true],
                'quotations'           => ['ecommerce.quotations', false],
                'salesOrders'          => ['ecommerce.sales_orders', false],
                'dispatchBoard'        => ['ecommerce.dispatch', false],
                'updateDispatchStatus' => ['ecommerce.dispatch', true],
                'payments'             => ['ecommerce.payments', false],
                'returns'              => ['ecommerce.returns', false],
                'storeReturn'          => ['ecommerce.returns', true],
                'updateReturnStatus'   => ['ecommerce.returns', true],
            ];

            if (isset($map[$action])) {
                [$perm, $needsManage] = $map[$action];
                if (! $user || ! $user->can($perm) || ($needsManage && ! $user->can('ecommerce.manage'))) {
                    abort(403, 'Unauthorized action.');
                }
            }

            return $next($request);
        });
    }

    protected function getBusinessId(Request $request): int
    {
        return (int) $request->session()->get('user.business_id');
    }

    protected function getOwnersMap(int $business_id): array
    {
        return User::where('business_id', $business_id)
            ->user()
            ->active()
            ->notLeft()
            ->orderBy('first_name')
            ->get(['id', 'surname', 'first_name', 'last_name'])
            ->mapWithKeys(function ($u) {
                $name = trim(($u->first_name ?? '').' '.($u->last_name ?? ''));
                return [$u->id => $name ?: ('User #'.$u->id)];
            })
            ->toArray();
    }

    /**
     * 01. Lead & Enquiry Inbox
     */
    public function leads(Request $request)
    {
        $business_id = $this->getBusinessId($request);
        $owners = $this->getOwnersMap($business_id);
        $products = Product::where('business_id', $business_id)->orderBy('name')->pluck('name', 'name')->toArray();

        $allLeads = Schema::hasTable('ecom_crm_leads')
            ? DB::table('ecom_crm_leads')->where('business_id', $business_id)->orderByDesc('id')->get()
            : collect();

        $q = trim((string) $request->input('q', ''));
        $status = trim((string) $request->input('status', ''));
        $owner = trim((string) $request->input('owner', ''));
        $source = trim((string) $request->input('source', ''));

        $leads = $allLeads->filter(function ($r) use ($q, $status, $owner, $source) {
            if ($status !== '' && strcasecmp((string) $r->stage, $status) !== 0) return false;
            if ($owner !== '' && (string) ($r->owner_id ?? '') !== $owner) return false;
            if ($source !== '' && strcasecmp((string) $r->source, $source) !== 0) return false;
            if ($q !== '') {
                $hay = strtolower($r->lead_code.' '.$r->buyer_name.' '.$r->product_name.' '.$r->source);
                if (strpos($hay, strtolower($q)) === false) return false;
            }
            return true;
        })->values();

        $today = Carbon::today()->toDateString();
        $kpi = [
            'new_leads' => $allLeads->where('stage', 'New')->count(),
            'unassigned' => $allLeads->filter(fn($r) => empty($r->owner_id))->count(),
            'qualified' => $allLeads->where('stage', 'Qualified')->count(),
            'overdue' => $allLeads->filter(fn($r) => !empty($r->response_due_at) && $r->response_due_at < $today && !in_array($r->stage, ['Won', 'Lost']))->count(),
        ];

        $sources = ['WhatsApp', 'Exhibition', 'App', 'Referral'];
        $leadsBySource = [];
        foreach ($sources as $src) {
            $leadsBySource[$src] = $allLeads->filter(fn($r) => strcasecmp((string) $r->source, $src) === 0)->count();
        }

        $unassignedList = $allLeads->filter(fn($r) => empty($r->owner_id))->take(6)->values();

        return view('ecommerce.crm.leads', compact(
            'leads', 'owners', 'products', 'kpi', 'leadsBySource', 'unassignedList', 'q', 'status', 'owner', 'source'
        ));
    }

    public function storeLead(Request $request)
    {
        $business_id = $this->getBusinessId($request);
        $request->validate([
            'buyer_name' => 'required|string|max:191',
            'source' => 'required|string|max:50',
            'product_name' => 'nullable|string|max:191',
            'quantity' => 'nullable|integer|min:1',
        ]);

        if (Schema::hasTable('ecom_crm_leads')) {
            $nextNum = (int) DB::table('ecom_crm_leads')->where('business_id', $business_id)->count() + 101;
            DB::table('ecom_crm_leads')->insert([
                'business_id' => $business_id,
                'lead_code' => 'AT-L'.$nextNum,
                'buyer_name' => trim($request->input('buyer_name')),
                'phone' => trim((string) $request->input('phone', '')),
                'source' => $request->input('source', 'WhatsApp'),
                'product_name' => trim((string) $request->input('product_name', '')),
                'quantity' => max(1, (int) $request->input('quantity', 1)),
                'owner_id' => $request->filled('owner_id') ? (int) $request->input('owner_id') : null,
                'stage' => $request->input('stage', 'New'),
                'response_due_at' => $request->input('response_due_at') ?: Carbon::tomorrow()->toDateString(),
                'notes' => trim((string) $request->input('notes', '')),
                'created_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return redirect()->route('ecommerce.leads')->with('status', ['success' => 1, 'msg' => 'Enquiry added successfully.']);
    }

    public function assignLead(Request $request, int $id)
    {
        $business_id = $this->getBusinessId($request);
        if (Schema::hasTable('ecom_crm_leads')) {
            $updates = ['updated_at' => now()];
            if ($request->filled('owner_id')) {
                $updates['owner_id'] = (int) $request->input('owner_id');
            }
            if ($request->filled('stage')) {
                $updates['stage'] = $request->input('stage');
            }
            DB::table('ecom_crm_leads')->where('business_id', $business_id)->where('id', $id)->update($updates);
        }

        return redirect()->route('ecommerce.leads')->with('status', ['success' => 1, 'msg' => 'Enquiry updated.']);
    }

    /**
     * 02. Customer & Buyer Master
     */
    public function buyers(Request $request)
    {
        $business_id = $this->getBusinessId($request);
        $owners = $this->getOwnersMap($business_id);

        $q = trim((string) $request->input('q', ''));
        $segmentFilter = trim((string) $request->input('segment', ''));
        $statusFilter = trim((string) $request->input('status', ''));

        $contacts = Contact::where('contacts.business_id', $business_id)
            ->whereIn('contacts.type', ['customer', 'both'])
            ->leftJoin('customer_groups as cg', 'contacts.customer_group_id', '=', 'cg.id')
            ->select('contacts.*', 'cg.name as group_name')
            ->orderByDesc('contacts.id')
            ->get();

        $salesByContact = Transaction::where('business_id', $business_id)
            ->where('type', 'sell')
            ->where('status', 'final')
            ->orderByDesc('transaction_date')
            ->get(['id', 'contact_id', 'invoice_no', 'transaction_date', 'final_total', 'payment_status', 'created_by'])
            ->groupBy('contact_id');

        $enriched = $contacts->map(function ($c) use ($salesByContact, $owners) {
            $orders = $salesByContact->get($c->id, collect());
            $lastOrder = $orders->first();
            $groupName = trim((string) ($c->group_name ?? ''));
            if ($groupName === '') {
                $groupName = !empty($c->supplier_business_name) ? 'Corporate' : ($orders->count() >= 3 ? 'Wholesale' : 'Reseller');
            }
            $c->segment_label = $groupName;
            $c->orders_count = $orders->count();
            $c->last_order_no = $lastOrder ? $lastOrder->invoice_no : '-';
            $c->owner_name = $owners[$c->created_by] ?? 'Team';
            $c->buyer_status = ($c->contact_status ?? 'active') === 'inactive' ? 'Inactive' : 'Active';
            return $c;
        });

        $kpi = [
            'active_buyers' => $enriched->where('buyer_status', 'Active')->count(),
            'wholesale' => $enriched->filter(fn($c) => stripos($c->segment_label, 'wholesale') !== false)->count(),
            'corporate' => $enriched->filter(fn($c) => stripos($c->segment_label, 'corporate') !== false)->count(),
            'repeat_buyers' => $enriched->filter(fn($c) => $c->orders_count >= 2)->count(),
        ];

        $segmentCounts = [
            'Wholesale' => $kpi['wholesale'],
            'Corporate' => $kpi['corporate'],
            'Reseller' => max(0, $enriched->count() - $kpi['wholesale'] - $kpi['corporate']),
        ];

        $buyers = $enriched->filter(function ($c) use ($q, $segmentFilter, $statusFilter) {
            if ($segmentFilter !== '' && stripos($c->segment_label, $segmentFilter) === false) return false;
            if ($statusFilter !== '' && strcasecmp($c->buyer_status, $statusFilter) !== 0) return false;
            if ($q !== '') {
                $hay = strtolower(($c->name ?? '').' '.($c->supplier_business_name ?? '').' '.($c->city ?? '').' '.$c->last_order_no);
                if (strpos($hay, strtolower($q)) === false) return false;
            }
            return true;
        })->values();

        $selectedBuyerId = (int) $request->input('buyer_id', optional($buyers->first())->id);
        $selectedBuyer = $enriched->firstWhere('id', $selectedBuyerId) ?: $buyers->first();
        $selectedOrders = $selectedBuyer ? $salesByContact->get($selectedBuyer->id, collect())->take(8) : collect();

        return view('ecommerce.crm.buyers', compact(
            'buyers', 'owners', 'kpi', 'segmentCounts', 'selectedBuyer', 'selectedOrders', 'q', 'segmentFilter', 'statusFilter'
        ));
    }

    /**
     * 03. Follow-up & Tasks
     */
    public function followups(Request $request)
    {
        $business_id = $this->getBusinessId($request);
        $owners = $this->getOwnersMap($business_id);
        $buyersList = Contact::where('business_id', $business_id)->whereIn('type', ['customer', 'both'])->orderBy('name')->pluck('name', 'id')->toArray();

        $allTasks = Schema::hasTable('ecom_crm_followups')
            ? DB::table('ecom_crm_followups')->where('business_id', $business_id)->orderBy('due_at')->get()
            : collect();

        $todayStr = Carbon::today()->toDateString();
        $now = Carbon::now();

        $enriched = $allTasks->map(function ($t) use ($todayStr, $now) {
            $isDone = strcasecmp((string) $t->status, 'Completed') === 0;
            $dueObj = !empty($t->due_at) ? Carbon::parse($t->due_at) : null;
            $t->computed_status = $isDone
                ? 'Completed'
                : ($dueObj && $dueObj->lt($now->copy()->startOfDay()) ? 'Overdue' : 'Open');
            $t->is_due_today = $dueObj && $dueObj->toDateString() === $todayStr;
            $t->is_completed_today = $isDone && !empty($t->completed_at) && Carbon::parse($t->completed_at)->toDateString() === $todayStr;
            $t->is_upcoming = !$isDone && $dueObj && $dueObj->toDateString() > $todayStr;
            return $t;
        });

        $kpi = [
            'due_today' => $enriched->where('is_due_today', true)->where('computed_status', '!=', 'Completed')->count(),
            'overdue' => $enriched->where('computed_status', 'Overdue')->count(),
            'completed_today' => $enriched->where('is_completed_today', true)->count(),
            'upcoming' => $enriched->where('is_upcoming', true)->count(),
        ];

        $q = trim((string) $request->input('q', ''));
        $status = trim((string) $request->input('status', ''));
        $owner = trim((string) $request->input('owner', ''));
        $priority = trim((string) $request->input('priority', ''));

        $tasks = $enriched->filter(function ($t) use ($q, $status, $owner, $priority) {
            if ($status !== '' && strcasecmp($t->computed_status, $status) !== 0) return false;
            if ($owner !== '' && (string) ($t->owner_id ?? '') !== $owner) return false;
            if ($priority !== '' && strcasecmp((string) $t->priority, $priority) !== 0) return false;
            if ($q !== '') {
                $hay = strtolower($t->title.' '.($t->buyer_name ?? ''));
                if (strpos($hay, strtolower($q)) === false) return false;
            }
            return true;
        })->values();

        $todaysAgenda = $enriched->where('is_due_today', true)->values();
        $overdueByOwner = $enriched->where('computed_status', 'Overdue')
            ->groupBy('owner_id')
            ->map(function ($grp, $oid) use ($owners) {
                return ['owner' => $owners[$oid] ?? 'Unassigned', 'count' => $grp->count()];
            })
            ->sortByDesc('count')
            ->values();

        return view('ecommerce.crm.followups', compact(
            'tasks', 'owners', 'buyersList', 'kpi', 'todaysAgenda', 'overdueByOwner', 'q', 'status', 'owner', 'priority'
        ));
    }

    public function storeFollowup(Request $request)
    {
        $business_id = $this->getBusinessId($request);
        $request->validate(['title' => 'required|string|max:191']);

        if (Schema::hasTable('ecom_crm_followups')) {
            $contactId = $request->filled('contact_id') ? (int) $request->input('contact_id') : null;
            $buyerName = trim((string) $request->input('buyer_name', ''));
            if ($contactId && $buyerName === '') {
                $buyerName = (string) Contact::where('id', $contactId)->value('name');
            }
            DB::table('ecom_crm_followups')->insert([
                'business_id' => $business_id,
                'title' => trim($request->input('title')),
                'buyer_name' => $buyerName,
                'contact_id' => $contactId,
                'due_at' => $request->input('due_at') ?: now()->addHours(2),
                'owner_id' => $request->filled('owner_id') ? (int) $request->input('owner_id') : auth()->id(),
                'priority' => $request->input('priority', 'Normal'),
                'status' => 'Open',
                'notes' => trim((string) $request->input('notes', '')),
                'created_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return redirect()->route('ecommerce.followups')->with('status', ['success' => 1, 'msg' => 'Follow-up task created.']);
    }

    public function toggleFollowup(Request $request, int $id)
    {
        $business_id = $this->getBusinessId($request);
        if (Schema::hasTable('ecom_crm_followups')) {
            $row = DB::table('ecom_crm_followups')->where('business_id', $business_id)->where('id', $id)->first();
            if ($row) {
                $makeDone = strcasecmp((string) $row->status, 'Completed') !== 0;
                DB::table('ecom_crm_followups')->where('id', $id)->update([
                    'status' => $makeDone ? 'Completed' : 'Open',
                    'completed_at' => $makeDone ? now() : null,
                    'updated_at' => now(),
                ]);
            }
        }

        return redirect()->route('ecommerce.followups')->with('status', ['success' => 1, 'msg' => 'Task status updated.']);
    }

    /**
     * 04. Product & Artisan Link
     */
    public function productArtisan(Request $request)
    {
        $business_id = $this->getBusinessId($request);
        $owners = $this->getOwnersMap($business_id);

        $productsRaw = Product::with(['unit'])
            ->where('business_id', $business_id)
            ->orderByDesc('id')
            ->get();

        $stockByProduct = DB::table('variation_location_details as vld')
            ->join('variations as v', 'v.id', '=', 'vld.variation_id')
            ->whereIn('v.product_id', $productsRaw->pluck('id')->all() ?: [0])
            ->groupBy('v.product_id')
            ->select('v.product_id', DB::raw('SUM(vld.qty_available) as qty'))
            ->pluck('qty', 'v.product_id')
            ->toArray();

        $artisanLinks = Schema::hasTable('ecom_crm_product_artisans')
            ? DB::table('ecom_crm_product_artisans')->where('business_id', $business_id)->get()->keyBy('product_id')
            : collect();

        $enriched = $productsRaw->map(function ($p) use ($stockByProduct, $artisanLinks) {
            $link = $artisanLinks->get($p->id);
            $avail = (float) ($stockByProduct[$p->id] ?? 0);
            $reserved = (int) ($link->reserved_qty ?? 0);
            $p->available_qty = $avail;
            $p->reserved_qty = $reserved;
            $p->artisan_group = $link->artisan_group ?? null;
            $p->lead_time_days = $link->lead_time_days ?? null;
            $p->readiness_status = $link->readiness_status ?? 'Readiness confirmation pending';
            $p->unit_short = optional($p->unit)->short_name ?: 'pcs';
            $p->is_low_stock = $avail <= max(5, (float) ($p->alert_quantity ?? 5));
            $p->is_at_risk = $reserved > $avail;
            return $p;
        });

        $kpi = [
            'catalogue_products' => $enriched->count(),
            'links_pending' => $enriched->filter(fn($p) => empty($p->artisan_group))->count(),
            'low_stock' => $enriched->where('is_low_stock', true)->count(),
            'orders_at_risk' => $enriched->where('is_at_risk', true)->count(),
        ];

        $q = trim((string) $request->input('q', ''));
        $status = trim((string) $request->input('status', ''));

        $products = $enriched->filter(function ($p) use ($q, $status) {
            if ($status === 'linked' && empty($p->artisan_group)) return false;
            if ($status === 'pending' && !empty($p->artisan_group)) return false;
            if ($status === 'low_stock' && !$p->is_low_stock) return false;
            if ($q !== '') {
                $hay = strtolower($p->name.' '.$p->sku.' '.($p->artisan_group ?? ''));
                if (strpos($hay, strtolower($q)) === false) return false;
            }
            return true;
        })->values();

        $featured = $products->first(fn($p) => !empty($p->artisan_group)) ?: $products->first();

        return view('ecommerce.crm.product_artisan', compact(
            'products', 'productsRaw', 'owners', 'kpi', 'featured', 'q', 'status'
        ));
    }

    public function storeProductArtisan(Request $request)
    {
        $business_id = $this->getBusinessId($request);
        $request->validate([
            'product_id' => 'required|integer',
            'artisan_group' => 'required|string|max:120',
        ]);

        if (Schema::hasTable('ecom_crm_product_artisans')) {
            DB::table('ecom_crm_product_artisans')->updateOrInsert(
                ['business_id' => $business_id, 'product_id' => (int) $request->input('product_id')],
                [
                    'artisan_group' => trim($request->input('artisan_group')),
                    'reserved_qty' => max(0, (int) $request->input('reserved_qty', 0)),
                    'lead_time_days' => $request->filled('lead_time_days') ? (int) $request->input('lead_time_days') : null,
                    'readiness_status' => trim((string) $request->input('readiness_status', 'Ready')),
                    'owner_id' => auth()->id(),
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        return redirect()->route('ecommerce.product-artisan')->with('status', ['success' => 1, 'msg' => 'Artisan link saved.']);
    }

    /**
     * 05. Catalogue & Samples
     */
    public function catalogueSamples(Request $request)
    {
        $business_id = $this->getBusinessId($request);
        $owners = $this->getOwnersMap($business_id);

        $all = Schema::hasTable('ecom_crm_samples')
            ? DB::table('ecom_crm_samples')->where('business_id', $business_id)->orderByDesc('id')->get()
            : collect();

        $kpi = [
            'catalogues_shared' => $all->count(),
            'in_transit' => $all->where('status', 'In Transit')->count(),
            'feedback_due' => $all->where('status', 'Feedback Due')->count(),
            'converted' => $all->where('status', 'Converted')->count(),
        ];

        $channels = ['App', 'WhatsApp', 'Exhibitions', 'Referrals'];
        $byChannel = [];
        foreach ($channels as $ch) {
            $byChannel[$ch] = $all->filter(fn($r) => strcasecmp((string) $r->channel, $ch) === 0)->count();
        }

        $q = trim((string) $request->input('q', ''));
        $status = trim((string) $request->input('status', ''));
        $channel = trim((string) $request->input('channel', ''));

        $samples = $all->filter(function ($r) use ($q, $status, $channel) {
            if ($status !== '' && strcasecmp((string) $r->status, $status) !== 0) return false;
            if ($channel !== '' && strcasecmp((string) $r->channel, $channel) !== 0) return false;
            if ($q !== '') {
                $hay = strtolower($r->reference_code.' '.$r->buyer_name.' '.$r->item_name.' '.($r->tracking_no ?? ''));
                if (strpos($hay, strtolower($q)) === false) return false;
            }
            return true;
        })->values();

        $feedbackDueList = $all->where('status', 'Feedback Due')->take(6)->values();

        return view('ecommerce.crm.catalogue_samples', compact(
            'samples', 'owners', 'kpi', 'byChannel', 'feedbackDueList', 'q', 'status', 'channel'
        ));
    }

    public function storeSample(Request $request)
    {
        $business_id = $this->getBusinessId($request);
        $request->validate([
            'buyer_name' => 'required|string|max:191',
            'item_name' => 'required|string|max:191',
        ]);

        if (Schema::hasTable('ecom_crm_samples')) {
            $nextNum = (int) DB::table('ecom_crm_samples')->where('business_id', $business_id)->count() + 101;
            $prefix = $request->input('status') === 'Catalogue Shared' ? 'AT-C' : 'AT-S';
            DB::table('ecom_crm_samples')->insert([
                'business_id' => $business_id,
                'reference_code' => $prefix.$nextNum,
                'buyer_name' => trim($request->input('buyer_name')),
                'item_name' => trim($request->input('item_name')),
                'channel' => $request->input('channel', 'WhatsApp'),
                'sent_date' => $request->input('sent_date') ?: Carbon::today()->toDateString(),
                'tracking_no' => trim((string) $request->input('tracking_no', '')),
                'status' => $request->input('status', 'In Transit'),
                'owner_id' => $request->filled('owner_id') ? (int) $request->input('owner_id') : auth()->id(),
                'created_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return redirect()->route('ecommerce.catalogue-samples')->with('status', ['success' => 1, 'msg' => 'Catalogue / Sample entry added.']);
    }

    public function recordSampleFeedback(Request $request, int $id)
    {
        $business_id = $this->getBusinessId($request);
        if (Schema::hasTable('ecom_crm_samples')) {
            DB::table('ecom_crm_samples')
                ->where('business_id', $business_id)
                ->where('id', $id)
                ->update([
                    'feedback' => trim((string) $request->input('feedback', '')),
                    'status' => $request->input('status', 'Converted'),
                    'updated_at' => now(),
                ]);
        }

        return redirect()->route('ecommerce.catalogue-samples')->with('status', ['success' => 1, 'msg' => 'Sample feedback recorded.']);
    }

    /**
     * 06. Quotation & Approval
     */
    public function quotations(Request $request)
    {
        $business_id = $this->getBusinessId($request);
        $owners = $this->getOwnersMap($business_id);

        $allQuotes = Transaction::with(['contact'])
            ->where('business_id', $business_id)
            ->where('type', 'sell')
            ->whereIn('status', ['draft', 'quotation'])
            ->orderByDesc('transaction_date')
            ->limit(100)
            ->get();

        $kpi = [
            'draft_quotes' => $allQuotes->where('status', 'draft')->count(),
            'awaiting_approval' => $allQuotes->filter(fn($t) => (float) ($t->discount_amount ?? 0) > 0 && $t->status === 'quotation')->count(),
            'quotes_sent' => $allQuotes->where('status', 'quotation')->count(),
            'accepted_value' => (float) Transaction::where('business_id', $business_id)
                ->where('type', 'sell')
                ->where('status', 'final')
                ->whereMonth('transaction_date', now()->month)
                ->whereYear('transaction_date', now()->year)
                ->sum('final_total'),
        ];

        $q = trim((string) $request->input('q', ''));
        $status = trim((string) $request->input('status', ''));

        $quotes = $allQuotes->filter(function ($t) use ($q, $status) {
            if ($status !== '' && strcasecmp((string) $t->status, $status) !== 0) return false;
            if ($q !== '') {
                $hay = strtolower(($t->invoice_no ?? '').' '.(optional($t->contact)->name ?? ''));
                if (strpos($hay, strtolower($q)) === false) return false;
            }
            return true;
        })->values();

        $approvalQueue = $allQuotes->filter(fn($t) => (float) ($t->discount_amount ?? 0) > 0)->take(3)->values();
        $expiringQuotes = $allQuotes->take(5)->values();

        return view('ecommerce.crm.quotations', compact(
            'quotes', 'owners', 'kpi', 'approvalQueue', 'expiringQuotes', 'q', 'status'
        ));
    }

    /**
     * 07. Sales Order Tracking
     */
    public function salesOrders(Request $request)
    {
        $business_id = $this->getBusinessId($request);
        $owners = $this->getOwnersMap($business_id);

        $allOrders = Transaction::with(['contact', 'sell_lines'])
            ->where('business_id', $business_id)
            ->whereIn('type', ['sales_order', 'sell'])
            ->whereIn('status', ['ordered', 'partial', 'completed', 'final'])
            ->orderByDesc('transaction_date')
            ->limit(100)
            ->get();

        $kpi = [
            'confirmed' => $allOrders->count(),
            'in_preparation' => $allOrders->filter(fn($o) => in_array(strtolower((string) $o->shipping_status), ['', 'ordered', 'packed'], true))->count(),
            'ready_to_dispatch' => $allOrders->filter(fn($o) => strtolower((string) $o->shipping_status) === 'packed')->count(),
            'at_risk' => $allOrders->filter(fn($o) => strtolower((string) $o->payment_status) === 'due' && strtolower((string) $o->shipping_status) !== 'delivered')->count(),
        ];

        $q = trim((string) $request->input('q', ''));
        $status = trim((string) $request->input('status', ''));

        $orders = $allOrders->filter(function ($o) use ($q, $status) {
            if ($status !== '' && strcasecmp((string) ($o->shipping_status ?: $o->status), $status) !== 0) return false;
            if ($q !== '') {
                $hay = strtolower(($o->invoice_no ?? '').' '.(optional($o->contact)->name ?? '').' '.($o->ref_no ?? ''));
                if (strpos($hay, strtolower($q)) === false) return false;
            }
            return true;
        })->values();

        $ordersAtRisk = $allOrders->filter(fn($o) => strtolower((string) $o->payment_status) !== 'paid')->take(4)->values();
        $handoverList = $allOrders->take(6)->values();

        return view('ecommerce.crm.sales_orders', compact(
            'orders', 'owners', 'kpi', 'ordersAtRisk', 'handoverList', 'q', 'status'
        ));
    }

    /**
     * 08. Dispatch & Delivery
     */
    public function dispatchBoard(Request $request)
    {
        $business_id = $this->getBusinessId($request);
        $owners = $this->getOwnersMap($business_id);

        $allShipments = Transaction::with(['contact', 'sell_lines.product'])
            ->where('business_id', $business_id)
            ->where('type', 'sell')
            ->where('status', 'final')
            ->orderByDesc('transaction_date')
            ->limit(100)
            ->get();

        $todayStr = Carbon::today()->toDateString();
        $kpi = [
            'ready_to_ship' => $allShipments->filter(fn($s) => in_array(strtolower((string) $s->shipping_status), ['', 'ordered', 'packed'], true))->count(),
            'in_transit' => $allShipments->filter(fn($s) => strtolower((string) $s->shipping_status) === 'shipped')->count(),
            'delivered_today' => $allShipments->filter(fn($s) => strtolower((string) $s->shipping_status) === 'delivered' && Carbon::parse($s->updated_at)->toDateString() === $todayStr)->count(),
            'exceptions' => $allShipments->filter(fn($s) => strtolower((string) $s->shipping_status) === 'cancelled')->count(),
        ];

        $q = trim((string) $request->input('q', ''));
        $status = trim((string) $request->input('status', ''));

        $shipments = $allShipments->filter(function ($s) use ($q, $status) {
            if ($status !== '' && strcasecmp((string) ($s->shipping_status ?: 'ordered'), $status) !== 0) return false;
            if ($q !== '') {
                $hay = strtolower(($s->invoice_no ?? '').' '.($s->shipping_details ?? '').' '.(optional($s->contact)->name ?? ''));
                if (strpos($hay, strtolower($q)) === false) return false;
            }
            return true;
        })->values();

        $dispatchSchedule = $allShipments->filter(fn($s) => in_array(strtolower((string) $s->shipping_status), ['', 'ordered', 'packed'], true))->take(6)->values();
        $delayedCount = $allShipments->filter(fn($s) => strtolower((string) $s->shipping_status) === 'shipped' && Carbon::parse($s->transaction_date)->lt(Carbon::now()->subDays(5)))->count();
        $reattemptCount = $kpi['exceptions'];

        return view('ecommerce.crm.dispatch', compact(
            'shipments', 'owners', 'kpi', 'dispatchSchedule', 'delayedCount', 'reattemptCount', 'q', 'status'
        ));
    }

    public function updateDispatchStatus(Request $request, int $id)
    {
        $business_id = $this->getBusinessId($request);
        $tx = Transaction::where('business_id', $business_id)->findOrFail($id);
        $tx->shipping_status = $request->input('shipping_status', 'shipped');
        if ($request->filled('shipping_details')) {
            $tx->shipping_details = $request->input('shipping_details');
        }
        $tx->save();

        return redirect()->route('ecommerce.dispatch')->with('status', ['success' => 1, 'msg' => 'Shipment status updated.']);
    }

    /**
     * 09. Payments & Collections
     */
    public function payments(Request $request)
    {
        $business_id = $this->getBusinessId($request);
        $owners = $this->getOwnersMap($business_id);

        $period = $request->input('period', 'this_month');
        $txQ = Transaction::with(['contact', 'payment_lines'])
            ->where('business_id', $business_id)
            ->where('type', 'sell')
            ->where('status', 'final')
            ->orderByDesc('transaction_date');

        if ($period === 'this_month') {
            $txQ->whereMonth('transaction_date', now()->month)->whereYear('transaction_date', now()->year);
        } elseif ($period === 'last_30') {
            $txQ->where('transaction_date', '>=', now()->subDays(30));
        }

        $allInvoices = $txQ->limit(150)->get()->map(function ($inv) {
            $received = (float) $inv->payment_lines->sum('amount');
            $balance = max(0, (float) $inv->final_total - $received);
            $dueDate = Carbon::parse($inv->transaction_date)->addDays(max(7, (int) ($inv->pay_term_number ?: 15)));
            $isOverdue = $balance > 0.01 && $dueDate->lt(Carbon::today());
            $inv->received_amt = $received;
            $inv->balance_amt = $balance;
            $inv->due_date_obj = $dueDate;
            $inv->collection_status = $balance <= 0.01 ? 'Paid' : ($isOverdue ? 'Overdue' : ($received > 0 ? 'Part Paid' : 'Due'));
            return $inv;
        });

        $invoicedTotal = (float) $allInvoices->sum('final_total');
        $collectedTotal = (float) $allInvoices->sum('received_amt');
        $outstandingTotal = (float) $allInvoices->sum('balance_amt');
        $overdueTotal = (float) $allInvoices->where('collection_status', 'Overdue')->sum('balance_amt');
        $notDueTotal = max(0, $outstandingTotal - $overdueTotal);

        $kpi = [
            'invoiced' => $invoicedTotal,
            'collected' => $collectedTotal,
            'outstanding' => $outstandingTotal,
            'overdue' => $overdueTotal,
            'not_due' => $notDueTotal,
        ];

        $q = trim((string) $request->input('q', ''));
        $status = trim((string) $request->input('status', ''));

        $invoices = $allInvoices->filter(function ($inv) use ($q, $status) {
            if ($status !== '' && strcasecmp($inv->collection_status, $status) !== 0) return false;
            if ($q !== '') {
                $hay = strtolower(($inv->invoice_no ?? '').' '.(optional($inv->contact)->name ?? ''));
                if (strpos($hay, strtolower($q)) === false) return false;
            }
            return true;
        })->values();

        $followUps = $allInvoices->filter(fn($inv) => $inv->balance_amt > 0.01)->take(6)->values();

        return view('ecommerce.crm.payments', compact(
            'invoices', 'owners', 'kpi', 'followUps', 'q', 'status', 'period'
        ));
    }

    /**
     * 10. Returns & Repeat Sales
     */
    public function returns(Request $request)
    {
        $business_id = $this->getBusinessId($request);
        $owners = $this->getOwnersMap($business_id);

        $allReturns = Schema::hasTable('ecom_crm_returns')
            ? DB::table('ecom_crm_returns')->where('business_id', $business_id)->orderByDesc('id')->get()
            : collect();

        $repeatOpps = Transaction::with(['contact', 'sell_lines.product'])
            ->where('business_id', $business_id)
            ->where('type', 'sell')
            ->where('status', 'final')
            ->whereNotNull('contact_id')
            ->orderByDesc('transaction_date')
            ->limit(30)
            ->get()
            ->unique('contact_id')
            ->take(5)
            ->values();

        $kpi = [
            'open_returns' => $allReturns->where('status', '!=', 'Closed')->count(),
            'refunds_pending' => $allReturns->where('resolution', 'Refund')->where('status', '!=', 'Closed')->count(),
            'replacement_due' => $allReturns->where('resolution', 'Replacement')->where('status', '!=', 'Closed')->count(),
            'reorder_leads' => $repeatOpps->count(),
        ];

        $q = trim((string) $request->input('q', ''));
        $status = trim((string) $request->input('status', ''));

        $returns = $allReturns->filter(function ($r) use ($q, $status) {
            if ($status !== '' && strcasecmp((string) $r->status, $status) !== 0) return false;
            if ($q !== '') {
                $hay = strtolower($r->case_code.' '.($r->order_no ?? '').' '.$r->buyer_name.' '.$r->reason);
                if (strpos($hay, strtolower($q)) === false) return false;
            }
            return true;
        })->values();

        return view('ecommerce.crm.returns', compact(
            'returns', 'owners', 'kpi', 'repeatOpps', 'q', 'status'
        ));
    }

    public function storeReturn(Request $request)
    {
        $business_id = $this->getBusinessId($request);
        $request->validate([
            'buyer_name' => 'required|string|max:191',
            'reason' => 'required|string|max:191',
        ]);

        if (Schema::hasTable('ecom_crm_returns')) {
            $nextNum = (int) DB::table('ecom_crm_returns')->where('business_id', $business_id)->count() + 101;
            DB::table('ecom_crm_returns')->insert([
                'business_id' => $business_id,
                'case_code' => 'AT-R'.$nextNum,
                'order_no' => trim((string) $request->input('order_no', '')),
                'buyer_name' => trim($request->input('buyer_name')),
                'reason' => trim($request->input('reason')),
                'resolution' => $request->input('resolution', 'Replacement'),
                'status' => $request->input('status', 'Pending'),
                'amount' => (float) $request->input('amount', 0),
                'owner_id' => $request->filled('owner_id') ? (int) $request->input('owner_id') : auth()->id(),
                'created_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return redirect()->route('ecommerce.returns')->with('status', ['success' => 1, 'msg' => 'Return case created.']);
    }

    public function updateReturnStatus(Request $request, int $id)
    {
        $business_id = $this->getBusinessId($request);
        if (Schema::hasTable('ecom_crm_returns')) {
            DB::table('ecom_crm_returns')
                ->where('business_id', $business_id)
                ->where('id', $id)
                ->update([
                    'status' => $request->input('status', 'Closed'),
                    'updated_at' => now(),
                ]);
        }

        return redirect()->route('ecommerce.returns')->with('status', ['success' => 1, 'msg' => 'Return status updated.']);
    }
}
