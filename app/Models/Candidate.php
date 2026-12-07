<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\User;

class Candidate extends Model
{
    use HasFactory;

    protected $fillable = [
        'job_opening_id', 'sheet_config_id', 'sheet_name', 'sheet_row_number', 'sheet_department',
        'sheet_sync_key', 'sheet_extra_data', 'last_synced_at',
        'first_name', 'last_name', 'email', 'mobile',
        'current_location', 'total_experience', 'current_company',
        'current_salary', 'expected_salary', 'notice_period', 'skills',
        'linkedin_url', 'portfolio_url', 'cover_letter', 'resume_path',
        'current_stage_id', 'assigned_hr_id', 'status', 'applied_date',
        'offer_date', 'joining_date',
        'total_score', 'recommendation', 'last_evaluated_at',
    ];

    protected $casts = [
        'total_score' => 'float',
        'last_evaluated_at' => 'datetime',
        'applied_date' => 'datetime',
        'offer_date' => 'datetime',
        'joining_date' => 'datetime',
        'sheet_extra_data' => 'array',
        'last_synced_at' => 'datetime',
    ];

    public function jobOpening()
    {
        return $this->belongsTo(JobOpening::class);
    }

    public function currentStage()
    {
        return $this->belongsTo(RecruitmentStage::class, 'current_stage_id');
    }

    public function assignedHr()
    {
        return $this->belongsTo(User::class, 'assigned_hr_id');
    }

    public function stageHistories()
    {
        return $this->hasMany(CandidateStageHistory::class)->orderBy('created_at', 'desc');
    }

    public function interviews()
    {
        return $this->hasMany(Interview::class)->orderBy('interview_date', 'desc');
    }

    public function notes()
    {
        return $this->hasMany(CandidateNote::class)->orderBy('created_at', 'desc');
    }

    public function documents()
    {
        return $this->hasMany(CandidateDocument::class)->orderBy('created_at', 'desc');
    }

    public function activityLogs()
    {
        return $this->hasMany(CandidateActivityLog::class)->orderBy('created_at', 'desc');
    }

    public function evaluations()
    {
        return $this->hasMany(CandidateEvaluation::class)->orderBy('created_at', 'desc');
    }

    public function latestEvaluation()
    {
        return $this->hasOne(CandidateEvaluation::class)->latestOfMany();
    }

    public function mandatoryChecks()
    {
        return $this->hasOne(CandidateMandatoryCheck::class);
    }
}
