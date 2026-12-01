import { cn } from '@/lib/utils';

export interface CountRow {
    label: string;
    value: number;
    /** Not recorded yet: drawn gray so it is not read as a category. */
    missing?: boolean;
}

// One hue for one measure; every bar carries its number, so nothing depends on color or hovering.
const tip = (row: CountRow, total: number) =>
    `${row.label}: ${row.value} of ${total} (${total > 0 ? Math.round((row.value / total) * 100) : 0}%)`;
const largest = (rows: CountRow[]) =>
    Math.max(1, ...rows.map((row) => row.value));

export function BarList({ rows, total }: { rows: CountRow[]; total: number }) {
    const max = largest(rows);

    return (
        <ul className="flex flex-col gap-1 px-4 py-3">
            {rows.map((row) => (
                <li
                    key={row.label}
                    title={tip(row, total)}
                    className="grid grid-cols-[minmax(0,9rem)_minmax(0,1fr)_2.5rem] items-center gap-2.5 rounded py-0.5 text-sm hover:bg-gray-50"
                >
                    <span className="text-gray-900">{row.label}</span>
                    <span
                        className="block h-3.5 border-l-2 border-gray-200"
                        aria-hidden
                    >
                        <span
                            className={cn(
                                'block h-full rounded-r',
                                row.missing ? 'bg-gray-400' : 'bg-green-600',
                            )}
                            style={{ width: `${(row.value / max) * 100}%` }}
                        />
                    </span>
                    <span className="text-right font-bold tabular-nums">
                        {row.value}
                    </span>
                </li>
            ))}
        </ul>
    );
}

export function ColumnChart({
    rows,
    total,
}: {
    rows: CountRow[];
    total: number;
}) {
    const max = largest(rows);

    return (
        <ul className="grid auto-cols-fr grid-flow-col gap-3 px-4 py-3 text-center text-sm">
            {rows.map((row) => (
                <li
                    key={row.label}
                    title={tip(row, total)}
                    className="flex flex-col items-center rounded hover:bg-gray-50"
                >
                    <span className="flex h-32 w-full flex-col items-center justify-end border-b-2 border-gray-200">
                        <span className="font-bold tabular-nums">
                            {row.value}
                        </span>
                        <span
                            aria-hidden
                            className={cn(
                                'block w-8 rounded-t',
                                row.missing ? 'bg-gray-400' : 'bg-green-600',
                            )}
                            style={{ height: `${(row.value / max) * 100}px` }}
                        />
                    </span>
                    <span className="mt-1.5 text-gray-500">{row.label}</span>
                </li>
            ))}
        </ul>
    );
}
