<?php

namespace App\Http\Controllers;

use App\Category;
use App\ProjectChecklist;
use App\ProjectTask;
use App\User;
use App\Utils\Util;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AlertsController extends Controller
{
    protected Util $commonUtil;

    public function __construct(Util $commonUtil)
    {
        $this->commonUtil = $commonUtil;
    }

    /**
     * Full Alerts Center page for every employee and user.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $business_id = (int) session('user.business_id', $user->business_id);

        $rawNotifications = $user->notifications()
            ->orderBy('created_at', 'DESC')
            ->limit(200)
            ->get();

        $parsedList = $this->commonUtil->parseNotifications($rawNotifications);
        $unreadCount = $user->unreadNotifications()->count();

        // Filter dropdown datasets
        $departments = Category::where('business_id', $business_id)
            ->where('category_type', 'hrm_department')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();

        $employees = User::where('business_id', $business_id)
            ->user()
            ->active()
            ->notLeft()
            ->orderBy('first_name')
            ->get(['id', 'surname', 'first_name', 'last_name', 'essentials_department_id'])
            ->mapWithKeys(function ($u) {
                $name = trim(($u->surname ?? '').' '.($u->first_name ?? '').' '.($u->last_name ?? ''));
                return [$u->id => $name ?: ('User #'.$u->id)];
            })
            ->toArray();

        $projectsCollection = ProjectChecklist::where('business_id', $business_id)
            ->visibleToUser((int) $user->id)
            ->with(['users:id,surname,first_name,last_name,essentials_department_id', 'projectLead:id,surname,first_name,last_name,essentials_department_id'])
            ->orderBy('project_name')
            ->get();

        $projects = $projectsCollection->pluck('project_name', 'id')->toArray();
        $projectsById = $projectsCollection->keyBy('id');

        $tasks = ProjectTask::whereIn('project_checklist_id', array_keys($projects) ?: [0])
            ->orderByDesc('id')
            ->limit(200)
            ->pluck('task_name', 'id')
            ->toArray();

        $tz = session('business.time_zone') ?: config('app.timezone');
        $todayStr = Carbon::now($tz)->toDateString();
        $yesterdayStr = Carbon::now($tz)->subDay()->toDateString();

        // Active filters from GET
        $filterDept = trim((string) $request->input('department', ''));
        $filterEmp = trim((string) $request->input('employee', ''));
        $filterProj = trim((string) $request->input('project', ''));
        $filterTask = trim((string) $request->input('task', ''));
        $filterQ = trim((string) $request->input('q', ''));

        $groupedAlerts = [];
        $newCount = 0;
        $updatedCount = 0;
        $totalCount = 0;

        $isAdminAlertsUser = $user->can('superadmin')
            || $user->hasRole('Admin#' . $user->business_id)
            || $user->roles()->where('name', 'like', 'Admin#%')->exists();
        $restrictAlertsToMyTasks = ! $isAdminAlertsUser && $user->can('project_checklist.view_my_assigned_tasks');
        $myAssignedTaskIds = [];
        $myAssignedTaskNames = [];
        if ($restrictAlertsToMyTasks) {
            $uid = (int) $user->id;
            $myTasks = ProjectTask::where('user_id', $uid)
                ->orWhereHas('users', function ($uq) use ($uid) {
                    $uq->where('users.id', $uid);
                })
                ->get(['id', 'task_name']);
            $myAssignedTaskIds = $myTasks->pluck('id')->flip()->all();
            $myAssignedTaskNames = $myTasks->pluck('task_name')
                ->filter()
                ->map(function ($n) {
                    return mb_strtolower(trim((string) $n));
                })
                ->unique()
                ->values()
                ->all();
        }

        foreach ($rawNotifications as $idx => $raw) {
            $parsed = $parsedList[$idx] ?? null;
            $data = is_array($raw->data) ? $raw->data : [];

            $rawMsgHtml = $parsed['msg'] ?? ($data['msg'] ?? '');
            $plainMsg = trim(preg_replace('/\s+/', ' ', strip_tags((string) $rawMsgHtml)));
            if ($plainMsg === '') {
                continue;
            }

            $link = (string) ($parsed['link'] ?? ($data['link'] ?? '#'));
            $link = preg_replace('#/project-checklist/(\d+)#', '/project-checklists/$1', $link);

            if ($restrictAlertsToMyTasks) {
                $alertTaskId = (int) ($data['project_task_id'] ?? 0);
                if ($alertTaskId <= 0 && preg_match('#/project-tasks/(\d+)#', $link, $tm)) {
                    $alertTaskId = (int) $tm[1];
                }
                if ($alertTaskId > 0) {
                    if (! isset($myAssignedTaskIds[$alertTaskId])) {
                        continue;
                    }
                } elseif (preg_match('#/project-checklists/\d+#', $link)) {
                    $lowPlain = mb_strtolower($plainMsg);
                    $matchesMyTask = false;
                    foreach ($myAssignedTaskNames as $tName) {
                        if ($tName !== '' && mb_strpos($lowPlain, $tName) !== false) {
                            $matchesMyTask = true;
                            break;
                        }
                    }
                    if (! $matchesMyTask) {
                        continue;
                    }
                }
            }

            $createdAt = Carbon::parse($raw->created_at)->setTimezone($tz);
            $dateKey = $createdAt->toDateString();

            if ($dateKey === $todayStr) {
                $groupLabel = 'Today';
            } elseif ($dateKey === $yesterdayStr) {
                $groupLabel = 'Yesterday';
            } else {
                $groupLabel = $createdAt->format('d M Y');
            }

            $meta = $this->classifyAlert($raw->type, $data, $plainMsg, $link);

            // Split into crisp Title + Description
            $title = $plainMsg;
            $description = $plainMsg;
            if (strpos($plainMsg, ':') !== false) {
                [$left, $right] = explode(':', $plainMsg, 2);
                if (mb_strlen(trim($left)) <= 50 && trim($right) !== '') {
                    $title = trim($right);
                    $description = $plainMsg;
                }
            }

            // Enrich metadata from linked project if present
            $deptLabel = '';
            $empLabel = '';
            $projLabel = '';
            $taskLabel = '';
            if (preg_match('#/project-checklists/(\d+)#', $link, $m)) {
                $pid = (int) $m[1];
                $projObj = $projectsById->get($pid);
                if ($projObj) {
                    $projLabel = (string) $projObj->project_name;
                    $empNames = [];
                    $deptNames = [];
                    foreach ($projObj->users as $pu) {
                        $empNames[] = trim(($pu->surname ?? '').' '.($pu->first_name ?? '').' '.($pu->last_name ?? ''));
                        if (! empty($pu->essentials_department_id) && isset($departments[$pu->essentials_department_id])) {
                            $deptNames[] = $departments[$pu->essentials_department_id];
                        }
                    }
                    $empLabel = implode(', ', array_slice(array_values(array_unique(array_filter($empNames))), 0, 3));
                    $deptLabel = implode(', ', array_slice(array_values(array_unique(array_filter($deptNames))), 0, 2));
                }
            }
            if ($meta['category'] === 'task' && $title !== '') {
                $taskLabel = mb_strimwidth($title, 0, 70, '...');
            }

            $searchable = strtolower($plainMsg.' '.$deptLabel.' '.$empLabel.' '.$projLabel.' '.$taskLabel);

            // Apply dropdown filters
            if ($filterDept !== '' && isset($departments[(int) $filterDept])) {
                if (stripos($searchable, strtolower($departments[(int) $filterDept])) === false) {
                    continue;
                }
            }
            if ($filterEmp !== '' && isset($employees[(int) $filterEmp])) {
                if (stripos($searchable, strtolower($employees[(int) $filterEmp])) === false) {
                    continue;
                }
            }
            if ($filterProj !== '' && isset($projects[(int) $filterProj])) {
                if (stripos($searchable, strtolower($projects[(int) $filterProj])) === false) {
                    continue;
                }
            }
            if ($filterTask !== '' && isset($tasks[(int) $filterTask])) {
                if (stripos($searchable, strtolower($tasks[(int) $filterTask])) === false) {
                    continue;
                }
            }
            if ($filterQ !== '' && stripos($searchable, strtolower($filterQ)) === false) {
                continue;
            }

            $totalCount++;
            if ($meta['event_kind'] === 'new') {
                $newCount++;
            } else {
                $updatedCount++;
            }

            $groupedAlerts[$groupLabel][] = [
                'id' => (string) $raw->id,
                'is_unread' => empty($raw->read_at),
                'category' => $meta['category'],
                'event_kind' => $meta['event_kind'],
                'event_label' => $meta['label'],
                'dot_color' => $meta['dot_color'],
                'title' => $title,
                'description' => $description,
                'dept_label' => $deptLabel,
                'emp_label' => $empLabel,
                'proj_label' => $projLabel,
                'task_label' => $taskLabel,
                'full_msg' => $searchable,
                'link' => $link,
                'time_str' => $createdAt->format('g:i A'),
                'date_str' => $createdAt->format('d M Y'),
                'ago_str' => $createdAt->diffForHumans(),
            ];
        }

        return view('alerts.index', compact(
            'groupedAlerts',
            'unreadCount',
            'newCount',
            'updatedCount',
            'totalCount',
            'departments',
            'employees',
            'projects',
            'tasks',
            'filterDept',
            'filterEmp',
            'filterProj',
            'filterTask',
            'filterQ'
        ));
    }

    /**
     * Mark a single alert as read and redirect straight to its target page.
     */
    public function open(Request $request, string $id)
    {
        $user = auth()->user();
        $notification = $user->notifications()->where('id', $id)->first();

        if (! $notification) {
            return redirect()->route('alerts.index');
        }

        if (empty($notification->read_at)) {
            $notification->markAsRead();
        }

        $parsed = $this->commonUtil->parseNotifications(collect([$notification]));
        $link = $parsed[0]['link'] ?? ($notification->data['link'] ?? '');

        if (! empty($link) && $link !== '#') {
            $link = preg_replace('#/project-checklist/(\d+)#', '/project-checklists/$1', (string) $link);

            return redirect()->to($link);
        }

        return redirect()->route('alerts.index');
    }

    /**
     * Mark a single alert as read via AJAX.
     */
    public function markRead(string $id)
    {
        $user = auth()->user();
        $notification = $user->notifications()->where('id', $id)->first();
        if ($notification && empty($notification->read_at)) {
            $notification->markAsRead();
        }

        return response()->json([
            'success' => true,
            'total_unread' => $user->unreadNotifications()->count(),
        ]);
    }

    /**
     * Mark all alerts as read for the logged-in user.
     */
    public function markAllRead(Request $request)
    {
        $user = auth()->user();
        $user->unreadNotifications()->update(['read_at' => now()]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'total_unread' => 0]);
        }

        return redirect()->route('alerts.index')->with('success', 'All alerts marked as read.');
    }

    private function classifyAlert(string $type, array $data, string $plainMsg, string $link): array
    {
        $cat = strtolower((string) ($data['category'] ?? ''));
        $lowType = strtolower($type);
        $lowMsg = strtolower($plainMsg);

        $isNew = str_contains($lowMsg, 'new task')
            || str_contains($lowMsg, 'assigned')
            || str_contains($lowMsg, 'created')
            || str_contains($lowMsg, 'added')
            || str_contains($lowType, 'newtask');

        $eventKind = $isNew ? 'new' : 'updated';

        if ($cat === 'chat' || str_contains($lowType, 'message') || str_contains($lowMsg, 'team chat') || str_contains($link, '/chat')) {
            return ['category' => 'chat', 'event_kind' => $eventKind, 'label' => 'Team Chat', 'dot_color' => '#22c55e'];
        }
        if ($cat === 'leave' || str_contains($lowType, 'leave') || str_contains($lowMsg, 'leave')) {
            return ['category' => 'leave', 'event_kind' => $eventKind, 'label' => 'Leave updated', 'dot_color' => '#f59e0b'];
        }
        if ($cat === 'policy' || str_contains($lowType, 'policy') || str_contains($lowMsg, 'policy')) {
            return ['category' => 'policy', 'event_kind' => $eventKind, 'label' => 'Policy updated', 'dot_color' => '#a855f7'];
        }
        if ($cat === 'task' || $cat === 'project' || str_contains($lowType, 'task') || str_contains($lowType, 'todo') || str_contains($lowMsg, 'task') || str_contains($lowMsg, 'project')) {
            return [
                'category' => 'task',
                'event_kind' => $eventKind,
                'label' => $isNew ? 'New task' : 'Task updated',
                'dot_color' => $isNew ? '#22c55e' : '#3b82f6',
            ];
        }

        return [
            'category' => 'other',
            'event_kind' => $eventKind,
            'label' => $isNew ? 'New update' : 'Updates',
            'dot_color' => '#38bdf8',
        ];
    }
}
