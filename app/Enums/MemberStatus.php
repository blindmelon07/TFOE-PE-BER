<?php

namespace App\Enums;

enum MemberStatus: string
{
    case Applicant = 'applicant';
    case Active = 'active';
    case Inactive = 'inactive';
    case Suspended = 'suspended';
    case Alumni = 'alumni';
    case Expelled = 'expelled';
    case Deceased = 'deceased';

    public function label(): string
    {
        return match ($this) {
            self::Applicant => 'Applicant',
            self::Active => 'Active',
            self::Inactive => 'Inactive',
            self::Suspended => 'Suspended',
            self::Alumni => 'Alumni',
            self::Expelled => 'Expelled',
            self::Deceased => 'Deceased',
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
