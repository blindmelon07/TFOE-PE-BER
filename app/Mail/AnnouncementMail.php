<?php

namespace App\Mail;

use App\Models\Announcement;
use App\Models\Member;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AnnouncementMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Announcement $announcement,
        public Member $member,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: Setting::get('org_short_name').': '.$this->announcement->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.announcement',
            with: [
                'orgName' => Setting::get('org_name'),
                'host' => $this->announcement->hostName(),
                'portalUrl' => route('portal.announcements.index'),
            ],
        );
    }
}
