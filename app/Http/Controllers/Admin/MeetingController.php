<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttendanceStatus;
use App\Enums\JurisdictionLevel;
use App\Enums\MeetingType;
use App\Enums\MemberStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\MeetingRequest;
use App\Models\Chapter;
use App\Models\District;
use App\Models\Meeting;
use App\Models\MeetingAttendance;
use App\Models\Member;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MeetingController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Meeting::class);

        /** @var User $user */
        $user = $request->user();
        $filters = $request->only(['level', 'chapter_id', 'district_id', 'type', 'from', 'to']);

        $meetings = Meeting::query()
            ->with(['chapter:id,name', 'district:id,name'])
            ->withCount([
                'attendances as present_count' => fn ($query) => $query->where('status', AttendanceStatus::Present),
                'attendances as marked_count',
            ])
            ->when($filters['level'] ?? null, fn ($query, $level) => $query->where('level', $level))
            ->when($filters['chapter_id'] ?? null, fn ($query, $id) => $query->where('chapter_id', $id))
            ->when($filters['district_id'] ?? null, fn ($query, $id) => $query->where(fn ($query) => $query
                ->where('district_id', $id)
                ->orWhereIn('chapter_id', fn ($chapters) => $chapters->select('id')->from('chapters')->where('district_id', $id))))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->whereDate('held_on', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->whereDate('held_on', '<=', $to))
            ->orderByDesc('held_on')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Meeting $meeting): array => [
                ...$meeting->toArray(),
                'host' => $meeting->hostName(),
            ]);

        return Inertia::render('meetings/index', [
            'meetings' => $meetings,
            'filters' => $filters,
            'types' => MeetingType::options(),
            'levels' => JurisdictionLevel::options(),
            'chapters' => Chapter::query()->orderBy('name')->get(['id', 'name']),
            'districts' => District::query()->orderBy('name')->get(['id', 'name']),
            'host' => $this->defaultHost($user),
            'choosesHost' => $user->isAdmin(),
            'canCreate' => $user->isAdmin() || $this->defaultHost($user) !== null,
        ]);
    }

    public function store(MeetingRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $meeting = Meeting::query()->create([
            ...$request->safe()->except(['level', 'chapter_id', 'district_id']),
            ...$request->host(),
            'created_by' => $user->id,
        ]);

        $this->toast('Meeting created. Take attendance below.');

        return to_route('meetings.show', $meeting);
    }

    public function show(Request $request, Meeting $meeting): Response
    {
        $this->authorize('view', $meeting);

        $meeting->load(['chapter:id,name', 'district:id,name', 'creator:id,name']);
        $attendances = $meeting->attendances()->get()->keyBy('member_id');

        $memberColumns = ['id', 'member_no', 'first_name', 'middle_name', 'last_name', 'suffix', 'photo_path', 'chapter_id', 'status', 'deleted_at'];

        // A club meeting's roll is every active member of the club plus anyone already marked; an event lists its attendees.
        $roll = Member::query()
            ->withoutGlobalScope(Member::JURISDICTION_SCOPE)
            ->withTrashed()
            ->with(['chapter' => fn ($query) => $query->withoutGlobalScope(Chapter::JURISDICTION_SCOPE)->select('id', 'name')])
            ->where(fn ($query) => $query
                ->whereIn('id', $attendances->keys())
                ->when($meeting->isClubMeeting(), fn ($query) => $query->orWhere(fn ($query) => $query
                    ->where('chapter_id', $meeting->chapter_id)
                    ->where('status', MemberStatus::Active)
                    ->whereNull('deleted_at'))))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get($memberColumns)
            ->map(function (Member $member) use ($attendances): array {
                /** @var MeetingAttendance|null $attendance */
                $attendance = $attendances->get($member->id);

                return [
                    'member' => $member->only(['id', 'member_no', 'first_name', 'last_name', 'full_name', 'photo_url']),
                    'chapter' => $member->chapter?->name,
                    'status' => $attendance?->status->value,
                    'note' => $attendance?->note,
                ];
            });

        return Inertia::render('meetings/show', [
            'meeting' => [...$meeting->toArray(), 'host' => $meeting->hostName()],
            'roll' => $roll,
            'canManage' => $request->user()?->can('manage', $meeting) ?? false,
            'types' => MeetingType::options(),
            'attendanceStatuses' => AttendanceStatus::options(),
        ]);
    }

    public function update(MeetingRequest $request, Meeting $meeting): RedirectResponse
    {
        $meeting->update($request->safe()->except(['level', 'chapter_id', 'district_id']));

        $this->toast('Meeting updated.');

        return back();
    }

    public function destroy(Meeting $meeting): RedirectResponse
    {
        $this->authorize('manage', $meeting);

        $meeting->delete();

        $this->toast('Meeting deleted.');

        return to_route('meetings.index');
    }

    /**
     * Where the signed-in user's new meetings are hosted, or null when an admin chooses (or the user cannot create).
     *
     * @return array{level: string, label: string}|null
     */
    private function defaultHost(User $user): ?array
    {
        if ($user->isAdmin() || ! $user->can('meetings.manage') || $user->level === null) {
            return null;
        }

        return [
            'level' => $user->level->value,
            'label' => match ($user->level) {
                JurisdictionLevel::Club => $user->chapter->name ?? 'Your club',
                JurisdictionLevel::District => $user->district->name ?? 'Your district',
                JurisdictionLevel::Region => 'Region',
            },
        ];
    }
}
