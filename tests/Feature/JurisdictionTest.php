<?php

use App\Enums\JurisdictionLevel;
use App\Enums\MemberStatus;
use App\Models\AuditLog;
use App\Models\Billing;
use App\Models\Chapter;
use App\Models\District;
use App\Models\FeeType;
use App\Models\GeneratedDocument;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Two districts: North has clubs A and B, South has club C. One member in each club.
 */
beforeEach(function () {
    $this->north = District::factory()->create(['name' => 'North District']);
    $this->south = District::factory()->create(['name' => 'South District']);
    $this->clubA = Chapter::factory()->for($this->north)->create(['name' => 'Club A']);
    $this->clubB = Chapter::factory()->for($this->north)->create(['name' => 'Club B']);
    $this->clubC = Chapter::factory()->for($this->south)->create(['name' => 'Club C']);
    $this->memberA = Member::factory()->withStatus(MemberStatus::Active)->for($this->clubA)->create();
    $this->memberB = Member::factory()->withStatus(MemberStatus::Active)->for($this->clubB)->create();
    $this->memberC = Member::factory()->withStatus(MemberStatus::Active)->for($this->clubC)->create();
});

describe('visibility', function () {
    it('shows each level only the members in its jurisdiction', function (callable $makeUser, array $expected) {
        $user = $makeUser($this);

        $this->actingAs($user)
            ->get(route('members.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('members.data', fn ($members) => collect($members)->pluck('id')->sort()->values()->all()
                    === collect($expected)->map(fn (string $key) => $this->{$key}->id)->sort()->values()->all()));
    })->with([
        'regional' => [fn ($test) => staff(User::ROLE_SECRETARY), ['memberA', 'memberB', 'memberC']],
        'district' => [fn ($test) => User::factory()->role(User::ROLE_SECRETARY)->atDistrict($test->north)->create(), ['memberA', 'memberB']],
        'club' => [fn ($test) => clubOfficer(User::ROLE_SECRETARY, $test->clubA), ['memberA']],
        'unassigned officer' => [fn ($test) => User::factory()->role(User::ROLE_SECRETARY)->create(), []],
        'admin' => [fn ($test) => staff(), ['memberA', 'memberB', 'memberC']],
    ]);

    it('returns not found for records outside the jurisdiction', function () {
        $officer = User::factory()->role(User::ROLE_TREASURER)->atDistrict($this->north)->create();
        $payment = Payment::factory()->for($this->memberC)->create();

        $this->actingAs($officer)->get(route('members.show', $this->memberC))->assertNotFound();
        $this->actingAs($officer)->get(route('payments.show', $payment))->assertNotFound();
        $this->actingAs($officer)->get(route('members.show', $this->memberB))->assertOk();
    });

    it('limits payments, billings, and documents lists to the jurisdiction', function () {
        foreach ([$this->memberA, $this->memberC] as $member) {
            Payment::factory()->for($member)->create();
            Billing::factory()->for($member)->create();
            GeneratedDocument::factory()->for($member)->create();
        }

        $officer = User::factory()->role(User::ROLE_PRESIDENT)->atDistrict($this->north)->create();

        $this->actingAs($officer)->get(route('payments.index'))
            ->assertInertia(fn (Assert $page) => $page->has('payments.data', 1)->where('payments.data.0.member_id', $this->memberA->id));
        $this->actingAs($officer)->get(route('billings.index'))
            ->assertInertia(fn (Assert $page) => $page->has('billings.data', 1));
        $this->actingAs($officer)->get(route('documents.index'))
            ->assertInertia(fn (Assert $page) => $page->has('documents.data', 1));
    });

    it('scopes dashboard totals to the jurisdiction', function () {
        Payment::factory()->for($this->memberA)->create(['amount' => 10000]);
        Payment::factory()->for($this->memberC)->create(['amount' => 99000]);

        $this->actingAs(clubOfficer(User::ROLE_TREASURER, $this->clubA))
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.collections_this_month', 10000)
                ->where('stats.total_members', 1));
    });

    it('keeps the public verification page working for an officer from another club', function () {
        $document = GeneratedDocument::factory()->for($this->memberC)->create();

        $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $this->clubA))
            ->get(route('documents.verify', $document->verification_code))
            ->assertInertia(fn (Assert $page) => $page->where('document.document_no', $document->document_no));
    });
});

