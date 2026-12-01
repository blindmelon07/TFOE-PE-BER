<?php

namespace App\Reports;

use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * A report whose Excel export is its own workbook layout instead of the generic table.
 */
interface HasCustomSpreadsheet
{
    public function toSpreadsheet(): Spreadsheet;
}
