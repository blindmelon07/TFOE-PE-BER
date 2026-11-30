<?php

namespace App\Actions\Announcement;

use App\Enums\MemberStatus;
use App\Mail\AnnouncementMail;
use App\Models\Announcement;
use App\Models\Member;
use App\Services\AuditLogger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Queues an announcement's email to every active member in its audience who has an email address. Runs at most once
 * per announcement, even if called twice at the same time.
 */
class EmailAnnouncementAction
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @return int|null The number of emails queued, or null when the announcement is not due for email.
     */
    public function handle(Announcement $announcement): ?int
    {
        $claimed = DB::transaction(function () use ($announcement): bool {
            /** @var Announcement $locked */
            $locked = Announcement::query()->withoutGlobalScopes()->whereKey($announcement->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->isDueForEmail()) {
                return false;
            }

            $locked->update(['emailed_at' => now()]);

            return true;
        });

        if (! $claimed) {
            return null;
        }

        $announcement->refresh();
        $sent = 0;

        $announcement->audienceMembers()
            ->whereNull('deleted_at')
            ->where('status', MemberStatus::Active)
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->select(['id', 'first_name', 'middle_name', 'last_name', 'suffix', 'email'])
            ->chunkById(200, function (Collection $members) use ($announcement, &$sent): void {
                foreach ($members as $member) {
                    /** @var Member $member */
                    Mail::to($member->email)->queue(new AnnouncementMail($announcement, $member));
                    $sent++;
                }
            });

        $announcement->update(['email_count' => $sent]);
        $this->audit->log('announcement_emailed', $announcement, "Announcement \"{$announcement->title}\" emailed to {$sent} member(s)");

        return $sent;
    }
}
