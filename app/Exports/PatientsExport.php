<?php

namespace App\Exports;

use App\Services\PaymentService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class PatientsExport implements FromArray, ShouldAutoSize, WithEvents, WithTitle
{
    public function __construct(
        protected Collection $patients,
        protected string $labName,
        protected string $exportDate,
        protected ?string $filterSummary = null,
    ) {}

    public function title(): string
    {
        return 'Patients Directory';
    }

    public function array(): array
    {
        $subtitle = 'Export Date: ' . $this->exportDate;
        if ($this->filterSummary) {
            $subtitle .= '  |  Filters: ' . $this->filterSummary;
        }

        $rows = [
            [$this->labName . ' — Patient Management Directory'],
            [$subtitle],
            [],
            [
                'S.No',
                'Patient ID',
                'Full Name',
                'Gender',
                'Age',
                'Mobile',
                'City',
                'Valid Visits',
                'Last Visit Date',
                'Registration Date',
            ],
        ];

        $tz = PaymentService::getTimezone();
        $sno = 1;

        foreach ($this->patients as $patient) {
            $lastVisit = $patient->last_visit_at
                ? \Carbon\Carbon::parse($patient->last_visit_at)->timezone($tz)->format('d M Y, h:i A')
                : 'No visits';

            $rows[] = [
                $sno++,
                $patient->patient_id,
                $patient->name,
                ucfirst((string) $patient->gender),
                $patient->age_display,
                $patient->mobile ?: '—',
                $patient->city ?: '—',
                (int) ($patient->valid_visits_count ?? 0),
                $lastVisit,
                $patient->created_at ? $patient->created_at->copy()->timezone($tz)->format('d M Y, h:i A') : '—',
            ];
        }

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $dataCount = $this->patients->count();
                $lastDataRow = 4 + $dataCount;

                $sheet->mergeCells('A1:J1');
                $sheet->getRowDimension(1)->setRowHeight(28);
                $sheet->getStyle('A1:J1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '0F2942']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EFF6FF']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);

                $sheet->mergeCells('A2:J2');
                $sheet->getRowDimension(2)->setRowHeight(20);
                $sheet->getStyle('A2:J2')->applyFromArray([
                    'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '475569']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);

                $sheet->getRowDimension(4)->setRowHeight(24);
                $sheet->getStyle('A4:J4')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0066CC']],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0052A3']],
                    ],
                ]);
                $sheet->getStyle('A4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('H4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                if ($dataCount > 0) {
                    $sheet->getStyle("A5:J{$lastDataRow}")->applyFromArray([
                        'borders' => [
                            'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                        ],
                        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    ]);
                    $sheet->getStyle("A5:A{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("H5:H{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    for ($row = 5; $row <= $lastDataRow; $row++) {
                        $sheet->getRowDimension($row)->setRowHeight(20);
                        if ($row % 2 === 0) {
                            $sheet->getStyle("A{$row}:J{$row}")->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setRGB('F8FAFC');
                        }
                    }
                }

                $sheet->freezePane('A5');
            },
        ];
    }
}
