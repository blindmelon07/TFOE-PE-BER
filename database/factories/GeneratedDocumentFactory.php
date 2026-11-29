<?php

namespace Database\Factories;

use App\Enums\DocumentType;
use App\Models\GeneratedDocument;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<GeneratedDocument>
 */
class GeneratedDocumentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = 'DOC-'.fake()->unique()->numerify('######');

        return [
            'document_no' => $number,
            'type' => DocumentType::MembershipCertificate,
            'member_id' => Member::factory(),
            'file_path' => "documents/membership_certificate/{$number}.pdf",
            'verification_code' => (string) Str::uuid(),
            'issued_at' => now(),
        ];
    }

    public function revoked(): static
    {
        return $this->state(fn (): array => ['revoked_at' => now(), 'revoke_reason' => 'Issued in error']);
    }
}
