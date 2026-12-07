<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ManagementDailyReport extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'report_date' => 'date',
        'tasks_completed' => 'array',
        'ongoing_tasks' => 'array',
        'pending_tasks' => 'array',
        'department_updates' => 'array',
        'issues_risks' => 'array',
        'management_support_required' => 'array',
        'tomorrow_plan' => 'array',
    ];

    public function preparedBy()
    {
        return $this->belongsTo(User::class, 'prepared_by_user_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
