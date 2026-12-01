<?php

namespace App\Reports;

use App\Models\Chapter;
use App\Models\Member;
use App\Services\Documents\ApplicationFormPdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Every member's Eagles Membership Application Form (TFOE(PE) Form No. 1) for one club, in a single PDF.
 */
class ApplicationFormsReport extends Report implements HasCustomPdf
{
    public function title(): string
    {
        return 'Membership Application Forms';
    }

    public function description(): string
    {
        return "Each member's filled TFOE(PE) Form No. 1 for a club, in one PDF.";
    }

    public function columns(): array
    {
        return [
            ['key' => 'member_no', 'label' => 'Member No.'],
            ['key' => 'name', 'label' => 'Name'],
            ['key' => 'status', 'label' => 'Status'],
            ['key' => 'details', 'label' => 'Application details'],
        ];
    }

    public function filterFields(): array
    {
        return [
            ['name' => 'chapter_id', 'label' => 'Club', 'type' => 'select', 'options' => ReportOptions::chapters(), 'required' => true],
        ];
    }

    public function exportFormats(): array
    {
        return ['pdf'];
    }

    public function summary(): array
    {
        if (! $this->isReady()) {
            return [];
        }

        return [
            ['label' => 'Members', 'value' => $this->query()->count(), 'format' => 'number'],
            ['label' => 'With application details', 'value' => $this->query()->has('application')->count(), 'format' => 'number'],
        ];
    }

    /**
     * Government ID numbers print only for officers who manage members.
     */
    public function toPdf(array $context): DomPdf
    {
        // A club outside the officer's jurisdiction is not found.
        Chapter::query()->findOrFail($this->filter('chapter_id'));

        return app(ApplicationFormPdf::class)->make(
            $this->query()->with(['chapter.district', 'sponsor', 'application'])->get(),
            $context['user']->can('members.manage'),
        );
    }

    /**
     * @return Builder<Member>
     */
    protected function query(): Builder
    {
        return Member::query()
            ->where('chapter_id', $this->filter('chapter_id'))
            ->whereNotIn('status', MembershipFormsReport::EXCLUDED_STATUSES)
            ->withExists('application')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->orderBy('id');
    }

    /**
     * @param  Member  $row
     */
    protected function mapRow(Model $row): array
    {
        return [
            'member_no' => $row->member_no,
            'name' => $row->full_name,
            'status' => $row->status->label(),
            'details' => $row->getAttribute('application_exists') ? 'Filled in' : 'Not yet',
        ];
    }
}
