<?php

namespace App\Actions\Billing;

use App\Enums\BillingStatus;
use App\Enums\MemberStatus;
use App\Models\Billing;
use App\Models\BillingItem;
use App\Models\FeeType;
use App\Models\Member;
use App\Models\User;
use App\Services\AuditLogger;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Bills every active member for a fee type and period. Running it twice for the same period is harmless.
 */
class GenerateBillingsAction
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @return int Number of billings created.
     */
    public function handle(
        FeeType $feeType,
        string $periodLabel,
        ?CarbonInterface $dueDate = null,
        ?int $chapterId = null,
        ?User $generatedBy = null,
    ): int {
        $created = 0;
        $now = now();

        Member::query()
            ->where('status', MemberStatus::Active)
            ->when($chapterId, fn ($query) => $query->where('chapter_id', $chapterId))
            ->select('id')
            ->chunkById(500, function (Collection $members) use ($feeType, $periodLabel, $dueDate, $generatedBy, $now, &$created): void {
                $alreadyBilled = Billing::query()
                    ->where('fee_type_id', $feeType->id)
                    ->where('period_label', $periodLabel)
                    ->whereIn('member_id', $members->pluck('id'))
                    ->pluck('member_id')
                    ->all();

                $rows = $members
                    ->reject(fn (Member $member): bool => in_array($member->id, $alreadyBilled, true))
                    ->map(fn (Member $member): array => [
                        'reference_no' => Billing::newReferenceNo(),
                        'member_id' => $member->id,
                        'fee_type_id' => $feeType->id,
                        'description' => $feeType->name,
                        'period_label' => $periodLabel,
                        'amount' => $feeType->amount,
                        'amount_paid' => 0,
                        ...$feeType->sharesFor($feeType->amount),
                        'due_date' => $dueDate?->toDateString(),
                        'status' => BillingStatus::Unpaid->value,
                        'generated_by' => $generatedBy?->id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ])
                    ->values()
                    ->all();

                if ($rows !== []) {
                    Billing::query()->insert($rows);
                    $created += count($rows);
                    $this->copyItems($feeType, $periodLabel, array_column($rows, 'member_id'), $now);
                }
            });

        $this->audit->log(
            'billings_generated',
            $feeType,
            "{$created} billing(s) generated for {$feeType->name} ({$periodLabel})",
            null,
            ['fee_type_id' => $feeType->id, 'period_label' => $periodLabel, 'chapter_id' => $chapterId, 'count' => $created],
            $generatedBy?->id,
        );

        return $created;
    }

    /**
     * Copy the fee's line items onto the billings just inserted for these members.
     *
     * @param  list<int>  $memberIds
     */
    private function copyItems(FeeType $feeType, string $periodLabel, array $memberIds, CarbonInterface $now): void
    {
        $items = $feeType->billingItemsFor($feeType->amount);

        if ($items === []) {
            return;
        }

        $billingIds = Billing::query()
            ->withoutGlobalScopes()
            ->where('fee_type_id', $feeType->id)
            ->where('period_label', $periodLabel)
            ->whereIn('member_id', $memberIds)
            ->pluck('id');

        $rows = [];

        foreach ($billingIds as $billingId) {
            foreach ($items as $item) {
                $rows[] = [...$item, 'billing_id' => $billingId, 'created_at' => $now, 'updated_at' => $now];
            }
        }

        foreach (array_chunk($rows, 1000) as $chunk) {
            BillingItem::query()->insert($chunk);
        }
    }
}
