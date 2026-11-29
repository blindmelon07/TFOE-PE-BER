<?php

namespace App\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Limits every query on the model to the clubs the signed-in officer may see.
 *
 * Regional officers and admins are unrestricted, district officers see the clubs of their district,
 * and club officers see only their own club. Queries without a signed-in user (queued jobs, webhooks,
 * console commands) are not restricted. Use withoutGlobalScope(self::JURISDICTION_SCOPE) to bypass.
 *
 * @mixin Model
 */
trait ScopedToJurisdiction
{
    public const string JURISDICTION_SCOPE = 'jurisdiction';

    public static function bootScopedToJurisdiction(): void
    {
        static::addGlobalScope(self::JURISDICTION_SCOPE, function (Builder $query): void {
            $user = auth()->user();

            if (! $user instanceof User) {
                return;
            }

            $chapterIds = $user->visibleChapterIds();

            if ($chapterIds !== null) {
                static::constrainToChapters($query, $chapterIds);
            }
        });
    }

    /**
     * Restrict the query to records that belong to the given clubs.
     *
     * @param  Builder<static>  $query
     * @param  list<int>  $chapterIds
     */
    abstract protected static function constrainToChapters(Builder $query, array $chapterIds): void;

    /**
     * Shared constraint for records owned by a member (billings, payments, documents).
     *
     * @param  Builder<static>  $query
     * @param  list<int>  $chapterIds
     */
    protected static function constrainMemberOwnedToChapters(Builder $query, array $chapterIds): void
    {
        $query->whereIn(
            $query->getModel()->qualifyColumn('member_id'),
            fn ($members) => $members->select('id')->from('members')->whereIn('chapter_id', $chapterIds),
        );
    }
}
