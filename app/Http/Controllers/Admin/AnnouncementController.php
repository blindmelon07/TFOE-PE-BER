<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Announcement\EmailAnnouncementAction;
use App\Enums\JurisdictionLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\AnnouncementRequest;
use App\Models\Announcement;
use App\Models\Chapter;
use App\Models\District;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Announcement::class);

        /** @var User $user */
        $user = $request->user();
        $filters = $request->only(['level', 'state']);

        $announcements = Announcement::query()
            ->with(['chapter:id,name', 'district:id,name', 'creator:id,name'])
            ->withCount('reads')
            ->when($filters['level'] ?? null, fn ($query, $level) => $query->where('level', $level))
            ->when(($filters['state'] ?? null) === 'live', fn ($query) => $query->current())
            ->when(($filters['state'] ?? null) === 'scheduled', fn ($query) => $query->where('publish_at', '>', now()))
            ->when(($filters['state'] ?? null) === 'expired', fn ($query) => $query->whereNotNull('expires_at')->where('expires_at', '<=', now()))
            ->orderByDesc('publish_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Announcement $announcement): array => [
                ...$announcement->toArray(),
                'host' => $announcement->hostName(),
                'state' => $announcement->state(),
                'audience_with_portal' => $announcement->audienceMembers()->whereNull('deleted_at')->whereNotNull('user_id')->count(),
                'can_manage' => $user->can('manage', $announcement),
            ]);

        return Inertia::render('announcements/index', [
            'announcements' => $announcements,
            'filters' => $filters,
            'levels' => JurisdictionLevel::options(),
            'chapters' => Chapter::query()->orderBy('name')->get(['id', 'name']),
            'districts' => District::query()->orderBy('name')->get(['id', 'name']),
            'host' => $user->can('announcements.manage') ? $user->defaultHost() : null,
            'choosesHost' => $user->isAdmin(),
            'canCreate' => $user->isAdmin() || ($user->can('announcements.manage') && $user->defaultHost() !== null),
        ]);
    }

    public function store(AnnouncementRequest $request, EmailAnnouncementAction $email): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $announcement = Announcement::query()->create([
            ...$request->announcementData(),
            ...$request->host(),
            'created_by' => $user->id,
        ]);

        $sent = $email->handle($announcement);

        $this->toast(match (true) {
            ! $announcement->isPublished() => 'Announcement scheduled for '.$announcement->publish_at->timezone(config('app.timezone'))->format('M j, Y g:i A').'.',
            $sent !== null => "Announcement posted and emailed to {$sent} member(s).",
            default => 'Announcement posted.',
        });

        return back();
    }

    public function update(AnnouncementRequest $request, Announcement $announcement, EmailAnnouncementAction $email): RedirectResponse
    {
        $announcement->update($request->announcementData());

        $sent = $email->handle($announcement);

        $this->toast($sent !== null ? "Announcement updated and emailed to {$sent} member(s)." : 'Announcement updated.');

        return back();
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $this->authorize('manage', $announcement);

        $announcement->delete();

        $this->toast('Announcement deleted.');

        return back();
    }
}
