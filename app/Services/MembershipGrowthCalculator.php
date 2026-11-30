<?php

namespace App\Services;

use App\Enums\MemberStatus;
use App\Enums\TransferStatus;
use App\Models\Member;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Works out each club's active membership at the start and end of a period and what changed it in between.
 *
 * A member's status on a date comes from their status history (archiving counts as leaving), and their club on a date
 * from their completed transfers, so members who moved count for the club they belonged to at the time. Members with
 * no status history are treated as having their current status since their induction (or record creation) date.
 *
 * @phpstan-type GrowthStats array{active_start: int, inducted: int, transferred_in: int, transferred_out: int, reinstated: int, lost: int, active_end: int}
 */
class MembershipGrowthCalculator
{
    /**
     * Statuses a member can leave Active for, and come back from, that count as lost and reinstated.
     */
    private const array LAPSED = ['inactive', 'suspended', 'alumni', 'expelled', 'deceased', 'archived'];

    /**
     * @return array<int, GrowthStats> Keyed by club (chapter) id; clubs with no activity are left out.
     */
    public function forPeriod(Carbon $from, Carbon $to): array
    {
        $from = $from->toDateString();
        $to = $to->toDateString();
        $dayBefore = Carbon::parse($from)->subDay()->toDateString();

        $statusEvents = DB::table('member_status_changes')
            ->orderBy('effective_on')
            ->orderBy('id')
            ->get(['member_id', 'to_status', 'effective_on'])
            ->groupBy('member_id');

        $transfers = DB::table('member_transfers')
            ->where('status', TransferStatus::Completed->value)
            ->whereNotNull('decided_at')
            ->orderBy('decided_at')
            ->orderBy('id')
            ->get(['member_id', 'from_chapter_id', 'to_chapter_id', 'decided_at'])
            ->groupBy('member_id');

        $stats = [];
        $add = function (?int $chapterId, string $key) use (&$stats): void {
            if ($chapterId === null) {
                return;
            }

            $stats[$chapterId] ??= ['active_start' => 0, 'inducted' => 0, 'transferred_in' => 0, 'transferred_out' => 0, 'reinstated' => 0, 'lost' => 0, 'active_end' => 0];
            $stats[$chapterId][$key]++;
        };

        Member::query()
            ->withoutGlobalScope(Member::JURISDICTION_SCOPE)
            ->withTrashed()
            ->select(['id', 'chapter_id', 'status', 'initiated_at', 'created_at', 'deleted_at'])
            ->chunkById(500, function ($members) use ($statusEvents, $transfers, $from, $to, $dayBefore, $add): void {
                foreach ($members as $member) {
                    /** @var Member $member */
                    $events = $this->statusTimeline($member, $statusEvents->get($member->id));
                    $moves = $transfers->get($member->id, collect())
                        ->map(fn (object $transfer): array => [
                            'date' => Carbon::parse($transfer->decided_at)->timezone(config('app.timezone'))->toDateString(),
                            'from' => (int) $transfer->from_chapter_id,
                            'to' => (int) $transfer->to_chapter_id,
                        ])
                        ->all();
                    $clubOn = fn (string $date): int => $this->clubOn($member, $moves, $date);

                    if ($this->statusOn($events, $dayBefore) === MemberStatus::Active->value) {
                        $add($clubOn($dayBefore), 'active_start');
                    }

                    if ($this->statusOn($events, $to) === MemberStatus::Active->value) {
                        $add($clubOn($to), 'active_end');
                    }

                    $inducted = $member->initiated_at?->toDateString();

                    if ($inducted !== null && $inducted >= $from && $inducted <= $to) {
                        $add($clubOn($inducted), 'inducted');
                    }

                    foreach ($moves as $move) {
                        if ($move['date'] >= $from && $move['date'] <= $to) {
                            $add($move['from'], 'transferred_out');
                            $add($move['to'], 'transferred_in');
                        }
                    }

                    $previous = null;

                    foreach ($events as $event) {
                        if ($event['date'] >= $from && $event['date'] <= $to && $previous !== null) {
                            if ($event['status'] === MemberStatus::Active->value && in_array($previous, self::LAPSED, true)) {
                                $add($clubOn($event['date']), 'reinstated');
                            } elseif ($previous === MemberStatus::Active->value && in_array($event['status'], self::LAPSED, true)) {
                                $add($clubOn($event['date']), 'lost');
                            }
                        }

                        $previous = $event['status'];
                    }
                }
            });

        return $stats;
    }

    /**
     * The member's statuses over time, oldest first, ending with "archived" if the record was archived.
     *
     * @param  Collection<int, object>|null  $history
     * @return list<array{date: string, status: string}>
     */
    private function statusTimeline(Member $member, $history): array
    {
        $events = $history === null || $history->isEmpty()
            ? [[
                'date' => ($member->initiated_at ?? $member->created_at ?? now())->toDateString(),
                'status' => $member->status->value,
            ]]
            : $history->map(fn (object $change): array => [
                'date' => substr((string) $change->effective_on, 0, 10),
                'status' => (string) $change->to_status,
            ])->values()->all();

        if ($member->deleted_at !== null) {
            $events[] = ['date' => $member->deleted_at->timezone(config('app.timezone'))->toDateString(), 'status' => 'archived'];
        }

        usort($events, fn (array $a, array $b): int => $a['date'] <=> $b['date']);

        return $events;
    }

    /**
     * @param  list<array{date: string, status: string}>  $events
     */
    private function statusOn(array $events, string $date): ?string
    {
        $status = null;

        foreach ($events as $event) {
            if ($event['date'] > $date) {
                break;
            }

            $status = $event['status'];
        }

        return $status;
    }

    /**
     * The club the member belonged to at the end of the given day: the origin of their first transfer after that day,
     * or their current club if they have not transferred since.
     *
     * @param  list<array{date: string, from: int, to: int}>  $moves
     */
    private function clubOn(Member $member, array $moves, string $date): int
    {
        foreach ($moves as $move) {
            if ($move['date'] > $date) {
                return $move['from'];
            }
        }

        return $member->chapter_id;
    }
}
