<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\User;

class CandidateEvaluation extends Model
{
    use HasFactory;

    protected $fillable = [
        'candidate_id',
        'interview_id',
        'evaluator_id',
        'education_score',
        'experience_score',
        'technical_skills_score',
        'communication_score',
        'interview_performance_score',
        'practical_test_score',
        'problem_solving_score',
        'cultural_fit_score',
        'stability_score',
        'salary_availability_score',
        'total_score',
        'recommendation',
        'notes',
    ];

    protected $casts = [
        'total_score' => 'float',
    ];

    public function candidate()
    {
        return $this->belongsTo(Candidate::class);
    }

    public function interview()
    {
        return $this->belongsTo(Interview::class);
    }

    public function evaluator()
    {
        return $this->belongsTo(User::class, 'evaluator_id');
    }
}
