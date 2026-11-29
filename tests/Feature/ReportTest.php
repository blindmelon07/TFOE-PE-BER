<?php

use App\Enums\MemberStatus;
use App\Enums\PaymentMethod;
use App\Models\Billing;
use App\Models\Chapter;
use App\Models\Member;
use App\Models\Payment;
use App\Models\User;
use App\Reports\AgingReport;
use App\Reports\StatementOfAccountReport;
use Inertia\Testing\AssertableInertia as Assert;
use Maatwebsite\Excel\Facades\Excel;

it('filters the member masterlist by chapter and status', function () {
    $chapter = Chapter::factory()->create();
    Member::factory()->count(2)->create(['chapter_id' => $chapter->id]);
    Member::factory()->withStatus(MemberStatus::Inactive)->create(['chapter_id' => $chapter->id]);
    Member::factory()->create();

    $this->actingAs(staff(User::ROLE_SECRETARY))
        ->get(route('reports.show', ['report' => 'masterlist', 'chapter_id' => $chapter->id, 'status' => 'active']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('reports/show')
            ->has('rows.data', 2)
            ->where('summary.0.value', 2));
});

it('totals collections per payment method within the date range', function () {
    Payment::factory()->create(['amount' => 10000, 'method' => PaymentMethod::Cash, 'paid_at' => now()]);
    Payment::factory()->create(['amount' => 25000, 'method' => PaymentMethod::GCash, 'paid_at' => now()]);
    Payment::factory()->create(['amount' => 99900, 'paid_at' => now()->subYear()]);
    Payment::factory()->pendingOnline()->create(['amount' => 50000]);

    $this->actingAs(staff(User::ROLE_TREASURER))
        ->get(route('reports.show', ['report' => 'collections', 'from' => now()->startOfMonth()->toDateString(), 'to' => now()->toDateString()]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('rows.data', 2)
            ->where('summary.0.label', 'Total collected')
            ->where('summary.0.value', 35000));
});

it('buckets outstanding balances by days overdue', function () {
    $member = Member::factory()->create();
    Billing::factory()->for($member)->create(['amount' => 10000, 'due_date' => now()->addDays(5)]);
    Billing::factory()->for($member)->overdue(10)->create(['amount' => 20000]);
    Billing::factory()->for($member)->overdue(120)->create(['amount' => 40000]);
    Billing::factory()->for($member)->paid()->overdue(200)->create();

    $row = (new AgingReport)->rows()->sole();

    expect($row)->toMatchArray(['current' => 10000, 'd1_30' => 20000, 'd31_60' => 0, 'd90_plus' => 40000, 'total' => 70000]);
});

it('computes a running balance on the statement of account', function () {
    $member = Member::factory()->create();
    Billing::factory()->for($member)->create(['amount' => 50000, 'created_at' => now()->subDays(3)]);
    Payment::factory()->for($member)->create(['amount' => 20000, 'paid_at' => now()->subDay()]);

    $report = new StatementOfAccountReport(['member_id' => $member->id]);

    expect($report->rows()->pluck('balance')->all())->toBe([50000, 30000])
        ->and(collect($report->summary())->firstWhere('label', 'Ending balance')['value'])->toBe(30000);
});

it('downloads a report as an Excel file and audits the export', function () {
    Excel::fake();
    Member::factory()->count(3)->create();

    $this->actingAs(staff(User::ROLE_SECRETARY))
        ->get(route('reports.export', ['report' => 'masterlist', 'format' => 'xlsx']));

    Excel::assertDownloaded('member-masterlist-'.now()->format('Ymd-His').'.xlsx');
    $this->assertDatabaseHas('audit_logs', ['event' => 'report_exported']);
});

it('downloads a report as a PDF', function () {
    Member::factory()->create();

    $this->actingAs(staff())
        ->get(route('reports.export', ['report' => 'masterlist', 'format' => 'pdf']))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

it('requires a member before showing a statement of account', function () {
    $this->actingAs(staff(User::ROLE_TREASURER))
        ->get(route('reports.show', 'statement'))
        ->assertInertia(fn (Assert $page) => $page->where('ready', false)->has('rows.data', 0));
});

it('returns 404 for an unknown report', function () {
    $this->actingAs(staff())->get(route('reports.show', 'nope'))->assertNotFound();
});
