<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChapterRequest;
use App\Models\Chapter;
use App\Models\District;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ChapterController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['district_id']);

        return Inertia::render('chapters/index', [
            'chapters' => Chapter::query()
                ->with('district:id,name')
                ->withCount('members')
                ->when($filters['district_id'] ?? null, fn ($query, $id) => $query->where('district_id', $id))
                ->orderBy('name')
                ->get(),
            'districts' => District::query()->orderBy('name')->get(['id', 'name', 'is_active']),
            'filters' => $filters,
        ]);
    }

    public function store(ChapterRequest $request): RedirectResponse
    {
        Chapter::create($request->validated());

        $this->toast('Club created.');

        return back();
    }

    public function update(ChapterRequest $request, Chapter $chapter): RedirectResponse
    {
        $chapter->update($request->validated());

        $this->toast('Club updated.');

        return back();
    }

    public function destroy(Chapter $chapter): RedirectResponse
    {
        $this->authorize('chapters.manage');

        if ($chapter->members()->withTrashed()->exists()) {
            $this->toast('A club with members cannot be deleted. Deactivate it instead.', 'error');

            return back();
        }

        $chapter->delete();

        $this->toast('Club deleted.');

        return back();
    }
}
