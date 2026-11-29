<?php

namespace App\Enums;

/**
 * Who a fee line item is owed to.
 */
enum ShareAllocation: string
{
    case National = 'national';
    case Region = 'region';
    case District = 'district';
    case Club = 'club';

    public function label(): string
    {
        return match ($this) {
            self::National => 'National',
            self::Region => 'Region',
            self::District => 'District',
            self::Club => 'Club',
        };
    }

    /**
     * The share column this allocation adds to, or null for the club (which keeps the remainder).
     */
    public function shareColumn(): ?string
    {
        return match ($this) {
            self::National => 'national_share',
            self::Region => 'region_share',
            self::District => 'district_share',
            self::Club => null,
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $case): array => ['value' => $case->value, 'label' => $case->label()],
            self::cases(),
        );
    }
}
