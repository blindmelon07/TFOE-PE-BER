<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Payment\RecordManualPaymentAction;
use App\Actions\Payment\SyncCheckoutStatusAction;
use App\Actions\Payment\VoidPaymentAction;
use App\Enums\PaymentChannel;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\RecordPaymentRequest;
use App\Models\Billing;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class PaymentController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status', 'method', 'channel', 'from', 'to']);

        $payments = Payment::query()
            ->with(['member:id,member_no,first_name,last_name,middle_name,suffix'])
            ->when($filters['search'] ?? null, fn ($query, $term) => $query->where(fn ($query) => $query
                ->where('reference_no', 'like', "%{$term}%")
                ->orWhere('or_number', 'like', "%{$term}%")
                ->orWhereHas('member', fn ($member) => $member->search($term))))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['method'] ?? null, fn ($query, $method) => $query->where('method', $method))
            ->when($filters['channel'] ?? null, fn ($query, $channel) => $query->where('channel', $channel))
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->where('created_at', '>=', now()->parse($date)->startOfDay()))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->where('created_at', '<=', now()->parse($date)->endOfDay()))
            ->latest()
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('payments/index', [
            'payments' => $payments,
            'filters' => $filters,
            'statuses' => PaymentStatus::options(),
            'methods' => PaymentMethod::options(),
            'channels' => PaymentChannel::options(),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('payments/record', [
            'methods' => array_map(fn (PaymentMethod $method): array => ['value' => $method->value, 'label' => $method->label()], PaymentMethod::manual()),
            'initialMemberId' => $request->integer('member_id') ?: null,
        ]);
    }

    /**
     * Outstanding billings of a member (JSON, used by the record payment form).
     */
    public function outstanding(Member $member): JsonResponse
    {
        $this->authorize('payments.record');

        return response()->json([
            'data' => $member->billings()->outstanding()->orderBy('due_date')->orderBy('id')->get()
                ->map(fn (Billing $billing): array => [
                    'id' => $billing->id,
                    'reference_no' => $billing->reference_no,
                    'description' => $billing->description,
                    'period_label' => $billing->period_label,
                    'due_date' => $billing->due_date?->toDateString(),
                    'amount' => $billing->amount,
                    'balance' => $billing->balance,
                ]),
        ]);
    }

    public function store(RecordPaymentRequest $request, RecordManualPaymentAction $record): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $payment = $record->handle(
            Member::query()->findOrFail($request->integer('member_id')),
            $request->allocationsInCentavos(),
            PaymentMethod::from($request->string('method')->toString()),
            $user,
            now()->parse($request->string('paid_at')->toString()),
            $request->validated('remarks'),
        );

        $this->toast("Payment recorded. OR {$payment->or_number} issued.");

        return to_route('payments.show', $payment);
    }

    public function show(Payment $payment): Response
    {
        $payment->load([
            'member:id,member_no,first_name,last_name,middle_name,suffix,email',
            'items.billing:id,reference_no,description,period_label,amount,amount_paid,status',
            'recorder:id,name',
            'voider:id,name',
            'receipt',
        ]);

        return Inertia::render('payments/show', [
            'payment' => $payment,
        ]);
    }

    public function void(Request $request, Payment $payment, VoidPaymentAction $void): RedirectResponse
    {
        $this->authorize('payments.void');

        $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']]);

        /** @var User $user */
        $user = $request->user();

        $void->handle($payment, $request->string('reason')->toString(), $user);

        $this->toast("Payment {$payment->reference_no} voided.");

        return back();
    }

    public function sync(Payment $payment, SyncCheckoutStatusAction $sync): RedirectResponse
    {
        $this->authorize('payments.view');

        try {
            $payment = $sync->handle($payment);
        } catch (Throwable $exception) {
            report($exception);
            $this->toast('Could not reach PayMongo. Please try again later.', 'error');

            return back();
        }

        $this->toast("Payment status: {$payment->status->label()}.", 'info');

        return back();
    }
}
