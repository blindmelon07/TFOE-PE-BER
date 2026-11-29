<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DocumentType;
use App\Http\Controllers\Controller;
use App\Http\Requests\IssueDocumentRequest;
use App\Models\GeneratedDocument;
use App\Models\Member;
use App\Models\Payment;
use App\Services\Documents\DocumentGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DocumentController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'type', 'status']);

        $documents = GeneratedDocument::query()
            ->with(['member:id,member_no,first_name,last_name,middle_name,suffix', 'issuer:id,name'])
            ->when($filters['search'] ?? null, fn ($query, $term) => $query->where(fn ($query) => $query
                ->where('document_no', 'like', "%{$term}%")
                ->orWhereHas('member', fn ($member) => $member->search($term))))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->when(($filters['status'] ?? null) === 'revoked', fn ($query) => $query->whereNotNull('revoked_at'))
            ->when(($filters['status'] ?? null) === 'valid', fn ($query) => $query->whereNull('revoked_at'))
            ->latest('issued_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('documents/index', [
            'documents' => $documents,
            'filters' => $filters,
            'types' => DocumentType::options(),
        ]);
    }

    public function store(IssueDocumentRequest $request, DocumentGenerator $generator): RedirectResponse
    {
        $member = Member::query()->findOrFail($request->integer('member_id'));
        $payment = $request->validated('payment_id') ? Payment::query()->findOrFail($request->integer('payment_id')) : null;

        $document = $generator->generate(
            DocumentType::from($request->string('type')->toString()),
            $member,
            $payment,
            $request->user(),
        );

        $this->toast("{$document->type->label()} {$document->document_no} generated.");

        return back();
    }

    public function revoke(Request $request, GeneratedDocument $document): RedirectResponse
    {
        $this->authorize('documents.revoke');

        $request->validate(['reason' => ['required', 'string', 'max:255']]);

        if ($document->isRevoked()) {
            $this->toast('This document is already revoked.', 'error');

            return back();
        }

        $document->update(['revoked_at' => now(), 'revoke_reason' => $request->string('reason')->toString()]);

        $this->toast("Document {$document->document_no} revoked.");

        return back();
    }
}
