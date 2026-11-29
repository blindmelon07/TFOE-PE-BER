<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;

/**
 * Issues gap-free, strictly increasing numbers (OR numbers, member numbers, document numbers).
 */
class SequenceGenerator
{
    /**
     * Get the next formatted number for the given sequence.
     */
    public function next(string $sequence, string $prefix, int $padding = 6): string
    {
        $number = DB::transaction(function () use ($sequence): int {
            $key = "sequence.{$sequence}";

            Setting::query()->firstOrCreate(['key' => $key], ['value' => '0']);

            /** @var Setting $row */
            $row = Setting::query()->where('key', $key)->lockForUpdate()->firstOrFail();

            $next = ((int) $row->value) + 1;

            Setting::query()->whereKey($row->getKey())->update(['value' => (string) $next]);

            return $next;
        });

        Setting::forgetCache();

        return $prefix.str_pad((string) $number, $padding, '0', STR_PAD_LEFT);
    }
}
