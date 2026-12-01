<?php

namespace App\Enums;

/**
 * Type of employer on the membership application form.
 */
enum CompanyType: string
{
    case Government = 'government';
    case Private = 'private';
    case Others = 'others';

    public function label(): string
    {
        return match ($this) {
            self::Government => 'Government',
            self::Private => 'Private',
            self::Others => 'Others',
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
