<?php

namespace App\Console\Commands;

use App\Actions\Billing\SendDuesReminderAction;
use App\Enums\MemberStatus;
use App\Enums\ReminderKind;
use App\Models\Member;
use App\Models\Setting;
use App\Services\AuditLogger;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

#[Signature('billings:send-reminders')]
#[Description('Email active members about dues coming up soon or still overdue, as set in Organization settings')]
class SendBillingReminders extends Command
{
    public function handle(SendDuesReminderAction $sendReminder, AuditLogger $audit): int
    {
        $daysBeforeDue = (int) Setting::get('reminder_days_before_due');
        $overdueInterval = (int) Setting::get('reminder_overdue_interval_days');

        if ($daysBeforeDue === 0 && $overdueInterval === 0) {
            $this->components->info('Dues reminders are turned off in Organization settings.');

            return self::SUCCESS;
        }

        $dueForReminder = fn (Builder|HasMany $billings) => $billings->outstanding()->where(fn (Builder $billings) => $billings
            ->when($daysBeforeDue > 0, fn (Builder $billings) => $billings->orWhere(fn (Builder $billings) => $billings
                ->whereBetween('due_date', [today()->toDateString(), today()->addDays($daysBeforeDue)->toDateString()])
                ->whereDoesntHave('reminders', fn (Builder $reminders) => $reminders->where('kind', ReminderKind::Upcoming))))
            ->when($overdueInterval > 0, fn (Builder $billings) => $billings->orWhere(fn (Builder $billings) => $billings
                ->where('due_date', '<', today()->toDateString())
                ->whereDoesntHave('reminders', fn (Builder $reminders) => $reminders
                    ->where('kind', ReminderKind::Overdue)
                    ->whereDate('created_at', '>', today()->subDays($overdueInterval)->toDateString())))));

        $sent = 0;

        Member::query()
            ->where('status', MemberStatus::Active)
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->whereHas('billings', $dueForReminder)
            ->with(['billings' => $dueForReminder])
            ->chunkById(200, function (Collection $members) use ($sendReminder, &$sent): void {
                foreach ($members as $member) {
                    /** @var Member $member */
                    $sendReminder->handle($member, $member->billings);
                    $sent++;
                }
            });

        $audit->log('billing_reminders_sent', null, "Dues reminders queued for {$sent} member(s)");

        $this->components->info("Queued reminders for {$sent} member(s).");

        return self::SUCCESS;
    }
}
