<?php

namespace App\Http\Controllers;

use App\Exports\ProjectChecklistExport;
use App\Exports\ProjectTaskChecklistExport;
use App\Exports\ProjectTasksListExport;
use App\ProjectChecklist;
use App\ProjectTask;
use App\ProjectTaskComment;
use App\ProjectTaskTag;
use App\ProjectTaskTicket;
use App\User;
use App\ProjectTaskStatusLog;
use App\Utils\NotificationUtil;
use App\Utils\ProjectTaskStatusTimingUtil;
use App\Utils\Util;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\Facades\DataTables;

class ProjectChecklistController extends Controller
{
    /**
     * All Utils instance.
     */
    protected $commonUtil;

    /**
     * Constructor
     *
     * @param  Util  $commonUtil
     * @return void
     */
    public function __construct(Util $commonUtil)
    {
        $this->commonUtil = $commonUtil;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        if (! auth()->user()->can('project_checklist.view') && ! auth()->user()->can('project_checklist.create')) {
            abort(403, 'Unauthorized action.');
        }

        // DataTables sometimes does not send X-Requested-With header depending on client config.
        // Also check for DataTables 'draw' parameter to reliably detect server-side requests.
        if (request()->ajax() || request()->has('draw')) {
            $business_id = request()->session()->get('user.business_id');

            $project_select_cols = ['id', 'project_name', 'created_by', 'start_date', 'end_date', 'project_lead_id', 'created_at'];
            if (Schema::hasColumn('project_checklists', 'priority')) {
                $project_select_cols[] = 'priority';
            }

            $projects = ProjectChecklist::where('business_id', $business_id)
                        ->with(['createdBy', 'tasks', 'projectLead'])
                        ->select($project_select_cols)
                        // Default server-side ordering: latest projects first
                        ->orderBy('created_at', 'desc')
                        ->orderBy('id', 'desc');

            $currentUser = auth()->user();
            $user_id = $currentUser->id;
            $user_role_id = $currentUser->roleId ?? 0;
            if ($user_role_id == 14) {
                if (!$currentUser->can('access_all_locations')) {
                    $permitted_locations = $currentUser->permitted_locations($business_id);
                    if ($permitted_locations != 'all' && !empty($permitted_locations)) {
                        $projects->where(function ($query) use ($permitted_locations) {
                            $query->whereIn('created_by', function ($subQuery) use ($permitted_locations) {
                                $subQuery->select('id')
                                    ->from('users')
                                    ->whereIn('location_id', $permitted_locations);
                            })->orWhereIn('id', function ($subQuery) use ($permitted_locations) {
                                $subQuery->select('project_checklist_id')
                                    ->from('project_checklist_user')
                                    ->join('users', 'project_checklist_user.user_id', '=', 'users.id')
                                    ->whereIn('users.location_id', $permitted_locations);
                            })->orWhereIn('id', function ($subQuery) use ($permitted_locations) {
                                $subQuery->select('project_checklist_id')
                                    ->from('project_checklist_observer')
                                    ->join('users', 'project_checklist_observer.user_id', '=', 'users.id')
                                    ->whereIn('users.location_id', $permitted_locations);
                            });
                        });
                    }
                }
            }

            if (! auth()->user()->can('project_checklist.view_all') && $user_role_id != 14) {
                $projects->visibleToUser((int) auth()->id());
            }

            return Datatables::of($projects)
                ->addColumn(
                    'action',
                    '@can("project_checklist.update")
                    <button data-href="{{action(\'App\Http\Controllers\ProjectChecklistController@edit\', [$id])}}" class="btn btn-xs btn-primary edit_project_button"><i class="glyphicon glyphicon-edit"></i> @lang("messages.edit")</button>
                        &nbsp;
                    @endcan
                    @can("project_checklist.delete")
                        <button data-href="{{action(\'App\Http\Controllers\ProjectChecklistController@destroy\', [$id])}}" class="btn btn-xs btn-danger delete_project_button"><i class="glyphicon glyphicon-trash"></i> @lang("messages.delete")</button>
                    @endcan
                    <a href="{{action(\'App\Http\Controllers\ProjectChecklistController@show\', [$id])}}" class="btn btn-xs btn-info"><i class="glyphicon glyphicon-eye-open"></i> @lang("messages.view")</a>'
                )
                ->editColumn('created_by', function ($row) {
                    return $row->createdBy ? $row->createdBy->user_full_name : '';
                })
                ->addColumn('start_date', function ($row) {
                    return $row->start_date ? display_format_date($row->start_date) : '-';
                })
                ->addColumn('end_date', function ($row) {
                    return $row->end_date ? display_format_date($row->end_date) : '-';
                })
                ->addColumn('project_lead_name', function ($row) {
                    if ($row->projectLead) {
                        return $row->projectLead->user_full_name ?? 
                               trim(($row->projectLead->surname ?? '') . ' ' . 
                                    ($row->projectLead->first_name ?? '') . ' ' . 
                                    ($row->projectLead->last_name ?? ''));
                    }
                    return '-';
                })
                ->addColumn('project_progress', function ($row) {
                    // Calculate progress based on task completion
                    $total_tasks = $row->tasks->count();
                    if ($total_tasks == 0) {
                        $progress = 0;
                    } else {
                        $completed_tasks = $row->tasks->where('status', 1)->count();
                        $progress = round(($completed_tasks / $total_tasks) * 100);
                    }
                    
                    // Determine color based on progress
                    $color = '#dc3545'; // Red (0%)
                    if ($progress > 70) {
                        $color = '#28a745'; // Green (above 70%)
                    } elseif ($progress >= 1) {
                        $color = '#fd7e14'; // Orange (1% to 70%)
                    }
                    
                    return '<div class="progress" style="height: 25px; margin-bottom: 0;">
                                <div class="progress-bar" role="progressbar" 
                                     style="width: ' . $progress . '%; background-color: ' . $color . '; color: black; line-height: 25px; font-weight: bold;" 
                                     aria-valuenow="' . $progress . '" aria-valuemin="0" aria-valuemax="100">
                                    ' . $progress . '%
                                </div>
                            </div>';
                })
                ->addColumn('project_status', function ($row) {
                    $statusData = $row->getProjectStatus();
                    $html = '<span class="label label-' . $statusData['old_badge_color'] . '">' . $statusData['old_status'] . '</span>';
                    if ($statusData['extra_status']) {
                        $html .= ' <span class="label label-' . $statusData['extra_badge_color'] . '">' . $statusData['extra_status'] . '</span>';
                    }
                    return $html;
                })
                ->addColumn('priority', function ($row) {
                    return ProjectChecklist::renderPriorityBadge($row->priority ?? 'medium');
                })
                ->removeColumn('id')
                ->rawColumns(['action', 'project_progress', 'project_status', 'priority'])
                ->orderColumn('start_date', 'start_date $1')
                ->orderColumn('end_date', 'end_date $1')
                ->make(true);
        }

    $business_id = request()->session()->get('user.business_id');

    $projectsQuery = ProjectChecklist::where('business_id', $business_id)
        ->with(['createdBy', 'tasks', 'projectLead'])
        // Default ordering for non-AJAX (client-side) table: latest projects first
        ->orderBy('created_at', 'desc')
        ->orderBy('id', 'desc');

    // Filter by location for subadmins
    $currentUser = auth()->user();
    $user_id = $currentUser->id;
    $user_role_id = $currentUser->roleId ?? 0;
    if ($user_role_id == 14) {
        if (!$currentUser->can('access_all_locations')) {
            $permitted_locations = $currentUser->permitted_locations($business_id);
            if ($permitted_locations != 'all' && !empty($permitted_locations)) {
                $projectsQuery->where(function ($query) use ($permitted_locations) {
                    $query->whereIn('created_by', function ($subQuery) use ($permitted_locations) {
                        $subQuery->select('id')
                            ->from('users')
                            ->whereIn('location_id', $permitted_locations);
                    })->orWhereIn('id', function ($subQuery) use ($permitted_locations) {
                        $subQuery->select('project_checklist_id')
                            ->from('project_checklist_user')
                            ->join('users', 'project_checklist_user.user_id', '=', 'users.id')
                            ->whereIn('users.location_id', $permitted_locations);
                    })->orWhereIn('id', function ($subQuery) use ($permitted_locations) {
                        $subQuery->select('project_checklist_id')
                            ->from('project_checklist_observer')
                            ->join('users', 'project_checklist_observer.user_id', '=', 'users.id')
                            ->whereIn('users.location_id', $permitted_locations);
                    });
                });
            }
        }
    }

    // If user does not have explicit permission to view all projects,
    // show only projects created by, led by, or assigned to the current user.
    if (! auth()->user()->can('project_checklist.view_all') && $user_role_id != 14) {
        $projectsQuery->visibleToUser((int) auth()->id());
    }

    $projects = $projectsQuery->get();

    $owner_id = (int) request()->input('owner_id', 0);
    if ($owner_id > 0) {
        $projects = $projects->where('created_by', $owner_id)->values();
    }

    // Calculate statistics
    $total_projects = $projects->count();
    $complete_projects = 0;
    $in_progress_projects = 0;
    $incomplete_projects = 0;
    $not_started_projects = 0;
    $overdue_projects = 0;
    $on_hold_projects = 0;
    $cancelled_projects = 0;
    
    foreach ($projects as $project) {
        $statusData = $project->getProjectStatus();
        
        // Count old status (always present)
        switch ($statusData['old_status']) {
            case 'Complete':
                $complete_projects++;
                break;
            case 'In Progress':
                $in_progress_projects++;
                break;
            default:
                $incomplete_projects++;
                break;
        }
        
        // Count extra status if applicable
        if ($statusData['extra_status']) {
            switch ($statusData['extra_status']) {
                case 'Not Started Yet':
                    $not_started_projects++;
                    break;
                case 'Overdue':
                    $overdue_projects++;
                    break;
                case 'On Hold':
                    $on_hold_projects++;
                    break;
                case 'Cancelled':
                    $cancelled_projects++;
                    break;
            }
        }
    }

    $project_user_filters = collect();
    foreach ($projects as $project_item) {
        if (! empty($project_item->createdBy)) {
            $created_by_name = $project_item->createdBy->user_full_name
                ?? trim(($project_item->createdBy->surname ?? '') . ' ' . ($project_item->createdBy->first_name ?? '') . ' ' . ($project_item->createdBy->last_name ?? ''));
            if (! empty(trim($created_by_name))) {
                $project_user_filters->put((int) $project_item->createdBy->id, $created_by_name);
            }
        }
        if (! empty($project_item->projectLead)) {
            $lead_name = $project_item->projectLead->user_full_name
                ?? trim(($project_item->projectLead->surname ?? '') . ' ' . ($project_item->projectLead->first_name ?? '') . ' ' . ($project_item->projectLead->last_name ?? ''));
            if (! empty(trim($lead_name))) {
                $project_user_filters->put((int) $project_item->projectLead->id, $lead_name);
            }
        }
        foreach (($project_item->users ?? collect()) as $assigned_user) {
            $assigned_name = $assigned_user->user_full_name
                ?? trim(($assigned_user->surname ?? '') . ' ' . ($assigned_user->first_name ?? '') . ' ' . ($assigned_user->last_name ?? ''));
            if (! empty(trim($assigned_name))) {
                $project_user_filters->put((int) $assigned_user->id, $assigned_name);
            }
        }
    }
    $project_user_filters = $project_user_filters->sort()->all();

    $project_tag_filters = $projects->pluck('project_tags')
        ->filter(function ($tag_text) {
            return is_string($tag_text) && trim($tag_text) !== '';
        })
        ->flatMap(function ($tag_text) {
            return array_filter(array_map('trim', explode(',', (string) $tag_text)));
        })
        ->unique()
        ->sort()
        ->values();

    $project_tag_color_map = ProjectTaskTag::where('business_id', $business_id)
        ->pluck('color', 'name')
        ->filter(function ($color) {
            return is_string($color) && trim($color) !== '';
        })
        ->all();

    return view('project_checklist.index', compact('projects', 'total_projects', 'complete_projects', 'in_progress_projects', 'incomplete_projects', 'not_started_projects', 'overdue_projects', 'on_hold_projects', 'cancelled_projects', 'project_user_filters', 'project_tag_filters', 'project_tag_color_map'));
    }

