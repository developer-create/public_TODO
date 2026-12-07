<?php

namespace App\Exports;

use App\ProjectTask;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProjectTaskChecklistExport implements FromArray, WithHeadings, WithTitle, WithColumnWidths, WithStyles
{
    protected $task;

    public function __construct(ProjectTask $task)
    {
        $this->task = $task;
    }

    public function title(): string
    {
        $name = preg_replace('/[\\\\\/*?:\[\]]/', '', $this->task->task_name ?: 'Checklist');
        return substr('Checklist - ' . $name, 0, 31);
    }

    public function headings(): array
    {
        return [
            'Check List Task Name',
            'Check Box',
            'Remark',
        ];
    }

    public function array(): array
    {
        $items = $this->task->checklistItems ?? collect();
        $rows = [];

        if ($items->isEmpty()) {
            for ($i = 1; $i <= 5; $i++) {
                $rows[] = [
                    'task_name' => '',
                    'check_box' => '[   ]',
                    'remark' => '',
                ];
            }
            return $rows;
        }

        foreach ($items as $item) {
            $rows[] = [
                'task_name' => (string) $item->title,
                'check_box' => $item->is_completed ? '[ ✓ ]' : '[   ]',
                'remark' => '',
            ];
        }

        return $rows;
    }

    public function columnWidths(): array
    {
        return [
            'A' => 48,
            'B' => 16,
            'C' => 38,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $itemsCount = $this->task->checklistItems ? $this->task->checklistItems->count() : 0;
        $totalRows = max($itemsCount, 5) + 1; // +1 for heading row

        // Set Header Row Height & Styles
        $sheet->getRowDimension(1)->setRowHeight(28);
        $sheet->getStyle('A1:C1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 11,
                'color' => ['rgb' => '1F2937'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E5E7EB'], // Light gray
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle('B1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('C1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

        // Data Rows Styles
        for ($r = 2; $r <= $totalRows; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(26);
        }

        $sheet->getStyle("A2:A{$totalRows}")->applyFromArray([
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);

        $sheet->getStyle("B2:B{$totalRows}")->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 11,
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        $sheet->getStyle("C2:C{$totalRows}")->applyFromArray([
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);

        // Border for the whole table
        $sheet->getStyle("A1:C{$totalRows}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '9CA3AF'],
                ],
            ],
        ]);

        // Print & Page Setup
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_PORTRAIT);
        $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);

        $sheet->setShowGridlines(true);
        $sheet->setPrintGridlines(true);

        $projectName = $this->task->project->project_name ?? 'Project';
        $taskName = $this->task->task_name ?? 'Task';
        $sheet->getHeaderFooter()->setOddHeader('&L&BProject: ' . $projectName . "\nTask: " . $taskName . '&R&BDate: ' . date('d-m-Y'));
        $sheet->getHeaderFooter()->setOddFooter('&LPage &P of &N&RPrinted on: &D &T');

        return [];
    }
}

