<?php

namespace App\Exports;

use Carbon\Carbon;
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

class SuppliersExport implements FromArray, ShouldAutoSize, WithColumnFormatting, WithEvents, WithTitle
{
    public function __construct(
        protected Collection $suppliers,
        protected array $kpis,
        protected string $labName,
        protected string $exportDate,
        protected string $currencySymbol = '₹',
        protected ?string $filterSummary = null,
    ) {}

    public function title(): string
    {
        return 'Suppliers';
    }

    public function array(): array
    {
        $subtitle = 'Export Date: ' . $this->exportDate;
        if ($this->filterSummary) {
            $subtitle .= '  |  Filters: ' . $this->filterSummary;
        }

        $kpiSummary = sprintf(
            'Total Suppliers: %d  |  Active: %d  |  Inactive: %d  |  Lifetime Purchase Value: %s%s',
            $this->kpis['totalSuppliers'],
            $this->kpis['activeSuppliers'],
            $this->kpis['inactiveSuppliers'],
            $this->currencySymbol,
            number_format($this->kpis['totalPurchaseValue'], 2)
        );

        $rows = [
            [$this->labName . ' — Suppliers Directory'],
            [$subtitle],
            [$kpiSummary],
            [],
            [
                'S.No',
                'Supplier ID',
                'Supplier / Company Name',
                'Categories',
                'GSTIN',
                'Contact Person',
                'Mobile Number',
                'City / Location',
                'Total Purchases',
                'Lifetime Purchase Value (' . $this->currencySymbol . ')',
                'Last Purchase Date',
                'Status',
            ],
        ];

        $sno = 1;
        foreach ($this->suppliers as $sup) {
            $cats = $sup->category_list;
            $rows[] = [
                $sno++,
                $sup->supplier_code ?? ('SUP-' . str_pad((string) $sup->id, 4, '0', STR_PAD_LEFT)),
                $sup->name,
                ! empty($cats) ? implode(', ', $cats) : '—',
                $sup->gstin ?: '—',
                $sup->contact_person ?: '—',
                $sup->mobile ?: '—',
                $sup->location_display,
                (int) ($sup->purchases_count ?? 0),
                round((float) ($sup->lifetime_purchase_value ?? 0), 2),
                $sup->last_purchase_date ? Carbon::parse($sup->last_purchase_date)->format('d M Y') : '—',
                $sup->is_active ? 'Active' : 'Inactive',
            ];
        }

        return $rows;
    }

    public function columnFormats(): array
    {
        return [
            'J' => '#,##0.00',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = $sheet->getHighestRow();
                $lastCol = 'L';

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
                    $sheet->getStyle("I6:I{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("J6:J{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle("L6:L{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                $sheet->freezePane('A6');
            },
        ];
    }
}
