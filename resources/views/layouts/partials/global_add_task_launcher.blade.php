@can('project_task.create')
<style>
    #globalAddTaskModal .modal-content {
        overflow: visible;
    }
    #globalAddTaskModal .select2-container {
        width: 100% !important;
    }
    #globalAddTaskModal .select2-dropdown {
        z-index: 99999 !important;
    }
    #globalAddTaskModal .reference-link-row {
        display: flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 6px;
    }
    #globalAddTaskModal .reference-link-row .reference-link-input {
        flex: 1 1 auto;
    }
    #globalAddTaskModal .btn-remove-reference-link {
        width: 28px;
        height: 28px;
        border: 1px solid #d2d6de;
        background: #fff;
        color: #dd4b39;
        border-radius: 4px;
        font-weight: 700;
        line-height: 1;
        cursor: pointer;
    }
</style>

<!-- Global Sidebar Add Task Modal -->
<div class="modal fade" id="globalAddTaskModal" tabindex="-1" role="dialog" aria-labelledby="globalAddTaskModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="POST" action="" id="global_add_task_form" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="globalAddTaskModalLabel">@lang('Add Task')</h4>
                </div>
                <div class="modal-body">
                    <div id="global_add_task_loading" class="text-center text-muted" style="display:none; padding: 12px 0;">
                        <i class="fa fa-spinner fa-spin"></i> @lang('Loading...')
                    </div>
                    @include('project_checklist.partials.add_task_form_fields', ['idPrefix' => 'global_', 'isGlobalAddTask' => true])
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.cancel')</button>
                    <button type="submit" class="btn btn-primary" id="global_add_task_submit_btn">@lang('messages.save')</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script type="text/javascript">
