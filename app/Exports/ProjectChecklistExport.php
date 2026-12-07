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

    public function __construct(Collection $projects, string $sheetTitle = 'Project Checklists')
    {
        $this->projects = $projects;
        $this->sheetTitle = substr(preg_replace('/[\\\\\/*?:\[\]]/', '', $sheetTitle) ?: 'Project Checklists', 0, 31);
    }

    public function title(): string
    {
        return $this->sheetTitle;
    }

    public function headings(): array
    {
        return [
            'Serial Number',
            'Project Name',
            'Status',
            'Due Date',
            'Owner',
            'Remark',
        ];
    }

    public function array(): array
    {
        $rows = [];
        $sr = 1;

        foreach ($this->projects as $project) {
            $statusData = method_exists($project, 'getProjectStatus') ? $project->getProjectStatus() : ['old_status' => '-'];
            $status = $project->manual_status ?: ($statusData['old_status'] ?? '-');

            $dueDate = $project->end_date
                ? \Carbon\Carbon::parse($project->end_date)->format('d-m-Y')
                : '-';

            $ownerUser = $project->projectLead ?: $project->createdBy;
            $owner = $ownerUser
                ? trim(($ownerUser->surname ?? '') . ' ' . ($ownerUser->first_name ?? '') . ' ' . ($ownerUser->last_name ?? ''))
                : '-';

            $remark = ! empty($project->description)
                ? trim(preg_replace('/\s+/', ' ', strip_tags((string) $project->description)))
                : '';

            $rows[] = [
                $sr++,
                (string) ($project->project_name ?? '-'),
                (string) $status,
                $dueDate,
                $owner !== '' ? $owner : '-',
                $remark,
            ];
        }

        $this->rowCount = count($rows);

        return $rows;
    }

    public function columnWidths(): array
    {
        return [
            'A' => 15,
            'B' => 34,
            'C' => 18,
            'D' => 16,
            'E' => 26,
            'F' => 40,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $totalRows = max($this->rowCount, 1) + 1;

        $sheet->getRowDimension(1)->setRowHeight(26);
        $sheet->getStyle('A1:F1')->applyFromArray([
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
            ],
        ]);

        $sheet->getStyle("A1:F{$totalRows}")->applyFromArray([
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
        $sheet->getStyle("D2:D{$totalRows}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        return [];
    }
}
