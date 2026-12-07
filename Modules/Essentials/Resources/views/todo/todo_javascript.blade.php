<script type="text/javascript">
$('#task_modal').on('shown.bs.modal', function() {
    var $modal = $(this);

    $modal.find('form#task_form .datepicker').datetimepicker({
        format: moment_date_format + ' ' + moment_time_format,
        ignoreReadonly: true,
        sideBySide: true,
    });

    // Initialize Select2 anchored to each field's parent container so scrolled modals
    // never misposition the dropdown on top of the trigger (which caused auto-selecting the 1st option).
    $modal.find('form#task_form .select2').each(function() {
        var $el = $(this);
        if ($el.hasClass('select2-hidden-accessible')) {
            $el.select2('destroy');
        }
        var $parent = $el.closest('.form-group');
        if (!$parent.length) {
            $parent = $modal;
        }
        $parent.css('position', 'relative');

        var opts = {
            dropdownParent: $parent,
            width: '100%'
        };

        // Preserve placeholder cleanly for single selects
        if (!$el.prop('multiple')) {
            var firstOpt = $el.find('option:first');
            if (firstOpt.length && firstOpt.val() === '') {
                opts.placeholder = firstOpt.text();
                opts.allowClear = true;
            }
        }

        $el.select2(opts);
    });

    // Cascading Designation -> KRA -> KPI dropdown (plus auto-sync Designation from Assigned To)
    var $desigSelect = $modal.find('#todo_designation_id');
    var $kraSelect = $modal.find('#kra_area_select');
    var $kpiSelect = $modal.find('#kra_kpi_id');
    var $assignedUsersSelect = $modal.find('#todo_assigned_users');
    if ($kraSelect.length && $kpiSelect.length) {
        var kpisByKra = {};
        var $jsonEl = $modal.find('#todo_kpis_by_kra_json');
        if ($jsonEl.length) {
            try {
                kpisByKra = JSON.parse($jsonEl.text() || '{}');
            } catch (e) {
                kpisByKra = {};
            }
        } else {
            kpisByKra = $kpiSelect.data('kpis-by-kra') || {};
        }

        var userDesignations = {};
        var $userDesigEl = $modal.find('#todo_user_designations_json');
        if ($userDesigEl.length) {
            try {
                userDesignations = JSON.parse($userDesigEl.text() || '{}');
            } catch (e) {
                userDesignations = {};
            }
        }

        var initialKpi = String($kpiSelect.data('selected-kpi') || '');
        var placeholderText = '{{ __("messages.please_select") }}';

        function populateKpisForKra(kraName, preselectId) {
            var targetVal = preselectId ? String(preselectId) : '';
            $kpiSelect.empty().append($('<option>', {
                value: '',
                text: placeholderText,
                selected: targetVal === ''
            }));
            var list = kraName && kpisByKra[kraName] ? kpisByKra[kraName] : [];
            $.each(list, function(_, item) {
                $kpiSelect.append($('<option>', {
                    value: item.id,
                    text: item.label,
                    selected: targetVal !== '' && String(item.id) === targetVal
                }));
            });
            $kpiSelect.val(targetVal).trigger('change.select2');
        }

        function populateKrasForDesignation(krasObj, newKpisByKra) {
            kpisByKra = newKpisByKra || {};
            $kraSelect.empty().append($('<option>', {
                value: '',
                text: placeholderText,
                selected: true
            }));
            $.each(krasObj || {}, function(val, label) {
                $kraSelect.append($('<option>', {
                    value: val,
                    text: label
                }));
            });
            $kraSelect.val('').trigger('change.select2');
            populateKpisForKra('', '');
        }

        if ($desigSelect.length) {
            var kraUrl = $desigSelect.data('kra-url');
            $desigSelect.off('change.desigCascade').on('change.desigCascade', function() {
                var desigId = $(this).val();
                if (!desigId || !kraUrl) {
                    populateKrasForDesignation({}, {});
                    return;
                }
                $.ajax({
                    url: kraUrl,
                    method: 'GET',
                    data: { designation_id: desigId },
                    dataType: 'json',
                    success: function(res) {
                        populateKrasForDesignation(res.kras || {}, res.kpis_by_kra || {});
                    },
                    error: function() {
                        populateKrasForDesignation({}, {});
                    }
                });
            });

            if ($assignedUsersSelect.length) {
                $assignedUsersSelect.off('change.userDesigSync').on('change.userDesigSync', function() {
                    var selectedUsers = $(this).val() || [];
                    if (!selectedUsers.length) {
                        return;
                    }
                    var firstUserId = String(selectedUsers[0]);
                    var mappedDesig = userDesignations[firstUserId];
                    if (mappedDesig && String($desigSelect.val() || '') !== String(mappedDesig)) {
                        if ($desigSelect.find('option[value="' + mappedDesig + '"]').length) {
                            $desigSelect.val(String(mappedDesig)).trigger('change');
                        }
                    }
                });
            }
        }

        $kraSelect.off('change.kraCascade').on('change.kraCascade', function() {
            populateKpisForKra($(this).val(), '');
        });

        if ($kraSelect.val()) {
            populateKpisForKra($kraSelect.val(), initialKpi);
        } else {
            $kpiSelect.val('').trigger('change.select2');
        }
    }

    if (typeof tinymce !== 'undefined') {
        tinymce.remove('textarea#to_do_description');
        tinymce.init({
            selector: 'textarea#to_do_description',
        });
    }

    if ($modal.find('#media_upload').length && typeof Dropzone !== 'undefined') {
        var dzEl = $modal.find('div#media_upload')[0];
        if (dzEl && !dzEl.dropzone) {
            $(dzEl).dropzone({
                url: $('#media_upload_url').val(),
                paramName: 'file',
                uploadMultiple: true,
                autoProcessQueue: false,
                addRemoveLinks: true,
                params: {
                    'model_id': $('#model_id').val(),
                    'model_type': $('#model_type').val(),
                    'model_media_type': $('#model_media_type').val()
                },
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(file, response) {
                    if (response.success) {
                        toastr.success(response.msg);
                        $('#task_modal').modal('hide');
                    } else {
                        toastr.error(response.msg);
                    }
                },
            });
        }
    }

    // Form validation
    $modal.find('form#task_form').validate();
});

