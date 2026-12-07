<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ProjectTaskTag extends Model
{
    protected $guarded = ['id'];

    public function tasks()
    {
        return $this->belongsToMany(\App\ProjectTask::class, 'project_task_tag_pivot', 'project_task_tag_id', 'project_task_id');
    }

    public function projects()
    {
        return $this->belongsToMany(\App\ProjectChecklist::class, 'project_checklist_tag_pivot', 'project_task_tag_id', 'project_checklist_id');
    }

    public function tickets()
    {
        return $this->belongsToMany(\App\ProjectTaskTicket::class, 'project_task_ticket_tag_pivot', 'project_task_tag_id', 'project_task_ticket_id');
    }
}
