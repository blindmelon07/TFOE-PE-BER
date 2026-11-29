<?php

namespace Database\Factories;

use App\Enums\BillingStatus;
use App\Models\Billing;
use App\Models\FeeType;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Billing>
 */
class BillingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference_no' => Billing::newReferenceNo(),
            'member_id' => Member::factory(),
            'fee_type_id' => FeeType::factory(),
            'description' => 'Monthly Dues',
            'period_label' => fake()->unique()->date('Y-m'),
            'amount' => 50000,
            'amount_paid' => 0,
            'due_date' => now()->addDays(15)->toDateString(),
            'status' => BillingStatus::Unpaid,
        ];
    }

    public function overdue(int $days = 45): static
    {
        return $this->state(fn (): array => ['due_date' => now()->subDays($days)->toDateString()]);
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'amount_paid' => $attributes['amount'],
            'status' => BillingStatus::Paid,
        ]);
    }
}
