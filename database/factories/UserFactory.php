<?php

namespace Database\Factories;

use App\Enums\JurisdictionLevel;
use App\Models\Chapter;
use App\Models\District;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Assign the given role after the user is created.
     */
    public function role(string $role): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole($role));
    }

    /**
     * A regional officer: sees every district and club.
     */
    public function atRegion(): static
    {
        return $this->state(fn (array $attributes) => [
            'level' => JurisdictionLevel::Region,
            'district_id' => null,
            'chapter_id' => null,
        ]);
    }

    /**
     * A district officer: sees the clubs of the given district.
     */
    public function atDistrict(District $district): static
    {
        return $this->state(fn (array $attributes) => [
            'level' => JurisdictionLevel::District,
            'district_id' => $district->id,
            'chapter_id' => null,
        ]);
    }

    /**
     * A club officer: sees and manages only the given club.
     */
    public function atClub(Chapter $chapter): static
    {
        return $this->state(fn (array $attributes) => [
            'level' => JurisdictionLevel::Club,
            'district_id' => null,
            'chapter_id' => $chapter->id,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
