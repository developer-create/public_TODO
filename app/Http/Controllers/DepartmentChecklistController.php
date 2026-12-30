<?php

namespace App\Http\Controllers;

use App\ChecklistTrackerEntry;
use App\CombinedMonthlyReport;
use App\DepartmentChecklist;
use App\DepartmentChecklistLog;
use App\Exports\DepartmentChecklistWorkbookExport;
use App\Notifications\PortalActivityNotification;
use App\User;
use App\Utils\ChecklistTrackerUtil;
use App\Utils\DepartmentChecklistUtil;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;

class DepartmentChecklistController extends Controller
{
    private function currentBusinessId(): int
    {
        return (int) (request()->session()->get('user.business_id') ?: auth()->user()->business_id);
    }

    private function ensureAnyAccess(): void
    {
        if (! DepartmentChecklistUtil::userCanAnyChecklistAccess(auth()->user(), $this->currentBusinessId())) {
            abort(403, 'Unauthorized action.');
        }
    }

    private function activeUsersList(int $businessId)
    {
        return User::where('business_id', $businessId)
            ->whereNull('deleted_at')
            ->where('status', 'active')
            ->orderBy('first_name')
            ->get()
            ->mapWithKeys(function ($u) {
                $name = trim(($u->surname ?? '') . ' ' . ($u->first_name ?? '') . ' ' . ($u->last_name ?? ''));

                return [$u->id => $name !== '' ? $name : $u->username];
            });
    }

    private function businessRolesList(int $businessId): array
    {
        $dbRoles = Role::where('business_id', $businessId)
            ->pluck('name')
            ->map(fn ($name) => trim(preg_replace('/#\d+$/', '', (string) $name)))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $hrmDesignations = \App\Category::where('business_id', $businessId)
            ->where('category_type', 'hrm_designation')
            ->pluck('name')
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $merged = array_values(array_unique(array_merge(
            DepartmentChecklist::DEFAULT_ASSIGNEE_ROLES,
            $hrmDesignations,
            $dbRoles
        )));
        sort($merged);

        return array_combine($merged, $merged);
    }

    private function approverRolesList(int $businessId): array
    {
        $dbRoles = Role::where('business_id', $businessId)
            ->pluck('name')
            ->map(fn ($name) => trim(preg_replace('/#\d+$/', '', (string) $name)))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $merged = array_values(array_unique(array_merge(DepartmentChecklist::DEFAULT_APPROVER_ROLES, $dbRoles)));
        sort($merged);

        return array_combine($merged, $merged);
    }

    /**
     * List all visible checklists across HR, Admin, Operations.
     */
    public function index(Request $request)
    {
        $this->ensureAnyAccess();
        $businessId = $this->currentBusinessId();
        $currentUser = auth()->user();

        if (! DepartmentChecklistUtil::tablesReady()) {
            return redirect()->back()->with('status', [
                'success' => 0,
                'msg' => 'Checklist tables are not migrated yet. Please run php artisan migrate.',
            ]);
        }

        $period = trim((string) $request->input('period', Carbon::today()->format('Y-m')));
        if (! preg_match('/^\d{4}-\d{2}$/', $period)) {
            $period = Carbon::today()->format('Y-m');
        }

        // Automatically initialize this month's checklist cycle (rollover custom tasks + Excel master templates)
        DepartmentChecklistUtil::ensureMonthInitialized($businessId, $period, (int) $currentUser->id);

        // Dispatch once-a-day database alerts for items due today or overdue
        DepartmentChecklistUtil::dispatchDueRemindersForUser($currentUser, $businessId);

        $query = DepartmentChecklist::where('business_id', $businessId)
            ->whereNull('deleted_at')
            ->where('period_key', $period)
            ->with(['assignedUser', 'assignedUsers', 'approverUser', 'createdByUser'])
            ->orderByRaw("FIELD(department, 'HR', 'Admin', 'Operations')")
            ->orderBy('task_no', 'asc')
            ->orderBy('due_date', 'asc')
            ->orderBy('id', 'desc');

        DepartmentChecklistUtil::applyVisibilityScope($query, $currentUser, $businessId);

        if ($request->filled('department') && in_array($request->input('department'), DepartmentChecklist::DEPARTMENTS, true)) {
            $query->where('department', $request->input('department'));
        }
        if ($request->filled('frequency') && in_array($request->input('frequency'), DepartmentChecklist::FREQUENCIES, true)) {
            $query->where('frequency', $request->input('frequency'));
        }
        if ($request->filled('status') && in_array($request->input('status'), DepartmentChecklist::STATUSES, true)) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('approval_status') && in_array($request->input('approval_status'), DepartmentChecklist::APPROVAL_STATUSES, true)) {
            $query->where('approval_status', $request->input('approval_status'));
        }
        if ($request->filled('priority') && in_array($request->input('priority'), DepartmentChecklist::PRIORITIES, true)) {
            $query->where('priority', $request->input('priority'));
        }
        if ($request->filled('assigned_user_id')) {
            $filterUid = (int) $request->input('assigned_user_id');
            $query->where(function ($q) use ($filterUid) {
                $q->where('assigned_user_id', $filterUid)
                    ->orWhereHas('assignedUsers', fn ($uq) => $uq->where('users.id', $filterUid));
            });
        }
        if ($request->filled('assignee_role')) {
            $query->where('assignee_role', $request->input('assignee_role'));
        }

        $checklists = $query->get();

        // Unfiltered-by-tab summary metrics for the selected month & user scope
        $summaryQuery = DepartmentChecklist::where('business_id', $businessId)
            ->whereNull('deleted_at')
            ->where('period_key', $period);
        DepartmentChecklistUtil::applyVisibilityScope($summaryQuery, $currentUser, $businessId);
        $summaryItems = $summaryQuery->get();

        $totalCount = $summaryItems->count();
        $doneCount = $summaryItems->where('status', 'Done')->count();
        $hrItems = $summaryItems->where('department', 'HR');
        $adminItems = $summaryItems->where('department', 'Admin');
        $opsItems = $summaryItems->where('department', 'Operations');

        $stats = [
            'total' => $totalCount,
            'hr' => $hrItems->count(),
            'hr_done' => $hrItems->where('status', 'Done')->count(),
            'admin' => $adminItems->count(),
            'admin_done' => $adminItems->where('status', 'Done')->count(),
            'operations' => $opsItems->count(),
            'operations_done' => $opsItems->where('status', 'Done')->count(),
            'pending' => $summaryItems->whereIn('status', ['Pending', 'In progress'])->count(),
            'done' => $doneCount,
            'progress_pct' => $totalCount > 0 ? round(($doneCount / $totalCount) * 100) : 0,
            'due_or_overdue' => $summaryItems->filter(fn ($i) => $i->isOverdue() || $i->isDueToday())->count(),
            'total_amount' => (float) $summaryItems->sum(fn ($i) => (float) ($i->amount ?? 0)),
        ];

