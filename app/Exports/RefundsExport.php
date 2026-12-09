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

class RefundsExport implements FromArray, ShouldAutoSize, WithColumnFormatting, WithEvents, WithTitle
{
    public function __construct(
        protected Collection $refunds,
        protected array $kpis,
        protected string $labName,
        protected string $exportDate,
        protected string $currencySymbol = '₹',
        protected ?string $filterSummary = null,
    ) {}

    public function title(): string
    {
        return 'Refunds';
    }

    public function array(): array
    {
        $subtitle = 'Export Date: ' . $this->exportDate;
        if ($this->filterSummary) {
            $subtitle .= '  |  Filters: ' . $this->filterSummary;
        }

        $kpiSummary = sprintf(
            'Total Refunded: %s%s  |  Transactions: %d  |  Cash Refunds: %s%s  |  Online Refunds: %s%s',
            $this->currencySymbol,
            number_format($this->kpis['totalRefunded'], 2),
            $this->kpis['refundTransactions'],
            $this->currencySymbol,
            number_format($this->kpis['cashRefunds'], 2),
            $this->currencySymbol,
            number_format($this->kpis['onlineRefunds'], 2)
        );

        $rows = [
            [$this->labName . ' — Refund Management Directory'],
            [$subtitle],
            [$kpiSummary],
            [],
            [
                'S.No',
                'Refund ID',
                'Reference No.',
                'Refund Date & Time',
                'Invoice No.',
                'Patient Name',
                'Patient ID',
                'Amount Refunded (' . $this->currencySymbol . ')',
                'Refund Type',
                'Reason',
                'Refund Mode',
                'Processed By',
                'Status',
            ],
        ];

        $tz = PaymentService::getTimezone();
        $sno = 1;
        $sumAmt = 0.0;

        foreach ($this->refunds as $ref) {
            $amt = round((float) $ref->amount, 2);
            $sumAmt += $amt;
            $dt = $ref->created_at
                ? $ref->created_at->copy()->timezone($tz)->format('d M Y, h:i A')
                : ($ref->refund_date?->format('d M Y') ?? '—');

            $rows[] = [
                $sno++,
                $ref->refund_code,
                $ref->reference_number ?: '—',
                $dt,
                $ref->invoice?->invoice_number ?? '—',
                $ref->invoice?->patient?->name ?? '—',
                $ref->invoice?->patient?->patient_id ?? '—',
                $amt,
                ucfirst($ref->refund_type),
                $ref->reason,
                strtoupper((string) $ref->payment_method),
                $ref->processor?->name ?? 'System',
                'Completed',
            ];
        }

        $rows[] = [
            '',
            'TOTAL (' . $this->refunds->count() . ' Refunds)',
            '',
            '',
            '',
            '',
            '',
            round($sumAmt, 2),
            '',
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
            'H' => '"' . $escapedCurrency . ' "#,##0.00',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $dataCount = $this->refunds->count();
                $lastDataRow = 5 + $dataCount;
                $totalRow = $lastDataRow + 1;

                $sheet->mergeCells('A1:M1');
                $sheet->getRowDimension(1)->setRowHeight(28);
                $sheet->getStyle('A1:M1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '0F2942']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EFF6FF']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);

                $sheet->mergeCells('A2:M2');
                $sheet->getRowDimension(2)->setRowHeight(18);
                $sheet->getStyle('A2:M2')->applyFromArray([
                    'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '475569']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
                ]);

                $sheet->mergeCells('A3:M3');
                $sheet->getRowDimension(3)->setRowHeight(20);
                $sheet->getStyle('A3:M3')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0F2942']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
                ]);

                $sheet->getRowDimension(5)->setRowHeight(24);
                $sheet->getStyle('A5:M5')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0066CC']],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0052A3']]],
                ]);
                $sheet->getStyle('A5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('H5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                if ($dataCount > 0) {
                    $sheet->getStyle("A6:M{$lastDataRow}")->applyFromArray([
                        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
                        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    ]);
                    $sheet->getStyle("A6:A{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("H6:H{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                    for ($row = 6; $row <= $lastDataRow; $row++) {
                        $sheet->getRowDimension($row)->setRowHeight(20);
                        if ($row % 2 === 0) {
                            $sheet->getStyle("A{$row}:M{$row}")->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setRGB('F8FAFC');
                        }
                    }
                }

                $sheet->getRowDimension($totalRow)->setRowHeight(24);
                $sheet->getStyle("A{$totalRow}:M{$totalRow}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0F2942']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '94A3B8']]],
                ]);
                $sheet->getStyle("H{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                $sheet->freezePane('A6');
            },
        ];
    }
}
