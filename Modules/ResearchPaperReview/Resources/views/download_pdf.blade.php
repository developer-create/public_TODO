<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Research Paper Review</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #333; }
        .report-title {
            text-align: center;
            margin: 0 0 12px;
            font-size: 18px;
            font-weight: bold;
        }
        .paper-title {
            text-align: center;
            margin: 0 0 14px;
            font-size: 13px;
            font-weight: bold;
        }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .meta-table td {
            width: 50%;
            padding: 4px 8px 4px 0;
            vertical-align: top;
            border: none;
        }
        .section { margin-bottom: 12px; }
        .section-title {
            background: #1f4e78;
            color: #fff;
            font-weight: bold;
            padding: 5px 7px;
            border: 1px solid #1f4e78;
        }
        .section-body {
            border: 1px solid #cfd7df;
            padding: 8px 7px;
            min-height: 36px;
            white-space: pre-wrap;
            line-height: 1.45;
        }
    </style>
</head>
<body>
    <h2 class="report-title">Research Paper Review</h2>
    <p class="paper-title">{{ $review->paper_title ?: '-' }}</p>

    <table class="meta-table">
        <tr>
            <td><strong>{{ __('research_paper_review::lang.authors') }}:</strong> {{ $review->authors ?: '-' }}</td>
            <td><strong>{{ __('research_paper_review::lang.journal_or_conference') }}:</strong> {{ $review->journal_or_conference ?: '-' }}</td>
        </tr>
        <tr>
            <td><strong>{{ __('research_paper_review::lang.year') }}:</strong> {{ $review->year ?: '-' }}</td>
            <td><strong>{{ __('research_paper_review::lang.reviewer_name') }}:</strong> {{ $review->reviewer_name ?: '-' }}</td>
        </tr>
        <tr>
            <td><strong>{{ __('research_paper_review::lang.review_date') }}:</strong> @if($review->review_date){{ \Carbon\Carbon::parse($review->review_date)->format('d-m-Y') }}@else-@endif</td>
            <td></td>
        </tr>
    </table>

    @php
        $sections = [
            'abstract_summary',
            'introduction_review',
            'literature_review_analysis',
            'methodology_review',
            'results_findings',
            'discussion_analysis',
            'strengths',
            'weaknesses_limitations',
            'conclusion_review',
            'final_evaluation',
            'key_takeaways',
        ];
    @endphp

    @foreach ($sections as $field)
        <div class="section">
            <div class="section-title">{{ __('research_paper_review::lang.' . $field) }}</div>
            <div class="section-body">{{ $review->$field ?: '-' }}</div>
        </div>
    @endforeach
</body>
</html>
