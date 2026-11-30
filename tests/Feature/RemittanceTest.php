<?php

use App\Actions\Payment\MarkPaymentPaidAction;
use App\Actions\Payment\RecordManualPaymentAction;
use App\Enums\PaymentMethod;
use App\Enums\RemittanceStatus;
use App\Enums\RemittanceType;
use App\Models\Billing;
use App\Models\Chapter;
use App\Models\District;
use App\Models\FeeType;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Remittance;
use App\Models\User;
use App\Services\RemittanceLedger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A ₱1,000 fee of which ₱300 goes to the district and ₱200 to the region; the club keeps ₱500.
 */
beforeEach(function () {
    Storage::fake('local');
    Mail::fake();

    $this->north = District::factory()->create(['name' => 'North District']);
    $this->south = District::factory()->create(['name' => 'South District']);
    $this->club = Chapter::factory()->for($this->north)->create(['name' => 'Club A']);
    $this->otherClub = Chapter::factory()->for($this->south)->create(['name' => 'Club C']);
    $this->member = Member::factory()->for($this->club)->create();
    $this->feeType = FeeType::factory()->create(['amount' => 100000, 'district_share' => 30000, 'region_share' => 20000]);

    $this->clubTreasurer = clubOfficer(User::ROLE_TREASURER, $this->club);
    $this->districtTreasurer = User::factory()->role(User::ROLE_TREASURER)->atDistrict($this->north)->create();
    $this->regionalTreasurer = staff(User::ROLE_TREASURER);

    $this->bill = fn (?Member $member = null): Billing => Billing::factory()->for($member ?? $this->member)->create([
        'fee_type_id' => $this->feeType->id,
        'amount' => 100000,
        ...$this->feeType->sharesFor(100000),
    ]);

    $this->payCash = fn (Billing $billing, int $amount): Payment => app(RecordManualPaymentAction::class)->handle(
        $billing->member,
        [$billing->id => $amount],
        PaymentMethod::Cash,
        $this->clubTreasurer,
        now()->subHour(),
    );

    $this->payOnline = function (Billing $billing): Payment {
        $payment = Payment::factory()->pendingOnline()->for($billing->member)->create(['amount' => $billing->balance]);
        $payment->items()->create(['billing_id' => $billing->id, 'amount' => $billing->balance]);

        return app(MarkPaymentPaidAction::class)->handle($payment, PaymentMethod::GCash);
    };

    $this->submit = fn (User $sender, RemittanceType $type, array $extra = []) => $this->actingAs($sender)->post(route('remittances.store'), [
        'type' => $type->value,
        'period_to' => now()->toDateString(),
        'remitted_on' => now()->toDateString(),
        'payment_ids' => Payment::query()->withoutGlobalScopes()->pluck('id')->all(),
        ...$extra,
    ]);
});

describe('shares', function () {
    it('records the district and regional shares when a payment settles', function () {
        $payment = ($this->payCash)(($this->bill)(), 100000);

        expect($payment->items()->sole())
            ->district_share->toBe(30000)
            ->region_share->toBe(20000);
    });

    it('splits shares of partial payments so they add up exactly', function () {
        $billing = ($this->bill)();

        foreach ([33333, 33333, 33334] as $amount) {
            ($this->payCash)($billing->fresh(), $amount);
        }

        $items = $billing->paymentItems()->get();
        expect($items->sum('district_share'))->toBe(30000)
            ->and($items->sum('region_share'))->toBe(20000)
            ->and($items->first()->district_share)->toBe(9999);
    });

    it('copies fee type shares onto generated billings', function () {
        $this->actingAs($this->clubTreasurer)->post(route('billings.generate'), [
            'fee_type_id' => $this->feeType->id,
            'period_label' => '2026-11',
        ]);

        expect(Billing::query()->withoutGlobalScopes()->sole())
            ->district_share->toBe(30000)
            ->region_share->toBe(20000);
    });

    it('scales the shares of a billing issued at a custom amount', function () {
        $this->actingAs($this->clubTreasurer)->post(route('billings.store'), [
            'member_id' => $this->member->id,
            'fee_type_id' => $this->feeType->id,
            'description' => 'Half-year dues',
            'amount' => '500',
        ])->assertSessionHasNoErrors();

        expect(Billing::query()->withoutGlobalScopes()->sole())
            ->district_share->toBe(15000)
            ->region_share->toBe(10000);
    });

    it('takes shares only from line items, never from typed-in share fields', function () {
        $this->actingAs(staff(User::ROLE_TREASURER))->post(route('fee-types.store'), [
            'name' => 'Assessment', 'code' => 'ASSESS', 'amount' => '100', 'frequency' => 'annual',
            'district_share' => '60', 'region_share' => '50',
        ])->assertSessionHasNoErrors();

        expect(FeeType::query()->where('code', 'ASSESS')->sole())
            ->amount->toBe(10000)
            ->district_share->toBe(0)
            ->region_share->toBe(0);
    });
});

