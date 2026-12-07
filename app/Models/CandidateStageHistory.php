<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\User;

class CandidateStageHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'candidate_id', 'from_stage_id', 'to_stage_id',
        'moved_by', 'notes', 'duration_minutes'
    ];

    public function candidate()
    {
        return $this->belongsTo(Candidate::class);
    }

    public function fromStage()
    {
        return $this->belongsTo(RecruitmentStage::class, 'from_stage_id');
    }

    public function toStage()
    {
        return $this->belongsTo(RecruitmentStage::class, 'to_stage_id');
    }

    public function mover()
    {
        return $this->belongsTo(User::class, 'moved_by');
    }
}
