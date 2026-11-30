<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Reads a member import spreadsheet into rows keyed by snake_case heading ("Date Inducted" becomes "date_inducted").
 */
class MemberRowsImport implements ToArray, WithHeadingRow
{
    /**
     * @param  array<int, array<string, mixed>>  $array
     */
    public function array(array $array): void {}
}
