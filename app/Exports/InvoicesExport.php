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

class InvoicesExport implements FromArray, ShouldAutoSize, WithColumnFormatting, WithEvents, WithTitle
{
    public function __construct(
        protected Collection $invoices,
        protected string $labName,
        protected string $exportDate,
        protected string $currencySymbol = '₹',
        protected ?string $filterSummary = null,
    ) {}

    public function title(): string
    {
        return 'Invoices Directory';
    }

    public function array(): array
    {
        $subtitle = 'Export Date: ' . $this->exportDate;
        if ($this->filterSummary) {
            $subtitle .= '  |  Filters: ' . $this->filterSummary;
        }

        $rows = [
            [$this->labName . ' — Billing Invoices Directory'],
            [$subtitle],
            [],
            [
                'S.No',
                'Invoice No.',
                'Test Request ID',
                'Invoice Date',
                'Patient Name',
                'Patient ID',
                'Subtotal (' . $this->currencySymbol . ')',
                'Discount (' . $this->currencySymbol . ')',
                'Total Billed (' . $this->currencySymbol . ')',
                'Received (' . $this->currencySymbol . ')',
                'Balance Due (' . $this->currencySymbol . ')',
                'Status',
                'Payment Method(s)',
            ],
        ];

        $tz = PaymentService::getTimezone();
        $sno = 1;
        $sumSubtotal = 0.0;
        $sumDiscount = 0.0;
        $sumTotal = 0.0;
        $sumPaid = 0.0;
        $sumDue = 0.0;

        foreach ($this->invoices as $inv) {
            $methods = $inv->completedPayments
                ->pluck('payment_method')
                ->map(fn($m) => ucfirst(strtolower((string) $m)))
                ->unique()
                ->implode(', ');

            $subtotal = round((float) $inv->subtotal, 2);
            $discount = round((float) $inv->discount_amount, 2);
            $total = round((float) $inv->total, 2);
            $paid = round((float) $inv->amount_paid, 2);
            $due = round((float) $inv->amount_due, 2);

            $sumSubtotal += $subtotal;
            $sumDiscount += $discount;
            $sumTotal += $total;
            $sumPaid += $paid;
            $sumDue += $due;

            $rows[] = [
                $sno++,
                $inv->invoice_number,
                $inv->labOrder->order_number ?? '—',
                $inv->created_at ? $inv->created_at->copy()->timezone($tz)->format('d M Y, h:i A') : '—',
                $inv->patient->name ?? 'Unknown Patient',
                $inv->patient->patient_id ?? 'N/A',
                $subtotal,
                $discount,
                $total,
                $paid,
                $due,
                strtoupper((string) $inv->payment_status),
                $methods ?: '—',
            ];
        }

        $rows[] = [
            '',
            'TOTAL (' . $this->invoices->count() . ' Invoices)',
            '',
            '',
            '',
            '',
            round($sumSubtotal, 2),
            round($sumDiscount, 2),
            round($sumTotal, 2),
            round($sumPaid, 2),
            round($sumDue, 2),
            '',
            '',
        ];

        return $rows;
    }

    public function columnFormats(): array
    {
        $escapedCurrency = str_replace('"', '\"', $this->currencySymbol);
        $fmt = '"' . $escapedCurrency . ' "#,##0.00';

        return [
            'G' => $fmt,
            'H' => $fmt,
            'I' => $fmt,
            'J' => $fmt,
            'K' => $fmt,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $dataCount = $this->invoices->count();
                $lastDataRow = 4 + $dataCount;
                $totalRow = $lastDataRow + 1;

                // Title row (Row 1)
                $sheet->mergeCells('A1:M1');
                $sheet->getRowDimension(1)->setRowHeight(28);
                $sheet->getStyle('A1:M1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '0F2942']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EFF6FF']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);

                // Subtitle row (Row 2)
                $sheet->mergeCells('A2:M2');
                $sheet->getRowDimension(2)->setRowHeight(20);
                $sheet->getStyle('A2:M2')->applyFromArray([
                    'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '475569']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);

                // Table header row (Row 4)
                $sheet->getRowDimension(4)->setRowHeight(24);
                $sheet->getStyle('A4:M4')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0066CC']],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0052A3']],
                    ],
                ]);
                $sheet->getStyle('A4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('G4:K4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle('L4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Data rows
                if ($dataCount > 0) {
                    $sheet->getStyle("A5:M{$lastDataRow}")->applyFromArray([
                        'borders' => [
                            'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                        ],
                        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    ]);
                    $sheet->getStyle("A5:A{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("G5:K{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle("L5:L{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    for ($row = 5; $row <= $lastDataRow; $row++) {
                        $sheet->getRowDimension($row)->setRowHeight(20);
                        if ($row % 2 === 0) {
                            $sheet->getStyle("A{$row}:M{$row}")->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setRGB('F8FAFC');
                        }
                    }
                }

                // Totals row
                $sheet->getRowDimension($totalRow)->setRowHeight(24);
                $sheet->getStyle("A{$totalRow}:M{$totalRow}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0F2942']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '94A3B8']],
                    ],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getStyle("G{$totalRow}:K{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                $sheet->freezePane('A5');
            },
        ];
    }
}
