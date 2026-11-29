<?php

namespace Database\Seeders;

use App\Enums\FeeFrequency;
use App\Enums\MemberStatus;
use App\Enums\OfficerPosition;
use App\Models\Billing;
use App\Models\Chapter;
use App\Models\FeeType;
use App\Models\Member;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        foreach ([
            'org_name' => 'TFOE(PE) Sorsogon Eagles District',
            'org_short_name' => 'SED',
            'org_address' => 'District III, Sorsogon City, Philippines',
            'member_no_prefix' => 'BER',
            'or_prefix' => 'OR-',
        ] as $key => $value) {
            Setting::put($key, $value);
        }

        User::factory()->role(User::ROLE_ADMIN)->create([
            'name' => 'System Administrator',
            'email' => 'admin@example.com',
        ]);

        User::factory()->role(User::ROLE_TREASURER)->create(['name' => 'Chapter Treasurer', 'email' => 'treasurer@example.com']);
        User::factory()->role(User::ROLE_SECRETARY)->create(['name' => 'Chapter Secretary', 'email' => 'secretary@example.com']);

        $chapter = Chapter::factory()->create(['name' => 'Alpha Chapter', 'code' => 'ALPHA', 'location' => 'Manila']);
        Chapter::factory()->create(['name' => 'Beta Chapter', 'code' => 'BETA', 'location' => 'Cebu']);

        $monthly = FeeType::factory()->create(['name' => 'Monthly Dues', 'code' => 'DUES', 'amount' => 20000, 'frequency' => FeeFrequency::Monthly]);
        FeeType::factory()->create(['name' => 'Annual Membership Fee', 'code' => 'ANNUAL', 'amount' => 100000, 'frequency' => FeeFrequency::Annual]);
        FeeType::factory()->oneTime()->create(['name' => 'Initiation Fee', 'code' => 'INIT', 'amount' => 250000]);

        $portalMember = Member::factory()->withUser()->create([
            'member_no' => 'BER-2026-0001',
            'chapter_id' => $chapter->id,
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'email' => 'member@example.com',
            'status' => MemberStatus::Active,
        ]);

        Member::factory()
            ->count(24)
            ->sequence(fn ($sequence) => ['member_no' => sprintf('BER-2026-%04d', $sequence->index + 2)])
            ->create(['chapter_id' => $chapter->id]);

        Setting::put('sequence.member.'.now()->format('Y'), '25');

        $portalMember->officerTerms()->create([
            'chapter_id' => $chapter->id,
            'position' => OfficerPosition::Secretary,
            'term_start' => now()->startOfYear(),
            'term_end' => now()->endOfYear(),
        ]);

        foreach ([now()->subMonths(2), now()->subMonth(), now()] as $month) {
            Billing::factory()->create([
                'member_id' => $portalMember->id,
                'fee_type_id' => $monthly->id,
                'description' => $monthly->name,
                'period_label' => $month->format('Y-m'),
                'amount' => $monthly->amount,
                'due_date' => $month->endOfMonth()->toDateString(),
            ]);
        }
    }
}
