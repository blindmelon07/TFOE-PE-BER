<?php

namespace App\Enums;

enum MeetingType: string
{
    case Regular = 'regular';
    case Special = 'special';
    case Event = 'event';

    public function label(): string
    {
        return match ($this) {
            self::Regular => 'Regular meeting',
            self::Special => 'Special meeting',
            self::Event => 'Event',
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
