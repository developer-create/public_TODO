<?php

namespace App\Exports;

use App\Utils\ProjectTaskStatusTimingUtil;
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

class ProjectTasksListExport implements FromArray, WithHeadings, WithTitle, WithColumnWidths, WithStyles
{
    protected $tasks;
    protected $sheetTitle;
    protected $rowCount = 0;

    public function __construct(Collection $tasks, string $sheetTitle = 'All Tasks')
    {
        $this->tasks = $tasks;
        $this->sheetTitle = substr(preg_replace('/[\\\\\/*?:\[\]]/', '', $sheetTitle) ?: 'All Tasks', 0, 31);
    }

    public function title(): string
    {
        return $this->sheetTitle;
    }

    public function headings(): array
    {
        return [
            'Serial Number',
            'Task Code',
            'Project',
            'Task Name',
            'Priority',
            'Status',
            'Start Date',
            'End Date',
            'Due Date',
            'Assign To',
            'Task Description',
        ];
    }

    public function array(): array
    {
        $rows = [];
        $sr = 1;
        $statusLabels = [
            'complete' => 'Complete',
            'inprogress' => 'Inprogress',
            'in_review' => 'In Review',
            'correction_needed' => 'Correction Needed',
            'to_be_tested' => 'To Be Tested',
            'cancelled' => 'Cancelled',
            'incomplete' => 'Incomplete',
        ];
        $priorityLabels = [
            'urgent' => 'Urgent',
            'high' => 'High',
            'medium' => 'Medium',
            'low' => 'Low',
        ];

        foreach ($this->tasks as $task) {
            $rawStatus = ProjectTaskStatusTimingUtil::resolveWorkflowStatus($task);
            $status = $statusLabels[$rawStatus] ?? ucfirst(str_replace('_', ' ', (string) $rawStatus));

            $rawPriority = strtolower((string) ($task->priority ?? 'medium'));
            $priority = $priorityLabels[$rawPriority] ?? ucfirst($rawPriority);

            $startDate = ! empty($task->start_date)
                ? \Carbon\Carbon::parse($task->start_date)->format('d-m-Y')
                : '-';
            $endDate = ! empty($task->end_date)
                ? \Carbon\Carbon::parse($task->end_date)->format('d-m-Y')
                : '-';
            $dueDate = ! empty($task->due_date)
                ? \Carbon\Carbon::parse($task->due_date)->format('d-m-Y')
                : '-';

            $owner = '-';
            if ($task->relationLoaded('users') && $task->users && $task->users->isNotEmpty()) {
                $owner = $task->users->map(function ($u) {
                    return trim(($u->surname ?? '') . ' ' . ($u->first_name ?? '') . ' ' . ($u->last_name ?? ''));
                })->filter()->join(', ') ?: '-';
            } elseif ($task->assignedUser) {
                $ownerUser = $task->assignedUser;
                $owner = trim(($ownerUser->surname ?? '') . ' ' . ($ownerUser->first_name ?? '') . ' ' . ($ownerUser->last_name ?? '')) ?: '-';
            }

            $remark = ! empty($task->remark)
                ? trim(preg_replace('/\s+/u', ' ', str_replace("\xc2\xa0", ' ', html_entity_decode(strip_tags((string) $task->remark), ENT_QUOTES, 'UTF-8'))))
                : '';

            $rows[] = [
                $sr++,
                (string) ($task->task_code ?? ('AT' . str_pad((string) ($task->id ?? 0), 3, '0', STR_PAD_LEFT))),
                (string) (optional($task->project)->project_name ?? '-'),
                (string) ($task->task_name ?? '-'),
                (string) $priority,
                (string) $status,
                $startDate,
                $endDate,
                $dueDate,
                $owner,
                $remark,
            ];
        }

        $this->rowCount = count($rows);

        return $rows;
    }

    public function columnWidths(): array
    {
        return [
            'A' => 14,
            'B' => 14,
            'C' => 28,
            'D' => 36,
            'E' => 14,
            'F' => 18,
            'G' => 15,
            'H' => 15,
            'I' => 15,
            'J' => 28,
            'K' => 42,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $totalRows = max($this->rowCount, 1) + 1;

        $sheet->getRowDimension(1)->setRowHeight(26);
        $sheet->getStyle('A1:K1')->applyFromArray([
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

        $sheet->getStyle("A1:K{$totalRows}")->applyFromArray([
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

        $sheet->getStyle("A1:B{$totalRows}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("G2:I{$totalRows}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        return [];
    }
}
