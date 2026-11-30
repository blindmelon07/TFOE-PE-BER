<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Models\Meeting;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Saves a meeting's attendance in one go. The submitted marks replace the previous ones: members left out are unmarked
 * (for an event, removed from the attendee list).
 */
class MeetingAttendanceController extends Controller
{
    public function update(Request $request, Meeting $meeting, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('manage', $meeting);

        $validated = $request->validate([
            'marks' => ['present', 'array', 'max:5000'],
            'marks.*.member_id' => ['required', 'integer', 'distinct'],
            'marks.*.status' => ['required', Rule::enum(AttendanceStatus::class)],
            'marks.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        /** @var list<array{member_id: int, status: string, note?: string|null}> $marks */
        $marks = array_values($validated['marks'] ?? []);
        $memberIds = array_map(fn (array $mark): int => (int) $mark['member_id'], $marks);
        $alreadyMarked = $meeting->attendances()->pluck('member_id')->all();

        $allowed = $meeting->eligibleMembers()->whereNull('deleted_at')->whereIn('id', $memberIds)->pluck('id')->all();
        $invalid = array_diff($memberIds, $allowed, $alreadyMarked);

        if ($invalid !== []) {
            throw ValidationException::withMessages([
                'marks' => $meeting->isClubMeeting()
                    ? 'Only members of this club can be marked.'
                    : 'Only members of clubs in this event\'s area can be added.',
            ]);
        }

        /** @var User $user */
        $user = $request->user();

        DB::transaction(function () use ($meeting, $marks, $memberIds, $user): void {
            $meeting->attendances()->whereNotIn('member_id', $memberIds)->delete();

            foreach ($marks as $mark) {
                $meeting->attendances()->updateOrCreate(
                    ['member_id' => $mark['member_id']],
                    [
                        'status' => $mark['status'],
                        'note' => blank($mark['note'] ?? null) ? null : $mark['note'],
                        'recorded_by' => $user->id,
                    ],
                );
            }
        });

        $present = collect($marks)->where('status', AttendanceStatus::Present->value)->count();
        $audit->log('attendance_recorded', $meeting, "Attendance for {$meeting->title} ({$meeting->held_on->toDateString()}): {$present} present of ".count($marks).' marked');

        $this->toast('Attendance saved.');

        return back();
    }
}
