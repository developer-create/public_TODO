@php
    $review = $review ?? null;
@endphp

<div class="row">
    <div class="col-md-4">
        <div class="form-group">
            {!! Form::label('paper_title', __('research_paper_review::lang.paper_title') . ':*') !!}
            {!! Form::text('paper_title', old('paper_title', optional($review)->paper_title), ['class' => 'form-control', 'required', 'placeholder' => __('research_paper_review::lang.paper_title')]) !!}
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            {!! Form::label('authors', __('research_paper_review::lang.authors')) !!}
            {!! Form::text('authors', old('authors', optional($review)->authors), ['class' => 'form-control']) !!}
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            {!! Form::label('journal_or_conference', __('research_paper_review::lang.journal_or_conference')) !!}
            {!! Form::text('journal_or_conference', old('journal_or_conference', optional($review)->journal_or_conference), ['class' => 'form-control']) !!}
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="form-group">
            {!! Form::label('year', __('research_paper_review::lang.year')) !!}
            {!! Form::select('year', ['' => __('lang_v1.please_select')] + $years, old('year', optional($review)->year), ['class' => 'form-control select2', 'style' => 'width:100%;', 'data-placeholder' => __('research_paper_review::lang.year')]) !!}
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            {!! Form::label('review_date', __('research_paper_review::lang.review_date')) !!}
            {!! Form::text('review_date', old('review_date', optional($review)->review_date ? display_format_date($review->review_date) : null), ['class' => 'form-control datepicker', 'readonly']) !!}
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            {!! Form::label('reviewer_name', __('research_paper_review::lang.reviewer_name')) !!}
            {!! Form::text('reviewer_name', old('reviewer_name', optional($review)->reviewer_name), ['class' => 'form-control']) !!}
        </div>
    </div>
</div>

@php
    $textareas = [
        'abstract_summary' => ['help' => 'abstract_summary_help'],
        'introduction_review' => ['help' => 'introduction_review_help'],
        'literature_review_analysis' => ['help' => 'literature_review_analysis_help'],
        'methodology_review' => ['help' => 'methodology_review_help'],
        'results_findings' => ['help' => 'results_findings_help'],
        'discussion_analysis' => ['help' => 'discussion_analysis_help'],
        'strengths' => ['help' => 'strengths_help'],
        'weaknesses_limitations' => ['help' => 'weaknesses_limitations_help'],
        'conclusion_review' => ['help' => 'conclusion_review_help'],
        'final_evaluation' => ['help' => 'final_evaluation_help'],
        'key_takeaways' => ['help' => 'key_takeaways_help'],
    ];
@endphp

@foreach ($textareas as $field => $meta)
    <div class="form-group">
        {!! Form::label($field, __('research_paper_review::lang.' . $field)) !!}
        <p class="help-block text-muted small">{{ __('research_paper_review::lang.' . $meta['help']) }}</p>
        {!! Form::textarea($field, old($field, optional($review)->$field), ['class' => 'form-control', 'rows' => 4, 'placeholder' => __('research_paper_review::lang.' . $field)]) !!}
    </div>
@endforeach
