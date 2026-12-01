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
 * Creates or updates a member, assigning a member number, storing the photo and signature, and recording status changes.
 */
class SaveMemberAction
{
    public function __construct(private SequenceGenerator $sequences) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, ?Member $member = null, ?UploadedFile $photo = null, ?UploadedFile $signature = null): Member
    {
        $statusEffectiveOn = $data['status_effective_on'] ?? null;
        $statusReason = $data['status_reason'] ?? null;
        unset($data['photo'], $data['signature'], $data['status_effective_on'], $data['status_reason']);

        $member ??= new Member;

        if (blank($data['member_no'] ?? null)) {
            unset($data['member_no']);

            if (! $member->exists) {
                $prefix = Setting::get('member_no_prefix').'-'.now()->format('Y').'-';
                $data['member_no'] = $this->sequences->next('member.'.now()->format('Y'), $prefix, 4);
            }
        }

        if ($photo !== null) {
            $data['photo_path'] = $this->replaceFile($photo, 'member-photos', $member->photo_path);
        }

        if ($signature !== null) {
            $data['signature_path'] = $this->replaceFile($signature, 'member-signatures', $member->signature_path);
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

    /**
     * Store an uploaded file on the public disk and delete the file it replaces.
     */
    private function replaceFile(UploadedFile $file, string $directory, ?string $previousPath): string
    {
        $path = $file->store($directory, 'public');

        if ($previousPath) {
            Storage::disk('public')->delete($previousPath);
        }

        return $path;
    }
}
