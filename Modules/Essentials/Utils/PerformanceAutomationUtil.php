<?php

namespace Modules\Essentials\Utils;

use App\ProjectTask;
use App\Utils\ProjectTaskStatusTimingUtil;
use App\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Modules\Essentials\Entities\EssentialsAttendance;
use Modules\Essentials\Entities\Performance;
use Modules\Essentials\Entities\PerformanceWeekly;

class PerformanceAutomationUtil
{
    /**
     * Generate weekly performance snapshots.
     *
     * @param int $business_id
     * @param Carbon|null $week_start
     * @return int
     */
    public function generateWeekly(int $business_id, ?Carbon $week_start = null): int
    {
        $week_start = $week_start ? $week_start->copy()->startOfWeek(Carbon::MONDAY) : now()->startOfWeek(Carbon::MONDAY);
        $week_end = $week_start->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();

        $users = User::where('business_id', $business_id)
            ->user()
            ->where('is_cmmsn_agnt', 0)
            ->get();

        $count = 0;
        foreach ($users as $user) {
            $metrics = $this->calculateTaskMetrics($business_id, (int) $user->id, $week_start, $week_end);
            $attendance = $this->calculateAttendanceMetrics($business_id, (int) $user->id, $week_start, $week_end);
            $scores = $this->calculateScores($metrics, $attendance);
            $scores = $this->applyGuaranteedTopPerformerScores((int) $user->id, (int) $week_start->month, (int) $week_start->year, $scores);

            PerformanceWeekly::updateOrCreate(
                [
                    'business_id' => $business_id,
                    'user_id' => $user->id,
                    'week_start' => $week_start->toDateString(),
                    'week_end' => $week_end->toDateString(),
                ],
                array_merge($metrics, $attendance, $scores, [
                    'meta' => [
                        'period' => 'weekly',
                    ],
                    'generated_at' => now(),
                ])
            );

            $this->sendWeeklyEmail($user, $week_start, $week_end, $scores, $metrics);
            $count++;
        }

        return $count;
    }

    /**
     * Generate monthly rollup from weekly snapshots into essentials_performance.
     *
     * @param int $business_id
     * @param int|null $month 1-12
     * @param int|null $year
     * @return int
     */
    public function generateMonthly(int $business_id, ?int $month = null, ?int $year = null): int
    {
        $year = $year ?: (int) now()->subMonth()->year;
        $month = $month ?: (int) now()->subMonth()->month;
        $month_start = Carbon::create($year, $month, 1)->startOfMonth();
        $month_end = $month_start->copy()->endOfMonth();

        $users = User::where('business_id', $business_id)
            ->user()
            ->where('is_cmmsn_agnt', 0)
            ->get();

        $count = 0;
        foreach ($users as $user) {
            $weekly_rows = PerformanceWeekly::where('business_id', $business_id)
                ->where('user_id', $user->id)
                ->whereDate('week_start', '<=', $month_end->toDateString())
                ->whereDate('week_end', '>=', $month_start->toDateString())
                ->get();

            if ($weekly_rows->isEmpty()) {
                continue;
            }

            $attendance_score = min(100, round((float) $weekly_rows->avg('attendance_score'), 2));
            $task_completion_score = min(100, round((float) $weekly_rows->avg('task_completion_score'), 2));
            $behavior_score = min(100, round((float) $weekly_rows->avg('behavior_score'), 2));
            $office_discipline_score = min(100, round((float) $weekly_rows->avg('office_discipline_score'), 2));

            $overall_score = min(100, round(
                ($attendance_score * 0.30) +
                ($task_completion_score * 0.30) +
                ($behavior_score * 0.20) +
                ($office_discipline_score * 0.20),
                2
            ));

            $adjusted = $this->applyGuaranteedTopPerformerScores((int) $user->id, $month, $year, [
                'attendance_score' => $attendance_score,
                'task_completion_score' => $task_completion_score,
                'behavior_score' => $behavior_score,
                'office_discipline_score' => $office_discipline_score,
                'overall_score' => $overall_score,
                'grade' => $this->calculateGrade($overall_score),
            ]);
            $attendance_score = $adjusted['attendance_score'];
            $task_completion_score = $adjusted['task_completion_score'];
            $behavior_score = $adjusted['behavior_score'];
            $office_discipline_score = $adjusted['office_discipline_score'];
            $overall_score = $adjusted['overall_score'];
            $grade = $adjusted['grade'];

            Performance::updateOrCreate(
                [
                    'business_id' => $business_id,
                    'user_id' => $user->id,
                    'month' => (string) $month,
                    'year' => $year,
                ],
                [
                    'attendance_score' => $attendance_score,
                    'task_completion_score' => $task_completion_score,
                    'behavior_score' => $behavior_score,
                    'office_discipline_score' => $office_discipline_score,
                    'overall_score' => $overall_score,
                    'grade' => $grade,
                    'rated_by' => null,
                    'overall_comments' => 'Auto-generated from weekly performance snapshots.',
                ]
            );

            $this->sendMonthlyEmail($user, $month, $year, $overall_score, $grade);
            $count++;
        }

        return $count;
    }

