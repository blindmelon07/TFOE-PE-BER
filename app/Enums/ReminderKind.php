<?php

namespace App\Enums;

/**
 * What a dues reminder told the member about a billing: that it falls due soon, or that it is past due.
 */
enum ReminderKind: string
{
    case Upcoming = 'upcoming';
    case Overdue = 'overdue';

    public function label(): string
    {
        return match ($this) {
            self::Upcoming => 'Coming due',
            self::Overdue => 'Overdue',
        };
    }
}
