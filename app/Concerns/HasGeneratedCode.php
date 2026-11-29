<?php

namespace App\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Short unique codes derived from a name, e.g. "District I" → "DISTRICT-I".
 * The rule is mirrored by codeFromName() in resources/js/hooks/use-generated-code.ts.
 *
 * @mixin Model
 */
trait HasGeneratedCode
{
    public const int CODE_MAX_LENGTH = 20;

    public static function codeFromName(string $name): string
    {
        $code = Str::of($name)
            ->ascii()
            ->upper()
            ->replaceMatches('/[^A-Z0-9]+/', '-')
            ->trim('-')
            ->limit(self::CODE_MAX_LENGTH, '')
            ->rtrim('-');

        return $code->isEmpty() ? Str::upper(class_basename(static::class)) : $code->toString();
    }

    /**
     * A code derived from the name that no other record uses, adding -2, -3, … when taken.
     */
    public static function uniqueCodeFor(string $name, ?int $ignoreId = null): string
    {
        $base = self::codeFromName($name);
        $code = $base;

        for ($suffix = 2; self::codeTaken($code, $ignoreId); $suffix++) {
            $code = Str::limit($base, self::CODE_MAX_LENGTH - strlen("-{$suffix}"), '')."-{$suffix}";
        }

        return $code;
    }

    private static function codeTaken(string $code, ?int $ignoreId): bool
    {
        return static::query()
            ->withoutGlobalScopes()
            ->where('code', $code)
            ->when($ignoreId, fn ($query, int $id) => $query->whereKeyNot($id))
            ->exists();
    }
}
