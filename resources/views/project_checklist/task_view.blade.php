@extends('layouts.app')
@section('title', __('Task view'))

@section('css')
<style>
    .reference-links-block {
        margin-bottom: 4px;
    }
    .reference-links-wrap {
        margin-bottom: 6px;
    }
    .reference-link-row {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 8px;
    }
    .reference-link-row:last-child {
        margin-bottom: 0;
    }
    .reference-link-row .reference-link-input {
        flex: 1;
        min-width: 0;
        border-radius: 4px;
    }
    .btn-remove-reference-link {
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        min-width: 32px;
        padding: 0;
        background: #fff;
        border: 1px solid #e4b4b4;
        color: #c9302c;
        border-radius: 4px;
        box-shadow: none;
        cursor: pointer;
    }
    .btn-remove-reference-link:hover,
    .btn-remove-reference-link:focus {
        background: #d9534f;
        border-color: #d43f3a;
        color: #fff;
        outline: none;
    }
    .btn-remove-reference-link .reference-link-remove-x {
        display: block;
        font-size: 20px;
        line-height: 1;
        font-weight: 400;
        font-family: Arial, Helvetica, sans-serif;
        margin-top: -1px;
        pointer-events: none;
    }
    .btn-add-reference-link {
        margin-top: 4px;
        font-weight: 600;
        border-radius: 4px;
        padding: 4px 10px;
    }
    .btn-add-reference-link .fa {
        margin-right: 4px;
    }
</style>
@endsection

@php
    $priorityLabels = [
        'urgent' => __('Urgent'),
        'high' => __('High'),
        'medium' => __('Medium'),
        'low' => __('Low'),
    ];
    $p = $task->priority ?: 'medium';
    $priorityLabel = $priorityLabels[$p] ?? ucfirst((string) $p);
    $priorityClass = 'label-default';
    if ($p === 'urgent') {
        $priorityClass = 'label-danger';
    } elseif ($p === 'high') {
        $priorityClass = 'label-warning';
    } elseif ($p === 'medium') {
        $priorityClass = 'label-info';
    } elseif ($p === 'low') {
        $priorityClass = 'label-success';
    }
    $projectLead = $task->project->projectLead ?? null;
    $projectLeadName = '—';
    if ($projectLead) {
        $projectLeadName = $projectLead->user_full_name ?? trim(($projectLead->surname ?? '') . ' ' . ($projectLead->first_name ?? '') . ' ' . ($projectLead->last_name ?? ''));
        $projectLeadName = $projectLeadName !== '' ? $projectLeadName : '—';
    }
    $taskTemplateFields = $task->task_template_fields;
    if (is_string($taskTemplateFields)) {
        $taskTemplateFields = json_decode($taskTemplateFields, true);
    }
    $taskTemplateFields = is_array($taskTemplateFields) ? $taskTemplateFields : [];
    $taskTemplateName = $task->task_template ?? '';
    $normalizedReferenceLinks = [];
    if (in_array($taskTemplateName, ['graphics designer', 'content writter'], true)) {
        if (! empty($taskTemplateFields['reference_links']) && is_array($taskTemplateFields['reference_links'])) {
            $normalizedReferenceLinks = array_values(array_filter(array_map('trim', $taskTemplateFields['reference_links']), function ($v) {
                return $v !== '';
            }));
        } elseif (! empty($taskTemplateFields['reference_link'])) {
            $legacyRef = $taskTemplateFields['reference_link'];
            if (is_array($legacyRef)) {
                $normalizedReferenceLinks = array_values(array_filter(array_map('trim', $legacyRef), function ($v) {
                    return $v !== '';
                }));
            } else {
                $legacyText = trim((string) $legacyRef);
                if ($legacyText !== '') {
                    $normalizedReferenceLinks = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $legacyText)), function ($v) {
                        return $v !== '';
                    }));
                }
            }
        }
        $taskTemplateFields['reference_links'] = $normalizedReferenceLinks;
    }
    $referenceLinksInputName = $taskTemplateName === 'graphics designer'
        ? 'template_graphics_reference_links[]'
        : 'template_content_reference_links[]';
    $videoTemplateLabels = [
        'place' => 'Place',
        'date' => 'Date',
        'program_name' => 'Program Name',
        'total_video_lenth' => 'Total video lenth',
        'edit_from' => 'Edit from',
        'edit_to' => 'Edit to',
        'color_grading' => 'Color grading',
        'contras' => 'Contras',
        'light' => 'Light',
        'voice_over' => 'Voice over',
    ];
    $graphicsTemplateLabels = [
        'topic_heading' => 'Topic/heading',
        'color_theme' => 'Color Theme',
        'font_style' => 'Font Style',
        'reference_links' => 'Reference Links',
        'language' => 'Language',
        'design_brief' => 'Design Brief / Instructions',
    ];
    $videoTemplateInputNames = [
        'place' => 'template_video_place',
        'date' => 'template_video_date',
        'program_name' => 'template_video_program_name',
        'total_video_lenth' => 'template_video_total_video_lenth',
        'edit_from' => 'template_video_edit_from',
        'edit_to' => 'template_video_edit_to',
        'color_grading' => 'template_video_color_grading',
        'contras' => 'template_video_contras',
        'light' => 'template_video_light',
        'voice_over' => 'template_video_voice_over',
    ];
    $graphicsTemplateInputNames = [
        'topic_heading' => 'template_graphics_topic_heading',
        'color_theme' => 'template_graphics_color_theme',
        'font_style' => 'template_graphics_font_style',
        'language' => 'template_graphics_language',
        'design_brief' => 'template_graphics_design_brief',
    ];
    $contentTemplateLabels = [
        'topic_title' => 'Topic / Title',
        'content_type' => 'Content Type',
        'platform' => 'Platform',
        'language' => 'Language',
        'word_limit' => 'Word Limit',
        'target_audience' => 'Target Audience',
        'keywords' => 'Keywords',
        'tone_of_content' => 'Tone of Content',
        'reference_links' => 'Reference Links',
        'competitor_reference' => 'Competitor Reference',
        'hashtags_required' => 'Hashtags Required',
        'content_purpose' => 'Content Purpose',
        'content_brief' => 'Content Brief / Instructions',
    ];
    $contentTemplateInputNames = [
        'topic_title' => 'template_content_topic_title',
        'content_type' => 'template_content_content_type',
        'platform' => 'template_content_platform',
        'language' => 'template_content_language',
        'word_limit' => 'template_content_word_limit',
        'target_audience' => 'template_content_target_audience',
        'keywords' => 'template_content_keywords',
        'tone_of_content' => 'template_content_tone_of_content',
        'competitor_reference' => 'template_content_competitor_reference',
        'hashtags_required' => 'template_content_hashtags_required',
        'content_purpose' => 'template_content_content_purpose',
        'content_brief' => 'template_content_content_brief',
    ];
    $sharingTemplateLabels = [
        'platform_name' => 'Platform Name',
        'post_type' => 'Post Type',
        'post_title_campaign' => 'Post Title / Campaign Name',
        'caption_status' => 'Caption Status',
        'hashtags' => 'Hashtags',
        'mentions_tags' => 'Mentions / Tags',
        'posting_date_time' => 'Posting Date & Time',
        'scheduled_or_manual' => 'Scheduled or Manual Post',
        'thumbnail_cover_added' => 'Thumbnail / Cover Added',
        'cta_link_added' => 'CTA/LINK Added',
        'shared_groups_pages_count' => 'Shared Groups / Pages Count',
        'boost_required' => 'Boost Required',
        'boost_budget' => 'Boost Budget',
        'audience_target' => 'Audience Target',
        'posting_status' => 'Posting Status',
    ];
    $sharingTemplateInputNames = [
        'platform_name' => 'template_sharing_platform_name',
        'post_type' => 'template_sharing_post_type',
        'post_title_campaign' => 'template_sharing_post_title_campaign',
        'caption_status' => 'template_sharing_caption_status',
        'hashtags' => 'template_sharing_hashtags',
        'mentions_tags' => 'template_sharing_mentions_tags',
        'posting_date_time' => 'template_sharing_posting_date_time',
        'scheduled_or_manual' => 'template_sharing_scheduled_or_manual',
        'thumbnail_cover_added' => 'template_sharing_thumbnail_cover_added',
        'cta_link_added' => 'template_sharing_cta_link_added',
        'shared_groups_pages_count' => 'template_sharing_shared_groups_pages_count',
        'boost_required' => 'template_sharing_boost_required',
        'boost_budget' => 'template_sharing_boost_budget',
        'audience_target' => 'template_sharing_audience_target',
        'posting_status' => 'template_sharing_posting_status',
    ];
    $newsTemplateLabels = [
        'event_date' => 'Event Date',
        'place' => 'Place',
        'dist' => 'Dist.',
        'block' => 'Block',
        'assembly_name' => 'Assembly Name',
    ];
    $newsTemplateInputNames = [
        'event_date' => 'template_news_event_date',
        'place' => 'template_news_place',
        'dist' => 'template_news_dist',
        'block' => 'template_news_block',
        'assembly_name' => 'template_news_assembly_name',
    ];
    $templateTextareaKeys = ['design_brief', 'content_brief'];
    $templateLinkKeys = ['competitor_reference', 'cta_link_added', 'raw_data_link', 'final_data_link'];
    $templateMultiLinkKeys = ['reference_links'];
    $rawDataLink = trim((string) ($taskTemplateFields['raw_data_link'] ?? ''));
    $finalDataLink = trim((string) ($taskTemplateFields['final_data_link'] ?? ''));
    if ($taskTemplateName === 'graphics designer') {
        $activeTemplateLabels = $graphicsTemplateLabels;
        $activeTemplateInputNames = $graphicsTemplateInputNames;
    } elseif ($taskTemplateName === 'content writter') {
        $activeTemplateLabels = $contentTemplateLabels;
        $activeTemplateInputNames = $contentTemplateInputNames;
    } elseif ($taskTemplateName === 'sharing') {
        $activeTemplateLabels = $sharingTemplateLabels;
        $activeTemplateInputNames = $sharingTemplateInputNames;
    } elseif ($taskTemplateName === 'News') {
        $activeTemplateLabels = $newsTemplateLabels;
        $activeTemplateInputNames = $newsTemplateInputNames;
    } else {
        $activeTemplateLabels = $videoTemplateLabels;
        $activeTemplateInputNames = $videoTemplateInputNames;
    }
    $canEditTemplateFields = auth()->user()->can('project_checklist.update');
