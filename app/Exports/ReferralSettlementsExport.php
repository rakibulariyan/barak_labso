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

class ReferralSettlementsExport implements FromArray, ShouldAutoSize, WithColumnFormatting, WithEvents, WithTitle
{
    public function __construct(
        protected Collection $settlements,
        protected array $kpis,
        protected string $labName,
        protected string $exportDate,
        protected string $currencySymbol = '₹',
        protected ?string $filterSummary = null,
    ) {}

    public function title(): string
    {
        return 'Referral Settlements';
    }

    public function array(): array
    {
        $subtitle = 'Export Date: ' . $this->exportDate;
        if ($this->filterSummary) {
            $subtitle .= '  |  Filters: ' . $this->filterSummary;
        }

        $kpiSummary = sprintf(
            'Total Settled: %s%s  |  Outstanding Commission: %s%s  |  Transactions: %d  |  Partners With Dues: %d',
            $this->currencySymbol,
            number_format($this->kpis['totalSettled'], 2),
            $this->currencySymbol,
            number_format($this->kpis['outstandingCommission'], 2),
            $this->kpis['settlementTransactions'],
            $this->kpis['partnersWithDues']
        );

        $rows = [
            [$this->labName . ' — Referral Settlements Report'],
            [$subtitle],
            [$kpiSummary],
            [],
            [
                'S.No',
                'Settlement ID',
                'Date & Time',
                'Partner Name',
                'Partner ID',
                'Payout Amount (' . $this->currencySymbol . ')',
                'Payment Mode',
                'Transaction Reference',
                'Processed By',
                'Status',
            ],
        ];

        $tz = PaymentService::getTimezone();
        $sno = 1;

        foreach ($this->settlements as $s) {
            $rows[] = [
                $sno++,
                $s->settlement_number ?? ('SET-' . str_pad((string) $s->id, 6, '0', STR_PAD_LEFT)),
                $s->created_at->copy()->timezone($tz)->format('d M Y, h:i A'),
                $s->partner?->name ?? '—',
                $s->partner?->partner_id ?? '—',
                round((float) $s->amount, 2),
                ucwords(str_replace('_', ' ', (string) $s->payment_method)),
                $s->reference_number ?: '—',
                $s->creator?->name ?? 'System',
                ucfirst((string) $s->status),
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
                $lastCol = 'J';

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

                    $sheet->getStyle("F6:F{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle("A6:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("J6:J{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                $sheet->freezePane('A6');
            },
        ];
    }
}
