const pesoFormatter = new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
    minimumFractionDigits: 2,
});

const numberFormatter = new Intl.NumberFormat('en-PH');

/** Format integer centavos as pesos, e.g. 125050 → ₱1,250.50 */
export function money(centavos: number | null | undefined): string {
    return pesoFormatter.format((centavos ?? 0) / 100);
}

/** Centavos → peso string suitable for an <input type="number">. */
export function toPesoInput(centavos: number | null | undefined): string {
    return ((centavos ?? 0) / 100).toFixed(2);
}

export function number(value: number | null | undefined): string {
    return numberFormatter.format(value ?? 0);
}

export function date(value: string | null | undefined): string {
    if (!value) {
        return '—';
    }

    const parsed = new Date(value.length === 10 ? `${value}T00:00:00` : value);

    return parsed.toLocaleDateString('en-PH', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}

export function datetime(value: string | null | undefined): string {
    if (!value) {
        return '—';
    }

    return new Date(value).toLocaleString('en-PH', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });
}

/** Today's date as YYYY-MM-DD in local time. */
export function today(): string {
    const now = new Date();
    const offset = now.getTimezoneOffset() * 60_000;

    return new Date(now.getTime() - offset).toISOString().slice(0, 10);
}

export function nowLocal(): string {
    const now = new Date();
    const offset = now.getTimezoneOffset() * 60_000;

    return new Date(now.getTime() - offset).toISOString().slice(0, 16);
}

export function titleCase(value: string): string {
    return value
        .replace(/[_-]+/g, ' ')
        .replace(/\b\w/g, (char) => char.toUpperCase());
}

/** Render any scalar or structured value as readable text (∅ for empty). */
export function displayValue(value: unknown, empty = '∅'): string {
    if (value === null || value === undefined || value === '') {
        return empty;
    }

    if (typeof value === 'string') {
        return value;
    }

    if (
        typeof value === 'number' ||
        typeof value === 'boolean' ||
        typeof value === 'bigint'
    ) {
        return value.toString();
    }

    return JSON.stringify(value);
}

export type FormatType = 'text' | 'money' | 'date' | 'datetime' | 'number';

export function formatValue(value: unknown, format?: FormatType): string {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    switch (format) {
        case 'money':
            return money(Number(value));
        case 'number':
            return number(Number(value));
        case 'date':
            return date(displayValue(value));
        case 'datetime':
            return datetime(displayValue(value));
        default:
            return displayValue(value, '—');
    }
}
