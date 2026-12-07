<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeReport extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    public function points()
    {
        return $this->hasMany(EmployeeReportPoint::class)->orderBy('sort_order');
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
