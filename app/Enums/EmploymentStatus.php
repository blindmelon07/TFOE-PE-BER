<?php

namespace App\Enums;

/**
 * Employment status on the membership application form.
 */
enum EmploymentStatus: string
{
    case RegularPermanent = 'regular_permanent';
    case Proprietor = 'proprietor';
    case Ofw = 'ofw';

    public function label(): string
    {
        return match ($this) {
            self::RegularPermanent => 'Regular Permanent',
            self::Proprietor => 'Proprietor',
            self::Ofw => 'OFW',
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
