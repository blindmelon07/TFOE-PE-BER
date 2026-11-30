<?php

namespace App\Console\Commands;

use App\Actions\Announcement\EmailAnnouncementAction;
use App\Models\Announcement;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('announcements:send-emails')]
#[Description('Email announcements that asked for email and have reached their publish time')]
class SendScheduledAnnouncementEmails extends Command
{
    public function handle(EmailAnnouncementAction $email): int
    {
        $total = 0;

        Announcement::query()
            ->where('send_email', true)
            ->whereNull('emailed_at')
            ->current()
            ->orderBy('publish_at')
            ->each(function (Announcement $announcement) use ($email, &$total): void {
                $total += $email->handle($announcement) ?? 0;
            });

        $this->components->info("Queued {$total} announcement email(s).");

        return self::SUCCESS;
    }
}
