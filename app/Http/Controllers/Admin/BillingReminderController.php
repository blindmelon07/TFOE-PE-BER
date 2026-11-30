<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Billing\SendDuesReminderAction;
use App\Enums\MemberStatus;
use App\Http\Controllers\Controller;
use App\Models\Billing;
use App\Models\Member;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Dues reminders sent by hand. Billings already reminded today are left out, so a double click or a
 * second officer cannot email the same member twice in one day.
 */
class BillingReminderController extends Controller
{
    /**
     * Remind one member of everything they owe.
     */
    public function member(Request $request, Member $member, SendDuesReminderAction $sendReminder, AuditLogger $audit): RedirectResponse
    {
        if (blank($member->email)) {
            $this->toast("{$member->full_name} has no email address on file.", 'error');

            return back();
        }

        $billings = $member->billings()->outstanding()->get();

        if ($billings->isEmpty()) {
            $this->toast("{$member->full_name} has no outstanding dues.", 'error');

            return back();
        }

        $billings = $member->billings()->where(fn (Builder $billings) => $this->notRemindedToday($billings->outstanding()))->get();

        if ($billings->isEmpty()) {
            $this->toast("{$member->full_name} was already reminded today.", 'error');

            return back();
        }

        $sendReminder->handle($member, $billings, $request->user());
        $audit->log('dues_reminder_sent', $member, "Dues reminder sent to {$member->full_name} for {$billings->count()} billing(s)");

        $this->toast("Reminder sent to {$member->email}.");

        return back();
    }

    /**
     * Remind every active member of the club (or, for admins, every club) who has overdue dues.
     */
    public function overdue(Request $request, SendDuesReminderAction $sendReminder, AuditLogger $audit): RedirectResponse
    {
        $request->validate(['chapter_id' => ['nullable', 'integer', 'exists:chapters,id']]);

        $overdue = fn (Builder|HasMany $billings) => $this->notRemindedToday($billings->overdue());

        $members = Member::query()
            ->where('status', MemberStatus::Active)
            ->when($request->integer('chapter_id'), fn (Builder $members, int $chapterId) => $members->where('chapter_id', $chapterId))
            ->whereHas('billings', $overdue);

        $withoutEmail = (clone $members)->where(fn (Builder $members) => $members->whereNull('email')->orWhere('email', ''))->count();
        $sent = 0;

        $members->whereNotNull('email')
            ->where('email', '!=', '')
            ->with(['billings' => $overdue])
            ->chunkById(200, function (Collection $members) use ($sendReminder, $request, &$sent): void {
                foreach ($members as $member) {
                    /** @var Member $member */
                    $sendReminder->handle($member, $member->billings, $request->user());
                    $sent++;
                }
            });

        $audit->log('billing_reminders_sent', null, "Overdue reminders sent by hand to {$sent} member(s)");

        $message = $sent === 0 ? 'No members to remind: nobody has overdue dues that were not already reminded today.' : "Reminders sent to {$sent} member(s).";

        if ($withoutEmail > 0) {
            $message .= " {$withoutEmail} member(s) with overdue dues have no email address.";
        }

        $this->toast($message, $sent === 0 ? 'error' : 'success');

        return back();
    }

    /**
     * @template TQuery of Builder<Billing>|HasMany<Billing, Member>
     *
     * @param  TQuery  $billings
     * @return TQuery
     */
    private function notRemindedToday(Builder|HasMany $billings): Builder|HasMany
    {
        return $billings->whereDoesntHave('reminders', fn (Builder $reminders) => $reminders->whereDate('created_at', today()->toDateString()));
    }
}
