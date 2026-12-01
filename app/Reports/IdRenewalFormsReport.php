<?php

namespace App\Reports;

use App\Exports\MembershipFormsSpreadsheet;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The club's I.D. Forms for I.D. renewal: members whose membership fees for the year are paid.
 */
class IdRenewalFormsReport extends MembershipFormsReport
{
    public function title(): string
    {
        return 'I.D. Renewal Forms';
    }

    public function description(): string
    {
        return "I.D. Forms of a club's members whose renewal for the year is paid.";
    }

    public function columns(): array
    {
        return [
            ['key' => 'no', 'label' => 'L/I', 'format' => 'number'],
            ['key' => 'old_new', 'label' => 'Old/New'],
            ['key' => 'national_id_no', 'label' => 'I.D. No.'],
            ['key' => 'name', 'label' => 'Full Name'],
            ['key' => 'position', 'label' => 'Club Position'],
            ['key' => 'mobile', 'label' => 'Contact Number'],
            ['key' => 'birthdate', 'label' => 'Date of Birth'],
        ];
    }

    public function summary(): array
    {
        if (! $this->isReady()) {
            return [];
        }

        $rows = $this->formRows();

        return [
            ['label' => 'Members renewing', 'value' => $rows->count(), 'format' => 'number'],
            ['label' => 'Without photo', 'value' => $rows->whereNull('photo')->count(), 'format' => 'number'],
            ['label' => 'Without signature', 'value' => $rows->whereNull('signature')->count(), 'format' => 'number'],
        ];
    }

    public function toPdf(array $context): DomPdf
    {
        return Pdf::loadView('pdf.id-renewal-forms', [
            'header' => $this->header(),
            'rows' => $this->formRows(),
            'flagPath' => public_path('images/ph-flag.png'),
            'logoPath' => Setting::logoFilePath(),
        ])->setPaper('legal', 'landscape');
    }

    public function toSpreadsheet(): Spreadsheet
    {
        return (new MembershipFormsSpreadsheet($this->header(), $this->formRows(), Setting::publicValues()))->build(idFormsOnly: true);
    }

    /**
     * Only members whose membership fees for the year are paid.
     */
    protected function includes(array $row): bool
    {
        return $row['remarks'] === 'Paid';
    }
}
