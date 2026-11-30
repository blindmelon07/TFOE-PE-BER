<?php

use App\Enums\DocumentType;
use App\Models\GeneratedDocument;
use App\Models\Member;
use App\Models\Payment;
use App\Services\Documents\DocumentGenerator;
use App\Services\Documents\QrCode;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;

beforeEach(fn () => Storage::fake('local'));

it('renders a QR code as a PNG data URI', function () {
    $uri = app(QrCode::class)->pngDataUri('https://example.com/verify/abc');

    expect($uri)->toStartWith('data:image/png;base64,');

    $png = base64_decode(substr($uri, strlen('data:image/png;base64,')));
    $size = getimagesizefromstring($png);

    expect(substr($png, 0, 8))->toBe("\x89PNG\r\n\x1a\n")
        ->and($size[0])->toBe(300)
        ->and($size[1])->toBe(300);
});

it('puts a QR code linking to the verification page on every document', function (DocumentType $type) {
    $member = Member::factory()->create();
    $payment = $type === DocumentType::OfficialReceipt ? Payment::factory()->for($member)->create() : null;
    $rendered = null;

    View::composer('pdf.*', function ($view) use (&$rendered): void {
        $rendered = $view->getData();
    });

    $document = app(DocumentGenerator::class)->generate($type, $member, $payment);

    expect($rendered['qrCode'])->toStartWith('data:image/png;base64,')
        ->and($rendered['verificationUrl'])->toBe(route('documents.verify', $document->verification_code));

    $pdf = Storage::disk('local')->get($document->file_path);
    expect($pdf)->toStartWith('%PDF')
        ->and($pdf)->toContain('/Subtype /Image');
})->with(DocumentType::cases());

it('encodes the document\'s own verification link', function () {
    $member = Member::factory()->create();
    $encoded = [];

    $onePixelPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    $this->mock(QrCode::class, function ($mock) use (&$encoded, $onePixelPng): void {
        $mock->shouldReceive('pngDataUri')->andReturnUsing(function (string $contents) use (&$encoded, $onePixelPng): string {
            $encoded[] = $contents;

            return $onePixelPng;
        });
    });

    $document = app(DocumentGenerator::class)->generate(DocumentType::MembershipCertificate, $member);

    expect($encoded)->toBe([route('documents.verify', $document->verification_code)])
        ->and(GeneratedDocument::query()->count())->toBe(1);
});
