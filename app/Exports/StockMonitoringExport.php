<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

class StockMonitoringExport extends StringValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder
{
    public function __construct(private array $headings, private array $rows) {}

    public function array(): array
    {
        return [$this->headings, ...$this->rows];
    }
}
