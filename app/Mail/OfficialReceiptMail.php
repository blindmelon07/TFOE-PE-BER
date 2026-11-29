<?php

namespace App\Mail;

use App\Models\GeneratedDocument;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\Documents\DocumentGenerator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OfficialReceiptMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Payment $payment,
        public GeneratedDocument $document,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: Setting::get('org_short_name')." Official Receipt {$this->payment->or_number}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.official-receipt',
            with: [
                'memberName' => $this->payment->member->full_name,
                'orgName' => Setting::get('org_name'),
                'amount' => number_format($this->payment->amount / 100, 2),
                'portalUrl' => route('portal.payments.index'),
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromStorageDisk(DocumentGenerator::DISK, $this->document->file_path)
                ->as("{$this->document->document_no}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}
