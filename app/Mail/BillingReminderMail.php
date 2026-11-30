<?php

namespace App\Mail;

use App\Models\Billing;
use App\Models\Member;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BillingReminderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param  Collection<int, Billing>  $overdue  Billings past their due date
     * @param  Collection<int, Billing>  $upcoming  Billings not yet overdue
     */
    public function __construct(
        public Member $member,
        public Collection $overdue,
        public Collection $upcoming,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: Setting::get('org_short_name').($this->overdue->isNotEmpty()
                ? ' reminder: you have overdue dues'
                : ' reminder: your dues are coming up'),
        );
    }

    public function content(): Content
    {
        $total = fn (Collection $billings): string => number_format($billings->sum(fn (Billing $billing): int => $billing->balance) / 100, 2);

        return new Content(
            markdown: 'mail.billing-reminder',
            with: [
                'orgName' => Setting::get('org_name'),
                'overdueTotal' => $total($this->overdue),
                'upcomingTotal' => $total($this->upcoming),
                'payUrl' => route('portal.billings.index'),
            ],
        );
    }
}
