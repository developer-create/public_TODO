@extends('layouts.app')
@section('title', __('Add Project'))

@section('content')
<!-- Content Header (Page header) -->
<section class="content-header">
    <h1>@lang('Add Project')</h1>
</section>

<!-- Main content -->
<section class="content">
    {!! Form::open(['url' => action([\App\Http\Controllers\ProjectChecklistController::class, 'store']), 'method' => 'post', 'id' => 'project_form', 'files' => true]) !!}
        <div class="row">
            <div class="col-md-12">
                @component('components.widget', ['class' => 'box-primary'])
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                {!! Form::label('project_name', __('Project Name') . ':*') !!}
                                {!! Form::text('project_name', null, ['class' => 'form-control', 'required', 'placeholder' => __('Enter project name')]) !!}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                {!! Form::label('project_description', __('Project Description')) !!}
                                {!! Form::textarea('project_description', null, ['class' => 'form-control', 'rows' => 3, 'placeholder' => __('Enter project description')]) !!}
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                {!! Form::label('project_tags', __('Tags')) !!}
                                <select name="tag_names[]" id="project_tag_names" class="form-control select2" multiple style="width:100%;">
                                    @foreach(($project_tag_options ?? []) as $tag_name => $tag_label)
                                        <option value="{{ $tag_name }}" data-color="{{ ($project_tag_colors[$tag_name] ?? '#3c8dbc') }}">{{ $tag_label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                {!! Form::label('project_file', __('Upload File')) !!}
                                {!! Form::file('project_file', ['class' => 'form-control']) !!}
                                <p class="help-block">@lang('Allowed: documents, images, zip files')</p>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                {!! Form::label('start_date', __('Start Date')) !!}
                                {!! Form::text('start_date', null, ['class' => 'form-control date-picker', 'placeholder' => __('Select start date'), 'readonly']) !!}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                {!! Form::label('end_date', __('End Date')) !!}
                                {!! Form::text('end_date', null, ['class' => 'form-control date-picker', 'placeholder' => __('Select end date'), 'readonly']) !!}
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                {!! Form::label('manual_status', __('Project Status')) !!}
                                {!! Form::select('manual_status', array_combine(\App\ProjectChecklist::MANUAL_STATUS_OPTIONS, array_map(function ($s) { return __($s); }, \App\ProjectChecklist::MANUAL_STATUS_OPTIONS)), 'Not Started Yet', ['class' => 'form-control select2', 'style' => 'width:100%;', 'required']) !!}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                {!! Form::label('due_date', __('Due Date')) !!}
                                <input type="date" name="due_date" id="due_date" class="form-control" value="">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                {!! Form::label('project_lead_id', __('Project Head/Owner')) !!}
                                {!! Form::select('project_lead_id', App\User::forDropdown(session('user.business_id'), false), null, ['class' => 'form-control select2', 'placeholder' => __('Select Project Head/Owner')]) !!}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                {!! Form::label('department_id', __('Department')) !!}
                                {!! Form::select('department_id', \App\Category::where('business_id', session('user.business_id'))->where('category_type', 'hrm_department')->pluck('name', 'id'), null, ['class' => 'form-control select2', 'style' => 'width:100%;', 'placeholder' => __('Select Department')]) !!}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                {!! Form::label('assigned_users', __('Assign Users')) !!}
                                {!! Form::select('assigned_users[]', App\User::forDropdown(session('user.business_id'), false), null, ['class' => 'form-control select2', 'multiple']) !!}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                {!! Form::label('priority', __('Priority')) !!}
                                {!! Form::select('priority', array_map(function ($lbl) { return __($lbl); }, \App\ProjectChecklist::PRIORITY_OPTIONS), 'medium', ['class' => 'form-control select2', 'style' => 'width:100%;']) !!}
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                {!! Form::label('observer_users', __('Observer(s)')) !!}
                                {!! Form::select('observer_users[]', App\User::forDropdown(session('user.business_id'), false), null, ['class' => 'form-control select2', 'multiple', 'id' => 'observer_users']) !!}
                                <p class="help-block">@lang('Users who can view and track this project and its tasks')</p>
                            </div>
                        </div>
                    </div>
                @endcomponent
            </div>
        </div>
        <div class="row">
            <div class="col-md-12">
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">@lang('messages.save')</button>
                    <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'index']) }}" class="btn btn-default">@lang('messages.cancel')</a>
                </div>
            </div>
        </div>
    {!! Form::close() !!}
</section>
@endsection

@push('js')
<script type="text/javascript">
    $(document).ready(function() {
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
        $('.select2').select2({ width: '100%' });
        function normalizeTagValue(value) {
            return (value || '').toString().trim().toLowerCase();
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
        $('#project_tag_names').select2({
            width: '100%',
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
                $('#project_tag_names option').each(function() {
                    if (normalizeTagValue($(this).val()) === normalized || normalizeTagValue($(this).text()) === normalized) {
                        exists = true;
                        return false;
                    }
                });
                if (exists) {
                    return null;
                }
                return {
                    id: term,
                    text: term,
                    newTag: true
                };
            }
        });
        function colorizeTagChoices(selectId) {
            var $select = $(selectId);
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
        $('#project_tag_names').on('select2:select', function(e) {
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

        function syncProjectLeadToAssignedUsers() {
            var projectLeadId = $('#project_lead_id').val();
            var $assignedUsers = $('#assigned_users');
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

        $('#project_lead_id').on('change', function() {
            syncProjectLeadToAssignedUsers();
        });
        syncProjectLeadToAssignedUsers();
        
        // Initialize date pickers
        function initDatePickers() {
            if (typeof datepicker_date_format !== 'undefined') {
                $('.date-picker').datepicker({
                    format: datepicker_date_format,
                    autoclose: true,
                    todayHighlight: true
                });
            } else {
                $('.date-picker').datepicker({
                    format: 'dd/mm/yyyy',
                    autoclose: true,
                    todayHighlight: true
                });
            }
        }
        initDatePickers();
    });
</script>
@endpush