    /**
     * Projects dashboard (cards + graph only).
     *
     * @return \Illuminate\Http\Response
     */
    public function dashboard()
    {
        if (! auth()->user()->can('project_checklist.view') && ! auth()->user()->can('project_checklist.create')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        $department_id = request()->input('department_id');
        $departments = \App\Category::where('business_id', $business_id)
            ->where('category_type', 'hrm_department')
            ->pluck('name', 'id');

        $projectsQuery = ProjectChecklist::where('business_id', $business_id)
            ->with(['createdBy', 'tasks', 'projectLead'])
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');

        if (! empty($department_id)) {
            $projectsQuery->where('department_id', (int) $department_id);
        }

        $currentUser = auth()->user();
        $current_user_id = request()->session()->get('user.id');
        $user_role_id = $currentUser->roleId ?? 0;
        if ($user_role_id == 14) {
            if (! $currentUser->can('access_all_locations')) {
                $permitted_locations = $currentUser->permitted_locations($business_id);
                if ($permitted_locations != 'all' && ! empty($permitted_locations)) {
                    $projectsQuery->where(function ($query) use ($permitted_locations) {
                        $query->whereIn('created_by', function ($subQuery) use ($permitted_locations) {
                            $subQuery->select('id')
                                ->from('users')
                                ->whereIn('location_id', $permitted_locations);
                        })->orWhereIn('id', function ($subQuery) use ($permitted_locations) {
                            $subQuery->select('project_checklist_id')
                                ->from('project_checklist_user')
                                ->join('users', 'project_checklist_user.user_id', '=', 'users.id')
                                ->whereIn('users.location_id', $permitted_locations);
                        })->orWhereIn('id', function ($subQuery) use ($permitted_locations) {
                            $subQuery->select('project_checklist_id')
                                ->from('project_checklist_observer')
                                ->join('users', 'project_checklist_observer.user_id', '=', 'users.id')
                                ->whereIn('users.location_id', $permitted_locations);
                        });
                    });
                }
            }
        }

        if (! auth()->user()->can('project_checklist.view_all') && $user_role_id != 14) {
            $projectsQuery->whereUserIsAssignedOrObserver((int) request()->session()->get('user.id'));
        }

        $projects = $projectsQuery->get();

        // All projects belonging to the particular logged-in person (creator, lead, assigned, or observer)
        $my_projects = ProjectChecklist::where('business_id', $business_id)
            ->visibleToUser((int) $current_user_id)
            ->with(['tasks', 'projectLead'])
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();
        $my_projects_count = $my_projects->count();

        $total_projects = $projects->count();
        $complete_projects = 0;
        $in_progress_projects = 0;
        $incomplete_projects = 0;
        $not_started_projects = 0;
        $overdue_projects = 0;
        $on_hold_projects = 0;
        $cancelled_projects = 0;

        foreach ($projects as $project) {
            $statusData = $project->getProjectStatus();
            switch ($statusData['old_status']) {
                case 'Complete':
                    $complete_projects++;
                    break;
                case 'In Progress':
                    $in_progress_projects++;
                    break;
                default:
                    $incomplete_projects++;
                    break;
            }
            if ($statusData['extra_status']) {
                switch ($statusData['extra_status']) {
                    case 'Not Started Yet':
                        $not_started_projects++;
                        break;
                    case 'Overdue':
                        $overdue_projects++;
                        break;
                    case 'On Hold':
                        $on_hold_projects++;
                        break;
                    case 'Cancelled':
                        $cancelled_projects++;
                        break;
                }
            }
        }

        $tasksQuery = ProjectTask::whereHas('project', function ($q) use ($business_id) {
            $q->where('business_id', $business_id);
        });
        $is_admin_dashboard_user = $currentUser->can('superadmin')
            || $currentUser->hasRole('Admin#' . $business_id)
            || $currentUser->roles()->where('name', 'like', 'Admin#%')->exists();

        if (! $is_admin_dashboard_user && $currentUser->can('project_checklist.view_my_assigned_tasks')) {
            $tasksQuery->where(function ($q) use ($current_user_id) {
                $q->where('project_tasks.user_id', $current_user_id)
                    ->orWhereHas('users', function ($uq) use ($current_user_id) {
                        $uq->where('users.id', $current_user_id);
                    });
            });
        } elseif (! auth()->user()->can('project_checklist.view_all') && $user_role_id != 14) {
            $tasksQuery->whereHas('project', function ($q) use ($current_user_id) {
                $q->whereUserIsAssignedOrObserver($current_user_id);
            });
        }
        if ($user_role_id == 14 && ! $currentUser->can('access_all_locations')) {
            $permitted_locations = $currentUser->permitted_locations($business_id);
            if ($permitted_locations !== 'all' && ! empty($permitted_locations)) {
                $tasksQuery->whereHas('assignedUser', function ($q) use ($permitted_locations) {
                    $q->whereIn('location_id', (array) $permitted_locations);
                });
            }
        }
        $all_tasks = (clone $tasksQuery)->count();
        $completed_tasks = (clone $tasksQuery)->where('status', 1)->count();
        $incompleted_tasks = max($all_tasks - $completed_tasks, 0);
        $in_progress_tasks = (clone $tasksQuery)
            ->where('status', 0)
            ->whereNotNull('start_date')
            ->whereDate('start_date', '<=', now()->toDateString())
            ->count();

        $ticketsQuery = ProjectTaskTicket::whereHas('task.project', function ($q) use ($business_id) {
            $q->where('business_id', $business_id);
        });
        if (! auth()->user()->can('project_checklist.view_all') && $user_role_id != 14) {
            $ticketsQuery->whereHas('task.project', function ($q) use ($current_user_id) {
                $q->whereUserIsAssignedOrObserver($current_user_id);
            });
        }
        if ($user_role_id == 14 && ! $currentUser->can('access_all_locations')) {
            $permitted_locations = $currentUser->permitted_locations($business_id);
            if ($permitted_locations !== 'all' && ! empty($permitted_locations)) {
                $ticketsQuery->whereHas('task.assignedUser', function ($q) use ($permitted_locations) {
                    $q->whereIn('location_id', (array) $permitted_locations);
                });
            }
        }
        $all_tickets = (clone $ticketsQuery)->count();
        $open_tickets = (clone $ticketsQuery)->whereIn('status', ['open', 'in_review'])->count();
        $closed_tickets = (clone $ticketsQuery)->where('status', 'closed')->count();
        $today = Carbon::today();

        // Personalized ticket chart scope:
        // - Admin/Subadmin: all tickets
        // - Other users: only tickets created by/assigned to current user
        $is_admin_ticket_chart_scope = (int) ($currentUser->roleId ?? 0) === 1 || $currentUser->can('superadmin') || (int) ($currentUser->roleId ?? 0) === 14;
        $has_assigned_to_column = Schema::hasColumn('project_task_tickets', 'assigned_to');
        $ticket_chart_query = ProjectTaskTicket::whereHas('task.project', function ($q) use ($business_id) {
            $q->where('business_id', $business_id);
        });
        if (! $is_admin_ticket_chart_scope) {
            $ticket_chart_query->where(function ($q) use ($current_user_id, $has_assigned_to_column) {
                $q->where('created_by', $current_user_id);
                if ($has_assigned_to_column) {
                    $q->orWhere('assigned_to', $current_user_id);
                }
            });
        }
        $ticket_chart_total = (clone $ticket_chart_query)->count();
        $ticket_chart_open = (clone $ticket_chart_query)->whereIn('status', ['open', 'in_review'])->count();
        $ticket_chart_closed = (clone $ticket_chart_query)->where('status', 'closed')->count();
        $ticket_chart_list = (clone $ticket_chart_query)
            ->with(['task.project', 'createdBy', 'assignedTo'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        // Personal lists for dashboard blocks
        $my_incomplete_tasks = ProjectTask::with(['project'])
            ->whereHas('project', function ($q) use ($business_id) {
                $q->where('business_id', $business_id);
            })
            ->where('user_id', $current_user_id)
            ->where('status', 0)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $today_tasks = (clone $tasksQuery)
            ->with(['project', 'assignedUser'])
            ->where(function ($q) use ($today) {
                $q->whereDate('start_date', $today->toDateString())
                    ->orWhereDate('end_date', $today->toDateString());
            })
            ->orderBy('end_date', 'asc')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $my_due_today_items = collect();
        $my_due_today_tasks = ProjectTask::with(['project'])
            ->whereHas('project', function ($q) use ($business_id) {
                $q->where('business_id', $business_id);
            })
            ->where('user_id', $current_user_id)
            ->where('status', 0)
            ->whereDate('end_date', $today->toDateString())
            ->get();
        foreach ($my_due_today_tasks as $task_item) {
            $my_due_today_items->push([
                'type' => 'task',
                'title' => $task_item->task_name,
                'project' => optional($task_item->project)->project_name,
                'task_id' => $task_item->id,
                'due_at' => $task_item->end_date,
            ]);
        }
        $my_due_today_tickets = ProjectTaskTicket::with(['task.project'])
            ->whereHas('task.project', function ($q) use ($business_id) {
                $q->where('business_id', $business_id);
            })
            ->whereIn('status', ['open', 'in_review'])
            ->where(function ($q) use ($current_user_id, $has_assigned_to_column) {
                $q->where('created_by', $current_user_id);
                if ($has_assigned_to_column) {
                    $q->orWhere('assigned_to', $current_user_id);
                }
            })
            ->whereDate('issue_at', $today->toDateString())
            ->get();
        foreach ($my_due_today_tickets as $ticket_item) {
            $my_due_today_items->push([
                'type' => 'ticket',
                'title' => $ticket_item->title,
                'project' => optional(optional($ticket_item->task)->project)->project_name,
                'task_id' => optional($ticket_item->task)->id,
                'due_at' => $ticket_item->issue_at,
            ]);
        }
        $my_due_today_items = $my_due_today_items->sortBy('due_at')->values()->take(12);

        $my_overdue_items = collect();
        $my_overdue_tasks = ProjectTask::with(['project'])
            ->whereHas('project', function ($q) use ($business_id) {
                $q->where('business_id', $business_id);
            })
            ->where('user_id', $current_user_id)
            ->where('status', 0)
            ->whereNotNull('end_date')
            ->whereDate('end_date', '<', $today->toDateString())
            ->get();
        foreach ($my_overdue_tasks as $task_item) {
            $my_overdue_items->push([
                'type' => 'task',
                'title' => $task_item->task_name,
                'project' => optional($task_item->project)->project_name,
                'task_id' => $task_item->id,
                'due_at' => $task_item->end_date,
            ]);
        }
        $my_overdue_tickets = ProjectTaskTicket::with(['task.project'])
            ->whereHas('task.project', function ($q) use ($business_id) {
                $q->where('business_id', $business_id);
            })
            ->whereIn('status', ['open', 'in_review'])
            ->where(function ($q) use ($current_user_id, $has_assigned_to_column) {
                $q->where('created_by', $current_user_id);
                if ($has_assigned_to_column) {
                    $q->orWhere('assigned_to', $current_user_id);
                }
            })
            ->whereDate('issue_at', '<', $today->toDateString())
            ->get();
        foreach ($my_overdue_tickets as $ticket_item) {
            $my_overdue_items->push([
                'type' => 'ticket',
                'title' => $ticket_item->title,
                'project' => optional(optional($ticket_item->task)->project)->project_name,
                'task_id' => optional($ticket_item->task)->id,
                'due_at' => $ticket_item->issue_at,
            ]);
        }
        $my_overdue_items = $my_overdue_items->sortBy('due_at')->values()->take(12);

        // Team ticket lists:
        // - Admin: all tickets
        // - User: team tickets only for users assigned in my projects
        $team_member_user_ids = collect([$current_user_id]);
        if (! $is_admin_ticket_chart_scope) {
            $team_member_user_ids = ProjectChecklist::where('business_id', $business_id)
                ->whereHas('users', function ($q) use ($current_user_id) {
                    $q->where('users.id', $current_user_id);
                })
                ->with('users:id')
                ->get()
                ->pluck('users')
                ->flatten()
                ->pluck('id')
                ->push($current_user_id)
                ->unique()
                ->values();
        } else {
            $team_member_user_ids = User::where('business_id', $business_id)->active()->pluck('id');
        }

        $team_member_tickets_query = ProjectTaskTicket::whereHas('task.project', function ($q) use ($business_id) {
            $q->where('business_id', $business_id);
        })->with(['task.project', 'createdBy', 'assignedTo']);

        if (! $is_admin_ticket_chart_scope) {
            $team_member_tickets_query->where(function ($q) use ($team_member_user_ids, $has_assigned_to_column) {
                $q->whereIn('created_by', $team_member_user_ids->all());
                if ($has_assigned_to_column) {
                    $q->orWhereIn('assigned_to', $team_member_user_ids->all());
                }
            });
        }

        $tickets_for_team_members = (clone $team_member_tickets_query)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $tickets_due_today_query = ProjectTaskTicket::whereHas('task.project', function ($q) use ($business_id) {
            $q->where('business_id', $business_id);
        })->with(['task.project', 'createdBy', 'assignedTo'])
            ->whereDate('issue_at', $today->toDateString());

        if (! $is_admin_ticket_chart_scope) {
            // In non-admin scope, show only own tickets in non-team list widgets.
            $tickets_due_today_query->where(function ($q) use ($current_user_id, $has_assigned_to_column) {
                $q->where('created_by', $current_user_id);
                if ($has_assigned_to_column) {
                    $q->orWhere('assigned_to', $current_user_id);
                }
            });
        }

        $tickets_due_today = (clone $tickets_due_today_query)
            ->orderBy('issue_at', 'asc')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        // Projects by owners (admin: all, other users: only own-created projects)
        $projects_by_owner_source = $projects;
        if (! $is_admin_ticket_chart_scope) {
            $projects_by_owner_source = $projects->where('created_by', $current_user_id)->values();
        }
        $projects_by_owner_grouped = $projects_by_owner_source->groupBy('created_by');
        $projects_by_owner_labels = [];
        $projects_by_owner_counts = [];
        $projects_by_owner_ids = [];
        foreach ($projects_by_owner_grouped as $owner_id => $owner_projects) {
            $owner = optional($owner_projects->first())->createdBy;
            $owner_name = $owner ? ($owner->user_full_name ?? trim(($owner->surname ?? '') . ' ' . ($owner->first_name ?? '') . ' ' . ($owner->last_name ?? ''))) : __('Unknown');
            $projects_by_owner_labels[] = $owner_name ?: __('Unknown');
            $projects_by_owner_counts[] = $owner_projects->count();
            $projects_by_owner_ids[] = (int) $owner_id;
        }

        // Tasks for my team members
        // Admin: all tasks. Other users: tasks assigned to users in my created projects.
        if ($is_admin_ticket_chart_scope) {
            $team_member_task_user_ids = User::where('business_id', $business_id)->active()->pluck('id');
        } else {
            $team_member_task_user_ids = ProjectChecklist::where('business_id', $business_id)
                ->where('created_by', $current_user_id)
                ->with('users:id')
                ->get()
                ->pluck('users')
                ->flatten()
                ->pluck('id')
                ->push($current_user_id)
                ->unique()
                ->values();
        }

        $tasks_for_team_members = ProjectTask::with(['project', 'assignedUser'])
            ->whereHas('project', function ($q) use ($business_id) {
                $q->where('business_id', $business_id);
            })
            ->when(! $is_admin_ticket_chart_scope, function ($q) use ($team_member_task_user_ids) {
                $q->whereIn('user_id', $team_member_task_user_ids->all());
            })
            ->orderBy('status', 'asc')
            ->orderBy('end_date', 'asc')
            ->orderBy('created_at', 'desc')
            ->limit(15)
            ->get();

        // Average age (since created) by assignee
        $avg_age_labels = [];
        $avg_age_values = [];
        $avg_age_user_ids = [];
        $avg_age_rows = (clone $tasksQuery)
            ->with('assignedUser')
            ->whereNotNull('user_id')
            ->get(['user_id', 'created_at']);
        $avg_grouped = $avg_age_rows->groupBy('user_id');
        foreach ($avg_grouped as $uid => $rows) {
            $first_row = $rows->first();
            $assignee = optional($first_row)->assignedUser;
            $assignee_name = $assignee ? ($assignee->user_full_name ?? trim(($assignee->surname ?? '') . ' ' . ($assignee->first_name ?? '') . ' ' . ($assignee->last_name ?? ''))) : __('Unknown');
            $avg_days = round($rows->avg(function ($task_item) {
                return Carbon::parse($task_item->created_at)->diffInDays(Carbon::now());
            }), 2);
            $avg_age_labels[] = $assignee_name ?: __('Unknown');
            $avg_age_values[] = $avg_days;
            $avg_age_user_ids[] = (int) $uid;
        }

        // Monthly task trend: Created vs Completed (last 6 months including current month)
        $month_start = Carbon::now()->startOfMonth()->subMonths(5);
        $month_end = Carbon::now()->endOfMonth();
        $task_trend_labels = [];
        $task_created_trend = [];
        $task_completed_trend = [];

        $created_by_month = (clone $tasksQuery)
            ->whereBetween('created_at', [$month_start, $month_end])
            ->get(['created_at'])
            ->groupBy(function ($task) {
                return Carbon::parse($task->created_at)->format('Y-m');
            })
            ->map(function ($rows) {
                return $rows->count();
            });

        $completed_by_month = (clone $tasksQuery)
            ->where('status', 1)
            ->whereBetween('updated_at', [$month_start, $month_end])
            ->get(['updated_at'])
            ->groupBy(function ($task) {
                return Carbon::parse($task->updated_at)->format('Y-m');
            })
            ->map(function ($rows) {
                return $rows->count();
            });

        for ($i = 0; $i < 6; $i++) {
            $month = (clone $month_start)->addMonths($i);
            $month_key = $month->format('Y-m');
            $task_trend_labels[] = $month->format('M Y');
            $task_created_trend[] = (int) ($created_by_month[$month_key] ?? 0);
            $task_completed_trend[] = (int) ($completed_by_month[$month_key] ?? 0);
        }

        // Weekly digest date range (user filter or current week default)
        $weekly_start_date = request()->input('weekly_start_date');
        $weekly_end_date = request()->input('weekly_end_date');

        try {
            if (! empty($weekly_start_date) && ! empty($weekly_end_date)) {
                $week_start = Carbon::parse($weekly_start_date)->startOfDay();
                $week_end = Carbon::parse($weekly_end_date)->endOfDay();
                if ($week_start->gt($week_end)) {
                    $temp = $week_start;
                    $week_start = $week_end->copy()->startOfDay();
                    $week_end = $temp->copy()->endOfDay();
                }
            } else {
                $week_start = Carbon::now()->startOfWeek()->startOfDay();
                $week_end = Carbon::now()->endOfWeek()->endOfDay();
            }
        } catch (\Exception $e) {
            $week_start = Carbon::now()->startOfWeek()->startOfDay();
            $week_end = Carbon::now()->endOfWeek()->endOfDay();
        }

        $weekly_start_date_value = $week_start->format('Y-m-d');
        $weekly_end_date_value = $week_end->format('Y-m-d');
        $week_label = $week_start->format('d-m-Y') . ' to ' . $week_end->format('d-m-Y');

        // Weekly digest: Projects, Tasks, Tickets (Created / Completed / Still Open)

        $project_weekly_created = $projects->filter(function ($project) use ($week_start, $week_end) {
            return $project->created_at
                && Carbon::parse($project->created_at)->between($week_start, $week_end);
        })->count();
        $project_weekly_completed = $projects->filter(function ($project) use ($week_start, $week_end) {
            $status = $project->getProjectStatus();

            return $project->updated_at
                && Carbon::parse($project->updated_at)->between($week_start, $week_end)
                && ($status['old_status'] ?? '') === 'Complete';
        })->count();
        $project_weekly_open = $projects->filter(function ($project) use ($week_start, $week_end) {
            $status = $project->getProjectStatus();

            return $project->created_at
                && Carbon::parse($project->created_at)->between($week_start, $week_end)
                && ($status['old_status'] ?? '') !== 'Complete';
        })->count();

        $task_weekly_created = (clone $tasksQuery)
            ->whereBetween('created_at', [$week_start, $week_end])
            ->count();
        $task_weekly_completed = (clone $tasksQuery)
            ->where('status', 1)
            ->whereBetween('updated_at', [$week_start, $week_end])
            ->count();
        $task_weekly_open = (clone $tasksQuery)
            ->where('status', 0)
            ->whereBetween('created_at', [$week_start, $week_end])
            ->count();

        $ticket_weekly_created = (clone $ticketsQuery)
            ->whereBetween('created_at', [$week_start, $week_end])
            ->count();
        $ticket_weekly_completed = (clone $ticketsQuery)
            ->where('status', 'closed')
            ->whereBetween('updated_at', [$week_start, $week_end])
            ->count();
        $ticket_weekly_open = (clone $ticketsQuery)
            ->whereIn('status', ['open', 'in_review'])
            ->whereBetween('created_at', [$week_start, $week_end])
            ->count();

        // Overdue task list + team status (open task means incomplete/status=0)

        $overdue_tasks = (clone $tasksQuery)
            ->with(['assignedUser', 'project'])
            ->where('status', 0)
            ->whereNotNull('end_date')
            ->whereDate('end_date', '<', $today->toDateString())
            ->orderBy('end_date', 'asc')
            ->limit(15)
            ->get();

        $team_task_rows = (clone $tasksQuery)
            ->with(['assignedUser'])
            ->whereNotNull('user_id')
            ->get();
        $team_ticket_rows = (clone $ticketsQuery)
            ->with(['task.assignedUser'])
            ->get();

        $team_status_map = [];
        foreach ($team_task_rows as $task_row) {
            if (empty($task_row->assignedUser)) {
                continue;
            }
            $user = $task_row->assignedUser;
            $uid = (int) $user->id;
            if (! isset($team_status_map[$uid])) {
                $team_status_map[$uid] = [
                    'user' => $user,
                    'task_overdue' => 0,
                    'task_today' => 0,
                    'task_open' => 0,
                    'ticket_overdue' => 0,
                    'ticket_today' => 0,
                    'ticket_open' => 0,
                ];
            }

            if ((int) $task_row->status === 0) {
                $team_status_map[$uid]['task_open']++;

                if (! empty($task_row->end_date)) {
                    $task_end = Carbon::parse($task_row->end_date);
                    if ($task_end->isToday()) {
                        $team_status_map[$uid]['task_today']++;
                    } elseif ($task_end->lt($today)) {
                        $team_status_map[$uid]['task_overdue']++;
                    }
                }
            }
        }

        foreach ($team_ticket_rows as $ticket_row) {
            $assignee = optional($ticket_row->task)->assignedUser;
            if (empty($assignee)) {
                continue;
            }
            $uid = (int) $assignee->id;
            if (! isset($team_status_map[$uid])) {
                $team_status_map[$uid] = [
                    'user' => $assignee,
                    'task_overdue' => 0,
                    'task_today' => 0,
                    'task_open' => 0,
                    'ticket_overdue' => 0,
                    'ticket_today' => 0,
                    'ticket_open' => 0,
                ];
            }

            if (in_array(($ticket_row->status ?? ''), ['open', 'in_review'], true)) {
                $team_status_map[$uid]['ticket_open']++;
                $ticket_date = ! empty($ticket_row->issue_at) ? Carbon::parse($ticket_row->issue_at) : null;
                if ($ticket_date) {
                    if ($ticket_date->isToday()) {
                        $team_status_map[$uid]['ticket_today']++;
                    } elseif ($ticket_date->lt($today)) {
                        $team_status_map[$uid]['ticket_overdue']++;
                    }
                }
            }
        }

        $team_status_rows = collect($team_status_map)->sortByDesc(function ($row) {
            return $row['task_open'] + $row['ticket_open'];
        })->values();

        $dashboard_hidden_widgets = [];
        $raw_hidden_widgets = auth()->user()->project_dashboard_hidden_widgets ?? null;
        if (! empty($raw_hidden_widgets)) {
            $decoded_hidden_widgets = json_decode($raw_hidden_widgets, true);
            if (is_array($decoded_hidden_widgets)) {
                $dashboard_hidden_widgets = array_values(array_unique(array_filter($decoded_hidden_widgets, function ($item) {
                    return is_string($item) && $item !== '';
                })));
            }
        }

        $project_ids = $projects->pluck('id')->all();
        $project_tag_cloud_words = [];
        if (! empty($project_ids) && Schema::hasTable('project_task_tags')) {
            $project_tag_cloud_words = ProjectTaskTag::where('business_id', $business_id)
                ->whereHas('projects', function ($q) use ($project_ids) {
                    $q->whereIn('project_checklists.id', $project_ids);
                })
                ->withCount([
                    'projects as projects_count' => function ($q) use ($project_ids) {
                        $q->whereIn('project_checklists.id', $project_ids);
                    }
                ])
                ->orderByDesc('projects_count')
                ->orderBy('name')
                ->get(['id', 'name', 'color'])
                ->map(function ($tag_row) {
                    return [
                        'id' => (int) ($tag_row->id ?? 0),
                        'text' => (string) ($tag_row->name ?? ''),
                        'weight' => (int) ($tag_row->projects_count ?? 0),
                        'color' => (string) ($tag_row->color ?? '#3c8dbc'),
                    ];
                })
                ->filter(function ($row) {
                    return ! empty($row['text']) && (int) $row['weight'] > 0;
                })
                ->values()
                ->all();
        }

        return view('project_checklist.dashboard', compact(
            'departments',
            'department_id',
            'projects',
            'my_projects',
            'my_projects_count',
            'total_projects',
            'complete_projects',
            'in_progress_projects',
            'incomplete_projects',
            'not_started_projects',
            'overdue_projects',
            'on_hold_projects',
            'cancelled_projects',
            'all_tasks',
            'completed_tasks',
            'in_progress_tasks',
            'incompleted_tasks',
            'all_tickets',
            'open_tickets',
            'closed_tickets',
            'task_trend_labels',
            'task_created_trend',
            'task_completed_trend',
            'week_label',
            'weekly_start_date_value',
            'weekly_end_date_value',
            'project_weekly_created',
            'project_weekly_completed',
            'project_weekly_open',
            'task_weekly_created',
            'task_weekly_completed',
            'task_weekly_open',
            'ticket_weekly_created',
            'ticket_weekly_completed',
            'ticket_weekly_open',
            'overdue_tasks',
            'team_status_rows',
            'is_admin_ticket_chart_scope',
            'ticket_chart_total',
            'ticket_chart_open',
            'ticket_chart_closed',
            'ticket_chart_list',
            'my_due_today_items',
            'my_incomplete_tasks',
            'today_tasks',
            'my_overdue_items',
            'tickets_for_team_members',
            'tickets_due_today',
            'projects_by_owner_labels',
            'projects_by_owner_counts',
            'projects_by_owner_ids',
            'tasks_for_team_members',
            'avg_age_labels',
            'avg_age_values',
            'avg_age_user_ids',
            'dashboard_hidden_widgets',
            'project_tag_cloud_words'
        ));
    }

    /**
     * Save personalized dashboard widgets state for current user.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function saveDashboardWidgets(Request $request)
    {
        if (! auth()->user()->can('project_checklist.view') && ! auth()->user()->can('project_checklist.create')) {
            return response()->json([
                'success' => false,
                'msg' => __('Unauthorized action.'),
            ], 403);
        }

        $allowed_widget_keys = [
            'project_status_chart',
            'task_status_chart',
            'ticket_status_chart',
            'created_completed_chart',
            'weekly_digest_chart',
            'overdue_list',
            'team_status',
            'top_ticket_overview',
            'my_due_today_items',
            'my_incomplete_tasks',
            'today_tasks',
            'my_overdue_items',
            'team_member_tickets',
            'tickets_due_today',
            'projects_by_owners',
            'tasks_for_team_members',
            'avg_task_completion_time',
            'time_log_approval_status',
            'project_timeline_summary',
            'project_tags_cloud',
            'avg_age_by_assignee',
        ];

        $hidden_widgets = (array) $request->input('hidden_widgets', []);
        $hidden_widgets = array_values(array_unique(array_filter($hidden_widgets, function ($item) use ($allowed_widget_keys) {
            return is_string($item) && in_array($item, $allowed_widget_keys, true);
        })));

        if (! Schema::hasColumn('users', 'project_dashboard_hidden_widgets')) {
            return response()->json([
                'success' => true,
                'hidden_widgets' => $hidden_widgets,
                'msg' => 'Skipped save: project_dashboard_hidden_widgets column not found.',
            ]);
        }

        $user = auth()->user();
        $user->project_dashboard_hidden_widgets = json_encode($hidden_widgets);
        $user->save();

        return response()->json([
            'success' => true,
            'hidden_widgets' => $hidden_widgets,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (! auth()->user()->can('project_checklist.create')) {
            abort(403, 'Unauthorized action.');
        }
        $business_id = request()->session()->get('user.business_id');
        $project_tags = ProjectTaskTag::where('business_id', $business_id)
            ->orderBy('name')
            ->get(['id', 'name', 'color']);
        $project_tag_options = $project_tags->pluck('name', 'name');
        $project_tag_colors = $project_tags->pluck('color', 'name');

        return view('project_checklist.create', compact('project_tag_options', 'project_tag_colors'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        if (! auth()->user()->can('project_checklist.create')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $input = $request->only(['project_name', 'project_description', 'project_tags', 'start_date', 'end_date', 'due_date', 'project_lead_id', 'department_id', 'manual_status']);
            $input['due_date'] = ! empty($input['due_date']) ? $input['due_date'] : null;
            $input['department_id'] = ! empty($input['department_id']) ? (int) $input['department_id'] : null;
            $input['business_id'] = $request->session()->get('user.business_id');
            $input['created_by'] = $request->session()->get('user.id');
            $input['project_description'] = isset($input['project_description']) ? trim((string) $input['project_description']) : null;
            $tag_input = (array) $request->input('tag_names', []);
            if (empty($tag_input) && ! empty($input['project_tags'])) {
                $tag_input = explode(',', (string) $input['project_tags']);
            }
            $normalized_tag_names = $this->sanitizeTagNames($tag_input);
            $input['project_tags'] = ! empty($normalized_tag_names) ? implode(', ', $normalized_tag_names) : null;
            
            // Format dates if provided
            $input['start_date'] = $this->normalizeProjectDate($input['start_date'] ?? null);
            $input['end_date'] = $this->normalizeProjectDate($input['end_date'] ?? null);
            $input['manual_status'] = $this->sanitizeManualProjectStatus($input['manual_status'] ?? 'Incomplete') ?: 'Incomplete';
            $input['completed_at'] = $input['manual_status'] === 'Completed' ? now() : null;
            if (! Schema::hasColumn('project_checklists', 'manual_status')) {
                unset($input['manual_status']);
            }
            if (Schema::hasColumn('project_checklists', 'priority')) {
                $input['priority'] = ProjectChecklist::sanitizePriority($request->input('priority', 'medium'));
            }
            if ($request->hasFile('project_file')) {
                $business_id = (int) $input['business_id'];
                $file = $request->file('project_file');
                $destination_path = public_path('uploads/project_files/' . $business_id);
                if (! file_exists($destination_path)) {
                    @mkdir($destination_path, 0777, true);
                }
                $safe_name = time() . '_' . mt_rand(1000, 9999) . '_' . preg_replace('/[^A-Za-z0-9_\.\-]/', '_', (string) $file->getClientOriginalName());
                $file->move($destination_path, $safe_name);
                $input['project_file_path'] = 'uploads/project_files/' . $business_id . '/' . $safe_name;
            }

            $project = ProjectChecklist::create($input);
            $project_tag_ids = $this->resolveOrCreateProjectTagIds((int) $input['business_id'], $normalized_tag_names);
            if (method_exists($project, 'tags')) {
                $project->tags()->sync($project_tag_ids);
            }
            // Ensure project lead is always included in assigned users.
            $assigned_users = array_filter((array) $request->input('assigned_users', []));
            if (! empty($input['project_lead_id'])) {
                $assigned_users[] = $input['project_lead_id'];
            }
            $assigned_users = array_values(array_unique(array_map('intval', $assigned_users)));
            $project->users()->sync($assigned_users);
            $this->syncProjectObservers($project, $request);
            $this->deferProjectUpdateEmail(
                $project,
                'project_update',
                [
                    'project_name' => (string) ($project->project_name ?? ''),
                    'event_type' => 'Project created',
                    'actor_name' => (string) (auth()->user()->user_full_name ?? auth()->user()->username ?? 'System'),
                    'event_time' => now()->format('Y-m-d H:i:s'),
                ]
            );
            
            $output = ['success' => true,
                'data' => $project,
                'msg' => __('Project created successfully'),
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        if (request()->ajax()) {
            return $output;
        } else {
            if ($output['success']) {
                return redirect()->action([\App\Http\Controllers\ProjectChecklistController::class, 'show'], $project->id)
                    ->with('status', $output['msg']);
            } else {
                return redirect()->back()->with('error', $output['msg']);
            }
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    private function isProjectObserverOrCreator(?ProjectChecklist $project, ?int $userId = null): bool
    {
        if (! $project) {
            return false;
        }
        $userId = $userId ?? (int) auth()->id();

        return (int) $project->created_by === $userId || $project->isObserver($userId);
    }

    /**
     * Restrict a ProjectChecklist query to projects visible to the current user (matching index()).
     */
    private function applyProjectVisibilityScope($projectQuery, $business_id): void
    {
        $currentUser = auth()->user();
        $user_role_id = $currentUser->roleId ?? 0;

        if ($user_role_id == 14 && ! $currentUser->can('access_all_locations')) {
            $permitted_locations = $currentUser->permitted_locations($business_id);
            if ($permitted_locations != 'all' && ! empty($permitted_locations)) {
                $projectQuery->where(function ($query) use ($permitted_locations) {
                    $query->whereIn('created_by', function ($subQuery) use ($permitted_locations) {
                        $subQuery->select('id')
                            ->from('users')
                            ->whereIn('location_id', $permitted_locations);
                    })->orWhereIn('id', function ($subQuery) use ($permitted_locations) {
                        $subQuery->select('project_checklist_id')
                            ->from('project_checklist_user')
                            ->join('users', 'project_checklist_user.user_id', '=', 'users.id')
                            ->whereIn('users.location_id', $permitted_locations);
                    })->orWhereIn('id', function ($subQuery) use ($permitted_locations) {
                        $subQuery->select('project_checklist_id')
                            ->from('project_checklist_observer')
                            ->join('users', 'project_checklist_observer.user_id', '=', 'users.id')
                            ->whereIn('users.location_id', $permitted_locations);
                    });
                });
            }
        }

        if (! $currentUser->can('project_checklist.view_all') && $user_role_id != 14) {
            $projectQuery->visibleToUser((int) $currentUser->id);
        }
    }

    public function show($id)
    {
        $project = ProjectChecklist::with(['users', 'observers', 'projectLead', 'tasks.users', 'tasks.assignedUser'])->findOrFail($id);
        if (! auth()->user()->can('project_checklist.view') && ! auth()->user()->can('project_task.view') && ! $this->isProjectObserverOrCreator($project)) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');

        // Handle AJAX request for tasks with server-side processing
        if (request()->ajax() || request()->has('draw')) {
            $projectQuery = ProjectChecklist::where('business_id', $business_id)
                ->where('id', $id);

            $this->applyProjectVisibilityScope($projectQuery, $business_id);

            $project = $projectQuery->with(['users', 'observers'])->firstOrFail();
            
            // Check if current user is admin or project lead
            $current_user_id = (int) auth()->id();
            $current_user = auth()->user();
            $user_role_id = $current_user->roleId ?? 0;
            $is_admin = $current_user->hasRole('Admin#'.$business_id) || $current_user->can('superadmin') || (int) $user_role_id === 14;
            $is_project_lead = $project->project_lead_id == $current_user_id;
            $is_project_observer = $project->isObserver($current_user_id);
            $can_manage_status = $is_admin || $is_project_lead || $is_project_observer;

            $has_review_status_column = Schema::hasColumn('project_tasks', 'review_status');
            $has_task_status_text_column = Schema::hasColumn('project_tasks', 'task_status_text');
            $has_due_date_column = Schema::hasColumn('project_tasks', 'due_date');
            $task_select_columns = ['project_tasks.id', 'task_name', 'project_tasks.status', 'project_tasks.priority', 'project_tasks.task_template', 'project_tasks.task_template_fields', 'remark', 'project_tasks.start_date', 'project_tasks.end_date', 'user_id', 'project_tasks.created_at', 'project_tasks.updated_at', 'project_tasks.file_path'];
            if ($has_review_status_column) {
                $task_select_columns[] = 'project_tasks.review_status';
            }
            if ($has_task_status_text_column) {
                $task_select_columns[] = 'project_tasks.task_status_text';
            }
            if ($has_due_date_column) {
                $task_select_columns[] = 'project_tasks.due_date';
            }

            $tasks = ProjectTask::where('project_checklist_id', $id)
                ->leftJoin('users as u', 'u.id', '=', 'project_tasks.user_id')
                ->with(['assignedUser', 'assignedUser.department', 'users', 'users.department', 'tags'])
                ->select($task_select_columns)
                ->orderBy('project_tasks.created_at', 'desc');

            $search_value = trim((string) request()->input('search_value', ''));
            if ($search_value !== '') {
                $tasks->where(function ($q) use ($search_value) {
                    $q->where('project_tasks.task_name', 'like', '%' . $search_value . '%')
                        ->orWhere('project_tasks.remark', 'like', '%' . $search_value . '%');
                });
            }

            $status_filter = trim((string) request()->input('status_filter', ''));
            if ($status_filter === 'complete') {
                $tasks->where('project_tasks.status', 1);
            } elseif ($status_filter === 'incomplete') {
                $tasks->where('project_tasks.status', 0);
            } elseif ($status_filter === 'inprogress') {
                $tasks->where('project_tasks.status', 0)->where('project_tasks.review_status', 'inprogress');
            } elseif ($status_filter === 'in_review') {
                $tasks->where('project_tasks.status', 0)->where('project_tasks.review_status', 'in_review');
            } elseif ($status_filter === 'correction_needed') {
                $tasks->where('project_tasks.status', 0)->where('project_tasks.review_status', 'correction_needed');
            } elseif ($status_filter === 'to_be_tested') {
                $tasks->where('project_tasks.status', 0)->where('project_tasks.review_status', 'to_be_tested');
            } elseif ($status_filter === 'cancelled') {
                $tasks->where('project_tasks.status', 0)->where('project_tasks.review_status', 'cancelled');
            }

            $selected_user_id = (int) request()->input('user_filter', 0);
            if ($selected_user_id > 0) {
                $tasks->where(function ($q) use ($selected_user_id) {
                    $q->where('project_tasks.user_id', $selected_user_id)
                        ->orWhereHas('users', function ($uq) use ($selected_user_id) {
                            $uq->where('users.id', $selected_user_id);
                        });
                });
            }

            // Filter by tag
            $tag_id = (int) request()->input('tag_id', 0);
            if ($tag_id > 0) {
                $tasks->whereHas('tags', function ($q) use ($tag_id) {
                    $q->where('project_task_tags.id', $tag_id);
                });
            }
            
            // Apply role-permission task visibility scope
            \App\Utils\TaskScopeUtil::applyTaskScope($tasks, $current_user, (int) $business_id, 'project_tasks');

            try {
                return Datatables::of($tasks)
                ->addColumn('task_name', function ($row) {
                    $html = e($row->task_name);
                    if ($row->tags->count() > 0) {
                        $html .= '<br>';
                        foreach ($row->tags as $tag) {
                            $color = !empty($tag->color) ? $tag->color : '#3c8dbc';
                            $html .= '<span class="label" style="background-color: ' . $color . ' !important; color: white !important; margin-right: 2px; padding: 2px 6px; border-radius: 3px; display: inline-block; margin-top: 2px;">' . e($tag->name) . '</span>';
                        }
                    }
                    return $html;
                })
                ->addColumn('sr_no', function ($row) {
                    return 'AT'.str_pad((string) ($row->id ?? 0), 3, '0', STR_PAD_LEFT);
                })
                ->editColumn('status', function ($row) use ($can_manage_status, $current_user_id, $has_review_status_column, $has_task_status_text_column) {
                    $workflow_status = \App\Utils\ProjectTaskStatusTimingUtil::resolveWorkflowStatus($row);
                    $can_request_review = (int) ($row->user_id ?? 0) === (int) $current_user_id
                        || (! empty($row->users) && $row->users->contains('id', (int) $current_user_id));
                    $is_complete = $workflow_status === 'complete';
                    $can_assignee_change = $can_request_review && ! $is_complete;
                    $disabled = !($can_manage_status || $can_assignee_change) ? 'disabled' : '';
                    $title = !($can_manage_status || $can_assignee_change) ? 'title="Only super admin, sub admin, or project head/owner can complete task."' : '';

                    $all_options = $this->getTaskWorkflowStatusOptions();
                    $allowed_options = $can_manage_status
                        ? array_keys($all_options)
                        : ($can_assignee_change ? array_values(array_diff(array_keys($all_options), ['complete'])) : [$workflow_status]);

                    $options_html = '';
                    foreach ($all_options as $value => $label) {
                        if (! in_array($value, $allowed_options, true) && $value !== $workflow_status) {
                            continue;
                        }
                        $selected = $workflow_status === $value ? 'selected' : '';
                        $options_html .= '<option value="' . e($value) . '" ' . $selected . '>' . e($label) . '</option>';
                    }

                    $badges = '';
                    $today = \Carbon\Carbon::today();
                    if ($workflow_status !== 'complete' && ! empty($row->end_date)) {
                        try {
                            $end_date = \Carbon\Carbon::parse($row->end_date);
                            if ($end_date->lt($today)) {
                                $badges .= '<span class="label" style="background:#d9534f;color:#fff;margin-top:4px;display:inline-block;">Delayed</span> ';
                            }
                        } catch (\Throwable $e) {
                        }
                    }
                    if ($workflow_status !== 'complete' && ! empty($row->updated_at)) {
                        try {
                            $updated_at = \Carbon\Carbon::parse($row->updated_at);
                            if ($updated_at->lt(\Carbon\Carbon::now()->subDays(7))) {
                                $badges .= '<span class="label" style="background:#d9534f;color:#fff;margin-top:4px;display:inline-block;">On Hold</span>';
                            }
                        } catch (\Throwable $e) {
                        }
                    }

                    return '<select class="form-control task-workflow-status" data-task-id="' . $row->id . '" ' . $disabled . ' ' . $title . ' style="min-width:150px;">' . $options_html . '</select>'
                        . (! empty($badges) ? '<div style="margin-top:4px;">' . $badges . '</div>' : '');
                })
                ->addColumn('priority', function ($row) {
                    $labels = [
                        'urgent' => __('Urgent'),
                        'high' => __('High'),
                        'medium' => __('Medium'),
                        'low' => __('Low'),
                    ];
                    $p = $row->priority ?: 'medium';
                    $label = $labels[$p] ?? ucfirst((string) $p);
                    $class = 'label-default';
                    if ($p === 'urgent') {
                        $class = 'label-danger';
                    } elseif ($p === 'high') {
                        $class = 'label-warning';
                    } elseif ($p === 'medium') {
                        $class = 'label-info';
                    } elseif ($p === 'low') {
                        $class = 'label-success';
                    }

                    return '<span class="label ' . $class . '">' . e($label) . '</span>';
                })
                ->addColumn('start_date', function ($row) {
                    return $row->start_date ? display_format_datetime($row->start_date) : '-';
                })
                ->addColumn('end_date', function ($row) {
                    return $row->end_date ? display_format_datetime($row->end_date) : '-';
                })
                ->addColumn('due_date', function ($row) use ($has_due_date_column) {
                    return ($has_due_date_column && ! empty($row->due_date)) ? display_format_date($row->due_date) : '-';
                })
                ->addColumn('user_name', function ($row) {
                    $users = $row->users;
                    if ($users->count() > 0) {
                        return $users->map(function($u) {
                            return $u->user_full_name ?? trim(($u->surname ?? '') . ' ' . ($u->first_name ?? '') . ' ' . ($u->last_name ?? ''));
                        })->join(', ');
                    }
                    if ($row->assignedUser) {
                        $user = $row->assignedUser;
                        return $user->user_full_name ?? trim(($user->surname ?? '') . ' ' . ($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
                    }
                    return '-';
                })
                ->addColumn('department', function ($row) {
                    // Keep in sync with user_name: pivot assignees are shown first when present.
                    if ($row->relationLoaded('users') && $row->users->isNotEmpty()) {
                        $dept_names = $row->users
                            ->map(function ($u) {
                                return ($u->relationLoaded('department') && $u->department)
                                    ? $u->department->name
                                    : null;
                            })
                            ->filter()
                            ->unique()
                            ->values();

                        return $dept_names->isNotEmpty() ? $dept_names->join(', ') : '-';
                    }
                    if ($row->assignedUser && $row->assignedUser->department) {
                        return $row->assignedUser->department->name ?? '-';
                    }

                    return '-';
                })
                ->addColumn('task_update', function ($row) {
                    $workflow_status = \App\Utils\ProjectTaskStatusTimingUtil::resolveWorkflowStatus($row);
                    $status_map = [
                        'complete' => ['text' => 'Complete', 'color' => '#28a745'],
                        'in_review' => ['text' => 'In Review', 'color' => '#f39c12'],
                        'inprogress' => ['text' => 'Inprogress', 'color' => '#00a65a'],
                        'correction_needed' => ['text' => 'Correction Needed', 'color' => '#dd4b39'],
                        'to_be_tested' => ['text' => 'To Be tested', 'color' => '#605ca8'],
                        'cancelled' => ['text' => 'Canclled', 'color' => '#777'],
                        'incomplete' => ['text' => 'Incomplete', 'color' => '#dc3545'],
                    ];
                    $meta = $status_map[$workflow_status] ?? $status_map['incomplete'];
                    
                    return '<div class="task-status-bar" style="background-color: ' . $meta['color'] . '; color: white; padding: 8px 12px; text-align: center; border-radius: 4px; font-weight: bold; min-width: 120px;">
                                ' . $meta['text'] . '
                            </div>';
                })
                ->editColumn('remark', function ($row) {
                    $readonlyAttr = auth()->user()->can('project_task.update') ? '' : ' readonly';
                    return '<textarea class="form-control task-remark" data-task-id="' . $row->id . '" rows="2"' . $readonlyAttr . '>' . htmlspecialchars(strip_tags($row->remark)) . '</textarea>';
                })
                ->addColumn('timeline', function ($row) {
                    // Count comments for this task
                    $comment_count = 0;
                    try {
                        if (Schema::hasTable('project_task_comments')) {
                            $comment_count = \App\ProjectTaskComment::where('project_task_id', $row->id)->count();
                        }
                    } catch (\Exception $e) {
                        // Table doesn't exist or error
                    }
                    return '<button class="btn btn-xs btn-success view-timeline-btn" data-task-id="' . $row->id . '" data-task-name="' . htmlspecialchars($row->task_name) . '">
                                <i class="fa fa-clock-o"></i> ' . __('View') . ' (' . $comment_count . ')
                            </button>';
                })
                ->addColumn('file', function ($row) {
                    if ($row->file_path) {
                        $url = route('project-tasks.download-file', ['task_id' => $row->id]);
                        return '<a href="' . e($url) . '" target="_blank" class="btn btn-xs btn-primary">
                                    <i class="fa fa-download"></i> ' . __('Download') . '
                                </a>';
                    }
                    return '-';
                })
                ->addColumn('status_timing', function ($row) {
                    return '<button type="button" class="btn btn-xs btn-warning view-task-status-timing-btn" data-task-id="' . $row->id . '" data-task-name="' . htmlspecialchars($row->task_name, ENT_QUOTES, 'UTF-8') . '">'
                        . '<i class="fa fa-clock-o"></i> ' . __('View') . '</button>';
                })
                ->addColumn('action', function ($row) use ($has_due_date_column) {
                    $viewUrl = action([\App\Http\Controllers\ProjectChecklistController::class, 'showTaskView'], [$row->id]);
                    $buttons = '';
                    if (auth()->user()->can('project_task.view')) {
                        $buttons .= '<a href="' . $viewUrl . '" class="btn btn-xs btn-default task-view-btn" title="' . e(__('Task view')) . '">
                                <i class="fa fa-eye"></i> ' . __('View') . '
                            </a> ';
                    }
                    if (auth()->user()->can('project_task.view') || auth()->user()->can('project_task.update')) {
                        $buttons .= '<button class="btn btn-xs btn-info add-comment-btn" data-task-id="' . $row->id . '" data-task-name="' . htmlspecialchars($row->task_name) . '">
                                <i class="fa fa-comment"></i> ' . __('Comment') . '
                            </button>';
                    }
                    
                    $row_workflow_status = \App\Utils\ProjectTaskStatusTimingUtil::resolveWorkflowStatus($row);
                    if (auth()->user()->can('project_task.update')) {
                        $buttons .= ' <button class="btn btn-xs btn-primary edit-task-btn" 
                            data-task-id="' . $row->id . '"
                            data-task-name="' . htmlspecialchars($row->task_name) . '"
                            data-remark="' . htmlspecialchars(strip_tags($row->remark)) . '"
                            data-status="' . ($row->status ? 1 : 0) . '"
                            data-workflow-status="' . e($row_workflow_status) . '"
                            data-priority="' . e($row->priority ?: 'medium') . '"
                            data-task-template="' . e($row->task_template ?? '') . '"
                            data-task-template-fields="' . e(json_encode($row->task_template_fields ?? [])) . '"
                            data-start-date="' . ($row->start_date ? e(display_format_datetime($row->start_date)) : '') . '"
                            data-end-date="' . ($row->end_date ? e(display_format_datetime($row->end_date)) : '') . '"
                            data-due-date="' . ($has_due_date_column && ! empty($row->due_date) ? e(Carbon::parse($row->due_date)->format('Y-m-d')) : '') . '"
                            data-user-id="' . ($row->user_id ?? '') . '"
                            data-user-ids="' . e(json_encode($row->users->pluck('id')->toArray())) . '"
                            data-tags="' . e(json_encode($row->tags->pluck('name')->toArray())) . '">
                            <i class="fa fa-edit"></i> ' . __('Edit') . '
                        </button>';
                    }
                    
                    if (auth()->user()->can('project_task.delete')) {
                        $buttons .= ' <button class="btn btn-xs btn-danger delete-task" data-task-id="' . $row->id . '">
                                <i class="fa fa-trash"></i> ' . __('Delete') . '
                            </button>';
                    }
                    
                    return trim($buttons) !== '' ? $buttons : '-';
                })
                ->rawColumns(['status', 'priority', 'remark', 'task_name', 'task_update', 'timeline', 'file', 'status_timing', 'action'])
                ->orderColumn('start_date', 'start_date $1')
                ->orderColumn('end_date', 'end_date $1')
                ->make(true);
            } catch (\Throwable $e) {
                \Log::error('Project tasks datatable failed: '.$e->getMessage(), [
                    'project_id' => $id,
                    'user_id' => $current_user_id,
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ]);

                return response()->json([
                    'draw' => (int) request()->input('draw', 0),
                    'recordsTotal' => 0,
                    'recordsFiltered' => 0,
                    'data' => [],
                ]);
            }
        }

        $projectQuery = ProjectChecklist::where('business_id', $business_id)
            ->with(['createdBy', 'updatedBy'])
            ->where('id', $id);

        $this->applyProjectVisibilityScope($projectQuery, $business_id);

        $project = $projectQuery->with(['users', 'observers'])->firstOrFail();
        
        // Update last viewed timestamp
        $project->last_viewed_at = now();
        $project->save();

        // Calculate task statistics
        $all_tasks = ProjectTask::where('project_checklist_id', $id)->with(['users', 'assignedUser'])->get();
        $total_tasks = $all_tasks->count();
        $complete_tasks = $all_tasks->where('status', 1)->count();
        $incomplete_tasks = $total_tasks - $complete_tasks;
        $project_tasks_incomplete = (clone ProjectTask::where('project_checklist_id', $id))->where('status', 0)->count();
        $project_tasks_complete = (clone ProjectTask::where('project_checklist_id', $id))->where('status', 1)->count();

        // Project life cycle: stage-wise ordered tasks (Completed -> Inprogress -> Stopped)
        $has_task_status_text = Schema::hasColumn('project_tasks', 'task_status_text');
        $has_review_status_column = Schema::hasColumn('project_tasks', 'review_status');
        $today = \Carbon\Carbon::today();
        $on_hold_threshold = \Carbon\Carbon::now()->subDays(7);

        $project_lifecycle_tasks = collect();
        try {
            $completeStage = collect();
            $inprogressStage = collect();
            $stoppedStage = collect();

            foreach ($all_tasks as $t) {
                $workflow = '';
                if ($has_task_status_text) {
                    $workflow = (string) ($t->task_status_text ?? '');
                } else {
                    // Fallback for older schemas.
                    if ((int) ($t->status ?? 0) === 1) {
                        $workflow = 'complete';
                    } elseif ($has_review_status_column && ((string) ($t->review_status ?? '') === 'in_review')) {
                        $workflow = 'in_review';
                    } else {
                        $workflow = 'incomplete';
                    }
                }

                $is_complete = $workflow === 'complete' || (int) ($t->status ?? 0) === 1;
                $is_delayed = false;
                $is_on_hold = false;

                if (! $is_complete) {
                    if (! empty($t->end_date)) {
                        try {
                            $end = \Carbon\Carbon::parse($t->end_date);
                            $is_delayed = $end->lt($today);
                        } catch (\Throwable $e) {
                            $is_delayed = false;
                        }
                    }
                    try {
                        $updatedAt = $t->updated_at ? \Carbon\Carbon::parse($t->updated_at) : null;
                        $is_on_hold = $updatedAt ? $updatedAt->lt($on_hold_threshold) : false;
                    } catch (\Throwable $e) {
                        $is_on_hold = false;
                    }
                }

                $badge = '';
                if ($is_delayed) {
                    $badge = 'Delayed';
                } elseif ($is_on_hold) {
                    $badge = 'On Hold';
                }

                if ($is_complete) {
                    $completeStage->push($t);
                } elseif (($workflow === 'inprogress' || $workflow === 'in_review') && ! ($is_delayed || $is_on_hold)) {
                    $inprogressStage->push($t);
                } else {
                    $stoppedStage->push($t);
                }
            }

            $ordered = $completeStage
                ->concat($inprogressStage)
                ->concat($stoppedStage);

            // Build render-friendly array (avoid heavy blade logic).
            $project_lifecycle_tasks = $ordered->values()->map(function ($t) use ($has_task_status_text, $has_review_status_column, $today, $on_hold_threshold) {
                $workflow = $has_task_status_text ? (string) ($t->task_status_text ?? '') : '';
                if ($workflow === '') {
                    if ((int) ($t->status ?? 0) === 1) {
                        $workflow = 'complete';
                    } elseif ($has_review_status_column && ((string) ($t->review_status ?? '') === 'in_review')) {
                        $workflow = 'in_review';
                    } else {
                        $workflow = 'incomplete';
                    }
                }
                $is_complete = $workflow === 'complete' || (int) ($t->status ?? 0) === 1;

                $color = '#d9534f'; // stopped by default
                if ($is_complete) {
                    $color = '#28a745';
                } elseif ($workflow === 'inprogress' || $workflow === 'in_review') {
                    $color = '#f39c12';
                }

                $badge = '';
                if (! $is_complete) {
                    try {
                        if (! empty($t->end_date) && \Carbon\Carbon::parse($t->end_date)->lt($today)) {
                            $badge = 'Delayed';
                        } else {
                            $updatedAt = $t->updated_at ? \Carbon\Carbon::parse($t->updated_at) : null;
                            if ($updatedAt && $updatedAt->lt($on_hold_threshold)) {
                                $badge = 'On Hold';
                            }
                        }
                    } catch (\Throwable $e) {
                        $badge = '';
                    }
                }

                $user_name = '';
                if ($t->users && $t->users->isNotEmpty()) {
                    $user_name = $t->users->map(function ($u) {
                        return trim((string) ($u->user_full_name ?? trim(($u->surname ?? '').' '.($u->first_name ?? '').' '.($u->last_name ?? ''))));
                    })->filter()->implode(', ');
                } elseif ($t->assignedUser) {
                    $u = $t->assignedUser;
                    $user_name = trim((string) ($u->user_full_name ?? trim(($u->surname ?? '').' '.($u->first_name ?? '').' '.($u->last_name ?? ''))));
                }

                return [
                    'id' => (int) ($t->id ?? 0),
                    'task_name' => (string) ($t->task_name ?? ''),
                    'task_code' => (string) ($t->task_code ?? ''),
                    'user_name' => $user_name,
                    'color' => $color,
                    'badge' => $badge,
                    'status' => $workflow,
                    'status_label' => [
                        'complete' => 'Complete',
                        'inprogress' => 'Inprogress',
                        'in_review' => 'In review',
                        'correction_needed' => 'Correction Needed',
                        'to_be_tested' => 'To Be tested',
                        'cancelled' => 'Canclled',
                        'incomplete' => 'Incomplete',
                    ][$workflow] ?? ucfirst(str_replace('_', ' ', $workflow)),
                    'url' => action([ProjectChecklistController::class, 'showTaskView'], [(int) ($t->id ?? 0)]),
                ];
            });
        } catch (\Throwable $e) {
            $project_lifecycle_tasks = collect();
        }

        $has_ticket_assigned_to_column = Schema::hasColumn('project_task_tickets', 'assigned_to');
        $project_tickets_query = ProjectTaskTicket::whereHas('task', function ($q) use ($id) {
            $q->where('project_checklist_id', $id);
        });
        $project_open_tickets = (clone $project_tickets_query)->whereIn('status', ['open', 'in_review'])->count();
        $project_closed_tickets = (clone $project_tickets_query)->where('status', 'closed')->count();
        $today = \Carbon\Carbon::today();
        $project_overdue_tasks = (clone ProjectTask::where('project_checklist_id', $id))
            ->where('status', 0)
            ->whereNotNull('end_date')
            ->whereDate('end_date', '<', $today)
            ->count();
        $project_overdue_tickets = (clone $project_tickets_query)
            ->whereIn('status', ['open', 'in_review'])
            ->whereHas('task', function ($q) use ($today) {
                $q->whereNotNull('end_date')
                    ->whereDate('end_date', '<', $today);
            })
            ->count();

        $current_user_id = (int) auth()->id();
        $team_user_ids = $project->users()
            ->where('users.id', '!=', $current_user_id)
            ->pluck('users.id')
            ->map(function ($uid) {
                return (int) $uid;
            })
            ->filter(function ($uid) {
                return $uid > 0;
            })
            ->values()
            ->all();

        $project_team_incomplete_tasks = 0;
        $project_team_open_tickets = 0;
        $project_overdue_tasks_list = collect();
        $project_team_incomplete_tasks_list = collect();
        $project_overdue_tickets_list = collect();
        $project_team_open_tickets_list = collect();
        if (! empty($team_user_ids)) {
            $project_team_incomplete_tasks = (clone ProjectTask::where('project_checklist_id', $id))
                ->where('status', 0)
                ->where(function ($q) use ($team_user_ids) {
                    $q->whereIn('user_id', $team_user_ids)
                        ->orWhereHas('users', function ($uq) use ($team_user_ids) {
                            $uq->whereIn('users.id', $team_user_ids);
                        });
                })
                ->distinct('project_tasks.id')
                ->count('project_tasks.id');

            $project_team_open_tickets = (clone $project_tickets_query)
                ->whereIn('status', ['open', 'in_review'])
                ->where(function ($q) use ($team_user_ids, $has_ticket_assigned_to_column) {
                    if ($has_ticket_assigned_to_column) {
                        $q->whereIn('assigned_to', $team_user_ids)
                            ->orWhereIn('created_by', $team_user_ids);
                    } else {
                        $q->whereIn('created_by', $team_user_ids);
                    }
                })
                ->count();

            $project_team_incomplete_tasks_list = (clone ProjectTask::where('project_checklist_id', $id))
                ->with(['assignedUser', 'users'])
                ->where('status', 0)
                ->where(function ($q) use ($team_user_ids) {
                    $q->whereIn('user_id', $team_user_ids)
                        ->orWhereHas('users', function ($uq) use ($team_user_ids) {
                            $uq->whereIn('users.id', $team_user_ids);
                        });
                })
                ->orderBy('end_date', 'asc')
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();

            $project_team_open_tickets_list = (clone $project_tickets_query)
                ->with(['task', 'assignedTo', 'createdBy'])
                ->whereIn('status', ['open', 'in_review'])
                ->where(function ($q) use ($team_user_ids, $has_ticket_assigned_to_column) {
                    if ($has_ticket_assigned_to_column) {
                        $q->whereIn('assigned_to', $team_user_ids)
                            ->orWhereIn('created_by', $team_user_ids);
                    } else {
                        $q->whereIn('created_by', $team_user_ids);
                    }
                })
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();
        }

        $project_overdue_tasks_list = (clone ProjectTask::where('project_checklist_id', $id))
            ->with(['assignedUser', 'users'])
            ->where('status', 0)
            ->whereNotNull('end_date')
            ->whereDate('end_date', '<', $today)
            ->orderBy('end_date', 'asc')
            ->limit(10)
            ->get();

        $project_overdue_tickets_list = (clone $project_tickets_query)
            ->with(['task', 'assignedTo', 'createdBy'])
            ->whereIn('status', ['open', 'in_review'])
            ->whereHas('task', function ($q) use ($today) {
                $q->whereNotNull('end_date')
                    ->whereDate('end_date', '<', $today);
            })
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $project_recent_tasks = ProjectTask::with(['assignedUser'])
            ->where('project_checklist_id', $id)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();
        $project_recent_tickets = (clone $project_tickets_query)
            ->with(['createdBy', 'assignedTo', 'task'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();
        $project_tag_cloud_words = ProjectTaskTag::where('business_id', $business_id)
            ->whereHas('tasks', function ($q) use ($id) {
                $q->where('project_tasks.project_checklist_id', $id);
            })
            ->withCount([
                'tasks as project_tasks_count' => function ($q) use ($id) {
                    $q->where('project_tasks.project_checklist_id', $id);
                },
            ])
            ->orderByDesc('project_tasks_count')
            ->orderBy('name')
            ->get(['id', 'name', 'color'])
            ->map(function ($tag_row) {
                return [
                    'id' => (int) ($tag_row->id ?? 0),
                    'text' => (string) ($tag_row->name ?? ''),
                    'weight' => (int) ($tag_row->project_tasks_count ?? 0),
                    'color' => (string) ($tag_row->color ?? '#3c8dbc'),
                ];
            })
            ->filter(function ($row) {
                return ! empty($row['text']) && (int) $row['weight'] > 0;
            })
            ->values()
            ->all();

        $project_all_tickets = (clone $project_tickets_query)
            ->with(['task', 'createdBy', 'assignedTo', 'tags'])
            ->orderBy('created_at', 'desc')
            ->get();

        $project_attachments = collect();
        if (! empty($project->project_file_path)) {
            $project_attachments->push([
                'source' => __('Project file'),
                'label' => $project->project_name,
                'name' => basename($project->project_file_path),
                'type' => 'project',
                'url' => route('project-checklists.download-file', $project->id),
                'icon' => 'fa-folder',
            ]);
        }
        foreach ($all_tasks as $t) {
            if (! empty($t->file_path)) {
                $project_attachments->push([
                    'source' => __('Task'),
                    'label' => $t->task_name,
                    'name' => basename($t->file_path),
                    'type' => 'task',
                    'url' => route('project-tasks.download-file', $t->id),
                    'icon' => 'fa-file-o',
                ]);
            }
        }
        if (Schema::hasTable('project_task_comments')) {
            $commentDocs = ProjectTaskComment::whereIn('project_task_id', $all_tasks->pluck('id'))
                ->whereNotNull('document_path')
                ->where('document_path', '!=', '')
                ->with('task')
                ->get();
            foreach ($commentDocs as $c) {
                $project_attachments->push([
                    'source' => __('Task comment'),
                    'label' => ($c->task->task_name ?? '') . ' — ' . \Illuminate\Support\Str::limit(strip_tags((string) $c->comment), 40),
                    'name' => $c->document_name ?: basename($c->document_path),
                    'type' => 'comment',
                    'url' => route('project-task-comments.download', $c->id),
                    'icon' => 'fa-paperclip',
                ]);
            }
        }
        foreach ($project_all_tickets as $tk) {
            if (! empty($tk->file_path)) {
                $project_attachments->push([
                    'source' => __('Ticket'),
                    'label' => (! empty($tk->task->task_name) ? $tk->task->task_name.' — ' : '').$tk->title,
                    'name' => $tk->file_name ?: basename($tk->file_path),
                    'type' => 'ticket',
                    'url' => route('project-tickets.download-file', $tk->id),
                    'icon' => 'fa-ticket',
                ]);
            }
        }

        $project_timeline = collect();
        $project_timeline->push([
            'at' => $project->created_at,
            'type' => 'project',
            'icon' => 'fa-folder-open',
            'title' => __('Project created'),
            'detail' => $project->project_name,
            'url' => null,
        ]);
        if ($project->updated_at && $project->created_at && $project->updated_at->gt($project->created_at->copy()->addSeconds(2))) {
            $project_timeline->push([
                'at' => $project->updated_at,
                'type' => 'project',
                'icon' => 'fa-edit',
                'title' => __('Project updated'),
                'detail' => '',
                'url' => null,
            ]);
        }
        foreach ($all_tasks as $t) {
            $taskViewUrl = action([ProjectChecklistController::class, 'showTaskView'], [$t->id]);
            $project_timeline->push([
                'at' => $t->created_at,
                'type' => 'task',
                'icon' => 'fa-plus-circle',
                'title' => __('Task created'),
                'detail' => $t->task_name,
                'url' => $taskViewUrl,
            ]);
            if ($t->updated_at && $t->created_at && $t->updated_at->gt($t->created_at->copy()->addSeconds(2))) {
                $project_timeline->push([
                    'at' => $t->updated_at,
                    'type' => 'task',
                    'icon' => 'fa-pencil',
                    'title' => __('Task updated'),
                    'detail' => $t->task_name,
                    'url' => $taskViewUrl,
                ]);
            }
        }
        foreach ($project_all_tickets as $tk) {
            $taskViewUrl = action([ProjectChecklistController::class, 'showTaskView'], [$tk->project_task_id]).'#ticket';
            $project_timeline->push([
                'at' => $tk->created_at,
                'type' => 'ticket',
                'icon' => 'fa-ticket',
                'title' => __('Ticket created'),
                'detail' => $tk->title,
                'url' => $taskViewUrl,
            ]);
            if ($tk->status === 'closed' && $tk->updated_at && $tk->created_at && $tk->updated_at->gt($tk->created_at->copy()->addSeconds(2))) {
                $project_timeline->push([
                    'at' => $tk->updated_at,
                    'type' => 'ticket',
                    'icon' => 'fa-check',
                    'title' => __('Ticket closed'),
                    'detail' => $tk->title,
                    'url' => $taskViewUrl,
                ]);
            }
        }
        if (Schema::hasTable('project_task_comments')) {
            $commentRows = ProjectTaskComment::whereIn('project_task_id', $all_tasks->pluck('id'))
                ->with(['user', 'task'])
                ->orderBy('created_at', 'asc')
                ->get();
            foreach ($commentRows as $c) {
                $url = $c->task ? action([ProjectChecklistController::class, 'showTaskView'], [$c->task->id]).'#comments' : null;
                $project_timeline->push([
                    'at' => $c->created_at,
                    'type' => 'comment',
                    'icon' => 'fa-comment',
                    'title' => __('Comment added'),
                    'detail' => ($c->task->task_name ?? '').' — '.\Illuminate\Support\Str::limit(strip_tags((string) $c->comment), 100),
                    'url' => $url,
                ]);
            }
        }
        $project_timeline = $project_timeline->sortByDesc(function ($row) {
            return $row['at'] ? $row['at']->timestamp : 0;
        })->values();

        $project_dashboard_hidden_widgets = [];
        if (Schema::hasColumn('users', 'project_view_dashboard_hidden_widgets')) {
            $raw_project_dashboard_hidden = auth()->user()->project_view_dashboard_hidden_widgets ?? null;
            if (! empty($raw_project_dashboard_hidden)) {
                $decoded_map = json_decode($raw_project_dashboard_hidden, true);
                if (is_array($decoded_map) && isset($decoded_map[(string) $id]) && is_array($decoded_map[(string) $id])) {
                    $project_dashboard_hidden_widgets = array_values(array_unique(array_filter($decoded_map[(string) $id], function ($item) {
                        return is_string($item) && $item !== '';
                    })));
                }
            }
        }
        
        // If AJAX request for stats only, return JSON
        if (request()->ajax() && request()->has('get_stats_only')) {
            return response()->json([
                'total_tasks' => $total_tasks,
                'complete_tasks' => $complete_tasks,
                'incomplete_tasks' => $incomplete_tasks
            ]);
        }

        // Get users for task assignment dropdown
        $business_id = request()->session()->get('user.business_id');
        
        // Get only active users assigned to this project
        $project_users_query = $project->users()
            ->active()
            ->notLeft()
            ->select('users.id', 'users.first_name', 'users.last_name', 'users.surname');
        
        // Filter subadmins by their permitted locations
        $currentUser = auth()->user();
        if ($currentUser->roleId == 14 && !$currentUser->can('access_all_locations')) {
            $permitted_locations = $currentUser->permitted_locations($business_id);
            if ($permitted_locations != 'all' && !empty($permitted_locations)) {
                $project_users_query->whereIn('users.location_id', $permitted_locations);
            }
        }

        $project_users = $project_users_query->get()
            ->mapWithKeys(function ($user) {
                $full_name = trim(($user->surname ?? '') . ' ' . ($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
                return [$user->id => $full_name];
            })
            ->filter(function ($name) {
                return !empty(trim($name));
            });
        
        // If no users assigned to project, show all active business users as fallback
        if ($project_users->isEmpty()) {
            $fallback_users_query = \App\User::where('business_id', $business_id)
                ->user()
                ->active()
                ->notLeft()
                ->select('id', 'first_name', 'last_name', 'surname');
            
            // Apply location filter to fallback as well
            if ($currentUser->roleId == 14 && !$currentUser->can('access_all_locations')) {
                $permitted_locations = $currentUser->permitted_locations($business_id);
                if ($permitted_locations != 'all' && !empty($permitted_locations)) {
                    $fallback_users_query->whereIn('location_id', $permitted_locations);
                }
            }

            $project_users = $fallback_users_query->get()
                ->mapWithKeys(function ($user) {
                    $full_name = trim(($user->surname ?? '') . ' ' . ($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
                    return [$user->id => $full_name];
                })
                ->filter(function ($name) {
                    return !empty(trim($name));
                });
        }
        
        $users = $project_users;
        
        // Get all business users for assigned users dropdown
        $all_business_users = \App\User::forDropdown($business_id, false, false, false, true);

        $task_tags = ProjectTaskTag::where('business_id', $business_id)->orderBy('name')->get(['id', 'name', 'color']);
        $task_tags_for_filter = $task_tags->pluck('name', 'id');
        $task_tag_options = $task_tags->pluck('name', 'name');
        $task_tag_colors = $task_tags->pluck('color', 'name');

        // 1. Inprogress Tasks List & Priority Counts
        $inprogress_tasks_list = ProjectTask::where('project_checklist_id', $id)
            ->with(['assignedUser', 'users'])
            ->where('status', 0)
            ->where(function($q) {
                if (Schema::hasColumn('project_tasks', 'review_status')) {
                    $q->where('review_status', 'inprogress');
                }
                if (Schema::hasColumn('project_tasks', 'task_status_text')) {
                    $q->orWhere('task_status_text', 'inprogress');
                }
            })
            ->orderBy('end_date', 'asc')
            ->limit(10)
            ->get();

        $inprogress_tasks_priorities = [
            'urgent' => 0,
            'high' => 0,
            'medium' => 0,
            'low' => 0
        ];
        $all_inprogress_tasks = ProjectTask::where('project_checklist_id', $id)
            ->where('status', 0)
            ->where(function($q) {
                if (Schema::hasColumn('project_tasks', 'review_status')) {
                    $q->where('review_status', 'inprogress');
                }
                if (Schema::hasColumn('project_tasks', 'task_status_text')) {
                    $q->orWhere('task_status_text', 'inprogress');
                }
            })
            ->get();
        foreach ($all_inprogress_tasks as $t) {
            $p = strtolower($t->priority ?? 'medium');
            if (isset($inprogress_tasks_priorities[$p])) {
                $inprogress_tasks_priorities[$p]++;
            }
        }

        // 2. Incomplete Tasks List & Priority Counts
        $incomplete_tasks_list = ProjectTask::where('project_checklist_id', $id)
            ->with(['assignedUser', 'users'])
            ->where('status', 0)
            ->orderBy('end_date', 'asc')
            ->limit(10)
            ->get();

        $incomplete_tasks_priorities = [
            'urgent' => 0,
            'high' => 0,
            'medium' => 0,
            'low' => 0
        ];
        $all_incomplete_tasks = ProjectTask::where('project_checklist_id', $id)
            ->where('status', 0)
            ->get();
        foreach ($all_incomplete_tasks as $t) {
            $p = strtolower($t->priority ?? 'medium');
            if (isset($incomplete_tasks_priorities[$p])) {
                $incomplete_tasks_priorities[$p]++;
            }
        }

        // 3. Open Tickets List & Status Counts
        $open_tickets_list = (clone $project_tickets_query)
            ->with(['task', 'createdBy', 'assignedTo'])
            ->whereIn('status', ['open', 'in_review'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $open_tickets_statuses = [
            'open' => 0,
            'in_review' => 0
        ];
        $all_open_tickets = (clone $project_tickets_query)
            ->whereIn('status', ['open', 'in_review'])
            ->get();
        foreach ($all_open_tickets as $t) {
            $s = strtolower($t->status ?? 'open');
            if (isset($open_tickets_statuses[$s])) {
                $open_tickets_statuses[$s]++;
            }
        }

        $meta_user_ids = collect($users)->keys()
            ->merge(collect($all_business_users)->keys())
            ->map(function ($id) { return (int) $id; })
            ->filter(function ($id) { return $id > 0; })
            ->unique()
            ->values()
            ->all();

        $metaPayload = $this->buildTaskUserMetaAndKras((int) $business_id, $meta_user_ids);
        $task_designations = $metaPayload['task_designations'];
        $task_user_meta = $metaPayload['task_user_meta'];
        $kras_by_designation = $metaPayload['kras_by_designation'];
        $selected_task_designation_id = $metaPayload['selected_task_designation_id'];
        $project_kras = $metaPayload['project_kras'];
        $project_kpis_by_kra = $metaPayload['project_kpis_by_kra'];

        $current_user_id = (int) auth()->id();
        $current_user = auth()->user();
        $user_role_id = $current_user->roleId ?? 0;
        $is_admin_for_status = $current_user && ($current_user->hasRole('Admin#'.$business_id) || $current_user->can('superadmin') || (int) $user_role_id === 14);
        $is_project_lead_for_status = $project && ((int) $project->project_lead_id === $current_user_id);
        $is_project_observer_for_status = $project && $project->isObserver($current_user_id);
        $can_manage_task_status = $is_admin_for_status || $is_project_lead_for_status || $is_project_observer_for_status;
        $task_workflow_statuses = $this->getTaskWorkflowStatusOptions();

        return view('project_checklist.show', compact('project', 'users', 'all_business_users', 'total_tasks', 'complete_tasks', 'incomplete_tasks', 'task_tags_for_filter', 'task_tag_options', 'task_tag_colors', 'project_open_tickets', 'project_closed_tickets', 'project_tasks_complete', 'project_tasks_incomplete', 'project_overdue_tasks', 'project_overdue_tickets', 'project_team_incomplete_tasks', 'project_team_open_tickets', 'project_overdue_tasks_list', 'project_overdue_tickets_list', 'project_team_incomplete_tasks_list', 'project_team_open_tickets_list', 'project_recent_tasks', 'project_recent_tickets', 'project_dashboard_hidden_widgets', 'project_tag_cloud_words', 'project_all_tickets', 'project_attachments', 'project_timeline', 'project_lifecycle_tasks', 'inprogress_tasks_list', 'incomplete_tasks_list', 'open_tickets_list', 'inprogress_tasks_priorities', 'incomplete_tasks_priorities', 'open_tickets_statuses', 'project_kras', 'project_kpis_by_kra', 'task_designations', 'task_user_meta', 'selected_task_designation_id', 'kras_by_designation', 'can_manage_task_status', 'task_workflow_statuses'));
    }

    /**
     * Build user department/designation metadata and KRA/KPI lookup maps for task forms.
     */
    private function buildTaskUserMetaAndKras(int $business_id, array $meta_user_ids): array
    {
        $task_designations = \App\Category::where('business_id', $business_id)
            ->where('category_type', 'hrm_designation')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();

        $hrm_departments = \App\Category::where('business_id', $business_id)
            ->where('category_type', 'hrm_department')
            ->get(['id', 'name']);

        $designations_by_dept = \App\Category::where('business_id', $business_id)
            ->where('category_type', 'hrm_designation')
            ->whereNotNull('department_id')
            ->get(['id', 'department_id'])
            ->groupBy('department_id')
            ->map(function ($rows) {
                return $rows->pluck('id')->map(function ($id) { return (int) $id; })->values()->all();
            })
            ->toArray();

        $task_user_meta = [];
        if (! empty($meta_user_ids)) {
            $meta_users = User::where('business_id', $business_id)
                ->whereIn('id', $meta_user_ids)
                ->with('department')
                ->get(['id', 'essentials_department_id', 'essentials_designation_id']);
            foreach ($meta_users as $mu) {
                $desigId = $mu->essentials_designation_id ? (int) $mu->essentials_designation_id : null;
                $deptId = $mu->essentials_department_id ? (int) $mu->essentials_department_id : null;
                $deptName = $mu->department ? (string) $mu->department->name : '';

                $effectiveDesigIds = [];
                if ($desigId) {
                    $effectiveDesigIds = [$desigId];
                } elseif ($deptId && ! empty($designations_by_dept[$deptId])) {
                    $effectiveDesigIds = $designations_by_dept[$deptId];
                } elseif ($deptName !== '') {
                    $needle = mb_strtolower(trim($deptName));
                    foreach ($hrm_departments as $hd) {
                        if (empty($designations_by_dept[$hd->id])) {
                            continue;
                        }
                        $hay = mb_strtolower(trim((string) $hd->name));
                        if ($hay === $needle || preg_match('/\b' . preg_quote($needle, '/') . '\b/i', $hay)) {
                            $effectiveDesigIds = array_merge($effectiveDesigIds, $designations_by_dept[$hd->id]);
                        }
                    }
                    $effectiveDesigIds = array_values(array_unique($effectiveDesigIds));
                }

                $task_user_meta[(int) $mu->id] = [
                    'designation_id' => $desigId,
                    'designation_ids' => $effectiveDesigIds,
                    'designation_name' => ($desigId && isset($task_designations[$desigId])) ? (string) $task_designations[$desigId] : '',
                    'department_id' => $deptId,
                    'department_name' => $deptName,
                ];
            }
        }

        $current_user = auth()->user();
        $selected_task_designation_id = ($current_user && ! empty($current_user->essentials_designation_id) && isset($task_designations[(int) $current_user->essentials_designation_id]))
            ? (int) $current_user->essentials_designation_id
            : null;

        $project_kras = [];
        $project_kpis_by_kra = [];
        $kras_by_designation = [];
        if (class_exists(\Modules\Essentials\Entities\EssentialsDesignationKra::class)) {
            $all_kra_rows = \Modules\Essentials\Entities\EssentialsDesignationKra::where('business_id', $business_id)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get();

            foreach ($all_kra_rows as $kr) {
                $dId = (int) $kr->designation_id;
                $kra_name = trim((string) $kr->kra_title);
                if ($kra_name === '') {
                    $kra_name = 'General KRA';
                }
                $kras_by_designation[$dId]['kras'][$kra_name] = $kra_name;
                $kras_by_designation[$dId]['kpis_by_kra'][$kra_name][] = [
                    'id' => $kr->id,
                    'label' => $kr->kpi_title.' (Max: '.number_format((float) $kr->weight, 2).' pts)',
                ];
            }

            if (! empty($selected_task_designation_id) && isset($kras_by_designation[$selected_task_designation_id])) {
                $project_kras = $kras_by_designation[$selected_task_designation_id]['kras'];
                $project_kpis_by_kra = $kras_by_designation[$selected_task_designation_id]['kpis_by_kra'];
            }
        }

        return compact('task_designations', 'task_user_meta', 'kras_by_designation', 'selected_task_designation_id', 'project_kras', 'project_kpis_by_kra');
    }

    /**
     * Provide dropdowns and metadata for the global sidebar Add Task modal.
     */
    public function getQuickCreateData(Request $request)
    {
        if (! auth()->user()->can('project_task.create')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = (int) $request->session()->get('user.business_id');
        $current_user = auth()->user();
        $current_user_id = (int) auth()->id();
        $user_role_id = (int) ($current_user->roleId ?? 0);
        $is_admin = $current_user->hasRole('Admin#'.$business_id) || $current_user->can('superadmin') || $user_role_id === 14;

        $projectsQuery = ProjectChecklist::where('business_id', $business_id)
            ->with([
                'observers:id',
                'users' => function ($uq) {
                    $uq->active()->notLeft()->select('users.id');
                },
            ])
            ->orderBy('project_name');
        $this->applyProjectVisibilityScope($projectsQuery, $business_id);

        $usersQuery = User::where('business_id', $business_id)
            ->user()
            ->active()
            ->notLeft()
            ->select(['id', 'surname', 'first_name', 'last_name'])
            ->orderBy('first_name');

        if ($user_role_id === 14 && ! $current_user->can('access_all_locations')) {
            $permitted_locations = $current_user->permitted_locations($business_id);
            if ($permitted_locations != 'all' && ! empty($permitted_locations)) {
                $usersQuery->whereIn('location_id', $permitted_locations);
            }
        }

        $usersList = $usersQuery->get()
            ->map(function ($u) {
                $name = trim(($u->surname ?? '').' '.($u->first_name ?? '').' '.($u->last_name ?? ''));
                return [
                    'id' => (int) $u->id,
                    'name' => $name,
                ];
            })
            ->filter(function ($u) {
                return $u['name'] !== '';
            })
            ->values();

        $allowedUserIdLookup = array_flip($usersList->pluck('id')->all());

        $projects = $projectsQuery->get(['id', 'project_name', 'project_lead_id'])
            ->map(function ($proj) use ($is_admin, $current_user_id, $allowedUserIdLookup) {
                $can_complete = $is_admin
                    || ((int) ($proj->project_lead_id ?? 0) === $current_user_id)
                    || $proj->observers->contains('id', $current_user_id);

                $projectUserIds = $proj->users
                    ->pluck('id')
                    ->map(function ($uid) {
                        return (int) $uid;
                    })
                    ->filter(function ($uid) use ($allowedUserIdLookup) {
                        return $uid > 0 && isset($allowedUserIdLookup[$uid]);
                    })
                    ->unique()
                    ->values()
                    ->all();

                return [
                    'id' => (int) $proj->id,
                    'name' => (string) $proj->project_name,
                    'can_complete' => $can_complete,
                    'user_ids' => $projectUserIds,
                ];
            })
            ->values();

        $metaPayload = $this->buildTaskUserMetaAndKras($business_id, $usersList->pluck('id')->all());
        $task_tags = ProjectTaskTag::where('business_id', $business_id)->orderBy('name')->get(['name', 'color']);

        return response()->json([
            'success' => true,
            'projects' => $projects,
            'users' => $usersList,
            'current_user_id' => $current_user_id,
            'is_admin' => $is_admin,
            'task_user_meta' => $metaPayload['task_user_meta'],
            'kras_by_designation' => $metaPayload['kras_by_designation'],
            'tags' => $task_tags->map(function ($tag) {
                return [
                    'name' => (string) $tag->name,
                    'color' => (string) ($tag->color ?: '#3c8dbc'),
                ];
            })->values(),
            'workflow_statuses' => $this->getTaskWorkflowStatusOptions(),
        ]);
    }

    /**
     * Canonical workflow status options shared across the Tasks table and task modals.
     */
    private function getTaskWorkflowStatusOptions(): array
    {
        return [
            'incomplete' => 'Incomplete',
            'inprogress' => 'Inprogress',
            'complete' => 'Complete',
            'in_review' => 'In review',
            'correction_needed' => 'Correction Needed',
            'to_be_tested' => 'To Be tested',
            'cancelled' => 'Canclled',
        ];
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        if (! auth()->user()->can('project_checklist.update')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        $project = ProjectChecklist::where('business_id', $business_id)->with(['users', 'observers'])->find($id);
        $project_tags = ProjectTaskTag::where('business_id', $business_id)
            ->orderBy('name')
            ->get(['id', 'name', 'color']);
        $project_tag_options = $project_tags->pluck('name', 'name');
        $project_tag_colors = $project_tags->pluck('color', 'name');

        // If request is AJAX, return modal partial, otherwise return full page
        if (request()->ajax()) {
            return view('project_checklist.edit', compact('project', 'project_tag_options', 'project_tag_colors'));
        }

        return view('project_checklist.edit_full', compact('project', 'project_tag_options', 'project_tag_colors'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        if (! auth()->user()->can('project_checklist.update')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax() || $request->wantsJson()) {
            try {
                $input = $request->only(['project_name', 'project_description', 'project_tags', 'start_date', 'end_date', 'due_date', 'project_lead_id', 'department_id', 'manual_status']);
                $business_id = $request->session()->get('user.business_id');

                $project = ProjectChecklist::where('business_id', $business_id)->findOrFail($id);
                $project->due_date = ! empty($input['due_date']) ? $input['due_date'] : null;
                $project->department_id = ! empty($input['department_id']) ? (int) $input['department_id'] : null;
                $project->project_name = $input['project_name'];
                $project->project_description = isset($input['project_description']) ? trim((string) $input['project_description']) : null;
                $tag_input = (array) $request->input('tag_names', []);
                if (empty($tag_input) && ! empty($input['project_tags'])) {
                    $tag_input = explode(',', (string) $input['project_tags']);
                }
                $normalized_tag_names = $this->sanitizeTagNames($tag_input);
                $project->project_tags = ! empty($normalized_tag_names) ? implode(', ', $normalized_tag_names) : null;
                
                // Format dates if provided
                $project->start_date = $this->normalizeProjectDate($input['start_date'] ?? null);
                $project->end_date = $this->normalizeProjectDate($input['end_date'] ?? null);
                if (Schema::hasColumn('project_checklists', 'manual_status')) {
                    $project->manual_status = $this->sanitizeManualProjectStatus($request->input('manual_status')) ?: 'Incomplete';
                    $project->completed_at = $project->manual_status === 'Completed' ? ($project->completed_at ?: now()) : null;
                }
                if (Schema::hasColumn('project_checklists', 'priority')) {
                    $project->priority = ProjectChecklist::sanitizePriority($request->input('priority', $project->priority ?? 'medium'));
                }
                
                $project->project_lead_id = $input['project_lead_id'] ?? null;
                if ($request->hasFile('project_file')) {
                    $file = $request->file('project_file');
                    $destination_path = public_path('uploads/project_files/' . (int) $business_id);
                    if (! file_exists($destination_path)) {
                        @mkdir($destination_path, 0777, true);
                    }
                    $safe_name = time() . '_' . mt_rand(1000, 9999) . '_' . preg_replace('/[^A-Za-z0-9_\.\-]/', '_', (string) $file->getClientOriginalName());
                    $file->move($destination_path, $safe_name);
                    $project->project_file_path = 'uploads/project_files/' . (int) $business_id . '/' . $safe_name;
                }
                $project->updated_by = $request->session()->get('user.id');
                $project->save();
                $project_tag_ids = $this->resolveOrCreateProjectTagIds((int) $business_id, $normalized_tag_names);
                if (method_exists($project, 'tags')) {
                    $project->tags()->sync($project_tag_ids);
                }

                // Ensure project lead is always included in assigned users.
                $assigned_users = array_filter((array) $request->input('assigned_users', []));
                if (! empty($project->project_lead_id)) {
                    $assigned_users[] = $project->project_lead_id;
                }
                $assigned_users = array_values(array_unique(array_map('intval', $assigned_users)));
                $project->users()->sync($assigned_users);
                $this->syncProjectObservers($project, $request);

                $output = ['success' => true,
                    'msg' => __('Project updated successfully'),
                    'manual_status' => $project->manual_status,
                    'status_data' => $project->fresh()->getProjectStatus(),
                ];
            } catch (\Exception $e) {
                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                $output = ['success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        } else {
            // For non-AJAX, redirect to show page
            try {
                $input = $request->only(['project_name', 'project_description', 'project_tags', 'start_date', 'end_date', 'due_date', 'project_lead_id', 'department_id', 'manual_status']);
                $business_id = $request->session()->get('user.business_id');

                $project = ProjectChecklist::where('business_id', $business_id)->findOrFail($id);
                $project->due_date = ! empty($input['due_date']) ? $input['due_date'] : null;
                $project->department_id = ! empty($input['department_id']) ? (int) $input['department_id'] : null;
                $project->project_name = $input['project_name'];
                $project->project_description = isset($input['project_description']) ? trim((string) $input['project_description']) : null;
                $tag_input = (array) $request->input('tag_names', []);
                if (empty($tag_input) && ! empty($input['project_tags'])) {
                    $tag_input = explode(',', (string) $input['project_tags']);
                }
                $normalized_tag_names = $this->sanitizeTagNames($tag_input);
                $project->project_tags = ! empty($normalized_tag_names) ? implode(', ', $normalized_tag_names) : null;
                
                // Format dates if provided
                $project->start_date = $this->normalizeProjectDate($input['start_date'] ?? null);
                $project->end_date = $this->normalizeProjectDate($input['end_date'] ?? null);
                if (Schema::hasColumn('project_checklists', 'manual_status')) {
                    $project->manual_status = $this->sanitizeManualProjectStatus($request->input('manual_status')) ?: 'Incomplete';
                    $project->completed_at = $project->manual_status === 'Completed' ? ($project->completed_at ?: now()) : null;
                }
                if (Schema::hasColumn('project_checklists', 'priority')) {
                    $project->priority = ProjectChecklist::sanitizePriority($request->input('priority', $project->priority ?? 'medium'));
                }
                
                $project->project_lead_id = $input['project_lead_id'] ?? null;
                if ($request->hasFile('project_file')) {
                    $file = $request->file('project_file');
                    $destination_path = public_path('uploads/project_files/' . (int) $business_id);
                    if (! file_exists($destination_path)) {
                        @mkdir($destination_path, 0777, true);
                    }
                    $safe_name = time() . '_' . mt_rand(1000, 9999) . '_' . preg_replace('/[^A-Za-z0-9_\.\-]/', '_', (string) $file->getClientOriginalName());
                    $file->move($destination_path, $safe_name);
                    $project->project_file_path = 'uploads/project_files/' . (int) $business_id . '/' . $safe_name;
                }
                $project->updated_by = $request->session()->get('user.id');
                $project->save();
                $project_tag_ids = $this->resolveOrCreateProjectTagIds((int) $business_id, $normalized_tag_names);
                if (method_exists($project, 'tags')) {
                    $project->tags()->sync($project_tag_ids);
                }

                $assigned_users = array_filter((array) $request->input('assigned_users', []));
                if (! empty($project->project_lead_id)) {
                    $assigned_users[] = $project->project_lead_id;
                }
                $assigned_users = array_values(array_unique(array_map('intval', $assigned_users)));
                $project->users()->sync($assigned_users);
                $this->syncProjectObservers($project, $request);

                return redirect()->action([\App\Http\Controllers\ProjectChecklistController::class, 'show'], $id)
                    ->with('status', __('Project updated successfully'));
            } catch (\Exception $e) {
                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                return redirect()->back()->with('error', __('messages.something_went_wrong'));
            }
        }
    }

    /**
     * Update project status manually from project list dropdown.
     *
     * @param \Illuminate\Http\Request $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateManualStatus(Request $request, $id)
    {
        if (! $request->ajax()) {
            abort(404);
        }
        if (! Schema::hasColumn('project_checklists', 'manual_status')) {
            return response()->json([
                'success' => false,
                'msg' => __('Please run latest migration for manual status support.'),
            ], 422);
        }

        $business_id = (int) $request->session()->get('user.business_id');
        $project = ProjectChecklist::where('business_id', $business_id)->findOrFail($id);

        if (! $this->canUserUpdateManualProjectStatus($project, auth()->user(), $business_id)) {
            return response()->json([
                'success' => false,
                'msg' => __('Unauthorized action.'),
            ], 403);
        }

        $manual_status = $this->sanitizeManualProjectStatus($request->input('manual_status', 'Incomplete')) ?: 'Incomplete';
        $project->manual_status = $manual_status;
        $project->updated_by = (int) $request->session()->get('user.id');
        $project->save();

        $status_data = $project->fresh()->getProjectStatus();

        return response()->json([
            'success' => true,
            'msg' => __('Project status updated successfully'),
            'status_data' => $status_data,
            'manual_status' => $project->manual_status,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        if (! auth()->user()->can('project_checklist.delete')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                $business_id = request()->user()->business_id;

                $project = ProjectChecklist::where('business_id', $business_id)->findOrFail($id);
                $project->delete();

                $output = ['success' => true,
                    'msg' => __('Project deleted successfully'),
                ];
            } catch (\Exception $e) {
                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                $output = ['success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }

    /**
     * Add a task to the project.
     */
    public function addTask(Request $request, $project_id)
    {
        $session_business_id = (int) $request->session()->get('user.business_id');
        $project = ProjectChecklist::where('business_id', $session_business_id)->findOrFail($project_id);
        if (! auth()->user()->can('project_task.create')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $input = $request->only(['task_name', 'status', 'remark', 'start_date', 'end_date', 'user_id', 'priority', 'task_category', 'task_template']);
            if (Schema::hasColumn('project_tasks', 'kra_kpi_id') && $request->filled('kra_kpi_id')) {
                $input['kra_kpi_id'] = (int) $request->input('kra_kpi_id');
            }
            
            // Handle file upload (store in public/uploads/task_files/{business_id})
            if ($request->hasFile('task_file')) {
                $stored_path = $this->storeTaskFile($request->file('task_file'), (int) $request->session()->get('user.business_id'));
                if (! empty($stored_path)) {
                    $input['file_path'] = $stored_path;
                }
            }

            $input['project_checklist_id'] = $project_id;
            $allowedPriority = ['urgent', 'high', 'medium', 'low'];
            $input['priority'] = in_array($request->input('priority'), $allowedPriority, true)
                ? $request->input('priority')
                : 'medium';

            $current_user_id = (int) auth()->id();
            $business_id = (int) ($project->business_id ?: $request->session()->get('user.business_id'));
            $is_admin = auth()->user()->hasRole('Admin#'.$business_id) || auth()->user()->can('superadmin') || (int) (auth()->user()->roleId ?? 0) === 14;
            $is_project_lead = ((int) ($project->project_lead_id ?? 0) === $current_user_id);
            $is_observer = $project->observers()->where('users.id', $current_user_id)->exists();
            $can_manage_task = $is_admin || $is_project_lead || $is_observer;

            $requested_workflow_status = trim((string) $request->input('workflow_status', ''));
            if ($requested_workflow_status === 'canclled') {
                $requested_workflow_status = 'cancelled';
            }
            if ($requested_workflow_status !== '') {
                $allowed_workflow_statuses = array_keys($this->getTaskWorkflowStatusOptions());
                if (! in_array($requested_workflow_status, $allowed_workflow_statuses, true)) {
                    return response()->json([
                        'success' => false,
                        'msg' => __('Invalid status selected.'),
                    ], 422);
                }
                if ($requested_workflow_status === 'complete' && ! $can_manage_task) {
                    return response()->json([
                        'success' => false,
                        'msg' => __('Only super admin, sub admin, or project head/owner can complete task.'),
                    ], 403);
                }
                $workflow_status = $requested_workflow_status;
            } else {
                // Backward compatibility for callers sending legacy boolean status.
                $legacy_complete = (bool) $request->input('status');
                $workflow_status = $legacy_complete ? ($can_manage_task ? 'complete' : 'in_review') : 'incomplete';
            }

            $input['status'] = $workflow_status === 'complete' ? 1 : 0;
            if (Schema::hasColumn('project_tasks', 'review_status')) {
                $input['review_status'] = in_array($workflow_status, ['incomplete', 'complete'], true) ? null : $workflow_status;
            }
            if (Schema::hasColumn('project_tasks', 'task_status_text')) {
                $input['task_status_text'] = $workflow_status;
            }
            $allowed_templates = ['Video editor', 'graphics designer', 'content writter', 'sharing'];
            $selected_template = trim((string) $request->input('task_template', ''));
            $input['task_template'] = in_array($selected_template, $allowed_templates, true) ? $selected_template : null;
            $input['task_template_fields'] = $this->resolveTaskTemplateFieldsJson($input['task_template'], $request);
            
            // Set primary user_id from user_ids if provided, else logged-in user
            if (empty($input['user_id'])) {
                $req_user_ids = array_values(array_filter((array) $request->input('user_ids', [])));
                $input['user_id'] = ! empty($req_user_ids) ? (int) $req_user_ids[0] : auth()->user()->id;
            }
            if (Schema::hasColumn('project_tasks', 'created_by')) {
                $input['created_by'] = (int) auth()->id();
            }
            
            // Format dates if provided
            $input['start_date'] = $this->normalizeTaskDateTime($input['start_date'] ?? null);
            $input['end_date'] = $this->normalizeTaskDateTime($input['end_date'] ?? null);
            if ((int) $input['status'] === 1 && empty($input['end_date'])) {
                $input['end_date'] = now();
            }
            if (Schema::hasColumn('project_tasks', 'due_date')) {
                $raw_due_date = trim((string) $request->input('due_date', ''));
                $input['due_date'] = $raw_due_date !== '' ? Carbon::parse($raw_due_date)->format('Y-m-d') : null;
            }

            $task = ProjectTask::create($input);
            $this->recordTaskStatusLog(
                (int) $task->id,
                null,
                ProjectTaskStatusTimingUtil::resolveWorkflowStatus($task),
                (int) auth()->id()
            );

            // Handle tags through centralized resolver (ensures unique colors for new tags).
            if ($request->has('tag_names')) {
                $business_id = (int) $request->session()->get('user.business_id');
                $tag_ids = $this->resolveOrCreateProjectTagIds($business_id, (array) $request->input('tag_names', []));
                $task->tags()->sync($tag_ids);
            }

            // Sync multiple users if provided, else sync the single user_id
            if ($request->has('user_ids')) {
                $task->users()->sync($request->input('user_ids'));
                if ($task->todo) {
                    $task->todo->users()->sync($request->input('user_ids'));
                }
            } elseif (!empty($input['user_id'])) {
                $task->users()->sync([$input['user_id']]);
            }

            // Sync KPI daily log & EOD if KRA/KPI selected
            if (! empty($task->kra_kpi_id) && class_exists(\Modules\Essentials\Entities\EssentialsDesignationKra::class)) {
                $biz_id = (int) $request->session()->get('user.business_id');
                $kra = \Modules\Essentials\Entities\EssentialsDesignationKra::where('business_id', $biz_id)->find($task->kra_kpi_id);
                if ($kra) {
                    $assigned_uids = $task->users()->pluck('users.id')->toArray();
                    if (empty($assigned_uids) && ! empty($task->user_id)) {
                        $assigned_uids = [(int) $task->user_id];
                    }
                    $auto_completion = $task->status ? 100.0 : 25.0;
                    $self_score = round(($auto_completion / 100) * (float) $kra->weight, 2);
                    $log_date = ! empty($task->start_date) ? Carbon::parse($task->start_date) : now();
                    $eodUtil = app(\Modules\Essentials\Utils\EodPerformanceUtil::class);
                    foreach ($assigned_uids as $uid) {
                        $user_desig = User::where('id', $uid)->value('essentials_designation_id');
                        \Modules\Essentials\Entities\EssentialsKpiDailyLog::updateOrCreate(
                            [
                                'business_id' => $biz_id,
                                'user_id' => $uid,
                                'todo_id' => $task->todo_id ?: null,
                                'kra_kpi_id' => $kra->id,
                                'log_date' => $log_date->toDateString(),
                            ],
                            [
                                'designation_id' => $user_desig,
                                'work_summary' => $task->task_name,
                                'metric_achieved' => ! empty($task->remark) ? mb_substr(trim((string) $task->remark), 0, 255) : null,
                                'completion_percent' => $auto_completion,
                                'self_score' => $self_score,
                                'status' => 'submitted',
                            ]
                        );
                        $eodUtil->recalculateUserEod($biz_id, (int) $uid, $log_date);
                    }
                }
            }
            if (! empty($task->project)) {
                if (Schema::hasColumn('project_checklists', 'manual_status')) {
                    $this->syncProjectStatusFromTasks($task->project);
                }
                $this->deferProjectUpdateEmail(
                    $task->project,
                    'task_update',
                    [
                        'project_name' => (string) ($task->project->project_name ?? ''),
                        'task_name' => (string) ($task->task_name ?? ''),
                        'event_type' => 'Task added',
                        'actor_name' => (string) (auth()->user()->user_full_name ?? auth()->user()->username ?? 'System'),
                        'event_time' => now()->format('Y-m-d H:i:s'),
                    ],
                    $task
                );
            }

            $output = ['success' => true,
                'msg' => __('Task added successfully'),
                'task_status_text' => $workflow_status,
                // After adding a task, stay on the project show page
                'redirect' => action([\App\Http\Controllers\ProjectChecklistController::class, 'show'], [$project_id]),
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        // If request is AJAX return JSON, otherwise redirect back to the project show page
        if (request()->ajax() || $request->wantsJson()) {
            return response()->json($output);
        } else {
            if ($output['success']) {
                return redirect()->action([\App\Http\Controllers\ProjectChecklistController::class, 'show'], [$project_id])
                    ->with('status', $output['msg']);
            }

            return redirect()->back()->with('error', $output['msg']);
        }
    }

    /**
     * Update a task.
     */
    public function updateTask(Request $request, $task_id)
    {
        $task = ProjectTask::with('project')->findOrFail($task_id);
        $session_business_id = (int) session('user.business_id', $task->project ? $task->project->business_id : auth()->user()->business_id);
        if (! \App\Utils\TaskScopeUtil::canUserAccessTask($task, auth()->user(), $session_business_id)) {
            abort(403, 'Unauthorized action.');
        }

        $isStatusOnlyRequest = ($request->has('workflow_status') || $request->has('status'))
            && ! $request->hasAny(['task_name', 'remark', 'description', 'priority', 'start_date', 'end_date', 'due_date', 'user_id', 'user_ids', 'tag_names', 'kra_kpi_id', 'task_template', 'task_file']);
        if ($isStatusOnlyRequest) {
            if (! auth()->user()->can('project_task.update') && ! auth()->user()->can('project_task.view')) {
                abort(403, 'Unauthorized action.');
            }
        } elseif (! auth()->user()->can('project_task.update')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $task = ProjectTask::with('project')->findOrFail($task_id);
            $project = $task->project;
            $current_user_id = auth()->user()->id;
            $business_id = $project->business_id;

            // Handle file upload (store in public/uploads/task_files/{business_id})
            if ($request->hasFile('task_file')) {
                // Delete old file if exists
                if (! empty($task->file_path)) {
                    $this->deleteTaskFileByPath($task->file_path);
                }

                $stored_path = $this->storeTaskFile($request->file('task_file'), (int) $business_id);
                if (! empty($stored_path)) {
                    $request->merge(['file_path' => $stored_path]);
                }
            }
            
            // Check if user is admin or project lead or observer
            $is_admin = auth()->user()->hasRole('Admin#'.$business_id) || auth()->user()->can('superadmin') || (int) (auth()->user()->roleId ?? 0) === 14;
            $is_project_lead = $project && $project->project_lead_id == $current_user_id;
            $is_observer = $project && $project->observers()->where('users.id', $current_user_id)->exists();
            $can_manage_task = $is_admin || $is_project_lead || $is_observer;
            $has_task_status_text_column = Schema::hasColumn('project_tasks', 'task_status_text');
            
            // Check if trying to change status without permission
            $is_status_toggle_request = $request->has('status');
            $new_status = $is_status_toggle_request ? ($request->input('status') ? 1 : 0) : (int) ($task->status ?? 0);
            $is_task_assignee = (int) ($task->user_id ?? 0) === (int) $current_user_id
                || $task->users()->where('users.id', (int) $current_user_id)->exists();
            $is_task_creator = Schema::hasColumn('project_tasks', 'created_by')
                && (int) ($task->created_by ?? 0) === (int) $current_user_id;
            $requested_workflow_status = trim((string) $request->input('workflow_status', ''));
            if ($requested_workflow_status === 'canclled') {
                $requested_workflow_status = 'cancelled';
            }
            $is_workflow_change = $requested_workflow_status !== '';
            if ((($is_status_toggle_request && $task->status != $new_status) || $is_workflow_change) && !$can_manage_task && !$is_task_assignee && !$is_task_creator) {
                return response()->json([
                    'success' => false,
                    'msg' => __('Only admin, project head/owner, or assignee can change task status.')
                ], 403);
            }
            
            // Build update data but do not overwrite task_name with empty string
            $input = [];
            if ($request->has('task_name') && $request->filled('task_name')) {
                $input['task_name'] = $request->input('task_name');
            }
            if ($request->has('file_path')) {
                $input['file_path'] = $request->input('file_path');
            }
            if ($is_workflow_change) {
                $allowed_workflow_statuses = array_keys($this->getTaskWorkflowStatusOptions());
                if (! in_array($requested_workflow_status, $allowed_workflow_statuses, true)) {
                    return response()->json([
                        'success' => false,
                        'msg' => __('Invalid status selected.'),
                    ], 422);
                }

                if (! $can_manage_task && $is_task_assignee && $requested_workflow_status === 'complete') {
                    return response()->json([
                        'success' => false,
                        'msg' => __('Assignee cannot mark task as Complete.'),
                    ], 403);
                }
                if ($requested_workflow_status === 'complete' && ! $can_manage_task) {
                    return response()->json([
                        'success' => false,
                        'msg' => __('Only super admin, sub admin, or project head/owner can complete task.'),
                    ], 403);
                }

                $input['status'] = $requested_workflow_status === 'complete' ? 1 : 0;
                if ($requested_workflow_status === 'incomplete' || $requested_workflow_status === 'complete') {
                    $input['review_status'] = null;
                } else {
                    $input['review_status'] = $requested_workflow_status;
                }
                if ($has_task_status_text_column) {
                    $input['task_status_text'] = $requested_workflow_status;
                }
            } elseif ($is_status_toggle_request) {
                // Backward compatibility for old checkbox callers.
                if ($new_status === 1) {
                    if ($can_manage_task) {
                        $input['status'] = 1;
                        $input['review_status'] = null;
                        if ($has_task_status_text_column) {
                            $input['task_status_text'] = 'complete';
                        }
                    } else {
                        $input['status'] = 0;
                        $input['review_status'] = 'in_review';
                        if ($has_task_status_text_column) {
                            $input['task_status_text'] = 'in_review';
                        }
                    }
                } else {
                    $input['status'] = 0;
                    $input['review_status'] = null;
                    if ($has_task_status_text_column) {
                        $input['task_status_text'] = 'incomplete';
                    }
                }
            }

            if (isset($input['status']) && (int) $input['status'] === 1 && ! $request->filled('end_date')) {
                $input['end_date'] = now();
            }
            // remark can be empty string intentionally
            if ($request->has('remark')) {
                $input['remark'] = $request->input('remark');
            }
            // Handle start_date and end_date
            if ($request->has('start_date') && $request->filled('start_date')) {
                $input['start_date'] = $this->normalizeTaskDateTime($request->input('start_date'));
            } elseif ($request->has('start_date')) {
                $input['start_date'] = null;
            }
            if ($request->has('end_date') && $request->filled('end_date')) {
                $input['end_date'] = $this->normalizeTaskDateTime($request->input('end_date'));
            } elseif ($request->has('end_date')) {
                $input['end_date'] = null;
            }
            if ($request->has('due_date') && Schema::hasColumn('project_tasks', 'due_date')) {
                $raw_due_date = trim((string) $request->input('due_date', ''));
                $input['due_date'] = $raw_due_date !== '' ? Carbon::parse($raw_due_date)->format('Y-m-d') : null;
            }
            // Handle user_id
            if ($request->has('user_id')) {
                $input['user_id'] = $request->input('user_id');
            } elseif ($request->has('user_ids')) {
                $req_user_ids = array_values(array_filter((array) $request->input('user_ids', [])));
                if (! empty($req_user_ids)) {
                    $input['user_id'] = (int) $req_user_ids[0];
                }
            }
            $allowedPriority = ['urgent', 'high', 'medium', 'low'];
            if ($request->has('task_category')) {
                $input['task_category'] = $request->input('task_category');
            }
            if ($request->has('priority')) {
                $input['priority'] = in_array($request->input('priority'), $allowedPriority, true)
                    ? $request->input('priority')
                    : 'medium';
            }
            if ($request->has('task_template')) {
                $allowed_templates = ['Video editor', 'graphics designer', 'content writter', 'sharing'];
                $selected_template = trim((string) $request->input('task_template', ''));
                $input['task_template'] = in_array($selected_template, $allowed_templates, true) ? $selected_template : null;

                $input['task_template_fields'] = $this->resolveTaskTemplateFieldsJson($input['task_template'], $request);
            }

            $from_workflow_status = ProjectTaskStatusTimingUtil::resolveWorkflowStatus($task);
            $to_workflow_status = $from_workflow_status;

            if ($is_workflow_change) {
                $to_workflow_status = $requested_workflow_status;
            } elseif ($is_status_toggle_request) {
                if ($new_status === 1) {
                    $to_workflow_status = $can_manage_task ? 'complete' : 'in_review';
                } else {
                    $to_workflow_status = 'incomplete';
                }
            }

            $this->recordTaskStatusLog(
                (int) $task->id,
                $from_workflow_status,
                $to_workflow_status,
                (int) auth()->id()
            );

            $task->update($input);
            $task->refresh();

            // Handle tags through centralized resolver (ensures unique colors for new tags).
            if ($request->has('tag_names') || $request->boolean('tag_names_present')) {
                $business_id = (int) $request->session()->get('user.business_id');
                $tag_ids = $this->resolveOrCreateProjectTagIds($business_id, (array) $request->input('tag_names', []));
                $task->tags()->sync($tag_ids);
            }

            // Sync multiple users if provided
            if ($request->has('user_ids')) {
                $syncUserIds = array_values(array_filter((array) $request->input('user_ids', [])));
                $task->users()->sync($syncUserIds);
                if ($task->todo) {
                    $task->todo->users()->sync($syncUserIds);
                }
            } elseif ($request->has('user_id') && !empty($request->input('user_id'))) {
                $task->users()->sync([$request->input('user_id')]);
                if ($task->todo) {
                    $task->todo->users()->sync([$request->input('user_id')]);
                }
            }

            if ($project && Schema::hasColumn('project_checklists', 'manual_status')) {
                $this->syncProjectStatusFromTasks($project);
            }

            $respStatusText = $has_task_status_text_column
                ? ($task->task_status_text ?: ((int) $task->status === 1 ? 'complete' : (($task->review_status ?? '') ?: 'incomplete')))
                : ((int) $task->status === 1 ? 'complete' : (($task->review_status ?? '') ?: 'incomplete'));
            $respStatusMap = [
                'complete' => ['text' => 'Complete', 'bg' => '#28a745'],
                'in_review' => ['text' => 'In Review', 'bg' => '#f39c12'],
                'inprogress' => ['text' => 'Inprogress', 'bg' => '#00a65a'],
                'correction_needed' => ['text' => 'Correction Needed', 'bg' => '#dd4b39'],
                'to_be_tested' => ['text' => 'To Be tested', 'bg' => '#605ca8'],
                'cancelled' => ['text' => 'Canclled', 'bg' => '#777'],
                'incomplete' => ['text' => 'Incomplete', 'bg' => '#dc3545'],
            ];
            $respMeta = $respStatusMap[$respStatusText] ?? $respStatusMap['incomplete'];

            $output = ['success' => true,
                'msg' => __('Task updated successfully'),
                'task_status' => $task->status,
                'task_review_status' => $task->review_status,
                'task_status_text' => $respStatusText,
                'task_update_text' => $respMeta['text'],
                'task_update_bg' => $respMeta['bg'],
                // Keep user on project show page after task update
                'redirect' => action([\App\Http\Controllers\ProjectChecklistController::class, 'show'], [$task->project_checklist_id]),
            ];
            if (! $can_manage_task && (($is_workflow_change && $requested_workflow_status === 'in_review') || (! $is_workflow_change && $new_status === 1))) {
                $output['msg'] = __('Marked as In Review. Project head/owner approval is required for final completion.');
            }
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

            if (request()->ajax() || $request->wantsJson()) {
                return response()->json($output);
            } else {
                if ($output['success']) {
                    return redirect()->action([\App\Http\Controllers\ProjectChecklistController::class, 'show'], [$task->project_checklist_id])
                        ->with('status', $output['msg']);
                }

                return redirect()->back()->with('error', $output['msg']);
            }
    }

    /**
     * Delete a task.
     */
    public function deleteTask($task_id)
    {
        if (! auth()->user()->can('project_task.delete')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $task = ProjectTask::with('project')->findOrFail($task_id);
            $session_business_id = (int) session('user.business_id', $task->project ? $task->project->business_id : auth()->user()->business_id);
            if (! \App\Utils\TaskScopeUtil::canUserAccessTask($task, auth()->user(), $session_business_id)) {
                abort(403, 'Unauthorized action.');
            }
            $project = $task->project;
            $task->delete();

            if ($project && Schema::hasColumn('project_checklists', 'manual_status')) {
                $this->syncProjectStatusFromTasks($project);
            }

            $output = ['success' => true,
                'msg' => __('Task deleted successfully'),
                // Keep user on project show page after deleting task
                'redirect' => action([\App\Http\Controllers\ProjectChecklistController::class, 'show'], [$task->project_checklist_id]),
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json($output);
        } else {
            if ($output['success']) {
                return redirect()->action([\App\Http\Controllers\ProjectChecklistController::class, 'show'], [$task->project_checklist_id])
                    ->with('status', $output['msg']);
            }

            return redirect()->back()->with('error', $output['msg']);
        }
    }

    /**
     * Display a listing of all tasks across projects.
     *
     * @return \Illuminate\Http\Response
     */
    /**
     * Build scoped and filtered ProjectTask query shared by All Tasks table and Excel export.
     */
    private function buildAllTasksQuery(Request $request, User $user, int $business_id)
    {
        $has_review_status_column = Schema::hasColumn('project_tasks', 'review_status');
        $has_task_status_text_column = Schema::hasColumn('project_tasks', 'task_status_text');
        $has_due_date_column = Schema::hasColumn('project_tasks', 'due_date');
        $has_created_by_column = Schema::hasColumn('project_tasks', 'created_by');

        $task_select_columns = [
            'project_tasks.id',
            'project_tasks.project_checklist_id',
            'project_tasks.task_name',
            'project_tasks.status',
            'project_tasks.priority',
            'project_tasks.task_template',
            'project_tasks.task_template_fields',
            'project_tasks.remark',
            'project_tasks.start_date',
            'project_tasks.end_date',
            'project_tasks.user_id',
            'project_tasks.created_at',
            'project_tasks.updated_at',
            'project_tasks.file_path',
        ];
        if ($has_review_status_column) {
            $task_select_columns[] = 'project_tasks.review_status';
        }
        if ($has_task_status_text_column) {
            $task_select_columns[] = 'project_tasks.task_status_text';
        }
        if ($has_due_date_column) {
            $task_select_columns[] = 'project_tasks.due_date';
        }
        if ($has_created_by_column) {
            $task_select_columns[] = 'project_tasks.created_by';
        }

        $relations = [
            'project',
            'project.users',
            'project.observers',
            'assignedUser',
            'assignedUser.department',
            'users',
            'users.department',
            'tags',
        ];
        if ($has_created_by_column) {
            $relations[] = 'createdBy';
        }

        $tasksQuery = ProjectTask::with($relations)
            ->whereHas('project', function ($q) use ($business_id) {
                $q->where('business_id', $business_id)->whereNull('deleted_at');
            })
            ->select($task_select_columns)
            ->orderBy('project_tasks.created_at', 'desc')
            ->orderBy('project_tasks.id', 'desc');

        \App\Utils\TaskScopeUtil::applyTaskScope($tasksQuery, $user, $business_id, 'project_tasks');

        $current_user_id = (int) $user->id;
        $status_filter = trim((string) ($request->input('status_filter') ?: $request->input('status', '')));
        $project_filter_id = (int) $request->input('project_id', 0);
        $project_filter_name = trim((string) $request->input('project_name', ''));
        $priority_filter = trim((string) $request->input('priority_filter', ''));
        $tag_id = (int) $request->input('tag_id', 0);
        $user_filter_id = (int) ($request->input('user_filter') ?: $request->input('user_id', 0));
        $assign_to_name = trim((string) $request->input('assign_to', ''));
        $department_filter_id = (int) $request->input('department_id', 0);
        $overdue_only = (int) $request->input('overdue', 0) === 1;
        $team_only = (int) $request->input('team_only', 0) === 1;

        if ($project_filter_id > 0) {
            $tasksQuery->where('project_tasks.project_checklist_id', $project_filter_id);
        } elseif ($project_filter_name !== '') {
            $tasksQuery->whereHas('project', function ($q) use ($project_filter_name) {
                $q->where('project_name', $project_filter_name);
            });
        }

        if ($status_filter !== '') {
            $normStatus = strtolower($status_filter);
            if (in_array($normStatus, ['completed', 'complete'], true)) {
                $tasksQuery->where('project_tasks.status', 1);
            } elseif (in_array($normStatus, ['incompleted', 'incomplete', 'pending'], true)) {
                $tasksQuery->where(function ($q) use ($has_review_status_column, $normStatus) {
                    $q->where('project_tasks.status', 0)->orWhereNull('project_tasks.status');
                    if ($normStatus === 'incomplete' && $has_review_status_column) {
                        $q->where(function ($rq) {
                            $rq->whereNull('project_tasks.review_status')
                                ->orWhere('project_tasks.review_status', '');
                        });
                    }
                });
            } elseif ($normStatus === 'in_progress') {
                $tasksQuery->where('project_tasks.status', 0)
                    ->whereNotNull('project_tasks.start_date')
                    ->whereDate('project_tasks.start_date', '<=', now()->toDateString());
            } elseif (in_array($normStatus, ['inprogress', 'in_review', 'correction_needed', 'to_be_tested', 'cancelled'], true) && $has_review_status_column) {
                $tasksQuery->where('project_tasks.status', 0)
                    ->where('project_tasks.review_status', $normStatus);
            }
        }

        if ($priority_filter !== '') {
            $tasksQuery->where('project_tasks.priority', $priority_filter);
        }

        if ($tag_id > 0) {
            $tasksQuery->whereHas('tags', function ($q) use ($tag_id) {
                $q->where('project_task_tags.id', $tag_id);
            });
        }

        if ($user_filter_id > 0) {
            $tasksQuery->where(function ($q) use ($user_filter_id) {
                $q->where('project_tasks.user_id', $user_filter_id)
                    ->orWhereHas('users', function ($uq) use ($user_filter_id) {
                        $uq->where('users.id', $user_filter_id);
                    });
            });
        } elseif ($assign_to_name !== '') {
            $tasksQuery->where(function ($q) use ($assign_to_name) {
                $likeName = '%' . $assign_to_name . '%';
                $q->whereHas('assignedUser', function ($aq) use ($likeName) {
                    $aq->whereRaw("CONCAT_WS(' ', NULLIF(surname, ''), NULLIF(first_name, ''), NULLIF(last_name, '')) LIKE ?", [$likeName]);
                })->orWhereHas('users', function ($uq) use ($likeName) {
                    $uq->whereRaw("CONCAT_WS(' ', NULLIF(surname, ''), NULLIF(first_name, ''), NULLIF(last_name, '')) LIKE ?", [$likeName]);
                });
            });
        }

        if ($department_filter_id > 0) {
            $tasksQuery->where(function ($q) use ($department_filter_id) {
                $q->whereHas('assignedUser', function ($aq) use ($department_filter_id) {
                    $aq->where('users.essentials_department_id', $department_filter_id);
                })->orWhereHas('users', function ($uq) use ($department_filter_id) {
                    $uq->where('users.essentials_department_id', $department_filter_id);
                })->orWhereHas('project', function ($pq) use ($department_filter_id) {
                    $pq->where('project_checklists.department_id', $department_filter_id);
                });
            });
        }

        if ($overdue_only) {
            $tasksQuery->where('project_tasks.status', 0)
                ->whereNotNull('project_tasks.end_date')
                ->whereDate('project_tasks.end_date', '<', now()->toDateString());
        }

        if ($team_only && $project_filter_id > 0) {
            $team_user_ids = [];
            $team_project = ProjectChecklist::where('business_id', $business_id)
                ->where('id', $project_filter_id)
                ->first();
            if (! empty($team_project)) {
                $team_user_ids = $team_project->users()
                    ->where('users.id', '!=', $current_user_id)
                    ->pluck('users.id')
                    ->map(function ($uid) {
                        return (int) $uid;
                    })
                    ->filter(function ($uid) {
                        return $uid > 0;
                    })
                    ->values()
                    ->all();
            }
            if (! empty($team_user_ids)) {
                $tasksQuery->where(function ($q) use ($team_user_ids) {
                    $q->whereIn('project_tasks.user_id', $team_user_ids)
                        ->orWhereHas('users', function ($uq) use ($team_user_ids) {
                            $uq->whereIn('users.id', $team_user_ids);
                        });
                });
            } else {
                $tasksQuery->whereRaw('1 = 0');
            }
        }

        $month_filter = trim((string) $request->input('month', ''));
        if ($month_filter !== '') {
            try {
                $month_start = Carbon::parse('01 ' . $month_filter)->startOfMonth();
                $month_end = (clone $month_start)->endOfMonth();
                $tasksQuery->whereBetween('project_tasks.created_at', [$month_start, $month_end]);
            } catch (\Throwable $e) {
                // Ignore invalid month value
            }
        }

        $search_value = trim((string) ($request->input('search.value') ?? $request->input('search_value', '')));
        if ($search_value !== '') {
            $tasksQuery->where(function ($q) use ($search_value) {
                $q->where('project_tasks.task_name', 'like', '%' . $search_value . '%')
                    ->orWhere('project_tasks.remark', 'like', '%' . $search_value . '%')
                    ->orWhereHas('project', function ($pq) use ($search_value) {
                        $pq->where('project_name', 'like', '%' . $search_value . '%');
                    });
                if (preg_match('/^(?:AT)?0*(\d+)$/i', $search_value, $m)) {
                    $q->orWhere('project_tasks.id', (int) $m[1]);
                }
            });
        }

        return $tasksQuery;
    }

    /**
     * Display a listing of tasks across projects strictly scoped by role permissions.
     *
     * @return \Illuminate\Http\Response|\Illuminate\Http\JsonResponse
     */
    public function tasksIndex(Request $request)
    {
        if (! auth()->user()->can('project_task.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = (int) $request->session()->get('user.business_id');
        $currentUser = auth()->user();
        $current_user_id = (int) $currentUser->id;
        $is_admin = \App\Utils\TaskScopeUtil::isAdminTaskUser($currentUser, $business_id);
        $can_edit_tasks = $currentUser->can('project_task.update');
        $can_delete_tasks = $currentUser->can('project_task.delete');
        $can_view_projects = $currentUser->can('project_checklist.view');
        $can_export = \App\Utils\TaskScopeUtil::canExportTasks($currentUser, $business_id);
        $taskScopeMode = \App\Utils\TaskScopeUtil::getTaskScopeMode($currentUser, $business_id);

        if ($request->ajax() || $request->has('draw')) {
            $has_due_date_column = Schema::hasColumn('project_tasks', 'due_date');
            $tasksQuery = $this->buildAllTasksQuery($request, $currentUser, $business_id);
            $all_options = $this->getTaskWorkflowStatusOptions();

            return Datatables::of($tasksQuery)
                ->addColumn('sr_no', function ($row) use ($currentUser) {
                    $code = e($row->task_code);
                    if ($currentUser->can('project_task.view')) {
                        $url = action([\App\Http\Controllers\ProjectChecklistController::class, 'showTaskView'], [$row->id]);
                        return '<a href="' . e($url) . '" class="label label-primary" style="display:inline-block;text-decoration:none;">' . $code . '</a>';
                    }
                    return '<span class="label label-primary">' . $code . '</span>';
                })
                ->addColumn('project_name', function ($row) use ($can_view_projects) {
                    if (! $row->project) {
                        return '-';
                    }
                    $name = e($row->project->project_name);
                    if ($can_view_projects) {
                        $url = action([\App\Http\Controllers\ProjectChecklistController::class, 'show'], [$row->project->id]);
                        return '<a href="' . e($url) . '">' . $name . '</a>';
                    }
                    return $name;
                })
                ->addColumn('task_name', function ($row) {
                    $html = e($row->task_name);
                    if ($row->tags->count() > 0) {
                        $html .= '<br>';
                        foreach ($row->tags as $tag) {
                            $color = ! empty($tag->color) ? $tag->color : '#3c8dbc';
                            $html .= '<span class="label" style="background-color:' . e($color) . ' !important;color:#fff !important;margin-right:2px;padding:2px 6px;border-radius:3px;display:inline-block;margin-top:2px;">' . e($tag->name) . '</span>';
                        }
                    }
                    if ($row->relationLoaded('createdBy') && $row->createdBy) {
                        $creatorName = $row->createdBy->user_full_name
                            ?? trim(($row->createdBy->surname ?? '') . ' ' . ($row->createdBy->first_name ?? '') . ' ' . ($row->createdBy->last_name ?? ''));
                        if ($creatorName !== '') {
                            $html .= '<div class="text-muted" style="font-size:11px;margin-top:2px;">Created by: ' . e($creatorName) . '</div>';
                        }
                    }
                    return $html;
                })
                ->editColumn('status', function ($row) use ($is_admin, $current_user_id, $can_edit_tasks, $all_options) {
                    $project = $row->project;
                    $is_project_lead = $project && (int) ($project->project_lead_id ?? 0) === $current_user_id;
                    $is_project_observer = $project && $project->observers->contains('id', $current_user_id);
                    $can_manage_status = $is_admin || $is_project_lead || $is_project_observer;
                    $is_task_assignee = (int) ($row->user_id ?? 0) === $current_user_id
                        || ($row->users && $row->users->contains('id', $current_user_id));
                    $is_task_creator = Schema::hasColumn('project_tasks', 'created_by')
                        && (int) ($row->created_by ?? 0) === $current_user_id;

                    $workflow_status = \App\Utils\ProjectTaskStatusTimingUtil::resolveWorkflowStatus($row);
                    $is_complete = $workflow_status === 'complete';
                    $can_assignee_change = ($is_task_assignee || $is_task_creator) && ! $is_complete;
                    $can_change = $can_edit_tasks && ($can_manage_status || $can_assignee_change);
                    $disabled = ! $can_change ? 'disabled' : '';
                    $title = ! $can_edit_tasks
                        ? 'title="' . e(__('Edit task permission required to change status.')) . '"'
                        : (! ($can_manage_status || $can_assignee_change) ? 'title="' . e(__('Only admin, project lead/observer, or assignee can change task status.')) . '"' : '');

                    $allowed_options = $can_manage_status
                        ? array_keys($all_options)
                        : ($can_assignee_change ? array_values(array_diff(array_keys($all_options), ['complete'])) : [$workflow_status]);

                    $options_html = '';
                    foreach ($all_options as $value => $label) {
                        if (! in_array($value, $allowed_options, true) && $value !== $workflow_status) {
                            continue;
                        }
                        $selected = $workflow_status === $value ? 'selected' : '';
                        $options_html .= '<option value="' . e($value) . '" ' . $selected . '>' . e($label) . '</option>';
                    }

                    $badges = '';
                    $today = \Carbon\Carbon::today();
                    if ($workflow_status !== 'complete' && ! empty($row->end_date)) {
                        try {
                            if (\Carbon\Carbon::parse($row->end_date)->lt($today)) {
                                $badges .= '<span class="label" style="background:#d9534f;color:#fff;margin-top:4px;display:inline-block;">Delayed</span> ';
                            }
                        } catch (\Throwable $e) {
                        }
                    }
                    if ($workflow_status !== 'complete' && ! empty($row->updated_at)) {
                        try {
                            if (\Carbon\Carbon::parse($row->updated_at)->lt(\Carbon\Carbon::now()->subDays(7))) {
                                $badges .= '<span class="label" style="background:#d9534f;color:#fff;margin-top:4px;display:inline-block;">On Hold</span>';
                            }
                        } catch (\Throwable $e) {
                        }
                    }

                    return '<select class="form-control task-workflow-status" data-task-id="' . $row->id . '" ' . $disabled . ' ' . $title . ' style="min-width:145px;">' . $options_html . '</select>'
                        . (! empty($badges) ? '<div style="margin-top:4px;">' . $badges . '</div>' : '');
                })
                ->addColumn('priority', function ($row) {
                    $labels = [
                        'urgent' => __('Urgent'),
                        'high' => __('High'),
                        'medium' => __('Medium'),
                        'low' => __('Low'),
                    ];
                    $p = $row->priority ?: 'medium';
                    $label = $labels[$p] ?? ucfirst((string) $p);
                    $class = 'label-default';
                    if ($p === 'urgent') {
                        $class = 'label-danger';
                    } elseif ($p === 'high') {
                        $class = 'label-warning';
                    } elseif ($p === 'medium') {
                        $class = 'label-info';
                    } elseif ($p === 'low') {
                        $class = 'label-success';
                    }

                    return '<span class="label ' . $class . '">' . e($label) . '</span>';
                })
                ->addColumn('start_date', function ($row) {
                    return $row->start_date ? display_format_datetime($row->start_date) : '-';
                })
                ->addColumn('end_date', function ($row) {
                    return $row->end_date ? display_format_datetime($row->end_date) : '-';
                })
                ->addColumn('due_date', function ($row) use ($has_due_date_column) {
                    return ($has_due_date_column && ! empty($row->due_date)) ? display_format_date($row->due_date) : '-';
                })
                ->addColumn('user_name', function ($row) {
                    if ($row->users && $row->users->count() > 0) {
                        return $row->users->map(function ($u) {
                            return $u->user_full_name ?? trim(($u->surname ?? '') . ' ' . ($u->first_name ?? '') . ' ' . ($u->last_name ?? ''));
                        })->filter()->join(', ') ?: '-';
                    }
                    if ($row->assignedUser) {
                        $u = $row->assignedUser;
                        return $u->user_full_name ?? trim(($u->surname ?? '') . ' ' . ($u->first_name ?? '') . ' ' . ($u->last_name ?? ''));
                    }
                    return '-';
                })
                ->addColumn('department', function ($row) {
                    if ($row->users && $row->users->isNotEmpty()) {
                        $deptNames = $row->users
                            ->map(function ($u) {
                                return $u->department ? $u->department->name : null;
                            })
                            ->filter()
                            ->unique()
                            ->values();
                        if ($deptNames->isNotEmpty()) {
                            return $deptNames->join(', ');
                        }
                    }
                    if ($row->assignedUser && $row->assignedUser->department) {
                        return $row->assignedUser->department->name ?? '-';
                    }
                    return '-';
                })
                ->addColumn('task_update', function ($row) {
                    $workflow_status = \App\Utils\ProjectTaskStatusTimingUtil::resolveWorkflowStatus($row);
                    $status_map = [
                        'complete' => ['text' => 'Complete', 'color' => '#28a745'],
                        'in_review' => ['text' => 'In Review', 'color' => '#f39c12'],
                        'inprogress' => ['text' => 'Inprogress', 'color' => '#00a65a'],
                        'correction_needed' => ['text' => 'Correction Needed', 'color' => '#dd4b39'],
                        'to_be_tested' => ['text' => 'To Be tested', 'color' => '#605ca8'],
                        'cancelled' => ['text' => 'Canclled', 'color' => '#777'],
                        'incomplete' => ['text' => 'Incomplete', 'color' => '#dc3545'],
                    ];
                    $meta = $status_map[$workflow_status] ?? $status_map['incomplete'];

                    return '<div class="task-status-bar" style="background-color:' . $meta['color'] . ';color:#fff;padding:6px 10px;text-align:center;border-radius:4px;font-weight:bold;min-width:110px;">'
                        . $meta['text'] . '</div>';
                })
                ->editColumn('remark', function ($row) use ($can_edit_tasks) {
                    $readonlyAttr = $can_edit_tasks ? '' : ' readonly';
                    return '<textarea class="form-control task-remark" data-task-id="' . $row->id . '" rows="2" style="min-width:180px;"' . $readonlyAttr . '>' . htmlspecialchars(strip_tags((string) $row->remark), ENT_QUOTES, 'UTF-8') . '</textarea>';
                })
                ->addColumn('timeline', function ($row) {
                    $comment_count = 0;
                    try {
                        if (Schema::hasTable('project_task_comments')) {
                            $comment_count = \App\ProjectTaskComment::where('project_task_id', $row->id)->count();
                        }
                    } catch (\Throwable $e) {
                    }
                    return '<button type="button" class="btn btn-xs btn-success view-timeline-btn" data-task-id="' . $row->id . '" data-task-name="' . e($row->task_name) . '">'
                        . '<i class="fa fa-clock-o"></i> ' . __('View') . ' (' . $comment_count . ')</button>';
                })
                ->addColumn('file', function ($row) {
                    if ($row->file_path) {
                        $url = route('project-tasks.download-file', ['task_id' => $row->id]);
                        return '<a href="' . e($url) . '" target="_blank" class="btn btn-xs btn-primary">'
                            . '<i class="fa fa-download"></i> ' . __('Download') . '</a>';
                    }
                    return '-';
                })
                ->addColumn('status_timing', function ($row) {
                    return '<button type="button" class="btn btn-xs btn-warning view-task-status-timing-btn" data-task-id="' . $row->id . '" data-task-name="' . e($row->task_name) . '">'
                        . '<i class="fa fa-clock-o"></i> ' . __('View') . '</button>';
                })
                ->addColumn('action', function ($row) use ($currentUser, $can_edit_tasks, $can_delete_tasks, $can_view_projects, $has_due_date_column) {
                    $buttons = '';
                    if ($currentUser->can('project_task.view')) {
                        $viewUrl = action([\App\Http\Controllers\ProjectChecklistController::class, 'showTaskView'], [$row->id]);
                        $buttons .= '<a href="' . e($viewUrl) . '" class="btn btn-xs btn-default" title="' . e(__('Task view')) . '">'
                            . '<i class="fa fa-eye"></i> ' . __('View') . '</a> ';
                    }
                    if ($can_view_projects && $row->project) {
                        $projUrl = action([\App\Http\Controllers\ProjectChecklistController::class, 'show'], [$row->project->id]);
                        $buttons .= '<a href="' . e($projUrl) . '" class="btn btn-xs btn-default" title="' . e(__('View Project')) . '">'
                            . '<i class="fa fa-folder-open"></i></a> ';
                    }
                    if ($currentUser->can('project_task.view') || $can_edit_tasks) {
                        $buttons .= '<button type="button" class="btn btn-xs btn-info add-comment-btn" data-task-id="' . $row->id . '" data-task-name="' . e($row->task_name) . '">'
                            . '<i class="fa fa-comment"></i> ' . __('Comment') . '</button> ';
                    }
                    if ($can_edit_tasks) {
                        $workflow_status = \App\Utils\ProjectTaskStatusTimingUtil::resolveWorkflowStatus($row);
                        $buttons .= '<button type="button" class="btn btn-xs btn-primary edit-task-btn" '
                            . 'data-task-id="' . $row->id . '" '
                            . 'data-task-name="' . e($row->task_name) . '" '
                            . 'data-remark="' . e(strip_tags((string) $row->remark)) . '" '
                            . 'data-workflow-status="' . e($workflow_status) . '" '
                            . 'data-priority="' . e($row->priority ?: 'medium') . '" '
                            . 'data-due-date="' . ($has_due_date_column && ! empty($row->due_date) ? e(Carbon::parse($row->due_date)->format('Y-m-d')) : '') . '" '
                            . 'data-project-name="' . e(optional($row->project)->project_name ?? '') . '" '
                            . 'title="' . e(__('Edit Task')) . '">'
                            . '<i class="fa fa-edit"></i> ' . __('Edit') . '</button> ';
                    }
                    if ($can_delete_tasks) {
                        $buttons .= '<button type="button" class="btn btn-xs btn-danger delete-task" data-task-id="' . $row->id . '" title="' . e(__('Delete Task')) . '">'
                            . '<i class="fa fa-trash"></i> ' . __('Delete') . '</button>';
                    }

                    return trim($buttons) !== '' ? $buttons : '-';
                })
                ->rawColumns(['sr_no', 'project_name', 'task_name', 'status', 'priority', 'task_update', 'remark', 'timeline', 'file', 'status_timing', 'action'])
                ->make(true);
        }

        // Build filter dropdowns strictly from the user's scoped tasks (no teammate leakage)
        $scopedBase = ProjectTask::whereHas('project', function ($q) use ($business_id) {
            $q->where('business_id', $business_id)->whereNull('deleted_at');
        });
        \App\Utils\TaskScopeUtil::applyTaskScope($scopedBase, $currentUser, $business_id, 'project_tasks');

        $scopedProjectIds = (clone $scopedBase)
            ->distinct()
            ->pluck('project_checklist_id')
            ->filter()
            ->values()
            ->all();

        $projects = ! empty($scopedProjectIds)
            ? ProjectChecklist::where('business_id', $business_id)
                ->whereIn('id', $scopedProjectIds)
                ->orderBy('project_name')
                ->get(['id', 'project_name'])
            : collect();

        $scopedTaskIds = (clone $scopedBase)->pluck('project_tasks.id')->all();
        $primaryUserIds = (clone $scopedBase)->whereNotNull('user_id')->pluck('user_id')->all();
        $pivotUserIds = ! empty($scopedTaskIds)
            ? \DB::table('project_task_user')->whereIn('project_task_id', $scopedTaskIds)->pluck('user_id')->all()
            : [];
        $allScopedUserIds = array_values(array_unique(array_filter(array_map('intval', array_merge($primaryUserIds, $pivotUserIds)))));

        $task_users = ! empty($allScopedUserIds)
            ? \App\User::whereIn('id', $allScopedUserIds)
                ->select('id', 'first_name', 'last_name', 'surname')
                ->orderBy('first_name')
                ->get()
                ->mapWithKeys(function ($user) {
                    $full_name = $user->user_full_name
                        ?? trim(($user->surname ?? '') . ' ' . ($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
                    return [$user->id => $full_name];
                })
                ->filter(function ($name) {
                    return ! empty(trim($name));
                })
            : collect();

        $task_tags_for_filter = Schema::hasTable('project_task_tags')
            ? \App\ProjectTaskTag::where('business_id', $business_id)
                ->orderBy('name')
                ->pluck('name', 'id')
                ->toArray()
            : [];

        $departments = \App\Category::where('business_id', $business_id)
            ->where('category_type', 'hrm_department')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();

        $workflowStatusOptions = $this->getTaskWorkflowStatusOptions();
        $preselectedProjectId = (int) $request->input('project_id', 0);
        $preselectedStatus = trim((string) $request->input('status', ''));

        return view('project_checklist.tasks_index', compact(
            'projects',
            'task_users',
            'task_tags_for_filter',
            'departments',
            'workflowStatusOptions',
            'taskScopeMode',
            'can_export',
            'can_edit_tasks',
            'can_delete_tasks',
            'preselectedProjectId',
            'preselectedStatus'
        ));
    }

    /**
     * Display all project tickets/errors.
     *
     * @return \Illuminate\Http\Response
     */
    public function ticketsIndex()
    {
        if (! auth()->user()->can('project_task.view') && ! auth()->user()->can('project_checklist.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        $current_user_id = (int) auth()->id();
        $currentUser = auth()->user();
        $user_role_id = $currentUser->roleId ?? 0;
        $has_ticket_assigned_to_column = Schema::hasColumn('project_task_tickets', 'assigned_to');
        $is_admin_ticket_scope = (int) ($currentUser->roleId ?? 0) === 1 || $currentUser->can('superadmin');
        $my_tickets_only = (int) request()->input('my_tickets', 0) === 1;

        $tickets = ProjectTaskTicket::with(['task.project', 'createdBy', 'assignedTo', 'tags'])
            ->whereHas('task.project', function ($q) use ($business_id) {
                $q->where('business_id', $business_id);
            })
            ->orderBy('created_at', 'desc');

        $ticket_status = request()->input('status');
        $project_filter_id = (int) request()->input('project_id', 0);
        $overdue_only = (int) request()->input('overdue', 0) === 1;
        $team_only = (int) request()->input('team_only', 0) === 1;
        if ($project_filter_id > 0) {
            $tickets->whereHas('task', function ($q) use ($project_filter_id) {
                $q->where('project_checklist_id', $project_filter_id);
            });
        }
        if ($ticket_status === 'open') {
            $tickets->whereIn('status', ['open', 'in_review']);
        } elseif (in_array($ticket_status, ['closed', 'in_review'], true)) {
            $tickets->where('status', $ticket_status);
        }
        if ($overdue_only) {
            $tickets->whereIn('status', ['open', 'in_review'])
                ->whereHas('task', function ($q) {
                    $q->whereNotNull('end_date')
                        ->whereDate('end_date', '<', now()->toDateString());
                });
        }
        if ($team_only && $project_filter_id > 0) {
            $team_user_ids = [];
            $team_project = ProjectChecklist::where('business_id', $business_id)
                ->where('id', $project_filter_id)
                ->first();
            if (! empty($team_project)) {
                $team_user_ids = $team_project->users()
                    ->where('users.id', '!=', $current_user_id)
                    ->pluck('users.id')
                    ->map(function ($uid) {
                        return (int) $uid;
                    })
                    ->filter(function ($uid) {
                        return $uid > 0;
                    })
                    ->values()
                    ->all();
            }
            if (! empty($team_user_ids)) {
                $tickets->where(function ($q) use ($team_user_ids, $has_ticket_assigned_to_column) {
                    if ($has_ticket_assigned_to_column) {
                        $q->whereIn('assigned_to', $team_user_ids)
                            ->orWhereIn('created_by', $team_user_ids);
                    } else {
                        $q->whereIn('created_by', $team_user_ids);
                    }
                });
            } else {
                $tickets->whereRaw('1 = 0');
            }
        }

        if ($my_tickets_only && ! $is_admin_ticket_scope) {
            $tickets->where(function ($q) use ($current_user_id, $has_ticket_assigned_to_column) {
                $q->where('created_by', $current_user_id);
                if ($has_ticket_assigned_to_column) {
                    $q->orWhere('assigned_to', $current_user_id);
                }
            });
        }

        if (! auth()->user()->can('project_checklist.view_all') && $user_role_id != 14) {
            $tickets->whereHas('task.project', function ($q) use ($current_user_id) {
                $q->whereUserIsAssignedOrObserver($current_user_id);
            });
        }

        if ($user_role_id == 14 && ! $currentUser->can('access_all_locations')) {
            $permitted_locations = $currentUser->permitted_locations($business_id);
            if ($permitted_locations !== 'all' && ! empty($permitted_locations)) {
                $tickets->whereHas('task.assignedUser', function ($q) use ($permitted_locations) {
                    $q->whereIn('location_id', (array) $permitted_locations);
                });
            }
        }

        $tickets = $tickets->get();

        return view('project_checklist.tickets_index', compact('tickets', 'my_tickets_only', 'ticket_status'));
    }

    /**
     * Full task view: details, timeline/comments, documents, linked To-Do.
     */
    public function showTaskView($task_id)
    {
        if (! auth()->user()->can('project_task.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        $current_user_id = request()->session()->get('user.id');
        $currentUser = auth()->user();
        $user_role_id = $currentUser->roleId ?? 0;

        $task = ProjectTask::with([
            'project.users',
            'project.observers',
            'project.tags',
            'project.projectLead',
            'users',
            'assignedUser.department',
            'tags',
        ])->findOrFail($task_id);

        if (! \App\Utils\TaskScopeUtil::canUserAccessTask($task, $currentUser, (int) $business_id)) {
            abort(403, 'Unauthorized action.');
        }

        $timelineComments = collect();
        $documentComments = collect();
        if (Schema::hasTable('project_task_comments')) {
            $timelineComments = $task->comments()->with('user')->orderBy('created_at', 'asc')->get();
            $documentComments = $task->comments()->with('user')->whereNotNull('document_path')->orderBy('created_at', 'desc')->get();
        }

        $taskTickets = collect();
        if (Schema::hasTable('project_task_tickets')) {
            $taskTickets = $task->tickets()->with(['createdBy', 'assignedTo', 'tags'])->get();
        }

        $ticketAssignableUsers = collect();
        if (! empty($task->project)) {
            $ticketAssignableUsers = $task->project->users()
                ->active()
                ->notLeft()
                ->select('users.id', 'users.surname', 'users.first_name', 'users.last_name')
                ->get()
                ->mapWithKeys(function ($user) {
                    $name = $user->user_full_name ?? trim(($user->surname ?? '') . ' ' . ($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
                    return [$user->id => $name];
                });
        }
        if (! $ticketAssignableUsers->has(auth()->id())) {
            $me = auth()->user();
            $my_name = $me->user_full_name ?? trim(($me->surname ?? '') . ' ' . ($me->first_name ?? '') . ' ' . ($me->last_name ?? ''));
            $ticketAssignableUsers->put($me->id, $my_name);
        }

        $task_tags = ProjectTaskTag::where('business_id', $business_id)->orderBy('name')->get(['id', 'name', 'color']);
        $task_tag_options = $task_tags->pluck('name', 'name');
        $task_tag_colors = $task_tags->pluck('color', 'name');

        $taskChecklistItems = collect();
        if ($this->projectTaskChecklistTableReady()) {
            $taskChecklistItems = $task->checklistItems()->get();
        }

        $taskTimeline = collect();
        $taskTimeline->push([
            'at' => $task->created_at,
            'title' => __('Task created'),
            'detail' => $task->task_name,
            'type' => 'task',
            'by' => $task->assignedUser->user_full_name
                ?? trim(($task->assignedUser->surname ?? '') . ' ' . ($task->assignedUser->first_name ?? '') . ' ' . ($task->assignedUser->last_name ?? ''))
                ?? '—',
        ]);
        if (! empty($task->updated_at) && ! $task->updated_at->equalTo($task->created_at)) {
            $taskTimeline->push([
                'at' => $task->updated_at,
                'title' => __('Task updated'),
                'detail' => __('Task details/status were updated.'),
                'type' => 'task',
                'by' => '—',
            ]);
        }
        foreach ($timelineComments as $comment) {
            $commentBy = $comment->user
                ? ($comment->user->user_full_name ?? trim(($comment->user->surname ?? '') . ' ' . ($comment->user->first_name ?? '') . ' ' . ($comment->user->last_name ?? '')))
                : __('Unknown User');
            $taskTimeline->push([
                'at' => $comment->created_at,
                'title' => __('Comment added'),
                'detail' => \Illuminate\Support\Str::limit(strip_tags((string) ($comment->comment ?? '')), 220),
                'type' => 'comment',
                'by' => $commentBy,
            ]);
        }
        foreach ($taskTickets as $ticket) {
            $ticketBy = $ticket->createdBy
                ? ($ticket->createdBy->user_full_name ?? trim(($ticket->createdBy->surname ?? '') . ' ' . ($ticket->createdBy->first_name ?? '') . ' ' . ($ticket->createdBy->last_name ?? '')))
                : __('Unknown User');
            $taskTimeline->push([
                'at' => $ticket->created_at,
                'title' => __('Ticket logged'),
                'detail' => $ticket->title ?? __('Ticket'),
                'type' => 'ticket',
                'by' => $ticketBy,
            ]);
        }
        $taskTimeline = $taskTimeline
            ->filter(function ($row) {
                return ! empty($row['at']);
            })
            ->sortBy(function ($row) {
                return $row['at'];
            })
            ->values();

        $has_ticket_assigned_to_column = Schema::hasColumn('project_task_tickets', 'assigned_to');

        return view('project_checklist.task_view', compact('task', 'timelineComments', 'documentComments', 'taskTickets', 'ticketAssignableUsers', 'task_tag_options', 'task_tag_colors', 'taskChecklistItems', 'taskTimeline', 'has_ticket_assigned_to_column'));
    }

    /**
     * Store one or more checklist rows for a task (from Add popup).
     */
    public function storeTaskChecklistItems(Request $request, $task_id)
    {
        if (! auth()->user()->can('project_task.update')) {
            abort(403, 'Unauthorized action.');
        }

        if (! $this->projectTaskChecklistTableReady()) {
            return response()->json([
                'success' => false,
                'msg' => __('Checklist table is not available. Run migrations.'),
            ], 503);
        }

        $request->validate([
            'items' => 'required|array|min:1',
            'items.*' => 'nullable|string|max:2000',
        ]);

        $task = $this->resolveProjectTaskForMutation($task_id);
        $business_id = (int) request()->session()->get('user.business_id');
        $max_sort = (int) \App\ProjectTaskChecklistItem::where('project_task_id', $task->id)->max('sort_order');
        $created = 0;

        foreach ($request->input('items', []) as $title) {
            $title = trim((string) $title);
            if ($title === '') {
                continue;
            }
            \App\ProjectTaskChecklistItem::create([
                'project_task_id' => $task->id,
                'business_id' => $business_id,
                'title' => $title,
                'is_completed' => false,
                'sort_order' => ++$max_sort,
                'created_by' => auth()->id(),
            ]);
            $created++;
        }

        if ($created === 0) {
            return response()->json([
                'success' => false,
                'msg' => __('Please enter at least one checklist item.'),
            ]);
        }

        return response()->json([
            'success' => true,
            'msg' => __('Checklist items added successfully.'),
        ]);
    }

    /**
     * Toggle completed state or update title for a checklist row.
     */
    public function updateTaskChecklistItem(Request $request, $task_id, $item_id)
    {
        if (! auth()->user()->can('project_task.update')) {
            abort(403, 'Unauthorized action.');
        }

        if (! $this->projectTaskChecklistTableReady()) {
            return response()->json(['success' => false, 'msg' => __('Checklist table is not available.')], 503);
        }

        $task = $this->resolveProjectTaskForMutation($task_id);
        $business_id = (int) request()->session()->get('user.business_id');

        $item = \App\ProjectTaskChecklistItem::where('project_task_id', $task->id)
            ->where('business_id', $business_id)
            ->findOrFail($item_id);

        if ($request->has('is_completed')) {
            $item->is_completed = (bool) $request->input('is_completed');
            $item->save();
        } elseif ($request->has('title')) {
            $request->validate(['title' => 'required|string|max:2000']);
            $item->title = trim((string) $request->input('title'));
            $item->save();
        }

        return response()->json([
            'success' => true,
            'msg' => __('messages.success'),
            'is_completed' => (bool) $item->is_completed,
        ]);
    }

    /**
     * Delete a checklist row.
     */
    public function destroyTaskChecklistItem($task_id, $item_id)
    {
        if (! auth()->user()->can('project_task.update')) {
            abort(403, 'Unauthorized action.');
        }

        if (! $this->projectTaskChecklistTableReady()) {
            return response()->json(['success' => false, 'msg' => __('Checklist table is not available.')], 503);
        }

        $task = $this->resolveProjectTaskForMutation($task_id);
        $business_id = (int) request()->session()->get('user.business_id');

        $item = \App\ProjectTaskChecklistItem::where('project_task_id', $task->id)
            ->where('business_id', $business_id)
            ->findOrFail($item_id);
        $item->delete();

        return response()->json([
            'success' => true,
            'msg' => __('messages.deleted_success'),
        ]);
    }

    /**
     * Export all visible tasks in Serial Number / Task Name / Status / Due Date / Owner / Remark format.
     */
    public function exportAllProjectTasksExcel(Request $request)
    {
        $current_user = auth()->user();
        $business_id = (int) $request->session()->get('user.business_id');
        if (! $current_user->can('project_task.view') || ! \App\Utils\TaskScopeUtil::canExportTasks($current_user, $business_id)) {
            abort(403, 'Unauthorized action.');
        }

        $tasks = $this->buildAllTasksQuery($request, $current_user, $business_id)->get();
        $filename = 'All_Tasks_List_' . date('Ymd_His') . '.xlsx';

        return Excel::download(new ProjectTasksListExport($tasks, 'All Tasks'), $filename);
    }

    /**
     * Filter a loaded project's tasks collection to only tasks visible to the current user's role scope.
     */
    private function scopeTasksCollectionForProject(ProjectChecklist $project, User $user, int $business_id): \Illuminate\Support\Collection
    {
        return ($project->tasks ?? collect())->filter(function ($task) use ($project, $user, $business_id) {
            $task->setRelation('project', $project);

            return \App\Utils\TaskScopeUtil::canUserAccessTask($task, $user, $business_id);
        })->values();
    }

    /**
     * Export all visible project checklists (1 row per project, matching the Projects table).
     */
    public function exportAllProjectChecklistsExcel(Request $request)
    {
        if (! auth()->user()->can('project_checklist.view') && ! auth()->user()->can('project_checklist.create')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = (int) $request->session()->get('user.business_id');

        $relations = ['projectLead', 'createdBy', 'users', 'observers', 'tasks'];
        if ($this->projectTaskChecklistTableReady()) {
            $relations[] = 'tasks.checklistItems';
        }

        $query = ProjectChecklist::where('business_id', $business_id)
            ->whereNull('deleted_at')
            ->with($relations)
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');

        $this->applyProjectVisibilityScope($query, $business_id);

        if ($request->filled('priority') && Schema::hasColumn('project_checklists', 'priority')) {
            $query->where('priority', ProjectChecklist::sanitizePriority($request->input('priority')));
        }
        if ($request->filled('project_name')) {
            $query->where('project_name', 'like', '%' . trim((string) $request->input('project_name')) . '%');
        }
        if ((int) $request->input('owner_id', 0) > 0) {
            $query->where('created_by', (int) $request->input('owner_id'));
        }

        $projects = $query->get();

        $statusFilter = trim((string) $request->input('status', ''));
        $userFilter = mb_strtolower(trim((string) $request->input('user', '')));
        $tagFilter = mb_strtolower(trim((string) $request->input('tag', '')));
        $searchFilter = mb_strtolower(trim((string) $request->input('search', '')));

        if ($statusFilter !== '' || $userFilter !== '' || $tagFilter !== '' || $searchFilter !== '') {
            $projects = $projects->filter(function ($project) use ($statusFilter, $userFilter, $tagFilter, $searchFilter) {
                if ($statusFilter !== '') {
                    $statusData = $project->getProjectStatus();
                    $displayStatus = (string) ($statusData['status'] ?? $statusData['old_status'] ?? '');
                    if (stripos($displayStatus, $statusFilter) === false) {
                        return false;
                    }
                }

                if ($userFilter !== '') {
                    $names = collect([
                        $project->projectLead ? ($project->projectLead->user_full_name ?? trim(($project->projectLead->surname ?? '') . ' ' . ($project->projectLead->first_name ?? '') . ' ' . ($project->projectLead->last_name ?? ''))) : '',
                        $project->createdBy ? ($project->createdBy->user_full_name ?? trim(($project->createdBy->surname ?? '') . ' ' . ($project->createdBy->first_name ?? '') . ' ' . ($project->createdBy->last_name ?? ''))) : '',
                    ])->merge(($project->users ?? collect())->map(function ($u) {
                        return $u->user_full_name ?? trim(($u->surname ?? '') . ' ' . ($u->first_name ?? '') . ' ' . ($u->last_name ?? ''));
                    }))->filter()->implode(' ');

                    if (mb_stripos($names, $userFilter) === false) {
                        return false;
                    }
                }

                if ($tagFilter !== '') {
                    $tagHaystack = mb_strtolower((string) ($project->project_name ?? '') . ' ' . (string) ($project->project_tags ?? ''));
                    if (mb_stripos($tagHaystack, $tagFilter) === false) {
                        return false;
                    }
                }

                if ($searchFilter !== '') {
                    $searchHaystack = mb_strtolower(implode(' ', array_filter([
                        (string) ($project->project_code ?? ''),
                        (string) ($project->project_name ?? ''),
                        (string) ($project->project_tags ?? ''),
                        $project->projectLead ? (string) ($project->projectLead->user_full_name ?? '') : '',
                        $project->createdBy ? (string) ($project->createdBy->user_full_name ?? '') : '',
                        ($project->users ?? collect())->pluck('user_full_name')->implode(' '),
                    ])));
                    if (mb_stripos($searchHaystack, $searchFilter) === false) {
                        return false;
                    }
                }

                return true;
            })->values();
        }

        $filename = 'Project_Checklists_' . date('Ymd_His') . '.xlsx';

        return Excel::download(new ProjectChecklistExport($projects, 'Project Checklists', false), $filename);
    }

    /**
     * Export a single project checklist (scoped tasks visible to the user) as an Excel file.
     */
    public function exportProjectChecklistExcel($project_id)
    {
        if (! auth()->user()->can('project_checklist.view') && ! auth()->user()->can('project_checklist.create')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = (int) request()->session()->get('user.business_id');
        $current_user = auth()->user();

        $relations = ['projectLead', 'createdBy', 'users', 'observers', 'tasks.assignedUser', 'tasks.users'];
        if ($this->projectTaskChecklistTableReady()) {
            $relations[] = 'tasks.checklistItems';
        }

        $projectQuery = ProjectChecklist::where('business_id', $business_id)
            ->where('id', $project_id)
            ->with($relations);

        $this->applyProjectVisibilityScope($projectQuery, $business_id);
        $project = $projectQuery->firstOrFail();

        $scopedTasks = $this->scopeTasksCollectionForProject($project, $current_user, $business_id);
        $project->setRelation('tasks', $scopedTasks);
        $exportProjects = collect([$project]);

        $cleanName = \Illuminate\Support\Str::slug($project->project_name ?? 'Project');
        $filename = 'Project_Checklist_' . ($cleanName ?: 'Project') . '_' . date('Ymd') . '.xlsx';

        return Excel::download(
            new ProjectChecklistExport($exportProjects, $project->project_name ?: 'Project Checklist', true),
            $filename
        );
    }

    /**
     * Export checklist of a project task as an Excel file.
     */
    public function exportTaskChecklistExcel($task_id)
    {
        if (! auth()->user()->can('project_task.view') && ! auth()->user()->can('project_task.update')) {
            abort(403, 'Unauthorized action.');
        }

        $task = $this->resolveProjectTaskForMutation($task_id);
        $task->load(['project', 'assignedUser', 'checklistItems']);

        $cleanProject = \Illuminate\Support\Str::slug($task->project->project_name ?? 'Project');
        $cleanTask = \Illuminate\Support\Str::slug($task->task_name ?? 'Task');
        $filename = 'Checklist_' . ($cleanTask ?: 'Task') . ($cleanProject ? '_' . $cleanProject : '') . '_' . date('Ymd') . '.xlsx';

        return Excel::download(
            new ProjectTaskChecklistExport($task),
            $filename
        );
    }

    /** Import checklist items from an Excel or CSV file. */
    public function importTaskChecklistExcel(Request $request, $task_id)
    {
        if (! auth()->user()->can('project_task.update')) {
            abort(403, 'Unauthorized action.');
        }

        if (! $this->projectTaskChecklistTableReady()) {
            return redirect()->back()
                ->with('status', __('Checklist table is not available. Run migrations.'))
                ->with('status_type', 'error');
        }

        $request->validate([
            'checklist_file' => 'required|file|mimes:xlsx,xls,csv,txt|max:10240',
        ]);

        $task = $this->resolveProjectTaskForMutation($task_id);

        try {
            $sheets = Excel::toArray([], $request->file('checklist_file'));
            $rows = $sheets[0] ?? [];
            if (empty($rows)) {
                throw new \RuntimeException(__('The uploaded file is empty.'));
            }

            $normalizeHeader = function ($value) {
                return preg_replace('/[^a-z0-9]/', '', strtolower(trim((string) $value)));
            };
            $header = array_map($normalizeHeader, $rows[0]);
            $titleColumn = false;
            foreach (['checklisttaskname', 'checklistitem', 'taskname', 'title', 'item'] as $acceptedHeader) {
                $titleColumn = array_search($acceptedHeader, $header, true);
                if ($titleColumn !== false) {
                    break;
                }
            }
            // If there is no recognized heading, accept a simple one-column file
            // where every non-empty row is a checklist item.
            $hasHeader = $titleColumn !== false;
            if (! $hasHeader) {
                $titleColumn = 0;
            }
            $titles = [];
            foreach (array_slice($rows, $hasHeader ? 1 : 0) as $index => $row) {
                $title = trim((string) ($row[$titleColumn] ?? ''));
                if ($title === '') {
                    continue;
                }
                if (mb_strlen($title) > 2000) {
                    throw new \RuntimeException(__('Checklist item on spreadsheet row :row exceeds 2000 characters.', ['row' => $index + 2]));
                }
                $titles[] = $title;
            }

            if (empty($titles)) {
                throw new \RuntimeException(__('No checklist item names were found in the uploaded file.'));
            }

            $businessId = (int) request()->session()->get('user.business_id');
            $maxSort = (int) \App\ProjectTaskChecklistItem::where('project_task_id', $task->id)->max('sort_order');
            foreach ($titles as $title) {
                \App\ProjectTaskChecklistItem::create([
                    'project_task_id' => $task->id,
                    'business_id' => $businessId,
                    'title' => $title,
                    'is_completed' => false,
                    'sort_order' => ++$maxSort,
                    'created_by' => auth()->id(),
                ]);
            }

            return redirect()->back()
                ->with('status', __(':count checklist items imported successfully.', ['count' => count($titles)]))
                ->with('status_type', 'success');
        } catch (\Throwable $e) {
            return redirect()->back()
                ->with('status', $e instanceof \RuntimeException ? $e->getMessage() : __('Unable to read the uploaded file. Please use the downloaded checklist template.'))
                ->with('status_type', 'error');
        }
    }

    /**
     * Load task for checklist/comment/ticket mutations with business + access checks.
     */
    protected function projectTaskChecklistTableReady(): bool
    {
        return Schema::hasTable('project_task_checklist_items')
            && Schema::hasColumn('project_task_checklist_items', 'project_task_id');
    }

    protected function resolveProjectTaskForMutation($task_id)
    {
        $business_id = (int) request()->session()->get('user.business_id');
        $current_user = auth()->user();

        $task = ProjectTask::with(['project.users', 'project.observers', 'users'])->findOrFail($task_id);

        if (! \App\Utils\TaskScopeUtil::canUserAccessTask($task, $current_user, $business_id)) {
            abort(403, 'Unauthorized action.');
        }

        return $task;
    }

    /**
     * Store a ticket / error report for a task.
     */
    public function storeTaskTicket(Request $request, $task_id)
    {
        if (! auth()->user()->can('project_task.update')) {
            abort(403, 'Unauthorized action.');
        }

        $wants_json = $request->ajax() || $request->wantsJson();

        if (! Schema::hasTable('project_task_tickets')) {
            $payload = [
                'success' => false,
                'msg' => __('Tickets table is not available. Run migrations.'),
            ];

            return $wants_json
                ? response()->json($payload, 503)
                : redirect()->back()->with('error', $payload['msg']);
        }

        try {
            $has_assigned_to_column = Schema::hasColumn('project_task_tickets', 'assigned_to');

            $validation_rules = [
                'title' => 'required|string|max:255',
                'brief_description' => 'nullable|string|max:10000',
                'issue_at' => 'required|date',
                'status' => 'nullable|string|in:open,closed,in_review',
                'ticket_file' => 'nullable|file|max:10240',
                'tag_names' => 'nullable|array',
                'tag_names.*' => 'nullable|string|max:80',
            ];
            if ($has_assigned_to_column) {
                $validation_rules['assigned_to'] = 'nullable|integer|exists:users,id';
            }
            $request->validate($validation_rules);

            $task = ProjectTask::with('project')->findOrFail($task_id);
            $business_id = request()->session()->get('user.business_id');
            if (! $task->project || $task->project->business_id != $business_id) {
                abort(403, 'Unauthorized action.');
            }

            $status = $request->input('status', 'open');
            if (! in_array($status, ['open', 'closed', 'in_review'], true)) {
                $status = 'open';
            }
            $is_admin = auth()->user()->hasRole('Admin#'.$business_id);
            $is_project_lead = (int) ($task->project->project_lead_id ?? 0) === (int) auth()->id();
            if ($status === 'closed' && ! ($is_admin || $is_project_lead)) {
                $status = 'in_review';
            }

            $ticket_data = [
                'project_task_id' => $task->id,
                'title' => $request->input('title'),
                'brief_description' => $request->input('brief_description'),
                'issue_at' => \Carbon\Carbon::parse($request->input('issue_at')),
                'status' => $status,
                'created_by' => auth()->user()->id,
            ];
            if ($has_assigned_to_column) {
                $ticket_data['assigned_to'] = $this->resolveTicketAssignedToId($request);
            }
            if ($request->hasFile('ticket_file')) {
                $stored_ticket_file = $this->storeTicketFile($request->file('ticket_file'), (int) $business_id);
                if (! empty($stored_ticket_file)) {
                    $ticket_data['file_path'] = $stored_ticket_file;
                    $ticket_data['file_name'] = $request->file('ticket_file')->getClientOriginalName();
                }
            }
            $ticket = ProjectTaskTicket::create($ticket_data);
            $ticket_tag_ids = $this->resolveOrCreateProjectTagIds((int) $business_id, (array) $request->input('tag_names', []));
            if (method_exists($ticket, 'tags') && Schema::hasTable('project_task_ticket_tag_pivot')) {
                $ticket->tags()->sync($ticket_tag_ids);
            }
            if (! empty($task->project)) {
                $this->deferProjectUpdateEmail(
                    $task->project,
                    'ticket_update',
                    [
                        'project_name' => (string) ($task->project->project_name ?? ''),
                        'task_name' => (string) ($task->task_name ?? ''),
                        'ticket_title' => (string) ($ticket->title ?? ''),
                        'ticket_status' => (string) ($ticket->status ?? ''),
                        'event_type' => 'Ticket added',
                        'actor_name' => (string) (auth()->user()->user_full_name ?? auth()->user()->username ?? 'System'),
                        'event_time' => now()->format('Y-m-d H:i:s'),
                    ]
                );
            }

            $output = [
                'success' => true,
                'msg' => __('Ticket saved successfully'),
            ];
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];

            if ($wants_json) {
                return response()->json($output, 500);
            }

            return redirect()->back()->with('error', $output['msg']);
        }

        if ($wants_json) {
            return response()->json($output);
        }

        return redirect()
            ->route('project-tasks.view', $task_id)
            ->with('status', $output['msg']);
    }

    /**
     * Update ticket status (Open / Closed only).
     */
    public function updateTaskTicket(Request $request, $task_id, $ticket_id)
    {
        if (! auth()->user()->can('project_task.update')) {
            abort(403, 'Unauthorized action.');
        }

        if (! Schema::hasTable('project_task_tickets')) {
            return response()->json([
                'success' => false,
                'msg' => __('Tickets table is not available. Run migrations.'),
            ], 503);
        }

        $has_assigned_to_column = Schema::hasColumn('project_task_tickets', 'assigned_to');

        $validation_rules = [
            'status' => 'required|string|in:open,closed,in_review',
            'ticket_file' => 'nullable|file|max:10240',
            'tag_names' => 'nullable|array',
            'tag_names.*' => 'nullable|string|max:80',
        ];
        if ($has_assigned_to_column) {
            $validation_rules['assigned_to'] = 'nullable|integer|exists:users,id';
        }
        $request->validate($validation_rules);

        $task = ProjectTask::with('project')->findOrFail($task_id);
        $business_id = request()->session()->get('user.business_id');
        if (! $task->project || $task->project->business_id != $business_id) {
            abort(403, 'Unauthorized action.');
        }

        $ticket = ProjectTaskTicket::where('project_task_id', $task->id)
            ->where('id', $ticket_id)
            ->firstOrFail();

        $requested_status = $request->input('status');
        $is_admin = auth()->user()->hasRole('Admin#'.$business_id);
        $is_project_lead = (int) ($task->project->project_lead_id ?? 0) === (int) auth()->id();
        $final_status = $requested_status;
        if ($requested_status === 'closed' && ! ($is_admin || $is_project_lead)) {
            $final_status = 'in_review';
        }
        $ticket_update_data = [
            'status' => $final_status,
        ];
        if ($has_assigned_to_column) {
            $ticket_update_data['assigned_to'] = $this->resolveTicketAssignedToId($request);
        }
        if ($request->hasFile('ticket_file')) {
            $stored_ticket_file = $this->storeTicketFile($request->file('ticket_file'), (int) $business_id);
            if (! empty($stored_ticket_file)) {
                if (! empty($ticket->file_path)) {
                    $this->deleteTicketFileByPath($ticket->file_path);
                }
                $ticket_update_data['file_path'] = $stored_ticket_file;
                $ticket_update_data['file_name'] = $request->file('ticket_file')->getClientOriginalName();
            }
        }
        $ticket->update($ticket_update_data);
        $ticket_tag_ids = $this->resolveOrCreateProjectTagIds((int) $business_id, (array) $request->input('tag_names', []));
        if (method_exists($ticket, 'tags')) {
            $ticket->tags()->sync($ticket_tag_ids);
        }
        if (! empty($task->project)) {
            $this->deferProjectUpdateEmail(
                $task->project,
                'ticket_update',
                [
                    'project_name' => (string) ($task->project->project_name ?? ''),
                    'task_name' => (string) ($task->task_name ?? ''),
                    'ticket_title' => (string) ($ticket->title ?? ''),
                    'ticket_status' => str_replace('_', ' ', (string) ($ticket->status ?? '')),
                    'event_type' => 'Ticket updated',
                    'actor_name' => (string) (auth()->user()->user_full_name ?? auth()->user()->username ?? 'System'),
                    'event_time' => now()->format('Y-m-d H:i:s'),
                ]
            );
        }

        $output = [
            'success' => true,
            'msg' => ($requested_status === 'closed' && $final_status === 'in_review')
                ? __('Ticket moved to In Review. Project head/owner approval is required for final closure.')
                : __('Ticket status updated'),
            'status' => $ticket->status,
        ];

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json($output);
        }

        return redirect()
            ->route('project-tasks.view', $task_id)
            ->with('status', $output['msg']);
    }

    /**
     * Store a comment for a task.
     */
    public function storeComment(Request $request, $task_id)
    {
        $task = ProjectTask::with('project')->findOrFail($task_id);
        if (! auth()->user()->can('project_task.update') && ! auth()->user()->can('project_task.view')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $request->validate([
                'comment' => 'required|string',
                'document' => 'nullable|file|max:10240', // Max 10MB
            ]);

            $task = ProjectTask::with('project')->findOrFail($task_id);

            // Verify task belongs to user's business
            $business_id = request()->session()->get('user.business_id');
            if (! $task->project || $task->project->business_id != $business_id) {
                abort(403, 'Unauthorized action.');
            }

            $data = [
                'project_task_id' => $task_id,
                'user_id' => auth()->user()->id,
                'comment' => $request->input('comment'),
            ];

            // Handle file upload
            if ($request->hasFile('document')) {
                $file = $request->file('document');
                $document_name = $file->getClientOriginalName();
                $document_path = $file->store('project_task_documents', 'public');
                
                $data['document_name'] = $document_name;
                $data['document_path'] = $document_path;
            }

            $task_comment = ProjectTaskComment::create($data);
            if (! empty($task->project)) {
                $this->deferProjectUpdateEmail(
                    $task->project,
                    'comment_update',
                    [
                        'project_name' => (string) ($task->project->project_name ?? ''),
                        'task_name' => (string) ($task->task_name ?? ''),
                        'comment_text' => \Illuminate\Support\Str::limit(strip_tags((string) $request->input('comment')), 300),
                        'actor_name' => (string) (auth()->user()->user_full_name ?? auth()->user()->username ?? 'System'),
                        'event_time' => now()->format('Y-m-d H:i:s'),
                    ]
                );
            }

            // Sync comment to Todo if linked
            if ($task->todo) {
                \Modules\Essentials\Entities\EssentialsTodoComment::create([
                    'task_id' => $task->todo->id,
                    'comment' => $request->input('comment'),
                    'comment_by' => auth()->user()->id,
                ]);

                // Sync uploaded document to Todo Media if present
                if (! empty($data['document_path']) && ! empty($data['document_name'])) {
                    $sourcePath = Storage::disk('public')->path($data['document_path']);
                    if (file_exists($sourcePath)) {
                        $uploadDir = public_path('uploads/media');
                        if (! file_exists($uploadDir)) {
                            mkdir($uploadDir, 0755, true);
                        }
                        $mediaFileName = time() . '_' . mt_rand() . '_' . $data['document_name'];
                        if (copy($sourcePath, $uploadDir . '/' . $mediaFileName)) {
                            \App\Media::create([
                                'business_id' => $business_id,
                                'file_name' => $mediaFileName,
                                'uploaded_by' => auth()->user()->id,
                                'model_type' => \Modules\Essentials\Entities\ToDo::class,
                                'model_id' => $task->todo->id,
                            ]);
                        }
                    }
                }
            }

            $output = ['success' => true,
                'msg' => __('Comment added successfully'),
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        if (request()->ajax()) {
            return $output;
        } else {
            return redirect()->back()->with('status', $output['msg']);
        }
    }

    /**
     * Get comments for a task.
     */
    public function getComments($task_id)
    {
        $task = ProjectTask::with(['project'])->findOrFail($task_id);
        if (! auth()->user()->can('project_task.view') && ! auth()->user()->can('project_task.update')) {
            if (request()->ajax()) {
                return response()->json(['success' => false, 'msg' => __('Unauthorized action.')], 403);
            }
            abort(403, 'Unauthorized action.');
        }

        try {
            $task = ProjectTask::with(['project'])->findOrFail($task_id);
            
            // Verify task belongs to user's business
            $business_id = request()->session()->get('user.business_id');
            if (!$task->project || $task->project->business_id != $business_id) {
                if (request()->ajax()) {
                    return response()->json(['success' => false, 'msg' => __('Task not found or unauthorized.')], 403);
                }
                abort(403, 'Unauthorized action.');
            }

            // Check if comments table exists, if not return empty collection
            $comments = collect([]);
            try {
                if (Schema::hasTable('project_task_comments')) {
                    $comments = $task->comments()->with('user')->orderBy('created_at', 'desc')->get();
                } else {
                    \Log::warning('project_task_comments table does not exist. Please run migration.');
                }
            } catch (\Exception $tableException) {
                \Log::warning('Comments table may not exist: ' . $tableException->getMessage());
                // Continue with empty collection
            }

            return view('project_checklist.comments', compact('comments', 'task'));
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            \Log::error('Task not found: ' . $task_id);
            if (request()->ajax()) {
                return response()->json(['success' => false, 'msg' => __('Task not found.')], 404);
            }
            abort(404, 'Task not found');
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            if (request()->ajax()) {
                return response()->json(['success' => false, 'msg' => __('messages.something_went_wrong') . ': ' . $e->getMessage()], 500);
            }
            return response()->json(['success' => false, 'msg' => __('messages.something_went_wrong')], 500);
        }
    }

    /**
     * Get timeline view for a task.
     */
    public function getTimeline($task_id)
    {
        if (! auth()->user()->can('project_task.view') && ! auth()->user()->can('project_task.update')) {
            if (request()->ajax()) {
                return response()->json(['success' => false, 'msg' => __('Unauthorized action.')], 403);
            }
            abort(403, 'Unauthorized action.');
        }

        try {
            $task = ProjectTask::with(['project'])->findOrFail($task_id);
            
            // Verify task belongs to user's business
            $business_id = request()->session()->get('user.business_id');
            if (!$task->project || $task->project->business_id != $business_id) {
                if (request()->ajax()) {
                    return response()->json(['success' => false, 'msg' => __('Task not found or unauthorized.')], 403);
                }
                abort(403, 'Unauthorized action.');
            }

            // Check if comments table exists, if not return empty collection
            $comments = collect([]);
            try {
                if (Schema::hasTable('project_task_comments')) {
                    $comments = $task->comments()->with('user')->orderBy('created_at', 'desc')->get();
                } else {
                    \Log::warning('project_task_comments table does not exist. Please run migration.');
                }
            } catch (\Exception $tableException) {
                \Log::warning('Comments table may not exist: ' . $tableException->getMessage());
                // Continue with empty collection
            }

            return view('project_checklist.timeline', compact('comments', 'task'));
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            \Log::error('Task not found: ' . $task_id);
            if (request()->ajax()) {
                return response()->json(['success' => false, 'msg' => __('Task not found.')], 404);
            }
            abort(404, 'Task not found');
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            if (request()->ajax()) {
                return response()->json(['success' => false, 'msg' => __('messages.something_went_wrong') . ': ' . $e->getMessage()], 500);
            }
            return response()->json(['success' => false, 'msg' => __('messages.something_went_wrong')], 500);
        }
    }

    /**
     * Download task comment document.
     */
    public function downloadDocument($comment_id)
    {
        if (! auth()->user()->can('project_task.view') && ! auth()->user()->can('project_task.update')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $comment = ProjectTaskComment::findOrFail($comment_id);
            $task = $comment->task;
            
            // Verify task belongs to user's business
            $business_id = request()->session()->get('user.business_id');
            if ($task->project->business_id != $business_id) {
                abort(403, 'Unauthorized action.');
            }

            if ($comment->document_path && Storage::disk('public')->exists($comment->document_path)) {
                return Storage::disk('public')->download($comment->document_path, $comment->document_name);
            } else {
                abort(404, 'Document not found');
            }
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());
            abort(404, 'Document not found');
        }
    }

    /**
     * Download task-level uploaded file.
     */
    public function downloadTaskFile($task_id)
    {
        if (! auth()->user()->can('project_task.view') && ! auth()->user()->can('project_task.update')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        $task = ProjectTask::with('project')->findOrFail($task_id);

        if (empty($task->project) || (int) $task->project->business_id !== (int) $business_id) {
            abort(403, 'Unauthorized action.');
        }

        if (empty($task->file_path)) {
            abort(404, 'Document not found');
        }

        $resolved = $this->resolveTaskFilePath($task->file_path);
        if (empty($resolved) || ! file_exists($resolved)) {
            abort(404, 'Document not found');
        }

        return response()->download($resolved, basename($resolved));
    }

    /**
     * Download ticket-level uploaded file.
     */
    public function downloadTicketFile($ticket_id)
    {
        if (! auth()->user()->can('project_task.view') && ! auth()->user()->can('project_task.update')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        $ticket = ProjectTaskTicket::with('task.project')->findOrFail($ticket_id);

        if (empty($ticket->task) || empty($ticket->task->project) || (int) $ticket->task->project->business_id !== (int) $business_id) {
            abort(403, 'Unauthorized action.');
        }

        if (empty($ticket->file_path)) {
            abort(404, 'Document not found');
        }

        $resolved = $this->resolveTicketFilePath($ticket->file_path);
        if (empty($resolved) || ! file_exists($resolved)) {
            abort(404, 'Document not found');
        }

        $download_name = ! empty($ticket->file_name) ? $ticket->file_name : basename($resolved);

        return response()->download($resolved, $download_name);
    }

    /**
     * Download project-level uploaded file.
     */
    public function downloadProjectFile($project_id)
    {
        if (! auth()->user()->can('project_checklist.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        $project = ProjectChecklist::where('business_id', $business_id)->findOrFail($project_id);

        if (empty($project->project_file_path)) {
            abort(404, 'Document not found');
        }

        $resolved = $this->resolveProjectFilePath($project->project_file_path);
        if (empty($resolved) || ! file_exists($resolved)) {
            abort(404, 'Document not found');
        }

        return response()->download($resolved, basename($resolved));
    }

    /**
     * Update assigned users for a project.
     */
    public function updateAssignedUsers(Request $request, $project_id)
    {
        if (! auth()->user()->can('project_checklist.update')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $business_id = request()->session()->get('user.business_id');
            $project = ProjectChecklist::where('business_id', $business_id)->findOrFail($project_id);

            // Get assigned users from request
            $assigned_users = $request->input('assigned_users', []);
            if (!is_array($assigned_users)) {
                $assigned_users = $assigned_users ? [$assigned_users] : [];
            }
            $assigned_users = array_filter($assigned_users);

            // Sync assigned users
            $project->users()->sync($assigned_users);

            // Get user names for response
            $user_names = [];
            if (!empty($assigned_users)) {
                $users = \App\User::whereIn('id', $assigned_users)
                    ->select('id', 'first_name', 'last_name', 'surname')
                    ->get();
                foreach ($users as $user) {
                    $full_name = $user->user_full_name ?? trim(($user->surname ?? '') . ' ' . ($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
                    if (!empty(trim($full_name))) {
                        $user_names[] = $full_name;
                    }
                }
            }

            $output = [
                'success' => true,
                'msg' => __('Assigned users updated successfully'),
                'user_names' => $user_names
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        if (request()->ajax()) {
            return $output;
        } else {
            if ($output['success']) {
                return redirect()->back()->with('status', $output['msg']);
            } else {
                return redirect()->back()->with('error', $output['msg']);
            }
        }
    }

    /**
     * Save per-user hidden widgets for individual project view dashboard.
     */
    public function saveProjectViewDashboardWidgets(Request $request, $project_id)
    {
        if (! auth()->user()->can('project_checklist.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = (int) $request->session()->get('user.business_id');
        $project = ProjectChecklist::where('business_id', $business_id)->findOrFail($project_id);
        if (! auth()->user()->can('project_checklist.view_all')) {
            if (! $project->isVisibleToUser((int) $request->session()->get('user.id'))) {
                abort(403, 'Unauthorized action.');
            }
        }

        $allowed_widget_keys = [
            'cards_summary',
            'task_status_chart',
            'ticket_status_chart',
            'task_health_chart',
            'ticket_health_chart',
            'task_health_list',
            'ticket_health_list',
            'recent_tasks',
            'recent_tickets',
            'project_tags_cloud',
        ];

        $hidden_widgets = $request->input('hidden_widgets', []);
        if (! is_array($hidden_widgets)) {
            $hidden_widgets = [];
        }
        $hidden_widgets = array_values(array_unique(array_filter($hidden_widgets, function ($item) use ($allowed_widget_keys) {
            return is_string($item) && in_array($item, $allowed_widget_keys, true);
        })));

        if (! Schema::hasColumn('users', 'project_view_dashboard_hidden_widgets')) {
            return response()->json([
                'success' => true,
                'hidden_widgets' => $hidden_widgets,
            ]);
        }

        $user = auth()->user();
        $existing_map = [];
        if (! empty($user->project_view_dashboard_hidden_widgets)) {
            $decoded = json_decode($user->project_view_dashboard_hidden_widgets, true);
            if (is_array($decoded)) {
                $existing_map = $decoded;
            }
        }
        $existing_map[(string) $project_id] = $hidden_widgets;
        $user->project_view_dashboard_hidden_widgets = json_encode($existing_map);
        $user->save();

        return response()->json([
            'success' => true,
            'hidden_widgets' => $hidden_widgets,
        ]);
    }

    /**
     * Update template-specific fields from task view page.
     */
    public function updateTaskTemplateFields(Request $request, $task_id)
    {
        if (! auth()->user()->can('project_task.update')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $task = $this->resolveProjectTaskForMutation($task_id);
            $template = trim((string) ($task->task_template ?? ''));

            if ($template === '') {
                return response()->json([
                    'success' => false,
                    'msg' => __('Task template is not set for this task.'),
                ]);
            }

            $encoded = $this->resolveTaskTemplateFieldsJson($template, $request);
            $task->task_template_fields = $encoded;
            $task->save();

            return response()->json([
                'success' => true,
                'msg' => __('Task updated successfully'),
            ]);
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            return response()->json([
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ]);
        }
    }

    /**
     * Build JSON payload for task_template_fields from request inputs.
     */
    private function resolveTaskTemplateFieldsJson(?string $template, Request $request): ?string
    {
        $template = trim((string) $template);
        $fields = [];

        if ($template === 'Video editor') {
            $fields = [
                'place' => trim((string) $request->input('template_video_place', '')),
                'date' => trim((string) $request->input('template_video_date', '')),
                'program_name' => trim((string) $request->input('template_video_program_name', '')),
                'total_video_lenth' => trim((string) $request->input('template_video_total_video_lenth', '')),
                'edit_from' => trim((string) $request->input('template_video_edit_from', '')),
                'edit_to' => trim((string) $request->input('template_video_edit_to', '')),
                'color_grading' => trim((string) $request->input('template_video_color_grading', '')),
                'contras' => trim((string) $request->input('template_video_contras', '')),
                'light' => trim((string) $request->input('template_video_light', '')),
                'voice_over' => trim((string) $request->input('template_video_voice_over', '')),
            ];
        } elseif ($template === 'graphics designer') {
            $fields = [
                'topic_heading' => trim((string) $request->input('template_graphics_topic_heading', '')),
                'color_theme' => trim((string) $request->input('template_graphics_color_theme', '')),
                'font_style' => trim((string) $request->input('template_graphics_font_style', '')),
                'reference_links' => $this->extractTemplateReferenceLinks($request, 'template_graphics'),
                'language' => trim((string) $request->input('template_graphics_language', '')),
                'design_brief' => trim((string) $request->input('template_graphics_design_brief', '')),
            ];
        } elseif ($template === 'content writter') {
            $fields = [
                'topic_title' => trim((string) $request->input('template_content_topic_title', '')),
                'content_type' => trim((string) $request->input('template_content_content_type', '')),
                'platform' => trim((string) $request->input('template_content_platform', '')),
                'language' => trim((string) $request->input('template_content_language', '')),
                'word_limit' => trim((string) $request->input('template_content_word_limit', '')),
                'target_audience' => trim((string) $request->input('template_content_target_audience', '')),
                'keywords' => trim((string) $request->input('template_content_keywords', '')),
                'tone_of_content' => trim((string) $request->input('template_content_tone_of_content', '')),
                'reference_links' => $this->extractTemplateReferenceLinks($request, 'template_content'),
                'competitor_reference' => trim((string) $request->input('template_content_competitor_reference', '')),
                'hashtags_required' => trim((string) $request->input('template_content_hashtags_required', '')),
                'content_purpose' => trim((string) $request->input('template_content_content_purpose', '')),
                'content_brief' => trim((string) $request->input('template_content_content_brief', '')),
            ];
        } elseif ($template === 'sharing') {
            $fields = [
                'platform_name' => trim((string) $request->input('template_sharing_platform_name', '')),
                'post_type' => trim((string) $request->input('template_sharing_post_type', '')),
                'post_title_campaign' => trim((string) $request->input('template_sharing_post_title_campaign', '')),
                'caption_status' => trim((string) $request->input('template_sharing_caption_status', '')),
                'hashtags' => trim((string) $request->input('template_sharing_hashtags', '')),
                'mentions_tags' => trim((string) $request->input('template_sharing_mentions_tags', '')),
                'posting_date_time' => trim((string) $request->input('template_sharing_posting_date_time', '')),
                'scheduled_or_manual' => trim((string) $request->input('template_sharing_scheduled_or_manual', '')),
                'thumbnail_cover_added' => trim((string) $request->input('template_sharing_thumbnail_cover_added', '')),
                'cta_link_added' => trim((string) $request->input('template_sharing_cta_link_added', '')),
                'shared_groups_pages_count' => trim((string) $request->input('template_sharing_shared_groups_pages_count', '')),
                'boost_required' => trim((string) $request->input('template_sharing_boost_required', '')),
                'boost_budget' => trim((string) $request->input('template_sharing_boost_budget', '')),
                'audience_target' => trim((string) $request->input('template_sharing_audience_target', '')),
                'posting_status' => trim((string) $request->input('template_sharing_posting_status', '')),
            ];
        } elseif ($template === 'News') {
            $fields = [
                'event_date' => trim((string) $request->input('template_news_event_date', '')),
                'place' => trim((string) $request->input('template_news_place', '')),
                'dist' => trim((string) $request->input('template_news_dist', '')),
                'block' => trim((string) $request->input('template_news_block', '')),
                'assembly_name' => trim((string) $request->input('template_news_assembly_name', '')),
            ];
        } else {
            return null;
        }

        $fields = $this->mergeCommonTemplateFields($fields, $request);

        if (! $this->templateFieldsHasContent($fields)) {
            return null;
        }

        return json_encode($fields);
    }

    /**
     * Raw/final data links shared by all task templates.
     */
    private function mergeCommonTemplateFields(array $fields, Request $request): array
    {
        $fields['raw_data_link'] = trim((string) $request->input('template_raw_data_link', ''));
        $fields['final_data_link'] = trim((string) $request->input('template_final_data_link', ''));

        return $fields;
    }

    /**
     * Collect reference link URLs from repeatable template inputs.
     */
    private function extractTemplateReferenceLinks(Request $request, string $baseKey): array
    {
        $links = $request->input($baseKey.'_reference_links', []);
        if (is_array($links)) {
            return array_values(array_filter(array_map(function ($value) {
                return trim((string) $value);
            }, $links), function ($value) {
                return $value !== '';
            }));
        }

        $single = trim((string) $request->input($baseKey.'_reference_link', ''));

        return $single !== '' ? [$single] : [];
    }

    /**
     * Whether any template field has a non-empty scalar or link list value.
     */
    private function templateFieldsHasContent(array $fields): bool
    {
        foreach ($fields as $value) {
            if (is_array($value) && count($value) > 0) {
                return true;
            }
            if (! is_array($value) && trim((string) $value) !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * Status timing report for correction / in-review workflow (JSON).
     */
    public function getTaskStatusTiming($task_id)
    {
        if (! auth()->user()->can('project_task.view') && ! auth()->user()->can('project_task.update')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $task = ProjectTask::with('project')->findOrFail($task_id);
            $business_id = (int) request()->session()->get('user.business_id');
            $project = $task->project;

            if (! $project || (int) $project->business_id !== $business_id) {
                return response()->json([
                    'success' => false,
                    'msg' => __('Unauthorized action.'),
                ], 403);
            }

            $util = new ProjectTaskStatusTimingUtil();
            $report = $util->buildReport((int) $task_id);

            return response()->json($report);
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            return response()->json([
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ]);
        }
    }

    /**
     * Persist workflow status transition for timing analytics.
     */
    private function recordTaskStatusLog(int $task_id, ?string $from_status, string $to_status, ?int $changed_by): void
    {
        if (! Schema::hasTable('project_task_status_logs')) {
            return;
        }

        $to_status = trim($to_status);
        if ($to_status === '') {
            return;
        }

        $from_status = $from_status !== null ? trim($from_status) : null;
        if ($from_status === $to_status) {
            return;
        }

        ProjectTaskStatusLog::create([
            'project_task_id' => $task_id,
            'from_status' => $from_status,
            'to_status' => $to_status,
            'changed_at' => Carbon::now(),
            'changed_by' => $changed_by ?: null,
        ]);
    }

    /**
     * Store task attachment in public uploads.
     */
    private function storeTaskFile($file, int $business_id): ?string
    {
        if (empty($file) || ! $file->isValid()) {
            return null;
        }

        $target_dir = public_path('uploads/task_files/' . $business_id);
        if (! is_dir($target_dir)) {
            @mkdir($target_dir, 0775, true);
        }

        $safe_original = preg_replace('/[^A-Za-z0-9\.\-_]/', '_', $file->getClientOriginalName());
        $file_name = time() . '_' . $safe_original;
        $file->move($target_dir, $file_name);

        return 'uploads/task_files/' . $business_id . '/' . $file_name;
    }

    /**
     * Delete task file path from either public uploads or storage/app/public.
     */
    private function deleteTaskFileByPath(string $relative_path): void
    {
        $public_full = public_path(ltrim($relative_path, '/\\'));
        if (file_exists($public_full)) {
            @unlink($public_full);
            return;
        }

        $storage_full = storage_path('app/public/' . ltrim($relative_path, '/\\'));
        if (file_exists($storage_full)) {
            @unlink($storage_full);
        }
    }

    /**
     * Resolve saved task file path from legacy/new locations.
     */
    private function resolveTaskFilePath(string $relative_path): ?string
    {
        $clean = ltrim($relative_path, '/\\');

        $public_full = public_path($clean);
        if (file_exists($public_full)) {
            return $public_full;
        }

        $storage_full = storage_path('app/public/' . $clean);
        if (file_exists($storage_full)) {
            return $storage_full;
        }

        // Legacy records may contain paths like task_files/{business}/{file} served from /storage.
        $legacy_public_storage = public_path('storage/' . $clean);
        if (file_exists($legacy_public_storage)) {
            return $legacy_public_storage;
        }

        return null;
    }

    /**
     * Store ticket attachment in public uploads.
     */
    /**
     * Resolve assigned user id from ticket form (empty = null).
     */
    protected function resolveTicketAssignedToId(Request $request): ?int
    {
        if (! $request->has('assigned_to')) {
            return null;
        }

        $raw = $request->input('assigned_to');
        if ($raw === null || $raw === '') {
            return null;
        }

        return (int) $raw;
    }

    private function storeTicketFile($file, int $business_id): ?string
    {
        if (empty($file) || ! $file->isValid()) {
            return null;
        }

        $target_dir = public_path('uploads/ticket_files/' . $business_id);
        if (! is_dir($target_dir)) {
            @mkdir($target_dir, 0775, true);
        }

        $safe_original = preg_replace('/[^A-Za-z0-9\.\-_]/', '_', $file->getClientOriginalName());
        $file_name = time() . '_' . $safe_original;
        $file->move($target_dir, $file_name);

        return 'uploads/ticket_files/' . $business_id . '/' . $file_name;
    }

    /**
     * Delete ticket file path from either public uploads or storage/app/public.
     */
    private function deleteTicketFileByPath(string $relative_path): void
    {
        $public_full = public_path(ltrim($relative_path, '/\\'));
        if (file_exists($public_full)) {
            @unlink($public_full);
            return;
        }

        $storage_full = storage_path('app/public/' . ltrim($relative_path, '/\\'));
        if (file_exists($storage_full)) {
            @unlink($storage_full);
        }
    }

    /**
     * Resolve saved ticket file path from legacy/new locations.
     */
    private function resolveTicketFilePath(string $relative_path): ?string
    {
        $clean = ltrim($relative_path, '/\\');

        $public_full = public_path($clean);
        if (file_exists($public_full)) {
            return $public_full;
        }

        $storage_full = storage_path('app/public/' . $clean);
        if (file_exists($storage_full)) {
            return $storage_full;
        }

        $legacy_public_storage = public_path('storage/' . $clean);
        if (file_exists($legacy_public_storage)) {
            return $legacy_public_storage;
        }

        return null;
    }

    /**
     * Resolve saved project file path from legacy/new locations.
     */
    private function resolveProjectFilePath(string $relative_path): ?string
    {
        $clean = ltrim($relative_path, '/\\');

        $public_full = public_path($clean);
        if (file_exists($public_full)) {
            return $public_full;
        }

        $storage_full = storage_path('app/public/' . $clean);
        if (file_exists($storage_full)) {
            return $storage_full;
        }

        $legacy_public_storage = public_path('storage/' . $clean);
        if (file_exists($legacy_public_storage)) {
            return $legacy_public_storage;
        }

        return null;
    }

    /**
     * Statuses set manually from edit/dropdown — do not overwrite via task auto-sync.
     */
    private const USER_OVERRIDE_PROJECT_STATUSES = [
        'Complete',
        'On Hold',
        'Cancelled',
        'Overdue',
        'In Progress',
        'Not Started Yet',
    ];

    /**
     * Sync stored project status from current task progress.
     */
    private function syncProjectStatusFromTasks(ProjectChecklist $project): void
    {
        if (! Schema::hasColumn('project_checklists', 'manual_status')) {
            return;
        }

        $project->loadMissing('tasks');
        $calculated = $project->calculateStatusFromTasks();
        $calc_status = (string) ($calculated['status'] ?? 'Incomplete');
        $current = trim((string) ($project->manual_status ?? ''));

        if (in_array($current, self::USER_OVERRIDE_PROJECT_STATUSES, true)) {
            return;
        }

        if ($calc_status === 'Complete' && ($current === '' || $current === 'Incomplete')) {
            $project->manual_status = 'Complete';
            $project->saveQuietly();
        }
    }

    /**
     * Keep project manual status within allowed values.
     */
    private function sanitizeManualProjectStatus($raw_status): ?string
    {
        $status = trim((string) $raw_status);
        if ($status === '' || strtolower($status) === 'auto') {
            return null;
        }

        if (in_array($status, ProjectChecklist::MANUAL_STATUS_OPTIONS, true)) {
            return $status;
        }

        return null;
    }

    /**
     * Check whether user can manually update project status.
     */
    private function canUserUpdateManualProjectStatus(ProjectChecklist $project, User $user, int $business_id): bool
    {
        if ($user->can('project_checklist.update')) {
            return true;
        }

        if ((int) $project->created_by === (int) $user->id) {
            return true;
        }

        if ($user->hasRole('Admin#' . $business_id)) {
            return true;
        }

        return false;
    }

    /**
     * Normalize free-text tags into clean unique tag names.
     */
    private function sanitizeTagNames(array $tag_names): array
    {
        $cleaned = [];
        $seen = [];
        foreach ($tag_names as $raw_tag) {
            $tag = trim((string) $raw_tag);
            if ($tag === '') {
                continue;
            }
            if (mb_strlen($tag) > 80) {
                $tag = mb_substr($tag, 0, 80);
            }
            $normalized = mb_strtolower($tag);
            if (isset($seen[$normalized])) {
                continue;
            }
            $seen[$normalized] = true;
            $cleaned[] = $tag;
        }

        return array_values($cleaned);
    }

    /**
     * Normalize task date+time values from mixed UI formats to Y-m-d H:i:s.
     */
    private function normalizeTaskDateTime($raw_date): ?string
    {
        $value = trim((string) $raw_date);
        if ($value === '') {
            return null;
        }

        try {
            $normalized = $this->commonUtil->uf_date($value, true);
            if (! empty($normalized)) {
                return $normalized;
            }
        } catch (\Throwable $e) {
            // Fall through to explicit format parsing.
        }

        $time_24 = 'H:i';
        $time_12 = 'h:i A';
        $date_formats = ['d/m/Y', 'd-m-Y', 'Y-m-d', 'm/d/Y', 'm-d-Y'];
        foreach ($date_formats as $date_format) {
            foreach ([$time_24, $time_12] as $time_format) {
                try {
                    return Carbon::createFromFormat($date_format.' '.$time_format, $value)->format('Y-m-d H:i:s');
                } catch (\Throwable $e) {
                    // Try next format.
                }
            }
            try {
                return Carbon::createFromFormat($date_format, $value)->startOfDay()->format('Y-m-d H:i:s');
            } catch (\Throwable $e) {
                // Try next format.
            }
        }

        try {
            return Carbon::parse($value)->format('Y-m-d H:i:s');
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Normalize project date values from mixed UI formats to Y-m-d.
     */
    private function normalizeProjectDate($raw_date): ?string
    {
        $value = trim((string) $raw_date);
        if ($value === '') {
            return null;
        }

        try {
            $normalized = $this->commonUtil->uf_date($value);
            return ! empty($normalized) ? $normalized : null;
        } catch (\Throwable $e) {
            // Fall through to explicit format parsing.
        }

        $formats = ['d/m/Y', 'd-m-Y', 'Y-m-d', 'm/d/Y', 'm-d-Y'];
        foreach ($formats as $format) {
            try {
                return Carbon::createFromFormat($format, $value)->format('Y-m-d');
            } catch (\Throwable $e) {
                // Try next format.
            }
        }

        try {
            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Resolve existing tags or create missing ones, then return IDs.
     */
    private function resolveOrCreateProjectTagIds(int $business_id, array $tag_names): array
    {
        $tag_names = $this->sanitizeTagNames($tag_names);
        if (empty($tag_names)) {
            return [];
        }

        $tag_ids = [];
        foreach ($tag_names as $tag_name) {
            $tag = ProjectTaskTag::where('business_id', $business_id)
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($tag_name)])
                ->first();

            if (! $tag) {
                $tag = ProjectTaskTag::create([
                    'business_id' => $business_id,
                    'name' => $tag_name,
                    'color' => $this->pickUniqueTagColor($business_id),
                ]);
            }
            $tag_ids[] = (int) $tag->id;
        }

        return array_values(array_unique($tag_ids));
    }

    /**
     * Assign a color that is as unique as possible per business.
     */
    private function pickUniqueTagColor(int $business_id): string
    {
        $palette = [
            '#f39c12', '#00a65a', '#00c0ef', '#605ca8', '#dd4b39',
            '#39cccc', '#3c8dbc', '#D81B60', '#ff851b', '#2ecc71',
            '#9b59b6', '#34495e', '#16a085', '#27ae60', '#2980b9',
            '#8e44ad', '#2c3e50', '#f1c40f', '#e67e22', '#e74c3c',
        ];
        $used_colors = ProjectTaskTag::where('business_id', $business_id)
            ->pluck('color')
            ->filter()
            ->map(function ($c) {
                return strtolower(trim((string) $c));
            })
            ->unique()
            ->values()
            ->all();

        foreach ($palette as $color) {
            if (! in_array(strtolower($color), $used_colors, true)) {
                return $color;
            }
        }

        return $palette[array_rand($palette)];
    }

    /**
     * Ensure each tag gets a unique chart color where possible.
     *
     * @param \Illuminate\Support\Collection $tag_rows
     * @return array<int, string>
     */
    private function resolveUniqueTagChartColors($tag_rows): array
    {
        $palette = [
            '#3c8dbc', '#00a65a', '#f39c12', '#dd4b39', '#605ca8', '#001f3f',
            '#39cccc', '#d81b60', '#ff851b', '#00c0ef', '#2ecc71', '#9b59b6',
            '#34495e', '#16a085', '#27ae60', '#2980b9', '#8e44ad', '#2c3e50',
            '#f1c40f', '#e67e22', '#e74c3c', '#1abc9c', '#7f8c8d', '#c0392b',
            '#2c82c9', '#f3722c', '#577590', '#4d908e', '#43aa8b', '#f9844a',
        ];

        $used = [];
        $resolved = [];
        foreach ($tag_rows as $row) {
            $row_id = (int) ($row->id ?? 0);
            if ($row_id <= 0) {
                continue;
            }

            $db_color = strtolower(trim((string) ($row->color ?? '')));
            if ($db_color !== '' && ! in_array($db_color, $used, true)) {
                $resolved[$row_id] = $db_color;
                $used[] = $db_color;
                continue;
            }

            $picked = null;
            foreach ($palette as $color) {
                $color_lc = strtolower($color);
                if (! in_array($color_lc, $used, true)) {
                    $picked = $color;
                    break;
                }
            }
            if ($picked === null) {
                $picked = $palette[array_rand($palette)];
            }
            $resolved[$row_id] = $picked;
            $used[] = strtolower($picked);
        }

        return $resolved;
    }

    /**
     * Sync project observer users from request input.
     */
    private function syncProjectObservers(ProjectChecklist $project, Request $request): void
    {
        if (! Schema::hasTable('project_checklist_observer')) {
            return;
        }

        $observer_users = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('observer_users', [])))));
        $project->observers()->sync($observer_users);
    }

    /**
     * Send project update email after the HTTP response (email failure must not block saves).
     */
    private function deferProjectUpdateEmail(ProjectChecklist $project, string $template_for, array $template_data = [], ?ProjectTask $task = null): void
    {
        $project_id = (int) $project->id;
        $task_id = $task ? (int) $task->id : null;

        if ($this->dispatchProjectUpdateEmailBackground($project_id, $task_id, $template_for, $template_data)) {
            return;
        }

        $controller = $this;

        \App\Utils\NotificationUtil::runAfterResponse(function () use ($controller, $project_id, $task_id, $template_for, $template_data) {
            $project = ProjectChecklist::find($project_id);
            if (! $project) {
                return;
            }
            $task = $task_id ? ProjectTask::find($task_id) : null;
            $controller->sendProjectUpdateEmailToAssignedUsers($project, $template_for, $template_data, $task);
        });
    }

    /**
     * Dispatch project update email in a detached background PHP CLI process so HTTP requests return immediately.
     */
    private function dispatchProjectUpdateEmailBackground(int $project_id, ?int $task_id, string $template_for, array $template_data): bool
    {
        if (! function_exists('popen') || ! function_exists('pclose')) {
            return false;
        }

        $isWindows = DIRECTORY_SEPARATOR === '\\';
        $phpBin = null;
        $candidates = [];
        if (defined('PHP_BINARY') && PHP_BINARY !== '') {
            $base = strtolower(basename(PHP_BINARY));
            if ($base === 'php.exe' || $base === 'php') {
                $candidates[] = PHP_BINARY;
            }
        }
        $iniFile = php_ini_loaded_file();
        if (! empty($iniFile)) {
            $candidates[] = dirname($iniFile).DIRECTORY_SEPARATOR.($isWindows ? 'php.exe' : 'php');
        }
        if ($isWindows) {
            $candidates[] = 'C:\\xampp\\php\\php.exe';
        }
        foreach ($candidates as $cand) {
            if (! empty($cand) && @is_file($cand)) {
                $phpBin = $cand;
                break;
            }
        }
        if (! $phpBin) {
            return false;
        }

        $payloadB64 = base64_encode(json_encode([
            'project_id' => $project_id,
            'task_id' => $task_id,
            'template_for' => $template_for,
            'template_data' => $template_data,
        ]));

        $artisan = base_path('artisan');
        if ($isWindows) {
            $cmd = 'start /B "" "'.$phpBin.'" "'.$artisan.'" project:send-update-email '.$payloadB64.' > NUL 2>&1';
        } else {
            $cmd = escapeshellarg($phpBin).' '.escapeshellarg($artisan).' project:send-update-email '.escapeshellarg($payloadB64).' > /dev/null 2>&1 &';
        }

        $handle = @popen($cmd, 'r');
        if ($handle === false) {
            return false;
        }
        @pclose($handle);

        return true;
    }

    /**
     * Send project update email to all assigned users.
     */
    public function sendProjectUpdateEmailToAssignedUsers(ProjectChecklist $project, string $template_for, array $template_data = [], ?ProjectTask $task = null): void
    {
        try {
            (new NotificationUtil())->configureEmail();

            $emails = $project->users()
                ->whereNotNull('users.email')
                ->where('users.email', '!=', '')
                ->pluck('users.email')
                ->toArray();

            $observer_emails = $project->observers()
                ->whereNotNull('users.email')
                ->where('users.email', '!=', '')
                ->pluck('users.email')
                ->toArray();
            $emails = array_merge($emails, $observer_emails);

            if ($task) {
                $task_emails = $task->users()
                    ->whereNotNull('users.email')
                    ->where('users.email', '!=', '')
                    ->pluck('users.email')
                    ->toArray();
                $emails = array_merge($emails, $task_emails);
            }

            $emails = array_values(array_unique(array_filter($emails)));

            if ($task && ! empty($emails)) {
                $task->loadMissing('users');
                $assignedTaskUserIds = $task->users->pluck('id')->map(function ($id) {
                    return (int) $id;
                })->all();
                if (! empty($task->user_id)) {
                    $assignedTaskUserIds[] = (int) $task->user_id;
                }
                $assignedTaskUserIds = array_unique($assignedTaskUserIds);

                $recipientUsers = \App\User::whereIn('email', $emails)->get();
                $filteredEmails = [];
                foreach ($recipientUsers as $recipientUser) {
                    $isAdminRecipient = $recipientUser->can('superadmin')
                        || $recipientUser->hasRole('Admin#' . $project->business_id)
                        || $recipientUser->roles()->where('name', 'like', 'Admin#%')->exists();

                    if (! $isAdminRecipient && $recipientUser->can('project_checklist.view_my_assigned_tasks')) {
                        if (! in_array((int) $recipientUser->id, $assignedTaskUserIds, true)) {
                            continue;
                        }
                    }
                    $filteredEmails[] = $recipientUser->email;
                }
                $emails = array_values(array_unique(array_filter($filteredEmails)));
            }

            if (empty($emails)) {
                return;
            }
            $subject = '[Project Update] '.($template_data['event_type'] ?? 'Update');
            $body = 'Project update notification.';
            $template = \App\NotificationTemplate::getTemplate((int) $project->business_id, $template_for);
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

            foreach ($emails as $email) {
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
                    \Log::warning('Project update email failed for recipient: '.$e->getMessage(), [
                        'project_id' => $project->id ?? null,
                        'email' => $email,
                        'template_for' => $template_for,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('Project update email failed: '.$e->getMessage(), [
                'project_id' => $project->id ?? null,
                'template_for' => $template_for,
            ]);
        }
    }
}

