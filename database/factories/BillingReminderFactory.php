<?php

namespace Database\Factories;

use App\Enums\ReminderKind;
use App\Models\Billing;
use App\Models\BillingReminder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BillingReminder>
 */
class BillingReminderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'billing_id' => Billing::factory(),
            'kind' => ReminderKind::Overdue,
            'email' => fake()->safeEmail(),
            'sent_by' => null,
        ];
    }
}
