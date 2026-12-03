<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class TestPriceListExport implements FromArray, ShouldAutoSize, WithColumnFormatting, WithEvents, WithTitle
{
    public function __construct(
        protected Collection $tests,
        protected string $labName,
        protected string $exportDate,
        protected string $currencySymbol = '₹',
        protected ?string $filterSummary = null,
    ) {}

    public function title(): string
    {
        return 'Test Price List';
    }

    public function array(): array
    {
        $subtitle = 'Export Date: ' . $this->exportDate;
        if ($this->filterSummary) {
            $subtitle .= '  |  Filter: ' . $this->filterSummary;
        }

        $rows = [
            [$this->labName . ' — Test Price List'],
            [$subtitle],
            [],
            ['S.No', 'Test Code', 'Test Name', 'Department', 'Test Type', 'Price (' . $this->currencySymbol . ')'],
        ];

        $sno = 1;
        foreach ($this->tests as $test) {
            $typeLabel = match ($test->test_type) {
                'manual_external' => 'Manual / External',
                'parameterized' => 'Parameterized',
                default => 'Single',
            };

            $rows[] = [
                $sno++,
                $test->test_code,
                $test->test_name,
                $test->testDepartment->name ?? 'General',
                $typeLabel,
                round((float) $test->price, 2),
            ];
        }

        return $rows;
    }

    public function columnFormats(): array
    {
        $escapedCurrency = str_replace('"', '\"', $this->currencySymbol);

        return [
            'F' => '"' . $escapedCurrency . ' "#,##0.00',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = max(4, 4 + $this->tests->count());

                // Title row (Row 1)
                $sheet->mergeCells('A1:F1');
                $sheet->getRowDimension(1)->setRowHeight(28);
                $sheet->getStyle('A1:F1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '0F2942']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EFF6FF']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);

                // Subtitle row (Row 2)
                $sheet->mergeCells('A2:F2');
                $sheet->getRowDimension(2)->setRowHeight(20);
                $sheet->getStyle('A2:F2')->applyFromArray([
                    'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '475569']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);

                // Table header row (Row 4)
                $sheet->getRowDimension(4)->setRowHeight(24);
                $sheet->getStyle('A4:F4')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0066CC']],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0052A3']],
                    ],
                ]);
                $sheet->getStyle('A4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('F4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                // Data rows
                if ($lastRow > 4) {
                    $sheet->getStyle("A5:F{$lastRow}")->applyFromArray([
                        'borders' => [
                            'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                        ],
                        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    ]);
                    $sheet->getStyle("A5:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("F5:F{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle("F5:F{$lastRow}")->getFont()->setBold(true);

                    for ($row = 5; $row <= $lastRow; $row++) {
                        $sheet->getRowDimension($row)->setRowHeight(20);
                        if ($row % 2 === 0) {
                            $sheet->getStyle("A{$row}:F{$row}")->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setRGB('F8FAFC');
                        }
                    }
                }

                // Freeze header row for scrolling
                $sheet->freezePane('A5');
            },
        ];
    }
}