$('#task_modal').on('hide.bs.modal', function() {
    if (typeof tinymce !== 'undefined') {
        tinymce.remove('textarea#to_do_description');
    }
    $(this).find('form#task_form .select2').each(function() {
        if ($(this).hasClass('select2-hidden-accessible')) {
            $(this).select2('destroy');
        }
    });
});

// Form submit
$(document).on('submit', 'form#task_form', function(e) {
    e.preventDefault();
    var $form = $(this);

    if (typeof tinymce !== 'undefined') {
        tinymce.triggerSave();
    }

    if (!$form.valid()) {
        return;
    }

    var url = $form.attr('action');
    var method = $form.attr('method');
    var data = $form.serialize();
    var btnEl = $form.find('.ladda-button')[0];
    var ladda = btnEl && typeof Ladda !== 'undefined' ? Ladda.create(btnEl) : null;
    if (ladda) {
        ladda.start();
    }

    $.ajax({
        method: method,
        url: url,
        data: data,
        dataType: 'json',
        success: function(result) {
            if (ladda) {
                ladda.stop();
            }
            if (result && result.success == true) {
                var dzEl = document.getElementById('media_upload');
                var dropzoneInstance = dzEl && dzEl.dropzone ? dzEl.dropzone : null;

                if (dropzoneInstance && dropzoneInstance.getQueuedFiles().length > 0) {
                    if (typeof result.todo_id !== 'undefined') {
                        dropzoneInstance.options.params.model_id = result.todo_id;
                    }
                    dropzoneInstance.processQueue();
                } else {
                    toastr.success(result.msg);
                }

                if (typeof task_table !== 'undefined' && task_table && task_table.ajax) {
                    task_table.ajax.reload();
                }

                if ($('#task_modal').length) {
                    $('#task_modal').modal('hide');
                }

                if ($('#calendar').length && $.fn.fullCalendar) {
                    $('#calendar').fullCalendar('refetchEvents');
                }
            } else {
                toastr.error((result && result.msg) ? result.msg : '{{ __("messages.something_went_wrong") }}');
            }
        },
        error: function(xhr) {
            if (ladda) {
                ladda.stop();
            }
            var errorMsg = '{{ __("messages.something_went_wrong") }}';
            if (xhr.responseJSON && (xhr.responseJSON.msg || xhr.responseJSON.message)) {
                errorMsg = xhr.responseJSON.msg || xhr.responseJSON.message;
            }
            toastr.error(errorMsg);
        }
    });
});
</script>
