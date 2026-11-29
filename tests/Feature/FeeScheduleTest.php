<?php

use App\Actions\Payment\MarkPaymentPaidAction;
use App\Actions\Payment\RecordManualPaymentAction;
use App\Enums\PaymentMethod;
use App\Enums\RemittanceStatus;
use App\Enums\RemittanceType;
use App\Enums\ShareAllocation;
use App\Models\Billing;
use App\Models\Chapter;
use App\Models\District;
use App\Models\FeeType;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Remittance;
use App\Models\User;
use Database\Seeders\ScheduleOfFeesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
    Mail::fake();
});

describe('schedule of fees', function () {
    it('loads the national schedule with the printed totals and shares', function (string $code, int $total, int $district, int $region, int $national) {
        $this->seed(ScheduleOfFeesSeeder::class);

        expect(FeeType::query()->where('code', $code)->sole())
            ->amount->toBe($total * 100)
            ->district_share->toBe($district * 100)
            ->region_share->toBe($region * 100)
            ->national_share->toBe($national * 100);
    })->with([
        'new member' => ['NEW-MEMBER', 2500, 100, 100, 2300],
        'renewal of regular member' => ['RENEW-REGULAR', 1500, 100, 100, 1300],
        'recognition of lady eagle' => ['LADY-RECOG', 1900, 100, 100, 1700],
        'renewal of lady eagle' => ['RENEW-LADY', 1300, 100, 100, 1100],
        'magna carta' => ['LADY-MAGNA', 400, 0, 0, 400],
        'junior eagle' => ['JUNIOR', 400, 40, 40, 320],
        'renewal of junior eagle' => ['RENEW-JUNIOR', 250, 40, 40, 170],
    ]);

    it('can be loaded again without duplicating fee types or items', function () {
        $this->seed(ScheduleOfFeesSeeder::class);
        $this->seed(ScheduleOfFeesSeeder::class);

        expect(FeeType::query()->count())->toBe(7)
            ->and(FeeType::query()->where('code', 'NEW-MEMBER')->sole()->items()->count())->toBe(13);
    });
});

describe('itemized fee types', function () {
    it('totals a fee type from its line items', function () {
        $this->actingAs(staff(User::ROLE_TREASURER))->post(route('fee-types.store'), [
            'name' => 'Renewal', 'code' => 'RENEW', 'frequency' => 'annual', 'amount' => '1',
            'items' => [
                ['name' => 'National Dues', 'amount' => '600', 'allocation' => 'national'],
                ['name' => 'District Governor', 'amount' => '100', 'allocation' => 'district'],
                ['name' => 'Regional Governor', 'amount' => '100', 'allocation' => 'region'],
                ['name' => 'Club Fund', 'amount' => '50', 'allocation' => 'club'],
                ['name' => '', 'amount' => '', 'allocation' => 'club'],
            ],
        ])->assertSessionHasNoErrors();

        $feeType = FeeType::query()->sole();
        expect($feeType)
            ->amount->toBe(85000)
            ->national_share->toBe(60000)
            ->district_share->toBe(10000)
            ->region_share->toBe(10000)
            ->and($feeType->items()->pluck('name')->all())->toBe(['National Dues', 'District Governor', 'Regional Governor', 'Club Fund']);
    });

    it('requires each line item to say who it goes to', function () {
        $this->actingAs(staff(User::ROLE_TREASURER))->post(route('fee-types.store'), [
            'name' => 'Renewal', 'code' => 'RENEW', 'frequency' => 'annual', 'amount' => '1',
            'items' => [['name' => 'National Dues', 'amount' => '600', 'allocation' => '']],
        ])->assertSessionHasErrors('items.0.allocation');
    });

    it('copies the line items onto generated billings', function () {
        $this->seed(ScheduleOfFeesSeeder::class);
        $chapter = Chapter::factory()->create();
        Member::factory()->count(2)->for($chapter)->create();
        $feeType = FeeType::query()->where('code', 'RENEW-REGULAR')->sole();

        $this->actingAs(clubOfficer(User::ROLE_TREASURER, $chapter))
            ->post(route('billings.generate'), ['fee_type_id' => $feeType->id, 'period_label' => '2026'])
            ->assertSessionHasNoErrors();

        $billing = Billing::query()->withoutGlobalScopes()->first();
        expect(Billing::query()->withoutGlobalScopes()->count())->toBe(2)
            ->and($billing->national_share)->toBe(130000)
            ->and($billing->items()->count())->toBe(9)
            ->and($billing->items()->sum('amount'))->toBe($billing->amount)
            ->and($billing->items()->first()->allocation)->toBe(ShareAllocation::National);
    });

    it('shows the breakdown of a billing in the member portal', function () {
        $this->seed(ScheduleOfFeesSeeder::class);
        $member = portalMember();
        $feeType = FeeType::query()->where('code', 'RENEW-JUNIOR')->sole();
        $billing = Billing::factory()->for($member)->create(['fee_type_id' => $feeType->id, 'amount' => $feeType->amount, ...$feeType->sharesFor($feeType->amount)]);
        $billing->items()->createMany($feeType->billingItemsFor($feeType->amount));

        $this->actingAs($member->user)->get(route('portal.billings.index'))
            ->assertInertia(fn (Assert $page) => $page->where('outstanding.0.items.0.name', 'ID')->has('outstanding.0.items', 4));
    });
});

