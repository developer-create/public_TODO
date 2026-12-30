<?php

namespace App\Utils;

use App\ChecklistTrackerEntry;
use App\ProjectChecklist;
use App\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ChecklistTrackerUtil
{
    public static function tableReady(): bool
    {
        return Schema::hasTable('checklist_tracker_entries');
    }

    /**
     * Schema definitions for every dedicated Monthly Tracker page mapped to checklist tasks.
     */
    public static function definitions(): array
    {
        return [
            'onboarding-exit' => [
                'department' => 'HR',
                'title' => 'Onboarding & Exit Formalities Tracker',
                'subtitle' => 'Monthly new joiner onboarding, exit clearance & signed checklist tracker',
                'icon' => 'fa-user-check',
                'accent' => '#7c3aed',
                'parent_task_title' => 'Complete onboarding and exit formalities',
                'categories' => ['Onboarding', 'Exit Clearance', 'Rejoining'],
                'statuses' => ['Pending', 'In progress', 'Completed / Signed'],
                'fields' => [
                    'entry_date' => 'Join / Exit Date',
                    'title' => 'Employee Name & Code',
                    'category' => 'Type',
                    'sub_text' => 'Department / Role',
                    'reference_no' => 'Documents / Assets Returned',
                    'status' => 'Sign-off Status',
                    'amount' => 'F&F / Stipend (₹)',
                    'proof_url' => 'Signed Checklist Link',
                    'remarks' => 'HR Remarks',
                ],
                'live_source' => 'onboarding_exit',
            ],
            'engagement' => [
                'department' => 'HR',
                'title' => 'Employee Engagement Activity Register',
                'subtitle' => 'Monthly team events, celebrations, training sessions & participation tracker',
                'icon' => 'fa-smile-beam',
                'accent' => '#7c3aed',
                'parent_task_title' => 'Hold employee engagement activity',
                'categories' => ['Birthday / Celebration', 'Team Outing / Game', 'Training / Workshop', 'Festival / Cultural'],
                'statuses' => ['Planned', 'In progress', 'Done'],
                'fields' => [
                    'entry_date' => 'Activity Date',
                    'title' => 'Activity / Event Name',
                    'category' => 'Activity Type',
                    'qty_added' => 'Participants Count',
                    'amount' => 'Budget / Cost (₹)',
                    'status' => 'Status',
                    'proof_url' => 'Photos / Report Link',
                    'remarks' => 'Highlights & Feedback',
                ],
            ],
            'grocery-stationery' => [
                'department' => 'HR',
                'title' => 'Office Grocery & Stationery Stock Register',
                'subtitle' => 'Monthly pantry, tea/coffee, stationery opening/closing stock & expense register',
                'icon' => 'fa-boxes',
                'accent' => '#7c3aed',
                'parent_task_title' => 'Check grocery and stationery stock',
                'categories' => ['Grocery / Pantry', 'Stationery', 'Cleaning Supplies'],
                'statuses' => ['In Stock', 'Low Stock', 'Ordered / Restocked'],
                'is_stock' => true,
                'fields' => [
                    'entry_date' => 'Check Date',
                    'title' => 'Item Name',
                    'category' => 'Category',
                    'qty_opening' => 'Opening Qty',
                    'qty_added' => 'Purchased (+)',
                    'qty_used' => 'Used (-)',
                    'qty_closing' => 'Closing Stock',
                    'amount' => 'Purchase Cost (₹)',
                    'status' => 'Stock Status',
                    'remarks' => 'Vendor / Notes',
                ],
            ],
            'housekeeping' => [
                'department' => 'HR',
                'title' => 'Cleanliness & Washroom Inspection Log',
                'subtitle' => 'Weekly/monthly office floor, workstation, pantry & washroom hygiene inspections',
                'icon' => 'fa-broom',
                'accent' => '#7c3aed',
                'parent_task_title' => 'Inspect cleanliness and washrooms',
                'categories' => ['Washrooms', 'Workstations & Cabin', 'Pantry / Kitchen', 'Reception & Common Area'],
                'statuses' => ['Clean & OK', 'Needs Attention', 'Deep Clean Done'],
                'fields' => [
                    'entry_date' => 'Inspection Date',
                    'title' => 'Area / Zone Inspected',
                    'category' => 'Section',
                    'sub_text' => 'Inspected By',
                    'status' => 'Condition',
                    'proof_url' => 'Photo / Note Link',
                    'remarks' => 'Action Taken / Remarks',
                ],
            ],
            'utility-bills' => [
                'department' => 'Admin',
                'title' => 'Monthly Electricity, Internet & SIM Bills',
                'subtitle' => 'Track monthly utility bills, consumer/SIM numbers, payment status & receipts',
                'icon' => 'fa-bolt',
                'accent' => '#d97706',
                'parent_task_title' => 'Pay electricity, internet and SIM bills',
                'categories' => ['Electricity', 'Internet / Broadband', 'Corporate SIM'],
                'statuses' => ['Pending', 'In progress', 'Paid'],
                'fields' => [
                    'entry_date' => 'Bill / Due Date',
                    'category' => 'Utility Type',
                    'title' => 'Provider / Connection Name',
                    'reference_no' => 'Bill / Consumer / Mobile No.',
                    'amount' => 'Bill Amount (₹)',
                    'status' => 'Payment Status',
                    'proof_url' => 'Receipt Link',
                    'remarks' => 'UTR / Paid Date / Notes',
                ],
            ],
            'office-rent' => [
                'department' => 'Admin',
                'title' => 'Monthly Office Rent Payment Register',
                'subtitle' => 'Track office rent, TDS, landlord details & monthly payment records',
                'icon' => 'fa-building',
                'accent' => '#d97706',
                'parent_task_title' => 'Process office rent',
                'categories' => ['Main Office Rent', 'Annex / Studio Rent', 'Maintenance / CAM'],
                'statuses' => ['Pending', 'Processed', 'Paid'],
                'fields' => [
                    'entry_date' => 'Payment / Due Date',
                    'title' => 'Office / Landlord Name',
                    'category' => 'Rent Type',
                    'reference_no' => 'Payment Mode / UTR',
                    'amount' => 'Rent Amount (₹)',
                    'status' => 'Status',
                    'proof_url' => 'Payment Receipt Link',
                    'remarks' => 'Remarks',
                ],
            ],
            'subscriptions' => [
                'department' => 'Admin',
                'title' => 'Software & Subscriptions Renewal Tracker',
                'subtitle' => 'Monthly SaaS, domains, cloud hosting, AI tools & license renewals with invoices',
                'icon' => 'fa-sync-alt',
                'accent' => '#d97706',
                'parent_task_title' => 'Renew software and subscriptions',
                'categories' => ['Cloud / Hosting', 'Design / Video Tools', 'AI / Dev Tools', 'Domain / Email', 'CRM / Accounting'],
                'statuses' => ['Upcoming', 'Pending Renewal', 'Renewed'],
                'fields' => [
                    'entry_date' => 'Renewal Date',
                    'title' => 'Software / Tool Name',
                    'category' => 'Category',
                    'sub_text' => 'Seats / Plan / Owner',
                    'reference_no' => 'Invoice No.',
                    'amount' => 'Amount (₹)',
                    'status' => 'Status',
                    'proof_url' => 'Invoice Link',
                    'remarks' => 'Remarks',
                ],
            ],
            'safety-check' => [
                'department' => 'Admin',
                'title' => 'CCTV, Fire Extinguishers & First-Aid Inspection',
                'subtitle' => 'Monthly safety & compliance check register for cameras, fire safety & first-aid kits',
                'icon' => 'fa-shield-alt',
                'accent' => '#d97706',
                'parent_task_title' => 'Check CCTV, fire extinguishers and first-aid kit',
                'categories' => ['CCTV Cameras / DVR', 'Fire Extinguisher', 'First-Aid Kit', 'Emergency / Exit Sign'],
                'statuses' => ['Working & OK', 'Refill / Stock Needed', 'Repair Required'],
                'fields' => [
                    'entry_date' => 'Check Date',
                    'category' => 'Safety Equipment',
                    'title' => 'Location / Unit Details',
                    'qty_added' => 'Units Checked',
                    'sub_text' => 'Next Expiry / Service Date',
                    'status' => 'Condition',
                    'amount' => 'Refill / Service Cost (₹)',
                    'proof_url' => 'Inspection Photo Link',
                    'remarks' => 'Inspector & Findings',
                ],
            ],
            'petty-cash' => [
                'department' => 'Admin',
                'title' => 'Petty Cash & Office Expenses Reconciliation',
                'subtitle' => 'Monthly petty cash register tracking cash received vs vouchers & closing balance',
                'icon' => 'fa-wallet',
                'accent' => '#d97706',
                'parent_task_title' => 'Reconcile petty cash and office expenses',
                'categories' => ['Office Expense (-)', 'Conveyance / Courier (-)', 'Pantry / Refreshment (-)', 'Cash Replenished (+)'],
                'statuses' => ['Voucher Verified', 'Pending Voucher', 'Reconciled'],
                'is_petty_cash' => true,
                'fields' => [
                    'entry_date' => 'Date',
                    'reference_no' => 'Voucher No.',
                    'category' => 'Entry Type',
                    'title' => 'Expense / Cash Particular',
                    'amount' => 'Amount (₹)',
                    'status' => 'Verification',
                    'proof_url' => 'Voucher Scan Link',
                    'remarks' => 'Paid To / Notes',
                ],
            ],
            'pm-targets' => [
                'department' => 'Operations',
                'title' => 'Monthly PM Targets & Project Progress',
                'subtitle' => 'Monthly target sheet per Project Lead / Manager paired with live portal project completion',
                'icon' => 'fa-bullseye',
                'accent' => '#2563eb',
                'parent_task_title' => 'Set monthly targets for each PM',
                'categories' => ['Delivery Target', 'Client Milestone', 'Team Velocity', 'Revenue / Retention'],
                'statuses' => ['On Track', 'At Risk / Delayed', 'Achieved'],
                'fields' => [
                    'entry_date' => 'Target Deadline',
                    'sub_text' => 'PM / Team Lead Name',
                    'title' => 'Monthly Target / Deliverable',
                    'category' => 'Target Area',
                    'qty_added' => 'Target % / Tasks',
                    'status' => 'Progress Status',
                    'proof_url' => 'Tracker / Sheet Link',
                    'remarks' => 'Remarks',
                ],
                'live_source' => 'pm_projects',
            ],
            'pm-meetings' => [
                'department' => 'Operations',
                'title' => 'Daily PM Coordination Meeting Minutes',
                'subtitle' => 'Log daily standups, attendees, blockers & action items for Operations tracking',
                'icon' => 'fa-users-cog',
                'accent' => '#2563eb',
                'parent_task_title' => 'Daily PM coordination meeting',
                'categories' => ['Daily Standup', 'Weekly Review', 'Sprint / Milestone Sync', 'Leadership Escalation'],
                'statuses' => ['Held', 'Action Pending', 'Closed'],
                'fields' => [
                    'entry_date' => 'Meeting Date',
                    'title' => 'Agenda / Topics Covered',
                    'category' => 'Meeting Type',
                    'sub_text' => 'Attendees / PMs',
                    'qty_added' => 'Attendees Count',
                    'status' => 'Status',
                    'proof_url' => 'Minutes / Recording Link',
                    'remarks' => 'Key Decisions & Next Steps',
                ],
            ],
            'client-feedback' => [
                'department' => 'Operations',
                'title' => 'Client Feedback & Escalations Register',
                'subtitle' => 'Monthly log of client feedback, escalations, root causes & resolution tracking',
                'icon' => 'fa-comment-medical',
                'accent' => '#2563eb',
                'parent_task_title' => 'Record client feedback and escalations',
                'categories' => ['Client Escalation', 'Change Request', 'General Feedback', 'Positive Appreciation'],
                'statuses' => ['Open', 'In progress', 'Resolved'],
                'fields' => [
                    'entry_date' => 'Date Received',
                    'sub_text' => 'Client / Project Name',
                    'category' => 'Type',
                    'title' => 'Feedback / Escalation Summary',
                    'reference_no' => 'Owner / Assigned To',
                    'status' => 'Resolution Status',
                    'proof_url' => 'Email / Thread Link',
                    'remarks' => 'Action Taken & Outcome',
                ],
            ],
        ];
    }

    public static function getDefinition(string $slug): ?array
    {
        $defs = self::definitions();

        return $defs[$slug] ?? null;
    }

    /**
     * Load live ERP records for trackers that mirror existing portal tables (Onboarding/Exit, PM Projects).
     */
    public static function getLiveContextRows(string $slug, int $businessId, string $periodKey): array
    {
        if (! preg_match('/^\d{4}-\d{2}$/', $periodKey)) {
            $periodKey = Carbon::today()->format('Y-m');
        }
        $monthStart = Carbon::createFromFormat('Y-m-d', $periodKey . '-01')->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        if ($slug === 'onboarding-exit') {
            $joiners = User::where('business_id', $businessId)
                ->whereNull('deleted_at')
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->orderByDesc('created_at')
                ->get(['id', 'surname', 'first_name', 'last_name', 'created_at', 'status']);

            $exits = Schema::hasTable('employee_exits')
                ? DB::table('employee_exits')
                    ->leftJoin('users', 'employee_exits.user_id', '=', 'users.id')
                    ->where('employee_exits.business_id', $businessId)
                    ->where(function ($q) use ($monthStart, $monthEnd) {
                        $q->whereBetween('employee_exits.last_working_day', [$monthStart->toDateString(), $monthEnd->toDateString()])
                            ->orWhereBetween('employee_exits.created_at', [$monthStart, $monthEnd]);
                    })
                    ->select('employee_exits.*', 'users.first_name', 'users.last_name')
                    ->get()
                : collect();

            $rejoinings = Schema::hasTable('employee_rejoinings')
                ? DB::table('employee_rejoinings')
                    ->leftJoin('users', 'employee_rejoinings.user_id', '=', 'users.id')
                    ->where('employee_rejoinings.business_id', $businessId)
                    ->where(function ($q) use ($monthStart, $monthEnd) {
                        $q->whereBetween('employee_rejoinings.rejoining_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                            ->orWhereBetween('employee_rejoinings.created_at', [$monthStart, $monthEnd]);
                    })
                    ->select('employee_rejoinings.*', 'users.first_name', 'users.last_name')
                    ->get()
                : collect();

            return compact('joiners', 'exits', 'rejoinings');
        }

        if ($slug === 'pm-targets' && class_exists(ProjectChecklist::class)) {
            $projects = ProjectChecklist::where('business_id', $businessId)
                ->whereNull('deleted_at')
                ->with(['projectLead', 'tasks'])
                ->orderByDesc('updated_at')
                ->limit(40)
                ->get()
                ->map(function ($p) {
                    $total = $p->tasks ? $p->tasks->count() : 0;
                    $done = $total > 0 ? $p->tasks->where('status', 1)->count() : 0;
                    $statusInfo = method_exists($p, 'getProjectStatus') ? $p->getProjectStatus() : ['status' => '-'];

                    return [
                        'id' => $p->id,
                        'code' => $p->project_code,
                        'name' => $p->project_name,
                        'lead' => $p->projectLead ? trim(($p->projectLead->first_name ?? '') . ' ' . ($p->projectLead->last_name ?? '')) : '-',
                        'total_tasks' => $total,
                        'done_tasks' => $done,
                        'progress' => $total > 0 ? round(($done / $total) * 100) : 0,
                        'status' => $statusInfo['status'] ?? '-',
                    ];
                });

            return ['projects' => $projects];
        }

        return [];
    }

    /**
     * Compute monthly summary metrics for a tracker (total count, sum amount, stock/petty cash balance).
     */
    public static function summarizeEntries(string $slug, $entries): array
    {
        $def = self::getDefinition($slug) ?? [];
        $count = $entries->count();
        $totalAmount = 0.0;
        $cashIn = 0.0;
        $cashOut = 0.0;
        $participantsOrUnits = (float) $entries->sum(fn ($e) => (float) ($e->qty_added ?? 0));

        if (! empty($def['is_petty_cash'])) {
            foreach ($entries as $e) {
                $amt = (float) ($e->amount ?? 0);
                if (str_contains((string) $e->category, 'Replenished') || str_contains((string) $e->category, '(+)')) {
                    $cashIn += $amt;
                } else {
                    $cashOut += $amt;
                }
            }
            $totalAmount = $cashOut;
        } else {
            $totalAmount = (float) $entries->sum(fn ($e) => (float) ($e->amount ?? 0));
        }

        return [
            'count' => $count,
            'total_amount' => $totalAmount,
            'cash_in' => $cashIn,
            'cash_out' => $cashOut,
            'petty_balance' => $cashIn - $cashOut,
            'qty_sum' => $participantsOrUnits,
            'done_count' => $entries->filter(function ($e) {
                $st = mb_strtolower((string) ($e->status ?? ''));

                return str_contains($st, 'done')
                    || str_contains($st, 'paid')
                    || str_contains($st, 'renewed')
                    || str_contains($st, 'completed')
                    || str_contains($st, 'clean')
                    || str_contains($st, 'working')
                    || str_contains($st, 'resolved')
                    || str_contains($st, 'reconciled')
                    || str_contains($st, 'achieved');
            })->count(),
        ];
    }
}
