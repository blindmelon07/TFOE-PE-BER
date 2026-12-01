<?php

namespace App\Reports;

use App\Enums\BillingStatus;
use App\Enums\FeeFrequency;
use App\Enums\MemberStatus;
use App\Enums\OfficerPosition;
use App\Exports\MembershipFormsSpreadsheet;
use App\Models\Billing;
use App\Models\Chapter;
use App\Models\Member;
use App\Models\OfficerTerm;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Enumerable;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The club's yearly Members List and I.D. Forms, in the layout submitted to the district and region.
 *
 * @phpstan-type FormRow array{
 *     no: int,
 *     old_new: string,
 *     national_id_no: string|null,
 *     name: string,
 *     position: string,
 *     other_positions: string|null,
 *     status: string,
 *     remarks: string,
 *     address: string|null,
 *     mobile: string|null,
 *     emergency_contact: string|null,
 *     birthdate: string|null,
 *     photo: string|null,
 *     signature: string|null,
 * }
 */
class MembershipFormsReport extends Report implements HasCustomPdf, HasCustomSpreadsheet
{
    /**
     * Statuses left off the club's list.
     *
     * @var list<MemberStatus>
     */
    public const array EXCLUDED_STATUSES = [MemberStatus::Applicant, MemberStatus::Alumni, MemberStatus::Expelled, MemberStatus::Deceased];

    /**
     * @var Collection<int, FormRow>|null
     */
    private ?Collection $formRows = null;

    public function title(): string
    {
        return 'Club Membership Forms';
    }

    public function description(): string
    {
        return "A club's Members List and I.D. Forms for the year, ready to sign and submit.";
    }

    public function columns(): array
    {
        return [
            ['key' => 'no', 'label' => 'L/I', 'format' => 'number'],
            ['key' => 'old_new', 'label' => 'Old/New'],
            ['key' => 'national_id_no', 'label' => 'I.D. No.'],
            ['key' => 'name', 'label' => 'Full Name'],
            ['key' => 'position', 'label' => 'Position'],
            ['key' => 'status', 'label' => 'Status'],
            ['key' => 'remarks', 'label' => 'Remarks'],
        ];
    }

    public function filterFields(): array
    {
        $years = range(now()->year + 1, now()->year - 5);

        return [
            ['name' => 'chapter_id', 'label' => 'Club', 'type' => 'select', 'options' => ReportOptions::chapters(), 'required' => true],
            ['name' => 'year', 'label' => 'Year', 'type' => 'select', 'options' => array_map(fn (int $year): array => ['value' => (string) $year, 'label' => (string) $year], $years)],
        ];
    }

    /**
     * The year always has a value, so the filter shows it.
     */
    public function filters(): array
    {
        return [...parent::filters(), 'year' => (string) $this->year()];
    }

    public function summary(): array
    {
        if (! $this->isReady()) {
            return [];
        }

        $rows = $this->formRows();

        return [
            ['label' => 'Members', 'value' => $rows->count(), 'format' => 'number'],
            ['label' => 'New this year', 'value' => $rows->where('old_new', 'New')->count(), 'format' => 'number'],
            ['label' => 'Paid', 'value' => $rows->where('remarks', 'Paid')->count(), 'format' => 'number'],
            ['label' => 'Unpaid', 'value' => $rows->where('remarks', 'Unpaid')->count(), 'format' => 'number'],
        ];
    }

    /**
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginate(int $perPage = 25): LengthAwarePaginator
    {
        if (! $this->isReady()) {
            return new Paginator([], 0, $perPage);
        }

        $rows = $this->formRows();
        $page = Paginator::resolveCurrentPage();

        return (new Paginator($rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page, [
            'path' => Paginator::resolveCurrentPath(),
        ]))->withQueryString();
    }

    /**
     * @return Enumerable<int, array<string, mixed>>
     */
    public function rows(): Enumerable
    {
        return $this->isReady() ? $this->formRows() : new Collection;
    }

    public function toPdf(array $context): DomPdf
    {
        return Pdf::loadView('pdf.membership-forms', [
            'header' => $this->header(),
            'rows' => $this->formRows(),
            'settings' => $context['settings'],
            'flagPath' => public_path('images/ph-flag.png'),
            'logoPath' => Setting::logoFilePath(),
        ])->setPaper('legal', 'portrait');
    }

    public function toSpreadsheet(): Spreadsheet
    {
        return (new MembershipFormsSpreadsheet($this->header(), $this->formRows(), Setting::publicValues()))->build();
    }

    /**
     * Club, district, region, year, and the club officers who sign the forms.
     *
     * @return array{club: string, district: string, district_governor: string|null, region: string, year: int, secretary: string|null, treasurer: string|null, president: string|null}
     */
    public function header(): array
    {
        $club = $this->club();
        $signatory = fn (OfficerPosition $position): ?string => $this->officerTerms()
            ->first(fn (OfficerTerm $term): bool => $term->position === $position)
            ?->member?->full_name;

        return [
            'club' => $club->name,
            'district' => $club->district->name ?? '',
            'district_governor' => filled($club->district?->governor_name) ? "Eagle {$club->district->governor_name}" : null,
            'region' => (string) Setting::get('org_name'),
            'year' => $this->year(),
            'secretary' => ($name = $signatory(OfficerPosition::Secretary)) ? "Eagle {$name}" : null,
            'treasurer' => ($name = $signatory(OfficerPosition::Treasurer)) ? "Eagle {$name}" : null,
            'president' => ($name = $signatory(OfficerPosition::President)) ? "Eagle {$name}" : null,
        ];
    }