describe('national remittances', function () {
    beforeEach(function () {
        $this->seed(ScheduleOfFeesSeeder::class);
        $this->district = District::factory()->create();
        $this->club = Chapter::factory()->for($this->district)->create();
        $this->member = Member::factory()->for($this->club)->create();
        $this->clubTreasurer = clubOfficer(User::ROLE_TREASURER, $this->club);
        $this->districtTreasurer = User::factory()->role(User::ROLE_TREASURER)->atDistrict($this->district)->create();
        $this->regionalTreasurer = staff(User::ROLE_TREASURER);

        $feeType = FeeType::query()->where('code', 'RENEW-REGULAR')->sole();
        $this->billing = Billing::factory()->for($this->member)->create([
            'fee_type_id' => $feeType->id, 'amount' => $feeType->amount, ...$feeType->sharesFor($feeType->amount),
        ]);

        $this->submit = fn (User $sender, RemittanceType $type, array $extra = []) => $this->actingAs($sender)->post(route('remittances.store'), [
            'type' => $type->value,
            'period_to' => now()->toDateString(),
            'remitted_on' => now()->toDateString(),
            'payment_ids' => Payment::query()->withoutGlobalScopes()->pluck('id')->all(),
            ...$extra,
        ]);
        $this->confirmLast = fn (User $receiver) => $this->actingAs($receiver)
            ->post(route('remittances.confirm', Remittance::query()->withoutGlobalScopes()->latest('id')->first()))
            ->assertSessionHasNoErrors();
    });

    it('sends the national share of cash payments up through the district and region', function () {
        app(RecordManualPaymentAction::class)->handle($this->member, [$this->billing->id => 150000], PaymentMethod::Cash, $this->clubTreasurer, now()->subHour());

        ($this->submit)($this->clubTreasurer, RemittanceType::ClubToDistrict)->assertSessionHasNoErrors();
        expect(Remittance::query()->withoutGlobalScopes()->latest('id')->value('amount'))->toBe(150000);
        ($this->confirmLast)($this->districtTreasurer);

        ($this->submit)($this->districtTreasurer, RemittanceType::DistrictToRegion)->assertSessionHasNoErrors();
        expect(Remittance::query()->withoutGlobalScopes()->latest('id')->value('amount'))->toBe(140000);

        // The region cannot forward money it has not confirmed receiving.
        ($this->submit)($this->regionalTreasurer, RemittanceType::RegionToNational, ['proof' => UploadedFile::fake()->image('slip.jpg')])
            ->assertSessionHasErrors('payment_ids');

        ($this->confirmLast)($this->regionalTreasurer);

        ($this->submit)($this->regionalTreasurer, RemittanceType::RegionToNational, ['proof' => UploadedFile::fake()->image('slip.jpg')])
            ->assertSessionHasNoErrors();

        $toNational = Remittance::query()->withoutGlobalScopes()->latest('id')->first();
        expect($toNational)
            ->amount->toBe(130000)
            ->district_id->toBeNull()
            ->status->toBe(RemittanceStatus::Confirmed)
            ->decided_by->toBe($this->regionalTreasurer->id)
            ->and($toNational->receiverName())->toBe('National');
    });

    it('lets the region send the national share of online payments straight away', function () {
        $payment = Payment::factory()->pendingOnline()->for($this->member)->create(['amount' => 150000]);
        $payment->items()->create(['billing_id' => $this->billing->id, 'amount' => 150000]);
        app(MarkPaymentPaidAction::class)->handle($payment, PaymentMethod::GCash);

        $this->actingAs($this->regionalTreasurer)
            ->get(route('remittances.create', ['type' => RemittanceType::RegionToNational->value]))
            ->assertInertia(fn (Assert $page) => $page->where('total', 130000)->where('receiver', 'National')->where('receiverIsExternal', true));

        $this->actingAs($this->regionalTreasurer)
            ->get(route('remittances.create', ['type' => RemittanceType::RegionToDistrict->value, 'counterparty_id' => $this->district->id]))
            ->assertInertia(fn (Assert $page) => $page->where('total', 10000));
    });

    it('requires proof of deposit for a remittance to National', function () {
        app(RecordManualPaymentAction::class)->handle($this->member, [$this->billing->id => 150000], PaymentMethod::Cash, $this->clubTreasurer, now()->subHour());

        ($this->submit)($this->regionalTreasurer, RemittanceType::RegionToNational)->assertSessionHasErrors('proof');
    });
});
