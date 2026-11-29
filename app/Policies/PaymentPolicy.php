<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    /**
     * Staff with payment access, or the member who owns the payment.
     */
    public function view(User $user, Payment $payment): bool
    {
        if ($user->can('payments.view')) {
            return true;
        }

        return $user->member !== null && $user->member->id === $payment->member_id;
    }
}
