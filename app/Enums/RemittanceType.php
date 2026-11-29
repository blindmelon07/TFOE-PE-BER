<?php

namespace App\Enums;

/**
 * The legs money travels between club, district, region, and National.
 *
 * Cash and other manual payments are collected by the club: shares flow up, club → district → region,
 * and the region forwards the national share. PayMongo payments land in the region's central account:
 * the region sends the national share up and the district and club shares down (region → district → club).
 */
enum RemittanceType: string
{
    case ClubToDistrict = 'club_to_district';
    case DistrictToRegion = 'district_to_region';
    case RegionToNational = 'region_to_national';
    case RegionToDistrict = 'region_to_district';
    case DistrictToClub = 'district_to_club';

    public function label(): string
    {
        return match ($this) {
            self::ClubToDistrict => 'Club → District',
            self::DistrictToRegion => 'District → Region',
            self::RegionToNational => 'Region → National',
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
            self::ClubToDistrict => 'District, regional, and national shares of cash payments collected by the club',
            self::DistrictToRegion => 'Regional and national shares of cash payments, forwarded by the district',
            self::RegionToNational => 'National share of all payments, deposited to National',
            self::RegionToDistrict => 'District and club shares of online payments received by the region',
            self::DistrictToClub => 'Club share of online payments, passed on by the district',
        };
    }

    public function sender(): JurisdictionLevel
    {
        return match ($this) {
            self::ClubToDistrict => JurisdictionLevel::Club,
            self::DistrictToRegion, self::DistrictToClub => JurisdictionLevel::District,
            self::RegionToNational, self::RegionToDistrict => JurisdictionLevel::Region,
        };
    }

    /**
     * The receiving level, or null when the receiver (National) does not use this system. Such
     * remittances are complete once the sender records them with proof of deposit.
     */
    public function receiver(): ?JurisdictionLevel
    {
        return match ($this) {
            self::ClubToDistrict, self::RegionToDistrict => JurisdictionLevel::District,
            self::DistrictToRegion => JurisdictionLevel::Region,
            self::DistrictToClub => JurisdictionLevel::Club,
            self::RegionToNational => null,
        };
    }

    public function receiverIsExternal(): bool
    {
        return $this->receiver() === null;
    }

    /**
     * Whether the remittance is between a district and one of its clubs.
     */
    public function involvesClub(): bool
    {
        return in_array($this, [self::ClubToDistrict, self::DistrictToClub], true);
    }

    /**
     * Whether the remittance is tied to one district.
     */
    public function involvesDistrict(): bool
    {
        return $this !== self::RegionToNational;
    }

    /**
     * The payment channels whose money this leg moves.
     *
     * @return list<PaymentChannel>
     */
    public function channels(): array
    {
        return match ($this) {
            self::ClubToDistrict, self::DistrictToRegion => [PaymentChannel::Manual],
            self::RegionToDistrict, self::DistrictToClub => [PaymentChannel::Online],
            self::RegionToNational => [PaymentChannel::Manual, PaymentChannel::Online],
        };
    }

    /**
     * The leg that must be confirmed first for payments of a channel: a district or region can only
     * pass on money it has received. Online money is already with the region.
     */
    public function prerequisiteFor(PaymentChannel $channel): ?self
    {
        return match (true) {
            $this === self::DistrictToRegion => self::ClubToDistrict,
            $this === self::DistrictToClub => self::RegionToDistrict,
            $this === self::RegionToNational && $channel === PaymentChannel::Manual => self::DistrictToRegion,
            default => null,
        };
    }

    /**
     * SQL expression over payment_items giving the amount this leg covers.
     */
    public function shareExpression(): string
    {
        return match ($this) {
            self::ClubToDistrict => 'payment_items.district_share + payment_items.region_share + payment_items.national_share',
            self::DistrictToRegion => 'payment_items.region_share + payment_items.national_share',
            self::RegionToNational => 'payment_items.national_share',
            self::RegionToDistrict => 'payment_items.amount - payment_items.region_share - payment_items.national_share',
            self::DistrictToClub => 'payment_items.amount - payment_items.district_share - payment_items.region_share - payment_items.national_share',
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
