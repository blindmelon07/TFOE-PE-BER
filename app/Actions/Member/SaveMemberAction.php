<?php

namespace App\Actions\Member;

use App\Enums\MemberStatus;
use App\Models\Member;
use App\Models\Setting;
use App\Services\SequenceGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Creates or updates a member, assigning a member number, storing the photo, and recording status changes.
 */
class SaveMemberAction
{
    public function __construct(private SequenceGenerator $sequences) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, ?Member $member = null, ?UploadedFile $photo = null): Member
    {
        $statusEffectiveOn = $data['status_effective_on'] ?? null;
        $statusReason = $data['status_reason'] ?? null;
        unset($data['photo'], $data['status_effective_on'], $data['status_reason']);

        $member ??= new Member;

        if (blank($data['member_no'] ?? null)) {
            unset($data['member_no']);

            if (! $member->exists) {
                $prefix = Setting::get('member_no_prefix').'-'.now()->format('Y').'-';
                $data['member_no'] = $this->sequences->next('member.'.now()->format('Y'), $prefix, 4);
            }
        }

        if ($photo !== null) {
            $previous = $member->photo_path;
            $data['photo_path'] = $photo->store('member-photos', 'public');

            if ($previous) {
                Storage::disk('public')->delete($previous);
            }
        }

        return DB::transaction(function () use ($member, $data, $statusEffectiveOn, $statusReason): Member {
            $previousStatus = $member->exists ? $member->getOriginal('status') : null;

            $member->fill($data)->save();

            if (! $previousStatus instanceof MemberStatus || $previousStatus !== $member->status) {
                $member->statusChanges()->create([
                    'from_status' => $previousStatus,
                    'to_status' => $member->status,
                    'effective_on' => $statusEffectiveOn ?? now()->toDateString(),
                    'reason' => blank($statusReason) ? null : $statusReason,
                    'changed_by' => Auth::id(),
                ]);
            }

            return $member;
        });
    }
}
