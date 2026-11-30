<?php

use App\Enums\OfficerPosition;
use App\Enums\TransferStatus;
use App\Models\Billing;
use App\Models\Chapter;
use App\Models\District;
use App\Models\Member;
use App\Models\MemberTransfer;
use App\Models\OfficerTerm;
use App\Models\Payment;
use App\Models\User;

describe('request', function () {
    it('lets the sending club request a transfer without moving the member yet', function () {
        $member = Member::factory()->create();
        $destination = Chapter::factory()->create();

        $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $member->chapter))
            ->post(route('transfers.store', $member), ['to_chapter_id' => $destination->id, 'reason' => 'Moved to Bulan'])
            ->assertSessionHasNoErrors();

        $transfer = MemberTransfer::query()->sole();
        expect($transfer->status)->toBe(TransferStatus::Pending)
            ->and($transfer->from_chapter_id)->toBe($member->chapter_id)
            ->and($transfer->to_chapter_id)->toBe($destination->id)
            ->and($transfer->reason)->toBe('Moved to Bulan')
            ->and($member->fresh()->chapter_id)->not->toBe($destination->id);
    });

    it('moves the member at once when an admin transfers them', function () {
        $member = Member::factory()->create();
        $destination = Chapter::factory()->create();

        $this->actingAs(staff())
            ->post(route('transfers.store', $member), ['to_chapter_id' => $destination->id])
            ->assertRedirect(route('members.show', $member));

        expect(MemberTransfer::query()->sole()->status)->toBe(TransferStatus::Completed)
            ->and($member->fresh()->chapter_id)->toBe($destination->id);
    });

    it('requires good standing', function () {
        $member = Member::factory()->create();
        Billing::factory()->for($member)->overdue(45)->create();

        $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $member->chapter))
            ->post(route('transfers.store', $member), ['to_chapter_id' => Chapter::factory()->create()->id])
            ->assertSessionHasErrors('to_chapter_id');

        expect(MemberTransfer::query()->count())->toBe(0);
    });

    it('allows unpaid billings that are not yet overdue past the grace period', function () {
        $member = Member::factory()->create();
        Billing::factory()->for($member)->create();

        $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $member->chapter))
            ->post(route('transfers.store', $member), ['to_chapter_id' => Chapter::factory()->create()->id])
            ->assertSessionHasNoErrors();
    });

    it('refuses a second transfer while one is pending', function () {
        $member = Member::factory()->create();
        MemberTransfer::factory()->for($member)->create();

        $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $member->chapter))
            ->post(route('transfers.store', $member), ['to_chapter_id' => Chapter::factory()->create()->id])
            ->assertSessionHasErrors(['to_chapter_id' => 'This member already has a transfer awaiting acceptance.']);
    });

    it('refuses a transfer to the same club or an inactive club', function () {
        $member = Member::factory()->create();
        $officer = clubOfficer(User::ROLE_SECRETARY, $member->chapter);

        $this->actingAs($officer)
            ->post(route('transfers.store', $member), ['to_chapter_id' => $member->chapter_id])
            ->assertSessionHasErrors('to_chapter_id');

        $this->actingAs($officer)
            ->post(route('transfers.store', $member), ['to_chapter_id' => Chapter::factory()->create(['is_active' => false])->id])
            ->assertSessionHasErrors('to_chapter_id');
    });

    it('forbids officers outside the sending club', function () {
        $member = Member::factory()->create();
        $destination = Chapter::factory()->create();

        $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $destination))
            ->post(route('transfers.store', $member), ['to_chapter_id' => $destination->id])
            ->assertNotFound();

        $this->actingAs(staff(User::ROLE_SECRETARY))
            ->post(route('transfers.store', $member), ['to_chapter_id' => $destination->id])
            ->assertForbidden();
    });
});

