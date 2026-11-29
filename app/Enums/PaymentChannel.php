<?php

namespace App\Enums;

enum PaymentChannel: string
{
    case Online = 'online';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Online => 'Online',
            self::Manual => 'Manual',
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
