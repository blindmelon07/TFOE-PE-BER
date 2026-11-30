<?php

namespace App\Actions\Billing;

use App\Enums\ReminderKind;
use App\Mail\BillingReminderMail;
use App\Models\Billing;
use App\Models\BillingReminder;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Emails a member one reminder covering the given billings and records a reminder row for each billing, so later
 * runs know what was already sent. Leave the sender empty for automatic reminders.
 */
class SendDuesReminderAction
{
    /**
     * @param  Collection<int, Billing>  $billings  Outstanding billings of the member
     */
    public function handle(Member $member, Collection $billings, ?User $sender = null): void
    {
        [$overdue, $upcoming] = $billings
            ->sortBy(fn (Billing $billing): string => $billing->due_date?->toDateString() ?? '9999-12-31')
            ->partition(fn (Billing $billing): bool => $billing->isOverdue());

        DB::transaction(function () use ($member, $overdue, $upcoming, $sender): void {
            $now = now();
            $row = fn (Billing $billing, ReminderKind $kind): array => [
                'billing_id' => $billing->id,
                'kind' => $kind->value,
                'email' => $member->email,
                'sent_by' => $sender?->id,
                'created_at' => $now,
            ];

            BillingReminder::query()->insert([
                ...$overdue->map(fn (Billing $billing): array => $row($billing, ReminderKind::Overdue))->values()->all(),
                ...$upcoming->map(fn (Billing $billing): array => $row($billing, ReminderKind::Upcoming))->values()->all(),
            ]);

            Mail::to($member->email)->queue(
                (new BillingReminderMail($member, $overdue->values(), $upcoming->values()))->afterCommit(),
            );
        });
    }
}