        $periodCarbon = Carbon::createFromFormat('Y-m-d', $period . '-01');
        $prevPeriod = $periodCarbon->copy()->subMonthNoOverflow()->format('Y-m');
        $nextPeriod = $periodCarbon->copy()->addMonthNoOverflow()->format('Y-m');

        $popupData = DepartmentChecklistUtil::getDuePopupDataForUser($currentUser, $businessId);
        $usersList = $this->activeUsersList($businessId);
        $rolesList = $this->businessRolesList($businessId);
        $isAdmin = DepartmentChecklistUtil::isAdminUser($currentUser, $businessId);

        $canCreate = $isAdmin || $currentUser->can('dept_checklist.create');
        $canCombinedReport = $isAdmin || $currentUser->can('dept_checklist.combined_report') || $currentUser->can('dept_checklist.view_all');

        return view('department_checklists.index', compact(
            'checklists',
            'stats',
            'popupData',
            'usersList',
            'rolesList',
            'period',
            'prevPeriod',
            'nextPeriod',
            'canCreate',
            'canCombinedReport',
            'isAdmin'
        ));
    }

    public function create(Request $request)
    {
        $this->ensureAnyAccess();
        $businessId = $this->currentBusinessId();
        $currentUser = auth()->user();

        if (! DepartmentChecklistUtil::isAdminUser($currentUser, $businessId) && ! $currentUser->can('dept_checklist.create')) {
            abort(403, 'Unauthorized action.');
        }

        $usersList = $this->activeUsersList($businessId);
        $assigneeRoles = $this->businessRolesList($businessId);
        $approverRoles = $this->approverRolesList($businessId);
        $defaultPeriod = trim((string) $request->input('period', Carbon::today()->format('Y-m')));
        $defaultDept = in_array($request->input('department'), DepartmentChecklist::DEPARTMENTS, true)
            ? $request->input('department')
            : 'HR';

        return view('department_checklists.create', compact(
            'usersList',
            'assigneeRoles',
            'approverRoles',
            'defaultPeriod',
            'defaultDept'
        ));
    }

    public function store(Request $request)
    {
        $this->ensureAnyAccess();
        $businessId = $this->currentBusinessId();
        $currentUser = auth()->user();

        if (! DepartmentChecklistUtil::isAdminUser($currentUser, $businessId) && ! $currentUser->can('dept_checklist.create')) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'department' => 'required|in:HR,Admin,Operations',
            'task_no' => 'nullable|integer|min:1',
            'title' => 'required|string|max:255',
            'module_name' => 'nullable|string|max:120',
            'frequency' => 'required|in:Daily,Weekly,Monthly,As needed',
            'due_day' => 'nullable|integer|min:1|max:31',
            'due_date' => 'nullable|date',
            'period_key' => 'nullable|string|max:20',
            'assignee_role' => 'nullable|string|max:120',
            'assigned_user_ids' => 'nullable|array',
            'assigned_user_ids.*' => 'integer',
            'approver_role' => 'nullable|string|max:120',
            'approver_user_id' => 'nullable|integer',
            'priority' => 'required|in:High,Medium,Low',
            'proof_required' => 'nullable|string|max:255',
            'proof_link' => 'nullable|string|max:1000',
            'status' => 'nullable|in:Pending,In progress,Done',
            'headcount_or_count' => 'nullable|numeric',
            'amount' => 'nullable|numeric',
            'details_remarks' => 'nullable|string',
            'proof_uploads.*' => 'nullable|file|max:20480',
        ]);

        $periodKey = trim((string) ($validated['period_key'] ?? Carbon::today()->format('Y-m')));
        if (! preg_match('/^\d{4}-\d{2}$/', $periodKey)) {
            $periodKey = Carbon::today()->format('Y-m');
        }

        $dueDay = isset($validated['due_day']) ? (int) $validated['due_day'] : null;
        $dueDate = ! empty($validated['due_date'])
            ? Carbon::parse($validated['due_date'])->format('Y-m-d')
            : DepartmentChecklistUtil::computeDueDate($periodKey, $validated['frequency'], $dueDay);

        $assigneeIds = array_values(array_unique(array_filter(array_map('intval', (array) ($validated['assigned_user_ids'] ?? [])))));
        $primaryAssigneeId = $assigneeIds[0] ?? null;

        $matchedRoleId = null;
        if (! empty($validated['assignee_role'])) {
            $cleanTarget = mb_strtolower(trim((string) $validated['assignee_role']));
            $matchedRole = Role::where('business_id', $businessId)->get()->first(function ($r) use ($cleanTarget) {
                return mb_strtolower(trim(preg_replace('/#\d+$/', '', (string) $r->name))) === $cleanTarget;
            });
            $matchedRoleId = $matchedRole ? (int) $matchedRole->id : null;
        }

        $taskNo = $validated['task_no'] ?? (DepartmentChecklist::where('business_id', $businessId)
            ->where('department', $validated['department'])
            ->where('period_key', $periodKey)
            ->max('task_no') + 1);

        $proofFiles = $this->handleProofUploads($request, $businessId, []);
        $status = $validated['status'] ?? 'Pending';

        $item = DB::transaction(function () use (
            $businessId,
            $validated,
            $taskNo,
            $dueDay,
            $dueDate,
            $periodKey,
            $matchedRoleId,
            $primaryAssigneeId,
            $assigneeIds,
            $proofFiles,
            $status,
            $currentUser
        ) {
            $created = DepartmentChecklist::create([
                'business_id' => $businessId,
                'checklist_code' => DepartmentChecklistUtil::generateChecklistCode($businessId, $validated['department']),
                'department' => $validated['department'],
                'task_no' => $taskNo,
                'title' => $validated['title'],
                'module_name' => $validated['module_name'] ?? null,
                'frequency' => $validated['frequency'],
                'due_day' => $dueDay,
                'due_date' => $dueDate,
                'period_key' => $periodKey,
                'assignee_role' => $validated['assignee_role'] ?? null,
                'assigned_role_id' => $matchedRoleId,
                'assigned_user_id' => $primaryAssigneeId,
                'approver_role' => $validated['approver_role'] ?? 'Director',
                'approver_user_id' => $validated['approver_user_id'] ?? null,
                'priority' => $validated['priority'],
                'proof_required' => $validated['proof_required'] ?? null,
                'status' => $status,
                'approval_status' => 'Pending',
                'headcount_or_count' => $validated['headcount_or_count'] ?? null,
                'amount' => $validated['amount'] ?? null,
                'details_remarks' => $validated['details_remarks'] ?? null,
                'proof_files' => $proofFiles,
                'completed_by' => $status === 'Done' ? (int) $currentUser->id : null,
                'completed_at' => $status === 'Done' ? now() : null,
                'created_by' => (int) $currentUser->id,
            ] + (Schema::hasColumn('department_checklists', 'proof_link') ? ['proof_link' => $validated['proof_link'] ?? null] : []));

            if (! empty($assigneeIds)) {
                $created->assignedUsers()->sync($assigneeIds);
            }

            DepartmentChecklistLog::create([
                'business_id' => $businessId,
                'department_checklist_id' => $created->id,
                'user_id' => (int) $currentUser->id,
                'action' => 'created',
                'new_status' => $status,
                'remarks' => 'Checklist item created.',
            ]);

            return $created;
        });

        $recipients = DepartmentChecklistUtil::resolveRecipientUserIds($item, $businessId);
        $dueText = $item->due_date ? Carbon::parse($item->due_date)->format('d-m-Y') : ($item->due_day ? 'Day ' . $item->due_day : $item->frequency);
        PortalActivityNotification::sendToUsers(
            $recipients,
            sprintf('<strong>New %s Checklist Assigned:</strong> %s (Due: %s)', e($item->department), e($item->title), e($dueText)),
            route('checklists.show', $item->id),
            'fas fa-clipboard-check bg-blue',
            'checklist_assigned',
            (int) $currentUser->id,
            ['department_checklist_id' => $item->id]
        );

        return redirect()->route('checklists.show', $item->id)->with('status', [
            'success' => 1,
            'msg' => __('Checklist item created successfully.'),
        ]);
    }

    public function show($id)
    {
        $this->ensureAnyAccess();
        $businessId = $this->currentBusinessId();
        $currentUser = auth()->user();

        $checklist = DepartmentChecklist::where('business_id', $businessId)
            ->with(['assignedUser', 'assignedUsers', 'approverUser', 'approvedByUser', 'completedByUser', 'createdByUser', 'logs.user'])
            ->findOrFail($id);

        if (! DepartmentChecklistUtil::canUserAccessChecklist($checklist, $currentUser, $businessId)) {
            abort(403, 'Unauthorized action.');
        }

        $canEdit = DepartmentChecklistUtil::canUserEditChecklist($checklist, $currentUser, $businessId);
        $canApprove = DepartmentChecklistUtil::canUserApproveChecklist($checklist, $currentUser, $businessId);
        $canDelete = DepartmentChecklistUtil::isAdminUser($currentUser, $businessId) || $currentUser->can('dept_checklist.delete');

        return view('department_checklists.show', compact('checklist', 'canEdit', 'canApprove', 'canDelete'));
    }

    public function edit($id)
    {
        $this->ensureAnyAccess();
        $businessId = $this->currentBusinessId();
        $currentUser = auth()->user();

        $checklist = DepartmentChecklist::where('business_id', $businessId)
            ->with(['assignedUsers'])
            ->findOrFail($id);

        if (! DepartmentChecklistUtil::canUserEditChecklist($checklist, $currentUser, $businessId)) {
            abort(403, 'Unauthorized action.');
        }

        $usersList = $this->activeUsersList($businessId);
        $assigneeRoles = $this->businessRolesList($businessId);
        $approverRoles = $this->approverRolesList($businessId);

        return view('department_checklists.edit', compact('checklist', 'usersList', 'assigneeRoles', 'approverRoles'));
    }

    public function update(Request $request, $id)
    {
        $this->ensureAnyAccess();
        $businessId = $this->currentBusinessId();
        $currentUser = auth()->user();

        $checklist = DepartmentChecklist::where('business_id', $businessId)
            ->with(['assignedUsers'])
            ->findOrFail($id);

        if (! DepartmentChecklistUtil::canUserEditChecklist($checklist, $currentUser, $businessId)) {
            abort(403, 'Unauthorized action.');
        }

        $rules = [
            'status' => 'required|in:Pending,In progress,Done',
            'proof_link' => 'nullable|string|max:1000',
            'headcount_or_count' => 'nullable|numeric',
            'amount' => 'nullable|numeric',
            'details_remarks' => 'nullable|string',
            'proof_uploads.*' => 'nullable|file|max:20480',
        ];

        $isFullCrudEditor = DepartmentChecklistUtil::isAdminUser($currentUser, $businessId)
            || $currentUser->can('dept_checklist.create')
            || $currentUser->can('dept_checklist.update');

        if ($isFullCrudEditor && $request->has('title')) {
            $rules = array_merge($rules, [
                'department' => 'required|in:HR,Admin,Operations',
                'task_no' => 'nullable|integer|min:1',
                'title' => 'required|string|max:255',
                'module_name' => 'nullable|string|max:120',
                'frequency' => 'required|in:Daily,Weekly,Monthly,As needed',
                'due_day' => 'nullable|integer|min:1|max:31',
                'due_date' => 'nullable|date',
                'period_key' => 'nullable|string|max:20',
                'assignee_role' => 'nullable|string|max:120',
                'assigned_user_ids' => 'nullable|array',
                'assigned_user_ids.*' => 'integer',
                'approver_role' => 'nullable|string|max:120',
                'approver_user_id' => 'nullable|integer',
                'priority' => 'required|in:High,Medium,Low',
                'proof_required' => 'nullable|string|max:255',
            ]);
        }

        $validated = $request->validate($rules);
        $oldStatus = $checklist->status;
        $newStatus = $validated['status'];

        $existingFiles = is_array($checklist->proof_files) ? $checklist->proof_files : [];
        $updatedFiles = $this->handleProofUploads($request, $businessId, $existingFiles);

        DB::transaction(function () use ($checklist, $validated, $isFullCrudEditor, $request, $businessId, $oldStatus, $newStatus, $updatedFiles, $currentUser) {
            $updateData = [
                'status' => $newStatus,
                'headcount_or_count' => $validated['headcount_or_count'] ?? $checklist->headcount_or_count,
                'amount' => $validated['amount'] ?? $checklist->amount,
                'details_remarks' => $validated['details_remarks'] ?? $checklist->details_remarks,
                'proof_files' => $updatedFiles,
            ];
            if (Schema::hasColumn('department_checklists', 'proof_link') && array_key_exists('proof_link', $validated)) {
                $updateData['proof_link'] = $validated['proof_link'];
            }

            if ($newStatus === 'Done' && $oldStatus !== 'Done') {
                $updateData['completed_by'] = (int) $currentUser->id;
                $updateData['completed_at'] = now();
                $updateData['approval_status'] = 'Pending';
            } elseif ($newStatus !== 'Done' && $oldStatus === 'Done') {
                $updateData['completed_at'] = null;
                $updateData['approval_status'] = 'Pending';
            }

            if ($isFullCrudEditor && $request->has('title')) {
                $periodKey = trim((string) ($validated['period_key'] ?? $checklist->period_key ?? Carbon::today()->format('Y-m')));
                $dueDay = array_key_exists('due_day', $validated) && $validated['due_day'] !== null ? (int) $validated['due_day'] : null;
                $dueDate = ! empty($validated['due_date'])
                    ? Carbon::parse($validated['due_date'])->format('Y-m-d')
                    : DepartmentChecklistUtil::computeDueDate($periodKey, $validated['frequency'], $dueDay);

                $assigneeIds = array_values(array_unique(array_filter(array_map('intval', (array) ($validated['assigned_user_ids'] ?? [])))));

                $matchedRoleId = $checklist->assigned_role_id;
                if (! empty($validated['assignee_role'])) {
                    $cleanTarget = mb_strtolower(trim((string) $validated['assignee_role']));
                    $matchedRole = Role::where('business_id', $businessId)->get()->first(function ($r) use ($cleanTarget) {
                        return mb_strtolower(trim(preg_replace('/#\d+$/', '', (string) $r->name))) === $cleanTarget;
                    });
                    $matchedRoleId = $matchedRole ? (int) $matchedRole->id : null;
                }

                $updateData = array_merge($updateData, [
                    'department' => $validated['department'],
                    'task_no' => $validated['task_no'] ?? $checklist->task_no,
                    'title' => $validated['title'],
                    'module_name' => $validated['module_name'] ?? null,
                    'frequency' => $validated['frequency'],
                    'due_day' => $dueDay,
                    'due_date' => $dueDate,
                    'period_key' => $periodKey,
                    'assignee_role' => $validated['assignee_role'] ?? null,
                    'assigned_role_id' => $matchedRoleId,
                    'assigned_user_id' => $assigneeIds[0] ?? null,
                    'approver_role' => $validated['approver_role'] ?? 'Director',
                    'approver_user_id' => $validated['approver_user_id'] ?? null,
                    'priority' => $validated['priority'],
                    'proof_required' => $validated['proof_required'] ?? null,
                ]);

                $checklist->assignedUsers()->sync($assigneeIds);
            }

            $checklist->update($updateData);

            DepartmentChecklistLog::create([
                'business_id' => $businessId,
                'department_checklist_id' => $checklist->id,
                'user_id' => (int) $currentUser->id,
                'action' => $oldStatus !== $newStatus ? 'status_changed' : 'updated',
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'remarks' => $validated['details_remarks'] ?? ($oldStatus !== $newStatus ? "Status changed from {$oldStatus} to {$newStatus}" : 'Checklist updated.'),
            ]);
        });

        if ($newStatus === 'Done' && $oldStatus !== 'Done') {
            $approverIds = DepartmentChecklistUtil::resolveApproverUserIds($checklist->fresh(), $businessId);
            PortalActivityNotification::sendToUsers(
                $approverIds,
                sprintf('<strong>Checklist Ready for Approval (%s):</strong> %s completed by %s', e($checklist->department), e($checklist->title), e($currentUser->first_name)),
                route('checklists.show', $checklist->id),
                'fas fa-check-circle bg-green',
                'checklist_approval',
                (int) $currentUser->id,
                ['department_checklist_id' => $checklist->id]
            );
        }

        if ($request->input('redirect_to') === 'index') {
            return redirect()->route('checklists.index', ['period' => $checklist->period_key])->with('status', [
                'success' => 1,
                'msg' => __('Checklist updated successfully.'),
            ]);
        }

        return redirect()->route('checklists.show', $checklist->id)->with('status', [
            'success' => 1,
            'msg' => __('Checklist updated successfully.'),
        ]);
    }

    public function quickStatusUpdate(Request $request, $id)
    {
        $this->ensureAnyAccess();
        $businessId = $this->currentBusinessId();
        $currentUser = auth()->user();

        $checklist = DepartmentChecklist::where('business_id', $businessId)->findOrFail($id);
        if (! DepartmentChecklistUtil::canUserEditChecklist($checklist, $currentUser, $businessId)) {
            return response()->json(['success' => false, 'msg' => 'Unauthorized action.'], 403);
        }

        $validated = $request->validate([
            'status' => 'required|in:Pending,In progress,Done',
        ]);

        $oldStatus = $checklist->status;
        $newStatus = $validated['status'];

        $checklist->status = $newStatus;
        if ($newStatus === 'Done' && $oldStatus !== 'Done') {
            $checklist->completed_by = (int) $currentUser->id;
            $checklist->completed_at = now();
            $checklist->approval_status = 'Pending';
        } elseif ($newStatus !== 'Done') {
            $checklist->completed_at = null;
        }
        $checklist->save();

        DepartmentChecklistLog::create([
            'business_id' => $businessId,
            'department_checklist_id' => $checklist->id,
            'user_id' => (int) $currentUser->id,
            'action' => 'status_changed',
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'remarks' => "Quick status changed from {$oldStatus} to {$newStatus}",
        ]);

        if ($newStatus === 'Done' && $oldStatus !== 'Done') {
            $approverIds = DepartmentChecklistUtil::resolveApproverUserIds($checklist, $businessId);
            PortalActivityNotification::sendToUsers(
                $approverIds,
                sprintf('<strong>Checklist Completed (%s):</strong> %s — awaiting approval.', e($checklist->department), e($checklist->title)),
                route('checklists.show', $checklist->id),
                'fas fa-check-circle bg-green',
                'checklist_approval',
                (int) $currentUser->id,
                ['department_checklist_id' => $checklist->id]
            );
        }

        return response()->json([
            'success' => true,
            'msg' => 'Status updated.',
            'status' => $newStatus,
        ]);
    }

    /**
     * Save inline table edits (Status, Proof Link/Note, Count, Amount, Remarks, optional Proof File) directly from main table.
     */
    public function inlineUpdate(Request $request, $id)
    {
        $this->ensureAnyAccess();
        $businessId = $this->currentBusinessId();
        $currentUser = auth()->user();

        $checklist = DepartmentChecklist::where('business_id', $businessId)->with(['assignedUsers'])->findOrFail($id);
        if (! DepartmentChecklistUtil::canUserEditChecklist($checklist, $currentUser, $businessId)) {
            return response()->json(['success' => false, 'msg' => 'Unauthorized action.'], 403);
        }

        $validated = $request->validate([
            'status' => 'nullable|in:Pending,In progress,Done',
            'proof_link' => 'nullable|string|max:1000',
            'headcount_or_count' => 'nullable|numeric',
            'amount' => 'nullable|numeric',
            'details_remarks' => 'nullable|string',
            'proof_file' => 'nullable|file|max:20480',
        ]);

        $oldStatus = $checklist->status;
        $newStatus = $validated['status'] ?? $oldStatus;

        $existingFiles = is_array($checklist->proof_files) ? $checklist->proof_files : [];
        if ($request->hasFile('proof_file')) {
            $file = $request->file('proof_file');
            if ($file && $file->isValid()) {
                $dir = public_path('uploads/department_checklists/' . $businessId);
                if (! file_exists($dir)) {
                    mkdir($dir, 0755, true);
                }
                $origName = $file->getClientOriginalName();
                $safeName = time() . '_' . uniqid() . '_' . preg_replace('/[^A-Za-z0-9_\.-]/', '_', $origName);
                $file->move($dir, $safeName);
                $existingFiles[] = [
                    'name' => $origName,
                    'path' => 'uploads/department_checklists/' . $businessId . '/' . $safeName,
                    'uploaded_by' => auth()->id(),
                    'uploaded_at' => now()->toDateTimeString(),
                ];
            }
        }

        $updateData = [
            'status' => $newStatus,
            'headcount_or_count' => $request->exists('headcount_or_count')
                ? ($request->input('headcount_or_count') !== '' && $request->input('headcount_or_count') !== null ? (float) $request->input('headcount_or_count') : null)
                : $checklist->headcount_or_count,
            'amount' => $request->exists('amount')
                ? ($request->input('amount') !== '' && $request->input('amount') !== null ? (float) $request->input('amount') : null)
                : $checklist->amount,
            'details_remarks' => $request->exists('details_remarks')
                ? trim((string) $request->input('details_remarks'))
                : $checklist->details_remarks,
            'proof_files' => $existingFiles,
        ];

        if (Schema::hasColumn('department_checklists', 'proof_link') && $request->exists('proof_link')) {
            $updateData['proof_link'] = trim((string) $request->input('proof_link')) ?: null;
        }

        if ($newStatus === 'Done' && $oldStatus !== 'Done') {
            $updateData['completed_by'] = (int) $currentUser->id;
            $updateData['completed_at'] = now();
            $updateData['approval_status'] = 'Pending';
        } elseif ($newStatus !== 'Done' && $oldStatus === 'Done') {
            $updateData['completed_at'] = null;
        }

        $checklist->update($updateData);

        DepartmentChecklistLog::create([
            'business_id' => $businessId,
            'department_checklist_id' => $checklist->id,
            'user_id' => (int) $currentUser->id,
            'action' => $oldStatus !== $newStatus ? 'status_changed' : 'updated',
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'remarks' => $updateData['details_remarks'] ?: "Inline updated ({$newStatus})",
        ]);

        if ($newStatus === 'Done' && $oldStatus !== 'Done') {
            $approverIds = DepartmentChecklistUtil::resolveApproverUserIds($checklist, $businessId);
            PortalActivityNotification::sendToUsers(
                $approverIds,
                sprintf('<strong>Checklist Completed (%s):</strong> %s — awaiting approval.', e($checklist->department), e($checklist->title)),
                route('checklists.show', $checklist->id),
                'fas fa-check-circle bg-green',
                'checklist_approval',
                (int) $currentUser->id,
                ['department_checklist_id' => $checklist->id]
            );
        }

        $fresh = $checklist->fresh();
        $proofFiles = is_array($fresh->proof_files) ? $fresh->proof_files : [];
        $formattedFiles = [];
        foreach (array_values($proofFiles) as $idx => $f) {
            $formattedFiles[] = [
                'name' => $f['name'] ?? 'File',
                'url' => route('checklists.download-proof', ['id' => $fresh->id, 'index' => $idx]),
            ];
        }

        return response()->json([
            'success' => true,
            'msg' => 'Saved!',
            'status' => $fresh->status,
            'proof_link' => $fresh->proof_link ?? null,
            'proof_files' => $formattedFiles,
        ]);
    }

    public function approveOrReject(Request $request, $id)
    {
        $this->ensureAnyAccess();
        $businessId = $this->currentBusinessId();
        $currentUser = auth()->user();

        $checklist = DepartmentChecklist::where('business_id', $businessId)->with(['assignedUsers'])->findOrFail($id);
        if (! DepartmentChecklistUtil::canUserApproveChecklist($checklist, $currentUser, $businessId)) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'approval_status' => 'required|in:Approved,Rejected',
            'approval_remarks' => 'nullable|string',
        ]);

        $checklist->approval_status = $validated['approval_status'];
        $checklist->approval_remarks = $validated['approval_remarks'] ?? null;
        $checklist->approved_by = (int) $currentUser->id;
        $checklist->approved_at = now();
        if ($validated['approval_status'] === 'Rejected' && $checklist->status === 'Done') {
            $checklist->status = 'In progress';
        }
        $checklist->save();

        DepartmentChecklistLog::create([
            'business_id' => $businessId,
            'department_checklist_id' => $checklist->id,
            'user_id' => (int) $currentUser->id,
            'action' => strtolower($validated['approval_status']),
            'new_status' => $checklist->status,
            'remarks' => ($validated['approval_status'] === 'Approved' ? 'Approved' : 'Rejected / Sent Back')
                . (! empty($validated['approval_remarks']) ? ': ' . $validated['approval_remarks'] : ''),
        ]);

        $recipients = DepartmentChecklistUtil::resolveRecipientUserIds($checklist, $businessId);
        PortalActivityNotification::sendToUsers(
            $recipients,
            sprintf('<strong>Checklist %s (%s):</strong> %s', e($validated['approval_status']), e($checklist->department), e($checklist->title)),
            route('checklists.show', $checklist->id),
            $validated['approval_status'] === 'Approved' ? 'fas fa-thumbs-up bg-green' : 'fas fa-undo bg-red',
            'checklist_approval_result',
            (int) $currentUser->id,
            ['department_checklist_id' => $checklist->id]
        );

        return redirect()->route('checklists.show', $checklist->id)->with('status', [
            'success' => 1,
            'msg' => 'Checklist marked as ' . $validated['approval_status'] . '.',
        ]);
    }

    private function resolveProofFilePath(?string $relativePath): ?string
    {
        $clean = ltrim(str_replace('\\', '/', trim((string) $relativePath)), '/');
        if ($clean === '' || str_contains($clean, '..')) {
            return null;
        }

        foreach ([public_path($clean), base_path($clean), storage_path('app/' . $clean)] as $candidate) {
            if ($candidate && is_file($candidate) && file_exists($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    public function downloadProof(Request $request, $id, $index)
    {
        $this->ensureAnyAccess();
        $businessId = $this->currentBusinessId();
        $currentUser = auth()->user();

        $checklist = DepartmentChecklist::where('business_id', $businessId)->findOrFail($id);
        if (! DepartmentChecklistUtil::canUserAccessChecklist($checklist, $currentUser, $businessId)) {
            abort(403, 'Unauthorized action.');
        }

        $files = array_values(is_array($checklist->proof_files) ? $checklist->proof_files : []);
        $idx = (int) $index;
        if (! isset($files[$idx])) {
            abort(404, 'Proof document not found.');
        }

        $fileMeta = $files[$idx];
        $resolved = $this->resolveProofFilePath($fileMeta['path'] ?? null);
        if (empty($resolved)) {
            abort(404, 'Proof file not found on server.');
        }

        $downloadName = $fileMeta['name'] ?? basename($resolved);
        $ext = strtolower(pathinfo($resolved, PATHINFO_EXTENSION));
        $inlineExts = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'txt'];

        if (! $request->boolean('download') && in_array($ext, $inlineExts, true)) {
            return response()->file($resolved);
        }

        return response()->download($resolved, $downloadName);
    }

    public function deleteProof(Request $request, $id, $index)
    {
        $this->ensureAnyAccess();
        $businessId = $this->currentBusinessId();
        $currentUser = auth()->user();

        $checklist = DepartmentChecklist::where('business_id', $businessId)->findOrFail($id);
        if (! DepartmentChecklistUtil::canUserEditChecklist($checklist, $currentUser, $businessId)) {
            abort(403, 'Unauthorized action.');
        }

        $files = array_values(is_array($checklist->proof_files) ? $checklist->proof_files : []);
        $idx = (int) $index;
        if (isset($files[$idx])) {
            $resolved = $this->resolveProofFilePath($files[$idx]['path'] ?? null);
            if ($resolved && file_exists($resolved)) {
                @unlink($resolved);
            }
            $removedName = $files[$idx]['name'] ?? 'file';
            array_splice($files, $idx, 1);
            $checklist->proof_files = array_values($files);
            $checklist->save();

            DepartmentChecklistLog::create([
                'business_id' => $businessId,
                'department_checklist_id' => $checklist->id,
                'user_id' => (int) $currentUser->id,
                'action' => 'proof_removed',
                'remarks' => 'Removed proof attachment: ' . $removedName,
            ]);
        }

        return redirect()->route('checklists.show', $checklist->id)->with('status', [
            'success' => 1,
            'msg' => 'Proof attachment removed.',
        ]);
    }

    public function destroy($id)
    {
        $this->ensureAnyAccess();
        $businessId = $this->currentBusinessId();
        $currentUser = auth()->user();

        if (! DepartmentChecklistUtil::isAdminUser($currentUser, $businessId) && ! $currentUser->can('dept_checklist.delete')) {
            abort(403, 'Unauthorized action.');
        }

        $checklist = DepartmentChecklist::where('business_id', $businessId)->findOrFail($id);
        $checklist->delete();

        DepartmentChecklistLog::create([
            'business_id' => $businessId,
            'department_checklist_id' => $checklist->id,
            'user_id' => (int) $currentUser->id,
            'action' => 'deleted',
            'remarks' => 'Checklist item deleted.',
        ]);

        if (request()->ajax()) {
            return response()->json(['success' => true, 'msg' => __('messages.deleted_success')]);
        }

        return redirect()->route('checklists.index')->with('status', [
            'success' => 1,
            'msg' => __('messages.deleted_success'),
        ]);
    }

    public function seedTemplates(Request $request)
    {
        $this->ensureAnyAccess();
        $businessId = $this->currentBusinessId();
        $currentUser = auth()->user();

        if (! DepartmentChecklistUtil::isAdminUser($currentUser, $businessId) && ! $currentUser->can('dept_checklist.create')) {
            abort(403, 'Unauthorized action.');
        }

        $period = trim((string) $request->input('period', Carbon::today()->format('Y-m')));
        if (! preg_match('/^\d{4}-\d{2}$/', $period)) {
            $period = Carbon::today()->format('Y-m');
        }

        $inserted = DepartmentChecklistUtil::ensureMonthInitialized($businessId, $period, (int) $currentUser->id, true);

        return redirect()->route('checklists.index', ['period' => $period])->with('status', [
            'success' => 1,
            'msg' => $inserted > 0
                ? "{$inserted} monthly checklist items synced for " . Carbon::createFromFormat('Y-m', $period)->format('F Y') . '.'
                : 'All HR, Admin & Operations monthly checklist items are already up to date for ' . Carbon::createFromFormat('Y-m', $period)->format('F Y') . '.',
        ]);
    }

    public function combinedReport(Request $request)
    {
        $this->ensureAnyAccess();
        $businessId = $this->currentBusinessId();
        $currentUser = auth()->user();

        $canReport = DepartmentChecklistUtil::isAdminUser($currentUser, $businessId)
            || $currentUser->can('dept_checklist.combined_report')
            || $currentUser->can('dept_checklist.view_all');

        if (! $canReport) {
            abort(403, 'Unauthorized action.');
        }

        $reportMonth = trim((string) $request->input('period', Carbon::today()->format('Y-m')));
        if (! preg_match('/^\d{4}-\d{2}$/', $reportMonth)) {
            $reportMonth = Carbon::today()->format('Y-m');
        }

        DepartmentChecklistUtil::ensureMonthInitialized($businessId, $reportMonth, (int) $currentUser->id);
        $reportData = DepartmentChecklistUtil::buildCombinedMonthlyReportData($businessId, $reportMonth);
        $canSave = DepartmentChecklistUtil::isAdminUser($currentUser, $businessId)
            || $currentUser->can('dept_checklist.combined_report')
            || $currentUser->can('dept_checklist.update');

        return view('department_checklists.combined_report', compact('reportData', 'reportMonth', 'canSave'));
    }

    public function saveCombinedReport(Request $request)
    {
        $this->ensureAnyAccess();
        $businessId = $this->currentBusinessId();
        $currentUser = auth()->user();

        if (! DepartmentChecklistUtil::isAdminUser($currentUser, $businessId)
            && ! $currentUser->can('dept_checklist.combined_report')
            && ! $currentUser->can('dept_checklist.update')) {
            abort(403, 'Unauthorized action.');
        }

        $reportMonth = trim((string) $request->input('report_month', Carbon::today()->format('Y-m')));
        if (! preg_match('/^\d{4}-\d{2}$/', $reportMonth)) {
            $reportMonth = Carbon::today()->format('Y-m');
        }

        $values = (array) $request->input('values', []);
        $remarksInput = (array) $request->input('remarks', []);

        DB::transaction(function () use ($businessId, $reportMonth, $values, $remarksInput, $currentUser) {
            foreach (DepartmentChecklistUtil::combinedReportDefinitions() as $index => $def) {
                $key = $def['key'];
                $rawVal = array_key_exists($key, $values) ? trim((string) $values[$key]) : '';
                $rawRem = array_key_exists($key, $remarksInput) ? trim((string) $remarksInput[$key]) : null;

                $numericVal = null;
                $textVal = null;
                if ($def['type'] !== 'text' && $rawVal !== '' && is_numeric(str_replace(',', '', $rawVal))) {
                    $numericVal = (float) str_replace(',', '', $rawVal);
                    $textVal = (string) $numericVal;
                } else {
                    $textVal = $rawVal !== '' ? $rawVal : null;
                }

                CombinedMonthlyReport::updateOrCreate(
                    [
                        'business_id' => $businessId,
                        'report_month' => $reportMonth,
                        'particular_key' => $key,
                    ],
                    [
                        'department' => $def['department'],
                        'particular_label' => $def['label'],
                        'sort_order' => $index + 1,
                        'value_text' => $textVal,
                        'numeric_value' => $numericVal,
                        'remarks' => $rawRem !== '' ? $rawRem : null,
                        'updated_by' => (int) $currentUser->id,
                    ]
                );
            }
        });

        return redirect()->route('checklists.combined-report', ['period' => $reportMonth])->with('status', [
            'success' => 1,
            'msg' => "Combined Monthly Report saved for {$reportMonth}.",
        ]);
    }

    public function exportExcel(Request $request)
    {
        $this->ensureAnyAccess();
        $businessId = $this->currentBusinessId();
        $currentUser = auth()->user();

        $period = trim((string) $request->input('period', Carbon::today()->format('Y-m')));
        if (! preg_match('/^\d{4}-\d{2}$/', $period)) {
            $period = Carbon::today()->format('Y-m');
        }

        DepartmentChecklistUtil::ensureMonthInitialized($businessId, $period, (int) $currentUser->id);

        $query = DepartmentChecklist::where('business_id', $businessId)
            ->whereNull('deleted_at')
            ->where('period_key', $period)
            ->with(['assignedUser', 'assignedUsers'])
            ->orderByRaw("FIELD(department, 'HR', 'Admin', 'Operations')")
            ->orderBy('task_no', 'asc')
            ->orderBy('id', 'asc');

        DepartmentChecklistUtil::applyVisibilityScope($query, $currentUser, $businessId);

        $checklists = $query->get();
        $reportMonth = $period;
        $combinedReport = DepartmentChecklistUtil::buildCombinedMonthlyReportData($businessId, $reportMonth);

        $filename = 'Department_Checklist_Report_' . $reportMonth . '_' . date('His') . '.xlsx';

        return Excel::download(new DepartmentChecklistWorkbookExport($checklists, $combinedReport), $filename);
    }

    /**
     * Dynamic Monthly Sub-Tracker workspace for any checklist task without a standalone ERP screen.
     */
    public function trackerIndex(Request $request, string $slug)
    {
        $this->ensureAnyAccess();
        $businessId = $this->currentBusinessId();
        $currentUser = auth()->user();

        $definition = ChecklistTrackerUtil::getDefinition($slug);
        if (! $definition) {
            abort(404, 'Checklist tracker not found.');
        }

        if (! ChecklistTrackerUtil::tableReady()) {
            return redirect()->route('checklists.index')->with('status', [
                'success' => 0,
                'msg' => 'Tracker table is not migrated yet. Please run php artisan migrate.',
            ]);
        }

        $period = trim((string) $request->input('period', Carbon::today()->format('Y-m')));
        if (! preg_match('/^\d{4}-\d{2}$/', $period)) {
            $period = Carbon::today()->format('Y-m');
        }

        $entries = ChecklistTrackerEntry::where('business_id', $businessId)
            ->where('tracker_key', $slug)
            ->where('period_key', $period)
            ->with('creator')
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->get();

        $summary = ChecklistTrackerUtil::summarizeEntries($slug, $entries);
        $liveContext = ChecklistTrackerUtil::getLiveContextRows($slug, $businessId, $period);

        $periodCarbon = Carbon::createFromFormat('Y-m-d', $period . '-01');
        $prevPeriod = $periodCarbon->copy()->subMonthNoOverflow()->format('Y-m');
        $nextPeriod = $periodCarbon->copy()->addMonthNoOverflow()->format('Y-m');

        $parentChecklist = DepartmentChecklist::where('business_id', $businessId)
            ->whereNull('deleted_at')
            ->where('period_key', $period)
            ->where('department', $definition['department'])
            ->where('title', $definition['parent_task_title'])
            ->first();

        $canEdit = DepartmentChecklistUtil::isAdminUser($currentUser, $businessId)
            || $currentUser->can('dept_checklist.update')
            || $currentUser->can('dept_checklist.create')
            || ($parentChecklist && DepartmentChecklistUtil::canUserEditChecklist($parentChecklist, $currentUser, $businessId));

        return view('department_checklists.tracker', compact(
            'slug',
            'definition',
            'period',
            'prevPeriod',
            'nextPeriod',
            'entries',
            'summary',
            'liveContext',
            'parentChecklist',
            'canEdit'
        ));
    }

    public function trackerStore(Request $request, string $slug)
    {
        $this->ensureAnyAccess();
        $businessId = $this->currentBusinessId();
        $currentUser = auth()->user();

        $definition = ChecklistTrackerUtil::getDefinition($slug);
        if (! $definition) {
            abort(404);
        }

        $validated = $request->validate([
            'period_key' => 'required|string|max:20',
            'entry_date' => 'nullable|date',
            'title' => 'required|string|max:255',
            'category' => 'nullable|string|max:120',
            'sub_text' => 'nullable|string|max:255',
            'status' => 'nullable|string|max:60',
            'qty_opening' => 'nullable|numeric',
            'qty_added' => 'nullable|numeric',
            'qty_used' => 'nullable|numeric',
            'amount' => 'nullable|numeric',
            'reference_no' => 'nullable|string|max:120',
            'proof_url' => 'nullable|string|max:500',
            'remarks' => 'nullable|string',
        ]);

        $period = trim((string) $validated['period_key']);
        if (! preg_match('/^\d{4}-\d{2}$/', $period)) {
            $period = Carbon::today()->format('Y-m');
        }

        $qOpen = isset($validated['qty_opening']) ? (float) $validated['qty_opening'] : null;
        $qAdd = isset($validated['qty_added']) ? (float) $validated['qty_added'] : null;
        $qUsed = isset($validated['qty_used']) ? (float) $validated['qty_used'] : null;
        $qClose = ! empty($definition['is_stock']) ? (($qOpen ?? 0) + ($qAdd ?? 0) - ($qUsed ?? 0)) : null;

        ChecklistTrackerEntry::create([
            'business_id' => $businessId,
            'tracker_key' => $slug,
            'period_key' => $period,
            'entry_date' => ! empty($validated['entry_date']) ? $validated['entry_date'] : Carbon::today()->format('Y-m-d'),
            'title' => $validated['title'],
            'category' => $validated['category'] ?? ($definition['categories'][0] ?? null),
            'sub_text' => $validated['sub_text'] ?? null,
            'status' => $validated['status'] ?? ($definition['statuses'][0] ?? 'Pending'),
            'qty_opening' => $qOpen,
            'qty_added' => $qAdd,
            'qty_used' => $qUsed,
            'qty_closing' => $qClose,
            'amount' => isset($validated['amount']) ? (float) $validated['amount'] : null,
            'reference_no' => $validated['reference_no'] ?? null,
            'proof_url' => $validated['proof_url'] ?? null,
            'remarks' => $validated['remarks'] ?? null,
            'created_by' => (int) $currentUser->id,
        ]);

        return redirect()->route('checklists.tracker', ['slug' => $slug, 'period' => $period])->with('status', [
            'success' => 1,
            'msg' => 'Entry added to ' . $definition['title'] . '.',
        ]);
    }

    public function trackerUpdate(Request $request, string $slug, int $entryId)
    {
        $this->ensureAnyAccess();
        $businessId = $this->currentBusinessId();
        $definition = ChecklistTrackerUtil::getDefinition($slug);
        if (! $definition) {
            abort(404);
        }

        $entry = ChecklistTrackerEntry::where('business_id', $businessId)
            ->where('tracker_key', $slug)
            ->findOrFail($entryId);

        $validated = $request->validate([
            'entry_date' => 'nullable|date',
            'title' => 'required|string|max:255',
            'category' => 'nullable|string|max:120',
            'sub_text' => 'nullable|string|max:255',
            'status' => 'nullable|string|max:60',
            'qty_opening' => 'nullable|numeric',
            'qty_added' => 'nullable|numeric',
            'qty_used' => 'nullable|numeric',
            'amount' => 'nullable|numeric',
            'reference_no' => 'nullable|string|max:120',
            'proof_url' => 'nullable|string|max:500',
            'remarks' => 'nullable|string',
        ]);

        $qOpen = isset($validated['qty_opening']) ? (float) $validated['qty_opening'] : null;
        $qAdd = isset($validated['qty_added']) ? (float) $validated['qty_added'] : null;
        $qUsed = isset($validated['qty_used']) ? (float) $validated['qty_used'] : null;
        $qClose = ! empty($definition['is_stock']) ? (($qOpen ?? 0) + ($qAdd ?? 0) - ($qUsed ?? 0)) : null;

        $entry->update([
            'entry_date' => $validated['entry_date'] ?? $entry->entry_date,
            'title' => $validated['title'],
            'category' => $validated['category'] ?? $entry->category,
            'sub_text' => $validated['sub_text'] ?? null,
            'status' => $validated['status'] ?? $entry->status,
            'qty_opening' => $qOpen,
            'qty_added' => $qAdd,
            'qty_used' => $qUsed,
            'qty_closing' => $qClose,
            'amount' => isset($validated['amount']) ? (float) $validated['amount'] : null,
            'reference_no' => $validated['reference_no'] ?? null,
            'proof_url' => $validated['proof_url'] ?? null,
            'remarks' => $validated['remarks'] ?? null,
        ]);

        if ($request->ajax()) {
            return response()->json(['success' => true, 'msg' => 'Entry updated!']);
        }

        return redirect()->route('checklists.tracker', ['slug' => $slug, 'period' => $entry->period_key])->with('status', [
            'success' => 1,
            'msg' => 'Entry updated.',
        ]);
    }

    public function trackerDestroy(Request $request, string $slug, int $entryId)
    {
        $this->ensureAnyAccess();
        $businessId = $this->currentBusinessId();

        $entry = ChecklistTrackerEntry::where('business_id', $businessId)
            ->where('tracker_key', $slug)
            ->findOrFail($entryId);

        $period = $entry->period_key;
        $entry->delete();

        return redirect()->route('checklists.tracker', ['slug' => $slug, 'period' => $period])->with('status', [
            'success' => 1,
            'msg' => 'Entry removed.',
        ]);
    }

    public function trackerSyncToChecklist(Request $request, string $slug)
    {
        $this->ensureAnyAccess();
        $businessId = $this->currentBusinessId();
        $currentUser = auth()->user();

        $definition = ChecklistTrackerUtil::getDefinition($slug);
        if (! $definition) {
            abort(404);
        }

        $period = trim((string) $request->input('period', Carbon::today()->format('Y-m')));
        if (! preg_match('/^\d{4}-\d{2}$/', $period)) {
            $period = Carbon::today()->format('Y-m');
        }

        DepartmentChecklistUtil::ensureMonthInitialized($businessId, $period, (int) $currentUser->id);

        $checklist = DepartmentChecklist::where('business_id', $businessId)
            ->whereNull('deleted_at')
            ->where('period_key', $period)
            ->where('department', $definition['department'])
            ->where('title', $definition['parent_task_title'])
            ->first();

        if (! $checklist) {
            return redirect()->back()->with('status', [
                'success' => 0,
                'msg' => 'Matching monthly checklist item not found for ' . $period,
            ]);
        }

        $entries = ChecklistTrackerEntry::where('business_id', $businessId)
            ->where('tracker_key', $slug)
            ->where('period_key', $period)
            ->get();

        $summary = ChecklistTrackerUtil::summarizeEntries($slug, $entries);
        $trackerUrl = route('checklists.tracker', ['slug' => $slug, 'period' => $period]);

        $checklist->headcount_or_count = $summary['qty_sum'] > 0 ? $summary['qty_sum'] : $summary['count'];
        $checklist->amount = $summary['total_amount'] > 0 ? $summary['total_amount'] : $checklist->amount;
        if (Schema::hasColumn('department_checklists', 'proof_link') && empty($checklist->proof_link)) {
            $checklist->proof_link = $trackerUrl;
        }
        $checklist->details_remarks = "Synced {$summary['count']} tracker row(s)"
            . ($summary['total_amount'] > 0 ? ' · Total ₹' . number_format($summary['total_amount'], 2) : '');
        $checklist->save();

        DepartmentChecklistLog::create([
            'business_id' => $businessId,
            'department_checklist_id' => $checklist->id,
            'user_id' => (int) $currentUser->id,
            'action' => 'updated',
            'new_status' => $checklist->status,
            'remarks' => 'Synced metrics from ' . $definition['title'] . " ({$period}).",
        ]);

        return redirect()->route('checklists.tracker', ['slug' => $slug, 'period' => $period])->with('status', [
            'success' => 1,
            'msg' => 'Monthly summary synced to ' . $definition['department'] . ' checklist!',
        ]);
    }

    private function handleProofUploads(Request $request, int $businessId, array $existingFiles): array
    {
        if (! $request->hasFile('proof_uploads')) {
            return $existingFiles;
        }

        $dir = public_path('uploads/department_checklists/' . $businessId);
        if (! file_exists($dir)) {
            mkdir($dir, 0755, true);
        }

        $files = $request->file('proof_uploads');
        if (! is_array($files)) {
            $files = [$files];
        }

        foreach ($files as $file) {
            if (! $file || ! $file->isValid()) {
                continue;
            }
            $origName = $file->getClientOriginalName();
            $safeName = time() . '_' . uniqid() . '_' . preg_replace('/[^A-Za-z0-9_\.-]/', '_', $origName);
            $file->move($dir, $safeName);
            $existingFiles[] = [
                'name' => $origName,
                'path' => 'uploads/department_checklists/' . $businessId . '/' . $safeName,
                'uploaded_by' => auth()->id(),
                'uploaded_at' => now()->toDateTimeString(),
            ];
        }

        return $existingFiles;
    }
}
