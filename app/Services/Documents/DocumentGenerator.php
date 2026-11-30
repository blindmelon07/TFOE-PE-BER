<?php

namespace App\Services\Documents;

use App\Enums\DocumentType;
use App\Models\GeneratedDocument;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\SequenceGenerator;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Renders member documents to PDF, stores them privately, and records them for verification.
 */
class DocumentGenerator
{
    public const string DISK = 'local';

    public function __construct(
        private SequenceGenerator $sequences,
        private AuditLogger $audit,
        private QrCode $qrCode,
    ) {}

    /**
     * @throws ValidationException
     */
    public function generate(DocumentType $type, Member $member, ?Payment $payment = null, ?User $issuedBy = null): GeneratedDocument
    {
        $this->ensureEligible($type, $member, $payment);

        $member->loadMissing('chapter');

        $documentNo = $this->sequences->next("document.{$type->value}", $this->prefix($type).now()->format('Y').'-');
        $verificationCode = (string) Str::uuid();
        $validUntil = $this->validUntil($type);

        $settings = Setting::publicValues();

        $pdf = Pdf::loadView("pdf.{$this->view($type)}", [
            'member' => $member,
            'payment' => $payment?->loadMissing(['items.billing.items', 'recorder']),
            'documentNo' => $documentNo,
            'issuedAt' => now(),
            'validUntil' => $validUntil,
            'verificationCode' => $verificationCode,
            'verificationUrl' => route('documents.verify', $verificationCode),
            'qrCode' => $this->qrCode->pngDataUri(route('documents.verify', $verificationCode)),
            'settings' => $settings,
            'logo' => $this->logoDataUri(),
            'photo' => $this->photoDataUri($member),
        ])->setPaper(...$this->paper($type));

        $path = "documents/{$type->value}/{$documentNo}.pdf";

        Storage::disk(self::DISK)->put($path, $pdf->output());

        $document = GeneratedDocument::create([
            'document_no' => $documentNo,
            'type' => $type,
            'member_id' => $member->id,
            'payment_id' => $payment?->id,
            'file_path' => $path,
            'verification_code' => $verificationCode,
            'issued_by' => $issuedBy?->id,
            'issued_at' => now(),
            'valid_until' => $validUntil,
        ]);

        $this->audit->log(
            'document_generated',
            $document,
            "{$type->label()} {$documentNo} issued to {$member->member_no}",
            userId: $issuedBy?->id,
        );

        return $document;
    }

    /**
     * @throws ValidationException
     */
    private function ensureEligible(DocumentType $type, Member $member, ?Payment $payment): void
    {
        if ($type === DocumentType::OfficialReceipt && ($payment === null || ! $payment->isPaid())) {
            throw ValidationException::withMessages(['type' => 'An official receipt requires a paid payment.']);
        }

        if ($type === DocumentType::GoodStanding && ! $member->isInGoodStanding()) {
            throw ValidationException::withMessages([
                'type' => 'A good standing certificate can only be issued to active members with no dues overdue past the grace period.',
            ]);
        }

        if (in_array($type, [DocumentType::MembershipCertificate, DocumentType::IdCard], true) && ! in_array($member->status->value, ['active', 'alumni'], true)) {
            throw ValidationException::withMessages(['type' => 'This document can only be issued to active or alumni members.']);
        }
    }

    private function view(DocumentType $type): string
    {
        return match ($type) {
            DocumentType::MembershipCertificate => 'membership-certificate',
            DocumentType::OfficialReceipt => 'official-receipt',
            DocumentType::GoodStanding => 'good-standing',
            DocumentType::IdCard => 'id-card',
        };
    }

    private function prefix(DocumentType $type): string
    {
        return match ($type) {
            DocumentType::MembershipCertificate => 'COM-',
            DocumentType::OfficialReceipt => 'RCPT-',
            DocumentType::GoodStanding => 'CGS-',
            DocumentType::IdCard => 'ID-',
        };
    }

    /**
     * @return array{0: string|array<int, float>, 1: string}
     */
    private function paper(DocumentType $type): array
    {
        return match ($type) {
            DocumentType::MembershipCertificate => ['a4', 'landscape'],
            DocumentType::OfficialReceipt => ['a5', 'portrait'],
            DocumentType::GoodStanding => ['a4', 'portrait'],
            // CR80 card: 85.6mm x 54mm, in points; two cards (front and back) stacked on one page.
            DocumentType::IdCard => [[0, 0, 242.65, 153.07], 'portrait'],
        };
    }

    private function validUntil(DocumentType $type): ?CarbonInterface
    {
        return match ($type) {
            DocumentType::IdCard => now()->addYears(max(1, (int) Setting::get('id_card_validity_years')))->startOfDay(),
            DocumentType::GoodStanding => now()->addMonths(6)->startOfDay(),
            default => null,
        };
    }

    private function logoDataUri(): ?string
    {
        $path = Setting::logoFilePath();

        return $path === null ? null : $this->dataUri($path);
    }

    private function photoDataUri(Member $member): ?string
    {
        if ($member->photo_path === null || ! Storage::disk('public')->exists($member->photo_path)) {
            return null;
        }

        return $this->dataUri(Storage::disk('public')->path($member->photo_path));
    }

    private function dataUri(string $absolutePath): ?string
    {
        $contents = @file_get_contents($absolutePath);

        if ($contents === false) {
            return null;
        }

        $mime = mime_content_type($absolutePath) ?: 'image/png';

        return "data:{$mime};base64,".base64_encode($contents);
    }
}
