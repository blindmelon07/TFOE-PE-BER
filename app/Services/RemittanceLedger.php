<?php

namespace App\Services;

use App\Enums\JurisdictionLevel;
use App\Enums\PaymentStatus;
use App\Enums\RemittanceStatus;
use App\Enums\RemittanceType;
use App\Models\Chapter;
use App\Models\District;
use App\Models\Member;
use App\Models\Payment;
use App\Models\PaymentItem;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Validation\ValidationException;

/**
 * Works out which payments still have to be remitted on each leg, and between which parties.
 *
 * Queries here bypass the jurisdiction scopes on purpose: callers authorize the sender first, and the
 * parties (district and club) passed in already limit the payments.
 */
class RemittanceLedger
{
    /**
     * Paid payments whose share for this leg has not been remitted yet, oldest first.
     * Each payment carries a `share_amount` attribute: the centavos this leg covers.
     *
     * @return Collection<int, Payment>
     */
    public function eligiblePayments(
        RemittanceType $type,
        ?District $district,
        ?Chapter $chapter,
        ?CarbonInterface $from,
        CarbonInterface $to,
    ): Collection {
        return Payment::query()
            ->withoutGlobalScope(Payment::JURISDICTION_SCOPE)
            ->with([
                'member' => fn ($query) => $query->withoutGlobalScope(Member::JURISDICTION_SCOPE)
                    ->select('id', 'member_no', 'first_name', 'last_name', 'middle_name', 'suffix', 'chapter_id'),
                'member.chapter' => fn ($query) => $query->withoutGlobalScope(Chapter::JURISDICTION_SCOPE)->select('id', 'name'),
            ])
            ->select('payments.*')
            ->selectSub(
                PaymentItem::query()
                    ->selectRaw("COALESCE(SUM({$type->shareExpression()}), 0)")
                    ->whereColumn('payment_items.payment_id', 'payments.id'),
                'share_amount',
            )
            ->where('payments.status', PaymentStatus::Paid)
            ->where(function ($query) use ($type): void {
                foreach ($type->channels() as $channel) {
                    $query->orWhere(fn ($query) => $query
                        ->where('payments.channel', $channel)
                        ->when($type->prerequisiteFor($channel), fn ($query, RemittanceType $prerequisite) => $this->whereLegConfirmed($query, $prerequisite)));
                }
            })
            ->where('payments.paid_at', '<=', $to->endOfDay())
            ->when($from, fn ($query, CarbonInterface $from) => $query->where('payments.paid_at', '>=', $from->startOfDay()))
            // Each payment belongs to the club that collected it, even if the member has since transferred.
            ->when($district, fn ($query, District $district) => $query->whereIn('payments.chapter_id', fn (QueryBuilder $chapters) => $chapters
                ->select('chapters.id')
                ->from('chapters')
                ->where('chapters.district_id', $district->id)
                ->when($chapter, fn (QueryBuilder $query, Chapter $chapter) => $query->where('chapters.id', $chapter->id))))
            ->whereNotExists(fn (QueryBuilder $links) => $links
                ->selectRaw('1')
                ->from('remittance_payment')
                ->whereColumn('remittance_payment.payment_id', 'payments.id')
                ->where('remittance_payment.type', $type->value)
                ->where('remittance_payment.active', true))
            ->orderBy('payments.paid_at')
            ->orderBy('payments.id')
            ->get()
            ->filter(fn (Payment $payment): bool => (int) $payment->getAttribute('share_amount') > 0)
            ->values();
    }

    /**
     * Limit payments to those whose share on the given leg has been confirmed as received.
     *
     * @template TQuery of \Illuminate\Database\Eloquent\Builder<Payment>
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    private function whereLegConfirmed($query, RemittanceType $leg)
    {
        return $query->whereExists(fn (QueryBuilder $links) => $links
            ->selectRaw('1')
            ->from('remittance_payment')
            ->join('remittances', 'remittances.id', '=', 'remittance_payment.remittance_id')
            ->whereColumn('remittance_payment.payment_id', 'payments.id')
            ->where('remittance_payment.type', $leg->value)
            ->where('remittance_payment.active', true)
            ->where('remittances.status', RemittanceStatus::Confirmed->value));
    }

    /**
     * The district and club a sender remits between for a leg (both null for National).
     *
     * @return array{0: District|null, 1: Chapter|null}
     *
     * @throws ValidationException
     */
    public function parties(User $sender, RemittanceType $type, ?int $counterpartyId): array
    {
        return match ($type) {
            RemittanceType::ClubToDistrict => $this->clubAndItsDistrict($sender),
            RemittanceType::DistrictToRegion => [$this->sendersDistrict($sender), null],
            RemittanceType::RegionToNational => [null, null],
            RemittanceType::DistrictToClub => [
                $district = $this->sendersDistrict($sender),
                $this->find(Chapter::query()->withoutGlobalScope(Chapter::JURISDICTION_SCOPE)->where('district_id', $district->id), $counterpartyId, 'club'),
            ],
            RemittanceType::RegionToDistrict => [
                $this->find(District::query()->withoutGlobalScope(District::JURISDICTION_SCOPE), $counterpartyId, 'district'),
                null,
            ],
        };
    }

