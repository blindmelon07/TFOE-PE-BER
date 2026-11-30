<?php

namespace App\Http\Controllers\Admin;

use App\Console\Commands\GenerateRecurringBillings;
use App\Enums\BillingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\GenerateBillingsRequest;
use App\Http\Requests\StoreBillingRequest;
use App\Jobs\GenerateBillingsJob;
use App\Models\Billing;
use App\Models\Chapter;
use App\Models\FeeType;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BillingController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status', 'fee_type_id', 'period_label', 'overdue']);

        $billings = Billing::query()
            ->with(['member:id,member_no,first_name,last_name,middle_name,suffix', 'feeType:id,name'])
            ->withMax('reminders as last_reminded_at', 'created_at')
            ->when($filters['search'] ?? null, fn ($query, $term) => $query->where(fn ($query) => $query
                ->where('reference_no', 'like', "%{$term}%")
                ->orWhereHas('member', fn ($member) => $member->search($term))))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['fee_type_id'] ?? null, fn ($query, $id) => $query->where('fee_type_id', $id))
            ->when($filters['period_label'] ?? null, fn ($query, $period) => $query->where('period_label', $period))
            ->when(filter_var($filters['overdue'] ?? false, FILTER_VALIDATE_BOOLEAN), fn ($query) => $query->overdue())
            ->latest()
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $feeTypes = FeeType::query()->orderBy('name')->get(['id', 'name', 'amount', 'frequency', 'is_active']);

        return Inertia::render('billings/index', [
            'billings' => $billings,
            'filters' => $filters,
            'statuses' => BillingStatus::options(),
            'feeTypes' => $feeTypes,
            'chapters' => Chapter::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'suggestedPeriods' => $feeTypes->mapWithKeys(fn (FeeType $feeType): array => [
                $feeType->id => [
                    'period' => GenerateRecurringBillings::period($feeType->frequency, now())[0],
                    'due_date' => GenerateRecurringBillings::period($feeType->frequency, now())[1]->toDateString(),
                ],
            ]),
        ]);
    }

    public function store(StoreBillingRequest $request): RedirectResponse
    {
        $amount = Money::toCentavos($request->validated('amount'));
        $feeType = $request->validated('fee_type_id') ? FeeType::query()->find($request->integer('fee_type_id')) : null;

        $billing = Billing::create([
            ...$request->validated(),
            ...($feeType?->sharesFor($amount) ?? ['district_share' => 0, 'region_share' => 0, 'national_share' => 0]),
            'amount' => $amount,
            'status' => BillingStatus::Unpaid,
            'generated_by' => $request->user()?->id,
        ]);

        $billing->items()->createMany($feeType?->billingItemsFor($amount) ?? []);

        $this->toast('Billing created.');

        return back();
    }

    public function generate(GenerateBillingsRequest $request): RedirectResponse
    {
        GenerateBillingsJob::dispatch(
            $request->integer('fee_type_id'),
            $request->string('period_label')->toString(),
            $request->validated('due_date'),
            $request->validated('chapter_id') ? $request->integer('chapter_id') : null,
            $request->user()?->id,
        );

        $this->toast('Billing generation has started. New billings will appear shortly.');

        return back();
    }

    public function waive(Request $request, Billing $billing): RedirectResponse
    {
        $this->authorize('billings.manage');

        $request->validate(['reason' => ['required', 'string', 'max:255']]);

        return $this->close($billing, BillingStatus::Waived, $request->string('reason')->toString());
    }

    public function cancel(Request $request, Billing $billing): RedirectResponse
    {
        $this->authorize('billings.manage');

        $request->validate(['reason' => ['required', 'string', 'max:255']]);

        return $this->close($billing, BillingStatus::Cancelled, $request->string('reason')->toString());
    }

    private function close(Billing $billing, BillingStatus $status, string $reason): RedirectResponse
    {
        if ($billing->amount_paid > 0 || ! in_array($billing->status, BillingStatus::outstanding(), true)) {
            $this->toast('Only unpaid billings without payments can be waived or cancelled.', 'error');

            return back();
        }

        $billing->update(['status' => $status, 'remarks' => $reason]);

        $this->toast("Billing {$billing->reference_no} marked as {$status->label()}.");

        return back();
    }
}
