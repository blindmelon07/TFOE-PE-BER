import type { Celebration } from '@/types';

/** 1 → "1st", 22 → "22nd", 11 → "11th". */
export function ordinal(value: number): string {
    const suffixes = ['th', 'st', 'nd', 'rd'];
    const remainder = value % 100;

    return (
        value +
        (suffixes[(remainder - 20) % 10] ?? suffixes[remainder] ?? suffixes[0])
    );
}

/** "Turns 41" or "11th induction anniversary". */
export function celebrationLabel(celebration: Celebration): string {
    return celebration.type === 'birthday'
        ? `Turns ${celebration.years}`
        : `${ordinal(celebration.years)} induction anniversary`;
}
