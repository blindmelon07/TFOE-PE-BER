<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\District;
use App\Services\CelebrationFinder;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CelebrationController extends Controller
{
    public function index(Request $request, CelebrationFinder $celebrations): Response
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'type' => ['nullable', 'in:'.CelebrationFinder::BIRTHDAY.','.CelebrationFinder::ANNIVERSARY],
            'chapter_id' => ['nullable', 'integer'],
            'district_id' => ['nullable', 'integer'],
        ]);

        $month = CarbonImmutable::createFromFormat('Y-m-d', ($validated['month'] ?? now()->format('Y-m')).'-01')->startOfDay();

        return Inertia::render('celebrations/index', [
            'celebrations' => $celebrations->between($month, $month->endOfMonth(), $validated),
            'month' => $month->format('Y-m'),
            'monthLabel' => $month->format('F Y'),
            'filters' => collect($validated)->except('month')->all(),
            'today' => now()->toDateString(),
            'chapters' => Chapter::query()->orderBy('name')->get(['id', 'name']),
            'districts' => District::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
