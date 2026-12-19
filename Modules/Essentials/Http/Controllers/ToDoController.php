<?php

namespace Modules\Essentials\Http\Controllers;

use App\Media;
use App\ProjectChecklist;
use App\ProjectTask;
use App\ProjectTaskStatusLog;
use App\User;
use App\Utils\ModuleUtil;
use App\Utils\NotificationUtil;
use App\Utils\ProjectTaskStatusTimingUtil;
use App\Utils\Util;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;
use Modules\Essentials\Entities\EssentialsDesignationKra;
use Modules\Essentials\Entities\EssentialsKpiDailyLog;
use Modules\Essentials\Entities\EssentialsTodoComment;
use Modules\Essentials\Entities\ToDo;
use Modules\Essentials\Utils\EodPerformanceUtil;
use Modules\Essentials\Notifications\NewTaskCommentNotification;
use Modules\Essentials\Notifications\NewTaskDocumentNotification;
use Modules\Essentials\Notifications\NewTaskNotification;
use Spatie\Activitylog\Models\Activity;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\DB;
use App\Models\GlobalFunction;
use Illuminate\Support\Collection;


class ToDoController extends Controller
{
    /**
     * All Utils instance.
     */
    protected $commonUtil;

    protected $moduleUtil;

    /**
     * Constructor
     *
     * @param CommonUtil
     * @return void
     */
    public function __construct(Util $commonUtil, ModuleUtil $moduleUtil)
    {
        $this->commonUtil = $commonUtil;
        $this->moduleUtil = $moduleUtil;

        $this->priority_colors = [
            'low' => 'bg-green',
            'medium' => 'bg-yellow',
            'high' => 'bg-orange',
            'urgent' => 'bg-red',
        ];

        $this->status_colors = [
            // Status keys are stored as display values in this app
            'Incomplete' => 'bg-red',
            'In progress' => 'bg-light-blue',
            'In review' => 'bg-yellow',
            'Completed' => 'bg-green',
        ];
    }

    /**
     * Format datetime for DataTables (same logic as @format_datetime directive).
     *
     * @param  mixed  $value
     * @return string
     */
    protected function formatTodoDatetime($value)
    {
        if (empty($value)) {
            return '';
        }
        $timeFormat = session('business.time_format') == 24 ? 'H:i' : 'h:i A';
        $dateFormat = session('business.date_format');

        return \Carbon\Carbon::createFromTimestamp(strtotime($value))->format($dateFormat.' '.$timeFormat);
    }

    /**
     * Dedicated role: can manage only location-scoped TODOs.
     */
    protected function isTodoLocationManager(int $business_id): bool
    {
        return auth()->user()->hasRole('Todo Location Manager#'.$business_id)
            || auth()->user()->hasRole('Todo Location Manager');
    }

    /**
     * Get permitted location ids for TODO location manager.
     */
    protected function getTodoManagerLocations(int $business_id): array
    {
        $currentUser = auth()->user();
        $permitted_locations = $currentUser->permitted_locations($business_id);
        if ($permitted_locations === 'all') {
            return (array) \App\BusinessLocation::where('business_id', $business_id)->pluck('id')->all();
        }
        if (empty($permitted_locations) && ! empty($currentUser->location_id)) {
            return [(int) $currentUser->location_id];
        }

        return array_map('intval', (array) $permitted_locations);
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    /**
     * Build base ProjectTask query with role/location visibility and request filters.
     */
    protected function buildProjectTasksBaseQuery(Request $request, int $business_id, bool $applyFilters = true)
    {
        $is_todo_location_manager = $this->isTodoLocationManager($business_id);
        $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);
        $currentUser = auth()->user();
        $auth_id = (int) $currentUser->id;
        $user_role_id = $currentUser->roleId ?? 0;

        $tasks = ProjectTask::query()
            ->join('project_checklists as pc', 'project_tasks.project_checklist_id', '=', 'pc.id')
            ->where('pc.business_id', $business_id);

        if ($currentUser->can('superadmin') || $is_admin) {
            // Full visibility within business
        } elseif ($user_role_id == 14 || $is_todo_location_manager) {
            $admin_user_ids = $this->commonUtil->getAdminUserIds($business_id);
            $permitted_locations = $this->getTodoManagerLocations($business_id);
            if ($permitted_locations === 'all') {
                $permitted_locations = \App\BusinessLocation::where('business_id', $business_id)->pluck('id')->all();
            }

            if (empty($permitted_locations)) {
                $tasks->whereRaw('1 = 0');
            } else {
                $tasks->where(function ($q) use ($permitted_locations, $admin_user_ids, $auth_id) {
                    $q->whereHas('users', function ($sq) use ($permitted_locations, $admin_user_ids) {
                        $sq->whereIn('users.location_id', (array) $permitted_locations);
                        if (! empty($admin_user_ids)) {
                            $sq->whereNotIn('users.id', $admin_user_ids);
                        }
                    })->orWhereHas('assignedUser', function ($sq) use ($permitted_locations, $admin_user_ids) {
                        $sq->whereIn('users.location_id', (array) $permitted_locations);
                        if (! empty($admin_user_ids)) {
                            $sq->whereNotIn('users.id', $admin_user_ids);
                        }
                    })->orWhere('project_tasks.user_id', $auth_id)
                      ->orWhere('pc.created_by', $auth_id);
                });
            }
        } else {
            $restrictMyTasks = $currentUser->can('project_checklist.view_my_assigned_tasks');
            $tasks->where(function ($q) use ($auth_id, $restrictMyTasks) {
                $q->where('project_tasks.user_id', $auth_id)
                    ->orWhereHas('users', function ($sq) use ($auth_id) {
                        $sq->where('users.id', $auth_id);
                    });
                if (! $restrictMyTasks) {
                    $q->orWhere('pc.created_by', $auth_id);
                }
            });
        }

        if ($applyFilters) {
            if (! empty($request->priority)) {
                $tasks->where('project_tasks.priority', $request->priority);
            }

            if (! empty($request->status)) {
                $statusFilter = strtolower(trim((string) $request->status));
                $hasTaskStatusText = Schema::hasColumn('project_tasks', 'task_status_text');
                if ($statusFilter === 'completed' || $statusFilter === 'complete') {
                    $tasks->where(function ($q) use ($hasTaskStatusText) {
                        $q->where('project_tasks.status', 1);
                        if ($hasTaskStatusText) {
                            $q->orWhere('project_tasks.task_status_text', 'complete');
                        }
                    });
                } elseif ($statusFilter === 'in progress' || $statusFilter === 'inprogress') {
                    $tasks->where('project_tasks.status', 0)
                        ->where(function ($q) use ($hasTaskStatusText) {
                            $q->where('project_tasks.review_status', 'inprogress');
                            if ($hasTaskStatusText) {
                                $q->orWhere('project_tasks.task_status_text', 'inprogress');
                            }
                        });
                } elseif ($statusFilter === 'in review' || $statusFilter === 'in_review') {
                    $tasks->where('project_tasks.status', 0)
                        ->where(function ($q) use ($hasTaskStatusText) {
                            $q->where('project_tasks.review_status', 'in_review');
                            if ($hasTaskStatusText) {
                                $q->orWhere('project_tasks.task_status_text', 'in_review');
                            }
                        });
                } elseif ($statusFilter === 'incomplete' || $statusFilter === 'new') {
                    $tasks->where('project_tasks.status', 0)
                        ->where(function ($q) use ($hasTaskStatusText) {
                            $q->where(function ($sub) {
                                $sub->whereNull('project_tasks.review_status')
                                    ->orWhere('project_tasks.review_status', '')
                                    ->orWhere('project_tasks.review_status', 'incomplete');
                            });
                            if ($hasTaskStatusText) {
                                $q->where(function ($sub) {
                                    $sub->whereNull('project_tasks.task_status_text')
                                        ->orWhere('project_tasks.task_status_text', '')
                                        ->orWhere('project_tasks.task_status_text', 'incomplete');
                                });
                            }
                        });
                }
            }

            if (! empty($request->user_id)) {
                $filterUid = (int) $request->user_id;
                $tasks->where(function ($q) use ($filterUid) {
                    $q->where('project_tasks.user_id', $filterUid)
                        ->orWhereHas('users', function ($sq) use ($filterUid) {
                            $sq->where('users.id', $filterUid);
                        });
                });
            }

            if (! empty($request->start_date) && ! empty($request->end_date)) {
                $start = $request->start_date;
                $end = $request->end_date;
                $tasks->where(function ($q) use ($start, $end) {
                    $q->whereBetween(DB::raw('DATE(project_tasks.start_date)'), [$start, $end])
                        ->orWhere(function ($sub) use ($start, $end) {
                            $sub->whereNull('project_tasks.start_date')
                                ->whereBetween(DB::raw('DATE(project_tasks.created_at)'), [$start, $end]);
                        });
                });
            }
        }

        return $tasks;
    }

    /**
     * Map a ProjectTask workflow status to To-Do display status key.
     */
    protected function mapProjectTaskStatusKey(ProjectTask $task): string
    {
        if ((int) ($task->status ?? 0) === 1) {
            return 'Completed';
        }
        $wf = class_exists(ProjectTaskStatusTimingUtil::class)
            ? ProjectTaskStatusTimingUtil::resolveWorkflowStatus($task)
            : strtolower(trim((string) ($task->task_status_text ?? $task->review_status ?? 'incomplete')));

        switch ($wf) {
            case 'complete':
                return 'Completed';
            case 'inprogress':
                return 'In progress';
            case 'in_review':
                return 'In review';
            case 'correction_needed':
                return 'Correction needed';
            case 'to_be_tested':
                return 'To be tested';
            case 'cancelled':
                return 'Cancelled';
            default:
                return 'Incomplete';
        }
    }

