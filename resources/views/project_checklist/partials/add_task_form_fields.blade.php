@php
    $p = (string) ($idPrefix ?? '');
    $isGlobal = !empty($isGlobalAddTask);
    $modalUsers = $users ?? [];
    $modalDefaultUserIds = $isGlobal ? [] : [auth()->user()->id];
    $modalKras = $project_kras ?? [];
    $modalTagOptions = $task_tag_options ?? [];
    $modalTagColors = $task_tag_colors ?? [];
    $modalWorkflowStatuses = $task_workflow_statuses ?? [
        'incomplete' => 'Incomplete',
        'inprogress' => 'Inprogress',
        'complete' => 'Complete',
        'in_review' => 'In review',
        'correction_needed' => 'Correction Needed',
        'to_be_tested' => 'To Be tested',
        'cancelled' => 'Canclled',
    ];
@endphp

@if($isGlobal)
<div class="form-group">
    <label for="{{ $p }}project_checklist_id">@lang('Project'):*</label>
    <select name="project_checklist_id" id="{{ $p }}project_checklist_id" class="form-control select2" required style="width: 100%;">
        <option value="">@lang('messages.please_select')</option>
    </select>
</div>
@endif

<div class="form-group">
    {!! Form::label($p . 'task_user_ids', __('Assigned To') . ':') !!}
    {!! Form::select('user_ids[]', $modalUsers, $modalDefaultUserIds, ['class' => 'form-control select2', 'multiple', 'id' => $p . 'task_user_ids', 'style' => 'width: 100%;']) !!}
    @if(!$isGlobal)
        <script type="application/json" id="project_task_user_meta_json">{!! json_encode($task_user_meta ?? [], JSON_UNESCAPED_UNICODE) !!}</script>
        <script type="application/json" id="project_kras_by_designation_json">{!! json_encode($kras_by_designation ?? [], JSON_UNESCAPED_UNICODE) !!}</script>
    @endif
</div>
<div class="form-group">
    {!! Form::label($p . 'task_department_display', __('Department') . ':') !!}
    <input type="text" id="{{ $p }}task_department_display" class="form-control" readonly placeholder="@lang('Auto-fetched from Assigned To')">
</div>
<div class="form-group">
    {!! Form::label($p . 'task_name', __('Task Name') . ':*') !!}
    {!! Form::text('task_name', null, ['class' => 'form-control', 'id' => $p . 'task_name', 'required', 'placeholder' => __('Enter task name')]) !!}
</div>
<div class="form-group">
    {!! Form::label($p . 'task_category', __('Task Category')) !!}
    {!! Form::select('task_category', [
        '' => __('Please Select'),
        'Digital Marketing' => 'Digital Marketing',
        'Website' => 'Website',
        'Strategy' => 'Strategy',
        'Content Writing' => 'Content Writing',
        'Content Creation' => 'Content Creation',
        'Content Editing' => 'Content Editing',
        'Content Posting' => 'Content Posting',
        'Meta/Google Ads' => 'Meta/Google Ads',
        'IT' => 'IT',
    ], '', ['class' => 'form-control', 'id' => $p . 'task_category']) !!}
</div>
<div class="form-group">
    {!! Form::label($p . 'project_task_kra_select', 'KRA:') !!}
    {!! Form::select('kra_area_select', $modalKras, null, ['class' => 'form-control select2', 'id' => $p . 'project_task_kra_select', 'placeholder' => __('messages.please_select'), 'style' => 'width: 100%;']) !!}
</div>
<div class="form-group">
    {!! Form::label($p . 'project_task_kra_kpi_id', 'KPI:') !!}
    <select name="kra_kpi_id" id="{{ $p }}project_task_kra_kpi_id" class="form-control select2" style="width: 100%;">
        <option value="">@lang('messages.please_select')</option>
    </select>
    @if(!$isGlobal)
        <script type="application/json" id="project_kpis_by_kra_json">{!! json_encode($project_kpis_by_kra ?? [], JSON_UNESCAPED_UNICODE) !!}</script>
    @endif