describe('write access', function () {
    it('gives regional and district officers view-only access', function (callable $makeUser) {
        $user = $makeUser($this);

        $this->actingAs($user)->get(route('payments.index'))->assertOk();
        $this->actingAs($user)->get(route('payments.create'))->assertForbidden();
        $this->actingAs($user)->post(route('payments.store'), [])->assertForbidden();
        $this->actingAs($user)->post(route('billings.generate'), [])->assertForbidden();
    })->with([
        'regional' => [fn ($test) => staff(User::ROLE_TREASURER)],
        'district' => [fn ($test) => User::factory()->role(User::ROLE_TREASURER)->atDistrict($test->north)->create()],
    ]);

    it('hides write permissions from the frontend for higher levels', function () {
        $this->actingAs(staff(User::ROLE_TREASURER))
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.permissions', fn ($permissions) => collect($permissions)->contains('payments.view')
                    && ! collect($permissions)->contains('payments.record'))
                ->where('auth.jurisdiction', 'Regional'));
    });

    it('stops a club treasurer from recording a payment for another club', function () {
        $billing = Billing::factory()->for($this->memberB)->create();

        $this->actingAs(clubOfficer(User::ROLE_TREASURER, $this->clubA))->post(route('payments.store'), [
            'member_id' => $this->memberB->id,
            'method' => 'cash',
            'paid_at' => now()->format('Y-m-d H:i'),
            'allocations' => [$billing->id => '100'],
        ])->assertSessionHasErrors('member_id');

        expect(Payment::query()->withoutGlobalScopes()->count())->toBe(0);
    });

    it('stops a club secretary from adding a member to another club', function () {
        $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $this->clubA))->post(route('members.store'), [
            'chapter_id' => $this->clubB->id,
            'first_name' => 'Jose',
            'last_name' => 'Rizal',
            'status' => MemberStatus::Active->value,
        ])->assertSessionHasErrors('chapter_id');
    });

    it('stops a club treasurer from billing a member of another club', function () {
        $this->actingAs(clubOfficer(User::ROLE_TREASURER, $this->clubA))->post(route('billings.store'), [
            'member_id' => $this->memberB->id,
            'description' => 'Special assessment',
            'amount' => '100',
        ])->assertSessionHasErrors('member_id');
    });

    it('generates billings only for the club treasurer\'s own club', function () {
        $feeType = FeeType::factory()->create();
        $treasurer = clubOfficer(User::ROLE_TREASURER, $this->clubA);

        $this->actingAs($treasurer)
            ->post(route('billings.generate'), ['fee_type_id' => $feeType->id, 'period_label' => '2026-11'])
            ->assertSessionHasNoErrors();

        $this->actingAs($treasurer)
            ->post(route('billings.generate'), ['fee_type_id' => $feeType->id, 'period_label' => '2026-12', 'chapter_id' => $this->clubB->id])
            ->assertSessionHasErrors('chapter_id');

        expect(Billing::query()->withoutGlobalScopes()->pluck('member_id')->all())->toBe([$this->memberA->id]);
    });

    it('cannot change a record of another club even by id', function () {
        $billing = Billing::factory()->for($this->memberB)->create();

        $this->actingAs(clubOfficer(User::ROLE_TREASURER, $this->clubA))
            ->post(route('billings.waive', $billing), ['reason' => 'Not mine'])
            ->assertNotFound();
    });

    it('reserves region-wide settings for regional officers', function () {
        $this->actingAs(staff(User::ROLE_SECRETARY))->get(route('chapters.index'))->assertOk();
        $this->actingAs(staff(User::ROLE_SECRETARY))->get(route('districts.index'))->assertOk();
        $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $this->clubA))->get(route('chapters.index'))->assertForbidden();
        $this->actingAs(clubOfficer(User::ROLE_PRESIDENT, $this->clubA))->get(route('audit-logs.index'))->assertForbidden();
    });
});

