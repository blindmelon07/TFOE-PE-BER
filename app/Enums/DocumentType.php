<?php

namespace App\Enums;

enum DocumentType: string
{
    case MembershipCertificate = 'membership_certificate';
    case OfficialReceipt = 'official_receipt';
    case GoodStanding = 'good_standing';
    case IdCard = 'id_card';

    public function label(): string
    {
        return match ($this) {
            self::MembershipCertificate => 'Membership Certificate',
            self::OfficialReceipt => 'Official Receipt',
            self::GoodStanding => 'Good Standing',
            self::IdCard => 'ID Card',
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
