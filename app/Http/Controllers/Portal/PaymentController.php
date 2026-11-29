<?php

namespace App\Http\Controllers\Portal;

use App\Models\Payment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends PortalController
{
    public function index(Request $request): Response
    {
        return Inertia::render('portal/payments', [
            'payments' => $this->member($request)->payments()
                ->with('receipt')
                ->latest()
                ->orderByDesc('id')
                ->paginate(20),
        ]);
    }

    /**
     * Landing page after PayMongo checkout. The page polls until the webhook settles the payment.
     */
    public function status(Request $request, Payment $payment): Response
    {
        $this->authorize('view', $payment);

        $payment->load(['items.billing:id,reference_no,description,period_label', 'receipt']);

        return Inertia::render('portal/payment-status', [
            'payment' => $payment,
            'cancelled' => $request->boolean('cancelled'),
        ]);
    }
}