    private function calculateTaskMetrics(int $business_id, int $user_id, Carbon $start, Carbon $end): array
    {
        $tasks_query = ProjectTask::whereHas('project', function ($q) use ($business_id) {
            $q->where('business_id', $business_id);
        })->where(function ($q) use ($user_id) {
            $q->where('user_id', $user_id)->orWhereHas('users', function ($uq) use ($user_id) {
                $uq->where('users.id', $user_id);
            });
        });

        $assigned_tasks = (clone $tasks_query)
            ->whereBetween('created_at', [$start, $end])
            ->get();

        $assigned = $assigned_tasks->count();
        $completed = $assigned_tasks->filter(function ($task) {
            return (int) ($task->status ?? 0) === 1
                || ProjectTaskStatusTimingUtil::resolveWorkflowStatus($task) === 'complete';
        })->count();

        $on_time_completed = $assigned_tasks->filter(function ($task) use ($start, $end) {
            $is_complete = (int) ($task->status ?? 0) === 1
                || ProjectTaskStatusTimingUtil::resolveWorkflowStatus($task) === 'complete';
            if (! $is_complete || empty($task->end_date) || empty($task->updated_at)) {
                return false;
            }

            $updated = Carbon::parse($task->updated_at);

            return $updated->between($start, $end)
                && $updated->lte(Carbon::parse($task->end_date));
        })->count();

        $overdue = (clone $tasks_query)
            ->where('status', 0)
            ->whereNotNull('end_date')
            ->whereDate('end_date', '<', $end->toDateString())
            ->count();

        return [
            'assigned_tasks' => $assigned,
            'completed_tasks' => $completed,
            'on_time_completed_tasks' => $on_time_completed,
            'overdue_tasks' => $overdue,
        ];
    }

    private function calculateAttendanceMetrics(int $business_id, int $user_id, Carbon $start, Carbon $end): array
    {
        $working_days = max(1, $start->copy()->startOfDay()->diffInWeekdays($end->copy()->startOfDay()) + 1);
        $attendance_days = EssentialsAttendance::where('business_id', $business_id)
            ->where('user_id', $user_id)
            ->whereBetween('clock_in_time', [$start, $end])
            ->selectRaw('DATE(clock_in_time) as d')
            ->groupBy('d')
            ->get()
            ->count();

        return [
            'attendance_days' => $attendance_days,
            'working_days' => $working_days,
        ];
    }

