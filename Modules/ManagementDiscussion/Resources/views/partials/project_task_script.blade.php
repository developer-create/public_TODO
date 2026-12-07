<script>
$(function () {
    if ($('.select2').length) {
        $('.select2').select2({ width: '100%' });
    }
    if (typeof datepicker_date_format !== 'undefined') {
        $('.datepicker').datepicker({ autoclose: true, format: datepicker_date_format });
    }
    function loadTasks(projectId, selected) {
        var $task = $('#project_task_id');
        $task.html('<option value="">All / none</option>');
        if (!projectId) { return; }
        $.getJSON(@json(route('management_discussion.project_tasks')), { project_id: projectId }, function (rows) {
            (rows || []).forEach(function (row) {
                $task.append($('<option>', { value: row.id, text: row.task_name, selected: String(selected) === String(row.id) }));
            });
        });
    }
    $('#project_checklist_id').on('change', function () {
        loadTasks($(this).val(), null);
    });
    @if(!empty($discussion) && $discussion->project_checklist_id)
        loadTasks({{ (int) $discussion->project_checklist_id }}, {{ $discussion->project_task_id ? (int) $discussion->project_task_id : 'null' }});
    @elseif(!empty($decision) && $decision->project_checklist_id)
        loadTasks({{ (int) $decision->project_checklist_id }}, {{ $decision->project_task_id ? (int) $decision->project_task_id : 'null' }});
    @endif
});
</script>
