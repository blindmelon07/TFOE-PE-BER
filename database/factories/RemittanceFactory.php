<?php

namespace Database\Factories;

use App\Enums\RemittanceStatus;
use App\Enums\RemittanceType;
use App\Models\Chapter;
use App\Models\Remittance;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Remittance>
 */
class RemittanceFactory extends Factory
{
    /**
     * A submitted club → district remittance with no payments attached.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $chapter = Chapter::factory()->create();

        return [
            'type' => RemittanceType::ClubToDistrict,
            'district_id' => $chapter->district_id,
            'chapter_id' => $chapter->id,
            'period_to' => now()->toDateString(),
            'amount' => 10000,
            'payment_count' => 1,
            'status' => RemittanceStatus::Submitted,
            'remitted_on' => now()->toDateString(),
            'submitted_by' => User::factory(),
            'submitted_at' => now(),
        ];
    }
}
