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

class ConsumptionsExport implements FromArray, ShouldAutoSize, WithColumnFormatting, WithEvents, WithTitle
{
    public function __construct(
        protected Collection $consumptions,
        protected array $kpis,
        protected string $labName,
        protected string $exportDate,
        protected string $currencySymbol = '₹',
        protected ?string $filterSummary = null,
    ) {}

    public function title(): string
    {
        return 'Stock Consumptions';
    }

    public function array(): array
    {
        $subtitle = 'Export Date: ' . $this->exportDate;
        if ($this->filterSummary) {
            $subtitle .= '  |  Filters: ' . $this->filterSummary;
        }

        $kpiSummary = sprintf(
            'Consumption Records: %d  |  Distinct Items: %d  |  Total Consumption Cost: %s%s  |  Departments: %d',
            $this->kpis['consumptionRecords'],
            $this->kpis['distinctItemsConsumed'],
            $this->currencySymbol,
            number_format($this->kpis['totalConsumptionCost'], 2),
            $this->kpis['departmentsWithConsumption']
        );

        $rows = [
            [$this->labName . ' — Stock Consumptions Report'],
            [$subtitle],
            [$kpiSummary],
            [],
            [
                'S.No',
                'Consumption Date',
                'Item Code',
                'Item Name',
                'Batch Number',
                'Quantity',
                'Unit',
                'Department',
                'Consumption Cost (' . $this->currencySymbol . ')',
                'Reason / Purpose',
                'Recorded By',
            ],
        ];

        $sno = 1;
        foreach ($this->consumptions as $con) {
            $batchCost = $con->batch?->cost;
            $costVal = $batchCost !== null ? round((int) $con->quantity * (float) $batchCost, 2) : null;

            $rows[] = [
                $sno++,
                $con->consumption_date?->format('d M Y') ?? '—',
                $con->inventoryItem?->item_code ?? '—',
                $con->inventoryItem?->name ?? '—',
                $con->batch?->batch_number ?? '—',
                (int) $con->quantity,
                $con->inventoryItem?->unit ?? '',
                $con->department?->name ?? '—',
                $costVal !== null ? $costVal : 'Unknown',
                $con->reason ?: '—',
                $con->consumer?->name ?? 'System',
            ];
        }

        return $rows;
    }

    public function columnFormats(): array
    {
        return [
            'I' => '#,##0.00',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = $sheet->getHighestRow();
                $lastCol = 'K';

                $sheet->mergeCells("A1:{$lastCol}1");
                $sheet->mergeCells("A2:{$lastCol}2");
                $sheet->mergeCells("A3:{$lastCol}3");

                $sheet->getStyle('A1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '0F2942']],
                ]);
                $sheet->getStyle('A2:A3')->applyFromArray([
                    'font' => ['size' => 9, 'color' => ['rgb' => '475569']],
                ]);

                $headerRow = 5;
                $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '0066CC'],
                    ],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getRowDimension($headerRow)->setRowHeight(24);

                if ($lastRow > $headerRow) {
                    $sheet->getStyle("A{$headerRow}:{$lastCol}{$lastRow}")->applyFromArray([
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_THIN,
                                'color' => ['rgb' => 'CBD5E1'],
                            ],
                        ],
                    ]);
                    $sheet->getStyle("A6:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("F6:F{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle("I6:I{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                }

                $sheet->freezePane('A6');
            },
        ];
    }
}
