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

class ReferralPartnersExport implements FromArray, ShouldAutoSize, WithColumnFormatting, WithEvents, WithTitle
{
    public function __construct(
        protected Collection $partners,
        protected array $kpis,
        protected string $labName,
        protected string $exportDate,
        protected string $currencySymbol = '₹',
        protected ?string $filterSummary = null,
    ) {}

    public function title(): string
    {
        return 'Referral Partners';
    }

    public function array(): array
    {
        $subtitle = 'Export Date: ' . $this->exportDate;
        if ($this->filterSummary) {
            $subtitle .= '  |  Filters: ' . $this->filterSummary;
        }

        $kpiSummary = sprintf(
            'Referring Partners: %d  |  Patients Referred: %d  |  Total Test Amount: %s%s  |  Accrued: %s%s  |  Settled: %s%s  |  Outstanding: %s%s',
            $this->kpis['referringPartners'],
            $this->kpis['patientsReferred'],
            $this->currencySymbol,
            number_format($this->kpis['totalTestAmount'], 2),
            $this->currencySymbol,
            number_format($this->kpis['commissionAccrued'], 2),
            $this->currencySymbol,
            number_format($this->kpis['settledPayouts'], 2),
            $this->currencySymbol,
            number_format($this->kpis['outstandingCommission'], 2)
        );

        $rows = [
            [$this->labName . ' — Referral Partners Directory'],
            [$subtitle],
            [$kpiSummary],
            [],
            [
                'S.No',
                'Partner ID',
                'Partner Name',
                'Partner Type',
                'Patients Referred',
                'Total Test Amount (' . $this->currencySymbol . ')',
                'Commission Rate',
                'Commission Accrued (' . $this->currencySymbol . ')',
                'Settled Payouts (' . $this->currencySymbol . ')',
                'Outstanding Due (' . $this->currencySymbol . ')',
                'Status',
            ],
        ];

        $sno = 1;
        foreach ($this->partners as $partner) {
            $m = $partner->period_metrics ?? [];
            $hasCommission = $partner->has_commission_configured;
            $rateDisplay = $partner->commission_rate_display;

            $rows[] = [
                $sno++,
                $partner->partner_id,
                $partner->name,
                $partner->type?->name ?? '—',
                (int) ($m['patients_referred'] ?? 0),
                round((float) ($m['total_test_amount'] ?? 0), 2),
                ($hasCommission && $rateDisplay) ? $rateDisplay : 'Not Configured',
                $hasCommission ? round((float) ($m['commission_accrued'] ?? 0), 2) : 'Not Configured',
                $hasCommission ? round((float) ($m['settled_payouts'] ?? 0), 2) : 'Not Configured',
                $hasCommission ? round((float) ($m['outstanding_due'] ?? 0), 2) : 'Not Configured',
                $partner->is_active ? 'Active' : 'Inactive',
            ];
        }

        return $rows;
    }

    public function columnFormats(): array
    {
        $escapedCurrency = str_replace('"', '\"', $this->currencySymbol);
        $fmt = '"' . $escapedCurrency . ' "#,##0.00';

        return [
            'F' => $fmt,
            'H' => $fmt,
            'I' => $fmt,
            'J' => $fmt,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $dataCount = $this->partners->count();
                $lastDataRow = 5 + $dataCount;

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
                $sheet->getStyle('E5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('F5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle('H5:J5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                if ($dataCount > 0) {
                    $sheet->getStyle("A6:K{$lastDataRow}")->applyFromArray([
                        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
                        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    ]);
                    $sheet->getStyle("A6:A{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("E6:E{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("F6:F{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle("H6:J{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                    for ($row = 6; $row <= $lastDataRow; $row++) {
                        $sheet->getRowDimension($row)->setRowHeight(20);
                        if ($row % 2 === 0) {
                            $sheet->getStyle("A{$row}:K{$row}")->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setRGB('F8FAFC');
                        }
                    }
                }

                $sheet->freezePane('A6');
            },
        ];
    }
}
