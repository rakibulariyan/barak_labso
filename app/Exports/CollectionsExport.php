<?php

namespace App\Exports;

use App\Services\PaymentService;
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

class CollectionsExport implements FromArray, ShouldAutoSize, WithColumnFormatting, WithEvents, WithTitle
{
    public function __construct(
        protected Collection $payments,
        protected array $kpis,
        protected string $labName,
        protected string $exportDate,
        protected string $currencySymbol = '₹',
        protected ?string $filterSummary = null,
    ) {}

    public function title(): string
    {
        return 'Collections';
    }

    public function array(): array
    {
        $subtitle = 'Export Date: ' . $this->exportDate;
        if ($this->filterSummary) {
            $subtitle .= '  |  Filters: ' . $this->filterSummary;
        }

        $kpiSummary = sprintf(
            'Net Collection: %s%s  |  Cash (Gross): %s%s  |  Online (Gross): %s%s  |  Total Refunds: %s%s',
            $this->currencySymbol,
            number_format($this->kpis['netCollection'], 2),
            $this->currencySymbol,
            number_format($this->kpis['cashCollection'], 2),
            $this->currencySymbol,
            number_format($this->kpis['onlineCollection'], 2),
            $this->currencySymbol,
            number_format($this->kpis['totalRefunds'], 2)
        );

        $rows = [
            [$this->labName . ' — Collections Ledger'],
            [$subtitle],
            [$kpiSummary],
            [],
            [
                'S.No',
                'Date & Time',
                'Test Request ID',
                'Invoice Number',
                'Patient Name',
                'Patient ID',
                'Amount (' . $this->currencySymbol . ')',
                'Method',
                'Reference',
                'Collected By',
                'Status',
            ],
        ];

        $tz = PaymentService::getTimezone();
        $sno = 1;
        $sumCompleted = 0.0;

        foreach ($this->payments as $pay) {
            $amt = round((float) $pay->amount, 2);
            if ($pay->status === 'completed') {
                $sumCompleted += $amt;
            }
            $dt = $pay->created_at
                ? $pay->created_at->copy()->timezone($tz)->format('d M Y, h:i A')
                : ($pay->payment_date?->format('d M Y') ?? '—');

            $rows[] = [
                $sno++,
                $dt,
                $pay->invoice?->labOrder?->order_number ?? '—',
                $pay->invoice?->invoice_number ?? '—',
                $pay->invoice?->patient?->name ?? '—',
                $pay->invoice?->patient?->patient_id ?? '—',
                $amt,
                strtoupper((string) $pay->payment_method),
                $pay->reference_number ?: '—',
                $pay->receiver?->name ?? 'System',
                ucfirst((string) ($pay->status ?: 'completed')),
            ];
        }

        $rows[] = [
            '',
            'COMPLETED GROSS TOTAL (' . $this->payments->where('status', 'completed')->count() . ' Txns)',
            '',
            '',
            '',
            '',
            round($sumCompleted, 2),
            '',
            '',
            '',
            '',
        ];

        return $rows;
    }

    public function columnFormats(): array
    {
        $escapedCurrency = str_replace('"', '\"', $this->currencySymbol);
        return [
            'G' => '"' . $escapedCurrency . ' "#,##0.00',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $dataCount = $this->payments->count();
                $lastDataRow = 5 + $dataCount;
                $totalRow = $lastDataRow + 1;

                $sheet->mergeCells('A1:K1');
                $sheet->getRowDimension(1)->setRowHeight(28);
                $sheet->getStyle('A1:K1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '0F2942']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EFF6FF']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);

                $sheet->mergeCells('A2:K2');
                $sheet->getRowDimension(2)->setRowHeight(18);
                $sheet->getStyle('A2:K2')->applyFromArray([
                    'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '475569']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
                ]);

                $sheet->mergeCells('A3:K3');
                $sheet->getRowDimension(3)->setRowHeight(20);
                $sheet->getStyle('A3:K3')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0F2942']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
                ]);

                $sheet->getRowDimension(5)->setRowHeight(24);
                $sheet->getStyle('A5:K5')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0066CC']],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0052A3']]],
                ]);
                $sheet->getStyle('A5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('G5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                if ($dataCount > 0) {
                    $sheet->getStyle("A6:K{$lastDataRow}")->applyFromArray([
                        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
                        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    ]);
                    $sheet->getStyle("A6:A{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("G6:G{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                    for ($row = 6; $row <= $lastDataRow; $row++) {
                        $sheet->getRowDimension($row)->setRowHeight(20);
                        if ($row % 2 === 0) {
                            $sheet->getStyle("A{$row}:K{$row}")->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setRGB('F8FAFC');
                        }
                    }
                }

                $sheet->getRowDimension($totalRow)->setRowHeight(24);
                $sheet->getStyle("A{$totalRow}:K{$totalRow}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0F2942']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '94A3B8']]],
                ]);
                $sheet->getStyle("G{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                $sheet->freezePane('A6');
            },
        ];
    }
}
