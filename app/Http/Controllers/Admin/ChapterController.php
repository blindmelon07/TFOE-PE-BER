<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChapterRequest;
use App\Models\Chapter;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ChapterController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('chapters/index', [
            'chapters' => Chapter::query()->withCount('members')->orderBy('name')->get(),
        ]);
    }

    public function store(ChapterRequest $request): RedirectResponse
    {
        Chapter::create($request->validated());

        $this->toast('Chapter created.');

        return back();
    }

    public function update(ChapterRequest $request, Chapter $chapter): RedirectResponse
    {
        $chapter->update($request->validated());

        $this->toast('Chapter updated.');

        return back();
    }

    public function destroy(Chapter $chapter): RedirectResponse
    {
        $this->authorize('chapters.manage');

        if ($chapter->members()->withTrashed()->exists()) {
            $this->toast('A chapter with members cannot be deleted. Deactivate it instead.', 'error');

            return back();
        }

        $chapter->delete();

        $this->toast('Chapter deleted.');

        return back();
    }
}
