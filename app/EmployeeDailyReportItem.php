<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class EmployeeDailyReportItem extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'is_checked' => 'boolean',
    ];

    public function report()
    {
        return $this->belongsTo(EmployeeDailyReport::class, 'employee_daily_report_id');
    }

    public function employeeReportPoint()
    {
        return $this->belongsTo(EmployeeReportPoint::class);
    }
}
