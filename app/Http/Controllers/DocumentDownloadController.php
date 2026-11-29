<?php

namespace App\Http\Controllers;

use App\Models\GeneratedDocument;
use App\Services\AuditLogger;
use App\Services\Documents\DocumentGenerator;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentDownloadController extends Controller
{
    public function __invoke(GeneratedDocument $document, AuditLogger $audit): StreamedResponse
    {
        $this->authorize('download', $document);

        abort_unless(Storage::disk(DocumentGenerator::DISK)->exists($document->file_path), 404, 'The document file is missing.');

        $audit->log('document_downloaded', $document, "Document {$document->document_no} downloaded");

        return Storage::disk(DocumentGenerator::DISK)->response(
            $document->file_path,
            "{$document->document_no}.pdf",
            ['Content-Type' => 'application/pdf'],
            'inline',
        );
    }
}
