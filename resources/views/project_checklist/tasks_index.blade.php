@extends('layouts.app')
@section('title', __('All Tasks'))

@section('css')
<style>
    .all-tasks-scope-pill {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 600;
        background: #e8f4fd;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
        margin-left: 8px;
        vertical-align: middle;
    }
    .all-tasks-table th {
        white-space: nowrap;
    }
    #project_tasks_table td {
        vertical-align: middle;
    }
</style>
@endsection

@section('content')

<section class="content-header">
    <h1>@lang('All Tasks')
        <small>@lang('Tasks scoped to your role permissions')</small>
        @php
            $scopeLabels = [
                'assigned' => __('Scope: Only My Assigned Tasks'),
                'assigned_and_created' => __('Scope: My Tasks & Created By Me'),
                'project' => __('Scope: My Project Tasks'),
                'location' => __('Scope: My Location Tasks'),
                'all' => __('Scope: All Business Tasks'),
            ];
            $scopeText = $scopeLabels[$taskScopeMode ?? 'assigned'] ?? __('Scope: Only My Assigned Tasks');
        @endphp
        <span class="all-tasks-scope-pill">{{ $scopeText }}</span>
    </h1>
</section>

<section class="content">
    @component('components.widget', ['class' => 'box-primary', 'title' => __('All Tasks')])
        @slot('tool')
            <div class="box-tools" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                @if(!empty($can_export))
                    <a href="{{ route('project-tasks.export-excel') }}" id="download_tasks_excel_btn" class="btn btn-success btn-sm">
                        <i class="fa fa-download"></i> @lang('Download Task List')
                    </a>
                @endif
                @can('project_task.create')
                    <a href="#global-add-task" class="btn btn-primary btn-sm">
                        <i class="fa fa-plus"></i> @lang('Add Task')
                    </a>
                @endcan
            </div>
        @endslot

        <!-- Filters -->
        <div class="row" style="margin-bottom: 15px;">
            <div class="col-md-2 col-sm-4">
                <div class="form-group">
                    <label for="entries_per_page">@lang('Show entries per page'):</label>
                    <select id="entries_per_page" class="form-control">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                        <option value="250">250</option>
                        <option value="500">500</option>
                    </select>
                </div>
            </div>

            <div class="col-md-2 col-sm-4">
                <div class="form-group">
                    <label for="filter_project">@lang('Project'):</label>
                    <select id="filter_project" class="form-control">
                        <option value="">@lang('All Projects')</option>
                        @foreach($projects as $proj)
                            <option value="{{ $proj->id }}" {{ (int) ($preselectedProjectId ?? 0) === (int) $proj->id ? 'selected' : '' }}>
                                {{ $proj->project_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="col-md-2 col-sm-4">
                <div class="form-group">
                    <label for="filter_status">@lang('Status'):</label>
                    <select id="filter_status" class="form-control">
                        <option value="">@lang('All Statuses')</option>
                        <option value="complete" {{ ($preselectedStatus ?? '') === 'completed' || ($preselectedStatus ?? '') === 'complete' ? 'selected' : '' }}>@lang('Complete')</option>
                        <option value="incomplete" {{ ($preselectedStatus ?? '') === 'incompleted' || ($preselectedStatus ?? '') === 'incomplete' ? 'selected' : '' }}>@lang('Incomplete')</option>
                        <option value="inprogress" {{ ($preselectedStatus ?? '') === 'in_progress' || ($preselectedStatus ?? '') === 'inprogress' ? 'selected' : '' }}>Inprogress</option>
                        <option value="in_review" {{ ($preselectedStatus ?? '') === 'in_review' ? 'selected' : '' }}>In review</option>
                        <option value="correction_needed" {{ ($preselectedStatus ?? '') === 'correction_needed' ? 'selected' : '' }}>Correction Needed</option>
                        <option value="to_be_tested" {{ ($preselectedStatus ?? '') === 'to_be_tested' ? 'selected' : '' }}>To Be tested</option>
                        <option value="cancelled" {{ ($preselectedStatus ?? '') === 'cancelled' ? 'selected' : '' }}>Canclled</option>
                    </select>
                </div>
            </div>

            <div class="col-md-2 col-sm-4">
                <div class="form-group">
                    <label for="filter_priority">@lang('Priority'):</label>
                    <select id="filter_priority" class="form-control">
                        <option value="">@lang('All Priorities')</option>
                        <option value="urgent">@lang('Urgent')</option>
                        <option value="high">@lang('High')</option>
                        <option value="medium">@lang('Medium')</option>
                        <option value="low">@lang('Low')</option>
                    </select>
                </div>
            </div>

            <div class="col-md-2 col-sm-4">
                <div class="form-group">
                    <label for="filter_tag">@lang('Tag'):</label>
                    <select id="filter_tag" class="form-control">
                        <option value="">@lang('All Tags')</option>
                        @foreach(($task_tags_for_filter ?? []) as $tag_id => $tag_name)
                            <option value="{{ $tag_id }}">{{ $tag_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @if(($taskScopeMode ?? 'assigned') !== 'assigned')
                <div class="col-md-2 col-sm-4">
                    <div class="form-group">
                        <label for="filter_assign_to">@lang('Assign To'):</label>
                        <select id="filter_assign_to" class="form-control">
                            <option value="">@lang('All Users')</option>
                            @foreach(($task_users ?? collect()) as $uid => $uname)
                                <option value="{{ $uid }}">{{ $uname }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            @endif

            <div class="col-md-2 col-sm-4">
                <div class="form-group">
                    <label for="filter_department">@lang('Department'):</label>
                    <select id="filter_department" class="form-control">
                        <option value="">@lang('All Departments')</option>
                        @foreach(($departments ?? []) as $dept_id => $dept_name)
                            <option value="{{ $dept_id }}">{{ $dept_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="col-md-2 col-sm-4">
                <div class="form-group">
                    <label>&nbsp;</label>
                    <div>
                        <button type="button" id="clear_all_task_filters" class="btn btn-default btn-sm">
                            <i class="fa fa-times"></i> @lang('Clear')
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-striped all-tasks-table" id="project_tasks_table" style="width:100%;">
                <thead>
                    <tr>
                        <th>@lang('Task Code')</th>
                        <th>@lang('Project')</th>
                        <th>@lang('Task Name')</th>
                        <th>@lang('Status')</th>
                        <th>@lang('Priority')</th>
                        <th>@lang('Start Date')</th>
                        <th>@lang('End Date')</th>
                        <th>@lang('Due Date')</th>
                        <th>@lang('Assign To')</th>
                        <th>@lang('Department')</th>
                        <th>@lang('Task-Update')</th>
                        <th>@lang('Task Description')</th>
                        <th>@lang('Timeline')</th>
                        <th>@lang('Document')</th>
                        <th>@lang('Status Timing')</th>
                        <th>@lang('Action')</th>
                    </tr>
                </thead>
            </table>
        </div>
    @endcomponent
</section>

@if(!empty($can_edit_tasks))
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
                        <label>@lang('Project')</label>
                        <input type="text" class="form-control" id="edit_task_project_name" readonly>
                    </div>

                    <div class="form-group">
                        <label for="edit_task_name">@lang('Task Name'):*</label>
                        <input type="text" class="form-control" name="task_name" id="edit_task_name" required>
                    </div>

                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="edit_task_priority">@lang('Priority')</label>
                                <select class="form-control" name="priority" id="edit_task_priority">
                                    <option value="low">@lang('Low')</option>
                                    <option value="medium">@lang('Medium')</option>
                                    <option value="high">@lang('High')</option>
                                    <option value="urgent">@lang('Urgent')</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="edit_task_due_date">@lang('Due Date')</label>
                                <input type="date" class="form-control" name="due_date" id="edit_task_due_date">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="edit_task_remark">@lang('Task Description')</label>
                        <textarea class="form-control" name="remark" id="edit_task_remark" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.cancel')</button>
                    <button type="submit" class="btn btn-primary" id="edit_task_save_btn">@lang('messages.save')</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<!-- Task status timing modal -->
<div class="modal fade" id="taskStatusTimingModal" tabindex="-1" role="dialog" aria-labelledby="taskStatusTimingModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="taskStatusTimingModalLabel">@lang('Status Timing')</h4>
            </div>
            <div class="modal-body" id="task_status_timing_modal_body">
                <p class="text-center text-muted"><i class="fa fa-spinner fa-spin"></i> @lang('Loading...')</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.close')</button>
            </div>
        </div>
    </div>
</div>

<!-- Add Comment Modal -->
<div class="modal fade" id="addCommentModal" tabindex="-1" role="dialog" aria-labelledby="addCommentModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="addCommentModalLabel">@lang('Add Task Comment')</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <div id="comments-container" style="max-height: 300px; overflow-y: auto; margin-bottom: 20px; border: 1px solid #ddd; padding: 15px; border-radius: 5px;">
                            <p class="text-center text-muted">@lang('Loading comments...')</p>
                        </div>
                    </div>
                </div>
                {!! Form::open(['url' => '', 'method' => 'post', 'id' => 'add_comment_form', 'enctype' => 'multipart/form-data']) !!}
                    <input type="hidden" name="task_id" id="comment_task_id">
                    <div class="form-group">
                        {!! Form::label('comment', __('Day by Day Progress / Comment') . ':*') !!}
                        {!! Form::textarea('comment', null, ['class' => 'form-control', 'required', 'rows' => 4, 'placeholder' => __('Enter your progress update or comment...')]) !!}
                    </div>
                    <div class="form-group">
                        {!! Form::label('document', __('Attach Document') . ' (Optional)') !!}
                        {!! Form::file('document', ['class' => 'form-control', 'accept' => '.pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png']) !!}
                        <small class="help-block">@lang('Maximum file size: 10MB. Allowed formats: PDF, DOC, DOCX, XLS, XLSX, JPG, JPEG, PNG')</small>
                    </div>
                {!! Form::close() !!}
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.cancel')</button>
                <button type="button" class="btn btn-primary" id="submit_comment_btn">@lang('messages.save')</button>
            </div>
        </div>
    </div>
</div>

<!-- Timeline View Modal -->
<div class="modal fade" id="timelineModal" tabindex="-1" role="dialog" aria-labelledby="timelineModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="timelineModalLabel">@lang('Task Timeline')</h4>
            </div>
            <div class="modal-body">
                <div id="timeline-container">
                    <p class="text-center text-muted">@lang('Loading timeline...')</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.close')</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('javascript')
<script type="text/javascript">
$(document).ready(function() {
    var canExport = {{ !empty($can_export) ? 'true' : 'false' }};
    var canEditTasks = {{ !empty($can_edit_tasks) ? 'true' : 'false' }};

    function escapeHtml(str) {
        return $('<div>').text(str == null ? '' : String(str)).html();
    }

    function safeErrorMessage(resp, fallback) {
        if (resp && resp.msg) return String(resp.msg);
        return fallback || @json(__('messages.something_went_wrong'));
    }

    var exportBodyFormatter = function(data, row, column) {
        if (column === 3) {
            var $w = $('<div>').html(data);
            var sel = $w.find('select option:selected').text();
            if (sel) {
                var badges = $w.find('.label').map(function() { return $(this).text().trim(); }).get().join(', ');
                return badges ? (sel + ' (' + badges + ')') : sel;
            }
        }
        return $('<div>').html(data).text().trim();
    };

    var dtButtons = canExport ? [
        {
            extend: 'excelHtml5',
            title: 'All Tasks',
            filename: 'all_tasks',
            exportOptions: {
                columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11],
                format: { body: exportBodyFormatter }
            }
        },
        {
            extend: 'csvHtml5',
            title: 'All Tasks',
            filename: 'all_tasks',
            exportOptions: {
                columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11],
                format: { body: exportBodyFormatter }
            }
        }
    ] : [];

    window.project_tasks_table = $('#project_tasks_table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('project-tasks.index') }}",
            type: 'GET',
            data: function(d) {
                d.project_id = $('#filter_project').val() || '';
                d.status_filter = $('#filter_status').val() || '';
                d.priority_filter = $('#filter_priority').val() || '';
                d.tag_id = $('#filter_tag').val() || '';
                d.user_filter = $('#filter_assign_to').length ? ($('#filter_assign_to').val() || '') : '';
                d.department_id = $('#filter_department').val() || '';
            },
            error: function(xhr) {
                if (xhr && (xhr.status === 0 || xhr.statusText === 'abort')) {
                    return;
                }
                toastr.error(@json(__('Unable to load tasks. Please refresh and try again.')));
            }
        },
        columns: [
            { data: 'sr_no', name: 'project_tasks.id', orderable: true, searchable: true },
            { data: 'project_name', name: 'project_name', orderable: false, searchable: false },
            { data: 'task_name', name: 'project_tasks.task_name', orderable: true, searchable: true },
            { data: 'status', name: 'status', orderable: false, searchable: false },
            { data: 'priority', name: 'project_tasks.priority', orderable: true, searchable: false },
            { data: 'start_date', name: 'project_tasks.start_date', orderable: true, searchable: false },
            { data: 'end_date', name: 'project_tasks.end_date', orderable: true, searchable: false },
            { data: 'due_date', name: 'project_tasks.due_date', orderable: true, searchable: false },
            { data: 'user_name', name: 'user_name', orderable: false, searchable: false },
            { data: 'department', name: 'department', orderable: false, searchable: false },
            { data: 'task_update', name: 'task_update', orderable: false, searchable: false },
            { data: 'remark', name: 'project_tasks.remark', orderable: false, searchable: true },
            { data: 'timeline', name: 'timeline', orderable: false, searchable: false },
            { data: 'file', name: 'file', orderable: false, searchable: false },
            { data: 'status_timing', name: 'status_timing', orderable: false, searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ],
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100, 250, 500],
        order: [],
        dom: canExport ? 'Blfrtip' : 'lfrtip',
        buttons: dtButtons,
        drawCallback: function() {
            $('#project_tasks_table .task-workflow-status').each(function() {
                $(this).data('previous', $(this).val());
            });
        },
        language: {
            processing: 'Loading tasks...',
            lengthMenu: 'Show _MENU_ tasks per page',
            info: 'Showing _START_ to _END_ of _TOTAL_ tasks',
            infoEmpty: 'No tasks available',
            infoFiltered: '(filtered from _MAX_ total tasks)',
            search: 'Search tasks:'
        }
    });

    function syncExportUrl() {
        var $btn = $('#download_tasks_excel_btn');
        if (!$btn.length) return;
        var baseUrl = @json(route('project-tasks.export-excel'));
        var params = $.param({
            project_id: $('#filter_project').val() || '',
            status_filter: $('#filter_status').val() || '',
            priority_filter: $('#filter_priority').val() || '',
            tag_id: $('#filter_tag').val() || '',
            user_filter: $('#filter_assign_to').length ? ($('#filter_assign_to').val() || '') : '',
            department_id: $('#filter_department').val() || ''
        });
        $btn.attr('href', baseUrl + '?' + params);
    }

    $('#entries_per_page').on('change', function() {
        window.project_tasks_table.page.len(parseInt($(this).val(), 10) || 10).draw();
    });

    window.project_tasks_table.on('length.dt', function(e, settings, len) {
        $('#entries_per_page').val(len);
    });

    $('#filter_project, #filter_status, #filter_priority, #filter_tag, #filter_assign_to, #filter_department').on('change', function() {
        syncExportUrl();
        window.project_tasks_table.draw();
    });

    $('#clear_all_task_filters').on('click', function() {
        $('#filter_project, #filter_status, #filter_priority, #filter_tag, #filter_department').val('');
        if ($('#filter_assign_to').length) {
            $('#filter_assign_to').val('');
        }
        window.project_tasks_table.search('');
        syncExportUrl();
        window.project_tasks_table.draw();
    });

    syncExportUrl();

    // Status dropdown change
    $(document).on('focus', '.task-workflow-status', function() {
        $(this).data('previous', $(this).val());
    });

    $(document).on('change', '.task-workflow-status', function() {
        var dropdown = $(this);
        var taskId = dropdown.data('task-id');
        var prev = dropdown.data('previous');

        if (!canEditTasks || dropdown.is(':disabled')) {
            if (prev !== undefined) dropdown.val(prev);
            toastr.error(@json(__('You do not have permission to update this task.')));
            return;
        }

        var workflowStatus = dropdown.val();
        var remark = $('.task-remark[data-task-id="' + taskId + '"]').val();

        $.ajax({
            url: '{{ url("project-tasks") }}/' + taskId + '/update',
            method: 'POST',
            data: {
                workflow_status: workflowStatus,
                remark: remark,
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response && response.success) {
                    toastr.success(response.msg);
                    dropdown.data('previous', workflowStatus);
                    window.project_tasks_table.ajax.reload(null, false);
                } else {
                    if (prev !== undefined) dropdown.val(prev);
                    toastr.error(safeErrorMessage(response));
                }
            },
            error: function(xhr) {
                if (prev !== undefined) dropdown.val(prev);
                var msg = xhr.responseJSON && xhr.responseJSON.msg ? xhr.responseJSON.msg : @json(__('messages.something_went_wrong'));
                toastr.error(msg);
            }
        });
    });

    // Inline remark blur save
    $(document).on('focus', '.task-remark', function() {
        $(this).data('orig-remark', $(this).val());
    });

    $(document).on('blur', '.task-remark', function() {
        if (!canEditTasks || $(this).prop('readonly')) {
            return;
        }
        var $el = $(this);
        var taskId = $el.data('task-id');
        var remark = $el.val();
        var orig = $el.data('orig-remark');
        if (orig !== undefined && String(orig) === String(remark)) {
            return;
        }

        $.ajax({
            url: '{{ url("project-tasks") }}/' + taskId + '/update',
            method: 'POST',
            data: {
                remark: remark,
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response && response.success) {
                    $el.data('orig-remark', remark);
                    toastr.success(response.msg);
                } else {
                    toastr.error(safeErrorMessage(response));
                }
            },
            error: function() {
                toastr.error(@json(__('messages.something_went_wrong')));
            }
        });
    });

    // Edit modal
    $(document).on('click', '.edit-task-btn', function(e) {
        e.preventDefault();
        if (!canEditTasks) return;
        var $b = $(this);
        $('#edit_task_id').val($b.data('task-id'));
        $('#edit_task_project_name').val($b.data('project-name') || '-');
        $('#edit_task_name').val($b.data('task-name') || '');
        $('#edit_task_priority').val($b.data('priority') || 'medium');
        $('#edit_task_due_date').val($b.data('due-date') || '');
        $('#edit_task_remark').val($b.data('remark') || '');
        $('#editTaskModal').modal('show');
    });

    $('#edit_task_form').on('submit', function(e) {
        e.preventDefault();
        if (!canEditTasks) return;
        var taskId = $('#edit_task_id').val();
        var $btn = $('#edit_task_save_btn');
        $btn.prop('disabled', true);

        $.ajax({
            url: '{{ url("project-tasks") }}/' + taskId + '/update',
            method: 'POST',
            data: {
                task_name: $('#edit_task_name').val(),
                priority: $('#edit_task_priority').val(),
                due_date: $('#edit_task_due_date').val(),
                remark: $('#edit_task_remark').val(),
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response && response.success) {
                    toastr.success(response.msg);
                    $('#editTaskModal').modal('hide');
                    window.project_tasks_table.ajax.reload(null, false);
                } else {
                    toastr.error(safeErrorMessage(response));
                }
            },
            error: function(xhr) {
                var msg = xhr.responseJSON && xhr.responseJSON.msg ? xhr.responseJSON.msg : @json(__('messages.something_went_wrong'));
                toastr.error(msg);
            },
            complete: function() {
                $btn.prop('disabled', false);
            }
        });
    });

    // Delete task
    $(document).on('click', '.delete-task', function() {
        var taskId = $(this).data('task-id');
        swal({
            title: LANG.sure,
            text: LANG.confirm_delete,
            icon: 'warning',
            buttons: true,
            dangerMode: true,
        }).then(function(willDelete) {
            if (!willDelete) return;
            $.ajax({
                url: '{{ url("project-tasks") }}/' + taskId,
                method: 'DELETE',
                data: { _token: '{{ csrf_token() }}' },
                dataType: 'json',
                success: function(response) {
                    if (response && response.success) {
                        toastr.success(response.msg);
                        window.project_tasks_table.ajax.reload(null, false);
                    } else {
                        toastr.error(safeErrorMessage(response));
                    }
                },
                error: function(xhr) {
                    var msg = xhr.responseJSON && xhr.responseJSON.msg ? xhr.responseJSON.msg : LANG.something_went_wrong;
                    toastr.error(msg);
                }
            });
        });
    });

    // Comments modal
    function loadComments(taskId) {
        $('#comments-container').html('<p class="text-center text-muted">@lang("Loading comments...")</p>');
        $.ajax({
            url: '{{ url("project-tasks") }}/' + taskId + '/comments',
            method: 'GET',
            success: function(html) {
                $('#comments-container').html(html);
            },
            error: function() {
                $('#comments-container').html('<p class="text-danger text-center">@lang("Error loading comments")</p>');
            }
        });
    }

    $(document).on('click', '.add-comment-btn', function() {
        var taskId = $(this).data('task-id');
        var taskName = $(this).data('task-name') || '';
        $('#add_comment_form')[0].reset();
        $('#comment_task_id').val(taskId);
        $('#addCommentModalLabel').text('@lang("Add Task Comment") - ' + taskName);
        $('#add_comment_form').attr('action', '{{ url("project-tasks") }}/' + taskId + '/comments');
        $('#submit_comment_btn').prop('disabled', false).data('submitting', false).html('@lang("messages.save")');
        loadComments(taskId);
        $('#addCommentModal').modal('show');
    });

    $('#add_comment_form').on('submit', function(e) {
        e.preventDefault();
        $('#submit_comment_btn').trigger('click');
    });

    $('#submit_comment_btn').on('click', function() {
        var $btn = $(this);
        if ($btn.prop('disabled') || $btn.data('submitting')) return;

        var form = $('#add_comment_form');
        var commentVal = $.trim(form.find('[name="comment"]').val() || '');
        if (!commentVal) {
            toastr.error(@json(__('Please enter a comment.')));
            form.find('[name="comment"]').focus();
            return;
        }

        var taskId = $('#comment_task_id').val();
        var formData = new FormData(form[0]);
        var origHtml = $btn.data('orig-html') || $btn.html();
        $btn.data('orig-html', origHtml);
        $btn.data('submitting', true).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving...');

        $.ajax({
            url: form.attr('action'),
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response && response.success) {
                    toastr.success(response.msg);
                    form[0].reset();
                    $('#comment_task_id').val(taskId);
                    if (taskId) loadComments(taskId);
                    window.project_tasks_table.ajax.reload(null, false);
                } else {
                    toastr.error(safeErrorMessage(response));
                }
            },
            error: function(xhr) {
                var msg = xhr.responseJSON && xhr.responseJSON.msg ? xhr.responseJSON.msg : @json(__('messages.something_went_wrong'));
                toastr.error(msg);
            },
            complete: function() {
                $btn.data('submitting', false).prop('disabled', false).html(origHtml);
            }
        });
    });

    // Timeline modal
    $(document).on('click', '.view-timeline-btn', function() {
        var taskId = $(this).data('task-id');
        var taskName = $(this).data('task-name') || '';
        $('#timelineModalLabel').text('@lang("Task Timeline") - ' + taskName);
        $('#timeline-container').html('<p class="text-center text-muted">@lang("Loading timeline...")</p>');
        $('#timelineModal').modal('show');

        $.ajax({
            url: '{{ url("project-tasks") }}/' + taskId + '/timeline',
            method: 'GET',
            success: function(html) {
                $('#timeline-container').html(html);
            },
            error: function() {
                $('#timeline-container').html('<p class="text-danger text-center">@lang("Error loading timeline")</p>');
            }
        });
    });

    // Status timing modal
    function renderStatusTimingModal(data) {
        if (!data || !data.success) {
            return '<p class="text-danger">' + escapeHtml((data && data.msg) ? data.msg : @json(__('messages.something_went_wrong'))) + '</p>';
        }
        var correction = data.correction_needed || {};
        var review = data.in_review || {};
        var transitions = data.correction_to_in_review || [];
        var html = '';
        html += '<p><strong>@lang("Task"):</strong> ' + escapeHtml(data.task_code || '') + ' — ' + escapeHtml(data.task_name || '') + '</p>';
        html += '<p><strong>@lang("Current status"):</strong> ' + escapeHtml(data.current_status_label || data.current_status || '—') + '</p>';
        html += '<div class="row" style="margin-bottom:12px;">';
        html += '<div class="col-sm-6"><div class="alert alert-danger" style="margin-bottom:0;"><strong>Correction Needed</strong><br>'
            + 'Times: <strong>' + (correction.visit_count || 0) + '</strong><br>'
            + 'Total time: <strong>' + escapeHtml(correction.total_duration_human || '—') + '</strong></div></div>';
        html += '<div class="col-sm-6"><div class="alert alert-warning" style="margin-bottom:0;"><strong>In Review</strong><br>'
            + 'Times: <strong>' + (review.visit_count || 0) + '</strong><br>'
            + 'Total time: <strong>' + escapeHtml(review.total_duration_human || '—') + '</strong></div></div>';
        html += '</div>';

        html += '<h5><strong>Correction Needed — visit details</strong></h5>';
        html += '<div class="table-responsive"><table class="table table-bordered table-condensed"><thead><tr><th>#</th><th>Started</th><th>Ended</th><th>Duration</th></tr></thead><tbody>';
        if (correction.visits && correction.visits.length) {
            correction.visits.forEach(function(v) {
                html += '<tr><td>' + v.visit + '</td><td>' + escapeHtml(v.started_at) + '</td><td>' + escapeHtml(v.ended_at) + '</td><td>' + escapeHtml(v.duration_human) + '</td></tr>';
            });
        } else {
            html += '<tr><td colspan="4" class="text-muted text-center">@lang("No correction visits recorded yet")</td></tr>';
        }
        html += '</tbody></table></div>';

        html += '<h5><strong>In Review — visit details</strong></h5>';
        html += '<div class="table-responsive"><table class="table table-bordered table-condensed"><thead><tr><th>#</th><th>Started</th><th>Ended</th><th>Duration</th></tr></thead><tbody>';
        if (review.visits && review.visits.length) {
            review.visits.forEach(function(v) {
                html += '<tr><td>' + v.visit + '</td><td>' + escapeHtml(v.started_at) + '</td><td>' + escapeHtml(v.ended_at) + '</td><td>' + escapeHtml(v.duration_human) + '</td></tr>';
            });
        } else {
            html += '<tr><td colspan="4" class="text-muted text-center">@lang("No in review visits recorded yet")</td></tr>';
        }
        html += '</tbody></table></div>';

        html += '<h5><strong>@lang("Status change history")</strong></h5>';
        html += '<div class="table-responsive"><table class="table table-bordered table-condensed"><thead><tr><th>From</th><th>To</th><th>Changed at</th></tr></thead><tbody>';
        if (data.history && data.history.length) {
            data.history.forEach(function(h) {
                html += '<tr><td>' + escapeHtml(h.from_label) + '</td><td>' + escapeHtml(h.to_label) + '</td><td>' + escapeHtml(h.changed_at) + '</td></tr>';
            });
        } else {
            html += '<tr><td colspan="3" class="text-muted text-center">@lang("Timing is tracked from the next status change onward")</td></tr>';
        }
        html += '</tbody></table></div>';

        return html;
    }

    $(document).on('click', '.view-task-status-timing-btn', function() {
        var taskId = $(this).data('task-id');
        var taskName = $(this).data('task-name') || '';
        $('#taskStatusTimingModalLabel').text('@lang("Status Timing")' + (taskName ? ' — ' + taskName : ''));
        $('#task_status_timing_modal_body').html('<p class="text-center text-muted"><i class="fa fa-spinner fa-spin"></i> @lang("Loading...")</p>');
        $('#taskStatusTimingModal').modal('show');

        $.ajax({
            url: '{{ url("project-tasks") }}/' + taskId + '/status-timing',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                $('#task_status_timing_modal_body').html(renderStatusTimingModal(response));
            },
            error: function(xhr) {
                var msg = xhr.responseJSON && xhr.responseJSON.msg ? xhr.responseJSON.msg : @json(__('messages.something_went_wrong'));
                $('#task_status_timing_modal_body').html('<p class="text-danger">' + escapeHtml(msg) + '</p>');
            }
        });
    });
});
</script>
@endsection
