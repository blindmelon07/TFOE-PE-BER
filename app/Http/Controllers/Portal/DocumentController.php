<?php

namespace App\Http\Controllers\Portal;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DocumentController extends PortalController
{
    public function index(Request $request): Response
    {
        return Inertia::render('portal/documents', [
            'documents' => $this->member($request)->documents()->latest('issued_at')->orderByDesc('id')->get(),
        ]);
    }
}
