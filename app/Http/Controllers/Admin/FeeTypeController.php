<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FeeFrequency;
use App\Enums\ShareAllocation;
use App\Http\Controllers\Controller;
use App\Http\Requests\FeeTypeRequest;
use App\Models\FeeType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class FeeTypeController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('fee-types/index', [
            'feeTypes' => FeeType::query()->with('items')->withCount('billings')->orderBy('name')->get(),
            'allocations' => ShareAllocation::options(),
            'frequencies' => FeeFrequency::options(),
        ]);
    }

    public function store(FeeTypeRequest $request): RedirectResponse
    {
        DB::transaction(fn () => FeeType::create($request->feeTypeData())->syncItems($request->items()));

        $this->toast('Fee type created.');

        return back();
    }

    public function update(FeeTypeRequest $request, FeeType $feeType): RedirectResponse
    {
        DB::transaction(function () use ($request, $feeType): void {
            $feeType->update($request->feeTypeData());
            $feeType->syncItems($request->items());
        });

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
