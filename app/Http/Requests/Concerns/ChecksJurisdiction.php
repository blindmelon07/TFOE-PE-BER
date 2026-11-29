<?php

namespace App\Http\Requests\Concerns;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Validation rules that keep club officers inside their own club.
 *
 * Database validation rules bypass Eloquent global scopes, so ids submitted in a request body must be
 * checked against the user's jurisdiction explicitly.
 *
 * @mixin FormRequest
 */
trait ChecksJurisdiction
{
    /**
     * A club the signed-in user may change records in.
     */
    protected function manageableChapterRule(): Exists
    {
        return $this->constrainToManageable(Rule::exists('chapters', 'id'), 'id');
    }

    /**
     * An existing (not archived) member of a club the signed-in user may change records in.
     */
    protected function manageableMemberRule(): Exists
    {
        return $this->constrainToManageable(Rule::exists('members', 'id')->whereNull('deleted_at'), 'chapter_id');
    }

    private function constrainToManageable(Exists $rule, string $chapterColumn): Exists
    {
        /** @var User|null $user */
        $user = $this->user();
        $chapterIds = $user === null ? [] : $user->manageableChapterIds();

        return $chapterIds === null ? $rule : $rule->whereIn($chapterColumn, $chapterIds);
    }
}
