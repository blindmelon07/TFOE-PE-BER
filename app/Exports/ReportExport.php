<?php

namespace App\Exports;

use App\Reports\Report;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * Excel/CSV export for any report. Money columns are written in pesos.
 */
class ReportExport implements FromCollection, ShouldAutoSize, WithHeadings, WithTitle
{
    public function __construct(private Report $report) {}

    public function collection(): Enumerable
    {
        $columns = $this->report->columns();

        return $this->report->rows()->map(function (array $row) use ($columns): array {
            $values = [];

            foreach ($columns as $column) {
                $value = $row[$column['key']] ?? null;
                $values[] = ($column['format'] ?? null) === 'money' && $value !== null ? round($value / 100, 2) : $value;
            }

            return $values;
        });
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return array_column($this->report->columns(), 'label');
    }

    public function title(): string
    {
        return mb_substr(preg_replace('/[^\pL\pN ]+/u', ' ', $this->report->title()) ?? 'Report', 0, 31);
    }
}
