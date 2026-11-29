<?php

namespace App\Console\Commands;

use App\Mail\BillingReminderMail;
use App\Models\Member;
use App\Services\AuditLogger;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

#[Signature('billings:send-reminders')]
#[Description('Email members who have overdue billings')]
class SendBillingReminders extends Command
{
    public function handle(AuditLogger $audit): int
    {
        $sent = 0;

        Member::query()
            ->whereNotNull('email')
            ->whereHas('billings', fn (Builder $query) => $query->overdue())
            ->with(['billings' => fn ($query) => $query->overdue()->orderBy('due_date')])
            ->chunkById(200, function (Collection $members) use (&$sent): void {
                foreach ($members as $member) {
                    /** @var Member $member */
                    Mail::to($member->email)->queue(new BillingReminderMail($member, $member->billings));
                    $sent++;
                }
            });

        $audit->log('billing_reminders_sent', null, "Overdue reminders queued for {$sent} member(s)");

        $this->components->info("Queued reminders for {$sent} member(s).");

        return self::SUCCESS;
    }
}
