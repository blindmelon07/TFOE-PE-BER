<?php

namespace App\Support;

class Money
{
    /**
     * Convert a peso amount from user input (e.g. "1,250.50") into integer centavos.
     */
    public static function toCentavos(string|int|float|null $pesos): int
    {
        if ($pesos === null || $pesos === '') {
            return 0;
        }

        return (int) round(((float) str_replace(',', '', (string) $pesos)) * 100);
    }

    public static function format(int $centavos): string
    {
        return '₱'.number_format($centavos / 100, 2);
    }
}
