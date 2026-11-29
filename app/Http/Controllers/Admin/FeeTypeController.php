<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FeeFrequency;
use App\Http\Controllers\Controller;
use App\Http\Requests\FeeTypeRequest;
use App\Models\FeeType;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class FeeTypeController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('fee-types/index', [
            'feeTypes' => FeeType::query()->withCount('billings')->orderBy('name')->get(),
            'frequencies' => FeeFrequency::options(),
        ]);
    }

    public function store(FeeTypeRequest $request): RedirectResponse
    {
        FeeType::create($request->feeTypeData());

        $this->toast('Fee type created.');

        return back();
    }

    public function update(FeeTypeRequest $request, FeeType $feeType): RedirectResponse
    {
        $feeType->update($request->feeTypeData());

        $this->toast('Fee type updated.');

        return back();
    }

    public function destroy(FeeType $feeType): RedirectResponse
    {
        $this->authorize('fee-types.manage');

        if ($feeType->billings()->exists()) {
            $this->toast('This fee type has billings. Deactivate it instead.', 'error');

            return back();
        }

        $feeType->delete();

        $this->toast('Fee type deleted.');

        return back();
    }
}