describe('cash: club to district to region', function () {
    it('lets the club treasurer remit the district and regional shares', function () {
        ($this->payCash)(($this->bill)(), 100000);

        $this->actingAs($this->clubTreasurer)
            ->get(route('remittances.create', ['type' => RemittanceType::ClubToDistrict->value]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('total', 50000)
                ->where('receiver', 'North District')
                ->has('payments', 1));

        ($this->submit)($this->clubTreasurer, RemittanceType::ClubToDistrict, [
            'transfer_reference' => 'GCASH-123',
            'proof' => UploadedFile::fake()->image('receipt.jpg'),
        ])->assertSessionHasNoErrors();

        $remittance = Remittance::query()->withoutGlobalScopes()->sole();
        expect($remittance)
            ->amount->toBe(50000)
            ->status->toBe(RemittanceStatus::Submitted)
            ->chapter_id->toBe($this->club->id)
            ->district_id->toBe($this->north->id);
        Storage::disk('local')->assertExists($remittance->proof_path);
    });

    it('does not let the same payment be remitted twice', function () {
        ($this->payCash)(($this->bill)(), 100000);

        ($this->submit)($this->clubTreasurer, RemittanceType::ClubToDistrict)->assertSessionHasNoErrors();
        ($this->submit)($this->clubTreasurer, RemittanceType::ClubToDistrict)->assertSessionHasErrors('payment_ids');

        expect(Remittance::query()->withoutGlobalScopes()->count())->toBe(1);
    });

    it('lets the district forward the regional share only after confirming receipt', function () {
        ($this->payCash)(($this->bill)(), 100000);
        ($this->submit)($this->clubTreasurer, RemittanceType::ClubToDistrict);
        $remittance = Remittance::query()->withoutGlobalScopes()->sole();

        ($this->submit)($this->districtTreasurer, RemittanceType::DistrictToRegion)->assertSessionHasErrors('payment_ids');

        $this->actingAs($this->districtTreasurer)->post(route('remittances.confirm', $remittance))->assertSessionHasNoErrors();
        expect($remittance->fresh()->status)->toBe(RemittanceStatus::Confirmed);

        ($this->submit)($this->districtTreasurer, RemittanceType::DistrictToRegion)->assertSessionHasNoErrors();
        $forwarded = Remittance::query()->withoutGlobalScopes()->where('type', RemittanceType::DistrictToRegion)->sole();
        expect($forwarded->amount)->toBe(20000);

        $this->actingAs($this->regionalTreasurer)->post(route('remittances.confirm', $forwarded))->assertSessionHasNoErrors();
        expect($forwarded->fresh()->status)->toBe(RemittanceStatus::Confirmed);
    });

    it('releases the payments of a rejected remittance so they can be remitted again', function () {
        ($this->payCash)(($this->bill)(), 100000);
        ($this->submit)($this->clubTreasurer, RemittanceType::ClubToDistrict);
        $remittance = Remittance::query()->withoutGlobalScopes()->sole();

        $this->actingAs($this->districtTreasurer)
            ->post(route('remittances.reject', $remittance), ['reason' => 'Amount not received'])
            ->assertSessionHasNoErrors();

        expect($remittance->fresh())->status->toBe(RemittanceStatus::Rejected)->decision_note->toBe('Amount not received');
        ($this->submit)($this->clubTreasurer, RemittanceType::ClubToDistrict)->assertSessionHasNoErrors();
        expect(Remittance::query()->withoutGlobalScopes()->count())->toBe(2);
    });

    it('lets only the sender cancel and only the receiver confirm', function () {
        ($this->payCash)(($this->bill)(), 100000);
        ($this->submit)($this->clubTreasurer, RemittanceType::ClubToDistrict);
        $remittance = Remittance::query()->withoutGlobalScopes()->sole();

        $this->actingAs($this->clubTreasurer)->post(route('remittances.confirm', $remittance))->assertForbidden();
        $this->actingAs($this->districtTreasurer)->post(route('remittances.cancel', $remittance), ['reason' => 'Not mine to cancel'])->assertForbidden();
        $this->actingAs(staff())->post(route('remittances.confirm', $remittance))->assertForbidden();

        $this->actingAs($this->clubTreasurer)
            ->post(route('remittances.cancel', $remittance), ['reason' => 'Wrong period'])
            ->assertSessionHasNoErrors();
        expect($remittance->fresh()->status)->toBe(RemittanceStatus::Cancelled);
    });

    it('hides a remittance from another district', function () {
        ($this->payCash)(($this->bill)(), 100000);
        ($this->submit)($this->clubTreasurer, RemittanceType::ClubToDistrict);
        $remittance = Remittance::query()->withoutGlobalScopes()->sole();
        $southTreasurer = User::factory()->role(User::ROLE_TREASURER)->atDistrict($this->south)->create();

        $this->actingAs($southTreasurer)->get(route('remittances.show', $remittance))->assertNotFound();
        $this->actingAs($southTreasurer)->post(route('remittances.confirm', $remittance))->assertNotFound();
        $this->actingAs($this->regionalTreasurer)->get(route('remittances.show', $remittance))->assertOk();
    });

    it('refuses to void a payment that has been remitted', function () {
        $payment = ($this->payCash)(($this->bill)(), 100000);
        ($this->submit)($this->clubTreasurer, RemittanceType::ClubToDistrict);

        $this->actingAs($this->clubTreasurer)
            ->post(route('payments.void', $payment), ['reason' => 'Bounced deposit'])
            ->assertSessionHasErrors('reason');
    });

    it('rejects a submission when the reviewed payments are no longer eligible', function () {
        ($this->payCash)(($this->bill)(), 100000);

        ($this->submit)($this->clubTreasurer, RemittanceType::ClubToDistrict, ['payment_ids' => [999999]])
            ->assertSessionHasErrors('payment_ids');
    });

    it('lets only the sending level create a remittance', function () {
        $this->actingAs($this->districtTreasurer)
            ->get(route('remittances.create', ['type' => RemittanceType::ClubToDistrict->value]))
            ->assertForbidden();
        $this->actingAs(staff())
            ->get(route('remittances.create', ['type' => RemittanceType::ClubToDistrict->value]))
            ->assertForbidden();
    });
});

describe('online: region to district to club', function () {
    it('passes the district and club shares of online payments down the chain', function () {
        ($this->payOnline)(($this->bill)());

        $this->actingAs($this->regionalTreasurer)
            ->get(route('remittances.create', ['type' => RemittanceType::RegionToDistrict->value, 'counterparty_id' => $this->north->id]))
            ->assertInertia(fn (Assert $page) => $page->where('total', 80000)->where('receiver', 'North District'));

        ($this->submit)($this->regionalTreasurer, RemittanceType::RegionToDistrict, ['counterparty_id' => $this->north->id])
            ->assertSessionHasNoErrors();
        $down = Remittance::query()->withoutGlobalScopes()->sole();
        $this->actingAs($this->districtTreasurer)->post(route('remittances.confirm', $down))->assertSessionHasNoErrors();

        ($this->submit)($this->districtTreasurer, RemittanceType::DistrictToClub, ['counterparty_id' => $this->club->id])
            ->assertSessionHasNoErrors();
        $toClub = Remittance::query()->withoutGlobalScopes()->where('type', RemittanceType::DistrictToClub)->sole();
        expect($toClub)->amount->toBe(50000)->chapter_id->toBe($this->club->id);

        $this->actingAs($this->clubTreasurer)->post(route('remittances.confirm', $toClub))->assertSessionHasNoErrors();
    });

    it('does not mix online payments into cash remittances', function () {
        ($this->payOnline)(($this->bill)());

        $this->actingAs($this->clubTreasurer)
            ->get(route('remittances.create', ['type' => RemittanceType::ClubToDistrict->value]))
            ->assertInertia(fn (Assert $page) => $page->where('total', 0)->has('payments', 0));
    });
});

describe('overview and reports', function () {
    it('shows each sender what they still have to remit', function () {
        ($this->payCash)(($this->bill)(), 100000);
        ($this->payOnline)(($this->bill)());

        $this->actingAs($this->clubTreasurer)->get(route('remittances.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps(fn (Assert $reload) => $reload
                    ->has('pending', 1)
                    ->where('pending.0.type', RemittanceType::ClubToDistrict->value)
                    ->where('pending.0.amount', 50000)));

        $this->actingAs($this->regionalTreasurer)->get(route('remittances.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps(fn (Assert $reload) => $reload
                    ->has('pending', 1)
                    ->where('pending.0.counterparty', 'North District')
                    ->where('pending.0.amount', 80000)));
    });

    it('counts remittances awaiting the receiver\'s confirmation', function () {
        ($this->payCash)(($this->bill)(), 100000);
        ($this->submit)($this->clubTreasurer, RemittanceType::ClubToDistrict);

        $this->actingAs($this->districtTreasurer)->get(route('remittances.index', ['box' => 'incoming']))
            ->assertInertia(fn (Assert $page) => $page->where('awaitingConfirmation', 1)->has('remittances.data', 1));
        $this->actingAs($this->clubTreasurer)->get(route('remittances.index', ['box' => 'incoming']))
            ->assertInertia(fn (Assert $page) => $page->where('awaitingConfirmation', 0)->has('remittances.data', 0));
    });

    it('reconciles owed, remitted, and pending shares per club', function () {
        ($this->payCash)(($this->bill)(), 100000);
        ($this->payCash)(($this->bill)(), 100000);
        ($this->payOnline)(($this->bill)());

        $first = Payment::query()->withoutGlobalScopes()->orderBy('id')->value('id');
        ($this->submit)($this->clubTreasurer, RemittanceType::ClubToDistrict, ['payment_ids' => [$first]])->assertSessionHasNoErrors();

        $this->actingAs($this->regionalTreasurer)
            ->get(route('reports.show', ['remittance-status', 'chapter_id' => $this->club->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('rows.data', 1)
                ->where('rows.data.0.cash_collected', 200000)
                ->where('rows.data.0.owed_up', 100000)
                ->where('rows.data.0.pending_up', 50000)
                ->where('rows.data.0.remitted_up', 0)
                ->where('rows.data.0.unremitted_up', 50000)
                ->where('rows.data.0.online_collected', 100000)
                ->where('rows.data.0.owed_down', 50000));
    });

    it('lets the receiver download the proof of transfer', function () {
        ($this->payCash)(($this->bill)(), 100000);
        ($this->submit)($this->clubTreasurer, RemittanceType::ClubToDistrict, ['proof' => UploadedFile::fake()->create('deposit.pdf', 10, 'application/pdf')]);
        $remittance = Remittance::query()->withoutGlobalScopes()->sole();

        $this->actingAs($this->districtTreasurer)->get(route('remittances.proof', $remittance))->assertOk()->assertDownload();
    });
});

it('keeps a payment on the collecting club\'s remittance after the member transfers', function () {
    $payment = ($this->payCash)(($this->bill)(), 100000);
    $newClub = Chapter::factory()->for($this->north)->create();
    $this->member->update(['chapter_id' => $newClub->id]);
    $ledger = app(RemittanceLedger::class);

    expect($ledger->eligiblePayments(RemittanceType::ClubToDistrict, $this->north, $this->club, null, now())->pluck('id'))
        ->toContain($payment->id)
        ->and($ledger->eligiblePayments(RemittanceType::ClubToDistrict, $this->north, $newClub, null, now())->pluck('id'))
        ->not->toContain($payment->id);
});
