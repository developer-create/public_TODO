<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\User;

class JobOpening extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'department_id', 'no_of_positions', 'job_type',
        'experience_required', 'salary_range', 'location',
        'skills_required', 'description', 'responsibilities',
        'qualification', 'status', 'created_by'
    ];

    public function department()
    {
        return $this->belongsTo(\App\Category::class, 'department_id');
    }

    public function candidates()
    {
        return $this->hasMany(Candidate::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
