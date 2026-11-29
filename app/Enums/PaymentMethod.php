<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case BankTransfer = 'bank_transfer';
    case GCash = 'gcash';
    case Maya = 'paymaya';
    case Card = 'card';
    case QRPh = 'qrph';

    /**
     * Map a PayMongo payment method / source type to our enum.
     */
    public static function fromPayMongo(?string $type): ?self
    {
        return match ($type) {
            'gcash' => self::GCash,
            'paymaya', 'maya' => self::Maya,
            'card' => self::Card,
            'qrph' => self::QRPh,
            null, '' => null,
            default => self::tryFrom($type),
        };
    }

    /**
     * Methods a treasurer may record by hand.
     *
     * @return list<self>
     */
    public static function manual(): array
    {
        return [self::Cash, self::BankTransfer, self::GCash, self::Maya];
    }

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash',
            self::BankTransfer => 'Bank Transfer',
            self::GCash => 'GCash',
            self::Maya => 'Maya',
            self::Card => 'Card',
            self::QRPh => 'QRPh',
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
