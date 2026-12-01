<?php

namespace App\Services\Documents;

use App\Enums\OfficerPosition;
use App\Models\Member;
use App\Models\MemberApplication;
use App\Models\OfficerTerm;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Renders the Eagles Membership Application Form (TFOE(PE) Form No. 1), filled from member records.
 */
class ApplicationFormPdf
{
    /**
     * @var array<int, Collection<int, OfficerTerm>>
     */
    private array $officersByClub = [];

    /**
     * @param  iterable<Member>  $members
     * @param  bool  $includeGovernmentIds  Whether GSIS/SSS, PhilHealth, HDMF, and TIN are printed.
     */
    public function make(iterable $members, bool $includeGovernmentIds): DomPdf
    {
        $settings = Setting::publicValues();

        return Pdf::loadView('pdf.application-form', [
            'forms' => $this->forms($members, $includeGovernmentIds),
            'year' => now()->year,
            'region' => $settings['org_name'] ?? '',
            'flag' => $this->fileDataUri(public_path('images/ph-flag.png')),
            'logo' => $this->fileDataUri(Setting::logoFilePath()),
        ])->setPaper('legal', 'portrait');
    }

    /**
     * What each member's form prints.
     *
     * @param  iterable<Member>  $members
     * @return list<array{member: Member, application: MemberApplication, governmentIds: array<string, string|null>, clubPosition: string, photo: string|null, signature: string|null, signatories: array<string, string|null>}>
     */
    public function forms(iterable $members, bool $includeGovernmentIds): array
    {
        $year = now()->year;
        $settings = Setting::publicValues();
        $forms = [];

        foreach ($members as $member) {
            $member->loadMissing(['chapter.district', 'sponsor', 'application']);
            $application = $member->application ?? new MemberApplication;
            $officers = $this->clubOfficers($member->chapter_id, $year);
            $officerName = fn (OfficerPosition $position): ?string => $officers->first(fn (OfficerTerm $term): bool => $term->position === $position)?->member?->full_name;
            $ownPositions = $officers->where('member_id', $member->id)->map(fn (OfficerTerm $term): string => $term->position->label())->unique()->implode('/');

            $forms[] = [
                'member' => $member,
                'application' => $application,
                'governmentIds' => $includeGovernmentIds
                    ? array_map(fn (string $field): ?string => $application->{$field}, array_combine(MemberApplication::GOVERNMENT_IDS, MemberApplication::GOVERNMENT_IDS))
                    : array_fill_keys(MemberApplication::GOVERNMENT_IDS, null),
                'clubPosition' => $ownPositions,
                'photo' => $this->dataUri($member->photo_path),
                'signature' => $this->dataUri($member->signature_path),
                'signatories' => [
                    'membership_chairman' => $officerName(OfficerPosition::MembershipCommitteeChairman),
                    'club_president' => $officerName(OfficerPosition::President),
                    'district_governor' => $member->chapter->district?->governor_name,
                    'regional_governor' => $settings['president_name'] ?? null,
                    'peil_director' => $settings['peil_director_name'] ?? null,
                    'national_president' => $settings['national_president_name'] ?? null,
                ],
            ];
        }

        return $forms;
    }

    /**
     * Club officer terms that overlap the year, with their members.
     *
     * @return Collection<int, OfficerTerm>
     */
    private function clubOfficers(int $chapterId, int $year): Collection
    {
        return $this->officersByClub[$chapterId] ??= OfficerTerm::query()
            ->with('member:id,first_name,middle_name,last_name,suffix')
            ->where('chapter_id', $chapterId)
            ->whereDate('term_start', '<=', "{$year}-12-31")
            ->where(fn ($query) => $query->whereNull('term_end')->orWhereDate('term_end', '>=', "{$year}-01-01"))
            ->get()
            ->sortBy(fn (OfficerTerm $term): int => $term->position->rank())
            ->values();
    }

    private function dataUri(?string $publicPath): ?string
    {
        if (blank($publicPath) || ! Storage::disk('public')->exists($publicPath)) {
            return null;
        }

        return $this->fileDataUri(Storage::disk('public')->path($publicPath));
    }

    private function fileDataUri(?string $path): ?string
    {
        if (blank($path) || ! is_file($path)) {
            return null;
        }

        return 'data:'.(mime_content_type($path) ?: 'image/png').';base64,'.base64_encode((string) file_get_contents($path));
    }
}
