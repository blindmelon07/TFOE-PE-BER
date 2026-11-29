<?php

namespace App\Enums;

/**
 * The four legs money travels between club, district, and region.
 *
 * Cash and other manual payments are collected by the club: shares flow up, club → district → region.
 * PayMongo payments land in the region's central account: shares flow down, region → district → club.
 */
enum RemittanceType: string
{
    case ClubToDistrict = 'club_to_district';
    case DistrictToRegion = 'district_to_region';
    case RegionToDistrict = 'region_to_district';
    case DistrictToClub = 'district_to_club';

    public function label(): string
    {
        return match ($this) {
            self::ClubToDistrict => 'Club → District',
            self::DistrictToRegion => 'District → Region',
            self::RegionToDistrict => 'Region → District',
            self::DistrictToClub => 'District → Club',
        };
    }

    /**
     * What the money is, in plain words.
     */
    public function description(): string
    {
        return match ($this) {
            self::ClubToDistrict => 'District and regional shares of cash payments collected by the club',
            self::DistrictToRegion => 'Regional share of cash payments, forwarded by the district',
            self::RegionToDistrict => 'District and club shares of online payments received by the region',
            self::DistrictToClub => 'Club share of online payments, passed on by the district',
        };
    }

    public function sender(): JurisdictionLevel
    {
        return match ($this) {
            self::ClubToDistrict => JurisdictionLevel::Club,
            self::DistrictToRegion, self::DistrictToClub => JurisdictionLevel::District,
            self::RegionToDistrict => JurisdictionLevel::Region,
        };
    }

    public function receiver(): JurisdictionLevel
    {
        return match ($this) {
            self::ClubToDistrict, self::RegionToDistrict => JurisdictionLevel::District,
            self::DistrictToRegion => JurisdictionLevel::Region,
            self::DistrictToClub => JurisdictionLevel::Club,
        };
    }

    /**
     * Whether the remittance is between a district and one of its clubs (as opposed to district and region).
     */
    public function involvesClub(): bool
    {
        return in_array($this, [self::ClubToDistrict, self::DistrictToClub], true);
    }

    /**
     * The payment channel whose money this leg moves.
     */
    public function channel(): PaymentChannel
    {
        return match ($this) {
            self::ClubToDistrict, self::DistrictToRegion => PaymentChannel::Manual,
            self::RegionToDistrict, self::DistrictToClub => PaymentChannel::Online,
        };
    }

    /**
     * The leg that must be confirmed first: a district can only pass on money it has received.
     */
    public function prerequisite(): ?self
    {
        return match ($this) {
            self::DistrictToRegion => self::ClubToDistrict,
            self::DistrictToClub => self::RegionToDistrict,
            default => null,
        };
    }

    /**
     * SQL expression over payment_items giving the amount this leg covers.
     */
    public function shareExpression(): string
    {
        return match ($this) {
            self::ClubToDistrict => 'payment_items.district_share + payment_items.region_share',
            self::DistrictToRegion => 'payment_items.region_share',
            self::RegionToDistrict => 'payment_items.amount - payment_items.region_share',
            self::DistrictToClub => 'payment_items.amount - payment_items.district_share - payment_items.region_share',
        };
    }

    /**
     * Legs the given level sends.
     *
     * @return list<self>
     */
    public static function sentBy(JurisdictionLevel $level): array
    {
        return array_values(array_filter(self::cases(), fn (self $type): bool => $type->sender() === $level));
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
