<?php

namespace App\Mail;

use App\Enums\RegistrationStatus;
use App\Models\MemberRegistration;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegistrationDecidedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public MemberRegistration $registration) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: Setting::get('org_short_name').': '.($this->isApproved()
                ? 'Your member portal account is ready'
                : 'About your member portal registration'),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.registration-decided',
            with: [
                'orgName' => Setting::get('org_name'),
                'approved' => $this->isApproved(),
                'clubName' => $this->registration->chapter->name,
                'url' => $this->isApproved() ? route('login') : route('register'),
            ],
        );
    }

    private function isApproved(): bool
    {
        return $this->registration->status === RegistrationStatus::Approved;
    }
}
