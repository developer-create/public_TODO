<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\User;

class CandidateMandatoryCheck extends Model
{
    use HasFactory;

    protected $fillable = [
        'candidate_id',
        'identity_verification',
        'employment_verification',
        'education_verification',
        'reference_check',
        'background_check',
        'notice_salary_confirmation',
        'conflict_of_interest',
        'eligibility_to_work',
        'notes',
        'updated_by',
    ];

    public function candidate()
    {
        return $this->belongsTo(Candidate::class);
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
