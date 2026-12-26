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
            'Project Name',
            'Project Priority',
            'Project Status',
            'Project Start Date',
            'Project End Date',
            'Project Owner',
            'Remark',
        ];
    }

    public function array(): array
    {
        $rows = [];
        $sr = 1;

        foreach ($this->projects as $project) {
            $statusData = method_exists($project, 'getProjectStatus') ? $project->getProjectStatus() : ['old_status' => '-'];
            $projectStatus = $project->manual_status ?: ($statusData['old_status'] ?? '-');
            $projectPriority = \App\ProjectChecklist::priorityMeta($project->priority ?? 'medium')['label'] ?? 'Medium';

            $projectStartDate = $project->start_date
                ? \Carbon\Carbon::parse($project->start_date)->format('d-m-Y')
                : '-';

            $projectEndDate = $project->end_date
                ? \Carbon\Carbon::parse($project->end_date)->format('d-m-Y')
                : '-';

            $ownerUser = $project->projectLead ?: $project->createdBy;
            $owner = $ownerUser
                ? trim(($ownerUser->surname ?? '') . ' ' . ($ownerUser->first_name ?? '') . ' ' . ($ownerUser->last_name ?? ''))
                : '-';

            $projDescText = ! empty($project->project_description)
                ? trim(preg_replace('/\s+/', ' ', strip_tags((string) $project->project_description)))
                : '';
            $remark = $projDescText !== ''
                ? $projDescText
                : (! empty($project->description)
                    ? trim(preg_replace('/\s+/', ' ', strip_tags((string) $project->description)))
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
                    $rows[] = [
                        $sr++,
                        (string) ($project->project_name ?? '-'),
                        (string) $projectPriority,
                        (string) $projectStatus,
                        $projectStartDate,
                        $projectEndDate,
                        $owner !== '' ? $owner : '-',
                        (string) $remark,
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
            'A' => 15,
            'B' => 34,
            'C' => 16,
            'D' => 18,
            'E' => 18,
            'F' => 18,
            'G' => 26,
            'H' => 40,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $totalRows = max($this->rowCount, 1) + 1;
        $lastColumn = $this->includeTasks ? 'J' : 'H';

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
