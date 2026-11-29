import { money } from '@/lib/format';
import type { FeeItem } from '@/types';

/** Collapsible list of a billing's line items, as on the schedule of fees. */
export function BillingBreakdown({ items }: { items?: FeeItem[] }) {
    if (!items || items.length === 0) {
        return null;
    }

    return (
        <details
            className="mt-1 text-xs text-fg-muted"
            onClick={(event) => event.stopPropagation()}
        >
            <summary className="cursor-pointer text-brand-700 select-none hover:underline dark:text-brand-300">
                View breakdown ({items.length} items)
            </summary>
            <ul className="mt-1.5 max-w-xs space-y-0.5">
                {items.map((item, index) => (
                    <li
                        key={item.id ?? index}
                        className="flex justify-between gap-4"
                    >
                        <span>{item.name}</span>
                        <span className="tabular-nums">
                            {money(item.amount)}
                        </span>
                    </li>
                ))}
            </ul>
        </details>
    );
}
