<?php

namespace App\Exports;

use App\Models\Setting;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Builds the club's Members List and I.D. Forms as an editable workbook, one sheet each.
 */
class MembershipFormsSpreadsheet
{
    /**
     * Rows printed on the Members List even when the club has fewer members.
     */
    private const int MINIMUM_LIST_ROWS = 30;

    /**
     * @param  array{club: string, district: string, district_governor: string|null, region: string, year: int, secretary: string|null, treasurer: string|null, president: string|null}  $header
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  array<string, string|null>  $settings
     */
    public function __construct(
        private array $header,
        private Collection $rows,
        private array $settings,
    ) {}

    /**
     * Both forms, or only the I.D. Forms (for I.D. renewal).
     */
    public function build(bool $idFormsOnly = false): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);

        if ($idFormsOnly) {
            $this->idForms($spreadsheet->getActiveSheet());

            return $spreadsheet;
        }

        $this->membersList($spreadsheet->getActiveSheet());
        $this->idForms($spreadsheet->createSheet());

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    private function membersList(Worksheet $sheet): void
    {
        $sheet->setTitle('Members List');
        $this->columnWidths($sheet, ['A' => 6, 'B' => 10, 'C' => 12, 'D' => 38, 'E' => 38, 'F' => 11, 'G' => 11]);
        $row = $this->masthead($sheet, 'G', 'MEMBERS LIST as of '.$this->header['year']);

        $headerRow = $row + 1;
        $sheet->fromArray(['L/I', "Status\n(Old/New)", 'I.D. No.', 'FULL NAME', 'POSITION', 'STATUS', 'Remarks'], null, "A{$headerRow}");
        $this->headerStyle($sheet, "A{$headerRow}:G{$headerRow}");

        $row = $headerRow;

        foreach ($this->rows as $member) {
            $row++;
            $sheet->fromArray([$member['no'], $member['old_new'], null, $member['name'], $member['position'], $member['status'], $member['remarks']], null, "A{$row}");
            $sheet->setCellValueExplicit("C{$row}", (string) $member['national_id_no'], DataType::TYPE_STRING);
        }

        for ($number = $this->rows->count() + 1; $number <= self::MINIMUM_LIST_ROWS; $number++) {
            $row++;
            $sheet->setCellValue("A{$row}", $number);
        }

        $this->tableStyle($sheet, 'A'.($headerRow + 1).":G{$row}");
        $sheet->getStyle('A'.($headerRow + 1).":C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('F'.($headerRow + 1).":G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $row += 2;
        $this->signatureBlock($sheet, $row, [
            ['A', 'C', 'Prepared By:', $this->header['secretary'], 'Club Secretary E.Y. '.$this->header['year']],
            ['D', 'D', 'Checked By:', $this->header['treasurer'], 'Club Treasurer E.Y. '.$this->header['year']],
            ['E', 'G', 'Confirmed By:', $this->header['president'], 'Club President E.Y. '.$this->header['year']],
        ]);
        $sheet->setCellValue('A'.($row + 5), 'Contact No.: ______________________');

        $row += 7;
        $regionalGovernor = filled($this->settings['president_name'] ?? null) ? 'Eagle '.$this->settings['president_name'] : null;
        $this->signatureBlock($sheet, $row, [
            ['D', 'D', 'Confirmed By:', $this->header['district_governor'], 'District Governor'],
            ['E', 'G', 'Approved By:', $regionalGovernor, 'Regional Governor'],
        ]);

        $row += 6;
        $sheet->setCellValue("A{$row}", 'Note: Kindly attach proof of payment for National Dues.');
        $sheet->getStyle("A{$row}")->getFont()->setItalic(true);

        $this->pageSetup($sheet, PageSetup::ORIENTATION_PORTRAIT);
    }

    private function idForms(Worksheet $sheet): void
    {
        $sheet->setTitle('I.D. Forms');
        $this->columnWidths($sheet, [
            'A' => 6, 'B' => 9, 'C' => 11, 'D' => 30, 'E' => 24, 'F' => 22,
            'G' => 34, 'H' => 15, 'I' => 12, 'J' => 26, 'K' => 17, 'L' => 20,
        ]);
        $row = $this->masthead($sheet, 'L', 'I.D. FORMS');

        $headerRow = $row + 1;
        $sheet->fromArray([
            'L/I', "Status\n(Old/New)", 'I.D. No.', "FULL NAME\n(Eagle First, M.I. Surname)", 'Club Position',
            "Other Positions\n(Dist., Rgn., Nat'l)", 'Complete Address', 'Contact Number', 'Date of Birth',
            'Contact in Case of Emergency', "Member's Photo\n(Must be in Barong)", "Member's Signature",
        ], null, "A{$headerRow}");
        $this->headerStyle($sheet, "A{$headerRow}:L{$headerRow}");

        $row = $headerRow;

        foreach ($this->rows as $member) {
            $row++;
            $sheet->getRowDimension($row)->setRowHeight(82);
            $sheet->fromArray([
                $member['no'], $member['old_new'], null, $member['name'], $member['position'], $member['other_positions'],
                $member['address'], null, $member['birthdate'], $member['emergency_contact'],
            ], null, "A{$row}");
            $sheet->setCellValueExplicit("C{$row}", (string) $member['national_id_no'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("H{$row}", (string) $member['mobile'], DataType::TYPE_STRING);

            $this->picture($sheet, $member['photo'], "K{$row}", 100, 100, 'Photo');
            $this->picture($sheet, $member['signature'], "L{$row}", 130, 60, 'Signature');
        }

        if ($row > $headerRow) {
            $this->tableStyle($sheet, 'A'.($headerRow + 1).":L{$row}");
            $sheet->getStyle('A'.($headerRow + 1).":L{$row}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getStyle('A'.($headerRow + 1).":C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $this->pageSetup($sheet, PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd($headerRow, $headerRow);
    }

    /**
     * The national masthead, form title, and club/district/region lines. Returns the last row used.
     */
    private function masthead(Worksheet $sheet, string $lastColumn, string $title): int
    {
        $lines = [
            'THE FRATERNAL ORDER OF EAGLES',
            '(Philippine Eagles)',
            'First Philippine-born Fraternal Socio-civic Organization',
            '"Service Through Strong Brotherhood"',
            'Quezon City, Philippines',
        ];

        foreach ($lines as $index => $line) {
            $row = $index + 1;
            $sheet->mergeCells("A{$row}:{$lastColumn}{$row}");
            $sheet->setCellValue("A{$row}", $line);
        }

        $sheet->getStyle("A1:{$lastColumn}5")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A4')->getFont()->setItalic(true);

        $this->picture($sheet, public_path('images/ph-flag.png'), 'A1', 90, 64, 'Philippine flag');
        $this->picture($sheet, Setting::logoFilePath(), $lastColumn.'1', 70, 70, 'Logo');

        $sheet->mergeCells("A7:{$lastColumn}7");
        $sheet->setCellValue('A7', $title);
        $sheet->getStyle('A7')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A7')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        foreach (['CLUB' => $this->header['club'], 'DISTRICT' => $this->header['district'], 'REGION' => $this->header['region']] as $label => $value) {
            $row = match ($label) {
                'CLUB' => 9,
                'DISTRICT' => 10,
                default => 11,
            };
            $sheet->setCellValue("A{$row}", $label.':');
            $sheet->mergeCells("A{$row}:B{$row}");
            $sheet->mergeCells("C{$row}:{$lastColumn}{$row}");
            $sheet->setCellValue("C{$row}", $value);
            $sheet->getStyle("A{$row}")->getFont()->setBold(true);
            $sheet->getStyle("C{$row}:{$lastColumn}{$row}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);
        }

        return 12;
    }

    /**
     * Signature lines: [first column, last column, caption, name, role].
     *
     * @param  list<array{0: string, 1: string, 2: string, 3: string|null, 4: string}>  $blocks
     */
    private function signatureBlock(Worksheet $sheet, int $row, array $blocks): void
    {
        foreach ($blocks as [$from, $to, $caption, $name, $role]) {
            $sheet->setCellValue("{$from}{$row}", $caption);
            $sheet->getStyle("{$from}{$row}")->getFont()->setBold(true);

            $nameRow = $row + 3;
            $roleRow = $row + 4;
            $sheet->mergeCells("{$from}{$nameRow}:{$to}{$nameRow}");
            $sheet->mergeCells("{$from}{$roleRow}:{$to}{$roleRow}");
            $sheet->setCellValue("{$from}{$nameRow}", $name === null ? '' : mb_strtoupper($name));
            $sheet->setCellValue("{$from}{$roleRow}", $role);
            $sheet->getStyle("{$from}{$nameRow}:{$to}{$nameRow}")->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN);
            $sheet->getStyle("{$from}{$nameRow}")->getFont()->setBold(true);
            $sheet->getStyle("{$from}{$nameRow}:{$to}{$roleRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
    }

    /**
     * @param  array<string, float|int>  $widths
     */
    private function columnWidths(Worksheet $sheet, array $widths): void
    {
        foreach ($widths as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
    }

    private function headerStyle(Worksheet $sheet, string $range): void
    {
        $style = $sheet->getStyle($range);
        $style->getFont()->setBold(true)->setSize(9);
        $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E5E7EB');
        $style->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getRowDimension((int) preg_replace('/\D/', '', explode(':', $range)[0]))->setRowHeight(30);
    }

    private function tableStyle(Worksheet $sheet, string $range): void
    {
        $style = $sheet->getStyle($range);
        $style->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $style->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);
    }

    private function picture(Worksheet $sheet, ?string $path, string $cell, int $width, int $height, string $name): void
    {
        if (blank($path) || ! is_file($path)) {
            return;
        }

        $drawing = new Drawing;
        $drawing->setName($name);
        $drawing->setPath($path);
        $drawing->setResizeProportional(true);
        $drawing->setWidthAndHeight($width, $height);
        $drawing->setCoordinates($cell);
        $drawing->setOffsetX(4);
        $drawing->setOffsetY(4);
        $drawing->setWorksheet($sheet);
    }

    private function pageSetup(Worksheet $sheet, string $orientation): void
    {
        $sheet->getPageSetup()
            ->setPaperSize(PageSetup::PAPERSIZE_LEGAL)
            ->setOrientation($orientation)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
        $sheet->getPageMargins()->setTop(0.4)->setBottom(0.4)->setLeft(0.4)->setRight(0.4);
    }
}
