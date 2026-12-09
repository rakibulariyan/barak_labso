<?php

namespace App\Exports;

use App\Models\ReferralPartner;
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

class PartnerHistoryExport implements FromArray, ShouldAutoSize, WithColumnFormatting, WithEvents, WithTitle
{
    public function __construct(
        protected ReferralPartner $partner,
        protected Collection $orders,
        protected array $kpis,
        protected string $labName,
        protected string $exportDate,
        protected string $currencySymbol = '₹',
        protected ?string $filterSummary = null,
    ) {}

    public function title(): string
    {
        return 'Referral History';
    }

    public function array(): array
    {
        $rateDisplay = $this->partner->has_commission_configured && $this->partner->commission_rate_display
            ? $this->partner->commission_rate_display
            : 'Not Configured';

        $subtitle = sprintf(
            'Partner: %s (%s)  |  Type: %s  |  Configured Rate: %s  |  Export Date: %s',
            $this->partner->name,
            $this->partner->partner_id,
            $this->partner->type?->name ?? '—',
            $rateDisplay,
            $this->exportDate
        );
        if ($this->filterSummary) {
            $subtitle .= '  |  Filters: ' . $this->filterSummary;
        }

        $showFinancial = $this->kpis['showFinancial'];
        $kpiSummary = sprintf(
            'Patients Referred: %d  |  Total Test Amount: %s%s  |  Commission Accrued: %s  |  Settled Payouts: %s  |  Outstanding Due: %s',
            $this->kpis['patientsReferred'],
            $this->currencySymbol,
            number_format($this->kpis['totalTestAmount'], 2),
            $showFinancial ? $this->currencySymbol . number_format($this->kpis['commissionAccrued'], 2) : 'Not Configured',
            $showFinancial ? $this->currencySymbol . number_format($this->kpis['settledPayouts'], 2) : 'Not Configured',
            $showFinancial ? $this->currencySymbol . number_format($this->kpis['outstandingDue'], 2) : 'Not Configured'
        );

        $rows = [
            [$this->labName . ' — Referral Partner Activity Report'],
            [$subtitle],
            [$kpiSummary],
            [],
            [
                'S.No',
                'Date & Time',
                'Patient Name',
                'Patient ID',
                'Test Request ID',
                'Invoice Number',
                'Tests Performed',
                'Test Amount (' . $this->currencySymbol . ')',
                'Comm. Rate',
                'Comm. Accrued (' . $this->currencySymbol . ')',
                'Settlement Status',
            ],
        ];

        $tz = PaymentService::getTimezone();
        $sno = 1;

        foreach ($this->orders as $order) {
            $refRecord = $order->referrals->first();
            $netAmount = (float) $order->net_amount;
            $commAmount = $refRecord ? (float) $refRecord->commission_amount : 0.0;
            $hasRef = $refRecord !== null;

            $rateText = '—';
            if ($hasRef && $commAmount > 0 && $netAmount > 0) {
                $rateText = round(($commAmount / $netAmount) * 100, 1) . '%';
            } elseif ($this->partner->has_commission_configured && $this->partner->commission_rate_display) {
                $rateText = $this->partner->commission_rate_display;
            }

            $statusLabel = 'No Commission';
            if ($hasRef && ($commAmount > 0 || $this->partner->has_commission_configured)) {
                $statusLabel = match ($refRecord->settlement_status) {
                    'settled' => 'Settled',
                    'partially_settled' => 'Partially Settled',
                    'cancelled' => 'Cancelled',
                    default => 'Pending',
                };
            }

            $testsText = $order->orderTests
                ->map(fn ($ot) => $ot->test?->test_name)
                ->filter()
                ->implode(', ');

            $rows[] = [
                $sno++,
                $order->created_at->copy()->timezone($tz)->format('d M Y, h:i A'),
                $order->patient?->name ?? '—',
                $order->patient?->patient_id ?? '—',
                $order->order_number,
                $order->invoice?->invoice_number ?? '—',
                $testsText ?: '—',
                round($netAmount, 2),
                $rateText,
                $hasRef ? round($commAmount, 2) : 0.0,
                $statusLabel,
            ];
        }

        return $rows;
    }

    public function columnFormats(): array
    {
        return [
            'H' => '#,##0.00',
            'J' => '#,##0.00',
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

                    $sheet->getStyle("H6:H{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle("J6:J{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle("A6:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("I6:I{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("K6:K{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                $sheet->freezePane('A6');
            },
        ];
    }
}
