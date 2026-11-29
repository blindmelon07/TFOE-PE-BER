<?php

namespace Database\Factories;

use App\Models\Billing;
use App\Models\Payment;
use App\Models\PaymentItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentItem>
 */
class PaymentItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payment_id' => Payment::factory(),
            'billing_id' => Billing::factory(),
            'amount' => 50000,
        ];
    }
}
