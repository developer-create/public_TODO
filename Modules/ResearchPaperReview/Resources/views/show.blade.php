@extends('layouts.app')

@section('title', $review->paper_title)

@section('content')
<style>
    .rpr-meta-box {
        border-top: 4px solid #3c8dbc;
        padding: 10px 10px 0;
        margin-bottom: 12px;
    }
</style>

<section class="content-header">
    <h1>{{ $review->paper_title }}
        <small>@lang('research_paper_review::lang.module_name')</small>
    </h1>
</section>

<section class="content">
    <div class="box box-primary">
        <div class="box-header with-border">
            <a href="{{ route('research_paper_review.edit', $review->id) }}" class="btn btn-primary">@lang('research_paper_review::lang.edit')</a>
            <a href="{{ route('research_paper_review.download_pdf', $review->id) }}" class="btn btn-success" target="_blank">
                <i class="fa fa-file-pdf-o"></i> Download PDF
            </a>
            <a href="{{ route('research_paper_review.index') }}" class="btn btn-default">@lang('messages.cancel')</a>
        </div>
        <div class="box-body">
            <div class="row rpr-meta-box">
                <div class="col-md-6">
                    <table class="table table-condensed table-borderless">
                        <tr>
                            <th style="width: 45%;">@lang('research_paper_review::lang.authors')</th>
                            <td>{{ $review->authors ?: '—' }}</td>
                        </tr>
                        <tr>
                            <th>@lang('research_paper_review::lang.journal_or_conference')</th>
                            <td>{{ $review->journal_or_conference ?: '—' }}</td>
                        </tr>
                        <tr>
                            <th>@lang('research_paper_review::lang.year')</th>
                            <td>{{ $review->year ?: '—' }}</td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-condensed table-borderless">
                        <tr>
                            <th style="width: 45%;">@lang('research_paper_review::lang.reviewer_name')</th>
                            <td>{{ $review->reviewer_name ?: '—' }}</td>
                        </tr>
                        <tr>
                            <th>@lang('research_paper_review::lang.review_date')</th>
                            <td>@if($review->review_date) @format_date($review->review_date) @else — @endif</td>
                        </tr>
                        <tr>
                            <th>@lang('research_paper_review::lang.paper_title')</th>
                            <td>{{ $review->paper_title ?: '—' }}</td>
                        </tr>
                    </table>
                </div>
            </div>

            @php
                $sections = [
                    'abstract_summary', 'introduction_review', 'literature_review_analysis', 'methodology_review',
                    'results_findings', 'discussion_analysis', 'strengths', 'weaknesses_limitations',
                    'conclusion_review', 'final_evaluation', 'key_takeaways',
                ];
            @endphp

            @foreach ($sections as $field)
                <div class="box box-primary" style="margin-bottom: 12px;">
                    <div class="box-header with-border">
                        <h4 class="box-title">@lang('research_paper_review::lang.' . $field)</h4>
                    </div>
                    <div class="box-body">
                        <div>{!! nl2br(e($review->$field ?: '—')) !!}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

@endsection