(function() {
    if (window.__globalAddTaskLauncherInit) {
        return;
    }
    window.__globalAddTaskLauncherInit = true;

    function runWhenReady(fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
        } else {
            fn();
        }
    }

    runWhenReady(function() {
        if (typeof window.jQuery === 'undefined') {
            return;
        }
        var $ = window.jQuery;
        var quickDataUrl = @json(route('project-tasks.quick-create-data'));
        var addTaskBaseUrl = @json(url('project-checklists'));
        var pleaseSelectText = @json(__('messages.please_select'));
        var addTagsText = @json(__('Add tags'));
        var defaultRemarkLabel = @json(__('Task Description'));
        var videoRemarkLabel = @json(__('Task Description') . ' / video editing direction');
        var defaultRemarkPlaceholder = @json(__('Enter task description'));

        var state = {
            loaded: false,
            loading: false,
            projectsMap: {},
            allUsers: [],
            userMeta: {},
            krasByDesignation: {},
            kpisByKra: {},
            currentUserId: null
        };

        function getDateTimeFmt() {
            var dFmt = (typeof moment_date_format !== 'undefined') ? moment_date_format : 'DD/MM/YYYY';
            var tFmt = (typeof moment_time_format !== 'undefined') ? moment_time_format : 'HH:mm';
            return dFmt + ' ' + tFmt;
        }

        function formatDateTimeForServer(val) {
            if (!val) return '';
            var parsed = moment(val, getDateTimeFmt(), true);
            if (!parsed.isValid()) {
                parsed = moment(val, (typeof moment_date_format !== 'undefined') ? moment_date_format : 'DD/MM/YYYY', true);
            }
            return parsed.isValid() ? parsed.format('YYYY-MM-DD HH:mm:ss') : val;
        }

        function refLinkRowHtml(inputName, value) {
            var safeVal = $('<div>').text(value || '').html();
            return '<div class="reference-link-row">' +
                '<input type="text" class="form-control reference-link-input" name="' + inputName + '" value="' + safeVal + '" placeholder="https://">' +
                '<button type="button" class="btn-remove-reference-link" title="Remove link" aria-label="Remove link">&times;</button>' +
                '</div>';
        }

        function populateRefLinks($wrap, inputName, links) {
            if (!$wrap.length) return;
            $wrap.empty();
            (links && links.length ? links : ['']).forEach(function(link) {
                $wrap.append(refLinkRowHtml(inputName, link));
            });
        }

        function collectRefLinks($wrap) {
            var out = [];
            if (!$wrap.length) return out;
            $wrap.find('.reference-link-input').each(function() {
                var v = $.trim($(this).val() || '');
                if (v !== '') out.push(v);
            });
            return out;
        }

        function setRefLinksFormData(formData, fieldName, links) {
            if (typeof formData.delete === 'function') {
                formData.delete(fieldName);
            }
            (links || []).forEach(function(l) {
                formData.append(fieldName, l);
            });
        }

        function tempColor(text) {
            var palette = ['#3c8dbc', '#00a65a', '#f39c12', '#dd4b39', '#605ca8', '#001f3f', '#39cccc', '#d81b60', '#ff851b', '#00c0ef', '#2ecc71', '#9b59b6'];
            var s = (text || '').toString();
            var h = 0;
            for (var i = 0; i < s.length; i++) {
                h = ((h << 5) - h) + s.charCodeAt(i);
                h |= 0;
            }
            return palette[Math.abs(h) % palette.length];
        }

        function colorizeGlobalTags() {
            var $sel = $('#global_task_tag_names');
            if (!$sel.length) return;
            var $chips = $sel.next('.select2').find('.select2-selection__choice');
            $chips.each(function() {
                var raw = (($(this).attr('title') || '').toString().trim());
                var $opt = $sel.find('option').filter(function() {
                    return ($(this).text() || '').trim() === raw || ($(this).val() || '').trim() === raw;
                }).first();
                var color = ($opt.attr('data-color') || tempColor(raw)).toString();
                $(this).css({
                    'background-color': color,
                    'border-color': color,
                    'color': '#fff',
                    'border-radius': '14px',
                    'padding': '2px 8px'
                });
            });
        }

        function syncGlobalStatusByProject() {
            var projId = String($('#global_project_checklist_id').val() || '');
            var projMeta = state.projectsMap[projId] || null;
            var canComplete = projMeta ? !!projMeta.can_complete : false;
            var $statusSel = $('#global_add_workflow_status');
            var $completeOpt = $statusSel.find('option[value="complete"]');
            $completeOpt.prop('disabled', !canComplete);
            if (!canComplete && $statusSel.val() === 'complete') {
                $statusSel.val('incomplete');
            }
        }

        function syncGlobalUsersByProject() {
            var projId = String($('#global_project_checklist_id').val() || '');
            var projMeta = projId ? (state.projectsMap[projId] || null) : null;
            var $users = $('#global_task_user_ids');
            if (!$users.length) return;

            var prevSelected = ($users.val() || []).map(function(v) { return String(v); });
            var usersToShow = [];

            if (projMeta && Array.isArray(projMeta.user_ids) && projMeta.user_ids.length > 0) {
                var allowedSet = {};
                projMeta.user_ids.forEach(function(uid) {
                    allowedSet[String(uid)] = true;
                });
                usersToShow = (state.allUsers || []).filter(function(u) {
                    return !!allowedSet[String(u.id)];
                });
            } else if (projMeta) {
                // Fallback when the selected project has no explicitly assigned users
                usersToShow = state.allUsers || [];
            } else {
                // Before a project is selected, keep only the logged-in user (if available) until project is chosen
                var curStr = state.currentUserId ? String(state.currentUserId) : '';
                usersToShow = curStr
                    ? (state.allUsers || []).filter(function(u) { return String(u.id) === curStr; })
                    : [];
            }

            var validIdsMap = {};
            $users.empty();
            usersToShow.forEach(function(u) {
                validIdsMap[String(u.id)] = true;
                $users.append($('<option>', { value: u.id, text: u.name }));
            });

            var nextSelected = prevSelected.filter(function(uid) { return !!validIdsMap[uid]; });
            if (!nextSelected.length && state.currentUserId && validIdsMap[String(state.currentUserId)]) {
                nextSelected = [String(state.currentUserId)];
            }
            $users.val(nextSelected).trigger('change.select2');

            syncGlobalDeptAndKras();
            toggleGlobalTemplateDropdown();
        }

        function populateGlobalKpis(kraName) {
            var $kpi = $('#global_project_task_kra_kpi_id');
            if (!$kpi.length) return;
            $kpi.empty().append($('<option>', { value: '', text: pleaseSelectText, selected: true }));
            var list = kraName && state.kpisByKra[kraName] ? state.kpisByKra[kraName] : [];
            list.forEach(function(item) {
                $kpi.append($('<option>', { value: item.id, text: item.label }));
            });
            $kpi.val('').trigger('change.select2');
        }

        function populateGlobalKras(krasObj, newKpisByKra) {
            state.kpisByKra = newKpisByKra || {};
            var $kra = $('#global_project_task_kra_select');
            if (!$kra.length) return;
            $kra.empty().append($('<option>', { value: '', text: pleaseSelectText, selected: true }));
            $.each(krasObj || {}, function(k, lbl) {
                $kra.append($('<option>', { value: k, text: lbl }));
            });
            $kra.val('').trigger('change.select2');
            populateGlobalKpis('');
        }

        function syncGlobalDeptAndKras() {
            var selectedUsers = $('#global_task_user_ids').val() || [];
            var $dept = $('#global_task_department_display');
            if (!selectedUsers.length) {
                $dept.val('');
                populateGlobalKras({}, {});
                return;
            }
            var deptNames = [];
            var desigIds = [];
            selectedUsers.forEach(function(uid) {
                var meta = state.userMeta[String(uid)] || null;
                if (!meta) return;
                if (meta.department_name && deptNames.indexOf(meta.department_name) === -1) {
                    deptNames.push(meta.department_name);
                }
                var uDesigs = Array.isArray(meta.designation_ids) && meta.designation_ids.length
                    ? meta.designation_ids
                    : (meta.designation_id ? [meta.designation_id] : []);
                uDesigs.forEach(function(dId) {
                    var key = String(dId);
                    if (desigIds.indexOf(key) === -1) desigIds.push(key);
                });
            });
            $dept.val(deptNames.length ? deptNames.join(', ') : '-');

            var mergedKras = {};
            var mergedKpis = {};
            desigIds.forEach(function(dId) {
                var dData = state.krasByDesignation[dId];
                if (!dData) return;
                $.each(dData.kras || {}, function(k, l) { mergedKras[k] = l; });
                $.each(dData.kpis_by_kra || {}, function(k, items) {
                    if (!mergedKpis[k]) mergedKpis[k] = [];
                    (items || []).forEach(function(item) {
                        if (!mergedKpis[k].some(function(x) { return String(x.id) === String(item.id); })) {
                            mergedKpis[k].push(item);
                        }
                    });
                });
            });
            populateGlobalKras(mergedKras, mergedKpis);
        }

        function toggleGlobalTemplateDropdown() {
            var selectedUsers = $('#global_task_user_ids').val() || [];
            if (selectedUsers.length > 0) {
                $('#global_task_template_wrapper').show();
            } else {
                $('#global_task_template_wrapper').hide();
                $('#global_task_template').val('');
                toggleGlobalTemplateFields();
            }
        }

        function toggleGlobalTemplateFields() {
            var tpl = $('#global_task_template').val();
            var hasTpl = !!tpl;
            var isVideo = tpl === 'Video editor';
            var isGraphics = tpl === 'graphics designer';
            var isContent = tpl === 'content writter';
            var isSharing = tpl === 'sharing';
            var isNews = tpl === 'News';

            $('#global_add_task_remark_label').text(isVideo ? videoRemarkLabel : defaultRemarkLabel);
            $('#global_remark').attr('placeholder', isVideo ? videoRemarkLabel : defaultRemarkPlaceholder);

            $('#global_task_template_common_fields').toggle(hasTpl);
            $('#global_task_video_template_fields').toggle(isVideo);
            $('#global_task_graphics_template_fields').toggle(isGraphics);
            $('#global_task_content_template_fields').toggle(isContent);
            $('#global_task_sharing_template_fields').toggle(isSharing);
            $('#global_task_news_template_fields').toggle(isNews);

            if (!hasTpl) $('#global_task_template_common_fields').find('input').val('');
            if (!isVideo) $('#global_task_video_template_fields').find('input').val('');
            if (!isGraphics) $('#global_task_graphics_template_fields').find('input, textarea').val('');
            if (!isContent) $('#global_task_content_template_fields').find('input, textarea').val('');
            if (!isSharing) $('#global_task_sharing_template_fields').find('input').val('');
            if (!isNews) $('#global_task_news_template_fields').find('input').val('');
        }

        function destroyGlobalSelects() {
            ['#global_project_checklist_id', '#global_task_user_ids', '#global_task_tag_names', '#global_project_task_kra_select', '#global_project_task_kra_kpi_id'].forEach(function(sel) {
                var $el = $(sel);
                if ($el.length && $el.hasClass('select2-hidden-accessible')) {
                    $el.select2('destroy');
                }
            });
        }

        function initGlobalSelects() {
            if (typeof $.fn.select2 !== 'function') return;
            var $parent = $('#globalAddTaskModal .modal-content');
            destroyGlobalSelects();

            $('#global_project_checklist_id').select2({
                dropdownParent: $parent,
                width: '100%',
                placeholder: pleaseSelectText
            });
            $('#global_task_user_ids').select2({
                dropdownParent: $parent,
                width: '100%'
            });
            $('#global_project_task_kra_select').select2({
                dropdownParent: $parent,
                width: '100%',
                placeholder: pleaseSelectText,
                allowClear: true
            });
            $('#global_project_task_kra_kpi_id').select2({
                dropdownParent: $parent,
                width: '100%',
                placeholder: pleaseSelectText,
                allowClear: true
            });
            $('#global_task_tag_names').select2({
                dropdownParent: $parent,
                width: '100%',
                tags: true,
                tokenSeparators: [','],
                placeholder: addTagsText,
                allowClear: true
            });
            colorizeGlobalTags();
        }

        function initGlobalDatePickers() {
            if (typeof $.fn.datetimepicker !== 'function') return;
            $('#globalAddTaskModal .task-datetime-picker').each(function() {
                var $f = $(this);
                if ($f.data('DateTimePicker')) {
                    $f.data('DateTimePicker').destroy();
                }
                $f.datetimepicker({
                    format: getDateTimeFmt(),
                    ignoreReadonly: true,
                    showClear: true
                });
            });
        }

        function setGlobalSaving(isSaving) {
            var $btn = $('#global_add_task_submit_btn');
            var $form = $('#global_add_task_form');
            $form.data('submitting', isSaving ? 1 : 0);
            $btn.prop('disabled', !!isSaving);
            if (isSaving) {
                if (!$btn.data('orig-html')) $btn.data('orig-html', $btn.html());
                $btn.html('<i class="fa fa-spinner fa-spin"></i> ' + @json(__('Saving...')));
            } else {
                $btn.html($btn.data('orig-html') || @json(__('messages.save')));
            }
        }

        function applyQuickCreatePayload(resp) {
            state.projectsMap = {};
            state.allUsers = resp.users || [];
            state.userMeta = resp.task_user_meta || {};
            state.krasByDesignation = resp.kras_by_designation || {};
            state.currentUserId = resp.current_user_id || null;

            var $proj = $('#global_project_checklist_id');
            $proj.empty().append($('<option>', { value: '', text: pleaseSelectText }));
            (resp.projects || []).forEach(function(p) {
                state.projectsMap[String(p.id)] = p;
                $proj.append($('<option>', { value: p.id, text: p.name }));
            });

            var $tags = $('#global_task_tag_names');
            $tags.empty();
            (resp.tags || []).forEach(function(t) {
                var $opt = $('<option>', { value: t.name, text: t.name }).attr('data-color', t.color || '#3c8dbc');
                $tags.append($opt);
            });

            initGlobalSelects();
            syncGlobalUsersByProject();
            syncGlobalStatusByProject();
            toggleGlobalTemplateFields();
            populateRefLinks($('#global_template_graphics_reference_links_wrap'), 'template_graphics_reference_links[]', ['']);
            populateRefLinks($('#global_template_content_reference_links_wrap'), 'template_content_reference_links[]', ['']);
        }

        function openGlobalAddTaskModal() {
            $('#globalAddTaskModal').modal('show');
            if (!state.loaded && !state.loading) {
                state.loading = true;
                $('#global_add_task_loading').show();
                $.ajax({
                    url: quickDataUrl,
                    method: 'GET',
                    dataType: 'json',
                    success: function(resp) {
                        if (resp && resp.success) {
                            state.loaded = true;
                            applyQuickCreatePayload(resp);
                        } else if (typeof toastr !== 'undefined') {
                            toastr.error(@json(__('messages.something_went_wrong')));
                        }
                    },
                    error: function() {
                        if (typeof toastr !== 'undefined') {
                            toastr.error(@json(__('messages.something_went_wrong')));
                        }
                    },
                    complete: function() {
                        state.loading = false;
                        $('#global_add_task_loading').hide();
                    }
                });
            }
        }

        $(document).on('click', '#sidebar_quick_add_task_link, a[href$="#global-add-task"]', function(e) {
            e.preventDefault();
            openGlobalAddTaskModal();
        });

        $('#globalAddTaskModal').on('shown.bs.modal', function() {
            initGlobalDatePickers();
            if (state.loaded) {
                if (state.currentUserId && (!$('#global_task_user_ids').val() || !$('#global_task_user_ids').val().length)) {
                    $('#global_task_user_ids').val([String(state.currentUserId)]);
                }
                initGlobalSelects();
                syncGlobalUsersByProject();
                syncGlobalStatusByProject();
                toggleGlobalTemplateFields();
                populateRefLinks($('#global_template_graphics_reference_links_wrap'), 'template_graphics_reference_links[]', ['']);
                populateRefLinks($('#global_template_content_reference_links_wrap'), 'template_content_reference_links[]', ['']);
            }
        });

        $('#globalAddTaskModal').on('hidden.bs.modal', function() {
            destroyGlobalSelects();
            setGlobalSaving(false);
        });

        $(document).on('change', '#global_project_checklist_id', function() {
            syncGlobalStatusByProject();
            syncGlobalUsersByProject();
        });
        $(document).on('change select2:select select2:unselect', '#global_task_user_ids', function() {
            syncGlobalDeptAndKras();
            toggleGlobalTemplateDropdown();
        });
        $(document).on('change', '#global_project_task_kra_select', function() {
            populateGlobalKpis($(this).val());
        });
        $(document).on('change', '#global_task_template', toggleGlobalTemplateFields);

        $(document).on('change select2:select select2:unselect', '#global_task_tag_names', function(e) {
            if (e && e.params && e.params.data && e.params.data.id) {
                var val = String(e.params.data.id).trim();
                var $opt = $(this).find('option').filter(function() { return ($(this).val() || '').trim() === val; }).first();
                if ($opt.length && !$opt.attr('data-color')) {
                    $opt.attr('data-color', tempColor(val));
                }
            }
            setTimeout(colorizeGlobalTags, 0);
        });

        $(document).on('click', '#globalAddTaskModal .btn-add-reference-link', function() {
            var $wrap = $($(this).data('wrap'));
            var name = $(this).data('name') || '';
            if ($wrap.length) {
                $wrap.append(refLinkRowHtml(name, ''));
            }
        });

        $(document).on('click', '#globalAddTaskModal .btn-remove-reference-link', function() {
            var $wrap = $(this).closest('.reference-links-wrap');
            var $row = $(this).closest('.reference-link-row');
            if ($wrap.find('.reference-link-row').length > 1) {
                $row.remove();
            } else {
                $row.find('.reference-link-input').val('');
            }
        });

        $('#global_add_task_form').on('keydown', 'input:not([type="submit"]), select', function(e) {
            if (e.key === 'Enter' || e.keyCode === 13) {
                e.preventDefault();
                return false;
            }
        });

        $('#global_add_task_form').on('submit', function(e) {
            e.preventDefault();
            var $form = $(this);
            if ($form.data('submitting')) return false;

            var projectId = String($('#global_project_checklist_id').val() || '').trim();
            if (!projectId) {
                toastr.error(@json(__('Please select a project')));
                $('#global_project_checklist_id').focus();
                return false;
            }

            var taskName = $.trim($('#global_task_name').val() || '');
            if (!taskName) {
                toastr.error(@json(__('Task name is required')));
                $('#global_task_name').focus();
                return false;
            }

            var submitTask = function() {
                if ($form.data('submitting')) return;
                setGlobalSaving(true);
                var formData = new FormData($form[0]);
                var cleanedTags = [];
                $('#global_task_tag_names').find('option:selected').each(function() {
                    var v = ($(this).val() || '').trim();
                    if (v !== '') cleanedTags.push(v);
                });
                formData.delete('tag_names[]');
                cleanedTags.forEach(function(tag) {
                    formData.append('tag_names[]', tag);
                });

                var startDt = formatDateTimeForServer($('#global_start_date').val());
                var endDt = formatDateTimeForServer($('#global_end_date').val());
                if (startDt) formData.set('start_date', startDt);
                if (endDt) formData.set('end_date', endDt);

                setRefLinksFormData(formData, 'template_graphics_reference_links[]', collectRefLinks($('#global_template_graphics_reference_links_wrap')));
                setRefLinksFormData(formData, 'template_content_reference_links[]', collectRefLinks($('#global_template_content_reference_links_wrap')));

                $.ajax({
                    url: addTaskBaseUrl + '/' + projectId + '/add-task',
                    method: 'POST',
                    dataType: 'json',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response && response.success) {
                            toastr.success(response.msg);
                            $('#globalAddTaskModal').modal('hide');
                            $form[0].reset();
                            $('#global_add_workflow_status').val('incomplete');
                            $('#global_project_checklist_id').val('').trigger('change');
                            $('#global_task_tag_names').val(null).trigger('change');
                            syncGlobalUsersByProject();
                            toggleGlobalTemplateFields();
                            populateRefLinks($('#global_template_graphics_reference_links_wrap'), 'template_graphics_reference_links[]', ['']);
                            populateRefLinks($('#global_template_content_reference_links_wrap'), 'template_content_reference_links[]', ['']);
                            if (window.project_tasks_table) {
                                window.project_tasks_table.ajax.reload(null, false);
                            }
                        } else {
                            toastr.error((response && response.msg) ? response.msg : @json(__('messages.something_went_wrong')));
                        }
                    },
                    error: function(xhr) {
                        var msg = @json(__('messages.something_went_wrong'));
                        if (xhr.responseJSON && xhr.responseJSON.msg) {
                            msg = xhr.responseJSON.msg;
                        }
                        toastr.error(msg);
                    },
                    complete: function() {
                        setGlobalSaving(false);
                    }
                });
            };

            if (typeof swal === 'function') {
                swal({
                    title: @json(__('Are you sure?')),
                    text: @json(__('Do you want to add this task?')) + ' "' + taskName + '"',
                    icon: 'info',
                    buttons: [@json(__('messages.cancel')), @json(__('Yes, Save Task'))]
                }).then(function(confirmed) {
                    if (confirmed) submitTask();
                });
            } else if (window.confirm(@json(__('Do you want to add this task?')) + ' "' + taskName + '"')) {
                submitTask();
            }
        });
    });
})();
</script>
@endcan
