@extends('layouts.app')
@section('title', __('All Tasks'))
@section('css')
<style>
    .task-status-badge {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 600;
    }
    .task-status-badge.completed {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }
    .task-status-badge.pending {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }
</style>
@endsection

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1>@lang('All Tasks')
        <small>@lang('List of tasks across projects')</small>
    </h1>
    
</section>

<!-- Main content -->
<section class="content">
    @component('components.widget', ['class' => 'box-primary', 'title' => __('Tasks')])
        @slot('tool')
            <div class="box-tools">
                <a href="{{ route('project-tasks.export-excel') }}" id="download_tasks_excel_btn" class="btn btn-success btn-sm">
                    <i class="fa fa-download"></i> @lang('Download Task List')
                </a>
            </div>
        @endslot
        <div class="row">
            <div class="col-md-3">
                <div class="form-group">
                    <label>@lang('Project')</label>
                    <select id="filter_project" class="form-control">
                        <option value="">@lang('All')</option>
                        @foreach($projects as $proj)
                            <option value="{{ $proj->project_name }}">{{ $proj->project_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label>@lang('Status')</label>
                    <select id="filter_status" class="form-control">
                        <option value="">@lang('All')</option>
                        <option value="{{ __('Completed') }}">@lang('Completed')</option>
                        <option value="{{ __('Pending') }}">@lang('Pending')</option>
                    </select>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label>@lang('Assign To')</label>
                    <select id="filter_assign_to" class="form-control">
                        <option value="">@lang('All')</option>
                        @foreach(($task_users ?? collect()) as $uid => $uname)
                            <option value="{{ $uname }}">{{ $uname }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label>@lang('Department')</label>
                    <select id="filter_department" class="form-control">
                        <option value="">All Departments</option>
                        @foreach(\App\Category::where('business_id', session('user.business_id'))->where('category_type', 'hrm_department')->pluck('name', 'id') as $dept_id => $dept_name)
                            <option value="{{ $dept_id }}">{{ $dept_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="tasks_table">
                <thead>
                    <tr>
                        <th>@lang('Task Code')</th>
                        <th>@lang('Project')</th>
                        <th>@lang('Task')</th>
                        <th>@lang('Status')</th>
                        <th>@lang('Assign To')</th>
                        <th>@lang('Remark')</th>
                                                <th>@lang('Created At')</th>
                                                <th>@lang('Actions')</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tasks->get() as $task)
                        <tr data-department_id="{{ $task->project ? ($task->project->department_id ?? '') : '' }}">
                            <td><span class="label label-primary">{{ $task->task_code }}</span></td>
                            <td>
                                @if($task->project)
                                    <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'show'], [$task->project->id]) }}">
                                        {{ $task->project->project_name }}
                                    </a>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $task->task_name }}</td>
                            <td>
                                <span class="task-status-badge {{ $task->status ? 'completed' : 'pending' }}">
                                    {{ $task->status ? __('Completed') : __('Pending') }}
                                </span>
                            </td>
                            <td>
                                {{ optional($task->assignedUser)->user_full_name
                                    ?? trim((optional($task->assignedUser)->surname ?? '') . ' ' . (optional($task->assignedUser)->first_name ?? '') . ' ' . (optional($task->assignedUser)->last_name ?? ''))
                                    ?: '-' }}
                            </td>
                            <td>{{ $task->remark }}</td>
                            <td>{{ $task->created_at->format('d/m/Y H:i') }}</td>
                                                        <td>
                                                                <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'showTaskView'], [$task->id]) }}" class="btn btn-xs btn-info" title="@lang('Task view')">
                                                                        <i class="fa fa-list-alt"></i>
                                                                </a>
                                                                @if($task->project)
                                                                        <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'show'], [$task->project->id]) }}" class="btn btn-xs btn-default" title="@lang('View Project')">
                                                                                <i class="fa fa-folder-open"></i> @lang('View Project')
                                                                        </a>
                                                                @endif

                                                                @php
                                                                        $canEdit = false;
                                                                        // Check if user is admin
                                                                        if (auth()->user()->hasRole('Admin#'.session('business.id'))) {
                                                                                $canEdit = true;
                                                                        }
                                                                        // Check if user is project lead
                                                                        elseif ($task->project && $task->project->project_lead_id == auth()->user()->id) {
                                                                                $canEdit = true;
                                                                        }
                                                                @endphp

                                                                @if($canEdit)
                                                                        <button type="button" class="btn btn-xs btn-primary edit-task" 
                                                                                data-id="{{ $task->id }}" 
                                                                                data-name="{{ htmlspecialchars($task->task_name, ENT_QUOTES, 'UTF-8') }}" 
                                                                                data-remark="{{ htmlspecialchars($task->remark, ENT_QUOTES, 'UTF-8') }}" 
                                                                                data-status="{{ $task->status ? 1 : 0 }}"
                                                                                data-project_id="{{ $task->project ? $task->project->id : '' }}"
                                                                                title="@lang('Edit Task')">
                                                                                <i class="fa fa-edit"></i>
                                                                        </button>
                                                                @endif

                                                                @if(auth()->user()->hasRole('Admin#'.session('business.id')))
                                                                        <button type="button" class="btn btn-xs btn-danger delete-task" data-id="{{ $task->id }}" title="@lang('Delete Task')">
                                                                                <i class="fa fa-trash"></i>
                                                                        </button>
                                                                @endif
                                                        </td>
                                                </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endcomponent
