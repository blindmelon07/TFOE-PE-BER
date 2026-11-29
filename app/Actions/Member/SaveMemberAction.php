<?php

namespace App\Actions\Member;

use App\Models\Member;
use App\Models\Setting;
use App\Services\SequenceGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Creates or updates a member, assigning a member number and storing the photo.
 */
class SaveMemberAction
{
    public function __construct(private SequenceGenerator $sequences) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, ?Member $member = null, ?UploadedFile $photo = null): Member
    {
        unset($data['photo']);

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

        $member->fill($data)->save();

        return $member;
    }
}
