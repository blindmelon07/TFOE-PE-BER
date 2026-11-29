<?php

namespace Database\Factories;

use App\Enums\PaymentChannel;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Member;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference_no' => 'PAY-'.now()->format('ymd').'-'.Str::upper(Str::random(8)),
            'member_id' => Member::factory(),
            'channel' => PaymentChannel::Manual,
            'method' => PaymentMethod::Cash,
            'amount' => 50000,
            'status' => PaymentStatus::Paid,
            'paid_at' => now(),
        ];
    }

    public function pendingOnline(): static
    {
        return $this->state(fn (): array => [
            'channel' => PaymentChannel::Online,
            'method' => null,
            'status' => PaymentStatus::Pending,
            'paid_at' => null,
            'paymongo_checkout_id' => 'cs_'.Str::random(24),
            'checkout_url' => 'https://checkout.paymongo.com/cs_test',
        ]);
    }
}
