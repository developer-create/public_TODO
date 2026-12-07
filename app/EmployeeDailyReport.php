<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeDailyReport extends Model
{
    use SoftDeletes;

    /** @var array<string, string> Shift key => label with time range */
    public const SHIFT_TIME_LABELS = [
        'Morning' => 'Morning (06:00 AM - 02:00 PM)',
        'Afternoon' => 'Afternoon (02:00 PM - 06:00 PM)',
        'Evening' => 'Evening (06:00 PM - 10:00 PM)',
        'Night' => 'Night (10:00 PM - 06:00 AM)',
        'General' => 'General Shift',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'report_date' => 'date',
    ];

    public function getShiftTimeDisplayAttribute(): string
    {
        return self::shiftTimeLabel($this->shift_time);
    }

    public static function shiftTimeLabel(?string $shift_time): string
    {
        if ($shift_time === null || trim($shift_time) === '') {
            return '-';
        }

        $shift_time = trim($shift_time);

        return self::SHIFT_TIME_LABELS[$shift_time] ?? $shift_time;
    }

    public function items()
    {
        return $this->hasMany(EmployeeDailyReportItem::class);
    }

    public function employee()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function department()
    {
        return $this->belongsTo(Category::class, 'department_id');
    }

    public function getDepartmentDisplayAttribute(): string
    {
        if ($this->relationLoaded('department') && $this->department) {
            return (string) $this->department->name;
        }
        if ($this->department_id) {
            $name = Category::where('id', $this->department_id)->value('name');
            if ($name) {
                return (string) $name;
            }
        }
        if ($this->relationLoaded('employee') && $this->employee && $this->employee->relationLoaded('department') && $this->employee->department) {
            return (string) $this->employee->department->name;
        }

        return '-';
    }

    public function employeeReport()
    {
        return $this->belongsTo(EmployeeReport::class);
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
