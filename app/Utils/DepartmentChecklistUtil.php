<?php

namespace App\Utils;

use App\CombinedMonthlyReport;
use App\DepartmentChecklist;
use App\DepartmentChecklistLog;
use App\Notifications\PortalActivityNotification;
use App\ProjectChecklist;
use App\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

class DepartmentChecklistUtil
{
    public static function tablesReady(): bool
    {
        return Schema::hasTable('department_checklists')
            && Schema::hasTable('department_checklist_logs')
            && Schema::hasTable('combined_monthly_reports');
    }

    public static function isAdminUser(User $user, ?int $businessId = null): bool
    {
        $bid = (int) ($businessId ?: $user->business_id);

        return $user->can('superadmin')
            || $user->hasRole('Admin#' . $bid)
            || $user->roles()->where('name', 'like', 'Admin#%')->exists()
            || (int) ($user->roleId ?? 0) === 1;
    }

    public static function userCanAnyChecklistAccess(User $user, ?int $businessId = null): bool
    {
        if (self::isAdminUser($user, $businessId)) {
            return true;
        }

        return $user->hasAnyPermission([
            'dept_checklist.view',
            'dept_checklist.view_all',
            'dept_checklist.hr',
            'dept_checklist.admin',
            'dept_checklist.operations',
            'dept_checklist.create',
            'dept_checklist.update',
            'dept_checklist.delete',
            'dept_checklist.approve',
            'dept_checklist.combined_report',
        ]);
    }

