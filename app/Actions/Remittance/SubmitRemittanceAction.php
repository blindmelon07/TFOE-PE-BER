<?php

namespace App\Actions\Remittance;

use App\Enums\RemittanceStatus;
use App\Enums\RemittanceType;
use App\Models\Chapter;
use App\Models\District;
use App\Models\Payment;
use App\Models\Remittance;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\RemittanceLedger;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Records that the sender has handed over the shares of a set of payments, for the receiver to confirm.
 */
class SubmitRemittanceAction
{
    public function __construct(
        private RemittanceLedger $ledger,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  list<int>  $paymentIds  The payments the sender reviewed; they must all still be eligible.
     * @param  array{remitted_on: string, transfer_reference?: string|null, remarks?: string|null}  $details
     *
     * @throws ValidationException
     */
    public function handle(
        User $sender,
        RemittanceType $type,
        ?District $district,
        ?Chapter $chapter,
        ?CarbonInterface $from,
        CarbonInterface $to,
        array $paymentIds,
        array $details,
        ?UploadedFile $proof = null,
    ): Remittance {
        $proofPath = $proof?->store('remittances', 'local');

        try {
            return DB::transaction(function () use ($sender, $type, $district, $chapter, $from, $to, $paymentIds, $details, $proofPath): Remittance {
                $eligible = $this->ledger->eligiblePayments($type, $district, $chapter, $from, $to)->keyBy('id');
                $selected = array_values(array_unique($paymentIds));

                if ($selected === [] || array_diff($selected, $eligible->keys()->all()) !== []) {
                    throw ValidationException::withMessages([
                        'payment_ids' => 'The list of payments has changed since you opened it. Review it again before submitting.',
                    ]);
                }

                $payments = $eligible->only($selected);
                $amount = (int) $payments->sum(fn (Payment $payment): int => (int) $payment->getAttribute('share_amount'));

                $remittance = Remittance::create([
                    'type' => $type,
                    'district_id' => $type->involvesDistrict() ? $district?->id : null,
                    'chapter_id' => $type->involvesClub() ? $chapter?->id : null,
                    'period_from' => $from?->toDateString(),
                    'period_to' => $to->toDateString(),
                    'amount' => $amount,
                    'payment_count' => $payments->count(),
                    // National does not use this system: the deposit is final once recorded with proof.
                    'status' => $type->receiverIsExternal() ? RemittanceStatus::Confirmed : RemittanceStatus::Submitted,
                    'decided_by' => $type->receiverIsExternal() ? $sender->id : null,
                    'decided_at' => $type->receiverIsExternal() ? now() : null,
                    'remitted_on' => $details['remitted_on'],
                    'transfer_reference' => $details['transfer_reference'] ?? null,
                    'remarks' => $details['remarks'] ?? null,
                    'proof_path' => $proofPath,
                    'submitted_by' => $sender->id,
                    'submitted_at' => now(),
                ]);

                $remittance->payments()->attach($payments->mapWithKeys(fn (Payment $payment): array => [
                    $payment->id => ['type' => $type->value, 'amount' => (int) $payment->getAttribute('share_amount'), 'active' => true],
                ])->all());

                $this->audit->log(
                    'remittance_submitted',
                    $remittance,
                    "Remittance {$remittance->reference_no} ({$type->label()}) of ".Money::format($amount)." submitted for {$payments->count()} payment(s)",
                );

                return $remittance;
            });
        } catch (UniqueConstraintViolationException) {
            // Another remittance claimed one of the payments at the same moment.
            $this->discard($proofPath);

            throw ValidationException::withMessages([
                'payment_ids' => 'Some of these payments were just remitted by someone else. Review the list again.',
            ]);
        } catch (Throwable $exception) {
            $this->discard($proofPath);

            throw $exception;
        }
    }

    private function discard(?string $path): void
    {
        if ($path !== null) {
            Storage::disk('local')->delete($path);
        }
    }
}
