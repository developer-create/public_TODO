<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ProjectTaskTicket extends Model
{
    protected $guarded = ['id'];

    protected $appends = ['ticket_code'];

    protected $casts = [
        'issue_at' => 'datetime',
    ];

    public function task()
    {
        return $this->belongsTo(ProjectTask::class, 'project_task_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function tags()
    {
        return $this->belongsToMany(ProjectTaskTag::class, 'project_task_ticket_tag_pivot', 'project_task_ticket_id', 'project_task_tag_id');
    }

    public function getTicketCodeAttribute()
    {
        return 'ATT'.str_pad((string) ($this->id ?? 0), 3, '0', STR_PAD_LEFT);
    }
}