    /**
     * Display a listing of the resource (sourced exclusively from ProjectTask).
     *
     * @return Response
     */
    public function index(Request $request)
    {
        $business_id = (int) request()->session()->get('user.business_id');
        $is_todo_location_manager = $this->isTodoLocationManager($business_id);
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }
        $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);

        $auth_id = auth()->user()->id;

        $task_statuses = ToDo::getTaskStatus();
        $priorities = ToDo::getTaskPriorities();

        if (request()->ajax()) {
            $hasDescriptionCol = Schema::hasColumn('project_tasks', 'description');
            $tasks = $this->buildProjectTasksBaseQuery($request, $business_id, true)
                ->with(['users.department', 'assignedUser.department', 'project.createdBy', 'todo'])
                ->select([
                    'project_tasks.*',
                    'project_tasks.task_name as task',
                    'project_tasks.start_date as date',
                    'pc.project_name as project_name',
                ]);

            return Datatables::of($tasks)
                ->addColumn(
                    'action',
                    function ($row) use ($is_todo_location_manager) {
                        $mappedStatus = $this->mapProjectTaskStatusKey($row);
                        $html = '<div class="btn-group">
                            <button type="button" class="btn btn-info dropdown-toggle btn-xs" data-toggle="dropdown" aria-expanded="false">'.__('messages.actions').'<span class="caret"></span><span class="sr-only">Toggle Dropdown</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-right" role="menu">';

                        $html .= '<li><a href="'.route('project-tasks.view', [$row->id]).'" ><i class="fa fa-eye"></i> '.__('messages.view').'</a></li>';

                        $html .= '<li><a href="#" class="change_status" data-status="'.$mappedStatus.'" data-task_id="'.$row->id.'"><i class="fas fa-check-circle"></i> '.__('essentials::lang.change_status').'</a></li>';

                        if (auth()->user()->can('essentials.delete_todos') || auth()->user()->can('project_checklist.update') || $is_todo_location_manager) {
                            $html .= '<li><a href="#" data-href="'.action([\Modules\Essentials\Http\Controllers\ToDoController::class, 'destroy'], [$row->id]).'" class="delete_task" ><i class="fa fa-trash"></i> '.__('messages.delete').'</a></li>';
                        }

                        $html .= '</ul></div>';

                        return $html;
                    }
                )
                ->addColumn('task_id', function ($row) {
                    return $row->task_code;
                })
                ->orderColumn('task_id', 'project_tasks.id $1')
                ->filterColumn('task_id', function ($query, $keyword) {
                    $num = preg_replace('/[^0-9]/', '', (string) $keyword);
                    $query->where(function ($q) use ($keyword, $num) {
                        $q->where('project_tasks.id', 'like', "%{$keyword}%");
                        if ($num !== '') {
                            $q->orWhere('project_tasks.id', (int) $num);
                        }
                    });
                })
                ->addColumn('assigned_by', function ($row) {
                    return ($row->project && $row->project->createdBy) ? $row->project->createdBy->user_full_name : '-';
                })
                ->addColumn('view_url', function ($row) {
                    return route('project-tasks.view', [$row->id]);
                })
                ->addColumn('department', function ($row) {
                    $assigned = $row->users->isNotEmpty() ? $row->users : ($row->assignedUser ? collect([$row->assignedUser]) : collect());
                    $depts = [];
                    foreach ($assigned as $user) {
                        $depts[] = ! empty($user->department) ? $user->department->name : '-';
                    }

                    return ! empty($depts) ? implode(', ', $depts) : '-';
                })
                ->filterColumn('department', function ($query, $keyword) {
                    $query->whereHas('users.department', function ($q) use ($keyword) {
                        $q->where('categories.name', 'like', "%{$keyword}%");
                    });
                })
                ->addColumn('users', function ($row) {
                    $assigned = $row->users->isNotEmpty() ? $row->users : ($row->assignedUser ? collect([$row->assignedUser]) : collect());
                    $names = [];
                    foreach ($assigned as $user) {
                        $names[] = ! empty($user) ? $user->user_full_name : '-';
                    }

                    return ! empty($names) ? implode(', ', $names) : '-';
                })
                ->editColumn('project_name', function ($row) {
                    if ($row->project) {
                        $url = action([\App\Http\Controllers\ProjectChecklistController::class, 'show'], [$row->project->id]);

                        return '<a href="' . $url . '">' . htmlspecialchars($row->project->project_name, ENT_QUOTES, 'UTF-8') . '</a>';
                    }

                    return '-';
                })
                ->editColumn('created_at', function ($row) {
                    return $this->formatTodoDatetime($row->created_at);
                })
                ->editColumn('date', function ($row) {
                    $formatted = $this->formatTodoDatetime($row->start_date);

                    return $formatted !== '' ? '<span style="white-space:nowrap;">' . e($formatted) . '</span>' : '-';
                })
                ->orderColumn('date', 'project_tasks.start_date $1')
                ->editColumn('due_date', function ($row) {
                    return ! empty($row->due_date) ? \Carbon\Carbon::parse($row->due_date)->format('d-m-Y') : '-';
                })
                ->editColumn('end_date', function ($row) {
                    $rawEnd = $row->end_date;
                    $isValidEnd = false;
                    if (! empty($rawEnd)) {
                        try {
                            $parsedEnd = \Carbon\Carbon::parse($rawEnd);
                            $isValidEnd = ($parsedEnd->year > 1900 && $parsedEnd->year < 2100);
                        } catch (\Throwable $e) {
                            $isValidEnd = false;
                        }
                    }

                    if (! $isValidEnd && (int) ($row->status ?? 0) === 1 && ! empty($row->updated_at)) {
                        $rawEnd = $row->updated_at;
                        $isValidEnd = true;
                    }

                    if (! $isValidEnd || empty($rawEnd)) {
                        return '<span class="text-muted">-</span>';
                    }

                    $formatted = $this->formatTodoDatetime($rawEnd);

                    return $formatted !== '' ? '<span style="white-space:nowrap;">' . e($formatted) . '</span>' : '<span class="text-muted">-</span>';
                })
                ->addColumn('estimated_time', function ($row) {
                    if (empty($row->start_date)) {
                        return '<span class="estimated-time-label text-muted" title="Start date not set">No start date</span>';
                    }

                    try {
                        $start = \Carbon\Carbon::parse($row->start_date);
                    } catch (\Throwable $e) {
                        return '<span class="estimated-time-label text-muted">Invalid start date</span>';
                    }

                    $now = \Carbon\Carbon::now();
                    $mappedStatus = $this->mapProjectTaskStatusKey($row);
                    $statusLower = strtolower($mappedStatus);

                    $validEnd = null;
                    if (! empty($row->end_date)) {
                        try {
                            $candidate = \Carbon\Carbon::parse($row->end_date);
                            if ($candidate->year > 1900 && $candidate->year < 2100) {
                                $validEnd = $candidate;
                            }
                        } catch (\Throwable $e) {
                            $validEnd = null;
                        }
                    }

                    $formatDuration = function (\Carbon\Carbon $from, \Carbon\Carbon $to) {
                        if ($to->lte($from)) {
                            return '';
                        }
                        $diff = $from->diff($to);
                        $parts = [];
                        if ($diff->days > 0) {
                            $parts[] = $diff->days . ' day' . ($diff->days > 1 ? 's' : '');
                        }
                        if ($diff->h > 0) {
                            $parts[] = $diff->h . ' hour' . ($diff->h > 1 ? 's' : '');
                        }
                        if ($diff->i > 0) {
                            $parts[] = $diff->i . ' minute' . ($diff->i > 1 ? 's' : '');
                        }

                        return implode(', ', $parts);
                    };

                    if ($statusLower === 'completed') {
                        $end = $validEnd;
                        if (! $end && ! empty($row->updated_at)) {
                            try {
                                $end = \Carbon\Carbon::parse($row->updated_at);
                            } catch (\Throwable $e) {
                                $end = $start->copy();
                            }
                        }
                        if (! $end) {
                            $end = $start->copy();
                        }

                        $durText = $formatDuration($start, $end);
                        $tooltip = 'From: ' . $start->format('d-m-Y H:i') . ' To: ' . $end->format('d-m-Y H:i');
                        if ($durText === '') {
                            return '<span class="estimated-time-label label-success" style="white-space:nowrap;" title="' . e($tooltip) . '">Instant</span>';
                        }

                        return '<span class="estimated-time-label label-success" style="white-space:nowrap;" title="' . e($tooltip) . '">' . e($durText) . '</span>';
                    }

                    $targetEnd = ($validEnd && $validEnd->gt($start)) ? $validEnd : $now;
                    $durText = $formatDuration($start, $targetEnd);
                    $isPlanned = ($validEnd && $validEnd->gt($start));
                    $tooltip = 'From: ' . $start->format('d-m-Y H:i') . ' To: ' . $targetEnd->format('d-m-Y H:i') . ($isPlanned ? ' (Planned)' : ' (Elapsed)');
                    $label_class = ($statusLower === 'in progress')
                        ? 'label-warning'
                        : ($statusLower === 'incomplete' ? 'label-danger' : 'label-info');

                    if ($durText === '') {
                        return '<span class="estimated-time-label text-muted" style="white-space:nowrap;" title="' . e($tooltip) . '">Just started</span>';
                    }

                    return '<span class="estimated-time-label ' . $label_class . '" style="white-space:nowrap;" title="' . e($tooltip) . '">' . e($durText) . '</span>';
                })
                ->editColumn('status', function ($row) {
                    $mappedStatus = $this->mapProjectTaskStatusKey($row);
                    $bg_color = ! empty($this->status_colors[$mappedStatus]) ? $this->status_colors[$mappedStatus] : 'bg-gray';

                    return '<a href="#" class="change_status" data-status="'.$mappedStatus.'" data-task_id="'.$row->id.'"><span class="label '.$bg_color.'"> '.$mappedStatus.'</span></a>';
                })
                ->filterColumn('task', function ($query, $keyword) {
                    $query->where('project_tasks.task_name', 'like', "%{$keyword}%");
                })
                ->filterColumn('description', function ($query, $keyword) use ($hasDescriptionCol) {
                    $query->where(function ($q) use ($keyword, $hasDescriptionCol) {
                        $q->where('project_tasks.remark', 'like', "%{$keyword}%");
                        if ($hasDescriptionCol) {
                            $q->orWhere('project_tasks.description', 'like', "%{$keyword}%");
                        }
                    });
                })
                ->editColumn('description', function ($row) use ($hasDescriptionCol) {
                    $todoDesc = ($row->todo && ! empty($row->todo->description)) ? trim((string) $row->todo->description) : '';
                    $ptDesc = $hasDescriptionCol ? trim((string) ($row->description ?? '')) : '';
                    $renderPtDesc = $ptDesc !== '' ? ($ptDesc !== strip_tags($ptDesc) ? $ptDesc : nl2br(e($ptDesc))) : '';
                    if ($todoDesc !== '' && $ptDesc !== '' && mb_strtolower(strip_tags($todoDesc)) !== mb_strtolower(strip_tags($ptDesc))) {
                        return $todoDesc . '<hr style="margin:4px 0;">' . $renderPtDesc;
                    }
                    if ($todoDesc !== '') {
                        return $todoDesc;
                    }
                    if ($ptDesc !== '') {
                        return $renderPtDesc;
                    }

                    return $row->remark;
                })
                ->removeColumn('id')
                ->rawColumns(['task', 'action', 'status', 'description', 'date', 'end_date', 'estimated_time', 'project_name'])
                ->make(true);
        }

        $users = [];
        if (auth()->user()->can('essentials.assign_todos') || $is_todo_location_manager) {
            $currentUser = auth()->user();
            $user_role_id = $currentUser->roleId ?? 0;
            
            if ($user_role_id == 1) {
                // Admin role - Show all users
                $users = User::forDropdown($business_id, false, false, false, true);
            } elseif ($user_role_id == 14 || $is_todo_location_manager) {
                // Sub-admin role - Show users from permitted locations (or all locations if explicitly allowed)
                $permitted_locations = $this->getTodoManagerLocations((int) $business_id);
                if ($permitted_locations !== 'all' && empty($permitted_locations) && !empty($currentUser->location_id)) {
                    $permitted_locations = [$currentUser->location_id];
                }
                $location_users_query = User::where('business_id', $business_id)
                    ->user()
                    ->active()
                    ->notLeft()
                    ->select('id', 'first_name', 'last_name', 'surname');

                if ($permitted_locations !== 'all') {
                    $permitted_locations = (array) $permitted_locations;
                    if (!empty($permitted_locations)) {
                        $location_users_query->whereIn('location_id', $permitted_locations);
                    } else {
                        $location_users_query->where('id', $auth_id);
                    }
                }

                $location_users = $location_users_query->get();
                $users = $location_users->mapWithKeys(function ($user) {
                    $full_name = trim(($user->surname ?? '') . ' ' . ($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
                    return [$user->id => $full_name];
                })->filter(function ($name) {
                    return !empty(trim($name));
                });
            } else {
                // Other roles - Show only themselves
                $current_user = User::find($auth_id);
                if ($current_user) {
                    $full_name = trim(($current_user->surname ?? '') . ' ' . ($current_user->first_name ?? '') . ' ' . ($current_user->last_name ?? ''));
                    $users = [$auth_id => $full_name];
                }
            }
            
            //echo "<pre>";print_r($users);die;
        }

        // Check if dashboard view is requested
        if (request()->get('view') === 'dashboard') {
            return view('essentials::todo.dashboard')->with(compact('users', 'task_statuses', 'priorities', 'is_admin'));
        }

        return view('essentials::todo.index')->with(compact('users', 'task_statuses', 'priorities', 'is_admin'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
         $auth_id = auth()->user()->id;
        $business_id = request()->session()->get('user.business_id');
        $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);
        $is_todo_location_manager = $this->isTodoLocationManager((int) $business_id);
        
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module')) && ! auth()->user()->can('essentials.add_todos') && ! $is_todo_location_manager) {
            abort(403, 'Unauthorized action.');
        }

        $users = [];
        if (auth()->user()->can('essentials.assign_todos') || $is_todo_location_manager) {
            $currentUser = auth()->user();
            $user_role_id = $currentUser->roleId ?? 0;
            
            if ($user_role_id == 1) {
                // Admin role - Show all users
                $users = User::forDropdown($business_id, false, false, false, true);
            } elseif ($user_role_id == 14 || $is_todo_location_manager) {
                // Sub-admin role - Show users from permitted locations only
                // Exclude admin users
                $admin_user_ids = $this->commonUtil->getAdminUserIds($business_id);
                
                $permitted_locations = $this->getTodoManagerLocations((int) $business_id);
                
                if ($permitted_locations !== 'all' && !empty($permitted_locations)) {
                    // Get users from permitted locations, excluding admins
                    $location_users = User::where('business_id', $business_id)
                        ->user()
                        ->active()
                        ->notLeft()
                        ->whereIn('location_id', $permitted_locations)
                        ->whereNotIn('id', $admin_user_ids)
                        ->select('id', 'first_name', 'last_name', 'surname')
                        ->get();
                    
                    // Format users for dropdown
                    $users = $location_users->mapWithKeys(function ($user) {
                        $full_name = trim(($user->surname ?? '') . ' ' . ($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
                        return [$user->id => $full_name];
                    })->filter(function ($name) {
                        return !empty(trim($name));
                    });
                } else {
                    // If no location permissions, show only themselves
                    $current_user = User::find($auth_id);
                    if ($current_user) {
                        $full_name = trim(($current_user->surname ?? '') . ' ' . ($current_user->first_name ?? '') . ' ' . ($current_user->last_name ?? ''));
                        $users = [$auth_id => $full_name];
                    }
                }
            } else {
                // Other roles with assign_todos permission - Show users based on location permissions
                $admin_user_ids = $this->commonUtil->getAdminUserIds($business_id);
                
                if ($currentUser->can('access_all_locations')) {
                    // Can see all users except admins
                    $all_users = User::where('business_id', $business_id)
                        ->user()
                        ->active()
                        ->notLeft()
                        ->whereNotIn('id', $admin_user_ids)
                        ->select('id', 'first_name', 'last_name', 'surname')
                        ->get();
                    
                    $users = $all_users->mapWithKeys(function ($user) {
                        $full_name = trim(($user->surname ?? '') . ' ' . ($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
                        return [$user->id => $full_name];
                    })->filter(function ($name) {
                        return !empty(trim($name));
                    });
                } else {
                    // Show users from permitted locations only
                    $permitted_locations = $currentUser->permitted_locations();
                    
                    if ($permitted_locations !== 'all' && !empty($permitted_locations)) {
                        $location_users = User::where('business_id', $business_id)
                            ->user()
                            ->active()
                            ->notLeft()
                            ->whereIn('location_id', $permitted_locations)
                            ->whereNotIn('id', $admin_user_ids)
                            ->select('id', 'first_name', 'last_name', 'surname')
                            ->get();
                        
                        $users = $location_users->mapWithKeys(function ($user) {
                            $full_name = trim(($user->surname ?? '') . ' ' . ($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
                            return [$user->id => $full_name];
                        })->filter(function ($name) {
                            return !empty(trim($name));
                        });
                    } else {
                        // No location permissions - show only themselves
                        $current_user = User::find($auth_id);
                        if ($current_user) {
                            $full_name = trim(($current_user->surname ?? '') . ' ' . ($current_user->first_name ?? '') . ' ' . ($current_user->last_name ?? ''));
                            $users = [$auth_id => $full_name];
                        }
                    }
                }
            }
        }
        if (! empty(request()->input('from_calendar'))) {
            $users = [];
        }

        $task_statuses = ToDo::getTaskStatus();
        $priorities = ToDo::getTaskPriorities();

        // Get projects assigned/visible to the current user (Admins see all business projects)
        $projects = $this->getProjectsForTodoForm((int) $business_id);

        $kpi_form_data = $this->getKpisForTodoForm((int) $business_id, null, $users);
        $designations = $kpi_form_data['designations'];
        $selected_designation_id = $kpi_form_data['selected_designation_id'];
        $user_designations = $kpi_form_data['user_designations'];
        $kras = $kpi_form_data['kras'];
        $kpis_by_kra = $kpi_form_data['kpis_by_kra'];
        $selected_kra = $kpi_form_data['selected_kra'];
        $can_enter_kpi_completion = $this->canManageKpiCompletion();

        return view('essentials::todo.create')->with(compact('users', 'task_statuses', 'priorities', 'projects', 'designations', 'selected_designation_id', 'user_designations', 'kras', 'kpis_by_kra', 'selected_kra', 'can_enter_kpi_completion'));
    }

    /**
     * Show the specified resource.
     *
     * @return Response
     */
    public function show($id)
    {
        $business_id = (int) request()->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        $projectTask = ProjectTask::whereHas('project', function ($q) use ($business_id) {
            $q->where('business_id', $business_id);
        })->find($id);

        if ($projectTask) {
            return redirect()->route('project-tasks.view', [$projectTask->id]);
        }

        $is_todo_location_manager = $this->isTodoLocationManager($business_id);

        try {
            $query = ToDo::where('business_id', $business_id)
                        ->with([
                            'assigned_by',
                            'comments',
                            'comments.added_by',
                            'media',
                            'users',
                            'media.uploaded_by_user',
                        ]);

            // Role-based access control consistent with index method
            $currentUser = auth()->user();
            $user_role_id = $currentUser->roleId ?? 0;
            $auth_id = auth()->user()->id;
            
            if ($user_role_id == 1) {
                // Admin role (ID: 1) - See all TODOs (no filtering)
                // No additional filtering applied
            } elseif ($user_role_id == 14 || $is_todo_location_manager) {
                // Sub-admin role (ID: 14) - See TODOs based on location permissions
                // Exclude admin users' data
                $admin_user_ids = $this->commonUtil->getAdminUserIds($business_id);
                
                $permitted_locations = $this->getTodoManagerLocations((int) $business_id);
                
                if (!empty($permitted_locations)) {
                    // Sub-admin: allow permitted-location tasks OR tasks created by self
                    $query->where(function ($main_q) use ($permitted_locations, $admin_user_ids, $auth_id) {
                        $main_q->whereHas('users', function ($q) use ($permitted_locations, $admin_user_ids) {
                            $q->whereIn('location_id', $permitted_locations)
                              ->whereNotIn('user_id', $admin_user_ids);
                        })->orWhere('created_by', $auth_id);
                    });
                } else {
                    // If no location permissions, show assigned OR created by self
                    $query->where(function ($main_q) use ($auth_id) {
                        $main_q->whereHas('users', function ($q) use ($auth_id) {
                            $q->where('user_id', $auth_id);
                        })->orWhere('created_by', $auth_id);
                    });
                }
            } else {
                // Any other role - show assigned OR created by self
                $query->where(function ($main_q) use ($auth_id) {
                    $main_q->whereHas('users', function ($q) use ($auth_id) {
                        $q->where('user_id', $auth_id);
                    })->orWhere('created_by', $auth_id);
                });
            }

            $todo = $query->findOrFail($id);
        } catch (\Exception $e) {
            \Log::error('Error loading todo: ' . $e->getMessage());
            abort(404, 'Task not found or you do not have permission to view it.');
        }

        $users = [];
        foreach ($todo->users as $user) {
            $users[] = $user->user_full_name;
        }
        $task_statuses = ToDo::getTaskStatus();
        $priorities = ToDo::getTaskPriorities();

        $activities = Activity::forSubject($todo)
           ->with(['causer', 'subject'])
           ->latest()
           ->get();

        return view('essentials::todo.view')->with(compact(
            'todo',
            'users',
            'task_statuses',
            'priorities',
            'activities'
        ));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return Response
     */
    public function edit($id)
    {
        $business_id = request()->session()->get('user.business_id');
        $is_todo_location_manager = $this->isTodoLocationManager((int) $business_id);
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module')) && ! auth()->user()->can('essentials.edit_todos') && ! $is_todo_location_manager) {
            abort(403, 'Unauthorized action.');
        }

        $user_id = auth()->user()->id;
        $query = ToDo::where('business_id', $business_id);

        // Check location permissions for all users
        $currentUser = auth()->user();
        if ($currentUser && !$currentUser->can('access_all_locations')) {
            // Get permitted locations for the current user
            $permitted_locations = $currentUser->permitted_locations();
            
            if ($permitted_locations !== 'all' && !empty($permitted_locations)) {
                // Filter TODOs to only show those assigned to users from permitted locations
                $query->whereHas('users', function ($q) use ($permitted_locations) {
                    $q->whereIn('location_id', $permitted_locations);
                });
            } else {
                // If no location permissions, show only assigned tasks
                $query->whereHas('users', function ($q) {
                    $q->where('user_id', auth()->user()->id);
                });
            }
        }

        $todo = $query->with(['users'])->findOrFail($id);

        $users = [];
        if (auth()->user()->can('essentials.assign_todos') || $is_todo_location_manager) {
            $currentUser = auth()->user();
            $user_role_id = $currentUser->roleId ?? 0;
            $auth_id = auth()->user()->id;
            
            if ($user_role_id == 1) {
                // Admin role - Show all users
                $users = User::forDropdown($business_id, false, false, false, true);
            } elseif ($user_role_id == 14 || $is_todo_location_manager) {
                // Sub-admin role - Show users from permitted locations only
                // Exclude admin users
                $admin_user_ids = $this->commonUtil->getAdminUserIds($business_id);
                
                $permitted_locations = $this->getTodoManagerLocations((int) $business_id);
                
                if ($permitted_locations !== 'all' && !empty($permitted_locations)) {
                    // Get users from permitted locations, excluding admins
                    $location_users = User::where('business_id', $business_id)
                        ->user()
                        ->active()
                        ->notLeft()
                        ->whereIn('location_id', $permitted_locations)
                        ->whereNotIn('id', $admin_user_ids)
                        ->select('id', 'first_name', 'last_name', 'surname')
                        ->get();
                    
                    // Format users for dropdown
                    $users = $location_users->mapWithKeys(function ($user) {
                        $full_name = trim(($user->surname ?? '') . ' ' . ($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
                        return [$user->id => $full_name];
                    })->filter(function ($name) {
                        return !empty(trim($name));
                    });
                } else {
                    // If no location permissions, show only themselves
                    $current_user = User::find($auth_id);
                    if ($current_user) {
                        $full_name = trim(($current_user->surname ?? '') . ' ' . ($current_user->first_name ?? '') . ' ' . ($current_user->last_name ?? ''));
                        $users = [$auth_id => $full_name];
                    }
                }
            } else {
                // Other roles with assign_todos permission - Show users based on location permissions
                $admin_user_ids = $this->commonUtil->getAdminUserIds($business_id);
                
                if ($currentUser->can('access_all_locations')) {
                    // Can see all users except admins
                    $all_users = User::where('business_id', $business_id)
                        ->user()
                        ->active()
                        ->notLeft()
                        ->whereNotIn('id', $admin_user_ids)
                        ->select('id', 'first_name', 'last_name', 'surname')
                        ->get();
                    
                    $users = $all_users->mapWithKeys(function ($user) {
                        $full_name = trim(($user->surname ?? '') . ' ' . ($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
                        return [$user->id => $full_name];
                    })->filter(function ($name) {
                        return !empty(trim($name));
                    });
                } else {
                    // Show users from permitted locations only
                    $permitted_locations = $currentUser->permitted_locations();
                    
                    if ($permitted_locations !== 'all' && !empty($permitted_locations)) {
                        $location_users = User::where('business_id', $business_id)
                            ->user()
                            ->active()
                            ->notLeft()
                            ->whereIn('location_id', $permitted_locations)
                            ->whereNotIn('id', $admin_user_ids)
                            ->select('id', 'first_name', 'last_name', 'surname')
                            ->get();
                        
                        $users = $location_users->mapWithKeys(function ($user) {
                            $full_name = trim(($user->surname ?? '') . ' ' . ($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
                            return [$user->id => $full_name];
                        })->filter(function ($name) {
                            return !empty(trim($name));
                        });
                    } else {
                        // No location permissions - show only themselves
                        $current_user = User::find($auth_id);
                        if ($current_user) {
                            $full_name = trim(($current_user->surname ?? '') . ' ' . ($current_user->first_name ?? '') . ' ' . ($current_user->last_name ?? ''));
                            $users = [$auth_id => $full_name];
                        }
                    }
                }
            }
        }
        $task_statuses = ToDo::getTaskStatus();
        $priorities = ToDo::getTaskPriorities();

        // Get projects assigned/visible to the current user (Admins see all business projects)
        $projects = $this->getProjectsForTodoForm((int) $business_id, $todo);

        $kpi_form_data = $this->getKpisForTodoForm((int) $business_id, $todo, $users);
        $designations = $kpi_form_data['designations'];
        $selected_designation_id = $kpi_form_data['selected_designation_id'];
        $user_designations = $kpi_form_data['user_designations'];
        $kras = $kpi_form_data['kras'];
        $kpis_by_kra = $kpi_form_data['kpis_by_kra'];
        $selected_kra = $kpi_form_data['selected_kra'];
        $can_enter_kpi_completion = $this->canManageKpiCompletion();

        return view('essentials::todo.edit')->with(compact('users', 'todo', 'task_statuses', 'priorities', 'projects', 'designations', 'selected_designation_id', 'user_designations', 'kras', 'kpis_by_kra', 'selected_kra', 'can_enter_kpi_completion'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  Request  $request
     * @return Response
     */
    public function store(Request $request)
    {
        
       // dd($request->all());
        $business_id = $request->session()->get('user.business_id');
        $is_todo_location_manager = $this->isTodoLocationManager((int) $business_id);

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module')) && ! auth()->user()->can('essentials.add_todos') && ! $is_todo_location_manager) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $created_by = $request->session()->get('user.id');
            $input = $request->only(
                'task',
                'date',
                'description',
                'estimated_hours',
                'priority',
                'task_category',
                'status',
                'end_date',
                'due_date',
                'user_id',
                'project_checklist_id',
                'kra_kpi_id',
                'kpi_metric_achieved'
            );
            if ($this->canManageKpiCompletion() && $request->filled('kpi_completion_percent')) {
                $input['kpi_completion_percent'] = $request->input('kpi_completion_percent');
            } else {
                $input['kpi_completion_percent'] = null;
            }

            $input['date'] = $this->commonUtil->uf_date($input['date'], true);
            $input['end_date'] = ! empty($input['end_date']) ? $this->commonUtil->uf_date($input['end_date'], true) : null;
            $input['due_date'] = ! empty($input['due_date']) ? $input['due_date'] : null;
            $input['business_id'] = $business_id;
            $input['created_by'] = $created_by;
            // Keep status consistent with Modules\Essentials\Entities\ToDo::getTaskStatus()
            $input['status'] = ! empty($input['status']) ? $input['status'] : 'Incomplete';
            $input['completed_at'] = $input['status'] === 'Completed' ? now() : null;

            $users = $request->input('users');
            //Can add only own tasks if permission not given
            if ((! auth()->user()->can('essentials.assign_todos') && ! $is_todo_location_manager) || empty($users)) {
                $users = [$created_by];
            }

            if ($is_todo_location_manager) {
                $allowed_locations = $this->getTodoManagerLocations((int) $business_id);
                $users = User::whereIn('id', (array) $users)
                    ->whereIn('location_id', $allowed_locations)
                    ->pluck('id')
                    ->all();
                if (empty($users)) {
                    $users = [$created_by];
                }
            }
            $input['user_id'] = $users[0];

            $ref_count = $this->commonUtil->setAndGetReferenceCount('essentials_todos');
            //Generate reference number
            $settings = request()->session()->get('business.essentials_settings');
            $settings = ! empty($settings) ? json_decode($settings, true) : [];
            $prefix = ! empty($settings['essentials_todos_prefix']) ? $settings['essentials_todos_prefix'] : '';
            $input['task_id'] = $this->commonUtil->generateReferenceNumber('essentials_todos', $ref_count, null, $prefix);

            $to_dos = ToDo::create($input);

            $to_dos->users()->sync($users);
            if ($to_dos->projectTask) {
                $to_dos->projectTask->users()->sync($users);
            }
            $this->syncTodoToKpiAndEod($to_dos, (int) $business_id);

            //Exclude created user from notification
            $users = $to_dos->users->filter(function ($item) use ($created_by) {
                return $item->id != $created_by;
            });

            $this->commonUtil->activityLog($to_dos, 'added');

            \Notification::send($users, new NewTaskNotification($to_dos));
            $this->deferTodoAssignmentEmail($to_dos, $created_by);

            $assigned_user_ids = array_values(array_filter((array) $request->input('users', [])));
            $user = ! empty($assigned_user_ids) ? User::whereIn('id', $assigned_user_ids)->get() : collect();
            $firebasedata = null;
            if ($user->isNotEmpty() && ! empty(optional($user->first())->fcmtoken)) {
                $firebasedata = GlobalFunction::sendPushNotificationToUser('New Todo Added', $user->first()->fcmtoken, '0');
            }

            $output = [
                'user' => $user,
                'firebasenew' => $firebasedata,
                'success' => true,
                'msg' => __('lang_v1.success'),
                'todo_id' => $to_dos->id,
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        if ($request->ajax() || $request->wantsJson()) {
            return $output;
        }

        if (! empty($output['success'])) {
            return redirect()
                ->action([\Modules\Essentials\Http\Controllers\ToDoController::class, 'index'])
                ->with('status', $output['msg']);
        }

        return redirect()->back()->with('error', $output['msg']);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @return Response
     */
    public function update(Request $request, $id)
    {
        $business_id = $request->session()->get('user.business_id');
        $is_todo_location_manager = $this->isTodoLocationManager((int) $business_id);
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module')) && ! auth()->user()->can('essentials.edit_todos') && ! $is_todo_location_manager) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                if ($request->has('only_status')) {
                    $projectTask = ProjectTask::whereHas('project', function ($q) use ($business_id) {
                        $q->where('business_id', $business_id);
                    })->with('project')->find($id);

                    if ($projectTask) {
                        $currentUser = auth()->user();
                        $reqStatus = (string) $request->input('status', 'Incomplete');
                        $project = $projectTask->project;
                        $is_admin = $currentUser->can('superadmin') || $currentUser->hasRole('Admin#'.$business_id);
                        $is_project_lead = $project && (int) $project->project_lead_id === (int) $currentUser->id;
                        $is_observer = $project && $project->observers()->where('users.id', $currentUser->id)->exists();
                        $can_manage_task = $is_admin || $is_project_lead || $is_observer;

                        if ($reqStatus === 'Completed' && ! $can_manage_task) {
                            $reqStatus = 'In review';
                        }

                        $prevStatus = class_exists(ProjectTaskStatusTimingUtil::class)
                            ? ProjectTaskStatusTimingUtil::resolveWorkflowStatus($projectTask)
                            : ($projectTask->status ? 'complete' : 'incomplete');

                        $updateData = [];
                        $hasTaskStatusText = Schema::hasColumn('project_tasks', 'task_status_text');
                        if ($reqStatus === 'Completed') {
                            $updateData['status'] = 1;
                            $updateData['review_status'] = null;
                            if ($hasTaskStatusText) {
                                $updateData['task_status_text'] = 'complete';
                            }
                            if (empty($projectTask->end_date)) {
                                $updateData['end_date'] = now();
                            }
                        } elseif ($reqStatus === 'In review') {
                            $updateData['status'] = 0;
                            $updateData['review_status'] = 'in_review';
                            if ($hasTaskStatusText) {
                                $updateData['task_status_text'] = 'in_review';
                            }
                        } elseif ($reqStatus === 'In progress') {
                            $updateData['status'] = 0;
                            $updateData['review_status'] = 'inprogress';
                            if ($hasTaskStatusText) {
                                $updateData['task_status_text'] = 'inprogress';
                            }
                        } else {
                            $updateData['status'] = 0;
                            $updateData['review_status'] = null;
                            if ($hasTaskStatusText) {
                                $updateData['task_status_text'] = 'incomplete';
                            }
                        }

                        $projectTask->update($updateData);

                        if (class_exists(ProjectTaskStatusTimingUtil::class) && ProjectTaskStatusTimingUtil::statusLogsTableReady()) {
                            $newStatus = ProjectTaskStatusTimingUtil::resolveWorkflowStatus($projectTask->fresh());
                            if ($prevStatus !== $newStatus) {
                                ProjectTaskStatusLog::create([
                                    'project_task_id' => (int) $projectTask->id,
                                    'from_status' => $prevStatus,
                                    'to_status' => $newStatus,
                                    'changed_by' => (int) $currentUser->id,
                                    'changed_at' => now(),
                                ]);
                            }
                        }

                        return [
                            'success' => true,
                            'msg' => __('lang_v1.success'),
                        ];
                    }
                }

                if (! $request->has('only_status')) {
                    $input = $request->only(
                        'task',
                        'date',
                        'description',
                        'estimated_hours',
                        'priority',
                        'task_category',
                        'status',
                        'end_date',
                        'due_date',
                        'project_checklist_id',
                        'kra_kpi_id',
                        'kpi_metric_achieved'
                    );
                    if ($this->canManageKpiCompletion()) {
                        $input['kpi_completion_percent'] = $request->filled('kpi_completion_percent')
                            ? $request->input('kpi_completion_percent')
                            : null;
                    }

                    $input['date'] = $this->commonUtil->uf_date($input['date'], true);
                    $input['end_date'] = ! empty($input['end_date']) ? $this->commonUtil->uf_date($input['end_date'], true) : null;
                    $input['due_date'] = ! empty($input['due_date']) ? $input['due_date'] : null;

                    // Keep status consistent with Modules\Essentials\Entities\ToDo::getTaskStatus()
                    $input['status'] = ! empty($input['status']) ? $input['status'] : 'Incomplete';
                    $input['completed_at'] = $input['status'] === 'Completed' ? now() : null;
                    
                    // Auto-fill end_date when status changes to "Completed" in full update
                    if ($input['status'] === 'Completed' && empty($input['end_date'])) {
                        $input['end_date'] = now();
                    }
                } else {
                    $input = ['status' => ! empty($request->input('status')) ? $request->input('status') : null];
                    
                    // Auto-fill end_date & completed_at when status changes to "Completed"
                    if ($input['status'] === 'Completed') {
                        $input['end_date'] = now();
                        $input['completed_at'] = now();
                    } else {
                        $input['completed_at'] = null;
                    }
                }

                $query = ToDo::where('business_id', $business_id);

                // Check location permissions for all users
                $currentUser = auth()->user();
                if ($currentUser && !$currentUser->can('access_all_locations')) {
                    // Get permitted locations for the current user
                    $permitted_locations = $currentUser->permitted_locations();
                    
                    if ($permitted_locations !== 'all' && !empty($permitted_locations)) {
                        // Allow permitted-location tasks OR tasks created by self
                        $query->where(function ($main_q) use ($permitted_locations, $currentUser) {
                            $main_q->whereHas('users', function ($q) use ($permitted_locations) {
                                $q->whereIn('location_id', $permitted_locations);
                            })->orWhere('created_by', $currentUser->id);
                        });
                    } else {
                        // If no location permissions, show assigned OR created by self
                        $query->where(function ($main_q) {
                            $main_q->whereHas('users', function ($q) {
                                $q->where('user_id', auth()->user()->id);
                            })->orWhere('created_by', auth()->user()->id);
                        });
                    }
                }

                $todo = $query->findOrFail($id);

                // If it is linked to a project checklist, enforce permission for Completed status
                $project = $todo->projectChecklist;
                if ($project) {
                    $is_admin = auth()->user()->hasRole('Admin#'.$business_id);
                    $is_project_lead = $project->project_lead_id == $currentUser->id;
                    $is_observer = $project->observers()->where('users.id', $currentUser->id)->exists();
                    $can_manage_task = $is_admin || $is_project_lead || $is_observer;

                    if ($input['status'] === 'Completed' && !$can_manage_task) {
                        $input['status'] = 'In review';
                    }
                }

                $todo_before = $todo->replicate();

                $todo->update($input);

                if ((auth()->user()->can('essentials.assign_todos') || $is_todo_location_manager) && ! $request->has('only_status')) {
                    $users = $request->input('users');
                    if ($is_todo_location_manager) {
                        $allowed_locations = $this->getTodoManagerLocations((int) $business_id);
                        $users = User::whereIn('id', (array) $users)
                            ->whereIn('location_id', $allowed_locations)
                            ->pluck('id')
                            ->all();
                    }
                    $todo->users()->sync($users);
                    if ($todo->projectTask) {
                        $todo->projectTask->users()->sync($users);
                    }
                }

                $this->syncTodoToKpiAndEod($todo, (int) $business_id);

                $this->commonUtil->activityLog($todo, 'edited', $todo_before);

                $output = [
                    'success' => true,
                    'msg' => __('lang_v1.success'),
                ];
            } catch (\Exception $e) {
                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                $output = [
                    'success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return Response
     */
    public function destroy($id)
    {
        $business_id = request()->session()->get('user.business_id');
        $is_todo_location_manager = $this->isTodoLocationManager((int) $business_id);
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module')) && ! auth()->user()->can('essentials.delete_todos') && ! $is_todo_location_manager) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                $projectTask = ProjectTask::whereHas('project', function ($q) use ($business_id) {
                    $q->where('business_id', $business_id);
                })->find($id);

                if ($projectTask) {
                    $projectId = $projectTask->project_checklist_id;
                    $projectTask->delete();
                    if ($projectId && Schema::hasColumn('project_checklists', 'manual_status')) {
                        \App\ProjectChecklist::syncProjectStatusById($projectId, false);
                    }

                    return [
                        'success' => true,
                        'msg' => __('lang_v1.success'),
                    ];
                }

                $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);

                $todo = ToDo::where('business_id', $business_id);
                
                // Check location permissions for all users
                $currentUser = auth()->user();
                if ($currentUser && !$currentUser->can('access_all_locations')) {
                    // Get permitted locations for the current user
                    $permitted_locations = $currentUser->permitted_locations();
                    
                    if ($permitted_locations !== 'all' && !empty($permitted_locations)) {
                        // Allow permitted-location tasks OR tasks created by self
                        $todo->where(function ($main_q) use ($permitted_locations, $currentUser) {
                            $main_q->whereHas('users', function ($q) use ($permitted_locations) {
                                $q->whereIn('location_id', $permitted_locations);
                            })->orWhere('created_by', $currentUser->id);
                        });
                    } else {
                        // If no location permissions, allow assigned OR created by self
                        $todo->where(function ($main_q) {
                            $main_q->whereHas('users', function ($q) {
                                $q->where('user_id', auth()->user()->id);
                            })->orWhere('created_by', auth()->user()->id);
                        });
                    }
                }
                $todo->where('id', $id)
                    ->delete();

                $output = [
                    'success' => true,
                    'msg' => __('lang_v1.success'),
                ];
            } catch (\Exception $e) {
                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                $output = [
                    'success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }

    /**
     * Add comment to the task
     *
     * @param  Request  $request
     * @return Response
     */
    public function addComment(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                $input = $request->only(['task_id', 'comment']);
                $query = ToDo::where('business_id', $business_id)
                            ->with('users');
                $auth_id = auth()->user()->id;

                // Check location permissions for all users
                $currentUser = auth()->user();
                if ($currentUser && !$currentUser->can('access_all_locations')) {
                    // Get permitted locations for the current user
                    $permitted_locations = $currentUser->permitted_locations();
                    
                    if ($permitted_locations !== 'all' && !empty($permitted_locations)) {
                        // Allow permitted-location tasks OR tasks created by self
                        $query->where(function ($main_q) use ($permitted_locations, $currentUser) {
                            $main_q->whereHas('users', function ($q) use ($permitted_locations) {
                                $q->whereIn('location_id', $permitted_locations);
                            })->orWhere('created_by', $currentUser->id);
                        });
                    } else {
                        // If no location permissions, allow assigned OR created by self
                        $query->where(function ($main_q) {
                            $main_q->whereHas('users', function ($q) {
                                $q->where('user_id', auth()->user()->id);
                            })->orWhere('created_by', auth()->user()->id);
                        });
                    }
                }

                $todo = $query->findOrFail($input['task_id']);

                $input['comment_by'] = $auth_id;

                $comment = EssentialsTodoComment::create($input);

                    DB::table('essentials_to_dos')
                    ->where('id', $input['task_id'])
                    ->update(['is_read' => 1]);

                // Sync comment to Project Task if linked
                if ($todo->projectTask) {
                    \App\ProjectTaskComment::create([
                        'project_task_id' => $todo->projectTask->id,
                        'comment' => $input['comment'],
                        'user_id' => $auth_id,
                    ]);
                }

                // Load the added_by relationship for the comment view
                $comment->load('added_by');

                $comment_html = view('essentials::todo.comment')
                                ->with(compact('comment'))
                                ->render();
                $output = [
                    'success' => true,
                    'comment_html' => $comment_html,
                    'msg' => __('lang_v1.success1111'),
                ];

                //Remove auth user from users collection
                $users = $todo->users->filter(function ($user) use ($auth_id) {
                    return $user->id != $auth_id;
                });

                \Notification::send($users, new NewTaskCommentNotification($comment));
            } catch (\Exception $e) {
                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                $output = [
                    'success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }

    /**
     * Upload documents for a task
     *
     * @param  Request  $request
     * @return Response
     */
    public function uploadDocument(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $task_id = $request->input('task_id');
            $query = ToDo::with('users')->where('business_id', $business_id);
            $auth_id = auth()->user()->id;

            // Check location permissions for all users
            $currentUser = auth()->user();
            if ($currentUser && !$currentUser->can('access_all_locations')) {
                // Get permitted locations for the current user
                $permitted_locations = $currentUser->permitted_locations();
                
                if ($permitted_locations !== 'all' && !empty($permitted_locations)) {
                    // Allow permitted-location tasks OR tasks created by self
                    $query->where(function ($main_q) use ($permitted_locations, $currentUser) {
                        $main_q->whereHas('users', function ($q) use ($permitted_locations) {
                            $q->whereIn('location_id', $permitted_locations);
                        })->orWhere('created_by', $currentUser->id);
                    });
                } else {
                    // If no location permissions, allow assigned OR created by self
                    $query->where(function ($main_q) {
                        $main_q->whereHas('users', function ($q) {
                            $q->where('user_id', auth()->user()->id);
                        })->orWhere('created_by', auth()->user()->id);
                    });
                }
            }

            $todo = $query->findOrFail($task_id);

            Media::uploadMedia($todo->business_id, $todo, $request, 'documents');

            // Sync documents to Project Task if linked
            if ($todo->projectTask) {
                // Get all media for this todo
                $todoMediaIds = $todo->media()->pluck('id')->toArray();
                
                // Get media IDs already synced to project task
                $projectTaskMediaFiles = \App\Media::where('model_type', 'App\ProjectTask')
                    ->where('model_id', $todo->projectTask->id)
                    ->pluck('file_name')
                    ->toArray();
                
                // Sync any new media that hasn't been synced yet
                $newMedia = $todo->media()
                    ->whereNotIn('file_name', $projectTaskMediaFiles)
                    ->get();
                
                foreach ($newMedia as $media) {
                    $replicatedMedia = $media->replicate();
                    $replicatedMedia->model_type = 'App\ProjectTask';
                    $replicatedMedia->model_id = $todo->projectTask->id;
                    $replicatedMedia->save();

                    // Also create a ProjectTaskComment with the document so Project Checklist views display it
                    $sourcePath = public_path('uploads/media/' . $media->file_name);
                    $documentPath = null;
                    if (file_exists($sourcePath)) {
                        $destRelativePath = 'project_task_documents/' . $media->file_name;
                        \Illuminate\Support\Facades\Storage::disk('public')->put(
                            $destRelativePath,
                            file_get_contents($sourcePath)
                        );
                        $documentPath = $destRelativePath;
                    }

                    if ($documentPath) {
                        \App\ProjectTaskComment::create([
                            'project_task_id' => $todo->projectTask->id,
                            'user_id' => $auth_id,
                            'comment' => 'Uploaded document: ' . $media->display_name,
                            'document_name' => $media->display_name,
                            'document_path' => $documentPath,
                        ]);
                    }
                }
            }

            //Remove auth user from users collection
            $users = $todo->users->filter(function ($user) use ($auth_id) {
                return $user->id != $auth_id;
            });

            $data = [
                'task_id' => $todo->task_id,
                'uploaded_by' => $auth_id,
                'id' => $todo->id,
                'uploaded_by_user_name' => auth()->user()->user_full_name,
            ];

            \Notification::send($users, new NewTaskDocumentNotification($data));

            $output = [
                'success' => true,
                'msg' => __('lang_v1.success'),
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return back()->with('status', $output);
    }

    /**
     * Delete comment of a task
     *
     * @param  int  $id
     * @return Response
     */
    public function deleteComment($id)
    {
        $business_id = request()->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $comment = EssentialsTodoComment::where('comment_by', auth()->user()->id)
                                    ->where('id', $id)
                                    ->delete();
            $output = [
                'success' => true,
                'msg' => __('lang_v1.success'),
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return $output;
    }

    /**
     * Delete comment of a task
     *
     * @param  int  $id
     * @return Response
     */
    public function deleteDocument($id)
    {
        $business_id = request()->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $media = Media::findOrFail($id);
            if ($media->model_type == 'Modules\Essentials\Entities\ToDo') {
                $todo = ToDo::findOrFail($media->model_id);

                //Can delete document only if task is assigned by or assigned to the user
                if (in_array(auth()->user()->id, [$todo->user_id, $todo->created_by])) {
                    unlink($media->display_path);
                    $media->delete();
                }
            }
            $output = [
                'success' => true,
                'msg' => __('lang_v1.success'),
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return $output;
    }

    public function viewSharedDocs($id)
    {
        if (request()->ajax()) {
            $business_id = request()->session()->get('user.business_id');

            $module_data = $this->moduleUtil->getModuleData('getSharedSpreadsheetForGivenData', ['business_id' => $business_id, 'shared_with' => 'todo', 'shared_id' => $id]);

            $sheets = [];
            if (! empty($module_data['Spreadsheet'])) {
                $sheets = $module_data['Spreadsheet'];
            }

            $todo = ToDo::findOrFail($id);

            return view('essentials::todo.view_shared_docs')
                ->with(compact('sheets', 'todo'));
        }
    }

    /**
     * Get task status chart data for dashboard
     *
     * @return Response
     */
    public function getTaskStatusChartData(Request $request)
    {
        $business_id = (int) request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        $baseQuery = $this->buildProjectTasksBaseQuery($request, $business_id, true);
        $hasTaskStatusText = Schema::hasColumn('project_tasks', 'task_status_text');

        $rows = (clone $baseQuery)
            ->select([
                'project_tasks.id',
                'project_tasks.status',
                'project_tasks.review_status',
                $hasTaskStatusText ? 'project_tasks.task_status_text' : DB::raw("'' as task_status_text"),
            ])
            ->get();

        $counts = [
            'Completed' => 0,
            'In progress' => 0,
            'Incomplete' => 0,
        ];
        $taskIdStatusMap = [];

        foreach ($rows as $row) {
            $mapped = $this->mapProjectTaskStatusKey($row);
            if ($mapped === 'Completed') {
                $bucket = 'Completed';
            } elseif (in_array($mapped, ['In progress', 'In review', 'To be tested'], true)) {
                $bucket = 'In progress';
            } else {
                $bucket = 'Incomplete';
            }
            $counts[$bucket]++;
            $taskIdStatusMap[(int) $row->id] = $bucket;
        }

        $total_tasks = array_sum($counts);
        $pie_data = [
            [
                'name' => 'Completed',
                'value' => $counts['Completed'],
                'percentage' => $total_tasks > 0 ? round(($counts['Completed'] / $total_tasks) * 100, 1) : 0,
            ],
            [
                'name' => 'In Progress',
                'value' => $counts['In progress'],
                'percentage' => $total_tasks > 0 ? round(($counts['In progress'] / $total_tasks) * 100, 1) : 0,
            ],
            [
                'name' => 'Incomplete',
                'value' => $counts['Incomplete'],
                'percentage' => $total_tasks > 0 ? round(($counts['Incomplete'] / $total_tasks) * 100, 1) : 0,
            ],
        ];

        $employees = [];
        $taskIds = array_keys($taskIdStatusMap);
        if (! empty($taskIds)) {
            $assignments = DB::table('project_task_user')
                ->select('project_task_id', 'user_id')
                ->whereIn('project_task_id', $taskIds)
                ->union(
                    DB::table('project_tasks')
                        ->select('id as project_task_id', 'user_id')
                        ->whereIn('id', $taskIds)
                        ->whereNotNull('user_id')
                );

            $empRows = DB::query()
                ->fromSub($assignments, 'tu')
                ->join('users as u', 'tu.user_id', '=', 'u.id')
                ->where('u.status', 'active')
                ->where('u.allow_login', 1)
                ->select([
                    'tu.project_task_id',
                    'u.id as user_id',
                    DB::raw("CONCAT(COALESCE(u.surname, ''), ' ', COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, '')) as employee_name"),
                ])
                ->get();

            foreach ($empRows as $er) {
                $empName = trim((string) $er->employee_name);
                if ($empName === '') {
                    continue;
                }
                if (! isset($employees[$empName])) {
                    $employees[$empName] = [
                        'name' => $empName,
                        'user_id' => $er->user_id,
                        'Completed' => 0,
                        'In progress' => 0,
                        'Incomplete' => 0,
                        'total' => 0,
                    ];
                }
                $bucket = $taskIdStatusMap[(int) $er->project_task_id] ?? 'Incomplete';
                $employees[$empName][$bucket]++;
                $employees[$empName]['total']++;
            }

            uasort($employees, function ($a, $b) {
                return $b['total'] <=> $a['total'];
            });
        }

        $status_colors = [
            'Completed' => '#28a745',
            'In progress' => '#17a2b8',
            'Incomplete' => '#dc3545',
        ];

        return response()->json([
            'pie_data' => $pie_data,
            'employee_data' => array_values($employees),
            'status_colors' => $status_colors,
            'total_tasks' => $total_tasks,
        ]);
    }

    /**
     * Get calendar data for tasks (sourced exclusively from ProjectTask).
     *
     * @param  Request  $request
     * @return Response
     */
    public function getCalendarData(Request $request)
    {
        $business_id = (int) request()->session()->get('user.business_id');

        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        $start_date = $request->get('start');
        $end_date = $request->get('end');

        $query = $this->buildProjectTasksBaseQuery($request, $business_id, false)
            ->with(['users', 'assignedUser', 'project.createdBy'])
            ->select('project_tasks.*');

        if ($start_date && $end_date) {
            $query->where(function ($q) use ($start_date, $end_date) {
                $q->whereBetween('project_tasks.start_date', [$start_date, $end_date])
                    ->orWhereBetween('project_tasks.end_date', [$start_date, $end_date]);
            });
        }

        if ($request->filled('user_id')) {
            $uid = (int) $request->get('user_id');
            $query->where(function ($q) use ($uid) {
                $q->where('project_tasks.user_id', $uid)
                    ->orWhereHas('users', function ($sq) use ($uid) {
                        $sq->where('users.id', $uid);
                    });
            });
        }

        $tasks = $query->get();
        $events = [];

        foreach ($tasks as $pt) {
            $assigned = $pt->users->isNotEmpty() ? $pt->users : ($pt->assignedUser ? collect([$pt->assignedUser]) : collect());
            $userNames = [];
            foreach ($assigned as $u) {
                $userNames[] = $u->user_full_name;
            }

            $mappedStatus = $this->mapProjectTaskStatusKey($pt);
            $color = '#17a2b8';
            if ($mappedStatus === 'Completed') {
                $color = '#28a745';
            } elseif ($mappedStatus === 'In progress') {
                $color = '#ffc107';
            } elseif ($mappedStatus === 'Incomplete') {
                $color = '#dc3545';
            }

            $startDateVal = null;
            if ($pt->start_date) {
                $startDateVal = date('Y-m-d', strtotime((string) $pt->start_date));
            } elseif ($pt->created_at) {
                $startDateVal = date('Y-m-d', strtotime((string) $pt->created_at));
            }

            $endDateVal = null;
            if ($pt->end_date) {
                $endDateOnly = date('Y-m-d', strtotime((string) $pt->end_date));
                $endDateVal = date('Y-m-d', strtotime($endDateOnly . ' +1 day'));
            } elseif ($startDateVal) {
                $endDateVal = date('Y-m-d', strtotime($startDateVal . ' +1 day'));
            }

            if ($startDateVal) {
                $events[] = [
                    'id' => $pt->id,
                    'title' => $pt->task_name,
                    'start' => $startDateVal,
                    'end' => $endDateVal,
                    'allDay' => true,
                    'color' => $color,
                    'url' => route('project-tasks.view', [$pt->id]),
                    'extendedProps' => [
                        'description' => $pt->remark,
                        'priority' => $pt->priority,
                        'status' => $mappedStatus,
                        'assigned_to' => implode(', ', array_filter($userNames)),
                        'assigned_by' => ($pt->project && $pt->project->createdBy) ? $pt->project->createdBy->user_full_name : '',
                        'task_id' => $pt->task_code,
                        'estimated_hours' => null,
                        'start_date' => $pt->start_date ? date('Y-m-d', strtotime((string) $pt->start_date)) : null,
                        'end_date' => $pt->end_date ? date('Y-m-d', strtotime((string) $pt->end_date)) : null,
                    ],
                ];
            }
        }

        return response()->json($events);
    }

    /**
     * Show calendar view for todos
     *
     * @return Response
     */
    public function calendar()
    {
        $business_id = request()->session()->get('user.business_id');
        $is_todo_location_manager = $this->isTodoLocationManager((int) $business_id);
        if (!(auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        $users = [];
        if (auth()->user()->can('essentials.assign_todos') || $is_todo_location_manager) {
            $currentUser = auth()->user();
            $user_role_id = $currentUser->roleId ?? 0;
            $auth_id = auth()->user()->id;
            
            if ($user_role_id == 1) {
                // Admin role - Show all users
                $users = User::forDropdown($business_id, false, false, false, true);
            } elseif ($user_role_id == 14 || $is_todo_location_manager) {
                // Sub-admin role - Show users from permitted locations only
                // Exclude admin users
                $admin_user_ids = $this->commonUtil->getAdminUserIds($business_id);
                
                $permitted_locations = $this->getTodoManagerLocations((int) $business_id);
                
                if ($permitted_locations !== 'all' && !empty($permitted_locations)) {
                    // Get users from permitted locations, excluding admins
                    $location_users = User::where('business_id', $business_id)
                        ->user()
                        ->active()
                        ->notLeft()
                        ->whereIn('location_id', $permitted_locations)
                        ->whereNotIn('id', $admin_user_ids)
                        ->select('id', 'first_name', 'last_name', 'surname')
                        ->get();
                    
                    // Format users for dropdown
                    $users = $location_users->mapWithKeys(function ($user) {
                        $full_name = trim(($user->surname ?? '') . ' ' . ($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
                        return [$user->id => $full_name];
                    })->filter(function ($name) {
                        return !empty(trim($name));
                    });
                } else {
                    // If no location permissions, show only themselves
                    $current_user = User::find($auth_id);
                    if ($current_user) {
                        $full_name = trim(($current_user->surname ?? '') . ' ' . ($current_user->first_name ?? '') . ' ' . ($current_user->last_name ?? ''));
                        $users = [$auth_id => $full_name];
                    }
                }
            } else {
                // Other roles - Show only themselves
                $current_user = User::find($auth_id);
                if ($current_user) {
                    $full_name = trim(($current_user->surname ?? '') . ' ' . ($current_user->first_name ?? '') . ' ' . ($current_user->last_name ?? ''));
                    $users = [$auth_id => $full_name];
                }
            }
        }

        $task_statuses = ToDo::getTaskStatus();
        $priorities = ToDo::getTaskPriorities();

        return view('essentials::todo.calendar')->with(compact('users', 'task_statuses', 'priorities'));
    }

    /**
     * Send todo assignment email after the HTTP response (email failure must not block saves).
     */
    private function deferTodoAssignmentEmail(ToDo $todo, int $created_by): void
    {
        $todo_id = (int) $todo->id;
        $created_by_id = (int) $created_by;
        $controller = $this;

        \App\Utils\NotificationUtil::runAfterResponse(function () use ($controller, $todo_id, $created_by_id) {
            $todo = ToDo::find($todo_id);
            if (! $todo) {
                return;
            }
            $controller->sendTodoAssignmentEmail($todo, $created_by_id);
        });
    }

    /**
     * Send email to assigner and all assignees for a todo.
     */
    private function sendTodoAssignmentEmail(ToDo $todo, int $created_by): void
    {
        try {
            $notificationUtil = new NotificationUtil();
            if (! $notificationUtil->configureEmail()) {
                \Log::warning('ToDo assignment email skipped: SMTP/mail settings are not configured', [
                    'todo_id' => $todo->id ?? null,
                ]);

                return;
            }

            $assignee_ids = $todo->users()->pluck('users.id')->toArray();
            $recipient_ids = array_values(array_unique(array_merge([$created_by], $assignee_ids)));
            $recipient_emails = User::whereIn('id', $recipient_ids)
                ->whereNotNull('email')
                ->where('email', '!=', '')
                ->pluck('email')
                ->unique()
                ->values()
                ->toArray();

            if (empty($recipient_emails)) {
                return;
            }

            $assigner = User::find($created_by);
            $assigner_name = $assigner->user_full_name ?? $assigner->username ?? 'System';
            $subject = '[ToDo Notification] Task assignment update';
            $body = 'A ToDo task has been assigned/updated.';
            $template = \App\NotificationTemplate::getTemplate((int) $todo->business_id, 'todo_assignment');
            $template_data = [
                'task_id' => (string) ($todo->task_id ?? $todo->id),
                'task_name' => (string) ($todo->task ?? ''),
                'assigned_by' => (string) $assigner_name,
                'event_time' => now()->format('Y-m-d H:i:s'),
            ];
            if (! empty($template['subject']) || ! empty($template['email_body'])) {
                $search = [];
                $replace = [];
                foreach ($template_data as $key => $value) {
                    $search[] = '{'.$key.'}';
                    $replace[] = (string) $value;
                }
                if (! empty($template['subject'])) {
                    $subject = str_replace($search, $replace, (string) $template['subject']);
                }
                if (! empty($template['email_body'])) {
                    $body = str_replace($search, $replace, (string) $template['email_body']);
                }
            }

            foreach ($recipient_emails as $email) {
                try {
                    $is_html = stripos((string) $body, '<') !== false && stripos((string) $body, '>') !== false;
                    if ($is_html) {
                        Mail::send([], [], function ($mail) use ($email, $subject, $body) {
                            $mail->to($email)->subject($subject);
                            try {
                                $mail->html((string) $body);
                            } catch (\Throwable $e) {
                                $mail->setBody((string) $body, 'text/html');
                            }
                        });
                    } else {
                        Mail::raw($body, function ($mail) use ($email, $subject) {
                            $mail->to($email)->subject($subject);
                        });
                    }
                } catch (\Throwable $e) {
                    \Log::warning('ToDo assignment email failed for recipient: '.$e->getMessage(), [
                        'todo_id' => $todo->id ?? null,
                        'email' => $email,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('ToDo assignment email failed: '.$e->getMessage(), [
                'todo_id' => $todo->id ?? null,
            ]);
        }
    }

    protected function getProjectsForTodoForm(int $business_id, ?ToDo $todo = null): array
    {
        $user = auth()->user();
        $is_admin = $user && ($user->can('superadmin') || $this->moduleUtil->is_admin($user, $business_id));

        $query = \App\ProjectChecklist::where('business_id', $business_id)
            ->whereNull('deleted_at');

        if (! $is_admin && $user) {
            $user_id = (int) $user->id;
            $existing_project_id = $todo ? $todo->project_checklist_id : null;
            $query->where(function ($q) use ($user_id, $existing_project_id) {
                $q->where('created_by', $user_id)
                    ->orWhere('project_lead_id', $user_id)
                    ->orWhereHas('users', function ($uq) use ($user_id) {
                        $uq->where('users.id', $user_id);
                    })
                    ->orWhereHas('observers', function ($oq) use ($user_id) {
                        $oq->where('users.id', $user_id);
                    })
                    ->orWhereHas('tasks', function ($tq) use ($user_id) {
                        $tq->where('project_tasks.user_id', $user_id)
                            ->orWhereHas('users', function ($tuq) use ($user_id) {
                                $tuq->where('users.id', $user_id);
                            });
                    });
                if (! empty($existing_project_id)) {
                    $q->orWhere('id', (int) $existing_project_id);
                }
            });
        }

        return $query->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->pluck('project_name', 'id')
            ->toArray();
    }

    protected function canManageKpiCompletion(): bool
    {
        $user = auth()->user();
        if (empty($user)) {
            return false;
        }

        if ($user->can('superadmin') || $user->can('user.update') || $user->can('user.create')) {
            return true;
        }

        if (! empty($user->essentials_designation_id)) {
            $desig_name = \App\Category::where('id', $user->essentials_designation_id)->value('name');
            if (! empty($desig_name) && preg_match('/\b(tl|lead|manager|head|director|founder|supervisor|hr)\b/i', $desig_name)) {
                return true;
            }
        }

        return false;
    }

    /**
     * AJAX endpoint: return active KRAs and KPIs for a selected HRM designation.
     */
    public function getDesignationKras(Request $request)
    {
        $business_id = (int) $request->session()->get('user.business_id');
        $designation_id = (int) $request->input('designation_id');

        $data = $this->buildKraKpiForDesignation($business_id, $designation_id);

        return response()->json([
            'kras' => $data['kras'],
            'kpis_by_kra' => $data['kpis_by_kra'],
        ]);
    }

    protected function buildKraKpiForDesignation(int $business_id, int $designation_id, ?int $selected_kpi_id = null): array
    {
        if ($designation_id <= 0) {
            return ['kras' => [], 'kpis_by_kra' => [], 'selected_kra' => null];
        }

        $rows = EssentialsDesignationKra::where('business_id', $business_id)
            ->where('designation_id', $designation_id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $kras = [];
        $kpis_by_kra = [];
        $selected_kra = null;

        foreach ($rows as $k) {
            $kra_name = trim((string) $k->kra_title);
            if ($kra_name === '') {
                $kra_name = 'General KRA';
            }
            $kras[$kra_name] = $kra_name;
            $kpis_by_kra[$kra_name][] = [
                'id' => $k->id,
                'label' => $k->kpi_title.' (Max: '.number_format((float) $k->weight, 2).' pts)',
            ];
            if ($selected_kpi_id && (int) $selected_kpi_id === (int) $k->id) {
                $selected_kra = $kra_name;
            }
        }

        return [
            'kras' => $kras,
            'kpis_by_kra' => $kpis_by_kra,
            'selected_kra' => $selected_kra,
        ];
    }

    protected function getKpisForTodoForm(int $business_id, ?ToDo $todo = null, $users = []): array
    {
        $current_user = auth()->user();

        // Fetch all designations dynamically from HRM (categories.category_type = 'hrm_designation')
        $designations = \App\Category::where('business_id', $business_id)
            ->where('category_type', 'hrm_designation')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();

        $selected_designation_id = null;
        if ($todo && ! empty($todo->kra_kpi_id)) {
            $selected_designation_id = (int) EssentialsDesignationKra::where('business_id', $business_id)
                ->where('id', $todo->kra_kpi_id)
                ->value('designation_id');
        }
        if (empty($selected_designation_id) && $todo) {
            foreach ($todo->users as $u) {
                if (! empty($u->essentials_designation_id)) {
                    $selected_designation_id = (int) $u->essentials_designation_id;
                    break;
                }
            }
        }
        if (empty($selected_designation_id) && $current_user && ! empty($current_user->essentials_designation_id)) {
            $selected_designation_id = (int) $current_user->essentials_designation_id;
        }
        if (! empty($selected_designation_id) && ! isset($designations[$selected_designation_id])) {
            $selected_designation_id = null;
        }

        $user_ids = is_array($users) ? array_keys($users) : (method_exists($users, 'keys') ? $users->keys()->toArray() : []);
        $user_designations = [];
        if (! empty($user_ids)) {
            $user_designations = User::where('business_id', $business_id)
                ->whereIn('id', $user_ids)
                ->whereNotNull('essentials_designation_id')
                ->pluck('essentials_designation_id', 'id')
                ->map(function ($val) {
                    return (int) $val;
                })
                ->toArray();
        }

        $kra_data = $this->buildKraKpiForDesignation(
            $business_id,
            (int) ($selected_designation_id ?? 0),
            $todo && ! empty($todo->kra_kpi_id) ? (int) $todo->kra_kpi_id : null
        );

        return [
            'designations' => $designations,
            'selected_designation_id' => $selected_designation_id,
            'user_designations' => $user_designations,
            'kras' => $kra_data['kras'],
            'kpis_by_kra' => $kra_data['kpis_by_kra'],
            'selected_kra' => $kra_data['selected_kra'],
        ];
    }

    protected function syncTodoToKpiAndEod(ToDo $todo, int $business_id): void
    {
        if (empty($todo->kra_kpi_id)) {
            $user_ids = $todo->users()->pluck('users.id')->toArray();
            if (empty($user_ids) && ! empty($todo->user_id)) {
                $user_ids = [(int) $todo->user_id];
            }
            $log_date = ! empty($todo->date) ? Carbon::parse($todo->date) : now();
            $eodUtil = app(EodPerformanceUtil::class);
            foreach ($user_ids as $uid) {
                $eodUtil->recalculateUserEod($business_id, (int) $uid, $log_date);
            }

            return;
        }

        $kra = EssentialsDesignationKra::where('business_id', $business_id)->find($todo->kra_kpi_id);
        if (! $kra) {
            return;
        }

        $auto_completion = $todo->status === 'Completed'
            ? 100.0
            : (in_array($todo->status, ['In progress', 'In review'], true) ? 50.0 : 25.0);

        $has_manager_override = $todo->kpi_completion_percent !== null && $todo->kpi_completion_percent !== '';
        $completion = $has_manager_override
            ? max(0.0, min(100.0, (float) $todo->kpi_completion_percent))
            : $auto_completion;

        $self_score = round(($auto_completion / 100) * (float) $kra->weight, 2);
        $manager_score = $has_manager_override
            ? round(($completion / 100) * (float) $kra->weight, 2)
            : null;
        $log_date = ! empty($todo->date) ? Carbon::parse($todo->date) : now();

        $user_ids = $todo->users()->pluck('users.id')->toArray();
        if (empty($user_ids) && ! empty($todo->user_id)) {
            $user_ids = [(int) $todo->user_id];
        }

        $plain_description = ! empty($todo->description)
            ? mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags((string) $todo->description))), 0, 255)
            : null;

        $eodUtil = app(EodPerformanceUtil::class);
        foreach ($user_ids as $uid) {
            $user_desig = User::where('id', $uid)->value('essentials_designation_id');
            $log_data = [
                'designation_id' => $user_desig,
                'kra_kpi_id' => $kra->id,
                'log_date' => $log_date->toDateString(),
                'work_summary' => $todo->task,
                'metric_achieved' => $plain_description,
                'completion_percent' => $completion,
                'self_score' => $self_score,
                'status' => $has_manager_override ? 'reviewed' : 'submitted',
            ];
            if ($has_manager_override) {
                $log_data['manager_score'] = $manager_score;
                $log_data['reviewed_by'] = auth()->id();
                $log_data['reviewed_at'] = now();
            }

            EssentialsKpiDailyLog::updateOrCreate(
                [
                    'business_id' => $business_id,
                    'user_id' => $uid,
                    'todo_id' => $todo->id,
                ],
                $log_data
            );

            $eodUtil->recalculateUserEod($business_id, (int) $uid, $log_date);
        }
    }
}