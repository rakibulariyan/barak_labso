<?php

namespace App\Exports;

use App\Models\Supplier;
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

class SupplierHistoryExport implements FromArray, ShouldAutoSize, WithColumnFormatting, WithEvents, WithTitle
{
    public function __construct(
        protected Supplier $supplier,
        protected Collection $purchases,
        protected array $kpis,
        protected string $labName,
        protected string $exportDate,
        protected string $currencySymbol = '₹',
        protected ?string $filterSummary = null,
    ) {}

    public function title(): string
    {
        return 'Supplier Purchases';
    }

    public function array(): array
    {
        $subtitle = sprintf(
            'Supplier: %s (%s)  |  Export Date: %s',
            $this->supplier->name,
            $this->supplier->supplier_code ?? 'SUP-' . $this->supplier->id,
            $this->exportDate
        );
        if ($this->filterSummary) {
            $subtitle .= '  |  Filters: ' . $this->filterSummary;
        }

        $kpiSummary = sprintf(
            'Total Purchases: %d  |  Total Purchase Value: %s%s  |  Distinct Items: %d  |  Last Purchase: %s',
            $this->kpis['totalPurchases'],
            $this->currencySymbol,
            number_format($this->kpis['totalPurchaseValue'], 2),
            $this->kpis['distinctItemsPurchased'],
            $this->kpis['lastPurchaseDate']
        );

        $rows = [
            [$this->labName . ' — Supplier Purchase History'],
            [$subtitle],
            [$kpiSummary],
            [],
            [
                'S.No',
                'Purchase Number',
                'Invoice Number',
                'Received Date',
                'Items Count',
                'Purchase Amount (' . $this->currencySymbol . ')',
                'Recorded By',
            ],
        ];

        $sno = 1;
        foreach ($this->purchases as $pur) {
            $rows[] = [
                $sno++,
                $pur->purchase_number,
                $pur->invoice_number ?: '—',
                $pur->purchase_date?->format('d M Y') ?? '—',
                (int) ($pur->items_count ?? 0),
                round((float) $pur->total_cost, 2),
                $pur->creator?->name ?? 'System',
            ];
        }

        return $rows;
    }

    public function columnFormats(): array
    {
        return [
            'F' => '#,##0.00',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = $sheet->getHighestRow();
                $lastCol = 'G';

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
                    $sheet->getStyle("E6:E{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("F6:F{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                }

                $sheet->freezePane('A6');
            },
        ];
    }
}
