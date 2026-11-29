<?php

namespace App\Enums;

/**
 * The organizational level a back-office account is assigned to.
 */
enum JurisdictionLevel: string
{
    case Region = 'region';
    case District = 'district';
    case Club = 'club';

    public function label(): string
    {
        return match ($this) {
            self::Region => 'Regional',
            self::District => 'District',
            self::Club => 'Club',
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
