<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Member\ImportFileException;
use App\Actions\Member\ImportMembersAction;
use App\Exports\MemberImportTemplate;
use App\Http\Controllers\Controller;
use App\Http\Requests\MemberImportRequest;
use App\Models\Chapter;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MemberImportController extends Controller
{
    public function create(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $chapterIds = $user->manageableChapterIds();

        return Inertia::render('members/import', [
            'clubs' => Chapter::query()
                ->when($chapterIds !== null, fn ($query) => $query->whereIn('id', $chapterIds))
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'code']),
            'usesClubCode' => $chapterIds === null || count($chapterIds) !== 1,
            'maxRows' => ImportMembersAction::MAX_ROWS,
        ]);
    }

    public function template(): BinaryFileResponse
    {
        return Excel::download(new MemberImportTemplate, 'member-import-template.xlsx');
    }

    public function store(MemberImportRequest $request, ImportMembersAction $import): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $result = $import->handle($request->file('file'), $user);
        } catch (ImportFileException $exception) {
            return back()->withErrors(['file' => $exception->getMessage()]);
        }

        Inertia::flash('importResult', $result);
        $this->toast("Imported {$result['created']} ".str('member')->plural($result['created']).'.');

        return to_route('members.import.create');
    }
}
