<?php

namespace Database\Factories;

use App\Models\PaymongoWebhookEvent;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PaymongoWebhookEvent>
 */
class PaymongoWebhookEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => 'evt_'.Str::random(24),
            'type' => 'checkout_session.payment.paid',
            'livemode' => false,
            'payload' => [],
        ];
    }
}