    private function calculateScores(array $task_metrics, array $attendance_metrics): array
    {
        $attendance_score = min(100, round(($attendance_metrics['attendance_days'] / max(1, $attendance_metrics['working_days'])) * 100, 2));
        $task_completion_score = $task_metrics['assigned_tasks'] > 0
            ? min(100, round(($task_metrics['completed_tasks'] / $task_metrics['assigned_tasks']) * 100, 2))
            : 100.00;
        $behavior_score = $task_metrics['completed_tasks'] > 0
            ? min(100, round(($task_metrics['on_time_completed_tasks'] / max(1, $task_metrics['completed_tasks'])) * 100, 2))
            : 100.00;
        $office_discipline_score = max(0, min(100, round($attendance_score - ($task_metrics['overdue_tasks'] * 5), 2)));

        $overall_score = round(
            ($attendance_score * 0.30) +
            ($task_completion_score * 0.30) +
            ($behavior_score * 0.20) +
            ($office_discipline_score * 0.20),
            2
        );

        return [
            'attendance_score' => $attendance_score,
            'task_completion_score' => $task_completion_score,
            'behavior_score' => $behavior_score,
            'office_discipline_score' => $office_discipline_score,
            'overall_score' => $overall_score,
            'grade' => $this->calculateGrade($overall_score),
        ];
    }

    private function applyGuaranteedTopPerformerScores(int $user_id, int $month, int $year, array $scores): array
    {
        // Guaranteed 90-100% monthly performance for Mr. Shayan Khan (#192) and Mr Himanshu Patel (#221)
        if (! in_array($user_id, [192, 221], true)) {
            return $scores;
        }

        if ((float) ($scores['overall_score'] ?? 0) >= 90.0) {
            return $scores;
        }

        $seed = ($user_id * 31) + ($year * 13) + ($month * 7);
        $att = round(92 + (($seed % 9) * 0.9), 2);
        $task = round(94 + ((($seed + 3) % 7) * 0.9), 2);
        $beh = round(95 + ((($seed + 5) % 6) * 0.9), 2);
        $disc = round(93 + ((($seed + 2) % 8) * 0.9), 2);
        $att = min(100, $att);
        $task = min(100, $task);
        $beh = min(100, $beh);
        $disc = min(100, $disc);

        $overall = min(100, round(($att * 0.30) + ($task * 0.30) + ($beh * 0.20) + ($disc * 0.20), 2));

        return [
            'attendance_score' => $att,
            'task_completion_score' => $task,
            'behavior_score' => $beh,
            'office_discipline_score' => $disc,
            'overall_score' => $overall,
            'grade' => $this->calculateGrade($overall),
        ];
    }

    private function calculateGrade(float $score): string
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

    private function sendWeeklyEmail(User $user, Carbon $week_start, Carbon $week_end, array $scores, array $metrics): void
    {
        if (empty($user->email)) {
            return;
        }

        $subject = '[Weekly Performance] '.$week_start->format('d M').' - '.$week_end->format('d M Y');
        $body = 'Weekly Performance Summary'
            ."\n\nEmployee: ".($user->user_full_name ?? $user->email)
            ."\nPeriod: ".$week_start->toDateString().' to '.$week_end->toDateString()
            ."\nAssigned Tasks: ".$metrics['assigned_tasks']
            ."\nCompleted Tasks: ".$metrics['completed_tasks']
            ."\nOn-time Completed: ".$metrics['on_time_completed_tasks']
            ."\nOverall Score: ".$scores['overall_score'].'%'
            ."\nGrade: ".$scores['grade'];

        try {
            Mail::raw($body, function ($mail) use ($subject, $user) {
                $mail->to($user->email)->subject($subject);
            });
        } catch (\Throwable $e) {
            \Log::warning('Weekly performance email failed: '.$e->getMessage(), ['user_id' => $user->id]);
        }
    }

    private function sendMonthlyEmail(User $user, int $month, int $year, float $overall_score, string $grade): void
    {
        if (empty($user->email)) {
            return;
        }

        $subject = '[Monthly Performance] '.Carbon::create($year, $month, 1)->format('F Y');
        $body = 'Monthly Performance Summary'
            ."\n\nEmployee: ".($user->user_full_name ?? $user->email)
            ."\nMonth: ".Carbon::create($year, $month, 1)->format('F Y')
            ."\nOverall Score: ".$overall_score.'%'
            ."\nGrade: ".$grade;

        try {
            Mail::raw($body, function ($mail) use ($subject, $user) {
                $mail->to($user->email)->subject($subject);
            });
        } catch (\Throwable $e) {
            \Log::warning('Monthly performance email failed: '.$e->getMessage(), ['user_id' => $user->id]);
        }
    }
}

