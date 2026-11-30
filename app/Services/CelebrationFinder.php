<?php

namespace App\Services;

use App\Enums\MemberStatus;
use App\Models\Member;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Lists members' birthdays and induction anniversaries falling within a date range, in the officer's jurisdiction.
 * Deceased, expelled, and archived members are left out. A February 29 birthday falls on February 28 in other years.
 */
class CelebrationFinder
{
    public const string BIRTHDAY = 'birthday';

    public const string ANNIVERSARY = 'anniversary';

    /**
     * @param  array{type?: string|null, chapter_id?: int|string|null, district_id?: int|string|null}  $filters
     * @return list<array{date: string, type: string, years: int, member: array{id: int, member_no: string, full_name: string, first_name: string, last_name: string, photo_url: string|null, mobile: string|null}, chapter: string|null}>
     */
    public function between(CarbonImmutable $from, CarbonImmutable $to, array $filters = []): array
    {
        $from = $from->startOfDay();
        $to = $to->startOfDay();
        $type = $filters['type'] ?? null;
        $celebrations = [];

        $this->members($filters)->each(function (Member $member) use ($from, $to, $type, &$celebrations): void {
            if ($type !== self::ANNIVERSARY && $member->birthdate !== null) {
                foreach ($this->occurrences(CarbonImmutable::instance($member->birthdate), $from, $to) as [$date, $years]) {
                    $celebrations[] = $this->entry($member, self::BIRTHDAY, $date, $years);
                }
            }

            if ($type !== self::BIRTHDAY && $member->initiated_at !== null) {
                foreach ($this->occurrences(CarbonImmutable::instance($member->initiated_at), $from, $to) as [$date, $years]) {
                    if ($years >= 1) {
                        $celebrations[] = $this->entry($member, self::ANNIVERSARY, $date, $years);
                    }
                }
            }
        });

        usort($celebrations, fn (array $a, array $b): int => [$a['date'], $a['type'], $a['member']['last_name']] <=> [$b['date'], $b['type'], $b['member']['last_name']]);

        return $celebrations;
    }

    /**
     * @param  array{type?: string|null, chapter_id?: int|string|null, district_id?: int|string|null}  $filters
     * @return Collection<int, Member>
     */
    private function members(array $filters): Collection
    {
        return Member::query()
            ->with('chapter:id,name')
            ->whereNotIn('status', [MemberStatus::Deceased, MemberStatus::Expelled])
            ->where(fn (Builder $query) => $query->whereNotNull('birthdate')->orWhereNotNull('initiated_at'))
            ->when($filters['chapter_id'] ?? null, fn (Builder $query, mixed $id) => $query->where('chapter_id', $id))
            ->when($filters['district_id'] ?? null, fn (Builder $query, mixed $id) => $query->whereRelation('chapter', 'district_id', $id))
            ->get(['id', 'member_no', 'first_name', 'middle_name', 'last_name', 'suffix', 'photo_path', 'mobile', 'chapter_id', 'birthdate', 'initiated_at']);
    }

    /**
     * Each yearly recurrence of the original date within the range, with how many years it marks.
     *
     * @return list<array{0: CarbonImmutable, 1: int}>
     */
    private function occurrences(CarbonImmutable $original, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $found = [];

        for ($year = $from->year; $year <= $to->year; $year++) {
            $day = min($original->day, CarbonImmutable::create($year, $original->month, 1)->daysInMonth);
            $date = CarbonImmutable::create($year, $original->month, $day);

            if ($date->betweenIncluded($from, $to) && $year > $original->year) {
                $found[] = [$date, $year - $original->year];
            }
        }

        return $found;
    }

    /**
     * @return array{date: string, type: string, years: int, member: array{id: int, member_no: string, full_name: string, first_name: string, last_name: string, photo_url: string|null, mobile: string|null}, chapter: string|null}
     */
    private function entry(Member $member, string $type, CarbonImmutable $date, int $years): array
    {
        return [
            'date' => $date->toDateString(),
            'type' => $type,
            'years' => $years,
            'member' => [
                'id' => $member->id,
                'member_no' => $member->member_no,
                'full_name' => $member->full_name,
                'first_name' => $member->first_name,
                'last_name' => $member->last_name,
                'photo_url' => $member->photo_url,
                'mobile' => $member->mobile,
            ],
            'chapter' => $member->chapter?->name,
        ];
    }
}
