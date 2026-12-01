<?php

namespace App\Reports;

use Barryvdh\DomPDF\PDF;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * A report that prints as its own document instead of the generic table layout.
 * CSV exports still use the generic table.
 */
interface HasCustomExports
{
    /**
     * @param  array{settings: array<string, string|null>, generatedBy: string|null}  $context
     */
    public function toPdf(array $context): PDF;

    public function toSpreadsheet(): Spreadsheet;
}
