<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * Blank spreadsheet with the columns the member import understands.
 */
class MemberImportTemplate implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
{
    /**
     * Column headings, in template order.
     *
     * @var list<string>
     */
    public const array HEADINGS = [
        'Member No', 'First Name', 'Middle Name', 'Last Name', 'Suffix', 'Alias', 'Batch',
        'Birthdate', 'Gender', 'Civil Status', 'Address', 'Mobile', 'Email', 'Date Inducted', 'Status', 'Club Code',
    ];

    /**
     * @return array<int, array<int, string>>
     */
    public function array(): array
    {
        return [];
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return self::HEADINGS;
    }

    public function title(): string
    {
        return 'Members';
    }
}