@endphp

@section('content')
<section class="content-header">
    <h1>@lang('Task view')
        <small>{{ $task->task_name }}</small>
    </h1>
    <ol class="breadcrumb">
        <li><a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'index']) }}"><i class="fa fa-dashboard"></i> @lang('Project Checklists')</a></li>
        <li><a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'show'], [$task->project_checklist_id]) }}">{{ $task->project->project_name ?? '' }}</a></li>
        <li class="active">@lang('Task')</li>
    </ol>
</section>

<section class="content">
    @if(session('status'))
        <div class="alert alert-{{ session('status_type') === 'error' ? 'danger' : 'success' }} alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            {{ session('status') }}
        </div>
    @endif
    <div class="row">
        <div class="col-md-12">
            <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'show'], [$task->project_checklist_id]) }}" class="btn btn-default btn-sm margin-bottom">
                <i class="fa fa-arrow-left"></i> @lang('Back to project')
            </a>
        </div>
    </div>

    @component('components.widget', ['class' => 'box-primary', 'title' => __('Task details')])
        <div class="row">
            <div class="col-md-6">
                <div class="table-responsive">
                    <table class="table table-bordered table-condensed task-detail-table">
                        <tbody>
                            <tr>
                                <th style="width: 40%;">@lang('Project')</th>
                                <td>{{ $task->project->project_name ?? '—' }}</td>
                            </tr>
                            <tr>
                                <th>@lang('Project Lead')</th>
                                <td>{{ $projectLeadName }}</td>
                            </tr>
                            <tr>
                                <th>@lang('Task Name')</th>
                                <td>{{ $task->task_name }}</td>
                            </tr>
                            <tr>
                                <th>@lang('Status')</th>
                                <td>
                                    @if((int) $task->status === 1)
                                        @lang('Completed')
                                    @elseif(($task->review_status ?? '') === 'in_review')
                                        @lang('In Review')
                                    @else
                                        @lang('Incomplete')
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>@lang('Priority')</th>
                                <td><span class="label {{ $priorityClass }}">{{ $priorityLabel }}</span></td>
                            </tr>
                            <tr>
                                <th>@lang('Tags')</th>
                                <td>
                                    @if(!empty($task->tags) && $task->tags->count() > 0)
                                        @foreach($task->tags as $tag)
                                            <span class="label" style="background-color: {{ $tag->color ?: '#3c8dbc' }} !important; color: #fff; margin-right: 4px;">{{ $tag->name }}</span>
                                        @endforeach
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>@lang('Task Template')</th>
                                <td>{{ $task->task_template ?: '—' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-md-6">
                <div class="table-responsive">
                    <table class="table table-bordered table-condensed task-detail-table">
                        <tbody>
                            <tr>
                                <th style="width: 40%;">@lang('Start Date')</th>
                                <td>{{ $task->start_date ? display_format_datetime($task->start_date) : '—' }}</td>
                            </tr>
                            <tr>
                                <th>@lang('End Date')</th>
                                <td>{{ $task->end_date ? display_format_datetime($task->end_date) : '—' }}</td>
                            </tr>
                            <tr>
                                <th>@lang('Due Date')</th>
                                <td>{{ ! empty($task->due_date) ? display_format_date($task->due_date) : '—' }}</td>
                            </tr>
                            <tr>
                                <th>@lang('Assigned To')</th>
                                <td>
                                    @if($task->assignedUser)
                                        {{ $task->assignedUser->user_full_name ?? trim(($task->assignedUser->surname ?? '') . ' ' . ($task->assignedUser->first_name ?? '') . ' ' . ($task->assignedUser->last_name ?? '')) }}
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>@lang('Department')</th>
                                <td>{{ $task->assignedUser && $task->assignedUser->department ? ($task->assignedUser->department->name ?? '—') : '—' }}</td>
                            </tr>
                            <tr>
                                <th>@lang('Created')</th>
                                <td>{{ $task->created_at ? $task->created_at->format('d/m/Y H:i') : '—' }}</td>
                            </tr>
                            <tr>
                                <th>@lang('Last updated')</th>
                                <td>{{ $task->updated_at ? $task->updated_at->format('d/m/Y H:i') : '—' }}</td>
                            </tr>
                            <tr>
                                <th>@lang('Task file')</th>
                                <td>
                                    @if(!empty($task->file_path))
                                        <a href="{{ route('project-tasks.download-file', ['task_id' => $task->id]) }}" target="_blank" class="btn btn-xs btn-primary">
                                            <i class="fa fa-download"></i> @lang('View / Download')
                                        </a>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @if(in_array($task->task_template ?? '', ['Video editor', 'graphics designer', 'content writter', 'sharing', 'News'], true))
            <div class="row">
                <div class="col-md-12">
                    <form id="task_template_fields_form">
                        @csrf
                        <div class="table-responsive">
                            <table class="table table-bordered table-condensed task-detail-table" style="margin-bottom: 10px;">
                                <tbody>
                                    @foreach($activeTemplateLabels as $key => $label)
                                        @php
                                            $inputName = $activeTemplateInputNames[$key] ?? '';
                                            $fieldValue = $taskTemplateFields[$key] ?? '';
                                        @endphp
                                        <tr>
                                            <th style="width: 22%; vertical-align: top;">{{ $label }}</th>
                                            <td>
                                                @if(in_array($key, $templateMultiLinkKeys, true))
                                                    @if($canEditTemplateFields)
                                                        <div class="reference-links-block">
                                                            <div id="task_view_reference_links_wrap" class="reference-links-wrap">
                                                                @foreach(($normalizedReferenceLinks ?: ['']) as $refLink)
                                                                    <div class="reference-link-row">
                                                                        <input type="text" class="form-control input-sm reference-link-input" name="{{ $referenceLinksInputName }}" value="{{ $refLink }}" placeholder="https://">
                                                                        <button type="button" class="btn-remove-reference-link" title="Remove link" aria-label="Remove link"><span class="reference-link-remove-x">&times;</span></button>
                                                                    </div>
                                                                @endforeach
                                                            </div>
                                                            <button type="button" class="btn btn-primary btn-sm btn-add-reference-link" data-wrap="#task_view_reference_links_wrap" data-name="{{ $referenceLinksInputName }}"><i class="fa fa-plus"></i> Add link</button>
                                                        </div>
                                                    @elseif(!empty($normalizedReferenceLinks))
                                                        <ul class="list-unstyled" style="margin-bottom:0;">
                                                            @foreach($normalizedReferenceLinks as $refLink)
                                                                <li style="margin-bottom:4px;"><a href="{{ $refLink }}" target="_blank" rel="noopener">{{ $refLink }}</a></li>
                                                            @endforeach
                                                        </ul>
                                                    @else
                                                        —
                                                    @endif
                                                @elseif($canEditTemplateFields)
                                                    @if(in_array($key, $templateTextareaKeys, true))
                                                        <textarea name="{{ $inputName }}" class="form-control input-sm" rows="3">{{ $fieldValue }}</textarea>
                                                    @else
                                                        <input type="text" name="{{ $inputName }}" class="form-control input-sm" value="{{ $fieldValue }}">
                                                    @endif
                                                @else
                                                    @if(in_array($key, $templateLinkKeys, true) && !empty($fieldValue))
                                                        <a href="{{ $fieldValue }}" target="_blank" rel="noopener">{{ $fieldValue }}</a>
                                                    @elseif(in_array($key, $templateTextareaKeys, true) && $fieldValue !== '')
                                                        {!! nl2br(e($fieldValue)) !!}
                                                    @else
                                                        {{ $fieldValue !== '' ? $fieldValue : '—' }}
                                                    @endif
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                    <tr>
                                        <th style="width: 22%; vertical-align: top;">Raw Data Link</th>
                                        <td>
                                            @if($canEditTemplateFields)
                                                <input type="text" name="template_raw_data_link" class="form-control input-sm" value="{{ $rawDataLink }}" placeholder="https://">
                                            @elseif($rawDataLink !== '')
                                                <a href="{{ $rawDataLink }}" target="_blank" rel="noopener">{{ $rawDataLink }}</a>
                                            @else
                                                —
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <th style="width: 22%; vertical-align: top;">Final Data Link</th>
                                        <td>
                                            @if($canEditTemplateFields)
                                                <input type="text" name="template_final_data_link" class="form-control input-sm" value="{{ $finalDataLink }}" placeholder="https://">
                                            @elseif($finalDataLink !== '')
                                                <a href="{{ $finalDataLink }}" target="_blank" rel="noopener">{{ $finalDataLink }}</a>
                                            @else
                                                —
                                            @endif
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        @if($canEditTemplateFields)
                            <button type="submit" class="btn btn-primary btn-sm" id="task_template_fields_submit">
                                <i class="fa fa-save"></i> @lang('messages.save')
                            </button>
                        @endif
                    </form>
                </div>
            </div>
        @endif
        <div class="row">
            <div class="col-md-12">
                <div class="table-responsive">
                    <table class="table table-bordered table-condensed task-detail-table" style="margin-bottom: 0;">
                        <tbody>
                            <tr>
                                <th style="width: 20%;">@lang('Description')</th>
                                @php $taskDescVal = (string) ($task->description ?? ''); @endphp
                                <td>{!! $taskDescVal !== strip_tags($taskDescVal) ? $taskDescVal : nl2br(e($taskDescVal)) !!}</td>
                            </tr>
                            <tr>
                                <th style="width: 20%;">
                                    @if(($task->task_template ?? '') === 'Video editor')
                                        @lang('Remark') / video editing direction
                                    @else
                                        @lang('Remark')
                                    @endif
                                </th>
                                <td>{!! nl2br(e($task->remark ?? '')) !!}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endcomponent

    @component('components.widget', ['class' => 'box-info', 'title' => __('Comments, documents & ticket')])
        <ul class="nav nav-tabs" id="task_view_tabs">
            <li class="active"><a href="#tab_timeline" data-toggle="tab">@lang('Comments') <span class="badge bg-blue">{{ $task->comments->count() }}</span></a></li>
            <li><a href="#tab_documents" data-toggle="tab">@lang('Documents & files') <span class="badge bg-blue">{{ $documentComments->count() }}</span></a></li>
            <li><a href="#tab_ticket" data-toggle="tab">@lang('Ticket') <span class="badge bg-blue">{{ $taskTickets->count() }}</span></a></li>
            <li><a href="#tab_checklist" data-toggle="tab">@lang('Checklist') <span class="badge bg-blue">{{ $taskChecklistItems->count() }}</span></a></li>
            <li><a href="#tab_task_timeline" data-toggle="tab">@lang('Timeline')</a></li>
        </ul>
        <div class="tab-content" style="padding-top: 15px;">
            <div class="tab-pane active" id="tab_timeline">
                <p class="text-muted">@lang('Chronological updates and comments for this task.')</p>

                @if($timelineComments->isEmpty())
                    <p class="text-center text-muted">@lang('No comments yet')</p>
                @else
                    <ul class="timeline timeline-inverse" style="list-style: none; padding-left: 0;">
                        @foreach($timelineComments as $comment)
                            <li style="margin-bottom: 20px; border-left: 3px solid #3c8dbc; padding-left: 15px;">
                                <div class="timeline-item" style="background: #f9f9f9; padding: 12px; border-radius: 4px;">
                                    @php
                                        $commentedBy = $comment->user
                                            ? ($comment->user->user_full_name ?? trim(($comment->user->surname ?? '') . ' ' . ($comment->user->first_name ?? '') . ' ' . ($comment->user->last_name ?? '')))
                                            : __('Unknown User');
                                    @endphp
                                    <div style="text-align: right; font-size: 12px; font-weight: 700; color: #000; margin-bottom: 8px;">
                                        {{ $commentedBy }} - {{ $comment->created_at ? $comment->created_at->format('d/m/Y H:i') : '' }}
                                    </div>
                                    <div class="timeline-body" style="white-space: pre-wrap;">{{ $comment->comment ?? '' }}</div>
                                    @if(!empty($comment->document_path))
                                        <div style="margin-top: 8px;">
                                            <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'downloadDocument'], $comment->id) }}" class="btn btn-xs btn-primary" target="_blank">
                                                <i class="fa fa-paperclip"></i> {{ $comment->document_name ?? __('Download') }}
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @can('project_checklist.update')
                    <hr>
                    <h4>@lang('Add comment')</h4>
                    <form id="task_view_comment_form" enctype="multipart/form-data">
                        @csrf
                        <div class="form-group">
                            <label>@lang('Day by Day Progress / Comment') <span class="text-danger">*</span></label>
                            <textarea name="comment" class="form-control" rows="4" required placeholder="@lang('Enter your progress update or comment...')"></textarea>
                        </div>
                        <div class="form-group">
                            <label>@lang('Attach Document') ({{ __('Optional') }})</label>
                            <input type="file" name="document" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
                            <small class="help-block">@lang('Maximum file size: 10MB')</small>
                        </div>
                        <button type="submit" class="btn btn-primary" id="task_view_comment_submit">
                            <i class="fa fa-save"></i> @lang('messages.save')
                        </button>
                    </form>
                @else
                    <p class="text-muted">@lang('You do not have permission to add comments.')</p>
                @endcan
            </div>

            <div class="tab-pane" id="tab_documents">
                <p class="text-muted">@lang('All files attached to comments on this task.')</p>
                @if($documentComments->isEmpty())
                    <p class="text-center text-muted">@lang('No documents uploaded yet')</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>@lang('File name')</th>
                                    <th>@lang('Upload date')</th>
                                    <th>@lang('Uploaded by')</th>
                                    <th>@lang('Action')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($documentComments as $doc)
                                    <tr>
                                        <td>{{ $doc->document_name ?? basename($doc->document_path ?? '') }}</td>
                                        <td>{{ $doc->created_at ? $doc->created_at->format('d/m/Y H:i') : '—' }}</td>
                                        <td>
                                            @if($doc->user)
                                                {{ $doc->user->user_full_name ?? trim(($doc->user->surname ?? '') . ' ' . ($doc->user->first_name ?? '') . ' ' . ($doc->user->last_name ?? '')) }}
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td>
                                            <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'downloadDocument'], $doc->id) }}" class="btn btn-xs btn-primary" target="_blank">
                                                <i class="fa fa-download"></i> @lang('Download')
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="tab-pane" id="tab_ticket">
                <p class="text-muted">@lang('Tickets logged for this task.')</p>
                @can('project_checklist.update')
                    <p style="margin-bottom: 15px;">
                        <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#add_task_ticket_modal" id="btn_open_task_ticket_modal">
                            <i class="fa fa-plus"></i> @lang('Add ticket')
                        </button>
                    </p>
                @endcan

                @if($taskTickets->isEmpty())
                    <p class="text-center text-muted">@lang('No tickets reported yet.')</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>@lang('Title')</th>
                                    <th>@lang('Brief description')</th>
                                    <th>@lang('Issue date')</th>
                                    <th>@lang('Status')</th>
                                    <th>@lang('Assigned to')</th>
                                    <th>@lang('Reported by')</th>
                                    <th>@lang('Tags')</th>
                                    <th>@lang('File')</th>
                                    <th>@lang('Logged at')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($taskTickets as $tk)
                                    @php
                                        $st = $tk->status ?? 'open';
                                        if (! in_array($st, ['open', 'closed', 'in_review'], true)) {
                                            $st = 'open';
                                        }
                                        $stLabel = $st === 'closed' ? __('Closed') : ($st === 'in_review' ? __('In Review') : __('Open'));
                                        $stClass = $st === 'closed' ? 'label-default' : ($st === 'in_review' ? 'label-warning' : 'label-info');
                                    @endphp
                                    <tr>
                                        <td><strong>{{ $tk->title }}</strong></td>
                                        <td style="white-space: pre-wrap; max-width: 280px;">{{ $tk->brief_description ?? '—' }}</td>
                                        <td>{{ $tk->issue_at ? $tk->issue_at->format('d/m/Y H:i') : '—' }}</td>
                                        <td style="white-space: nowrap;">
                                            @can('project_checklist.update')
                                                <a href="#" class="ticket-status-trigger" role="button"
                                                   data-ticket-id="{{ $tk->id }}"
                                                   data-current-status="{{ $st }}"
                                                   data-current-assigned-to="{{ $tk->assigned_to }}"
                                                   data-ticket-tags='@json(($tk->tags ?? collect())->pluck("name")->values())'
                                                   data-ticket-title="{{ e($tk->title) }}"
                                                   data-ticket-created-by="{{ $tk->createdBy->user_full_name ?? '—' }}"
                                                   title="@lang('Click to change status')">
                                                    <span class="label {{ $stClass }} ticket-status-badge" style="cursor: pointer;">{{ $stLabel }}</span>
                                                </a>
                                            @else
                                                <span class="label {{ $stClass }}">{{ $stLabel }}</span>
                                            @endcan
                                        </td>
                                        <td>{{ $tk->assignedTo->user_full_name ?? '—' }}</td>
                                        <td>
                                            @if($tk->createdBy)
                                                {{ $tk->createdBy->user_full_name ?? trim(($tk->createdBy->surname ?? '') . ' ' . ($tk->createdBy->first_name ?? '') . ' ' . ($tk->createdBy->last_name ?? '')) }}
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td>
                                            @if(!empty($tk->tags) && $tk->tags->count() > 0)
                                                @foreach($tk->tags as $tag)
                                                    <span class="label" style="background-color: {{ $tag->color ?: '#3c8dbc' }} !important; color: #fff; margin-right: 4px;">{{ $tag->name }}</span>
                                                @endforeach
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td>
                                            @if(!empty($tk->file_path))
                                                <a href="{{ route('project-tickets.download-file', ['ticket_id' => $tk->id]) }}" class="btn btn-xs btn-primary" target="_blank">
                                                    <i class="fa fa-download"></i> @lang('File')
                                                </a>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td>{{ $tk->created_at ? $tk->created_at->format('d/m/Y H:i') : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="tab-pane" id="tab_checklist">
                @php
                    $checklistTotal = $taskChecklistItems->count();
                    $checklistDone = $taskChecklistItems->where('is_completed', true)->count();
                @endphp
                <p class="text-muted">@lang('Task checklist — mark items complete when work is done.')</p>
                @if($checklistTotal > 0)
                    <p style="margin-bottom: 12px;">
                        <strong>@lang('Progress'):</strong>
                        <span id="task_checklist_progress_label">{{ $checklistDone }} / {{ $checklistTotal }}</span>
                        @if($checklistDone === $checklistTotal)
                            <span class="label label-success" style="margin-left: 8px;">@lang('All complete')</span>
                        @endif
                    </p>
                @endif
                <div style="margin-bottom: 15px; display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                    @can('project_checklist.update')
                        <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#add_task_checklist_modal">
                            <i class="fa fa-plus"></i> @lang('messages.add')
                        </button>
                    @endcan
                    <a href="{{ route('project-tasks.checklist.export-excel', ['task_id' => $task->id]) }}" class="btn btn-success" id="btn_export_checklist_excel" title="@lang('Download Checklist in Excel')">
                        <i class="fa fa-file-excel-o"></i> Download Excel
                    </a>
                    @can('project_checklist.update')
                        <button type="button" class="btn btn-info" id="btn_import_checklist_excel" data-toggle="modal" data-target="#import_task_checklist_modal" title="@lang('Upload checklist items from Excel')">
                            <i class="fa fa-upload"></i> Bulk Upload Excel
                        </button>
                    @endcan
                </div>
                <div id="task_checklist_list_wrap">
                    @if($taskChecklistItems->isEmpty())
                        <p class="text-center text-muted" id="task_checklist_empty_msg">@lang('No checklist items yet. Click Add to create items for this task.')</p>
                    @else
                        <ul class="list-group" id="task_checklist_list" style="max-width: 720px;">
                            @foreach($taskChecklistItems as $chk)
                                <li class="list-group-item task-checklist-row" data-item-id="{{ $chk->id }}" style="display: flex; align-items: flex-start; gap: 10px;">
                                    <input type="checkbox"
                                           class="task-checklist-toggle"
                                           data-item-id="{{ $chk->id }}"
                                           style="margin-top: 4px; width: 18px; height: 18px; cursor: pointer;"
                                           {{ $chk->is_completed ? 'checked' : '' }}
                                           @cannot('project_checklist.update') disabled @endcannot>
                                    <span class="task-checklist-title {{ $chk->is_completed ? 'text-muted' : '' }}"
                                          style="flex: 1; white-space: pre-wrap; {{ $chk->is_completed ? 'text-decoration: line-through;' : '' }}">{{ $chk->title }}</span>
                                    @can('project_checklist.update')
                                        <button type="button" class="btn btn-xs btn-danger task-checklist-delete" data-item-id="{{ $chk->id }}" title="@lang('messages.delete')">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    @endcan
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <div class="tab-pane" id="tab_task_timeline">
                <p class="text-muted">@lang('Activity timeline for this task.')</p>
                @if(empty($taskTimeline) || $taskTimeline->isEmpty())
                    <p class="text-center text-muted">@lang('No timeline entries yet.')</p>
                @else
                    <ul class="timeline timeline-inverse" style="list-style: none; padding-left: 0; margin-bottom: 0;">
                        @foreach($taskTimeline as $entry)
                            @php
                                $entryType = $entry['type'] ?? 'task';
                                $entryColor = '#3c8dbc';
                                $entryIcon = 'fa-tasks';
                                if ($entryType === 'comment') {
                                    $entryColor = '#00a65a';
                                    $entryIcon = 'fa-comment';
                                } elseif ($entryType === 'ticket') {
                                    $entryColor = '#f39c12';
                                    $entryIcon = 'fa-ticket';
                                }
                            @endphp
                            <li style="margin-bottom: 14px; border-left: 3px solid {{ $entryColor }}; padding-left: 12px;">
                                <div class="timeline-item" style="background: #f9f9f9; border-radius: 4px; padding: 10px 12px;">
                                    <div style="display:flex; justify-content: space-between; gap: 10px; margin-bottom: 6px;">
                                        <strong><i class="fa {{ $entryIcon }}"></i> {{ $entry['title'] ?? __('Update') }}</strong>
                                        <small class="text-muted">
                                            {{ !empty($entry['at']) ? \Carbon\Carbon::parse($entry['at'])->format('d/m/Y H:i') : '—' }}
                                        </small>
                                    </div>
                                    @if(!empty($entry['detail']))
                                        <div style="white-space: pre-wrap;">{{ $entry['detail'] }}</div>
                                    @endif
                                    @if(!empty($entry['by']) && trim((string) $entry['by']) !== '')
                                        <div class="text-muted" style="margin-top: 6px; font-size: 12px;">
                                            <i class="fa fa-user"></i> {{ $entry['by'] }}
                                        </div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    @endcomponent

    @can('project_checklist.update')
    <div class="modal fade" id="add_task_checklist_modal" tabindex="-1" role="dialog" aria-labelledby="add_task_checklist_modal_label">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form id="task_checklist_form">
                    @csrf
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        <h4 class="modal-title" id="add_task_checklist_modal_label">@lang('Add checklist items')</h4>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted small">@lang('Add one or more rows. Each row becomes a checklist item for this task.')</p>
                        <div id="task_checklist_modal_rows">
                            <div class="checklist-modal-row form-group" style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px;">
                                <input type="checkbox" class="checklist-modal-preview-cb" disabled title="@lang('Preview only')" style="width: 18px; height: 18px;">
                                <input type="text" name="items[]" class="form-control checklist-item-input" placeholder="@lang('Checklist item text')" maxlength="2000">
                                <button type="button" class="btn btn-default btn-sm btn-remove-checklist-row" title="@lang('Remove row')"><i class="fa fa-times"></i></button>
                            </div>
                        </div>
                        <button type="button" class="btn btn-default btn-sm" id="btn_add_checklist_modal_row">
                            <i class="fa fa-plus"></i> @lang('Add row')
                        </button>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.cancel')</button>
                        <button type="submit" class="btn btn-primary" id="task_checklist_submit">@lang('messages.save')</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="import_task_checklist_modal" tabindex="-1" role="dialog" aria-labelledby="import_task_checklist_modal_label">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form method="post" action="{{ route('project-tasks.checklist.import-excel', ['task_id' => $task->id]) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        <h4 class="modal-title" id="import_task_checklist_modal_label">@lang('Bulk upload checklist items')</h4>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted">Upload the Excel file downloaded from this checklist. Add item names under the <strong>Check List Task Name</strong> column; blank rows are ignored. New items will be added to the existing checklist.</p>
                        <div class="form-group">
                            <label for="checklist_file">@lang('Excel file')</label>
                            <input type="file" name="checklist_file" id="checklist_file" class="form-control" accept=".xlsx,.xls,.csv" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.cancel')</button>
                        <button type="submit" class="btn btn-info"><i class="fa fa-upload"></i> @lang('Upload and import')</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="add_task_ticket_modal" tabindex="-1" role="dialog" aria-labelledby="add_task_ticket_modal_label">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form id="task_ticket_form" method="post" action="{{ route('project-tasks.tickets.store', ['task_id' => $task->id]) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        <h4 class="modal-title" id="add_task_ticket_modal_label">@lang('Add ticket')</h4>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label>@lang('Title') <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" required maxlength="255" placeholder="@lang('Short title')">
                        </div>
                        <div class="form-group">
                            <label>@lang('Brief description')</label>
                            <textarea name="brief_description" class="form-control" rows="4" placeholder="@lang('Describe the issue...')"></textarea>
                        </div>
                        <div class="form-group">
                            <label>@lang('Ticket issue date') <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="issue_at" id="ticket_issue_at" class="form-control" required
                                value="{{ now()->format('Y-m-d\TH:i') }}">
                        </div>
                        <div class="form-group">
                            <label>@lang('Ticket status')</label>
                            <select name="status" class="form-control" id="ticket_status">
                                <option value="open" selected>@lang('Open')</option>
                                <option value="closed">@lang('Closed')</option>
                            </select>
                        </div>
                        @if(!empty($has_ticket_assigned_to_column))
                        <div class="form-group">
                            <label>@lang('Assigned to')</label>
                            <select name="assigned_to" class="form-control select2" id="ticket_assigned_to" style="width:100%;">
                                <option value="">@lang('Select user')</option>
                                @foreach(($ticketAssignableUsers ?? collect()) as $uid => $uname)
                                    <option value="{{ $uid }}">{{ $uname }}</option>
                                @endforeach
                            </select>
                        </div>
                        @endif
                        <div class="form-group">
                            <label>@lang('Created by')</label>
                            <input type="text" class="form-control" value="{{ auth()->user()->user_full_name ?? trim((auth()->user()->surname ?? '') . ' ' . (auth()->user()->first_name ?? '') . ' ' . (auth()->user()->last_name ?? '')) }}" readonly>
                        </div>
                        <div class="form-group">
                            <label>@lang('Tags')</label>
                            <select name="tag_names[]" id="ticket_tag_names" class="form-control select2" multiple style="width:100%;">
                                @foreach(($task_tag_options ?? []) as $tag_name => $tag_label)
                                    <option value="{{ $tag_name }}" data-color="{{ ($task_tag_colors[$tag_name] ?? '#3c8dbc') }}">{{ $tag_label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>@lang('Attach file')</label>
                            <input type="file" name="ticket_file" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.jpg,.jpeg,.png,.gif,.webp,.zip,.rar">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.cancel')</button>
                        <button type="submit" class="btn btn-primary" id="task_ticket_submit">@lang('messages.save')</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="change_ticket_status_modal" tabindex="-1" role="dialog" aria-labelledby="change_ticket_status_modal_label">
        <div class="modal-dialog modal-sm" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="change_ticket_status_modal_label">@lang('Ticket status')</h4>
                </div>
                <div class="modal-body text-center">
                    <p class="text-muted" id="ticket_status_modal_ticket_title" style="margin-bottom: 15px;"></p>
                    <p class="text-muted small" style="margin-bottom: 5px;"><strong>@lang('Created by'):</strong> <span id="ticket_status_modal_created_by">—</span></p>
                    <p><strong>@lang('Current status')</strong></p>
                    <p id="ticket_status_modal_current_label" class="lead" style="margin-bottom: 20px;"></p>
                    <div class="form-group text-left" style="margin-bottom: 15px;">
                        <label>@lang('Assigned to')</label>
                        <select class="form-control" id="ticket_status_modal_assigned_to">
                            <option value="">@lang('Select user')</option>
                            @foreach(($ticketAssignableUsers ?? collect()) as $uid => $uname)
                                <option value="{{ $uid }}">{{ $uname }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group text-left" style="margin-bottom: 15px;">
                        <label>@lang('Replace / attach file')</label>
                        <input type="file" class="form-control" id="ticket_status_modal_file" accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.jpg,.jpeg,.png,.gif,.webp,.zip,.rar">
                    </div>
                    <div class="form-group text-left" style="margin-bottom: 15px;">
                        <label>@lang('Tags')</label>
                        <select class="form-control select2" id="ticket_status_modal_tags" multiple style="width:100%;">
                            @foreach(($task_tag_options ?? []) as $tag_name => $tag_label)
                                <option value="{{ $tag_name }}" data-color="{{ ($task_tag_colors[$tag_name] ?? '#3c8dbc') }}">{{ $tag_label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <p class="text-muted small" style="margin-bottom: 10px;">@lang('Switch to')</p>
                    <div class="btn-group" role="group" style="display: inline-block; white-space: nowrap;">
                        <button type="button" class="btn btn-lg btn-status-choice" id="btn_ticket_status_modal_open" data-status="open">@lang('Open')</button>
                        <button type="button" class="btn btn-lg btn-status-choice" id="btn_ticket_status_modal_closed" data-status="closed">@lang('Closed')</button>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" id="btn_save_ticket_assignment">@lang('messages.save')</button>
                    <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.cancel')</button>
                </div>
            </div>
        </div>
    </div>
    @endcan
</section>
@endsection

@section('javascript')
<script type="text/javascript">
$(document).ready(function() {
    if ($('#ticket_assigned_to').length) {
        $('#ticket_assigned_to').select2({
            dropdownParent: $('#add_task_ticket_modal'),
            width: '100%',
            placeholder: '{{ __("Select user") }}',
            allowClear: true
        });
    }

    if ($('#ticket_tag_names').length) {
        $('#ticket_tag_names').select2({
            dropdownParent: $('#add_task_ticket_modal'),
            width: '100%',
            tags: true,
            tokenSeparators: [','],
            placeholder: '{{ __("Add tags") }}'
        });
    }
    if ($('#ticket_status_modal_tags').length) {
        $('#ticket_status_modal_tags').select2({
            dropdownParent: $('#change_ticket_status_modal'),
            width: '100%',
            tags: true,
            tokenSeparators: [','],
            placeholder: '{{ __("Add tags") }}'
        });
    }
    function colorizeTagChoices(selectId) {
        var $select = $(selectId);
        if (!$select.length) {
            return;
        }
        var $container = $select.next('.select2').find('.select2-selection__choice');
        $container.each(function() {
            var raw = ($(this).attr('title') || '').trim();
            var $opt = $select.find('option').filter(function() { return ($(this).text() || '').trim() === raw || ($(this).val() || '').trim() === raw; }).first();
            var color = ($opt.data('color') || '#3c8dbc').toString();
            $(this).css({
                'background-color': color,
                'border-color': color,
                'color': '#fff',
                'border-radius': '14px',
                'padding': '2px 8px'
            });
        });
    }
    ['#ticket_tag_names', '#ticket_status_modal_tags', '#task_tag_names', '#edit_tag_names'].forEach(function(sel) {
        colorizeTagChoices(sel);
        $(document).on('change select2:select select2:unselect', sel, function() {
            setTimeout(function() { colorizeTagChoices(sel); }, 0);
        });
    });

    $('#task_view_comment_form').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var btn = $('#task_view_comment_submit');
        if (btn.prop('disabled') || btn.data('submitting')) {
            return;
        }
        var fd = new FormData(form[0]);
        var origHtml = btn.data('orig-html') || btn.html();
        btn.data('orig-html', origHtml);
        btn.data('submitting', true).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> @lang("Saving...")');
        $.ajax({
            url: '{{ url("project-tasks") }}/{{ $task->id }}/comments',
            method: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    if (typeof toastr !== 'undefined') {
                        toastr.success(response.msg);
                    }
                    window.location.reload();
                } else {
                    if (typeof toastr !== 'undefined') {
                        toastr.error(response.msg || '{{ __("messages.something_went_wrong") }}');
                    }
                    btn.data('submitting', false).prop('disabled', false).html(origHtml);
                }
            },
            error: function(xhr) {
                var msg = '{{ __("messages.something_went_wrong") }}';
                if (xhr.responseJSON && xhr.responseJSON.msg) {
                    msg = xhr.responseJSON.msg;
                }
                if (typeof toastr !== 'undefined') {
                    toastr.error(msg);
                }
                btn.data('submitting', false).prop('disabled', false).html(origHtml);
            }
        });
    });

    var taskTicketStatusBaseUrl = "{{ url('project-tasks/'.$task->id.'/tickets') }}";

    if ($('#change_ticket_status_modal').length) {
        function ticketStatusModalHighlight(current) {
            var $open = $('#btn_ticket_status_modal_open');
            var $closed = $('#btn_ticket_status_modal_closed');
            $open.add($closed).removeClass('btn-primary').addClass('btn-default');
            if (current === 'closed') {
                $closed.removeClass('btn-default').addClass('btn-primary');
            } else {
                $open.removeClass('btn-default').addClass('btn-primary');
            }
        }

        $(document).on('click', '.ticket-status-trigger', function(e) {
            e.preventDefault();
            var ticketId = $(this).data('ticket-id');
            var current = $(this).data('current-status');
            var currentAssignedTo = $(this).data('current-assigned-to');
            var ticketTags = $(this).data('ticket-tags') || [];
            var title = $(this).data('ticket-title');
            var createdBy = $(this).data('ticket-created-by');
            var $modal = $('#change_ticket_status_modal');
            $modal.data('ticket-id', ticketId);
            $modal.data('current-status', current);
            $modal.data('current-assigned-to', (currentAssignedTo || '').toString());
            $modal.data('current-tags', JSON.stringify(ticketTags));
            $('#ticket_status_modal_ticket_title').text(title);
            $('#ticket_status_modal_created_by').text(createdBy || '—');
            $('#ticket_status_modal_assigned_to').val(currentAssignedTo || '');
            $('#ticket_status_modal_file').val('');
            $('#ticket_status_modal_tags').val(ticketTags).trigger('change');
            var curLabel = current === 'closed' ? '{{ __("Closed") }}' : (current === 'in_review' ? '{{ __("In Review") }}' : '{{ __("Open") }}');
            $('#ticket_status_modal_current_label').text(curLabel);
            ticketStatusModalHighlight(current);
            $modal.modal('show');
        });

        function submitTicketModalUpdate(newStatus, $triggerBtn) {
            var $modal = $('#change_ticket_status_modal');
            var ticketId = $modal.data('ticket-id');
            var current = $modal.data('current-status');
            var statusToSend = newStatus || current;
            var currentAssignedTo = (($modal.data('current-assigned-to') || '') + '');
            var selectedAssignedTo = ($('#ticket_status_modal_assigned_to').val() || '') + '';
            var currentTags = [];
            try {
                currentTags = JSON.parse($modal.data('current-tags') || '[]');
            } catch (e) {
                currentTags = [];
            }
            var selectedTags = $('#ticket_status_modal_tags').val() || [];
            var tagsChanged = JSON.stringify((currentTags || []).slice().sort()) !== JSON.stringify((selectedTags || []).slice().sort());
            var hasNewFile = $('#ticket_status_modal_file')[0] && $('#ticket_status_modal_file')[0].files.length > 0;
            if (statusToSend === current && currentAssignedTo === selectedAssignedTo && !hasNewFile && !tagsChanged) {
                $modal.modal('hide');
                return;
            }
            if ($triggerBtn) {
                $triggerBtn.prop('disabled', true);
            }
            var fd = new FormData();
            fd.append('_token', $('meta[name="csrf-token"]').attr('content'));
            fd.append('_method', 'PATCH');
            fd.append('status', statusToSend);
            fd.append('assigned_to', selectedAssignedTo);
            selectedTags.forEach(function (tag) {
                fd.append('tag_names[]', tag);
            });
            if (hasNewFile) {
                fd.append('ticket_file', $('#ticket_status_modal_file')[0].files[0]);
            }
            $.ajax({
                url: taskTicketStatusBaseUrl + '/' + ticketId,
                method: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                success: function(response) {
                    if (response.success) {
                        if (typeof toastr !== 'undefined') {
                            toastr.success(response.msg);
                        }
                        $modal.modal('hide');
                        window.location.reload();
                    } else if (typeof toastr !== 'undefined') {
                        toastr.error(response.msg || '{{ __("messages.something_went_wrong") }}');
                    }
                },
                error: function(xhr) {
                    var msg = '{{ __("messages.something_went_wrong") }}';
                    if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                        msg = Object.values(xhr.responseJSON.errors).map(function(a) { return a[0]; }).join(' ');
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    if (typeof toastr !== 'undefined') {
                        toastr.error(msg);
                    }
                },
                complete: function() {
                    if ($triggerBtn) {
                        $triggerBtn.prop('disabled', false);
                    }
                }
            });
        }

        $(document).on('click', '#btn_ticket_status_modal_open, #btn_ticket_status_modal_closed', function() {
            submitTicketModalUpdate($(this).data('status'), $(this));
        });

        $('#btn_save_ticket_assignment').on('click', function() {
            submitTicketModalUpdate(null, $(this));
        });
    }

    if ($('#task_ticket_form').length) {
        $('#task_ticket_form').on('submit', function(e) {
            e.preventDefault();
            var form = $(this);
            var btn = $('#task_ticket_submit');
            var btnHtml = btn.html();
            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> {{ __("Saving...") }}');
            var fd = new FormData(form[0]);
            if ($('#ticket_assigned_to').length) {
                fd.set('assigned_to', $('#ticket_assigned_to').val() || '');
            }
            if ($('#ticket_tag_names').length) {
                fd.delete('tag_names[]');
                var tagVals = $('#ticket_tag_names').val() || [];
                tagVals.forEach(function(tag) {
                    if (tag) {
                        fd.append('tag_names[]', tag);
                    }
                });
            }
            $.ajax({
                url: form.attr('action'),
                method: 'POST',
                data: fd,
                dataType: 'json',
                timeout: 60000,
                processData: false,
                contentType: false,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (response && response.success) {
                        if (typeof toastr !== 'undefined') {
                            toastr.success(response.msg);
                        }
                        $('#add_task_ticket_modal').modal('hide');
                        window.location.hash = 'ticket';
                        window.location.reload();
                    } else {
                        if (typeof toastr !== 'undefined') {
                            toastr.error((response && response.msg) ? response.msg : '{{ __("messages.something_went_wrong") }}');
                        }
                    }
                },
                error: function(xhr) {
                    var msg = '{{ __("messages.something_went_wrong") }}';
                    if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                        msg = Object.values(xhr.responseJSON.errors).map(function(a) { return a[0]; }).join(' ');
                    } else if (xhr.responseJSON && xhr.responseJSON.msg) {
                        msg = xhr.responseJSON.msg;
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    } else if (xhr.status === 419) {
                        msg = '{{ __("Session expired. Please refresh the page and try again.") }}';
                    } else if (xhr.status === 0) {
                        msg = '{{ __("Request timed out or network error. Please try again.") }}';
                    }
                    if (typeof toastr !== 'undefined') {
                        toastr.error(msg);
                    }
                },
                complete: function() {
                    btn.prop('disabled', false).html(btnHtml);
                }
            });
        });

        $('#add_task_ticket_modal').on('shown.bs.modal', function() {
            var d = new Date();
            function pad(n) { return n < 10 ? '0' + n : n; }
            var v = d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
            $('#ticket_issue_at').val(v);
            $('#ticket_status').val('open');
            if ($('#ticket_assigned_to').length) {
                $('#ticket_assigned_to').val('').trigger('change');
            }
            $('#ticket_tag_names').val(null).trigger('change');
            $('input[name="ticket_file"]', this).val('');
        });
    }

    var hash = window.location.hash;
    if (hash === '#documents') {
        $('a[href="#tab_documents"]').tab('show');
    } else if (hash === '#ticket' || hash === '#todo') {
        $('a[href="#tab_ticket"]').tab('show');
    } else if (hash === '#checklist') {
        $('a[href="#tab_checklist"]').tab('show');
    } else if (hash === '#task-timeline') {
        $('a[href="#tab_task_timeline"]').tab('show');
    }

    var checklistRowHtml = '<div class="checklist-modal-row form-group" style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px;">' +
        '<input type="checkbox" class="checklist-modal-preview-cb" disabled title="Preview" style="width: 18px; height: 18px;">' +
        '<input type="text" name="items[]" class="form-control checklist-item-input" placeholder="{{ __("Checklist item text") }}" maxlength="2000">' +
        '<button type="button" class="btn btn-default btn-sm btn-remove-checklist-row" title="{{ __("Remove row") }}"><i class="fa fa-times"></i></button>' +
        '</div>';

    $('#btn_add_checklist_modal_row').on('click', function() {
        $('#task_checklist_modal_rows').append(checklistRowHtml);
    });

    $(document).on('click', '.btn-remove-checklist-row', function() {
        var rows = $('#task_checklist_modal_rows .checklist-modal-row');
        if (rows.length > 1) {
            $(this).closest('.checklist-modal-row').remove();
        } else {
            $(this).closest('.checklist-modal-row').find('.checklist-item-input').val('');
        }
    });

    $('#add_task_checklist_modal').on('shown.bs.modal', function() {
        $('#task_checklist_modal_rows').html(checklistRowHtml);
    });

    $('#task_checklist_form').on('submit', function(e) {
        e.preventDefault();
        var items = [];
        $('#task_checklist_modal_rows .checklist-item-input').each(function() {
            var v = $.trim($(this).val());
            if (v !== '') {
                items.push(v);
            }
        });
        if (items.length === 0) {
            if (typeof toastr !== 'undefined') {
                toastr.error('{{ __("Please enter at least one checklist item.") }}');
            }
            return;
        }
        var btn = $('#task_checklist_submit');
        btn.prop('disabled', true);
        $.ajax({
            url: '{{ url("project-tasks") }}/{{ $task->id }}/checklist-items',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                items: items
            },
            success: function(res) {
                if (res.success) {
                    if (typeof toastr !== 'undefined') {
                        toastr.success(res.msg);
                    }
                    $('#add_task_checklist_modal').modal('hide');
                    window.location.hash = 'checklist';
                    window.location.reload();
                } else if (typeof toastr !== 'undefined') {
                    toastr.error(res.msg || '{{ __("messages.something_went_wrong") }}');
                }
            },
            error: function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : '{{ __("messages.something_went_wrong") }}';
                if (typeof toastr !== 'undefined') {
                    toastr.error(msg);
                }
            },
            complete: function() {
                btn.prop('disabled', false);
            }
        });
    });

    $(document).on('change', '.task-checklist-toggle', function() {
        var $cb = $(this);
        var itemId = $cb.data('item-id');
        var isCompleted = $cb.is(':checked') ? 1 : 0;
        $cb.prop('disabled', true);
        $.ajax({
            url: '{{ url("project-tasks") }}/{{ $task->id }}/checklist-items/' + itemId,
            method: 'PATCH',
            data: {
                _token: '{{ csrf_token() }}',
                is_completed: isCompleted
            },
            success: function(res) {
                if (res.success) {
                    var $title = $cb.closest('.task-checklist-row').find('.task-checklist-title');
                    if (res.is_completed) {
                        $title.addClass('text-muted').css('text-decoration', 'line-through');
                    } else {
                        $title.removeClass('text-muted').css('text-decoration', 'none');
                    }
                    var total = $('.task-checklist-toggle').length;
                    var done = $('.task-checklist-toggle:checked').length;
                    $('#task_checklist_progress_label').text(done + ' / ' + total);
                } else if (typeof toastr !== 'undefined') {
                    toastr.error(res.msg || '{{ __("messages.something_went_wrong") }}');
                }
            },
            error: function() {
                $cb.prop('checked', !isCompleted);
                if (typeof toastr !== 'undefined') {
                    toastr.error('{{ __("messages.something_went_wrong") }}');
                }
            },
            complete: function() {
                $cb.prop('disabled', false);
            }
        });
    });

    function taskViewReferenceLinkRowHtml(inputName, value) {
        var safeValue = $('<div>').text(value || '').html();
        return '<div class="reference-link-row">' +
            '<input type="text" class="form-control input-sm reference-link-input" name="' + inputName + '" value="' + safeValue + '" placeholder="https://">' +
            '<button type="button" class="btn-remove-reference-link" title="Remove link" aria-label="Remove link"><span class="reference-link-remove-x">&times;</span></button>' +
            '</div>';
    }

    $(document).on('click', '.btn-add-reference-link', function () {
        var wrapSelector = $(this).data('wrap');
        var inputName = $(this).data('name') || '';
        var $wrap = $(wrapSelector);
        if ($wrap.length && inputName) {
            $wrap.append(taskViewReferenceLinkRowHtml(inputName, ''));
        }
    });

    $(document).on('click', '.btn-remove-reference-link', function () {
        var $wrap = $(this).closest('.reference-links-wrap');
        var $row = $(this).closest('.reference-link-row');
        if ($wrap.find('.reference-link-row').length > 1) {
            $row.remove();
        } else {
            $row.find('.reference-link-input').val('');
        }
    });

    $('#task_template_fields_form').on('submit', function(e) {
        e.preventDefault();
        var $btn = $('#task_template_fields_submit');
        $btn.prop('disabled', true);
        $.ajax({
            url: '{{ route('project-tasks.template-fields', ['task_id' => $task->id]) }}',
            method: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                if (res.success) {
                    if (typeof toastr !== 'undefined') {
                        toastr.success(res.msg);
                    }
                } else if (typeof toastr !== 'undefined') {
                    toastr.error(res.msg || '{{ __("messages.something_went_wrong") }}');
                }
            },
            error: function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : '{{ __("messages.something_went_wrong") }}';
                if (typeof toastr !== 'undefined') {
                    toastr.error(msg);
                }
            },
            complete: function() {
                $btn.prop('disabled', false);
            }
        });
    });

    $(document).on('click', '.task-checklist-delete', function() {
        if (!confirm('{{ __("messages.are_you_sure") }}')) {
            return;
        }
        var itemId = $(this).data('item-id');
        var $row = $(this).closest('.task-checklist-row');
        $.ajax({
            url: '{{ url("project-tasks") }}/{{ $task->id }}/checklist-items/' + itemId,
            method: 'DELETE',
            data: { _token: '{{ csrf_token() }}' },
            success: function(res) {
                if (res.success) {
                    if (typeof toastr !== 'undefined') {
                        toastr.success(res.msg);
                    }
                    $row.remove();
                    if ($('#task_checklist_list .task-checklist-row').length === 0) {
                        $('#task_checklist_list').remove();
                        $('#task_checklist_list_wrap').html('<p class="text-center text-muted" id="task_checklist_empty_msg">{{ __("No checklist items yet. Click Add to create items for this task.") }}</p>');
                    }
                } else if (typeof toastr !== 'undefined') {
                    toastr.error(res.msg);
                }
            }
        });
    });
});
</script>
@endsection
