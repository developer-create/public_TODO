<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProjectChecklistExport implements FromArray, WithHeadings, WithTitle, WithColumnWidths, WithStyles
{
    protected $projects;
    protected $sheetTitle;
    protected $rowCount = 0;
    protected $includeTasks = true;

    public function __construct(Collection $projects, string $sheetTitle = 'Project Checklists', bool $includeTasks = true)
    {
        $this->projects = $projects;
        $this->sheetTitle = substr(preg_replace('/[\\\\\/*?:\[\]]/', '', $sheetTitle) ?: 'Project Checklists', 0, 31);
        $this->includeTasks = $includeTasks;
    }

    public function title(): string
    {
        return $this->sheetTitle;
    }

    public function headings(): array
    {
        if ($this->includeTasks) {
            return [
                'Serial Number',
                'Project Name',
                'Project Priority',
                'Task Name',
                'Task Status',
                'Task Start Date',
                'Task End Date',
                'Task Due Date',
                'Task Owner',
                'Task Remark',
            ];
        }

        return [
            'Serial Number',
            'Project Code',
            'Project Name',
            'Start Date',
            'End Date',
            'Project Head/Owner',
            'Assigned Users',
            'Created By',
            'Created At',
            'Project Status',
            'Priority',
            'Project Progress',
            'Remark',
        ];
    }

    protected function formatUserDisplayName($user): string
    {
        if (! $user) {
            return '';
        }
        $fullName = trim((string) ($user->user_full_name ?? ''));
        if ($fullName !== '') {
            return $fullName;
        }

        return trim(($user->surname ?? '') . ' ' . ($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
    }

    protected function cleanPlainText($value): string
    {
        return trim(preg_replace('/\s+/u', ' ', str_replace("\xc2\xa0", ' ', html_entity_decode(strip_tags((string) ($value ?? '')), ENT_QUOTES, 'UTF-8'))));
    }

    public function array(): array
    {
        $rows = [];
        $sr = 1;

        foreach ($this->projects as $project) {
            $statusData = method_exists($project, 'getProjectStatus') ? $project->getProjectStatus() : ['old_status' => '-', 'status' => '-'];
            $projectStatus = $statusData['status'] ?? ($project->manual_status ?: ($statusData['old_status'] ?? '-'));
            $projectPriority = \App\ProjectChecklist::priorityMeta($project->priority ?? 'medium')['label'] ?? 'Medium';

            $projectStartDate = $project->start_date
                ? \Carbon\Carbon::parse($project->start_date)->format('d-m-Y')
                : '-';

            $projectEndDate = $project->end_date
                ? \Carbon\Carbon::parse($project->end_date)->format('d-m-Y')
                : '-';

            $ownerUser = $project->projectLead ?: $project->createdBy;
            $owner = $this->formatUserDisplayName($ownerUser);

            $projDescText = ! empty($project->project_description)
                ? $this->cleanPlainText($project->project_description)
                : '';
            $remark = $projDescText !== ''
                ? $projDescText
                : (! empty($project->description)
                    ? $this->cleanPlainText($project->description)
                    : '');

            if ($this->includeTasks && $project->tasks && $project->tasks->count() > 0) {
                $statusLabels = [
                    'complete' => 'Complete',
                    'inprogress' => 'Inprogress',
                    'in_review' => 'In Review',
                    'correction_needed' => 'Correction Needed',
                    'to_be_tested' => 'To Be Tested',
                    'cancelled' => 'Cancelled',
                    'incomplete' => 'Incomplete',
                ];
                foreach ($project->tasks as $task) {
                    $rawTaskStatus = \App\Utils\ProjectTaskStatusTimingUtil::resolveWorkflowStatus($task);
                    $taskStatus = $statusLabels[$rawTaskStatus] ?? ucfirst(str_replace('_', ' ', (string) $rawTaskStatus));
                    $taskStartDate = $task->start_date
                        ? \Carbon\Carbon::parse($task->start_date)->format('d-m-Y')
                        : '-';
                    $taskEndDate = $task->end_date
                        ? \Carbon\Carbon::parse($task->end_date)->format('d-m-Y')
                        : '-';
                    $taskDueDate = $task->due_date
                        ? \Carbon\Carbon::parse($task->due_date)->format('d-m-Y')
                        : '-';

                    $assignee = '-';
                    if ($task->relationLoaded('users') && $task->users && $task->users->isNotEmpty()) {
                        $assignee = $task->users->map(function ($u) {
                            return trim(($u->surname ?? '') . ' ' . ($u->first_name ?? '') . ' ' . ($u->last_name ?? ''));
                        })->filter()->join(', ') ?: '-';
                    } elseif ($task->assignedUser) {
                        $assignee = trim(($task->assignedUser->surname ?? '') . ' ' . ($task->assignedUser->first_name ?? '') . ' ' . ($task->assignedUser->last_name ?? '')) ?: '-';
                    }

                    $taskRemark = trim(preg_replace('/\s+/u', ' ', str_replace("\xc2\xa0", ' ', html_entity_decode(strip_tags((string) ($task->remark ?? '')), ENT_QUOTES, 'UTF-8'))));

                    $rows[] = [
                        $sr++,
                        (string) ($project->project_name ?? '-'),
                        (string) $projectPriority,
                        (string) ($task->task_name ?? '-'),
                        (string) $taskStatus,
                        $taskStartDate,
                        $taskEndDate,
                        $taskDueDate,
                        $assignee,
                        $taskRemark !== '' ? $taskRemark : '-',
                    ];
                }
            } else {
                if ($this->includeTasks) {
                    $rows[] = [
                        $sr++,
                        (string) ($project->project_name ?? '-'),
                        (string) $projectPriority,
                        '-',
                        (string) $projectStatus,
                        $projectStartDate,
                        $projectEndDate,
                        '-',
                        $owner !== '' ? $owner : '-',
                        $remark !== '' ? $remark : '-',
                    ];
                } else {
                    $projectHead = $project->projectLead ? $this->formatUserDisplayName($project->projectLead) : '-';
                    $assignedUsers = ($project->users && $project->users->isNotEmpty())
                        ? $project->users->map(function ($u) {
                            return $this->formatUserDisplayName($u);
                        })->filter()->join(', ')
                        : '-';
                    $createdBy = $project->createdBy ? $this->formatUserDisplayName($project->createdBy) : '-';
                    $createdAt = $project->created_at ? \Carbon\Carbon::parse($project->created_at)->format('d/m/Y H:i') : '-';
                    $totalTasks = $project->tasks ? $project->tasks->count() : 0;
                    $completedTasks = $totalTasks > 0 ? $project->tasks->where('status', 1)->count() : 0;
                    $progressPercent = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100) : 0;

                    $rows[] = [
                        $sr++,
                        (string) ($project->project_code ?: '-'),
                        (string) ($project->project_name ?: '-'),
                        $projectStartDate,
                        $projectEndDate,
                        $projectHead !== '' ? $projectHead : '-',
                        $assignedUsers !== '' ? $assignedUsers : '-',
                        $createdBy !== '' ? $createdBy : '-',
                        $createdAt,
                        (string) $projectStatus,
                        (string) $projectPriority,
                        $progressPercent . '%',
                        $remark !== '' ? $remark : '-',
                    ];
                }
            }
        }

        $this->rowCount = count($rows);

        return $rows;
    }

    protected function getTaskStatus($task): string
    {
        $reviewStatus = isset($task->review_status) ? (string) $task->review_status : '';
        $workflowStatus = isset($task->task_status_text) ? (string) $task->task_status_text : '';

        if ($workflowStatus === '') {
            if ((int) ($task->status ?? 0) === 1) {
                $workflowStatus = 'complete';
            } elseif ($reviewStatus === 'in_review') {
                $workflowStatus = 'in_review';
            } else {
                $workflowStatus = 'incomplete';
            }
        }

        return $workflowStatus;
    }

    public function columnWidths(): array
    {
        if ($this->includeTasks) {
            return [
                'A' => 15,
                'B' => 30,
                'C' => 16,
                'D' => 35,
                'E' => 18,
                'F' => 18,
                'G' => 18,
                'H' => 18,
                'I' => 28,
                'J' => 40,
            ];
        }

        return [
            'A' => 14,
            'B' => 16,
            'C' => 30,
            'D' => 15,
            'E' => 15,
            'F' => 24,
            'G' => 34,
            'H' => 24,
            'I' => 18,
            'J' => 18,
            'K' => 14,
            'L' => 16,
            'M' => 36,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $totalRows = max($this->rowCount, 1) + 1;
        $lastColumn = $this->includeTasks ? 'J' : 'M';

        $sheet->getRowDimension(1)->setRowHeight(26);
        $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 11,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E3A8A'],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'wrapText' => true,
            ],
        ]);

        $sheet->getStyle("A1:{$lastColumn}{$totalRows}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CBD5E1'],
                ],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);

        $sheet->getStyle("A1:A{$totalRows}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        if ($this->includeTasks) {
            $sheet->getStyle("F2:H{$totalRows}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        return [];
    }
}
