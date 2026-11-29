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
     * @param  Collection<int, Billing>  $billings
     */
    public function __construct(
        public Member $member,
        public Collection $billings,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: Setting::get('org_short_name').' reminder: you have overdue dues',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.billing-reminder',
            with: [
                'orgName' => Setting::get('org_name'),
                'total' => number_format($this->billings->sum(fn (Billing $billing): int => $billing->balance) / 100, 2),
                'payUrl' => route('portal.billings.index'),
            ],
        );
    }
}
