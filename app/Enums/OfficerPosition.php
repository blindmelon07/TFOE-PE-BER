<?php

namespace App\Enums;

/**
 * Club positions, in the order they are listed on the club's membership forms.
 */
enum OfficerPosition: string
{
    case GrandMaster = 'grand_master';
    case President = 'president';
    case VicePresident = 'vice_president';
    case Secretary = 'secretary';
    case Treasurer = 'treasurer';
    case Auditor = 'auditor';
    case PublicRelationsOfficer = 'pro';
    case ProtocolOfficer = 'protocol_officer';
    case PeaceOfficer = 'peace_officer';
    case SergeantAtArms = 'sergeant_at_arms';
    case BoardChairman = 'board_chairman';
    case BoardMember = 'board_member';
    case CareChairman = 'care_chairman';
    case Representative = 'representative';
    case MembershipCommitteeChairman = 'membership_committee_chairman';
    case MembershipCommittee = 'membership_committee';
    case TribunalChairman = 'tribunal_chairman';
    case TribunalMember = 'tribunal_member';
    case ComelecChairman = 'comelec_chairman';
    case ComelecMember = 'comelec_member';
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
            self::ProtocolOfficer => 'Protocol Officer',
            self::PeaceOfficer => 'Peace Officer',
            self::SergeantAtArms => 'Sergeant At Arms',
            self::BoardChairman => 'Chairman, Board of Directors',
            self::BoardMember => 'Board of Directors',
            self::CareChairman => 'C.A.R.E. Chairman',
            self::Representative => 'Representative',
            self::MembershipCommitteeChairman => 'Chairman, Membership Committee',
            self::MembershipCommittee => 'Membership Committee',
            self::TribunalChairman => 'Tribunal/Grievance Chairman',
            self::TribunalMember => 'Tribunal/Grievance Member',
            self::ComelecChairman => 'COMELEC Chairman',
            self::ComelecMember => 'COMELEC Member',
            self::Adviser => 'Adviser',
        };
    }

    /**
     * Listing order on rosters: lower comes first.
     */
    public function rank(): int
    {
        return (int) array_search($this, self::cases(), true);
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
