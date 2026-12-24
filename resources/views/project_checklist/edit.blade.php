<div class="modal-dialog" role="document">
    <div class="modal-content">

        {!! Form::open(['url' => action([\App\Http\Controllers\ProjectChecklistController::class, 'update'], $project->id), 'method' => 'put', 'id' => 'project_form', 'files' => true]) !!}
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title">@lang('Edit Project')</h4>
        </div>

        <div class="modal-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('project_name', __('Project Name') . ':*') !!}
                        {!! Form::text('project_name', $project->project_name, ['class' => 'form-control', 'required', 'placeholder' => __('Enter project name')]) !!}
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('project_description', __('Project Description')) !!}
                        {!! Form::textarea('project_description', $project->project_description, ['class' => 'form-control', 'rows' => 3, 'placeholder' => __('Enter project description')]) !!}
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('project_tags', __('Tags')) !!}
                        @php
                            $selectedProjectTags = !empty($project->project_tags)
                                ? array_values(array_filter(array_map('trim', explode(',', (string) $project->project_tags))))
                                : [];
                            if (method_exists($project, 'tags')) {
                                $selectedProjectTags = $project->tags->pluck('name')->values()->all();
                            }
                            $normalizedSeenProjectTags = [];
                            $selectedProjectTags = array_values(array_filter(array_map(function ($tag) use (&$normalizedSeenProjectTags) {
                                $trimmed = trim((string) $tag);
                                if ($trimmed === '') {
                                    return null;
                                }
                                $normalized = mb_strtolower($trimmed);
                                if (isset($normalizedSeenProjectTags[$normalized])) {
                                    return null;
                                }
                                $normalizedSeenProjectTags[$normalized] = true;

                                return $trimmed;
                            }, $selectedProjectTags)));
                            $selectedProjectTagLookup = [];
                            foreach ($selectedProjectTags as $selectedProjectTagName) {
                                $selectedProjectTagLookup[mb_strtolower($selectedProjectTagName)] = $selectedProjectTagName;
                            }
                            $uniqueProjectTagOptions = [];
                            $seenProjectOptionKeys = [];
                            foreach ((array) ($project_tag_options ?? []) as $tag_name => $tag_label) {
                                $tagValueCandidate = $tag_name;
                                $tagLabelCandidate = $tag_label;
                                if (is_array($tag_label)) {
                                    $tagValueCandidate = $tag_label['value'] ?? $tag_label['id'] ?? $tag_label['name'] ?? $tag_name;
                                    $tagLabelCandidate = $tag_label['label'] ?? $tag_label['text'] ?? $tag_label['name'] ?? $tagValueCandidate;
                                } elseif (is_object($tag_label)) {
                                    $tagValueCandidate = $tag_label->value ?? $tag_label->id ?? $tag_label->name ?? $tag_name;
                                    $tagLabelCandidate = $tag_label->label ?? $tag_label->text ?? $tag_label->name ?? $tagValueCandidate;
                                }
                                $tagValue = trim((string) $tagValueCandidate);
                                if ($tagValue === '') {
                                    continue;
                                }
                                $normalizedTagValue = mb_strtolower($tagValue);
                                if (isset($seenProjectOptionKeys[$normalizedTagValue])) {
                                    continue;
                                }
                                $seenProjectOptionKeys[$normalizedTagValue] = true;
                                $uniqueProjectTagOptions[] = [
                                    'value' => $tagValue,
                                    'label' => trim((string) $tagLabelCandidate) !== '' ? (string) $tagLabelCandidate : $tagValue,
                                    'normalized' => $normalizedTagValue,
                                ];
                            }
                        @endphp
                        <select name="tag_names[]" id="project_tag_names" class="form-control select2" multiple style="width:100%;">
                            @foreach($uniqueProjectTagOptions as $projectTagOption)
                                <option value="{{ $projectTagOption['value'] }}" data-color="{{ ($project_tag_colors[$projectTagOption['value']] ?? '#3c8dbc') }}" {{ array_key_exists($projectTagOption['normalized'], $selectedProjectTagLookup) ? 'selected' : '' }}>{{ $projectTagOption['label'] }}</option>
                            @endforeach
                            @foreach($selectedProjectTags as $selectedTagName)
                                @php
                                    $selectedTagKey = mb_strtolower((string) $selectedTagName);
                                    $selectedExistsInOptions = false;
                                    foreach ($uniqueProjectTagOptions as $projectTagOption) {
                                        if ($projectTagOption['normalized'] === $selectedTagKey) {
                                            $selectedExistsInOptions = true;
                                            break;
                                        }
                                    }
                                @endphp
                                @if(!$selectedExistsInOptions)
                                    <option value="{{ $selectedTagName }}" selected>{{ $selectedTagName }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('project_file', __('Upload File')) !!}
                        {!! Form::file('project_file', ['class' => 'form-control']) !!}
                        <p class="help-block">@lang('Allowed: documents, images, zip files')</p>
                        @if(!empty($project->project_file_path))
                            <p class="help-block">
                                <a href="{{ route('project-checklists.download-file', $project->id) }}">
                                    <i class="fa fa-download"></i> @lang('Current file')
                                </a>
                            </p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('start_date', __('Start Date')) !!}
                        {!! Form::text('start_date', $project->start_date ? display_format_date($project->start_date) : null, ['class' => 'form-control date-picker', 'placeholder' => __('Select start date'), 'readonly']) !!}
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('end_date', __('End Date')) !!}
                        {!! Form::text('end_date', $project->end_date ? display_format_date($project->end_date) : null, ['class' => 'form-control date-picker', 'placeholder' => __('Select end date'), 'readonly']) !!}
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('manual_status', __('Project Status')) !!}
                        {!! Form::select('manual_status', array_combine(\App\ProjectChecklist::MANUAL_STATUS_OPTIONS, array_map(function ($s) { return __($s); }, \App\ProjectChecklist::MANUAL_STATUS_OPTIONS)), $project->manual_status ?: 'Incomplete', ['class' => 'form-control select2', 'style' => 'width:100%;', 'required']) !!}
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('due_date', __('Due Date')) !!}
                        <input type="date" name="due_date" id="due_date" class="form-control" value="{{ !empty($project->due_date) ? \Carbon\Carbon::parse($project->due_date)->format('Y-m-d') : '' }}">
                    </div>
                </div>
                @if(!empty($project->completed_at))
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Completed Date</label>
                        <input type="text" class="form-control" value="{{ \Carbon\Carbon::parse($project->completed_at)->format('d-m-Y h:i A') }}" readonly>
                    </div>
                </div>
                @endif
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('project_lead_id', __('Project Head/Owner')) !!}
                        {!! Form::select('project_lead_id', App\User::forDropdown(session('user.business_id'), false), $project->project_lead_id, ['class' => 'form-control select2', 'placeholder' => __('Select Project Head/Owner')]) !!}
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('department_id', __('Department')) !!}
                        {!! Form::select('department_id', \App\Category::where('business_id', session('user.business_id'))->where('category_type', 'hrm_department')->pluck('name', 'id'), $project->department_id ?? null, ['class' => 'form-control select2', 'style' => 'width:100%;', 'placeholder' => __('Select Department')]) !!}
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('assigned_users', __('Assign Users')) !!}
                        {!! Form::select('assigned_users[]', App\User::forDropdown(session('user.business_id'), false), $project->users->pluck('id')->toArray(), ['class' => 'form-control select2', 'multiple']) !!}
                    </div>
                </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                {!! Form::label('priority', __('Priority')) !!}
                                {!! Form::select('priority', array_map(function ($lbl) { return __($lbl); }, \App\ProjectChecklist::PRIORITY_OPTIONS), \App\ProjectChecklist::sanitizePriority($project->priority ?? 'medium'), ['class' => 'form-control select2', 'style' => 'width:100%;']) !!}
                            </div>
                        </div>
                    </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('observer_users', __('Observer(s)')) !!}
                        {!! Form::select('observer_users[]', App\User::forDropdown(session('user.business_id'), false), $project->observers->pluck('id')->toArray(), ['class' => 'form-control select2', 'multiple', 'id' => 'observer_users']) !!}
                        <p class="help-block">@lang('Users who can view and track this project and its tasks')</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal-footer">
            <button type="submit" class="btn btn-primary">@lang('messages.save')</button>
            <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.close')</button>
        </div>

        {!! Form::close() !!}

    </div><!-- /.modal-content -->