</section>

<!-- Edit Task Modal -->
<div class="modal fade" id="editTaskModal" tabindex="-1" role="dialog" aria-labelledby="editTaskModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="editTaskModalLabel">@lang('Edit Task')</h4>
            </div>
            <form id="edit_task_form">
                <div class="modal-body">
                    <input type="hidden" name="task_id" id="edit_task_id">

                    <div class="form-group">
                        <label for="edit_task_name">@lang('Task')</label>
                        <input type="text" class="form-control" name="task_name" id="edit_task_name" required>
                    </div>

                    <div class="form-group">
                        <label for="edit_task_remark">@lang('Remark')</label>
                        <textarea class="form-control" name="remark" id="edit_task_remark"></textarea>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.cancel')</button>
                    <button type="submit" class="btn btn-primary">@lang('messages.save')</button>
                </div>
            </form>
        </div>
    </div>
</div>

    @push('js')
<script>
    $(document).ready(function() {
        // Initialize DataTable
        var tasksTable = $('#tasks_table').DataTable({
            // client-side table as data already rendered
            processing: true,
            // Created At column (index 5) newest first
            order: [[6, 'desc']]
        });

        // Department filter via DataTable custom search
        $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
            if (settings.nTable.id !== 'tasks_table') {
                return true;
            }
            var deptVal = $('#filter_department').val();
            if (!deptVal) {
                return true;
            }
            var rowNode = tasksTable.row(dataIndex).node();
            var rowDept = $(rowNode).data('department_id') || '';
            return String(rowDept) === String(deptVal);
        });

        // Filter by project, status, assign_to, and department
        $('#filter_project, #filter_status, #filter_assign_to, #filter_department').on('change', function() {
            var projVal = $('#filter_project').val();
            var statusVal = $('#filter_status').val();
            var assignVal = $('#filter_assign_to').val();

            // Project is column 1, Status is column 3, Assign To is column 4
            tasksTable
                .column(1).search(projVal)
                .column(3).search(statusVal)
                .column(4).search(assignVal)
                .draw();
        });

        // Open edit modal and populate
        $(document).on('click', '.edit-task', function(e) {
            e.preventDefault();
            
            var id = $(this).data('id');
            var projectId = $(this).data('project_id');
            
            $('#edit_task_id').val(id);
            $('#edit_task_name').val($(this).data('name'));
            $('#edit_task_remark').val($(this).data('remark'));
            
            // Store project_id for edit form
            $('#edit_task_form').data('project_id', projectId);
            
            $('#editTaskModal').modal('show');
        });

        // Submit edit form via AJAX
        $('#edit_task_form').on('submit', function(e) {
            e.preventDefault();
            var id = $('#edit_task_id').val();
            var data = {
                task_name: $('#edit_task_name').val(),
                remark: $('#edit_task_remark').val(),
                _token: $('meta[name="csrf-token"]').attr('content')
            };

            $.ajax({
                method: 'POST',
                url: '/project-tasks/' + id + '/update',
                data: data,
                success: function(result) {
                    if (result.success) {
                        toastr.success(result.msg);
                        // reload page to refresh table
                        location.reload();
                    } else {
                        toastr.error(result.msg || '@lang("messages.something_went_wrong")');
                    }
                },
                error: function(xhr) {
                    toastr.error('@lang("messages.something_went_wrong")');
                }
            });
        });

        // Sync active filters to Download Task List button
        function updateTasksDownloadUrl() {
            var baseUrl = '{{ route("project-tasks.export-excel") }}';
            var params = $.param({
                project_name: $('#filter_project').val() || '',
                status: $('#filter_status').val() || '',
                assign_to: $('#filter_assign_to').val() || ''
            });
            $('#download_tasks_excel_btn').attr('href', baseUrl + '?' + params);
        }
        $('#filter_project, #filter_status, #filter_assign_to').on('change', updateTasksDownloadUrl);
        updateTasksDownloadUrl();

        // Delete task
        $(document).on('click', '.delete-task', function() {
            var id = $(this).data('id');
            swal({
                title: LANG.sure,
                text: LANG.confirm_delete,
                icon: 'warning',
                buttons: true,
                dangerMode: true,
            }).then((willDelete) => {
                if (willDelete) {
                    $.ajax({
                        method: 'DELETE',
                        url: '/project-tasks/' + id,
                        data: { _token: $('meta[name="csrf-token"]').attr('content') },
                        success: function(result) {
                            if (result.success) {
                                toastr.success(result.msg);
                                location.reload();
                            } else {
                                toastr.error(result.msg || LANG.something_went_wrong);
                            }
                        },
                        error: function() {
                            toastr.error(LANG.something_went_wrong);
                        }
                    });
                }
            });
        });
    });
</script>
@endpush

@endsection
