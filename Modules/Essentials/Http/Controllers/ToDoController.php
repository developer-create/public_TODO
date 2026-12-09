<?php

namespace Modules\Essentials\Http\Controllers;

use App\Media;
use App\User;
use App\Utils\ModuleUtil;
use App\Utils\NotificationUtil;
use App\Utils\Util;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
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
    public function index(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');
        $is_todo_location_manager = $this->isTodoLocationManager((int) $business_id);
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }
        $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);
        
        $auth_id = auth()->user()->id;

        $task_statuses = ToDo::getTaskStatus();
        $priorities = ToDo::getTaskPriorities();

        if (request()->ajax()) {
            $todos = ToDo::where('essentials_to_dos.business_id', $business_id)
                        ->with(['users.department', 'assigned_by', 'projectChecklist'])
                        ->select('essentials_to_dos.*');

            if (! empty($request->priority)) {
                $todos->where('essentials_to_dos.priority', $request->priority);
            }

            if (! empty($request->status)) {
                $todos->where('essentials_to_dos.status', $request->status);
            }

            // Hardcoded role-based filtering
            $currentUser = auth()->user();
            $user_role_id = $currentUser->roleId ?? 0;
            
            // SUPERADMIN or ADMIN should see everything
            if (auth()->user()->can('superadmin') || $is_admin) {
                // Main Admin (Role ID 1) - Can see ALL tasks in the business
            } elseif ($user_role_id == 14 || $is_todo_location_manager) {
                // Sub-admin (Role ID 14) - Strict location-based visibility
                $admin_user_ids = $this->commonUtil->getAdminUserIds($business_id);
                $permitted_locations = $this->getTodoManagerLocations((int) $business_id);
                if (empty($permitted_locations)) {
                    $todos->whereRaw('1 = 0');
                } else {
                    $todos->whereHas('users', function ($q) use ($permitted_locations, $admin_user_ids) {
                        $q->whereIn('users.location_id', $permitted_locations)
                            ->whereNotIn('users.id', $admin_user_ids);
                    });
                }
            } else {
                // Any other role - Show their own OR assigned tasks
                $todos->where(function($query) use ($auth_id) {
                    $query->whereHas('users', function ($q) use ($auth_id) {
                        $q->where('user_id', $auth_id);
                    })->orWhere('created_by', $auth_id);
                });
            }

            //Filter by user id.
            if (! empty($request->user_id)) {
                $user_id = $request->user_id;
                $todos->where(function ($q) use ($user_id, $auth_id) {
                    $q->whereHas('users', function ($sq) use ($user_id) {
                        $sq->where('users.id', $user_id);
                    });

                    // If filtering by current user, also show tasks created by current user
                    if ((int) $user_id === (int) $auth_id) {
                        $q->orWhere('essentials_to_dos.created_by', $auth_id);
                    }
                });
            }

            //Filter by date.
            if (! empty($request->start_date) && ! empty($request->end_date)) {
                $start = $request->start_date;
                $end = $request->end_date;
                $todos->whereDate('date', '>=', $start)
                            ->whereDate('date', '<=', $end);
            }

            return Datatables::of($todos)
                ->addColumn(
                    'action',
                    function ($row) use ($is_todo_location_manager) {
                        $html = '<div class="btn-group">
                            <button type="button" class="btn btn-info dropdown-toggle btn-xs" data-toggle="dropdown" aria-expanded="false">'.__('messages.actions').'<span class="caret"></span><span class="sr-only">Toggle Dropdown</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-right" role="menu">';

                        if (auth()->user()->can('essentials.edit_todos') || $is_todo_location_manager) {
                            $html .= '<li><a href="#" data-href="'.action([\Modules\Essentials\Http\Controllers\ToDoController::class, 'edit'], [$row->id]).'" class="btn-modal" data-container="#task_modal"><i class="glyphicon glyphicon-edit"></i> '.__('messages.edit').'</a></li>';
                        }

                        if (auth()->user()->can('essentials.delete_todos') || $is_todo_location_manager) {
                            $html .= '<li><a href="#" data-href="'.action([\Modules\Essentials\Http\Controllers\ToDoController::class, 'destroy'], [$row->id]).'" class="delete_task" ><i class="fa fa-trash"></i> '.__('messages.delete').'</a></li>';
                        }

                        $html .= '<li><a href="'.action([\Modules\Essentials\Http\Controllers\ToDoController::class, 'show'], [$row->id]).'" ><i class="fa fa-eye"></i> '.__('messages.view').'</a></li>';

                        $html .= '<li><a href="#" class="change_status" data-status="'.$row->status.'" data-task_id="'.$row->id.'"><i class="fas fa-check-circle"></i> '.__('essentials::lang.change_status').'</a></li>';

                        $html .= '</ul></div>';

                        return $html;
                    }
                )
                // ->editColumn('task1', function ($row) use ($priorities) {
                //     $html = '<a href="'.action([\Modules\Essentials\Http\Controllers\ToDoController::class, 'show'], [$row->id]).'" >'.$row->task.'</a> <br>
                //         <a data-href="'.action([\Modules\Essentials\Http\Controllers\ToDoController::class, 'viewSharedDocs'], [$row->id]).'" class="btn btn-primary btn-xs view-shared-docs">'.__('essentials::lang.docs').'</a>';

                //     if (! empty($row->priority)) {
                //         $bg_color = ! empty($this->priority_colors[$row->priority]) ? $this->priority_colors[$row->priority] : 'bg-gray';

                //         $html .= ' &nbsp; <span class="label '.$bg_color.'"> '.$priorities[$row->priority].'</span>';
                //     }

                //     return $html;
                // })
                ->addColumn('assigned_by', function ($row) {
                    return !empty($row->assigned_by) ? $row->assigned_by->user_full_name : '-';
                })
                ->addColumn('view_url', function ($row) {
                    return action([\Modules\Essentials\Http\Controllers\ToDoController::class, 'show'], [$row->id]);
                })
                 ->addColumn('department', function ($row) {
                    $users = [];
                    foreach ($row->users as $user) {
                        if (!empty($user->department)) {
                            $users[] = $user->department->name;
                        } else {
                            $users[] = '-';
                        }
                    }

                    return implode(', ', $users);
                })
                ->editColumn('users', function ($row) {
                    $users = [];
                    foreach ($row->users as $user) {
                        $users[] = !empty($user) ? $user->user_full_name : '-';
                    }

                    return implode(', ', $users);
                })
                ->addColumn('project_name', function ($row) {
                    if ($row->projectChecklist) {
                        $url = action([\App\Http\Controllers\ProjectChecklistController::class, 'show'], [$row->projectChecklist->id]);
                        return '<a href="' . $url . '">' . htmlspecialchars($row->projectChecklist->project_name, ENT_QUOTES, 'UTF-8') . '</a>';
                    }
                    return '-';
                })
                ->editColumn('created_at', function ($row) {
                    return $this->formatTodoDatetime($row->created_at);
                })
                ->editColumn('date', function ($row) {
                    $formatted = $this->formatTodoDatetime($row->date);
                    return $formatted !== '' ? '<span style="white-space:nowrap;">' . e($formatted) . '</span>' : '-';
                })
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

                    // For Completed tasks with missing/invalid end_date, fall back to updated_at (completion timestamp)
                    if (! $isValidEnd && strtolower(trim((string) $row->status)) === 'completed' && ! empty($row->updated_at)) {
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
                    if (empty($row->date)) {
                        return '<span class="estimated-time-label text-muted" title="Start date not set">No start date</span>';
                    }

                    try {
                        $start = \Carbon\Carbon::parse($row->date);
                    } catch (\Throwable $e) {
                        return '<span class="estimated-time-label text-muted">Invalid start date</span>';
                    }

                    $now = \Carbon\Carbon::now();
                    $statusLower = strtolower(trim((string) $row->status));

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

                    // Completed tasks: freeze duration at end_date (or updated_at if end_date was not recorded)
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

                    // Active tasks (In progress / Incomplete / In review / New)
                    $targetEnd = ($validEnd && $validEnd->gt($start)) ? $validEnd : $now;
                    $durText = $formatDuration($start, $targetEnd);
                    $isPlanned = ($validEnd && $validEnd->gt($start));
                    $tooltip = 'From: ' . $start->format('d-m-Y H:i') . ' To: ' . $targetEnd->format('d-m-Y H:i') . ($isPlanned ? ' (Planned)' : ' (Elapsed)');
                    $label_class = ($statusLower === 'in progress' || $statusLower === 'in_progress')
                        ? 'label-warning'
                        : ($statusLower === 'incomplete' ? 'label-danger' : 'label-info');

                    if ($durText === '') {
                        return '<span class="estimated-time-label text-muted" style="white-space:nowrap;" title="' . e($tooltip) . '">Just started</span>';
                    }

                    return '<span class="estimated-time-label ' . $label_class . '" style="white-space:nowrap;" title="' . e($tooltip) . '">' . e($durText) . '</span>';
                })
                ->editColumn('status', function ($row) use ($task_statuses) {
                    $html = '';
                    if (! empty($task_statuses[$row->status])) {
                        $bg_color = ! empty($this->status_colors[$row->status]) ? $this->status_colors[$row->status] : 'bg-gray';

                        $html = '<a href="#" class="change_status" data-status="'.$row->status.'" data-task_id="'.$row->id.'"><span class="label '.$bg_color.'"> '.$task_statuses[$row->status].'</span></a>';
                    }

                    return $html;
                })
                ->editColumn('description', function ($row) {
    return $row->description; // You can also sanitize if needed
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
        $business_id = request()->session()->get('user.business_id');
        $is_todo_location_manager = $this->isTodoLocationManager((int) $business_id);
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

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
        $business_id = request()->session()->get('user.business_id');
        $is_todo_location_manager = $this->isTodoLocationManager((int) $business_id);
        
        if (!(auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        $auth_id = auth()->user()->id;
        $currentUser = auth()->user();
        $user_role_id = $currentUser->roleId;

        // Check if user is Superadmin or Admin
        $is_admin_check = $this->commonUtil->is_admin($currentUser, $business_id);
        $is_superadmin = auth()->user()->can('superadmin');

        // Initialize variables for subadmin filtering
        $admin_user_ids = [];
        $permitted_locations = [];
        
        if ($user_role_id == 14 || $is_todo_location_manager) {
            $admin_user_ids = $this->commonUtil->getAdminUserIds($business_id);
            
            // Re-fetch permitted locations similar to User model logic
            $permitted_locations = $this->getTodoManagerLocations((int) $business_id);
            if ($permitted_locations === 'all') {
                $permitted_locations = \App\BusinessLocation::where('business_id', $business_id)->pluck('id')->all();
            }
        }

        // Base query for tasks
        $query = ToDo::where('business_id', $business_id)
            ->with(['users']);

        // ... (filters) ...

        // Apply role-based filtering (same logic as index method)
        if ($is_superadmin || $is_admin_check) {
            // Main Admin - See all tasks in the business
        } elseif ($user_role_id == 14 || $is_todo_location_manager) {
            // Sub-admin (Role ID 14) - Filter by permitted locations
            if (!empty($permitted_locations)) {
                $query->where(function($q) use ($permitted_locations, $auth_id) {
                    // Logic 1: Tasks assigned to users in their permitted locations
                    $q->whereHas('users', function ($sq) use ($permitted_locations) {
                        $sq->whereIn('users.location_id', (array)$permitted_locations);
                    });
                    
                    // Logic 2: Directly assigned to Ajay
                    $q->orWhereHas('users', function ($sq) use ($auth_id) {
                        $sq->where('users.id', $auth_id);
                    })
                    // Logic 3: Created by Ajay
                    ->orWhere('essentials_to_dos.created_by', $auth_id);
                });

                // Rule 4 (STRICT): Hide any task that has ANY user from an UNAUTHORIZED location.
                $query->whereDoesntHave('users', function($q) use ($permitted_locations, $admin_user_ids, $auth_id) {
                    $q->whereNotIn('users.location_id', (array)$permitted_locations)
                      ->whereNotIn('users.id', $admin_user_ids)
                      ->where('users.id', '!=', $auth_id);
                });
            } else {
                $query->whereHas('users', function ($q) use ($auth_id) {
                    $q->where('user_id', $auth_id);
                });
            }
        } else {
            // Other roles - Show only their own TODOs
            $query->whereHas('users', function ($q) use ($auth_id) {
                $q->where('user_id', $auth_id);
            });
        }

        // Get overall status distribution
        // Using a join for status distribution to match the strict filtering if needed, 
        // but since we filtered the main $query object, we can continue using it for simple counts.
        $status_distribution = $query->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get()
            ->pluck('count', 'status')
            ->toArray();

        // Get status distribution by employee with same filters
        $employee_query = DB::table('essentials_to_dos as td')
            ->join('essentials_todos_users as tu', 'td.id', '=', 'tu.todo_id')
            ->join('users as u', 'tu.user_id', '=', 'u.id')
            ->where('td.business_id', $business_id)
            ->where('u.status', 'active')
            ->where('u.allow_login', 1);

        // Apply role-based filtering to employee query (same as main query)
        if ($user_role_id == 1) {
            // Admin role - See all TODOs
        } elseif ($user_role_id == 14 || $is_todo_location_manager) {
            // Sub-admin role - Filter by location permissions and exclude admin users
            // Variables already defined above
            if (!empty($admin_user_ids)) {
                $employee_query->whereNotIn('u.id', $admin_user_ids);
            }
            
            if (!empty($permitted_locations)) {
                $employee_query->whereIn('u.location_id', $permitted_locations);

                // ALSO APPLY STRICT FILTER TO EMPLOYEE QUERY:
                // Exclude tasks that are shared with unauthorized users
                $employee_query->whereNotExists(function ($q) use ($permitted_locations, $admin_user_ids, $auth_id) {
                    $q->select(DB::raw(1))
                        ->from('essentials_todos_users as tu2')
                        ->join('users as u2', 'tu2.user_id', '=', 'u2.id')
                        ->whereRaw('tu2.todo_id = td.id')
                        ->where(function($subq) use ($permitted_locations) {
                            $subq->whereNotIn('u2.location_id', $permitted_locations)
                                 ->orWhereNull('u2.location_id');
                        })
                        ->whereNotIn('u2.id', $admin_user_ids)
                        ->where('u2.id', '!=', $auth_id);
                });
            } else {
                $employee_query->where('tu.user_id', $auth_id);
            }
        } else {
            // Other roles - Show only their own TODOs
            $employee_query->where('tu.user_id', $auth_id);
        }

        // Apply same filters to employee query
        if (!empty($request->priority)) {
            $employee_query->where('td.priority', $request->priority);
        }

        if (!empty($request->status)) {
            $employee_query->where('td.status', $request->status);
        }

        if (!empty($request->user_id)) {
            $employee_query->where('tu.user_id', $request->user_id);
        }

        if (!empty($request->start_date) && !empty($request->end_date)) {
            $employee_query->whereDate('td.date', '>=', $request->start_date)
                           ->whereDate('td.date', '<=', $request->end_date);
        }

        $employee_status_data = $employee_query->select(
                'u.id as user_id',
                DB::raw("CONCAT(COALESCE(u.surname, ''), ' ', COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, '')) as employee_name"),
                'td.status',
                DB::raw('count(*) as count')
            )
            ->groupBy('u.id', 'employee_name', 'td.status')
            ->get();

        // Format data for charts
        $task_statuses = ToDo::getTaskStatus();
        
        // Pie chart data
        $pie_data = [];
        $total_tasks = array_sum($status_distribution);
        foreach ($task_statuses as $status_key => $status_label) {
            $count = $status_distribution[$status_key] ?? 0;
            $percentage = $total_tasks > 0 ? round(($count / $total_tasks) * 100, 1) : 0;
            $pie_data[] = [
                'name' => $status_label,
                'value' => $count,
                'percentage' => $percentage
            ];
        }

        // Bar chart data by employee
        $employees = [];
        $status_colors = [
            'Completed' => '#28a745',
            'In progress' => '#17a2b8', 
            'Incomplete' => '#dc3545'
        ];

        foreach ($employee_status_data as $row) {
            $employee_name = trim($row->employee_name);
            if (!isset($employees[$employee_name])) {
                $employees[$employee_name] = [
                    'name' => $employee_name,
                    'user_id' => $row->user_id,
                    'Completed' => 0,
                    'In progress' => 0, 
                    'Incomplete' => 0,
                    'total' => 0
                ];
            }
            $employees[$employee_name][$row->status] = $row->count;
            $employees[$employee_name]['total'] += $row->count;
        }

        // Sort employees by total tasks descending
        uasort($employees, function($a, $b) {
            return $b['total'] <=> $a['total'];
        });

        // If no data exists, provide sample data structure
        if ($total_tasks == 0) {
            $pie_data = [
                ['name' => 'Completed', 'value' => 0, 'percentage' => 0],
                ['name' => 'In Progress', 'value' => 0, 'percentage' => 0],
                ['name' => 'Incomplete', 'value' => 0, 'percentage' => 0]
            ];
            $employees = [];
        }

        return response()->json([
            'pie_data' => $pie_data,
            'employee_data' => array_values($employees),
            'status_colors' => $status_colors,
            'total_tasks' => $total_tasks
        ]);
    }

    /**
     * Get calendar data for todo tasks
     *
     * @param  Request  $request
     * @return Response
     */
    public function getCalendarData(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');
        $is_todo_location_manager = $this->isTodoLocationManager((int) $business_id);
        
        if (!(auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'essentials_module'))) {
            abort(403, 'Unauthorized action.');
        }

        $start_date = $request->get('start');
        $end_date = $request->get('end');
        $user_id = $request->get('user_id');

        $events = [];

        // Base query for todos
        $query = ToDo::where('business_id', $business_id)
            ->with(['users', 'assigned_by']);

        // Apply role-based filtering (same logic as index method)
        $currentUser = auth()->user();
        $user_role_id = $currentUser->roleId ?? 0;
        $auth_id = auth()->user()->id;
        
        if ($user_role_id == 1) {
            // Admin role - See all TODOs
        } elseif ($user_role_id == 14 || $is_todo_location_manager) {
            // Sub-admin role - Filter by location permissions
            // Exclude admin users' data
            $admin_user_ids = $this->commonUtil->getAdminUserIds($business_id);
            
            $permitted_locations = $this->getTodoManagerLocations((int) $business_id);
            
            if (!empty($permitted_locations)) {
                // Filter TODOs to only show those assigned to users from permitted locations
                // Exclude admin users
                $query->whereHas('users', function ($q) use ($permitted_locations, $admin_user_ids) {
                    $q->whereIn('location_id', $permitted_locations)
                      ->whereNotIn('user_id', $admin_user_ids);
                });
            } else {
                $query->whereHas('users', function ($q) use ($auth_id) {
                    $q->where('user_id', $auth_id);
                });
            }
        } else {
            // Other roles - Show only their own TODOs
            $query->whereHas('users', function ($q) use ($auth_id) {
                $q->where('user_id', $auth_id);
            });
        }

        // Filter by date range
        if ($start_date && $end_date) {
            $query->where(function($q) use ($start_date, $end_date) {
                $q->whereBetween('date', [$start_date, $end_date])
                  ->orWhereBetween('end_date', [$start_date, $end_date]);
            });
        }

        // Filter by user if specified
        if ($user_id) {
            $query->whereHas('users', function ($q) use ($user_id) {
                $q->where('user_id', $user_id);
            });
        }

        $todos = $query->get();

        foreach ($todos as $todo) {
            $users = [];
            foreach ($todo->users as $user) {
                $users[] = $user->user_full_name;
            }

            // Determine event color based on status
            $color = '#007bff'; // default blue
            switch ($todo->status) {
                case 'Completed':
                    $color = '#28a745'; // green
                    break;
                case 'In progress':
                    $color = '#ffc107'; // yellow
                    break;
                case 'Incomplete':
                    $color = '#dc3545'; // red
                    break;
                case 'on_hold':
                    $color = '#6c757d'; // gray
                    break;
                default:
                    $color = '#17a2b8'; // info blue
            }

            // Format start date (strip time component for all-day events)
            $start_date = null;
            if ($todo->date) {
                // Extract just the date part, ignoring time
                $date_str = is_string($todo->date) ? $todo->date : $todo->date->format('Y-m-d H:i:s');
                $start_date = date('Y-m-d', strtotime($date_str));
            }
            
            // Format end date - FullCalendar's end date is EXCLUSIVE (day after the event ends)
            // So if task ends on Sept 6, we need to set end to Sept 7
            $end_date = null;
            if ($todo->end_date) {
                // Extract just the date part, ignoring time
                $end_date_str = is_string($todo->end_date) ? $todo->end_date : $todo->end_date->format('Y-m-d H:i:s');
                $end_date_only = date('Y-m-d', strtotime($end_date_str));
                // Add one day to make it exclusive for FullCalendar
                $end_date = date('Y-m-d', strtotime($end_date_only . ' +1 day'));
            } elseif ($start_date) {
                // If no end date, set it to start + 1 day for single-day events
                $end_date = date('Y-m-d', strtotime($start_date . ' +1 day'));
            }
            
            // Create calendar event
            $event = [
                'id' => $todo->id,
                'title' => $todo->task,
                'start' => $start_date,
                'end' => $end_date,
                'allDay' => true, // Mark as all-day event for proper alignment
                'color' => $color,
                'url' => action([\Modules\Essentials\Http\Controllers\ToDoController::class, 'show'], [$todo->id]),
                'extendedProps' => [
                    'description' => $todo->description,
                    'priority' => $todo->priority,
                    'status' => $todo->status,
                    'assigned_to' => implode(', ', $users),
                    'assigned_by' => $todo->assigned_by ? $todo->assigned_by->user_full_name : '',
                    'task_id' => $todo->task_id,
                    'estimated_hours' => $todo->estimated_hours,
                    'start_date' => $todo->date ? date('Y-m-d', strtotime($todo->date)) : null,
                    'end_date' => $todo->end_date ? date('Y-m-d', strtotime($todo->end_date)) : null
                ]
            ];

            // Only add if start date exists
            if ($event['start']) {
                $events[] = $event;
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