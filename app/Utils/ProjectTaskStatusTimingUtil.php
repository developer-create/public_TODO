<?php

namespace App\Utils;

use App\ProjectTask;
use App\ProjectTaskStatusLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class ProjectTaskStatusTimingUtil
{
    public static function statusLogsTableReady(): bool
    {
        return Schema::hasTable('project_task_status_logs')
            && Schema::hasColumn('project_task_status_logs', 'project_task_id')
            && Schema::hasColumn('project_task_status_logs', 'changed_at');
    }

    public static function resolveWorkflowStatus(?ProjectTask $task): string
    {
        if (! $task) {
            return 'incomplete';
        }

        if (Schema::hasColumn('project_tasks', 'task_status_text')) {
            $text = trim((string) ($task->task_status_text ?? ''));
            if ($text !== '') {
                return $text === 'canclled' ? 'cancelled' : $text;
            }
        }

        if ((int) ($task->status ?? 0) === 1) {
            return 'complete';
        }

        $review = trim((string) ($task->review_status ?? ''));
        if ($review !== '') {
            return $review;
        }

        return 'incomplete';
    }

    public static function statusLabel(string $status): string
    {
        $labels = [
            'incomplete' => 'Incomplete',
            'inprogress' => 'Inprogress',
            'complete' => 'Complete',
            'in_review' => 'In Review',
            'correction_needed' => 'Correction Needed',
            'to_be_tested' => 'To Be tested',
            'cancelled' => 'Canclled',
        ];

        return $labels[$status] ?? ucfirst(str_replace('_', ' ', $status));
    }

    public static function formatDuration(?int $seconds): string
    {
        if ($seconds === null || $seconds < 0) {
            return '—';
        }
        if ($seconds === 0) {
            return '0m';
        }

        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        $parts = [];
        if ($days > 0) {
            $parts[] = $days.'d';
        }
        if ($hours > 0) {
            $parts[] = $hours.'h';
        }
        if ($minutes > 0 || empty($parts)) {
            $parts[] = $minutes.'m';
        }

        return implode(' ', $parts);
    }

    public function buildReport(int $taskId): array
    {
        $task = ProjectTask::find($taskId);
        if (! $task) {
            return ['success' => false, 'msg' => __('Task not found.')];
        }

        $logs = collect();
        if (self::statusLogsTableReady()) {
            $logs = ProjectTaskStatusLog::where('project_task_id', $taskId)
                ->orderBy('changed_at')
                ->orderBy('id')
                ->get();
        }

        $now = Carbon::now();
        $periods = $this->buildStatusPeriods($task, $logs, $now);
        $correctionVisits = $this->buildVisitsForStatus($periods, 'correction_needed', $now);
        $reviewVisits = $this->buildVisitsForStatus($periods, 'in_review', $now);
        $correctionToReview = $this->buildCorrectionToReviewTransitions($periods);

        return [
            'success' => true,
            'task_id' => $taskId,
            'task_name' => $task->task_name,
            'task_code' => $task->task_code,
            'current_status' => self::resolveWorkflowStatus($task),
            'current_status_label' => self::statusLabel(self::resolveWorkflowStatus($task)),
            'correction_needed' => [
                'visit_count' => count($correctionVisits),
                'total_duration_seconds' => array_sum(array_column($correctionVisits, 'duration_seconds')),
                'total_duration_human' => self::formatDuration(array_sum(array_column($correctionVisits, 'duration_seconds'))),
                'visits' => $correctionVisits,
            ],
            'in_review' => [
                'visit_count' => count($reviewVisits),
                'total_duration_seconds' => array_sum(array_column($reviewVisits, 'duration_seconds')),
                'total_duration_human' => self::formatDuration(array_sum(array_column($reviewVisits, 'duration_seconds'))),
                'visits' => $reviewVisits,
            ],
            'correction_to_in_review' => $correctionToReview,
            'history' => $logs->map(function ($log) {
                return [
                    'from_status' => $log->from_status,
                    'from_label' => $log->from_status ? self::statusLabel($log->from_status) : '—',
                    'to_status' => $log->to_status,
                    'to_label' => self::statusLabel($log->to_status),
                    'changed_at' => optional($log->changed_at)->format('d/m/Y H:i:s'),
                ];
            })->values()->all(),
        ];
    }

    private function buildStatusPeriods(ProjectTask $task, $logs, Carbon $now): array
    {
        $periods = [];
        $cursor = Carbon::parse($task->created_at ?? $now);

        if ($logs->isEmpty()) {
            $status = self::resolveWorkflowStatus($task);

            return [[
                'status' => $status,
                'status_label' => self::statusLabel($status),
                'started_at' => $cursor,
                'ended_at' => $now,
                'duration_seconds' => max(0, $cursor->diffInSeconds($now)),
                'is_open' => true,
            ]];
        }

        $status = $logs->first()->from_status ?: 'incomplete';

        foreach ($logs as $log) {
            $at = Carbon::parse($log->changed_at);
            if ($at->lt($cursor)) {
                $at = $cursor->copy();
            }

            $periods[] = [
                'status' => $status,
                'status_label' => self::statusLabel($status),
                'started_at' => $cursor->copy(),
                'ended_at' => $at->copy(),
                'duration_seconds' => max(0, $cursor->diffInSeconds($at)),
                'is_open' => false,
            ];

            $status = $log->to_status;
            $cursor = $at;
        }

        $periods[] = [
            'status' => $status,
            'status_label' => self::statusLabel($status),
            'started_at' => $cursor->copy(),
            'ended_at' => $now->copy(),
            'duration_seconds' => max(0, $cursor->diffInSeconds($now)),
            'is_open' => true,
        ];

        return $periods;
    }

    private function buildVisitsForStatus(array $periods, string $targetStatus, Carbon $now): array
    {
        $visits = [];
        $visitNo = 0;

        foreach ($periods as $period) {
            if (($period['status'] ?? '') !== $targetStatus) {
                continue;
            }

            $visitNo++;
            $started = $period['started_at'];
            $ended = $period['ended_at'];
            $seconds = (int) ($period['duration_seconds'] ?? 0);

            $visits[] = [
                'visit' => $visitNo,
                'started_at' => $started->format('d/m/Y H:i:s'),
                'ended_at' => ! empty($period['is_open']) ? __('Still in this status') : $ended->format('d/m/Y H:i:s'),
                'duration_seconds' => $seconds,
                'duration_human' => self::formatDuration($seconds),
                'is_open' => ! empty($period['is_open']),
            ];
        }

        return $visits;
    }

    private function buildCorrectionToReviewTransitions(array $periods): array
    {
        $transitions = [];
        $correctionVisitNo = 0;

        for ($i = 0; $i < count($periods); $i++) {
            if (($periods[$i]['status'] ?? '') !== 'correction_needed') {
                continue;
            }

            $correctionVisitNo++;
            $correctionEnded = $periods[$i]['ended_at'];

            for ($j = $i + 1; $j < count($periods); $j++) {
                if (($periods[$j]['status'] ?? '') === 'in_review') {
                    $reviewStarted = $periods[$j]['started_at'];
                    $seconds = max(0, $correctionEnded->diffInSeconds($reviewStarted));

                    $transitions[] = [
                        'correction_visit' => $correctionVisitNo,
                        'correction_ended_at' => $correctionEnded->format('d/m/Y H:i:s'),
                        'in_review_started_at' => $reviewStarted->format('d/m/Y H:i:s'),
                        'duration_seconds' => $seconds,
                        'duration_human' => self::formatDuration($seconds),
                    ];
                    break;
                }
            }
        }

        return $transitions;
    }
}
