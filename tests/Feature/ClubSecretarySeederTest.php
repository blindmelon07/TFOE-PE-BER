<?php

use App\Enums\JurisdictionLevel;
use App\Models\Chapter;
use App\Models\User;
use Database\Seeders\ClubSecretarySeeder;
use Illuminate\Support\Facades\Artisan;

it('creates a secretary for each active club who can manage only that club', function () {
    $bulan = Chapter::factory()->create(['code' => 'BULAN']);
    $yraga = Chapter::factory()->create(['code' => 'YRAGA-JR']);
    Chapter::factory()->create(['is_active' => false]);

    $this->seed(ClubSecretarySeeder::class);

    expect(User::query()->pluck('username')->all())->toEqualCanonicalizing(['sec.bulan', 'sec.yraga-jr']);

    $secretary = User::query()->where('username', 'sec.bulan')->sole();
    expect($secretary)
        ->level->toBe(JurisdictionLevel::Club)
        ->is_active->toBeTrue()
        ->and($secretary->manageableChapterIds())->toBe([$bulan->id])
        ->and($secretary->can('members.manage'))->toBeTrue();
});

it('prints a starting password that signs in and must be changed first', function () {
    Chapter::factory()->create(['code' => 'BULAN']);

    Artisan::call('db:seed', ['--class' => ClubSecretarySeeder::class, '--force' => true]);
    preg_match('/sec\.bulan\s*\|\s*(\S+)/', Artisan::output(), $matches);

    $this->post(route('login'), ['login' => 'sec.bulan', 'password' => $matches[1]]);

    $this->assertAuthenticatedAs(User::query()->where('username', 'sec.bulan')->sole());
    $this->get(route('dashboard'))->assertRedirect(route('password.change'));
});

it('leaves clubs that already have a secretary untouched', function () {
    $club = Chapter::factory()->create();
    $existing = User::factory()->role(User::ROLE_SECRETARY)->atClub($club)->create();
    Chapter::factory()->create(['code' => 'BULAN']);

    $this->seed(ClubSecretarySeeder::class);
    $seededPassword = User::query()->where('username', 'sec.bulan')->sole()->password;
    $this->seed(ClubSecretarySeeder::class);

    expect(User::query()->count())->toBe(2)
        ->and(User::query()->where('username', 'sec.bulan')->sole()->password)->toBe($seededPassword)
        ->and($existing->fresh()->password)->toBe($existing->password);
});

it('picks another username when the usual one is taken', function () {
    User::factory()->create(['username' => 'sec.bulan']);
    Chapter::factory()->create(['code' => 'BULAN']);

    $this->seed(ClubSecretarySeeder::class);

    expect(User::query()->where('username', 'sec.bulan2')->exists())->toBeTrue();
});
