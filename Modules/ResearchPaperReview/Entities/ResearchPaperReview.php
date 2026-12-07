<?php

namespace Modules\ResearchPaperReview\Entities;

use App\User;
use Illuminate\Database\Eloquent\Model;

class ResearchPaperReview extends Model
{
    protected $table = 'research_paper_reviews';

    protected $fillable = [
        'business_id',
        'created_by',
        'paper_title',
        'authors',
        'journal_or_conference',
        'year',
        'reviewer_name',
        'review_date',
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

    protected $casts = [
        'review_date' => 'date',
        'year' => 'integer',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
