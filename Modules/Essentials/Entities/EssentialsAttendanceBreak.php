<?php

namespace Modules\Essentials\Entities;

use Illuminate\Database\Eloquent\Model;

class EssentialsAttendanceBreak extends Model
{
    protected $guarded = ['id'];

    public function attendance()
    {
        return $this->belongsTo(EssentialsAttendance::class, 'essentials_attendance_id');
    }

    public function user()
    {
        return $this->belongsTo(\App\User::class, 'user_id');
    }
}