    /**
     * Unremitted totals for every leg the user sends, one row per receiving party.
     *
     * @return list<array{type: string, type_label: string, description: string, counterparty_id: int|null, counterparty: string, amount: int, count: int}>
     */
    public function pendingFor(User $user): array
    {
        if ($user->level === null) {
            return [];
        }

        $rows = [];

        foreach (RemittanceType::sentBy($user->level) as $type) {
            foreach ($this->counterparties($user, $type) as $counterpartyId) {
                try {
                    [$district, $chapter] = $this->parties($user, $type, $counterpartyId);
                } catch (ValidationException) {
                    continue;
                }

                $payments = $this->eligiblePayments($type, $district, $chapter, null, now());

                if ($payments->isEmpty()) {
                    continue;
                }

                $rows[] = [
                    'type' => $type->value,
                    'type_label' => $type->label(),
                    'description' => $type->description(),
                    'counterparty_id' => $counterpartyId,
                    'counterparty' => match ($type->receiver()) {
                        null => 'National',
                        JurisdictionLevel::Region => 'Region',
                        JurisdictionLevel::District => $district?->name ?? 'District',
                        JurisdictionLevel::Club => $chapter?->name ?? 'Club',
                    },
                    'amount' => (int) $payments->sum(fn (Payment $payment): int => (int) $payment->getAttribute('share_amount')),
                    'count' => $payments->count(),
                ];
            }
        }

        return $rows;
    }

    /**
     * Ids of the parties the user can choose to remit to on a leg (null when there is no choice).
     *
     * @return list<int|null>
     */
    private function counterparties(User $user, RemittanceType $type): array
    {
        return match ($type) {
            RemittanceType::DistrictToClub => Chapter::query()
                ->withoutGlobalScope(Chapter::JURISDICTION_SCOPE)
                ->where('district_id', $user->district_id)
                ->orderBy('name')
                ->pluck('id')
                ->map(fn (mixed $id): int => (int) $id)
                ->all(),
            RemittanceType::RegionToDistrict => District::query()
                ->withoutGlobalScope(District::JURISDICTION_SCOPE)
                ->orderBy('name')
                ->pluck('id')
                ->map(fn (mixed $id): int => (int) $id)
                ->all(),
            default => [null],
        };
    }

    /**
     * @return array{0: District, 1: Chapter}
     *
     * @throws ValidationException
     */
    private function clubAndItsDistrict(User $sender): array
    {
        $chapter = Chapter::query()->withoutGlobalScope(Chapter::JURISDICTION_SCOPE)->with('district')->find($sender->chapter_id);

        if ($chapter === null) {
            throw ValidationException::withMessages(['type' => 'Your account is not assigned to a club.']);
        }

        if ($chapter->district === null) {
            throw ValidationException::withMessages(['type' => "{$chapter->name} is not assigned to a district yet. Ask the regional secretary to set it."]);
        }

        return [$chapter->district, $chapter];
    }

    /**
     * @throws ValidationException
     */
    private function sendersDistrict(User $sender): District
    {
        $district = District::query()->withoutGlobalScope(District::JURISDICTION_SCOPE)->find($sender->district_id);

        if ($district === null) {
            throw ValidationException::withMessages(['type' => 'Your account is not assigned to a district.']);
        }

        return $district;
    }

    /**
     * @template TModel of Chapter|District
     *
     * @param  Builder<TModel>  $query
     * @return TModel
     *
     * @throws ValidationException
     */
    private function find(Builder $query, ?int $id, string $label): Chapter|District
    {
        $model = $id === null ? null : $query->find($id);

        if ($model === null) {
            throw ValidationException::withMessages(['counterparty_id' => "Choose the {$label} to remit to."]);
        }

        return $model;
    }
}