    /**
     * Normalized role names without #<business_id> suffix.
     */
    public static function getUserCleanRoleNames(User $user): array
    {
        return $user->roles()
            ->pluck('name')
            ->map(function ($name) {
                return trim(preg_replace('/#\d+$/', '', (string) $name));
            })
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Get user's HRM Department & Designation lowercase names from categories.
     */
    public static function getUserHrmProfile(User $user): array
    {
        $ids = array_values(array_filter([
            (int) ($user->essentials_department_id ?? 0),
            (int) ($user->essentials_designation_id ?? 0),
        ]));

        if (empty($ids)) {
            return ['department' => '', 'designation' => ''];
        }

        $cats = \App\Category::whereIn('id', $ids)->pluck('name', 'id');

        return [
            'department' => mb_strtolower(trim((string) ($cats[$user->essentials_department_id] ?? ''))),
            'designation' => mb_strtolower(trim((string) ($cats[$user->essentials_designation_id] ?? ''))),
        ];
    }

    public static function isSubadminUser(User $user, ?int $businessId = null): bool
    {
        $bid = (int) ($businessId ?: $user->business_id);

        return (int) ($user->roleId ?? 0) === 14
            || $user->hasRole('subadmin#' . $bid)
            || $user->roles()->where('name', 'like', 'subadmin#%')->exists();
    }

    /**
     * Map user's HRM designation & department to matching Checklist assignee_role labels.
     */
    public static function getMatchingAssigneeRolesForUser(User $user): array
    {
        $hrm = self::getUserHrmProfile($user);
        $dept = $hrm['department'];
        $desig = $hrm['designation'];
        $matched = [];

        if ($desig !== '') {
            $matched[] = $desig;

            if (str_contains($desig, 'hr manager')) {
                $matched[] = 'hr manager';
                $matched[] = 'hr executive';
            } elseif (str_contains($desig, 'hr executive') || str_contains($desig, 'hr recruiter') || str_contains($desig, 'hr intern')) {
                $matched[] = 'hr executive';
            }

            if (str_contains($desig, 'account')) {
                $matched[] = 'accounts';
            }

            if (str_contains($desig, 'admin') || str_contains($desig, 'office coordinator') || str_contains($desig, 'front office')) {
                $matched[] = 'admin';
            }

            if (str_contains($desig, 'team leader') || str_contains($desig, 'operations manager') || str_contains($desig, 'operations executive')) {
                $matched[] = 'team leader';
            }

            if (str_contains($desig, 'director') || str_contains($desig, 'managing director')) {
                $matched[] = 'director';
            }

            foreach (['it manager', 'it support', 'software', 'developer', 'devops', 'qa ', 'testing', 'cyber', 'data analyst', 'database administrator'] as $itKw) {
                if (str_contains($desig, $itKw)) {
                    $matched[] = 'it team';
                    break;
                }
            }
        }

        if ($dept !== '') {
            if (str_contains($dept, 'accounts')) {
                $matched[] = 'accounts';
            }
            if ($dept === 'it' || str_contains($dept, 'information technology')) {
                $matched[] = 'it team';
            }
        }

        foreach (self::getUserCleanRoleNames($user) as $rName) {
            $lowRole = mb_strtolower($rName);
            if (! in_array($lowRole, ['user', 'subadmin'], true)) {
                $matched[] = $lowRole;
            }
        }

        return array_values(array_unique(array_filter($matched)));
    }

    /**
     * Resolve checklist departments accessible via explicit permissions or subadmin HRM department.
     */
    public static function getAllowedDepartmentsForUser(User $user, int $businessId): array
    {
        if (self::isAdminUser($user, $businessId) || $user->can('dept_checklist.view_all')) {
            return DepartmentChecklist::DEPARTMENTS;
        }

        $depts = [];
        if ($user->can('dept_checklist.hr')) {
            $depts[] = 'HR';
        }
        if ($user->can('dept_checklist.admin')) {
            $depts[] = 'Admin';
        }
        if ($user->can('dept_checklist.operations')) {
            $depts[] = 'Operations';
        }

        // For subadmin users (HR / Admin / Operations leads), automatically map their HRM Department & Designation
        if (self::isSubadminUser($user, $businessId) && $user->can('dept_checklist.view')) {
            $hrm = self::getUserHrmProfile($user);
            $dept = $hrm['department'];
            $desig = $hrm['designation'];

            if (str_contains($dept, 'human resource') || str_contains($dept, 'recruitment') || str_contains($desig, 'hr ')) {
                $depts[] = 'HR';
            }
            if (str_contains($dept, 'administration') || str_contains($desig, 'admin ') || str_contains($desig, 'office coordinator')) {
                $depts[] = 'Admin';
            }
            if (str_contains($dept, 'operations') || str_contains($desig, 'operations') || str_contains($desig, 'team leader')) {
                $depts[] = 'Operations';
            }
        }

        return array_values(array_unique($depts));
    }

    /**
     * Apply role-permission, subadmin HRM department, designation & user assignment scope on a DepartmentChecklist query.
     */
    public static function applyVisibilityScope($query, User $user, int $businessId): void
    {
        if (self::isAdminUser($user, $businessId) || $user->can('dept_checklist.view_all')) {
            return;
        }

        $uid = (int) $user->id;
        $allowedDepartments = self::getAllowedDepartmentsForUser($user, $businessId);
        $matchingAssigneeRoles = self::getMatchingAssigneeRolesForUser($user);
        $cleanRoles = array_map('mb_strtolower', self::getUserCleanRoleNames($user));
        $userRoleIds = $user->roles()->pluck('id')->map(fn ($id) => (int) $id)->all();

        $query->where(function ($q) use ($uid, $allowedDepartments, $matchingAssigneeRoles, $cleanRoles, $userRoleIds) {
            $q->where('assigned_user_id', $uid)
                ->orWhere('approver_user_id', $uid)
                ->orWhere('created_by', $uid)
                ->orWhereHas('assignedUsers', function ($uq) use ($uid) {
                    $uq->where('users.id', $uid);
                });

            if (! empty($allowedDepartments)) {
                $q->orWhereIn('department', $allowedDepartments);
            }

            if (! empty($userRoleIds)) {
                $q->orWhereIn('assigned_role_id', $userRoleIds);
            }

            foreach ($matchingAssigneeRoles as $roleLabel) {
                $q->orWhereRaw('LOWER(assignee_role) = ?', [$roleLabel]);
            }

            foreach ($cleanRoles as $roleName) {
                if ($roleName === '' || in_array($roleName, ['user', 'subadmin'], true)) {
                    continue;
                }
                $q->orWhereRaw('LOWER(approver_role) = ?', [$roleName]);
            }
        });
    }

    /**
     * Check whether a specific user can access a given checklist row.
     */
    public static function canUserAccessChecklist(DepartmentChecklist $item, User $user, int $businessId): bool
    {
        if ((int) $item->business_id !== $businessId) {
            return false;
        }

        if (self::isAdminUser($user, $businessId) || $user->can('dept_checklist.view_all')) {
            return true;
        }

        $uid = (int) $user->id;
        if ((int) $item->assigned_user_id === $uid
            || (int) $item->approver_user_id === $uid
            || (int) $item->created_by === $uid
            || in_array($uid, $item->all_assignee_ids, true)) {
            return true;
        }

        $allowedDepartments = self::getAllowedDepartmentsForUser($user, $businessId);
        if (in_array($item->department, $allowedDepartments, true)) {
            return true;
        }

        $userRoleIds = $user->roles()->pluck('id')->map(fn ($id) => (int) $id)->all();
        if (! empty($item->assigned_role_id) && in_array((int) $item->assigned_role_id, $userRoleIds, true)) {
            return true;
        }

        $matchingRoles = self::getMatchingAssigneeRolesForUser($user);
        $assigneeRoleLow = mb_strtolower(trim((string) ($item->assignee_role ?? '')));
        if ($assigneeRoleLow !== '' && in_array($assigneeRoleLow, $matchingRoles, true)) {
            return true;
        }

        $cleanRoles = array_map('mb_strtolower', self::getUserCleanRoleNames($user));
        $approverRoleLow = mb_strtolower(trim((string) ($item->approver_role ?? '')));

        return $approverRoleLow !== ''
            && ! in_array($approverRoleLow, ['user', 'subadmin'], true)
            && in_array($approverRoleLow, $cleanRoles, true);
    }

    public static function canUserEditChecklist(DepartmentChecklist $item, User $user, int $businessId): bool
    {
        if (self::isAdminUser($user, $businessId)) {
            return true;
        }

        if (! self::canUserAccessChecklist($item, $user, $businessId)) {
            return false;
        }

        return $user->can('dept_checklist.update')
            || $user->can('dept_checklist.approve')
            || (int) $item->assigned_user_id === (int) $user->id
            || in_array((int) $user->id, $item->all_assignee_ids, true);
    }

    public static function canUserApproveChecklist(DepartmentChecklist $item, User $user, int $businessId): bool
    {
        if (self::isAdminUser($user, $businessId) || $user->can('dept_checklist.approve')) {
            return true;
        }

        if ((int) $item->approver_user_id === (int) $user->id) {
            return true;
        }

        $cleanRoles = array_map('mb_strtolower', self::getUserCleanRoleNames($user));
        $approverRoleLow = mb_strtolower(trim((string) ($item->approver_role ?? '')));

        return $approverRoleLow !== '' && in_array($approverRoleLow, $cleanRoles, true);
    }

    /**
     * Exact master templates from the HR / Admin / Operations Excel workbook.
     */
    public static function defaultExcelTemplates(): array
    {
        return [
            // HR Sheet (10 items)
            ['department' => 'HR', 'task_no' => 1, 'title' => 'Finalise attendance and leave', 'module_name' => 'Attendance', 'frequency' => 'Monthly', 'due_day' => 3, 'assignee_role' => 'HR Executive', 'approver_role' => 'Director', 'priority' => 'High', 'proof_required' => 'Attendance report'],
            ['department' => 'HR', 'task_no' => 2, 'title' => 'Prepare and verify salary sheet', 'module_name' => 'Payroll', 'frequency' => 'Monthly', 'due_day' => 5, 'assignee_role' => 'HR Executive', 'approver_role' => 'Director', 'priority' => 'High', 'proof_required' => 'Salary sheet'],
            ['department' => 'HR', 'task_no' => 3, 'title' => 'Release salaries and payslips', 'module_name' => 'Payroll', 'frequency' => 'Monthly', 'due_day' => 15, 'assignee_role' => 'Accounts', 'approver_role' => 'Director', 'priority' => 'High', 'proof_required' => 'Payment record'],
            ['department' => 'HR', 'task_no' => 4, 'title' => 'Update employee records and documents', 'module_name' => 'Employee Records', 'frequency' => 'Monthly', 'due_day' => 10, 'assignee_role' => 'HR Executive', 'approver_role' => 'Director', 'priority' => 'Medium', 'proof_required' => 'Updated records'],
            ['department' => 'HR', 'task_no' => 5, 'title' => 'Review open positions and hiring', 'module_name' => 'Recruitment', 'frequency' => 'Weekly', 'due_day' => null, 'assignee_role' => 'HR Executive', 'approver_role' => 'Director', 'priority' => 'High', 'proof_required' => 'Hiring tracker'],
            ['department' => 'HR', 'task_no' => 6, 'title' => 'Complete onboarding and exit formalities', 'module_name' => 'Onboarding / Exit', 'frequency' => 'As needed', 'due_day' => null, 'assignee_role' => 'HR Executive', 'approver_role' => 'Director', 'priority' => 'High', 'proof_required' => 'Signed checklist'],
            ['department' => 'HR', 'task_no' => 7, 'title' => 'Review KRA/KPI and PIP progress', 'module_name' => 'Performance', 'frequency' => 'Monthly', 'due_day' => 10, 'assignee_role' => 'Team Leader', 'approver_role' => 'Director', 'priority' => 'High', 'proof_required' => 'Review form'],
            ['department' => 'HR', 'task_no' => 8, 'title' => 'Hold employee engagement activity', 'module_name' => 'Engagement', 'frequency' => 'Monthly', 'due_day' => 25, 'assignee_role' => 'HR Executive', 'approver_role' => 'Director', 'priority' => 'Low', 'proof_required' => 'Photos / report'],
            ['department' => 'HR', 'task_no' => 9, 'title' => 'Check grocery and stationery stock', 'module_name' => 'Inventory', 'frequency' => 'Monthly', 'due_day' => 3, 'assignee_role' => 'HR Manager', 'approver_role' => 'Director', 'priority' => 'Medium', 'proof_required' => 'Stock list'],
            ['department' => 'HR', 'task_no' => 10, 'title' => 'Inspect cleanliness and washrooms', 'module_name' => 'Housekeeping', 'frequency' => 'Weekly', 'due_day' => null, 'assignee_role' => 'HR Manager', 'approver_role' => 'Director', 'priority' => 'Medium', 'proof_required' => 'Inspection note'],

            // Admin Sheet (7 items)
            ['department' => 'Admin', 'task_no' => 1, 'title' => 'Pay electricity, internet and SIM bills', 'module_name' => 'Bills', 'frequency' => 'Monthly', 'due_day' => 10, 'assignee_role' => 'Accounts', 'approver_role' => 'Director', 'priority' => 'High', 'proof_required' => 'Receipts'],
            ['department' => 'Admin', 'task_no' => 2, 'title' => 'Process office rent', 'module_name' => 'Rent', 'frequency' => 'Monthly', 'due_day' => 5, 'assignee_role' => 'Accounts', 'approver_role' => 'Director', 'priority' => 'High', 'proof_required' => 'Payment record'],
            ['department' => 'Admin', 'task_no' => 3, 'title' => 'Renew software and subscriptions', 'module_name' => 'Subscriptions', 'frequency' => 'Monthly', 'due_day' => 15, 'assignee_role' => 'Admin', 'approver_role' => 'Director', 'priority' => 'High', 'proof_required' => 'Invoices'],
            ['department' => 'Admin', 'task_no' => 4, 'title' => 'Follow up maintenance issues', 'module_name' => 'Maintenance', 'frequency' => 'Weekly', 'due_day' => null, 'assignee_role' => 'Admin', 'approver_role' => 'Director', 'priority' => 'High', 'proof_required' => 'Issue log'],
            ['department' => 'Admin', 'task_no' => 5, 'title' => 'Update asset register', 'module_name' => 'Assets', 'frequency' => 'Monthly', 'due_day' => 25, 'assignee_role' => 'Admin', 'approver_role' => 'Director', 'priority' => 'Medium', 'proof_required' => 'Asset register'],
            ['department' => 'Admin', 'task_no' => 6, 'title' => 'Check CCTV, fire extinguishers and first-aid kit', 'module_name' => 'Safety', 'frequency' => 'Monthly', 'due_day' => 5, 'assignee_role' => 'Admin', 'approver_role' => 'Director', 'priority' => 'High', 'proof_required' => 'Inspection note'],
            ['department' => 'Admin', 'task_no' => 7, 'title' => 'Reconcile petty cash and office expenses', 'module_name' => 'Expenses', 'frequency' => 'Monthly', 'due_day' => 28, 'assignee_role' => 'Accounts', 'approver_role' => 'Director', 'priority' => 'High', 'proof_required' => 'Vouchers'],

            // Operations Sheet (8 items)
            ['department' => 'Operations', 'task_no' => 1, 'title' => 'Set monthly targets for each PM', 'module_name' => 'Planning', 'frequency' => 'Monthly', 'due_day' => 3, 'assignee_role' => 'Team Leader', 'approver_role' => 'Director', 'priority' => 'High', 'proof_required' => 'Target sheet'],
            ['department' => 'Operations', 'task_no' => 2, 'title' => 'Review daily work reports', 'module_name' => 'Work Reports', 'frequency' => 'Weekly', 'due_day' => null, 'assignee_role' => 'Team Leader', 'approver_role' => 'Director', 'priority' => 'High', 'proof_required' => 'Work reports'],
            ['department' => 'Operations', 'task_no' => 3, 'title' => 'Daily PM coordination meeting', 'module_name' => 'Coordination', 'frequency' => 'Daily', 'due_day' => null, 'assignee_role' => 'Team Leader', 'approver_role' => 'Director', 'priority' => 'Medium', 'proof_required' => 'Meeting minutes'],
            ['department' => 'Operations', 'task_no' => 4, 'title' => 'Track project progress and delays', 'module_name' => 'Projects', 'frequency' => 'Weekly', 'due_day' => null, 'assignee_role' => 'Team Leader', 'approver_role' => 'Director', 'priority' => 'High', 'proof_required' => 'Project tracker'],
            ['department' => 'Operations', 'task_no' => 5, 'title' => 'Record client feedback and escalations', 'module_name' => 'Client Service', 'frequency' => 'Monthly', 'due_day' => 25, 'assignee_role' => 'Team Leader', 'approver_role' => 'Director', 'priority' => 'Medium', 'proof_required' => 'Feedback log'],
            ['department' => 'Operations', 'task_no' => 6, 'title' => 'Review SOPs and reporting formats', 'module_name' => 'Process', 'frequency' => 'Monthly', 'due_day' => 20, 'assignee_role' => 'HR Manager', 'approver_role' => 'Director', 'priority' => 'Medium', 'proof_required' => 'Updated SOP'],
            ['department' => 'Operations', 'task_no' => 7, 'title' => 'I-DO Updates & Process Changes', 'module_name' => 'Changes', 'frequency' => 'Daily', 'due_day' => 28, 'assignee_role' => 'IT Team', 'approver_role' => 'Director', 'priority' => 'High', 'proof_required' => 'Updated SOP'],
            ['department' => 'Operations', 'task_no' => 8, 'title' => 'Submit monthly operations report', 'module_name' => 'Reporting', 'frequency' => 'Monthly', 'due_day' => 28, 'assignee_role' => 'Team Leader', 'approver_role' => 'Director', 'priority' => 'High', 'proof_required' => 'Operations report'],
        ];
    }

    /**
     * Compute concrete due_date from period_key (YYYY-MM), frequency, and due_day.
     */
    public static function computeDueDate(string $periodKey, string $frequency, ?int $dueDay): ?string
    {
        if (! preg_match('/^\d{4}-\d{2}$/', $periodKey)) {
            $periodKey = Carbon::today()->format('Y-m');
        }

        $monthStart = Carbon::createFromFormat('Y-m-d', $periodKey . '-01');
        $today = Carbon::today();

        if (! empty($dueDay) && $dueDay >= 1 && $dueDay <= 31) {
            $day = min($dueDay, $monthStart->daysInMonth);

            return $monthStart->copy()->day($day)->format('Y-m-d');
        }

        if ($frequency === 'Monthly') {
            return $monthStart->copy()->endOfMonth()->format('Y-m-d');
        }

        if ($frequency === 'Daily') {
            return $today->format('Y-m') === $periodKey
                ? $today->format('Y-m-d')
                : $monthStart->format('Y-m-d');
        }

        if ($frequency === 'Weekly') {
            $ref = $today->format('Y-m') === $periodKey ? $today->copy() : $monthStart->copy();
            $friday = $ref->copy()->endOfWeek(Carbon::FRIDAY);
            if ($friday->lt($today) && $today->format('Y-m') === $periodKey) {
                $friday = $today->copy()->next(Carbon::FRIDAY);
            }

            return $friday->format('Y-m-d');
        }

        return null;
    }

    /**
     * Ensure a calendar month (YYYY-MM) has its monthly checklists initialized:
     * carries forward custom tasks & user assignments from the latest prior month,
     * then fills any missing master Excel templates, preserving prior months untouched.
     */
    public static function ensureMonthInitialized(int $businessId, string $periodKey, ?int $createdBy = null, bool $forceSync = false): int
    {
        if (! self::tablesReady()) {
            return 0;
        }

        if (! preg_match('/^\d{4}-\d{2}$/', $periodKey)) {
            $periodKey = Carbon::today()->format('Y-m');
        }

        // Never auto-generate overdue tasks when browsing past months (before current month)
        $currentMonth = Carbon::today()->format('Y-m');
        if (! $forceSync && $periodKey < $currentMonth) {
            return 0;
        }

        if (! $forceSync) {
            $alreadyInitialized = DepartmentChecklist::withTrashed()
                ->where('business_id', $businessId)
                ->where('period_key', $periodKey)
                ->exists();

            if ($alreadyInitialized) {
                return 0;
            }
        }

        $inserted = 0;

        // Carry forward active tasks (including user assignments & custom items) from latest prior month
        $latestPrevPeriod = DepartmentChecklist::where('business_id', $businessId)
            ->whereNull('deleted_at')
            ->where('period_key', '<', $periodKey)
            ->max('period_key');

        if (! empty($latestPrevPeriod)) {
            $prevItems = DepartmentChecklist::where('business_id', $businessId)
                ->whereNull('deleted_at')
                ->where('period_key', $latestPrevPeriod)
                ->with('assignedUsers')
                ->orderBy('department')
                ->orderBy('task_no')
                ->orderBy('id')
                ->get();

            foreach ($prevItems as $prev) {
                $existsInTarget = DepartmentChecklist::where('business_id', $businessId)
                    ->where('department', $prev->department)
                    ->where('period_key', $periodKey)
                    ->where('title', $prev->title)
                    ->exists();

                if ($existsInTarget) {
                    continue;
                }

                $dueDate = self::computeDueDate($periodKey, (string) ($prev->frequency ?? 'Monthly'), $prev->due_day);

                $newItem = DepartmentChecklist::create([
                    'business_id' => $businessId,
                    'checklist_code' => self::generateChecklistCode($businessId, $prev->department),
                    'department' => $prev->department,
                    'task_no' => $prev->task_no,
                    'title' => $prev->title,
                    'module_name' => $prev->module_name,
                    'frequency' => $prev->frequency ?? 'Monthly',
                    'due_day' => $prev->due_day,
                    'due_date' => $dueDate,
                    'period_key' => $periodKey,
                    'assignee_role' => $prev->assignee_role,
                    'assigned_role_id' => $prev->assigned_role_id,
                    'assigned_user_id' => $prev->assigned_user_id,
                    'approver_role' => $prev->approver_role ?? 'Director',
                    'approver_user_id' => $prev->approver_user_id,
                    'priority' => $prev->priority ?? 'Medium',
                    'proof_required' => $prev->proof_required,
                    'status' => 'Pending',
                    'approval_status' => 'Pending',
                    'created_by' => $createdBy ?: $prev->created_by,
                ]);

                $pivotIds = $prev->assignedUsers ? $prev->assignedUsers->pluck('id')->all() : [];
                if (! empty($pivotIds)) {
                    $newItem->assignedUsers()->sync($pivotIds);
                }

                DepartmentChecklistLog::create([
                    'business_id' => $businessId,
                    'department_checklist_id' => $newItem->id,
                    'user_id' => $createdBy,
                    'action' => 'created',
                    'new_status' => 'Pending',
                    'remarks' => "Monthly rollover for {$periodKey} (carried forward from {$latestPrevPeriod})",
                ]);

                $inserted++;
            }
        }

        // Fill any missing Excel master templates for this month
        $inserted += self::seedDefaultTemplatesForMonth($businessId, $periodKey, $createdBy);

        return $inserted;
    }

    /**
     * Resolve dynamic portal module/report URL & label for each checklist task from its static task/module.
     */
    public static function getDynamicProofInfo(DepartmentChecklist $item): array
    {
        $title = mb_strtolower(trim((string) ($item->title ?? '')));
        $module = mb_strtolower(trim((string) ($item->module_name ?? '')));
        $period = trim((string) ($item->period_key ?? date('Y-m')));

        $exactMap = [
            // HR (10 static tasks)
            'finalise attendance and leave' => ['path' => '/hrm/attendance', 'label' => 'Attendance Data'],
            'prepare and verify salary sheet' => ['path' => '/hrm/payroll', 'label' => 'Payroll Sheet'],
            'release salaries and payslips' => ['path' => '/hrm/payroll', 'label' => 'Payslips & Payroll'],
            'update employee records and documents' => ['path' => '/users', 'label' => 'Employee Records'],
            'review open positions and hiring' => ['path' => '/admin/recruitment/candidates', 'label' => 'Hiring Tracker'],
            'complete onboarding and exit formalities' => ['path' => '/checklists/tracker/onboarding-exit?period=' . urlencode($period), 'label' => 'Onboarding & Exit Log'],
            'review kra/kpi and pip progress' => ['path' => '/hrm/kra-kpi-workspace', 'label' => 'KRA / KPI Workspace'],
            'hold employee engagement activity' => ['path' => '/checklists/tracker/engagement?period=' . urlencode($period), 'label' => 'Engagement Tracker'],
            'check grocery and stationery stock' => ['path' => '/checklists/tracker/grocery-stationery?period=' . urlencode($period), 'label' => 'Grocery & Stationery Log'],
            'inspect cleanliness and washrooms' => ['path' => '/checklists/tracker/housekeeping?period=' . urlencode($period), 'label' => 'Housekeeping Inspection'],

            // Admin (7 static tasks)
            'pay electricity, internet and sim bills' => ['path' => '/checklists/tracker/utility-bills?period=' . urlencode($period), 'label' => 'Bills & Utilities Log'],
            'process office rent' => ['path' => '/checklists/tracker/office-rent?period=' . urlencode($period), 'label' => 'Office Rent Register'],
            'renew software and subscriptions' => ['path' => '/checklists/tracker/subscriptions?period=' . urlencode($period), 'label' => 'Subscriptions Tracker'],
            'follow up maintenance issues' => ['path' => '/asset/asset-maintenance', 'label' => 'Maintenance Log'],
            'update asset register' => ['path' => '/asset/assets', 'label' => 'Asset Register'],
            'check cctv, fire extinguishers and first-aid kit' => ['path' => '/checklists/tracker/safety-check?period=' . urlencode($period), 'label' => 'Safety Check Log'],
            'reconcile petty cash and office expenses' => ['path' => '/checklists/tracker/petty-cash?period=' . urlencode($period), 'label' => 'Petty Cash Register'],

            // Operations (8 static tasks)
            'set monthly targets for each pm' => ['path' => '/checklists/tracker/pm-targets?period=' . urlencode($period), 'label' => 'PM Targets Tracker'],
            'review daily work reports' => ['path' => '/hrm/eod-reports', 'label' => 'EOD Daily Reports'],
            'daily pm coordination meeting' => ['path' => '/checklists/tracker/pm-meetings?period=' . urlencode($period), 'label' => 'PM Meeting Minutes'],
            'track project progress and delays' => ['path' => '/project-checklists/dashboard', 'label' => 'Project Dashboard'],
            'record client feedback and escalations' => ['path' => '/checklists/tracker/client-feedback?period=' . urlencode($period), 'label' => 'Feedback & Escalations'],
            'review sops and reporting formats' => ['path' => '/hrm/kpi-kra-sop', 'label' => 'SOP & KRA Docs'],
            'i-do updates & process changes' => ['path' => '/project-tasks', 'label' => 'All Tasks'],
            'submit monthly operations report' => ['path' => '/checklists/combined-report?period=' . urlencode($period), 'label' => 'Monthly Report'],
        ];

        if (isset($exactMap[$title])) {
            return [
                'url' => url($exactMap[$title]['path']),
                'label' => $exactMap[$title]['label'],
            ];
        }

        // Smart fallback by module/title keywords for any custom static/monthly task
        $haystack = $module . ' ' . $title;
        $fallbackRules = [
            ['keys' => ['attendance', 'leave'], 'path' => '/hrm/attendance', 'label' => 'Attendance Data'],
            ['keys' => ['salary', 'payroll', 'payslip'], 'path' => '/hrm/payroll', 'label' => 'Payroll Data'],
            ['keys' => ['recruit', 'hiring', 'candidate', 'interview', 'job'], 'path' => '/admin/recruitment/candidates', 'label' => 'Hiring Tracker'],
            ['keys' => ['employee', 'record', 'onboarding', 'exit'], 'path' => '/users', 'label' => 'Users / Records'],
            ['keys' => ['kra', 'kpi', 'pip', 'performance'], 'path' => '/hrm/kra-kpi-workspace', 'label' => 'KRA / KPI Workspace'],
            ['keys' => ['sop', 'policy', 'policies'], 'path' => '/hrm/kpi-kra-sop', 'label' => 'SOP & Docs'],
            ['keys' => ['maintenance'], 'path' => '/asset/asset-maintenance', 'label' => 'Maintenance Log'],
            ['keys' => ['asset', 'cctv', 'safety'], 'path' => '/asset/assets', 'label' => 'Asset Register'],
            ['keys' => ['bill', 'rent', 'subscription', 'petty cash', 'expense'], 'path' => '/expenses', 'label' => 'Expenses Data'],
            ['keys' => ['eod', 'work report'], 'path' => '/hrm/eod-reports', 'label' => 'EOD Reports'],
            ['keys' => ['discussion', 'meeting', 'feedback', 'escalation'], 'path' => '/management-discussion/discussions', 'label' => 'Discussions'],
            ['keys' => ['project'], 'path' => '/project-checklists', 'label' => 'Projects'],
            ['keys' => ['task', 'i-do'], 'path' => '/project-tasks', 'label' => 'All Tasks'],
            ['keys' => ['stock', 'inventory', 'grocery', 'stationery'], 'path' => '/products', 'label' => 'Inventory / Stock'],
            ['keys' => ['report'], 'path' => '/checklists/combined-report?period=' . urlencode($period), 'label' => 'Monthly Report'],
        ];

        foreach ($fallbackRules as $rule) {
            foreach ($rule['keys'] as $kw) {
                if (str_contains($haystack, $kw)) {
                    return [
                        'url' => url($rule['path']),
                        'label' => $rule['label'],
                    ];
                }
            }
        }

        return ['url' => '', 'label' => ''];
    }

    public static function generateChecklistCode(int $businessId, string $department): string
    {
        $prefix = DepartmentChecklist::departmentMeta($department)['prefix'] ?? 'CHK';
        $count = DepartmentChecklist::withTrashed()
            ->where('business_id', $businessId)
            ->where('department', $department)
            ->count();

        return sprintf('%s-%03d', $prefix, $count + 1);
    }

    /**
     * Populate missing Excel master templates for the requested month (YYYY-MM).
     */
    public static function seedDefaultTemplatesForMonth(int $businessId, string $periodKey, ?int $createdBy = null): int
    {
        if (! self::tablesReady()) {
            return 0;
        }

        if (! preg_match('/^\d{4}-\d{2}$/', $periodKey)) {
            $periodKey = Carbon::today()->format('Y-m');
        }

        $roles = Role::where('business_id', $businessId)->get();
        $inserted = 0;

        foreach (self::defaultExcelTemplates() as $tpl) {
            $exists = DepartmentChecklist::where('business_id', $businessId)
                ->where('department', $tpl['department'])
                ->where('period_key', $periodKey)
                ->where('title', $tpl['title'])
                ->exists();

            if ($exists) {
                continue;
            }

            $matchedRole = $roles->first(function ($r) use ($tpl) {
                $clean = trim(preg_replace('/#\d+$/', '', (string) $r->name));

                return mb_strtolower($clean) === mb_strtolower($tpl['assignee_role']);
            });

            $dueDate = self::computeDueDate($periodKey, $tpl['frequency'], $tpl['due_day']);

            $item = DepartmentChecklist::create([
                'business_id' => $businessId,
                'checklist_code' => self::generateChecklistCode($businessId, $tpl['department']),
                'department' => $tpl['department'],
                'task_no' => $tpl['task_no'],
                'title' => $tpl['title'],
                'module_name' => $tpl['module_name'],
                'frequency' => $tpl['frequency'],
                'due_day' => $tpl['due_day'],
                'due_date' => $dueDate,
                'period_key' => $periodKey,
                'assignee_role' => $tpl['assignee_role'],
                'assigned_role_id' => $matchedRole ? $matchedRole->id : null,
                'approver_role' => $tpl['approver_role'],
                'priority' => $tpl['priority'],
                'proof_required' => $tpl['proof_required'],
                'status' => 'Pending',
                'approval_status' => 'Pending',
                'created_by' => $createdBy,
            ]);

            DepartmentChecklistLog::create([
                'business_id' => $businessId,
                'department_checklist_id' => $item->id,
                'user_id' => $createdBy,
                'action' => 'created',
                'new_status' => 'Pending',
                'remarks' => 'Auto-loaded from master ' . $tpl['department'] . ' checklist template for ' . $periodKey,
            ]);

            $inserted++;
        }

        return $inserted;
    }

    /**
     * Collect today's due, upcoming (tomorrow), and overdue checklists visible to this user for popup display (current month only).
     */
    public static function getDuePopupDataForUser(User $user, int $businessId): array
    {
        if (! self::tablesReady() || ! self::userCanAnyChecklistAccess($user, $businessId)) {
            return ['overdue' => collect(), 'due_today' => collect(), 'upcoming' => collect(), 'total' => 0];
        }

        $today = Carbon::today();
        $tomorrow = $today->copy()->addDay();
        $currentMonth = $today->format('Y-m');
        self::ensureMonthInitialized($businessId, $currentMonth, (int) $user->id);

        $query = DepartmentChecklist::where('business_id', $businessId)
            ->whereNull('deleted_at')
            ->where('period_key', $currentMonth)
            ->whereIn('status', ['Pending', 'In progress'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $tomorrow->format('Y-m-d'))
            ->with(['assignedUser', 'assignedUsers', 'approverUser'])
            ->orderBy('due_date', 'asc')
            ->orderByRaw("FIELD(priority, 'High', 'Medium', 'Low')");

        self::applyVisibilityScope($query, $user, $businessId);

        $items = $query->limit(50)->get();

        $overdue = $items->filter(fn ($i) => Carbon::parse($i->due_date)->lt($today))->values();
        $dueToday = $items->filter(fn ($i) => Carbon::parse($i->due_date)->isToday())->values();
        $upcoming = $items->filter(fn ($i) => Carbon::parse($i->due_date)->gt($today))->values();

        return [
            'overdue' => $overdue,
            'due_today' => $dueToday,
            'upcoming' => $upcoming,
            'total' => $items->count(),
        ];
    }

    /**
     * Dispatch once-per-day consolidated alert notification (never 25-toast spam) for active month due/overdue items.
     */
    public static function dispatchDueRemindersForUser(User $user, int $businessId): int
    {
        if (! self::tablesReady() || ! self::userCanAnyChecklistAccess($user, $businessId)) {
            return 0;
        }

        $today = Carbon::today();
        $todayStr = $today->format('Y-m-d');
        $currentMonth = $today->format('Y-m');
        self::ensureMonthInitialized($businessId, $currentMonth, (int) $user->id);

        $query = DepartmentChecklist::where('business_id', $businessId)
            ->whereNull('deleted_at')
            ->where('period_key', $currentMonth)
            ->whereIn('status', ['Pending', 'In progress'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $todayStr)
            ->where(function ($q) use ($todayStr) {
                $q->whereNull('last_reminded_on')
                    ->orWhereDate('last_reminded_on', '<', $todayStr);
            })
            ->with(['assignedUsers']);

        self::applyVisibilityScope($query, $user, $businessId);

        $items = $query->limit(50)->get();
        if ($items->isEmpty()) {
            return 0;
        }

        $perRecipientItems = [];
        foreach ($items as $item) {
            $recipientIds = self::resolveRecipientUserIds($item, $businessId);
            foreach ($recipientIds as $rid) {
                $perRecipientItems[$rid][] = $item;
            }
            $item->last_reminded_on = $todayStr;
            $item->save();
        }

        $monthLabel = $today->format('F Y');
        foreach ($perRecipientItems as $rid => $userItems) {
            $alreadySentToday = \Illuminate\Support\Facades\DB::table('notifications')
                ->where('notifiable_type', User::class)
                ->where('notifiable_id', (int) $rid)
                ->whereDate('created_at', $todayStr)
                ->where('data', 'like', '%"category":"checklist_reminder"%')
                ->exists();

            if ($alreadySentToday) {
                continue;
            }

            $count = count($userItems);
            $sampleTitles = collect($userItems)->pluck('title')->take(2)->implode(', ');
            $msg = sprintf(
                '<strong>Monthly Checklist Reminder (%s):</strong> %d due/overdue task(s) — %s%s',
                e($monthLabel),
                $count,
                e($sampleTitles),
                $count > 2 ? ' (+' . ($count - 2) . ' more)' : ''
            );

            PortalActivityNotification::sendToUsers(
                [(int) $rid],
                $msg,
                route('checklists.index', ['period' => $currentMonth]),
                'fas fa-calendar-check bg-yellow',
                'checklist_reminder'
            );
        }

        return $items->count();
    }

    /**
     * Resolve target user IDs for alerts/notifications from explicit assignees + matching role.
     */
    public static function resolveRecipientUserIds(DepartmentChecklist $item, int $businessId): array
    {
        $ids = $item->all_assignee_ids;
        $targetClean = mb_strtolower(trim((string) ($item->assignee_role ?? '')));

        if (! empty($item->assigned_role_id)) {
            $role = Role::find($item->assigned_role_id);
            if ($role) {
                $clean = mb_strtolower(trim(preg_replace('/#\d+$/', '', (string) $role->name)));
                if (! in_array($clean, ['user', 'subadmin'], true)) {
                    $roleUserIds = User::role($role->name)
                        ->where('business_id', $businessId)
                        ->whereNull('deleted_at')
                        ->where('status', 'active')
                        ->pluck('id')
                        ->all();
                    $ids = array_merge($ids, $roleUserIds);
                }
            }
        }

        if ($targetClean !== '') {
            $roles = Role::where('business_id', $businessId)->get();
            foreach ($roles as $r) {
                $clean = mb_strtolower(trim(preg_replace('/#\d+$/', '', (string) $r->name)));
                if ($clean === $targetClean && ! in_array($clean, ['user', 'subadmin'], true)) {
                    $roleUserIds = User::role($r->name)
                        ->where('business_id', $businessId)
                        ->whereNull('deleted_at')
                        ->where('status', 'active')
                        ->pluck('id')
                        ->all();
                    $ids = array_merge($ids, $roleUserIds);
                }
            }

            // Also match active users whose HRM Designation / Department corresponds to assignee_role (works under subadmin/user roles)
            $activeUsers = User::where('business_id', $businessId)
                ->whereNull('deleted_at')
                ->where('status', 'active')
                ->get();
            foreach ($activeUsers as $candidate) {
                if (! self::userCanAnyChecklistAccess($candidate, $businessId)) {
                    continue;
                }
                if (in_array($targetClean, self::getMatchingAssigneeRolesForUser($candidate), true)) {
                    $ids[] = (int) $candidate->id;
                }
            }
        }

        return array_values(array_unique(array_filter(array_map('intval', $ids))));
    }

    /**
     * Resolve approver user IDs (explicit approver + Director/Admin fallback).
     */
    public static function resolveApproverUserIds(DepartmentChecklist $item, int $businessId): array
    {
        $ids = [];
        if (! empty($item->approver_user_id)) {
            $ids[] = (int) $item->approver_user_id;
        }

        $targetRole = mb_strtolower(trim((string) ($item->approver_role ?? 'Director')));
        $roles = Role::where('business_id', $businessId)->get();
        foreach ($roles as $r) {
            $clean = mb_strtolower(trim(preg_replace('/#\d+$/', '', (string) $r->name)));
            if ($clean === $targetRole || ($targetRole === 'director' && $clean === 'admin')) {
                $roleUserIds = User::role($r->name)
                    ->where('business_id', $businessId)
                    ->whereNull('deleted_at')
                    ->where('status', 'active')
                    ->pluck('id')
                    ->all();
                $ids = array_merge($ids, $roleUserIds);
            }
        }

        return array_values(array_unique(array_filter(array_map('intval', $ids))));
    }

    /**
     * Exact 36 particulars matching Sheet 4 (Combined Monthly Report).
     */
    public static function combinedReportDefinitions(): array
    {
        return [
            // HR (12 items)
            ['department' => 'HR', 'key' => 'hr_opening_headcount', 'label' => 'Opening headcount', 'type' => 'number', 'is_expense' => false],
            ['department' => 'HR', 'key' => 'hr_joined', 'label' => 'Joined', 'type' => 'number', 'is_expense' => false],
            ['department' => 'HR', 'key' => 'hr_left', 'label' => 'Left', 'type' => 'number', 'is_expense' => false],
            ['department' => 'HR', 'key' => 'hr_closing_headcount', 'label' => 'Closing headcount', 'type' => 'number', 'is_expense' => false],
            ['department' => 'HR', 'key' => 'hr_attendance_pct', 'label' => 'Attendance %', 'type' => 'text', 'is_expense' => false],
            ['department' => 'HR', 'key' => 'hr_open_positions', 'label' => 'Open positions', 'type' => 'number', 'is_expense' => false],
            ['department' => 'HR', 'key' => 'hr_interviews_held', 'label' => 'Interviews held', 'type' => 'number', 'is_expense' => false],
            ['department' => 'HR', 'key' => 'hr_salaries', 'label' => 'Salaries (₹)', 'type' => 'currency', 'is_expense' => true],
            ['department' => 'HR', 'key' => 'hr_incentives', 'label' => 'Incentives (₹)', 'type' => 'currency', 'is_expense' => true],
            ['department' => 'HR', 'key' => 'hr_training_engagement', 'label' => 'Training and engagement activities', 'type' => 'number', 'is_expense' => false],
            ['department' => 'HR', 'key' => 'hr_next_month_plan', 'label' => 'HR next month plan', 'type' => 'text', 'is_expense' => false],

            // Admin (12 items)
            ['department' => 'Admin', 'key' => 'admin_submitted_by', 'label' => 'Admin submitted by', 'type' => 'text', 'is_expense' => false],
            ['department' => 'Admin', 'key' => 'admin_rent', 'label' => 'Rent (₹)', 'type' => 'currency', 'is_expense' => true],
            ['department' => 'Admin', 'key' => 'admin_electricity', 'label' => 'Electricity (₹)', 'type' => 'currency', 'is_expense' => true],
            ['department' => 'Admin', 'key' => 'admin_internet', 'label' => 'Internet (₹)', 'type' => 'currency', 'is_expense' => true],
            ['department' => 'Admin', 'key' => 'admin_corporate_sim', 'label' => 'Corporate SIM (₹)', 'type' => 'currency', 'is_expense' => true],
            ['department' => 'Admin', 'key' => 'admin_subscriptions', 'label' => 'Subscriptions (₹)', 'type' => 'currency', 'is_expense' => true],
            ['department' => 'Admin', 'key' => 'admin_office_expenses', 'label' => 'Office expenses (₹)', 'type' => 'currency', 'is_expense' => true],
            ['department' => 'Admin', 'key' => 'admin_petty_cash_balance', 'label' => 'Petty cash balance (₹)', 'type' => 'currency', 'is_expense' => false],
            ['department' => 'Admin', 'key' => 'admin_maintenance_open', 'label' => 'Maintenance issues open', 'type' => 'number', 'is_expense' => false],
            ['department' => 'Admin', 'key' => 'admin_maintenance_closed', 'label' => 'Maintenance issues closed', 'type' => 'number', 'is_expense' => false],
            ['department' => 'Admin', 'key' => 'admin_assets_added', 'label' => 'Assets added', 'type' => 'number', 'is_expense' => false],
            ['department' => 'Admin', 'key' => 'admin_next_month_plan', 'label' => 'Admin next month plan', 'type' => 'text', 'is_expense' => false],

            // Operations (12 items)
            ['department' => 'Operations', 'key' => 'ops_submitted_by', 'label' => 'Operations submitted by', 'type' => 'text', 'is_expense' => false],
            ['department' => 'Operations', 'key' => 'ops_tasks_planned', 'label' => 'Tasks planned', 'type' => 'number', 'is_expense' => false],
            ['department' => 'Operations', 'key' => 'ops_tasks_completed', 'label' => 'Tasks completed', 'type' => 'number', 'is_expense' => false],
            ['department' => 'Operations', 'key' => 'ops_projects_on_track', 'label' => 'Projects on track', 'type' => 'number', 'is_expense' => false],
            ['department' => 'Operations', 'key' => 'ops_projects_delayed', 'label' => 'Projects delayed', 'type' => 'number', 'is_expense' => false],
            ['department' => 'Operations', 'key' => 'ops_client_escalations', 'label' => 'Client escalations', 'type' => 'number', 'is_expense' => false],
            ['department' => 'Operations', 'key' => 'ops_meetings_held', 'label' => 'Meetings held', 'type' => 'number', 'is_expense' => false],
            ['department' => 'Operations', 'key' => 'ops_events_held', 'label' => 'Events held', 'type' => 'number', 'is_expense' => false],
            ['department' => 'Operations', 'key' => 'ops_event_cost', 'label' => 'Event cost (₹)', 'type' => 'currency', 'is_expense' => true],
            ['department' => 'Operations', 'key' => 'ops_key_achievements', 'label' => 'Key achievements', 'type' => 'text', 'is_expense' => false],
            ['department' => 'Operations', 'key' => 'ops_challenges', 'label' => 'Challenges', 'type' => 'text', 'is_expense' => false],
            ['department' => 'Operations', 'key' => 'ops_next_month_plan', 'label' => 'Operations next month plan', 'type' => 'text', 'is_expense' => false],
        ];
    }

    /**
     * Build Combined Monthly Report rows by merging live ERP + Tracker metrics
     * with saved user overrides in combined_monthly_reports.
     * Particulars without live data in the selected month stay blank for manual entry.
     */
    public static function buildCombinedMonthlyReportData(int $businessId, string $reportMonth): array
    {
        if (! preg_match('/^\d{4}-\d{2}$/', $reportMonth)) {
            $reportMonth = Carbon::today()->format('Y-m');
        }

        $periodCarbon = Carbon::createFromFormat('Y-m-d', $reportMonth . '-01');
        $startDate = $periodCarbon->copy()->startOfMonth()->toDateString();
        $endDate = $periodCarbon->copy()->endOfMonth()->toDateString();
        $startDT = $startDate . ' 00:00:00';
        $endDT = $endDate . ' 23:59:59';
        $currentMonth = Carbon::today()->format('Y-m');
        $isCurrentMonth = ($reportMonth === $currentMonth);
        $isCurrentOrPast = ($reportMonth <= $currentMonth);

        $saved = CombinedMonthlyReport::where('business_id', $businessId)
            ->where('report_month', $reportMonth)
            ->get()
            ->keyBy('particular_key');

        $items = DepartmentChecklist::where('business_id', $businessId)
            ->whereNull('deleted_at')
            ->where('period_key', $reportMonth)
            ->get();

        $sumAmountByTitle = function (string $dept, string $keyword) use ($items): float {
            return (float) $items->filter(function ($i) use ($dept, $keyword) {
                return $i->department === $dept && mb_stripos((string) $i->title, $keyword) !== false;
            })->sum(fn ($i) => (float) ($i->amount ?? 0));
        };
        $sumCountByTitle = function (string $dept, string $keyword) use ($items): float {
            return (float) $items->filter(function ($i) use ($dept, $keyword) {
                return $i->department === $dept && mb_stripos((string) $i->title, $keyword) !== false;
            })->sum(fn ($i) => (float) ($i->headcount_or_count ?? 0));
        };

        $trackerEntries = ChecklistTrackerUtil::tableReady()
            ? \App\ChecklistTrackerEntry::where('business_id', $businessId)->where('period_key', $reportMonth)->get()
            : collect();

        $trackerSumByCat = function (string $key, ?string $catKeyword = null) use ($trackerEntries): float {
            return (float) $trackerEntries->filter(function ($e) use ($key, $catKeyword) {
                if ($e->tracker_key !== $key) {
                    return false;
                }
                return $catKeyword === null || mb_stripos((string) $e->category, $catKeyword) !== false;
            })->sum(fn ($e) => (float) ($e->amount ?? 0));
        };
        $trackerCount = fn (string $key): int => $trackerEntries->where('tracker_key', $key)->count();
        $pettySummary = ChecklistTrackerUtil::summarizeEntries('petty-cash', $trackerEntries->where('tracker_key', 'petty-cash'));

        $autoDefaults = [];
        $autoSources = [];
        $setAuto = function (string $key, $val, string $source) use (&$autoDefaults, &$autoSources) {
            $autoDefaults[$key] = $val;
            $autoSources[$key] = $source;
        };

        // ---- 1. HR Headcount (Opening, Joined, Left, Closing) ----
        if ($isCurrentOrPast) {
            $trackerJoined = $trackerEntries->where('tracker_key', 'onboarding-exit')
                ->where('category', 'Onboarding')->count();
            $trackerLeft = $trackerEntries->where('tracker_key', 'onboarding-exit')
                ->filter(fn ($e) => $e->category === 'Exit Clearance' && str_contains(mb_strtolower((string) $e->status), 'completed'))
                ->count();

            $dbJoined = (int) User::where('business_id', $businessId)
                ->whereNull('deleted_at')
                ->where('status', 'active')
                ->whereRaw('DATE(COALESCE(joining_date, created_at)) BETWEEN ? AND ?', [$startDate, $endDate])
                ->count();
            $joined = $dbJoined + $trackerJoined;

            $dbLeftUsers = (int) User::where('business_id', $businessId)
                ->whereNull('deleted_at')
                ->whereNotNull('leaving_date')
                ->whereBetween('leaving_date', [$startDate, $endDate])
                ->count();

            $dbLeftExits = Schema::hasTable('employee_exits')
                ? (int) DB::table('employee_exits')
                    ->where('business_id', $businessId)
                    ->where(function ($q) {
                        $q->whereIn('final_exit_status', ['Completed', 'Closed', 'Exited'])
                            ->orWhereNotNull('last_working_day')
                            ->orWhereNotNull('exit_closure_date');
                    })
                    ->whereRaw('COALESCE(last_working_day, exit_closure_date) BETWEEN ? AND ?', [$startDate, $endDate])
                    ->count()
                : 0;
            $left = max($dbLeftUsers, $dbLeftExits) + $trackerLeft;

            if ($isCurrentMonth) {
                $closing = (int) User::where('business_id', $businessId)
                    ->whereNull('deleted_at')
                    ->where('status', 'active')
                    ->count();
            } else {
                $activeAtEnd = (int) User::where('business_id', $businessId)
                    ->whereNull('deleted_at')
                    ->where('status', 'active')
                    ->whereRaw('DATE(COALESCE(joining_date, created_at)) <= ?', [$endDate])
                    ->count();
                $exitedAfterEnd = (int) User::where('business_id', $businessId)
                    ->whereNull('deleted_at')
                    ->where('status', '!=', 'active')
                    ->whereNotNull('leaving_date')
                    ->where('leaving_date', '>', $endDate)
                    ->whereRaw('DATE(COALESCE(joining_date, created_at)) <= ?', [$endDate])
                    ->count();
                $closing = $activeAtEnd + $exitedAfterEnd;
            }
            $opening = max(0, $closing - $joined + $left);

            $setAuto('hr_opening_headcount', $opening, 'Auto: Users & Exits');
            $setAuto('hr_joined', $joined, 'Auto: Users & Onboarding');
            $setAuto('hr_left', $left, 'Auto: Employee Exits');
            $setAuto('hr_closing_headcount', $closing, 'Auto: Active Staff');
        }

        // ---- 2. HR Attendance % ----
        if (Schema::hasTable('essentials_attendances')) {
            $attAgg = DB::table('essentials_attendances')
                ->where('business_id', $businessId)
                ->whereBetween('clock_in_time', [$startDT, $endDT])
                ->selectRaw('COUNT(DISTINCT user_id) as users_cnt, COUNT(DISTINCT CONCAT(user_id, CHAR(45), DATE(clock_in_time))) as user_days')
                ->first();
            $attUsers = (int) ($attAgg->users_cnt ?? 0);
            $presentUserDays = (int) ($attAgg->user_days ?? 0);

            if ($attUsers > 0 && $presentUserDays > 0) {
                $spanEnd = $isCurrentMonth ? Carbon::today()->min($periodCarbon->copy()->endOfMonth()) : $periodCarbon->copy()->endOfMonth();
                $holidayDates = [];
                if (Schema::hasTable('essentials_holidays')) {
                    $holidays = DB::table('essentials_holidays')
                        ->where('business_id', $businessId)
                        ->where(function ($q) use ($startDate, $endDate) {
                            $q->whereBetween('start_date', [$startDate, $endDate])
                                ->orWhereBetween('end_date', [$startDate, $endDate]);
                        })
                        ->get(['start_date', 'end_date']);
                    foreach ($holidays as $h) {
                        $hs = Carbon::parse($h->start_date);
                        $he = Carbon::parse($h->end_date ?? $h->start_date);
                        for ($d = $hs->copy(); $d->lte($he); $d->addDay()) {
                            $holidayDates[$d->toDateString()] = true;
                        }
                    }
                }
                $workingDays = 0;
                for ($d = $periodCarbon->copy()->startOfMonth(); $d->lte($spanEnd); $d->addDay()) {
                    if ($d->dayOfWeek !== Carbon::SUNDAY && empty($holidayDates[$d->toDateString()])) {
                        $workingDays++;
                    }
                }
                $attPct = min(100, round(($presentUserDays / max(1, $attUsers * max(1, $workingDays))) * 100, 1));
                $setAuto('hr_attendance_pct', $attPct . '%', "Auto: Attendance ({$presentUserDays} / " . ($attUsers * max(1, $workingDays)) . ')');
            }
        }

        // ---- 3. HR Recruitment (Open positions & Interviews) ----
        if ($isCurrentMonth && Schema::hasTable('job_openings')) {
            $openPositions = (int) DB::table('job_openings')->whereRaw("LOWER(status) = 'open'")->sum('no_of_positions');
            if ($openPositions > 0) {
                $setAuto('hr_open_positions', $openPositions, 'Auto: Recruitment (Open Jobs)');
            }
        }
        if (empty($autoDefaults['hr_open_positions'])) {
            $chkOpenPos = $sumCountByTitle('HR', 'open positions');
            if ($chkOpenPos > 0) {
                $setAuto('hr_open_positions', $chkOpenPos, 'Auto: Checklist');
            }
        }

        if (Schema::hasTable('interviews')) {
            $interviewsHeld = (int) DB::table('interviews')->whereBetween('interview_date', [$startDate, $endDate])->count();
            if ($interviewsHeld > 0) {
                $setAuto('hr_interviews_held', $interviewsHeld, 'Auto: Recruitment Interviews');
            }
        }

        // ---- 4. HR Payroll (Salaries & Incentives) ----
        $payrollSum = 0.0;
        $incentiveSum = 0.0;
        if (Schema::hasTable('transactions')) {
            $payrollRows = DB::table('transactions')
                ->where('business_id', $businessId)
                ->where('type', 'payroll')
                ->whereBetween('transaction_date', [$startDT, $endDT])
                ->get(['final_total', 'essentials_allowances']);
            foreach ($payrollRows as $pr) {
                $payrollSum += (float) ($pr->final_total ?? 0);
                if (! empty($pr->essentials_allowances)) {
                    $alw = json_decode((string) $pr->essentials_allowances, true);
                    $names = $alw['allowance_names'] ?? [];
                    $amts = $alw['allowance_amounts'] ?? [];
                    foreach ($names as $idx => $nm) {
                        $nmLow = mb_strtolower((string) $nm);
                        if (preg_match('/incentive|bonus|performance|reward|commission|variable/', $nmLow)) {
                            $incentiveSum += (float) ($amts[$idx] ?? 0);
                        }
                    }
                }
            }
        }
        if ($payrollSum > 0) {
            $setAuto('hr_salaries', number_format($payrollSum, 2, '.', ''), 'Auto: Payroll');
        } else {
            $chkSal = $sumAmountByTitle('HR', 'salary sheet') ?: $sumAmountByTitle('HR', 'Release salaries');
            if ($chkSal > 0) {
                $setAuto('hr_salaries', number_format($chkSal, 2, '.', ''), 'Auto: Checklist');
            }
        }
        if ($incentiveSum > 0) {
            $setAuto('hr_incentives', number_format($incentiveSum, 2, '.', ''), 'Auto: Payroll Allowances');
        }

        // ---- 5. Expense Categories Bucketed Non-Overlapping for Admin & Events ----
        $expRent = 0.0;
        $expElec = 0.0;
        $expNet = 0.0;
        $expSim = 0.0;
        $expSub = 0.0;
        $expOffice = 0.0;
        $expEventCost = 0.0;
        $expEventCnt = 0;
        $expTrainingCnt = 0;

        if (Schema::hasTable('transactions') && Schema::hasTable('expense_categories')) {
            $expRows = DB::table('transactions as t')
                ->leftJoin('expense_categories as ec', 'ec.id', '=', 't.expense_category_id')
                ->where('t.business_id', $businessId)
                ->where('t.type', 'expense')
                ->whereBetween('t.transaction_date', [$startDT, $endDT])
                ->select('t.final_total', 'ec.name as cat_name')
                ->get();

            foreach ($expRows as $er) {
                $amt = (float) ($er->final_total ?? 0);
                $cn = mb_strtolower(trim((string) ($er->cat_name ?? '')));
                if ($cn === '') {
                    continue;
                }
                if (preg_match('/\b(office rent|rent gh|gh monthly rent|office agreement)\b/', $cn) && ! str_contains($cn, 'camera') && ! str_contains($cn, 'lens')) {
                    $expRent += $amt;
                } elseif (str_contains($cn, 'electric')) {
                    $expElec += $amt;
                } elseif (preg_match('/internet|wifi/', $cn)) {
                    $expNet += $amt;
                } elseif (preg_match('/\bsim\b|sim purchase|sim recharge|mobile recharge|phone bill/', $cn)) {
                    $expSim += $amt;
                } elseif (preg_match('/subscription|saas|bigrock|chatgpt|hosting|seo tool|zoom|slack|figma|domain|playstore/', $cn)) {
                    $expSub += $amt;
                } elseif (preg_match('/event|celebration|team meal|gift|swag|podcast|vidhayak/', $cn)) {
                    $expEventCost += $amt;
                    $expEventCnt++;
                    $expTrainingCnt++;
                } elseif (preg_match('/training|education/', $cn)) {
                    $expTrainingCnt++;
                } elseif (preg_match('/office|akalp office|miscellaneous|grocery|stationery|coffee|milk|vegetable|pantry|cleaning|housekeeping|pest control|tanker|tonner|printing|parcel|courier|repair|maintenance|diesel|petrol|fastag/', $cn)) {
                    $expOffice += $amt;
                }
            }
        }

        // Engagement & Events
        $trEngCnt = $trackerCount('engagement');
        $trEngAmt = $trackerSumByCat('engagement');
        $hrEngVal = ($trEngCnt + $expTrainingCnt) > 0 ? ($trEngCnt + $expTrainingCnt) : $sumCountByTitle('HR', 'engagement');
        if ($hrEngVal > 0) {
            $setAuto('hr_training_engagement', $hrEngVal, ($trEngCnt + $expTrainingCnt) > 0 ? 'Auto: Tracker & Expenses' : 'Auto: Checklist');
        }

        // Admin Financials
        $rentVal = ($trackerSumByCat('office-rent') + $expRent) > 0 ? ($trackerSumByCat('office-rent') + $expRent) : $sumAmountByTitle('Admin', 'rent');
        if ($rentVal > 0) {
            $setAuto('admin_rent', number_format($rentVal, 2, '.', ''), ($trackerSumByCat('office-rent') + $expRent) > 0 ? 'Auto: Rent Tracker / Expenses' : 'Auto: Checklist');
        }

        $elecVal = $trackerSumByCat('utility-bills', 'Electricity') + $expElec;
        if ($elecVal > 0) {
            $setAuto('admin_electricity', number_format($elecVal, 2, '.', ''), 'Auto: Bills Tracker / Expenses');
        }

        $netVal = $trackerSumByCat('utility-bills', 'Internet') + $expNet;
        if ($netVal > 0) {
            $setAuto('admin_internet', number_format($netVal, 2, '.', ''), 'Auto: Bills Tracker / Expenses');
        }

        $simVal = $trackerSumByCat('utility-bills', 'SIM') + $expSim;
        if ($simVal > 0) {
            $setAuto('admin_corporate_sim', number_format($simVal, 2, '.', ''), 'Auto: Bills Tracker / Expenses');
        }

        $subVal = ($trackerSumByCat('subscriptions') + $expSub) > 0 ? ($trackerSumByCat('subscriptions') + $expSub) : $sumAmountByTitle('Admin', 'subscriptions');
        if ($subVal > 0) {
            $setAuto('admin_subscriptions', number_format($subVal, 2, '.', ''), ($trackerSumByCat('subscriptions') + $expSub) > 0 ? 'Auto: Subscriptions / Expenses' : 'Auto: Checklist');
        }

        $trackerOfficeAmt = $pettySummary['cash_out']
            + $trackerSumByCat('grocery-stationery')
            + $trackerSumByCat('housekeeping')
            + $trackerSumByCat('safety-check');
        $officeExpVal = ($trackerOfficeAmt + $expOffice) > 0 ? ($trackerOfficeAmt + $expOffice) : $sumAmountByTitle('Admin', 'petty cash');
        if ($officeExpVal > 0) {
            $setAuto('admin_office_expenses', number_format($officeExpVal, 2, '.', ''), ($trackerOfficeAmt + $expOffice) > 0 ? 'Auto: Petty Cash & Expenses' : 'Auto: Checklist');
        }

        if ($trackerCount('petty-cash') > 0) {
            $setAuto('admin_petty_cash_balance', number_format((float) $pettySummary['petty_balance'], 2, '.', ''), 'Auto: Petty Cash Tracker');
        }

        // ---- 6. Admin Maintenance & Assets ----
        if (Schema::hasTable('asset_maintenances')) {
            $maintMonthRows = DB::table('asset_maintenances')
                ->where('business_id', $businessId)
                ->whereBetween('created_at', [$startDT, $endDT])
                ->get(['status']);
            if ($maintMonthRows->isNotEmpty()) {
                $closedCnt = $maintMonthRows->filter(fn ($r) => in_array(mb_strtolower((string) $r->status), ['completed', 'closed', 'resolved', 'done'], true))->count();
                $openCnt = $maintMonthRows->count() - $closedCnt;
                $setAuto('admin_maintenance_open', $openCnt, 'Auto: Asset Maintenance');
                $setAuto('admin_maintenance_closed', $closedCnt, 'Auto: Asset Maintenance');
            }
        }
        if (Schema::hasTable('assets')) {
            $assetsAdded = (int) DB::table('assets')
                ->where('business_id', $businessId)
                ->where(function ($q) use ($startDate, $endDate, $startDT, $endDT) {
                    $q->whereBetween('purchase_date', [$startDate, $endDate])
                        ->orWhereBetween('created_at', [$startDT, $endDT]);
                })
                ->count();
            if ($assetsAdded > 0) {
                $setAuto('admin_assets_added', $assetsAdded, 'Auto: Asset Register');
            } elseif ($sumCountByTitle('Admin', 'asset register') > 0) {
                $setAuto('admin_assets_added', $sumCountByTitle('Admin', 'asset register'), 'Auto: Checklist');
            }
        }

        // ---- 7. Operations (Project Tasks, Projects Status, Meetings, Escalations, Events) ----
        if (Schema::hasTable('project_tasks') && Schema::hasTable('project_checklists')) {
            $taskAgg = DB::table('project_tasks as pt')
                ->join('project_checklists as pc', 'pc.id', '=', 'pt.project_checklist_id')
                ->where('pc.business_id', $businessId)
                ->whereNull('pc.deleted_at')
                ->where(function ($q) use ($startDate, $endDate, $startDT, $endDT) {
                    $q->whereBetween('pt.created_at', [$startDT, $endDT])
                        ->orWhereBetween('pt.due_date', [$startDate, $endDate]);
                })
                ->selectRaw('COUNT(DISTINCT pt.id) as planned, COUNT(DISTINCT CASE WHEN pt.status = 1 THEN pt.id END) as completed')
                ->first();
            $plannedTasks = (int) ($taskAgg->planned ?? 0);
            $completedTasks = (int) ($taskAgg->completed ?? 0);
            if ($plannedTasks > 0) {
                $setAuto('ops_tasks_planned', $plannedTasks, 'Auto: Project Tasks');
                $setAuto('ops_tasks_completed', $completedTasks, 'Auto: Project Tasks');
            }
        }

        if ($isCurrentMonth && class_exists(ProjectChecklist::class)) {
            $projects = ProjectChecklist::where('business_id', $businessId)
                ->whereNull('deleted_at')
                ->with('tasks')
                ->get();
            if ($projects->isNotEmpty()) {
                $onTrack = 0;
                $delayed = 0;
                foreach ($projects as $proj) {
                    $stInfo = $proj->getProjectStatus();
                    $st = $stInfo['status'] ?? '';
                    $prog = (int) ($stInfo['progress'] ?? 0);
                    if (in_array($st, ['On Hold', 'Cancelled'], true)) {
                        continue;
                    }
                    if ($st === 'Overdue' || ($proj->end_date && Carbon::parse($proj->end_date)->isPast() && $prog < 100 && $st !== 'Complete')) {
                        $delayed++;
                    } else {
                        $onTrack++;
                    }
                }
                $setAuto('ops_projects_on_track', $onTrack, 'Auto: Projects Dashboard');
                $setAuto('ops_projects_delayed', $delayed, 'Auto: Projects Dashboard');
            }
        }

        $escCnt = $trackerEntries->where('tracker_key', 'client-feedback')
            ->filter(fn ($e) => str_contains(mb_strtolower((string) $e->category), 'escalation'))
            ->count();
        if ($escCnt > 0) {
            $setAuto('ops_client_escalations', $escCnt, 'Auto: Feedback Tracker');
        } elseif ($sumCountByTitle('Operations', 'escalations') > 0) {
            $setAuto('ops_client_escalations', $sumCountByTitle('Operations', 'escalations'), 'Auto: Checklist');
        }

        $mdCount = Schema::hasTable('md_discussions')
            ? (int) DB::table('md_discussions')
                ->where('business_id', $businessId)
                ->whereNull('deleted_at')
                ->whereBetween('discussion_date', [$startDate, $endDate])
                ->count()
            : 0;
        $pmMeetings = $trackerCount('pm-meetings');
        $meetingsVal = ($mdCount + $pmMeetings) > 0 ? ($mdCount + $pmMeetings) : $sumCountByTitle('Operations', 'meeting');
        if ($meetingsVal > 0) {
            $setAuto('ops_meetings_held', $meetingsVal, ($mdCount + $pmMeetings) > 0 ? 'Auto: MD & PM Meetings' : 'Auto: Checklist');
        }

        $opsEventsVal = ($trEngCnt + $expEventCnt) > 0 ? ($trEngCnt + $expEventCnt) : $sumCountByTitle('HR', 'engagement');
        if ($opsEventsVal > 0) {
            $setAuto('ops_events_held', $opsEventsVal, ($trEngCnt + $expEventCnt) > 0 ? 'Auto: Tracker & Expenses' : 'Auto: Checklist');
        }

        $opsEventCostVal = ($trEngAmt + $expEventCost) > 0 ? ($trEngAmt + $expEventCost) : $sumAmountByTitle('HR', 'engagement');
        if ($opsEventCostVal > 0) {
            $setAuto('ops_event_cost', number_format($opsEventCostVal, 2, '.', ''), ($trEngAmt + $expEventCost) > 0 ? 'Auto: Tracker & Expenses' : 'Auto: Checklist');
        }

        $rows = [];
        $totalExpenses = 0.0;

        foreach (self::combinedReportDefinitions() as $index => $def) {
            $key = $def['key'];
            $savedRow = $saved->get($key);

            $value = '';
            $remarks = '';
            $hasSavedVal = false;
            if ($savedRow) {
                $value = $def['type'] === 'text'
                    ? (string) ($savedRow->value_text ?? '')
                    : ($savedRow->numeric_value !== null ? (string) $savedRow->numeric_value : (string) ($savedRow->value_text ?? ''));
                $remarks = (string) ($savedRow->remarks ?? '');
                $hasSavedVal = ($value !== '');
            }

            $isAutoFilled = false;
            $sourceLabel = $autoSources[$key] ?? 'Manual';
            if (! $hasSavedVal && array_key_exists($key, $autoDefaults)) {
                $valCandidate = $autoDefaults[$key];
                if ($valCandidate !== '' && $valCandidate !== null) {
                    $value = (string) $valCandidate;
                    $isAutoFilled = true;
                }
            } elseif ($hasSavedVal) {
                $sourceLabel = 'Saved' . (! empty($autoSources[$key]) ? ' (' . $autoSources[$key] . ')' : '');
            }

            if ($def['is_expense'] && is_numeric($value)) {
                $totalExpenses += (float) $value;
            }

            $rows[] = [
                'sort_order' => $index + 1,
                'department' => $def['department'],
                'key' => $key,
                'label' => $def['label'],
                'type' => $def['type'],
                'is_expense' => $def['is_expense'],
                'value' => $value,
                'remarks' => $remarks,
                'is_auto' => $isAutoFilled,
                'is_saved' => $hasSavedVal,
                'source_label' => $sourceLabel,
            ];
        }

        return [
            'report_month' => $reportMonth,
            'rows' => $rows,
            'total_expenses' => $totalExpenses,
        ];
    }
}
