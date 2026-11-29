import { useState } from 'react';
import { money } from '@/lib/format';

type Point = { month: string; label: string; total: number };

/**
 * Single-series monthly collections bar chart.
 * One hue (validated against light and dark surfaces), no legend, per-bar hover tooltip, table fallback for screen readers.
 */
export function CollectionsChart({ data }: { data: Point[] }) {
    const [active, setActive] = useState<number | null>(null);
    const max = Math.max(...data.map((point) => point.total), 1);

    if (data.every((point) => point.total === 0)) {
        return (
            <div className="flex h-56 items-center justify-center rounded-lg border border-dashed border-line text-sm text-fg-subtle">
                No collections recorded in the last 12 months yet.
            </div>
        );
    }
    const ticks = [1, 0.5, 0];

    return (
        <div>
            <div className="relative flex h-56 gap-3">
                <div className="flex w-14 shrink-0 flex-col justify-between pb-6 text-right text-[11px] text-fg-subtle tabular-nums">
                    {ticks.map((tick) => (
                        <span
                            key={tick}
                            className="-translate-y-1/2 first:translate-y-0 last:translate-y-0"
                        >
                            {tick === 0 ? '₱0' : compact(max * tick)}
                        </span>
                    ))}
                </div>
                <div className="relative flex-1">
                    <div className="pointer-events-none absolute inset-x-0 top-0 bottom-6 flex flex-col justify-between">
                        {ticks.map((tick) => (
                            <div
                                key={tick}
                                className={
                                    tick === 0
                                        ? 'border-t border-fg-subtle/50'
                                        : 'border-t border-dashed border-line'
                                }
                            />
                        ))}
                    </div>
                    <div
                        className="absolute inset-x-0 top-0 bottom-6 flex items-end gap-[2px]"
                        aria-hidden
                    >
                        {data.map((point, index) => (
                            <div
                                key={point.month}
                                className="group relative flex h-full flex-1 items-end justify-center"
                                onMouseEnter={() => setActive(index)}
                                onMouseLeave={() => setActive(null)}
                            >
                                <div
                                    className="w-full max-w-9 rounded-t-[4px] bg-brand-600 transition-opacity dark:bg-brand-400"
                                    style={{
                                        height: `${(point.total / max) * 100}%`,
                                        minHeight: point.total > 0 ? 2 : 0,
                                        opacity:
                                            active === null || active === index
                                                ? 1
                                                : 0.45,
                                    }}
                                />
                                {active === index && (
                                    <div
                                        className="absolute z-10 rounded-md border border-line bg-surface px-2.5 py-1.5 text-xs whitespace-nowrap shadow-lg"
                                        style={{
                                            bottom: `calc(${(point.total / max) * 100}% + 4px)`,
                                        }}
                                    >
                                        <p className="text-fg-subtle">
                                            {point.month}
                                        </p>
                                        <p className="font-semibold text-fg tabular-nums">
                                            {money(point.total)}
                                        </p>
                                    </div>
                                )}
                            </div>
                        ))}
                    </div>
                    <div
                        className="absolute inset-x-0 bottom-0 flex gap-[2px]"
                        aria-hidden
                    >
                        {data.map((point) => (
                            <span
                                key={point.month}
                                className="flex-1 text-center text-[11px] text-fg-subtle"
                            >
                                {point.label}
                            </span>
                        ))}
                    </div>
                </div>
            </div>
            <table className="sr-only">
                <caption>Collections per month</caption>
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Collected</th>
                    </tr>
                </thead>
                <tbody>
                    {data.map((point) => (
                        <tr key={point.month}>
                            <td>{point.month}</td>
                            <td>{money(point.total)}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

function compact(centavos: number): string {
    return `₱${new Intl.NumberFormat('en-PH', { notation: 'compact', maximumFractionDigits: 1 }).format(centavos / 100)}`;
}
