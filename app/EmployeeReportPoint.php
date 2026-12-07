<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class EmployeeReportPoint extends Model
{
    public const TYPE_HEADING = 'heading';

    public const TYPE_POINT = 'point';

    protected $guarded = ['id'];

    public function isHeading(): bool
    {
        return $this->row_type === self::TYPE_HEADING;
    }

    public function employeeReport()
    {
        return $this->belongsTo(EmployeeReport::class);
    }
}
