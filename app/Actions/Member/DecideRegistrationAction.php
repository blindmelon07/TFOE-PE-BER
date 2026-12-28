<?php

namespace App\Actions\Member;

use App\Enums\MemberStatus;
use App\Enums\RegistrationStatus;
use App\Mail\RegistrationDecidedMail;
use App\Models\Member;
use App\Models\MemberRegistration;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * Approves or rejects a registration. Approving links the account to the member record the secretary picked, or adds
 * the person as an applicant when they are not on the club's list.
 */
class DecideRegistrationAction
{
    public function __construct(
        private CreateMemberAccountAction $accounts,
        private SaveMemberAction $members,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  int|null  $memberId  The matching member of the club, or null to add a new applicant.
     *
     * @throws ValidationException
     */
    public function approve(MemberRegistration $registration, ?int $memberId, User $approvedBy): MemberRegistration
    {
        $approved = DB::transaction(function () use ($registration, $memberId, $approvedBy): MemberRegistration {
            $locked = $this->lockPending($registration);
            $member = $memberId === null ? $this->addApplicant($locked) : $this->fillMissingDetails($locked, $memberId);

            $this->accounts->handle($member, email: $locked->email, password: $locked->password);

            $locked->update([
                'member_id' => $member->id,
                'password' => null,
                'status' => RegistrationStatus::Approved,
                'decided_by' => $approvedBy->id,
                'decided_at' => now(),
            ]);

            $this->audit->log('registration_approved', $locked, "Registration of {$locked->full_name} approved for member {$member->member_no}");

            return $locked;
        });

        $this->notify($approved);

        return $approved;
    }

    /**
     * @throws ValidationException
     */
    public function reject(MemberRegistration $registration, User $rejectedBy, string $reason): MemberRegistration
    {
        $rejected = DB::transaction(function () use ($registration, $rejectedBy, $reason): MemberRegistration {
            $locked = $this->lockPending($registration);

            $locked->update([
                'password' => null,
                'status' => RegistrationStatus::Rejected,
                'decided_by' => $rejectedBy->id,
                'decided_at' => now(),
                'decision_note' => $reason,
            ]);

            $this->audit->log('registration_rejected', $locked, "Registration of {$locked->full_name} rejected: {$reason}");

            return $locked;
        });

        $this->notify($rejected);

        return $rejected;
    }

    private function addApplicant(MemberRegistration $registration): Member
    {
        return $this->members->handle([
            ...$registration->only(['chapter_id', 'first_name', 'middle_name', 'last_name', 'suffix', 'mobile', 'email']),
            'birthdate' => $registration->birthdate->toDateString(),
            'status' => MemberStatus::Applicant,
            'status_reason' => 'Registered online',
        ]);
    }

    /**
     * Details already on the member record are kept; only blanks are filled from the registration.
     */
    private function fillMissingDetails(MemberRegistration $registration, int $memberId): Member
    {
        /** @var Member $member */
        $member = Member::query()
            ->where('chapter_id', $registration->chapter_id)
            ->whereKey($memberId)
            ->lockForUpdate()
            ->firstOrFail();

        $details = [
            'birthdate' => $registration->birthdate->toDateString(),
            'mobile' => $registration->mobile,
            'email' => $registration->email,
        ];

        $member->update(array_filter($details, fn (string $key): bool => blank($member->{$key}), ARRAY_FILTER_USE_KEY));

        return $member;
    }

    private function notify(MemberRegistration $registration): void
    {
        if ($registration->email !== null) {
            Mail::to($registration->email)->queue(new RegistrationDecidedMail($registration));
        }
    }

    /**
     * @throws ValidationException
     */
    private function lockPending(MemberRegistration $registration): MemberRegistration
    {
        /** @var MemberRegistration $locked */
        $locked = MemberRegistration::query()->whereKey($registration->getKey())->lockForUpdate()->firstOrFail();

        if ($locked->status !== RegistrationStatus::Pending) {
            throw ValidationException::withMessages(['status' => "This registration is already {$locked->status->value}."]);
        }

        return $locked;
    }
}
