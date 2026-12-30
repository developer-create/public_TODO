<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class DepartmentChecklistLog extends Model
{
    protected $table = 'department_checklist_logs';

    protected $guarded = ['id'];

    protected $casts = [
        'meta' => 'array',
    ];

    public function checklist()
    {
        return $this->belongsTo(DepartmentChecklist::class, 'department_checklist_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
