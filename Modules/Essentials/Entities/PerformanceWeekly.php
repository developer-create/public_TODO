<?php

namespace Modules\Essentials\Entities;

use Illuminate\Database\Eloquent\Model;

class PerformanceWeekly extends Model
{
    protected $table = 'essentials_performance_weekly';

    protected $guarded = ['id'];

    protected $casts = [
        'week_start' => 'date',
        'week_end' => 'date',
        'generated_at' => 'datetime',
        'meta' => 'array',
        'attendance_score' => 'decimal:2',
        'task_completion_score' => 'decimal:2',
        'behavior_score' => 'decimal:2',
        'office_discipline_score' => 'decimal:2',
        'overall_score' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(\App\User::class, 'user_id');
    }
}

