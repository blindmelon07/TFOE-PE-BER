<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Remittance\DecideRemittanceAction;
use App\Actions\Remittance\SubmitRemittanceAction;
use App\Enums\JurisdictionLevel;
use App\Enums\RemittanceStatus;
use App\Enums\RemittanceType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRemittanceRequest;
use App\Models\Payment;
use App\Models\Remittance;
use App\Models\User;
use App\Services\RemittanceLedger;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RemittanceController extends Controller
{
    public function index(Request $request, RemittanceLedger $ledger): Response
    {
        $this->authorize('viewAny', Remittance::class);

        /** @var User $user */
        $user = $request->user();
        $filters = $request->only(['box', 'status', 'type']);
        $box = $user->level === null ? 'all' : ($filters['box'] ?? 'all');

        $remittances = Remittance::query()
            ->with(['district:id,name', 'chapter:id,name', 'submitter:id,name'])
            ->when($box === 'incoming', fn (Builder $query) => $query->whereIn('type', $this->typesReceivedBy($user->level)))
            ->when($box === 'outgoing', fn (Builder $query) => $query->whereIn('type', RemittanceType::sentBy($user->level)))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('type', $type))
            ->latest('submitted_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Remittance $remittance): array => $this->summary($remittance));

        $awaitingConfirmation = $user->level === null ? 0 : Remittance::query()
            ->where('status', RemittanceStatus::Submitted)
            ->whereIn('type', $this->typesReceivedBy($user->level))
            ->get()
            ->filter(fn (Remittance $remittance): bool => $user->can('confirm', $remittance))
            ->count();

        return Inertia::render('remittances/index', [
            'remittances' => $remittances,
            'filters' => [...$filters, 'box' => $box],
            'statuses' => RemittanceStatus::options(),
            'types' => RemittanceType::options(),
            'hasBoxes' => $user->level !== null,
            'awaitingConfirmation' => $awaitingConfirmation,
            'canRemit' => $canRemit = $user->can('remittances.manage') && $user->level !== null,
            'pending' => $canRemit ? Inertia::defer(fn (): array => $ledger->pendingFor($user)) : [],
        ]);
    }

    /**
     * Preview of the payments a new remittance would cover, with the hand-over form.
     */
    public function create(Request $request, RemittanceLedger $ledger): Response
    {
        $validated = $request->validate([
            'type' => ['required', Rule::enum(RemittanceType::class)],
            'counterparty_id' => ['nullable', 'integer'],
            'period_from' => ['nullable', 'date'],
            'period_to' => ['nullable', 'date'],
        ]);

        $type = RemittanceType::from($validated['type']);
        $this->authorize('create', [Remittance::class, $type]);

        /** @var User $user */
        $user = $request->user();
        [$district, $chapter] = $ledger->parties($user, $type, $request->integer('counterparty_id') ?: null);

        $from = $request->date('period_from')?->toImmutable();
        $to = ($request->date('period_to') ?? now())->toImmutable();
        $payments = $ledger->eligiblePayments($type, $district, $chapter, $from, $to);

        return Inertia::render('remittances/create', [
            'type' => ['value' => $type->value, 'label' => $type->label(), 'description' => $type->description()],
            'counterpartyId' => $request->integer('counterparty_id') ?: null,
            'sender' => match ($type->sender()) {
                JurisdictionLevel::Region => 'Region',
                JurisdictionLevel::District => $district?->name,
                JurisdictionLevel::Club => $chapter?->name,
            },
            'receiver' => match ($type->receiver()) {
                null => 'National',
                JurisdictionLevel::Region => 'Region',
                JurisdictionLevel::District => $district?->name,
                JurisdictionLevel::Club => $chapter?->name,
            },
            'receiverIsExternal' => $type->receiverIsExternal(),
            'period' => ['from' => $from?->toDateString(), 'to' => $to->toDateString()],
            'payments' => $payments->map(fn (Payment $payment): array => [
                'id' => $payment->id,
                'reference_no' => $payment->reference_no,
                'or_number' => $payment->or_number,
                'paid_at' => $payment->paid_at?->toIso8601String(),
                'member' => $payment->member->full_name,
                'member_no' => $payment->member->member_no,
                'club' => $payment->member->chapter->name,
                'amount' => $payment->amount,
                'share' => (int) $payment->getAttribute('share_amount'),
            ])->all(),
            'total' => (int) $payments->sum(fn (Payment $payment): int => (int) $payment->getAttribute('share_amount')),
        ]);
    }

    public function store(StoreRemittanceRequest $request, RemittanceLedger $ledger, SubmitRemittanceAction $submit): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $type = $request->remittanceType();
        [$district, $chapter] = $ledger->parties($user, $type, $request->integer('counterparty_id') ?: null);

        $remittance = $submit->handle(
            $user,
            $type,
            $district,
            $chapter,
            $request->date('period_from')?->toImmutable(),
            $request->date('period_to')->toImmutable(),
            $request->paymentIds(),
            $request->safe()->only(['remitted_on', 'transfer_reference', 'remarks']),
            $request->file('proof'),
        );

        $this->toast("Remittance {$remittance->reference_no} of ".Money::format($remittance->amount).' submitted. The receiver will confirm it.');

        return to_route('remittances.show', $remittance);
    }

    public function show(Request $request, Remittance $remittance): Response
    {
        $this->authorize('view', $remittance);

        $remittance->load(['district:id,name', 'chapter:id,name', 'submitter:id,name', 'decider:id,name']);

        $payments = $remittance->payments()
            ->withoutGlobalScope(Payment::JURISDICTION_SCOPE)
            ->with(['member' => fn ($query) => $query->withoutGlobalScopes()->select('id', 'member_no', 'first_name', 'last_name', 'middle_name', 'suffix', 'chapter_id'), 'member.chapter' => fn ($query) => $query->withoutGlobalScopes()->select('id', 'name')])
            ->orderBy('paid_at')
            ->get()
            ->map(fn (Payment $payment): array => [
                'id' => $payment->id,
                'reference_no' => $payment->reference_no,
                'or_number' => $payment->or_number,
                'paid_at' => $payment->paid_at?->toIso8601String(),
                'member' => $payment->member->full_name,
                'member_no' => $payment->member->member_no,
                'club' => $payment->member->chapter->name,
                'amount' => $payment->amount,
                'share' => (int) $payment->getRelationValue('pivot')->amount,
            ]);

        return Inertia::render('remittances/show', [
            'remittance' => [
                ...$this->summary($remittance),
                'period_from' => $remittance->period_from?->toDateString(),
                'period_to' => $remittance->period_to->toDateString(),
                'transfer_reference' => $remittance->transfer_reference,
                'remarks' => $remittance->remarks,
                'has_proof' => $remittance->proof_path !== null,
                'decided_by' => $remittance->decider?->name,
                'decided_at' => $remittance->decided_at?->toIso8601String(),
                'decision_note' => $remittance->decision_note,
            ],
            'payments' => $payments,
            'can' => [
                'confirm' => $request->user()?->can('confirm', $remittance) ?? false,
                'reject' => $request->user()?->can('reject', $remittance) ?? false,
                'cancel' => $request->user()?->can('cancel', $remittance) ?? false,
            ],
        ]);
    }

    public function confirm(Request $request, Remittance $remittance, DecideRemittanceAction $decide): RedirectResponse
    {
        $this->authorize('confirm', $remittance);

        /** @var User $user */
        $user = $request->user();
        $decide->confirm($remittance, $user);

        $this->toast("Remittance {$remittance->reference_no} confirmed as received.");

        return back();
    }

    public function reject(Request $request, Remittance $remittance, DecideRemittanceAction $decide): RedirectResponse
    {
        $this->authorize('reject', $remittance);

        $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']]);

        /** @var User $user */
        $user = $request->user();
        $decide->reject($remittance, $user, $request->string('reason')->toString());

        $this->toast("Remittance {$remittance->reference_no} rejected. Its payments can be remitted again.");

        return back();
    }

    public function cancel(Request $request, Remittance $remittance, DecideRemittanceAction $decide): RedirectResponse
    {
        $this->authorize('cancel', $remittance);

        $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']]);

        /** @var User $user */
        $user = $request->user();
        $decide->cancel($remittance, $user, $request->string('reason')->toString());

        $this->toast("Remittance {$remittance->reference_no} cancelled.");

        return back();
    }

    public function proof(Remittance $remittance): StreamedResponse
    {
        $this->authorize('view', $remittance);

        abort_if($remittance->proof_path === null || ! Storage::disk('local')->exists($remittance->proof_path), 404);

        return Storage::disk('local')->download(
            $remittance->proof_path,
            "{$remittance->reference_no}-proof.".pathinfo($remittance->proof_path, PATHINFO_EXTENSION),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Remittance $remittance): array
    {
        return [
            'id' => $remittance->id,
            'reference_no' => $remittance->reference_no,
            'type' => $remittance->type->value,
            'type_label' => $remittance->type->label(),
            'description' => $remittance->type->description(),
            'sender' => $remittance->senderName(),
            'receiver' => $remittance->receiverName(),
            'amount' => $remittance->amount,
            'payment_count' => $remittance->payment_count,
            'status' => $remittance->status->value,
            'status_label' => $remittance->status->label(),
            'remitted_on' => $remittance->remitted_on->toDateString(),
            'submitted_at' => $remittance->submitted_at->toIso8601String(),
            'submitted_by' => $remittance->submitter?->name,
        ];
    }

    /**
     * @return list<RemittanceType>
     */
    private function typesReceivedBy(?JurisdictionLevel $level): array
    {
        return array_values(array_filter(RemittanceType::cases(), fn (RemittanceType $type): bool => $type->receiver() === $level));
    }
}
