<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\DistrictRequest;
use App\Models\District;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class DistrictController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('districts/index', [
            'districts' => District::query()->withCount('chapters')->orderBy('name')->get(),
        ]);
    }

    public function store(DistrictRequest $request): RedirectResponse
    {
        District::create($request->validated());

        $this->toast('District created.');

        return back();
    }

    public function update(DistrictRequest $request, District $district): RedirectResponse
    {
        $district->update($request->validated());

        $this->toast('District updated.');

        return back();
    }

    public function destroy(District $district): RedirectResponse
    {
        $this->authorize('chapters.manage');

        if ($district->chapters()->exists()) {
            $this->toast('A district with clubs cannot be deleted. Move its clubs or deactivate it instead.', 'error');

            return back();
        }

        $district->delete();

        $this->toast('District deleted.');

        return back();
    }
}
