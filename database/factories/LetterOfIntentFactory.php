<?php

namespace Database\Factories;

use App\Enums\JurisdictionLevel;
use App\Enums\LetterOfIntentType;
use App\Models\District;
use App\Models\LetterOfIntent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LetterOfIntent>
 */
class LetterOfIntentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'level' => JurisdictionLevel::District,
            'district_id' => District::factory(),
            'type' => LetterOfIntentType::Initiation,
            'letter_date' => now()->toDateString(),
            'event_date' => now()->addWeeks(2)->toDateString(),
            'event_time' => '13:00',
            'venue' => fake()->address(),
            'salutation' => 'Dear Kuya NP,',
            'body' => LetterOfIntentType::Initiation->defaultBody(),
        ];
    }

    public function type(LetterOfIntentType $type): static
    {
        return $this->state(fn (): array => ['type' => $type, 'body' => $type->defaultBody()]);
    }
}
