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

class OrdersExport implements FromArray, ShouldAutoSize, WithColumnFormatting, WithEvents, WithTitle
{
    public function __construct(
        protected Collection $orders,
        protected string $labName,
        protected string $exportDate,
        protected string $currencySymbol = '₹',
        protected ?string $filterSummary = null,
    ) {}

    public function title(): string
    {
        return 'Test Requests';
    }

    public function array(): array
    {
        $subtitle = 'Export Date: ' . $this->exportDate;
        if ($this->filterSummary) {
            $subtitle .= '  |  Filters: ' . $this->filterSummary;
        }

        $rows = [
            [$this->labName . ' — Test Requests Directory'],
            [$subtitle],
            [],
            [
                'S.No',
                'Test Request ID',
                'Request Date',
                'Patient Name',
                'Age / Gender',
                'Mobile',
                'Referral Partner',
                'Lab Status',
                'Net Amount (' . $this->currencySymbol . ')',
                'Paid (' . $this->currencySymbol . ')',
                'Balance Due (' . $this->currencySymbol . ')',
                'Payment Status',
                'Registered By',
            ],
        ];

        $tz = PaymentService::getTimezone();
        $sno = 1;
        $sumNet = 0.0;
        $sumPaid = 0.0;
        $sumDue = 0.0;

        $statusLabels = [
            'pending' => 'Registered',
            'processing' => 'Processing',
            'resulted' => 'Pending Verification',
            'verified' => 'Verified',
            'released' => 'Released',
            'cancelled' => 'Cancelled',
        ];

        foreach ($this->orders as $order) {
            $patient = $order->patient;
            $ageGender = trim(
                ($patient?->age ? $patient->age . ' yrs' : '') .
                ($patient?->age && $patient?->gender ? ' / ' : '') .
                ($patient?->gender ? ucfirst($patient->gender) : '')
            ) ?: '—';

            $inv = $order->invoice;
            $net = round((float) ($inv ? $inv->total : $order->net_amount), 2);
            $paid = round((float) ($inv ? $inv->amount_paid : 0), 2);
            $due = round((float) ($inv ? $inv->amount_due : 0), 2);

            $sumNet += $net;
            $sumPaid += $paid;
            $sumDue += $due;

            $payStatus = $inv ? strtoupper((string) $inv->payment_status) : 'NO INVOICE';
            if ($order->status === 'cancelled' && $inv) {
                if ($paid > $net) {
                    $payStatus = 'REFUND DUE';
                } elseif ($net <= 0 && $paid <= 0) {
                    $payStatus = 'VOIDED';
                }
            }

            $dateVal = $order->registered_at ?: $order->created_at;

            $rows[] = [
                $sno++,
                $order->order_number,
                $dateVal ? $dateVal->copy()->timezone($tz)->format('d M Y, h:i A') : '—',
                $patient?->name ?? 'Unknown Patient',
                $ageGender,
                $patient?->mobile ?? '—',
                $order->referralPartner?->name ?? 'Direct',
                $statusLabels[$order->status] ?? ucfirst((string) $order->status),
                $net,
                $paid,
                $due,
                $payStatus,
                $order->creator?->name ?? 'System',
            ];
        }

        $rows[] = [
            '',
            'TOTAL (' . $this->orders->count() . ' Requests)',
            '',
            '',
            '',
            '',
            '',
            '',
            round($sumNet, 2),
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
                $dataCount = $this->orders->count();
                $lastDataRow = 4 + $dataCount;
                $totalRow = $lastDataRow + 1;

                $sheet->mergeCells('A1:M1');
                $sheet->getRowDimension(1)->setRowHeight(28);
                $sheet->getStyle('A1:M1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '0F2942']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EFF6FF']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);

                $sheet->mergeCells('A2:M2');
                $sheet->getRowDimension(2)->setRowHeight(20);
                $sheet->getStyle('A2:M2')->applyFromArray([
                    'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '475569']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);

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
                $sheet->getStyle('I4:K4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle('L4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                if ($dataCount > 0) {
                    $sheet->getStyle("A5:M{$lastDataRow}")->applyFromArray([
                        'borders' => [
                            'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                        ],
                        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    ]);
                    $sheet->getStyle("A5:A{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("I5:K{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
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

                $sheet->getRowDimension($totalRow)->setRowHeight(24);
                $sheet->getStyle("A{$totalRow}:M{$totalRow}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0F2942']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '94A3B8']],
                    ],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getStyle("I{$totalRow}:K{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                $sheet->freezePane('A5');
            },
        ];
    }
}
