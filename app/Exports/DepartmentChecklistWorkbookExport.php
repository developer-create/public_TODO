<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DepartmentChecklistWorkbookExport implements WithMultipleSheets
{
    protected Collection $checklists;
    protected array $combinedReport;

    public function __construct(Collection $checklists, array $combinedReport)
    {
        $this->checklists = $checklists;
        $this->combinedReport = $combinedReport;
    }

    public function sheets(): array
    {
        return [
            new DepartmentChecklistSheetExport('HR', $this->checklists->where('department', 'HR')->values(), 'FFD9D2E9', 'S no'),
            new DepartmentChecklistSheetExport('Admin', $this->checklists->where('department', 'Admin')->values(), 'FFFFF2CC', 'Task ID'),
            new DepartmentChecklistSheetExport('Operations', $this->checklists->where('department', 'Operations')->values(), 'FFC9DAF8', 'Task ID'),
            new CombinedMonthlyReportSheetExport($this->combinedReport),
        ];
    }
}

class DepartmentChecklistSheetExport implements FromArray, WithHeadings, WithTitle, WithColumnWidths, WithStyles
{
    protected string $department;
    protected Collection $items;
    protected string $headerFill;
    protected string $firstColHeading;
    protected int $rowCount = 0;

    public function __construct(string $department, Collection $items, string $headerFill, string $firstColHeading = 'Task ID')
    {
        $this->department = $department;
        $this->items = $items;
        $this->headerFill = $headerFill;
        $this->firstColHeading = $firstColHeading;
    }

    public function title(): string
    {
        return $this->department;
    }

    public function headings(): array
    {
        return [
            $this->firstColHeading,
            'Task',
            'Module',
            'Frequency',
            'Due day',
            'Assignee role',
            'Approver role',
            'Priority',
            'Proof required',
            'Status',
            'Headcount / Count',
            'Amount (₹)',
            'Details / Remarks',
        ];
    }

    public function array(): array
    {
        $rows = [];
        $sr = 1;
        foreach ($this->items as $item) {
            $assigneeDisplay = $item->assignee_role ?: '-';
            if ($item->assignee_display_names !== '') {
                $assigneeDisplay .= ' (' . $item->assignee_display_names . ')';
            }
            $dueDisplay = $item->due_day
                ? (string) $item->due_day
                : ($item->due_date ? Carbon::parse($item->due_date)->format('d-m-Y') : '');

            $proofRequired = (string) ($item->proof_required ?? '-');
            $proofLink = trim((string) ($item->proof_link ?? ''));
            $dynProof = \App\Utils\DepartmentChecklistUtil::getDynamicProofInfo($item);
            $effectiveProofLink = $proofLink !== '' ? $proofLink : ($dynProof['url'] ?? '');
            $proofCell = $effectiveProofLink !== '' ? ($proofRequired . ' | ' . $effectiveProofLink) : $proofRequired;

            $rows[] = [
                $item->task_no ?: $sr,
                (string) $item->title,
                (string) ($item->module_name ?? '-'),
                (string) ($item->frequency ?? 'Monthly'),
                $dueDisplay,
                $assigneeDisplay,
                (string) ($item->approver_role ?? 'Director'),
                (string) ($item->priority ?? 'Medium'),
                $proofCell,
                (string) ($item->status ?? 'Pending'),
                $item->headcount_or_count !== null ? (string) $item->headcount_or_count : '',
                $item->amount !== null ? (string) $item->amount : '',
                (string) ($item->details_remarks ?? ''),
            ];
            $sr++;
        }
        $this->rowCount = count($rows);

        return $rows;
    }

    public function columnWidths(): array
    {
        return [
            'A' => 10,
            'B' => 38,
            'C' => 18,
            'D' => 14,
            'E' => 12,
            'F' => 24,
            'G' => 16,
            'H' => 12,
            'I' => 22,
            'J' => 15,
            'K' => 18,
            'L' => 15,
            'M' => 35,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $totalRows = max($this->rowCount, 1) + 1;
        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->getStyle('A1:M1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '1E293B']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => substr($this->headerFill, -6)]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getStyle("A1:M{$totalRows}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getStyle("A1:A{$totalRows}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        return [];
    }
}

class CombinedMonthlyReportSheetExport implements FromArray, WithHeadings, WithTitle, WithColumnWidths, WithStyles
{
    protected array $reportData;
    protected int $rowCount = 0;

    public function __construct(array $reportData)
    {
        $this->reportData = $reportData;
    }

    public function title(): string
    {
        return 'Combined Monthly Report';
    }

    public function headings(): array
    {
        return ['Department', 'Particular', 'Value', 'Remarks'];
    }

    public function array(): array
    {
        $rows = [];
        foreach (($this->reportData['rows'] ?? []) as $row) {
            $val = $row['value'] ?? '';
            if (($row['type'] ?? '') === 'currency' && is_numeric($val)) {
                $val = '₹ ' . number_format((float) $val, 2);
            }
            $rows[] = [
                (string) $row['department'],
                (string) $row['label'],
                (string) $val,
                (string) ($row['remarks'] ?? ''),
            ];
        }
        $rows[] = [
            'Total',
            'Total expenses (₹)',
            '₹ ' . number_format((float) ($this->reportData['total_expenses'] ?? 0), 2),
            '',
        ];
        $this->rowCount = count($rows);

        return $rows;
    }

    public function columnWidths(): array
    {
        return [
            'A' => 18,
            'B' => 38,
            'C' => 24,
            'D' => 42,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $totalRows = max($this->rowCount, 1) + 1;
        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->getStyle('A1:D1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '1E293B']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9EAD3']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getStyle("A1:D{$totalRows}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getStyle("A{$totalRows}:D{$totalRows}")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
        ]);

        return [];
    }
}
