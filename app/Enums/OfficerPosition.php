<?php

namespace App\Enums;

enum OfficerPosition: string
{
    case GrandMaster = 'grand_master';
    case President = 'president';
    case VicePresident = 'vice_president';
    case Secretary = 'secretary';
    case Treasurer = 'treasurer';
    case Auditor = 'auditor';
    case PublicRelationsOfficer = 'pro';
    case SergeantAtArms = 'sergeant_at_arms';
    case Adviser = 'adviser';

    public function label(): string
    {
        return match ($this) {
            self::GrandMaster => 'Grand Master',
            self::President => 'President',
            self::VicePresident => 'Vice President',
            self::Secretary => 'Secretary',
            self::Treasurer => 'Treasurer',
            self::Auditor => 'Auditor',
            self::PublicRelationsOfficer => 'Public Relations Officer',
            self::SergeantAtArms => 'Sergeant At Arms',
            self::Adviser => 'Adviser',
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