describe('decide', function () {
    it('lets the receiving club accept, moving the member and ending their old officer terms', function () {
        $member = Member::factory()->create();
        $destination = Chapter::factory()->create();
        $term = OfficerTerm::factory()->create([
            'member_id' => $member->id,
            'chapter_id' => $member->chapter_id,
            'position' => OfficerPosition::cases()[0],
            'term_start' => now()->subMonth()->toDateString(),
            'term_end' => null,
        ]);
        $transfer = MemberTransfer::factory()->for($member)->create(['to_chapter_id' => $destination->id]);
        $receiver = clubOfficer(User::ROLE_SECRETARY, $destination);

        $this->actingAs($receiver)
            ->post(route('transfers.accept', $transfer))
            ->assertSessionHasNoErrors();

        expect($transfer->fresh()->status)->toBe(TransferStatus::Completed)
            ->and($transfer->fresh()->decided_by)->toBe($receiver->id)
            ->and($member->fresh()->chapter_id)->toBe($destination->id)
            ->and($term->fresh()->term_end->toDateString())->toBe(now()->toDateString());
    });

    it('re-checks good standing when the receiving club accepts', function () {
        $member = Member::factory()->create();
        $destination = Chapter::factory()->create();
        $transfer = MemberTransfer::factory()->for($member)->create(['to_chapter_id' => $destination->id]);
        Billing::factory()->for($member)->overdue(45)->create();

        $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $destination))
            ->post(route('transfers.accept', $transfer))
            ->assertSessionHasErrors('to_chapter_id');

        expect($member->fresh()->chapter_id)->not->toBe($destination->id);
    });

    it('lets the receiving club decline with a reason', function () {
        $transfer = MemberTransfer::factory()->create();

        $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $transfer->toChapter))
            ->post(route('transfers.decline', $transfer), ['reason' => 'Not a resident'])
            ->assertSessionHasNoErrors();

        expect($transfer->fresh()->status)->toBe(TransferStatus::Declined)
            ->and($transfer->fresh()->decision_note)->toBe('Not a resident');
    });

    it('lets the sending club cancel but not accept', function () {
        $transfer = MemberTransfer::factory()->create();
        $sender = clubOfficer(User::ROLE_SECRETARY, $transfer->fromChapter);

        $this->actingAs($sender)->post(route('transfers.accept', $transfer))->assertForbidden();

        $this->actingAs($sender)
            ->post(route('transfers.cancel', $transfer), ['reason' => 'Requested by mistake'])
            ->assertSessionHasNoErrors();

        expect($transfer->fresh()->status)->toBe(TransferStatus::Cancelled);
    });

    it('refuses to act on a closed transfer', function () {
        $transfer = MemberTransfer::factory()->create(['status' => TransferStatus::Declined]);

        $this->actingAs(staff())
            ->post(route('transfers.accept', $transfer))
            ->assertSessionHasErrors('status');
    });

    it('lets district officers view but not decide', function () {
        $district = District::factory()->create();
        $from = Chapter::factory()->create(['district_id' => $district->id]);
        $transfer = MemberTransfer::factory()->for(Member::factory()->for($from))->create();
        $districtOfficer = User::factory()->role(User::ROLE_SECRETARY)->atDistrict($district)->create();

        $this->actingAs($districtOfficer)
            ->get(route('transfers.index'))
            ->assertInertia(fn ($page) => $page->has('transfers.data', 1)->where('transfers.data.0.can_accept', false));

        $this->actingAs($districtOfficer)->post(route('transfers.accept', $transfer))->assertForbidden();
    });
});

describe('index', function () {
    it('shows a club only transfers in or out of it', function () {
        $club = Chapter::factory()->create();
        MemberTransfer::factory()->for(Member::factory()->for($club))->create();
        MemberTransfer::factory()->create(['to_chapter_id' => $club->id]);
        MemberTransfer::factory()->create();

        $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $club))
            ->get(route('transfers.index'))
            ->assertInertia(fn ($page) => $page->has('transfers.data', 2));

        $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $club))
            ->get(route('transfers.index', ['direction' => 'incoming']))
            ->assertInertia(fn ($page) => $page->has('transfers.data', 1)->where('transfers.data.0.can_accept', true));
    });
});

describe('payments', function () {
    it('pins a payment to the club that collected it', function () {
        $member = Member::factory()->create();
        $payment = Payment::factory()->for($member)->create();

        expect($payment->chapter_id)->toBe($member->chapter_id);
    });

    it('lets the old club keep seeing payments it collected after the member moves', function () {
        $member = Member::factory()->create();
        $oldClub = $member->chapter;
        $payment = Payment::factory()->for($member)->create();
        $member->update(['chapter_id' => Chapter::factory()->create()->id]);

        $this->actingAs(clubOfficer(User::ROLE_TREASURER, $oldClub))
            ->get(route('payments.show', $payment))
            ->assertOk();
    });
});

it('fixes the club when editing a member', function () {
    $member = Member::factory()->create();

    $this->actingAs(staff())->put(route('members.update', $member), [
        ...$member->only(['first_name', 'last_name']),
        'chapter_id' => Chapter::factory()->create()->id,
        'status' => $member->status->value,
    ])->assertSessionHasErrors('chapter_id');
});

it('lists transfers on the member page', function () {
    $member = Member::factory()->create();
    MemberTransfer::factory()->for($member)->create();

    $this->actingAs(staff())->get(route('members.show', $member))
        ->assertInertia(fn ($page) => $page->has('transfers', 1)->where('canTransfer', true));
});
