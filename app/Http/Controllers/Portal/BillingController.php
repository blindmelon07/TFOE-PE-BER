<?php

namespace App\Http\Controllers\Portal;

use App\Actions\Payment\CreateCheckoutAction;
use App\Services\PayMongo\PayMongoClient;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class BillingController extends PortalController
{
    public function index(Request $request, PayMongoClient $paymongo): Response
    {
        $member = $this->member($request);

        return Inertia::render('portal/billings', [
            'outstanding' => $member->billings()->with('items:id,billing_id,name,amount,allocation,sort_order')->outstanding()->orderBy('due_date')->orderBy('id')->get(),
            'history' => $member->billings()
                ->with('items:id,billing_id,name,amount,allocation,sort_order')
                ->whereNotIn('status', ['unpaid', 'partially_paid'])
                ->latest()
                ->orderByDesc('id')
                ->limit(50)
                ->get(),
            'onlinePaymentsEnabled' => $paymongo->isConfigured(),
            'minimumAmount' => CreateCheckoutAction::MINIMUM_AMOUNT,
        ]);
    }

    /**
     * Start a PayMongo checkout for the selected billings and send the member to the hosted payment page.
     */
    public function checkout(Request $request, CreateCheckoutAction $checkout): SymfonyResponse
    {
        $validated = $request->validate([
            'billing_ids' => ['required', 'array', 'min:1', 'max:50'],
            'billing_ids.*' => ['integer', 'distinct'],
        ]);

        $payment = $checkout->handle($this->member($request), array_values(array_map('intval', $validated['billing_ids'])));

        return Inertia::location((string) $payment->checkout_url);
    }
}