describe('reports', function () {
    beforeEach(function () {
        Payment::factory()->for($this->memberA)->create(['amount' => 10000]);
        Payment::factory()->for($this->memberB)->create(['amount' => 20000]);
        Payment::factory()->for($this->memberC)->create(['amount' => 40000]);
        Billing::factory()->for($this->memberC)->create(['amount' => 5000]);
    });

    it('rolls up collections per club for a regional officer', function () {
        $this->actingAs(staff(User::ROLE_TREASURER))
            ->get(route('reports.show', 'collections-summary'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('rows.data', 3)
                ->where('rows.data.0.club', 'Club A')
                ->where('rows.data.0.collected', 10000)
                ->where('rows.data.2.club', 'Club C')
                ->where('rows.data.2.outstanding', 5000)
                ->where('summary.0.value', 70000));
    });

    it('rolls up collections per district', function () {
        $this->actingAs(staff(User::ROLE_TREASURER))
            ->get(route('reports.show', ['collections-summary', 'group_by' => 'district']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('rows.data', 2)
                ->where('rows.data.0.district', 'North District')
                ->where('rows.data.0.clubs', 2)
                ->where('rows.data.0.collected', 30000)
                ->where('rows.data.0.active_members', 2)
                ->where('rows.data.1.collected', 40000));
    });

    it('limits the rollup to the officer\'s own clubs even when grouped by district', function () {
        $this->actingAs(clubOfficer(User::ROLE_TREASURER, $this->clubA))
            ->get(route('reports.show', ['collections-summary', 'group_by' => 'district']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('rows.data', 1)
                ->where('rows.data.0.clubs', 1)
                ->where('rows.data.0.collected', 10000));
    });

    it('filters the collections report by district', function () {
        $this->actingAs(staff(User::ROLE_TREASURER))
            ->get(route('reports.show', ['collections', 'district_id' => $this->north->id]))
            ->assertInertia(fn (Assert $page) => $page->has('rows.data', 2)->where('summary.0.value', 30000));
    });

    it('offers only the district officer\'s own clubs as report filters', function () {
        $this->actingAs(User::factory()->role(User::ROLE_TREASURER)->atDistrict($this->north)->create())
            ->get(route('reports.show', 'collections'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filterFields', fn ($fields) => collect($fields)->firstWhere('name', 'chapter_id')['options'] === [
                    ['value' => $this->clubA->id, 'label' => 'Club A'],
                    ['value' => $this->clubB->id, 'label' => 'Club B'],
                ]));
    });
});

describe('user management', function () {
    it('assigns a new officer to a district', function () {
        Password::shouldReceive('sendResetLink')->once();

        $this->actingAs(staff())->post(route('users.store'), [
            'name' => 'District Treasurer',
            'email' => 'district@example.com',
            'role' => User::ROLE_TREASURER,
            'level' => JurisdictionLevel::District->value,
            'district_id' => $this->north->id,
            'chapter_id' => $this->clubA->id,
            'is_active' => true,
        ])->assertSessionHasNoErrors();

        expect(User::query()->where('email', 'district@example.com')->sole())
            ->level->toBe(JurisdictionLevel::District)
            ->district_id->toBe($this->north->id)
            ->chapter_id->toBeNull();
    });

    it('requires a level and a club for club officers', function () {
        $admin = staff();

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'No Level', 'email' => 'a@example.com', 'role' => User::ROLE_TREASURER,
        ])->assertSessionHasErrors('level');

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'No Club', 'email' => 'b@example.com', 'role' => User::ROLE_TREASURER, 'level' => JurisdictionLevel::Club->value,
        ])->assertSessionHasErrors('chapter_id');
    });

    it('audits a change of assignment', function () {
        $officer = clubOfficer(User::ROLE_TREASURER, $this->clubA);

        $this->actingAs(staff())->put(route('users.update', $officer), [
            'name' => $officer->name,
            'email' => $officer->email,
            'role' => User::ROLE_TREASURER,
            'level' => JurisdictionLevel::Region->value,
            'is_active' => true,
        ])->assertSessionHasNoErrors();

        expect($officer->fresh()->level)->toBe(JurisdictionLevel::Region)
            ->and(AuditLog::query()->where('event', 'jurisdiction_changed')->value('description'))
            ->toBe("{$officer->email} assignment changed from Club · Club A to Regional");
    });
});