</div><!-- /.modal-dialog -->

<script type="text/javascript">
    // Initialize select2 and validation when this modal content is inserted
    $(document).ready(function() {
        // Find the modal container - use project_modal class
        var $modal = $('.project_modal');
        
        // Wait a bit for modal to be fully loaded
        setTimeout(function() {
            // If select2 assets are available, init the select inside modal
            try {
                // Destroy existing select2 if any
                $('.select2', $modal).each(function() {
                    if ($(this).hasClass('select2-hidden-accessible')) {
                        $(this).select2('destroy');
                    }
                });
                
                // Initialize select2 with proper configuration for modal
                $('.select2', $modal).select2({ 
                    width: '100%', 
                    dropdownParent: $modal,
                    closeOnSelect: false  // Keep open for multiple selection, but we'll close manually
                });
                function normalizeTagValue(value) {
                    return (value || '').toString().trim().toLowerCase();
                }
                function dedupeTagOptions($select) {
                    if (!$select || !$select.length) {
                        return;
                    }
                    var seenOptionKeys = {};
                    $select.find('option').each(function() {
                        var optionValue = ($(this).val() || $(this).text() || '').toString().trim();
                        var normalized = normalizeTagValue(optionValue);
                        if (!normalized) {
                            return;
                        }
                        if (seenOptionKeys[normalized]) {
                            $(this).remove();
                            return;
                        }
                        seenOptionKeys[normalized] = true;
                    });
                }
                function tempTagColorFromText(text) {
                    var palette = ['#3c8dbc', '#00a65a', '#f39c12', '#dd4b39', '#605ca8', '#001f3f', '#39cccc', '#d81b60', '#ff851b', '#00c0ef', '#2ecc71', '#9b59b6'];
                    var source = (text || '').toString();
                    var hash = 0;
                    for (var i = 0; i < source.length; i++) {
                        hash = ((hash << 5) - hash) + source.charCodeAt(i);
                        hash |= 0;
                    }
                    return palette[Math.abs(hash) % palette.length];
                }
                function ensureTagOptionColor($select, rawTagValue) {
                    var tagValue = (rawTagValue || '').toString().trim();
                    if (!tagValue) {
                        return;
                    }
                    var $option = $select.find('option').filter(function () {
                        return normalizeTagValue($(this).val()) === normalizeTagValue(tagValue);
                    }).first();
                    if ($option.length && !$option.data('color')) {
                        var assignedColor = tempTagColorFromText(tagValue);
                        $option.attr('data-color', assignedColor).data('color', assignedColor);
                    }
                }
                dedupeTagOptions($('#project_tag_names', $modal));
                $('#project_tag_names', $modal).select2({
                    width: '100%',
                    dropdownParent: $modal,
                    tags: true,
                    tokenSeparators: [','],
                    placeholder: '{{ __("Add tags") }}',
                    createTag: function(params) {
                        var term = (params.term || '').trim();
                        if (!term) {
                            return null;
                        }
                        var normalized = normalizeTagValue(term);
                        var exists = false;
                        $('#project_tag_names option', $modal).each(function() {
                            if (normalizeTagValue($(this).val()) === normalized || normalizeTagValue($(this).text()) === normalized) {
                                exists = true;
                                return false;
                            }
                        });
                        if (exists) {
                            return null;
                        }
                        return { id: term, text: term, newTag: true };
                    }
                });
                var initialProjectTagValues = ($('#project_tag_names', $modal).val() || []).map(function(v) {
                    return (v || '').toString().trim();
                });
                var dedupedInitialProjectTagValues = [];
                var initialProjectTagSeen = {};
                initialProjectTagValues.forEach(function(v) {
                    var n = normalizeTagValue(v);
                    if (!n || initialProjectTagSeen[n]) {
                        return;
                    }
                    initialProjectTagSeen[n] = true;
                    dedupedInitialProjectTagValues.push(v);
                });
                if (dedupedInitialProjectTagValues.length !== initialProjectTagValues.length) {
                    $('#project_tag_names', $modal).val(dedupedInitialProjectTagValues).trigger('change.select2');
                }
                function colorizeTagChoices(selectId) {
                    var $select = $(selectId, $modal);
                    if (!$select.length) {
                        return;
                    }
                    $select.find('option:selected').each(function() {
                        ensureTagOptionColor($select, $(this).val());
                    });
                    var $container = $select.next('.select2').find('.select2-selection__choice');
                    $container.each(function() {
                        var raw = ($(this).attr('title') || '').trim();
                        ensureTagOptionColor($select, raw);
                        var $opt = $select.find('option').filter(function() {
                            return normalizeTagValue($(this).text()) === normalizeTagValue(raw) || normalizeTagValue($(this).val()) === normalizeTagValue(raw);
                        }).first();
                        var color = ($opt.data('color') || tempTagColorFromText(raw)).toString();
                        $(this).css({
                            'background-color': color,
                            'border-color': color,
                            'color': '#fff',
                            'border-radius': '14px',
                            'padding': '2px 8px'
                        });
                    });
                }
                colorizeTagChoices('#project_tag_names');
                $('#project_tag_names', $modal).on('select2:select', function(e) {
                    var picked = (((e || {}).params || {}).data || {}).text || '';
                    var normalizedPicked = normalizeTagValue(picked);
                    if (!normalizedPicked) {
                        return;
                    }
                    var canonical = null;
                    $(this).find('option').each(function() {
                        var optionNorm = normalizeTagValue($(this).val()) || normalizeTagValue($(this).text());
                        if (optionNorm === normalizedPicked) {
                            canonical = ($(this).val() || '').toString().trim();
                            return false;
                        }
                    });
                    if (canonical) {
                        var selectedValues = ($(this).val() || []).map(function(v) { return (v || '').toString().trim(); });
                        var deduped = [];
                        var seen = {};
                        selectedValues.forEach(function(v) {
                            var n = normalizeTagValue(v);
                            if (!n || seen[n]) {
                                return;
                            }
                            seen[n] = true;
                            deduped.push(n === normalizedPicked ? canonical : v);
                        });
                        $(this).val(deduped).trigger('change.select2');
                    }
                }).on('change select2:unselect', function() {
                    setTimeout(function() { colorizeTagChoices('#project_tag_names'); }, 0);
                });
                
                // For multiple select (Assign Users), close dropdown after selection
                $('select.select2[multiple]', $modal).off('select2:select select2:unselect').on('select2:select select2:unselect', function (e) {
                    var $select = $(this);
                    // Close dropdown after a short delay to allow selection to complete
                    setTimeout(function() {
                        $select.select2('close');
                    }, 150);
                });

                function syncProjectLeadToAssignedUsersInModal() {
                    var projectLeadId = $('#project_lead_id', $modal).val();
                    var $assignedUsers = $('#assigned_users', $modal);
                    if (!projectLeadId || !$assignedUsers.length) {
                        return;
                    }

                    projectLeadId = String(projectLeadId);
                    var selectedUsers = ($assignedUsers.val() || []).map(function(id) { return String(id); });
                    if (selectedUsers.indexOf(projectLeadId) === -1) {
                        selectedUsers.push(projectLeadId);
                        $assignedUsers.val(selectedUsers).trigger('change');
                    }
                }

                $('#project_lead_id', $modal).off('change.syncLead').on('change.syncLead', function () {
                    syncProjectLeadToAssignedUsersInModal();
                });
                syncProjectLeadToAssignedUsersInModal();
            } catch (e) {
                // select2 not loaded yet or already initialized
                console.log('Select2 initialization error:', e);
            }
        }, 100);

        // Initialize date pickers
        function initDatePickers() {
            var $datePickers = $('.date-picker', $modal);
            try {
                $datePickers.datepicker('destroy');
            } catch (e) {}
            if (typeof datepicker_date_format !== 'undefined') {
                $datePickers.datepicker({
                    format: datepicker_date_format,
                    autoclose: true,
                    todayHighlight: true,
                    showOnFocus: false
                });
            } else {
                $datePickers.datepicker({
                    format: 'dd/mm/yyyy',
                    autoclose: true,
                    todayHighlight: true,
                    showOnFocus: false
                });
            }
            $datePickers.blur();
            $datePickers.datepicker('hide');
        }
        initDatePickers();

        // Initialize jQuery validate if available
        if ($.fn.validate) {
            var projectFileExtensions = 'pdf|doc|docx|xls|xlsx|csv|txt|jpg|jpeg|png|gif|webp|zip|rar';
            var $projectForm = $('#project_form');
            $projectForm.validate({
                rules: {
                    project_file: {
                        extension: projectFileExtensions
                    }
                }
            });
            if ($.validator && $.validator.methods && $.validator.methods.accept) {
                var validator = $projectForm.data('validator');
                if (validator && validator.settings && validator.settings.rules && validator.settings.rules.project_file) {
                    delete validator.settings.rules.project_file.accept;
                }
            }
        }
    });
</script>