</div>
<div class="row">
    <div class="col-md-4">
        <div class="form-group">
            {!! Form::label($p . 'start_date', __('Start Date') . ' & ' . __('Time')) !!}
            {!! Form::text('start_date', null, ['class' => 'form-control task-datetime-picker', 'id' => $p . 'start_date', 'placeholder' => __('Select start date'), 'readonly']) !!}
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            {!! Form::label($p . 'end_date', __('End Date') . ' & ' . __('Time')) !!}
            {!! Form::text('end_date', null, ['class' => 'form-control task-datetime-picker', 'id' => $p . 'end_date', 'placeholder' => __('Select end date'), 'readonly']) !!}
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            {!! Form::label($p . 'due_date', __('Due Date')) !!}
            <input type="date" name="due_date" id="{{ $p }}due_date" class="form-control" value="">
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            {!! Form::label($p . 'priority', __('Priority')) !!}
            {!! Form::select('priority', [
                'urgent' => __('Urgent'),
                'high' => __('High'),
                'medium' => __('Medium'),
                'low' => __('Low'),
            ], 'medium', ['class' => 'form-control', 'id' => $p . 'priority']) !!}
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            {!! Form::label($p . 'add_workflow_status', __('Status')) !!}
            <select name="workflow_status" id="{{ $p }}add_workflow_status" class="form-control">
                @foreach($modalWorkflowStatuses as $statusKey => $statusLabel)
                    @if($statusKey === 'complete' && !$isGlobal && empty($can_manage_task_status))
                        @continue
                    @endif
                    <option value="{{ $statusKey }}" {{ $statusKey === 'incomplete' ? 'selected' : '' }}>{{ $statusLabel }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>
<div class="form-group" id="{{ $p }}task_template_wrapper" style="display:none;">
    {!! Form::label($p . 'task_template', __('Task Template') . ':') !!}
    {!! Form::select('task_template', [
        'Video editor' => 'Video editor',
        'graphics designer' => 'graphics designer',
        'content writter' => 'content writter',
        'sharing' => 'sharing',
        'News' => 'News',
    ], null, ['class' => 'form-control', 'id' => $p . 'task_template', 'placeholder' => __('Select task template')]) !!}
</div>
<div id="{{ $p }}task_news_template_fields" style="display:none;">
    <div class="row">
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_news_event_date', 'Event Date') !!}{!! Form::text('template_news_event_date', null, ['class' => 'form-control', 'id' => $p . 'template_news_event_date']) !!}</div></div>
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_news_place', 'Place') !!}{!! Form::text('template_news_place', null, ['class' => 'form-control', 'id' => $p . 'template_news_place']) !!}</div></div>
    </div>
    <div class="row">
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_news_dist', 'Dist.') !!}{!! Form::text('template_news_dist', null, ['class' => 'form-control', 'id' => $p . 'template_news_dist']) !!}</div></div>
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_news_block', 'Block') !!}{!! Form::text('template_news_block', null, ['class' => 'form-control', 'id' => $p . 'template_news_block']) !!}</div></div>
    </div>
    <div class="row">
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_news_assembly_name', 'Assembly Name') !!}{!! Form::text('template_news_assembly_name', null, ['class' => 'form-control', 'id' => $p . 'template_news_assembly_name']) !!}</div></div>
    </div>
</div>
<div id="{{ $p }}task_video_template_fields" style="display:none;">
    <div class="row">
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_video_place', 'Place') !!}{!! Form::text('template_video_place', null, ['class' => 'form-control', 'id' => $p . 'template_video_place']) !!}</div></div>
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_video_date', 'Date') !!}{!! Form::text('template_video_date', null, ['class' => 'form-control', 'id' => $p . 'template_video_date']) !!}</div></div>
    </div>
    <div class="row">
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_video_program_name', 'Program Name') !!}{!! Form::text('template_video_program_name', null, ['class' => 'form-control', 'id' => $p . 'template_video_program_name']) !!}</div></div>
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_video_total_video_lenth', 'Total video lenth') !!}{!! Form::text('template_video_total_video_lenth', null, ['class' => 'form-control', 'id' => $p . 'template_video_total_video_lenth']) !!}</div></div>
    </div>
    <div class="row">
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_video_edit_from', 'Edit from') !!}{!! Form::text('template_video_edit_from', null, ['class' => 'form-control', 'id' => $p . 'template_video_edit_from']) !!}</div></div>
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_video_edit_to', 'Edit to') !!}{!! Form::text('template_video_edit_to', null, ['class' => 'form-control', 'id' => $p . 'template_video_edit_to']) !!}</div></div>
    </div>
    <div class="row">
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_video_color_grading', 'Color grading') !!}{!! Form::text('template_video_color_grading', null, ['class' => 'form-control', 'id' => $p . 'template_video_color_grading']) !!}</div></div>
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_video_contras', 'Contras') !!}{!! Form::text('template_video_contras', null, ['class' => 'form-control', 'id' => $p . 'template_video_contras']) !!}</div></div>
    </div>
    <div class="row">
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_video_light', 'Light') !!}{!! Form::text('template_video_light', null, ['class' => 'form-control', 'id' => $p . 'template_video_light']) !!}</div></div>
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_video_voice_over', 'Voice over') !!}{!! Form::text('template_video_voice_over', null, ['class' => 'form-control', 'id' => $p . 'template_video_voice_over']) !!}</div></div>
    </div>
</div>
<div id="{{ $p }}task_graphics_template_fields" style="display:none;">
    <div class="row">
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_graphics_topic_heading', 'Topic/heading') !!}{!! Form::text('template_graphics_topic_heading', null, ['class' => 'form-control', 'id' => $p . 'template_graphics_topic_heading']) !!}</div></div>
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_graphics_color_theme', 'Color Theme') !!}{!! Form::text('template_graphics_color_theme', null, ['class' => 'form-control', 'id' => $p . 'template_graphics_color_theme']) !!}</div></div>
    </div>
    <div class="row">
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_graphics_font_style', 'Font Style') !!}{!! Form::text('template_graphics_font_style', null, ['class' => 'form-control', 'id' => $p . 'template_graphics_font_style']) !!}</div></div>
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_graphics_language', 'Language') !!}{!! Form::text('template_graphics_language', null, ['class' => 'form-control', 'id' => $p . 'template_graphics_language']) !!}</div></div>
    </div>
    <div class="row">
        <div class="col-md-12">
            <div class="form-group reference-links-block">
                <label>Reference Links</label>
                <div id="{{ $p }}template_graphics_reference_links_wrap" class="reference-links-wrap"></div>
                <button type="button" class="btn btn-primary btn-sm btn-add-reference-link" data-wrap="#{{ $p }}template_graphics_reference_links_wrap" data-name="template_graphics_reference_links[]"><i class="fa fa-plus"></i> Add link</button>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12"><div class="form-group">{!! Form::label($p . 'template_graphics_design_brief', 'Design Brief / Instructions') !!}{!! Form::textarea('template_graphics_design_brief', null, ['class' => 'form-control', 'id' => $p . 'template_graphics_design_brief', 'rows' => 3]) !!}</div></div>
    </div>
</div>
<div id="{{ $p }}task_content_template_fields" style="display:none;">
    <div class="row">
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_content_topic_title', 'Topic / Title') !!}{!! Form::text('template_content_topic_title', null, ['class' => 'form-control', 'id' => $p . 'template_content_topic_title']) !!}</div></div>
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_content_content_type', 'Content Type') !!}{!! Form::text('template_content_content_type', null, ['class' => 'form-control', 'id' => $p . 'template_content_content_type', 'placeholder' => 'Blog, Caption, Script, Article, Ad Copy']) !!}</div></div>
    </div>
    <div class="row">
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_content_platform', 'Platform') !!}{!! Form::text('template_content_platform', null, ['class' => 'form-control', 'id' => $p . 'template_content_platform', 'placeholder' => 'Website, Instagram, Facebook, YouTube']) !!}</div></div>
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_content_language', 'Language') !!}{!! Form::text('template_content_language', null, ['class' => 'form-control', 'id' => $p . 'template_content_language']) !!}</div></div>
    </div>
    <div class="row">
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_content_word_limit', 'Word Limit') !!}{!! Form::text('template_content_word_limit', null, ['class' => 'form-control', 'id' => $p . 'template_content_word_limit']) !!}</div></div>
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_content_target_audience', 'Target Audience') !!}{!! Form::text('template_content_target_audience', null, ['class' => 'form-control', 'id' => $p . 'template_content_target_audience']) !!}</div></div>
    </div>
    <div class="row">
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_content_keywords', 'Keywords') !!}{!! Form::text('template_content_keywords', null, ['class' => 'form-control', 'id' => $p . 'template_content_keywords']) !!}</div></div>
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_content_tone_of_content', 'Tone of Content') !!}{!! Form::text('template_content_tone_of_content', null, ['class' => 'form-control', 'id' => $p . 'template_content_tone_of_content', 'placeholder' => 'Professional, Casual, Emotional']) !!}</div></div>
    </div>
    <div class="row">
        <div class="col-md-6">
            <div class="form-group reference-links-block">
                <label>Reference Links</label>
                <div id="{{ $p }}template_content_reference_links_wrap" class="reference-links-wrap"></div>
                <button type="button" class="btn btn-primary btn-sm btn-add-reference-link" data-wrap="#{{ $p }}template_content_reference_links_wrap" data-name="template_content_reference_links[]"><i class="fa fa-plus"></i> Add link</button>
            </div>
        </div>
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_content_competitor_reference', 'Competitor Reference') !!}{!! Form::text('template_content_competitor_reference', null, ['class' => 'form-control', 'id' => $p . 'template_content_competitor_reference']) !!}</div></div>
    </div>
    <div class="row">
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_content_hashtags_required', 'Hashtags Required') !!}{!! Form::text('template_content_hashtags_required', null, ['class' => 'form-control', 'id' => $p . 'template_content_hashtags_required']) !!}</div></div>
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_content_content_purpose', 'Content Purpose') !!}{!! Form::text('template_content_content_purpose', null, ['class' => 'form-control', 'id' => $p . 'template_content_content_purpose', 'placeholder' => 'Promotion, Awareness, Engagement']) !!}</div></div>
    </div>
    <div class="row">
        <div class="col-md-12"><div class="form-group">{!! Form::label($p . 'template_content_content_brief', 'Content Brief / Instructions') !!}{!! Form::textarea('template_content_content_brief', null, ['class' => 'form-control', 'id' => $p . 'template_content_content_brief', 'rows' => 3]) !!}</div></div>
    </div>
</div>
<div id="{{ $p }}task_sharing_template_fields" style="display:none;">
    <div class="row">
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_sharing_platform_name', 'Platform Name') !!}{!! Form::text('template_sharing_platform_name', null, ['class' => 'form-control', 'id' => $p . 'template_sharing_platform_name', 'placeholder' => 'Facebook, Instagram, YouTube, Twitter, LinkedIn']) !!}</div></div>
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_sharing_post_type', 'Post Type') !!}{!! Form::text('template_sharing_post_type', null, ['class' => 'form-control', 'id' => $p . 'template_sharing_post_type', 'placeholder' => 'Image, Reel, Video, Story, Carousel']) !!}</div></div>
    </div>
    <div class="row">
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_sharing_post_title_campaign', 'Post Title / Campaign Name') !!}{!! Form::text('template_sharing_post_title_campaign', null, ['class' => 'form-control', 'id' => $p . 'template_sharing_post_title_campaign']) !!}</div></div>
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_sharing_caption_status', 'Caption Status') !!}{!! Form::text('template_sharing_caption_status', null, ['class' => 'form-control', 'id' => $p . 'template_sharing_caption_status']) !!}</div></div>
    </div>
    <div class="row">
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_sharing_hashtags', 'Hashtags') !!}{!! Form::text('template_sharing_hashtags', null, ['class' => 'form-control', 'id' => $p . 'template_sharing_hashtags']) !!}</div></div>
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_sharing_mentions_tags', 'Mentions / Tags') !!}{!! Form::text('template_sharing_mentions_tags', null, ['class' => 'form-control', 'id' => $p . 'template_sharing_mentions_tags']) !!}</div></div>
    </div>
    <div class="row">
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_sharing_posting_date_time', 'Posting Date & Time') !!}{!! Form::text('template_sharing_posting_date_time', null, ['class' => 'form-control', 'id' => $p . 'template_sharing_posting_date_time']) !!}</div></div>
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_sharing_scheduled_or_manual', 'Scheduled or Manual Post') !!}{!! Form::text('template_sharing_scheduled_or_manual', null, ['class' => 'form-control', 'id' => $p . 'template_sharing_scheduled_or_manual', 'placeholder' => 'Scheduled / Manual']) !!}</div></div>
    </div>
    <div class="row">
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_sharing_thumbnail_cover_added', 'Thumbnail / Cover Added') !!}{!! Form::text('template_sharing_thumbnail_cover_added', null, ['class' => 'form-control', 'id' => $p . 'template_sharing_thumbnail_cover_added', 'placeholder' => 'Yes / No']) !!}</div></div>
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_sharing_cta_link_added', 'CTA/LINK Added') !!}{!! Form::text('template_sharing_cta_link_added', null, ['class' => 'form-control', 'id' => $p . 'template_sharing_cta_link_added']) !!}</div></div>
    </div>
    <div class="row">
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_sharing_shared_groups_pages_count', 'Shared Groups / Pages Count') !!}{!! Form::text('template_sharing_shared_groups_pages_count', null, ['class' => 'form-control', 'id' => $p . 'template_sharing_shared_groups_pages_count']) !!}</div></div>
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_sharing_boost_required', 'Boost Required') !!}{!! Form::text('template_sharing_boost_required', null, ['class' => 'form-control', 'id' => $p . 'template_sharing_boost_required', 'placeholder' => 'Yes / No']) !!}</div></div>
    </div>
    <div class="row">
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_sharing_boost_budget', 'Boost Budget') !!}{!! Form::text('template_sharing_boost_budget', null, ['class' => 'form-control', 'id' => $p . 'template_sharing_boost_budget']) !!}</div></div>
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_sharing_audience_target', 'Audience Target') !!}{!! Form::text('template_sharing_audience_target', null, ['class' => 'form-control', 'id' => $p . 'template_sharing_audience_target']) !!}</div></div>
    </div>
    <div class="row">
        <div class="col-md-6"><div class="form-group">{!! Form::label($p . 'template_sharing_posting_status', 'Posting Status') !!}{!! Form::text('template_sharing_posting_status', null, ['class' => 'form-control', 'id' => $p . 'template_sharing_posting_status']) !!}</div></div>
    </div>
</div>
<div class="form-group">
    <label for="{{ $p }}task_tag_names">@lang('Tags'):</label>
    <select name="tag_names[]" id="{{ $p }}task_tag_names" class="form-control select2" multiple style="width:100%;">
        @foreach($modalTagOptions as $tag_name => $tag_label)
            <option value="{{ (string) $tag_name }}" data-color="{{ ($modalTagColors[$tag_name] ?? '#3c8dbc') }}">{{ (string) $tag_label }}</option>
        @endforeach
    </select>
</div>
<div class="form-group">
    {!! Form::label($p . 'task_file', __('Upload File') . ':') !!}
    {!! Form::file('task_file', ['class' => 'form-control', 'id' => $p . 'task_file']) !!}
</div>
<div id="{{ $p }}task_template_common_fields" style="display:none;">
    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                <label for="{{ $p }}template_raw_data_link">Raw Data Link</label>
                <input type="text" name="template_raw_data_link" id="{{ $p }}template_raw_data_link" class="form-control" placeholder="https://">
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                <label for="{{ $p }}template_final_data_link">Final Data Link</label>
                <input type="text" name="template_final_data_link" id="{{ $p }}template_final_data_link" class="form-control" placeholder="https://">
            </div>
        </div>
    </div>
</div>
<div class="form-group">
    <label for="{{ $p }}remark" id="{{ $p }}add_task_remark_label">@lang('Task Description')</label>
    {!! Form::textarea('remark', null, ['class' => 'form-control', 'rows' => 3, 'id' => $p . 'remark', 'placeholder' => __('Enter task description')]) !!}
</div>
