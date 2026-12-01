<?php

namespace App\Enums;

/**
 * Membership application type on TFOE(PE) Form No. 1.
 */
enum ApplicationType: string
{
    case New = 'new';
    case BalikAgila = 'balik_agila';
    case Old = 'old';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New Member',
            self::BalikAgila => 'Balik Agila',
            self::Old => 'Old Member',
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
