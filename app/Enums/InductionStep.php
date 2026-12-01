<?php

namespace App\Enums;

/**
 * The steps an applicant goes through to become an Eagle: the (5) I's, with the Mandatory Orientation Seminar
 * before the 5th I.
 */
enum InductionStep: string
{
    case Introduction = 'introduction';
    case Interview = 'interview';
    case Initiation = 'initiation';
    case Investigation = 'investigation';
    case Orientation = 'orientation';
    case Induction = 'induction';

    public function label(): string
    {
        return match ($this) {
            self::Introduction => '1st I – Introduction',
            self::Interview => '2nd I – Interview',
            self::Initiation => '3rd I – Inception/Initiation',
            self::Investigation => '4th I – Investigation',
            self::Orientation => 'Orientation Seminar',
            self::Induction => '5th I – Induction',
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
