<?php

namespace Database\Seeders;

use App\Enums\FeeFrequency;
use App\Enums\MemberStatus;
use App\Enums\OfficerPosition;
use App\Models\Billing;
use App\Models\Chapter;
use App\Models\District;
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
        $this->call([RolesAndPermissionsSeeder::class, ScheduleOfFeesSeeder::class]);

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

        $sorsogon = District::factory()->create(['name' => 'Sorsogon Eagles District', 'code' => 'SED']);
        $albay = District::factory()->create(['name' => 'Albay Eagles District', 'code' => 'AED']);

        $chapter = Chapter::factory()->for($sorsogon)->create(['name' => 'Alpha Eagles Club', 'code' => 'ALPHA', 'location' => 'Sorsogon City']);
        $beta = Chapter::factory()->for($sorsogon)->create(['name' => 'Beta Eagles Club', 'code' => 'BETA', 'location' => 'Bulan']);
        $gamma = Chapter::factory()->for($albay)->create(['name' => 'Gamma Eagles Club', 'code' => 'GAMMA', 'location' => 'Legazpi City']);

        User::factory()->role(User::ROLE_TREASURER)->atRegion()->create(['name' => 'Regional Treasurer', 'email' => 'regional@example.com']);
        User::factory()->role(User::ROLE_TREASURER)->atDistrict($sorsogon)->create(['name' => 'District Treasurer', 'email' => 'district@example.com']);
        User::factory()->role(User::ROLE_TREASURER)->atClub($chapter)->create(['name' => 'Club Treasurer', 'email' => 'treasurer@example.com']);
        User::factory()->role(User::ROLE_SECRETARY)->atClub($chapter)->create(['name' => 'Club Secretary', 'email' => 'secretary@example.com']);

        $monthly = FeeType::factory()->create(['name' => 'Monthly Dues', 'code' => 'DUES', 'amount' => 20000, 'district_share' => 3000, 'region_share' => 2000, 'frequency' => FeeFrequency::Monthly]);
        FeeType::factory()->create(['name' => 'Annual Membership Fee', 'code' => 'ANNUAL', 'amount' => 100000, 'district_share' => 30000, 'region_share' => 20000, 'frequency' => FeeFrequency::Annual]);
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

        foreach ([$beta, $gamma] as $index => $club) {
            Member::factory()
                ->count(8)
                ->sequence(fn ($sequence) => ['member_no' => sprintf('BER-2026-%04d', 26 + ($index * 8) + $sequence->index)])
                ->create(['chapter_id' => $club->id]);
        }

        Setting::put('sequence.member.'.now()->format('Y'), '41');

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
                ...$monthly->sharesFor($monthly->amount),
                'due_date' => $month->endOfMonth()->toDateString(),
            ]);
        }
    }
}
