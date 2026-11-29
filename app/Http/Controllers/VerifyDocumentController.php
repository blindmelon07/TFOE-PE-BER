<?php

namespace App\Http\Controllers;

use App\Models\GeneratedDocument;
use App\Models\Setting;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public page that confirms whether a printed document is authentic and still valid.
 */
class VerifyDocumentController extends Controller
{
    public function __invoke(string $code): Response
    {
        // Public page: a signed-in officer verifying another club's document must still see it.
        $document = GeneratedDocument::query()
            ->withoutGlobalScope(GeneratedDocument::JURISDICTION_SCOPE)
            ->with([
                'member' => fn ($query) => $query->withoutGlobalScope(GeneratedDocument::JURISDICTION_SCOPE)
                    ->select('id', 'member_no', 'first_name', 'last_name', 'middle_name', 'suffix', 'status', 'chapter_id'),
                'member.chapter' => fn ($query) => $query->withoutGlobalScope(GeneratedDocument::JURISDICTION_SCOPE)->select('id', 'name'),
            ])
            ->where('verification_code', $code)
            ->first();

        return Inertia::render('verify/show', [
            'orgName' => Setting::get('org_name'),
            'document' => $document === null ? null : [
                'document_no' => $document->document_no,
                'type' => $document->type->label(),
                'issued_at' => $document->issued_at->toIso8601String(),
                'valid_until' => $document->valid_until?->toDateString(),
                'revoked' => $document->isRevoked(),
                'revoke_reason' => $document->revoke_reason,
                'expired' => $document->isExpired(),
                'member' => [
                    'member_no' => $document->member->member_no,
                    'full_name' => $document->member->full_name,
                    'chapter' => $document->member->chapter->name,
                    'status' => $document->member->status->label(),
                ],
            ],
        ]);
    }
}
