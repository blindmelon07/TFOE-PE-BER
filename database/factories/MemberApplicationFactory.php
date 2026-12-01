<?php

namespace Database\Factories;

use App\Enums\ApplicationType;
use App\Models\Member;
use App\Models\MemberApplication;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MemberApplication>
 */
class MemberApplicationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'application_type' => ApplicationType::New,
            'place_of_birth' => fake()->city(),
            'blood_type' => fake()->randomElement(['A+', 'B+', 'O+', 'AB+']),
            'nationality' => 'Filipino',
            'gsis_sss_no' => fake()->numerify('##-#######-#'),
            'tin' => fake()->numerify('###-###-###-000'),
            'emergency_contact_name' => fake()->name(),
            'emergency_contact_number' => fake()->numerify('09#########'),
        ];
    }
}
