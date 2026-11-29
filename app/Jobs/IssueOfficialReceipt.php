<?php

namespace App\Jobs;

use App\Enums\DocumentType;
use App\Mail\OfficialReceiptMail;
use App\Models\Payment;
use App\Services\Documents\DocumentGenerator;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/**
 * Generates the official receipt PDF for a settled payment and emails it to the member.
 */
class IssueOfficialReceipt implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [10, 60, 300];

    public function __construct(public int $paymentId) {}

    public function uniqueId(): string
    {
        return (string) $this->paymentId;
    }

    public function handle(DocumentGenerator $documents): void
    {
        $payment = Payment::query()->with(['member', 'receipt'])->find($this->paymentId);

        if ($payment === null || ! $payment->isPaid() || $payment->receipt !== null) {
            return;
        }

        $document = $documents->generate(DocumentType::OfficialReceipt, $payment->member, $payment, $payment->recorder()->first());

        if (filled($payment->member->email)) {
            Mail::to($payment->member->email)->queue(new OfficialReceiptMail($payment, $document));
        }
    }
}