    /**
     * @return Builder<Member>
     */
    protected function query(): Builder
    {
        $year = $this->year();

        return Member::query()
            ->where('chapter_id', $this->filter('chapter_id'))
            ->whereNotIn('status', self::EXCLUDED_STATUSES)
            ->where(fn (Builder $query) => $query->whereNull('initiated_at')->orWhereYear('initiated_at', '<=', $year))
            ->with(['application:id,member_id,emergency_contact_name,emergency_contact_number', 'billings' => fn (HasMany $query) => $query
                ->select(['id', 'member_id', 'fee_type_id', 'status'])
                ->whereHas('feeType', fn (Builder $query) => $query->whereIn('frequency', [FeeFrequency::Annual, FeeFrequency::OneTime]))
                ->where(fn (Builder $query) => $query->where('period_label', 'like', "{$year}%")->orWhereYear('due_date', $year))])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->orderBy('id');
    }

    /**
     * @param  Member  $row
     * @return FormRow
     */
    protected function mapRow(Model $row): array
    {
        $year = $this->year();
        $positions = $this->officerTerms()->where('member_id', $row->id)->pluck('position')->unique()->values();

        return [
            'no' => 0,
            'old_new' => $row->initiated_at?->year === $year ? 'New' : 'Old',
            'national_id_no' => $row->national_id_no,
            'name' => "Eagle {$row->full_name}",
            'position' => $positions->isEmpty() ? 'Member' : $positions->map(fn (OfficerPosition $position): string => $position->label())->implode('/'),
            'other_positions' => $row->other_positions,
            'status' => $row->status->label(),
            'remarks' => $this->remarks($row),
            'address' => $row->address,
            'mobile' => $row->mobile,
            'emergency_contact' => trim(implode(' ', array_filter([$row->application?->emergency_contact_name, $row->application?->emergency_contact_number]))) ?: null,
            'birthdate' => $row->birthdate?->format('m/d/y'),
            'photo' => $this->publicFile($row->photo_path),
            'signature' => $this->publicFile($row->signature_path),
            'rank' => $positions->isEmpty() ? PHP_INT_MAX : $positions->min(fn (OfficerPosition $position): int => $position->rank()),
        ];
    }

    /**
     * Officers first, in position order, then members alphabetically; numbered from 1.
     *
     * @return Collection<int, FormRow>
     */
    protected function formRows(): Collection
    {
        return $this->formRows ??= $this->query()->get()
            ->map(fn (Member $member): array => $this->mapRow($member))
            ->filter(fn (array $row): bool => $this->includes($row))
            ->sortBy(fn (array $row): int => $row['rank'])
            ->values()
            ->map(function (array $row, int $index): array {
                unset($row['rank']);

                return ['no' => $index + 1] + $row;
            });
    }

    /**
     * Whether a member's row belongs on the forms.
     *
     * @param  array<string, mixed>  $row
     */
    protected function includes(array $row): bool
    {
        return true;
    }

    /**
     * Paid when the year's membership billings are settled, Unpaid while any has a balance.
     */
    private function remarks(Member $member): string
    {
        $statuses = $member->billings->map(fn (Billing $billing): BillingStatus => $billing->status);

        return match (true) {
            $statuses->contains(fn (BillingStatus $status): bool => in_array($status, BillingStatus::outstanding(), true)) => 'Unpaid',
            $statuses->contains(BillingStatus::Paid) => 'Paid',
            $statuses->contains(BillingStatus::Waived) => 'Waived',
            default => '',
        };
    }

    /**
     * Club officer terms that overlap the year.
     *
     * @return Collection<int, OfficerTerm>
     */
    private function officerTerms(): Collection
    {
        return once(fn (): Collection => OfficerTerm::query()
            ->with('member:id,first_name,middle_name,last_name,suffix')
            ->where('chapter_id', $this->filter('chapter_id'))
            ->whereDate('term_start', '<=', "{$this->year()}-12-31")
            ->where(fn (Builder $query) => $query->whereNull('term_end')->orWhereDate('term_end', '>=', "{$this->year()}-01-01"))
            ->get()
            ->sortBy(fn (OfficerTerm $term): int => $term->position->rank())
            ->values());
    }

    private function club(): Chapter
    {
        return once(fn (): Chapter => Chapter::query()->with('district:id,name,governor_name')->findOrFail($this->filter('chapter_id')));
    }

    protected function year(): int
    {
        $year = (int) $this->filter('year');

        return $year >= 1900 && $year <= 2999 ? $year : now()->year;
    }

    /**
     * Absolute path of a file on the public disk, or null when it is missing.
     */
    private function publicFile(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        $disk = Storage::disk('public');

        return $disk->exists($path) ? $disk->path($path) : null;
    }
}
