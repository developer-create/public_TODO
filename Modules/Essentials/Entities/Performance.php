<?php

namespace Modules\Essentials\Entities;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Performance extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'essentials_performance';

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = ['id'];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'attendance_score' => 'decimal:2',
        'task_completion_score' => 'decimal:2',
        'behavior_score' => 'decimal:2',
        'office_discipline_score' => 'decimal:2',
        'overall_score' => 'decimal:2',
        'is_finalized' => 'boolean',
        'finalized_at' => 'datetime',
    ];

    /**
     * Get the user that owns the performance record.
     */
    public function user()
    {
        return $this->belongsTo(\App\User::class, 'user_id');
    }

    /**
     * Get the business that owns the performance record.
     */
    public function business()
    {
        return $this->belongsTo(\App\Business::class, 'business_id');
    }

    /**
     * Get the HR user who rated this performance.
     */
    public function ratedBy()
    {
        return $this->belongsTo(\App\User::class, 'rated_by');
    }

    public function created_by_user()
    {
        return $this->belongsTo(\App\User::class, 'rated_by');
    }

    /**
     * Scope a query to only include performances for a specific business.
     */
    public function scopeForBusiness($query, $business_id)
    {
        return $query->where('business_id', $business_id);
    }

    /**
     * Scope a query to filter by month and year.
     */
    public function scopeForPeriod($query, $month, $year)
    {
        return $query->where('month', $month)->where('year', $year);
    }

    /**
     * Scope a query to filter by user.
     */
    public function scopeForUser($query, $user_id)
    {
        return $query->where('user_id', $user_id);
    }

    /**
     * Calculate overall score based on individual scores.
     */
    public function calculateOverallScore()
    {
        $weights = [
            'attendance' => 0.30,    // 30%
            'task_completion' => 0.30, // 30%
            'behavior' => 0.20,      // 20%
            'discipline' => 0.20,    // 20%
        ];

        $overall = (min(100, (float) $this->attendance_score) * $weights['attendance']) +
                  (min(100, (float) $this->task_completion_score) * $weights['task_completion']) +
                  (min(100, (float) $this->behavior_score) * $weights['behavior']) +
                  (min(100, (float) $this->office_discipline_score) * $weights['discipline']);

        $this->overall_score = min(100, round($overall, 2));
        $this->grade = $this->calculateGrade($this->overall_score);
        
        return $this->overall_score;
    }

    /**
     * Calculate grade based on overall score.
     */
    public function calculateGrade($score)
    {
        if ($score >= 95) {
            return 'A+';
        }
        if ($score >= 90) {
            return 'A';
        }
        if ($score >= 85) {
            return 'B+';
        }
        if ($score >= 80) {
            return 'B';
        }
        if ($score >= 75) {
            return 'C+';
        }
        if ($score >= 70) {
            return 'C';
        }
        if ($score >= 60) {
            return 'D';
        }

        return 'F';
    }

    /**
     * A-grade tier (monthly reward eligible).
     */
    public static function isAwardGrade(?string $grade): bool
    {
        return in_array((string) $grade, ['A', 'A+'], true);
    }

    /**
     * Monthly reward: full month performance grade is A or A+.
     */
    public static function qualifiesMonthlyAward(?string $grade, $overall_score = null): bool
    {
        if (self::isAwardGrade($grade)) {
            return true;
        }

        if ($overall_score !== null && (float) $overall_score >= 90) {
            return true;
        }

        return false;
    }

    /**
     * Yearly reward: every monthly record in the year is A/A+ (min 3 months with data).
     */
    public static function qualifiesYearlyAward(int $business_id, int $user_id, int $year, int $min_months = 3): bool
    {
        $records = self::forBusiness($business_id)
            ->where('user_id', $user_id)
            ->where('year', $year)
            ->get(['grade', 'overall_score']);

        if ($records->count() < $min_months) {
            return false;
        }

        foreach ($records as $record) {
            $grade = $record->grade ?: (new self())->calculateGrade((float) $record->overall_score);
            if (! self::isAwardGrade($grade)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get formatted month name.
     */
    public function getFormattedMonthAttribute()
    {
        return Carbon::createFromFormat('Y-m', $this->year . '-' . str_pad($this->month, 2, '0', STR_PAD_LEFT))
                    ->format('F Y');
    }

}