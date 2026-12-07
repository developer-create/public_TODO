<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Interview extends Model
{
    use HasFactory;

    protected $fillable = [
        'candidate_id', 'job_opening_id', 'interview_date',
        'interview_time', 'interview_type', 'interview_round',
        'interviewer_name', 'interviewer_email', 'meeting_link',
        'location', 'notes', 'status'
    ];

    public function candidate()
    {
        return $this->belongsTo(Candidate::class);
    }

    public function jobOpening()
    {
        return $this->belongsTo(JobOpening::class);
    }
}
