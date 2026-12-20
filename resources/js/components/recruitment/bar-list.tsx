export interface BarRow {
    label: string;
    count: number;
}

/** Counts as horizontal bars: the label, a bar as long as its share of the largest count, and the number. */
export default function BarList({
    rows,
    empty = 'Nothing to show yet.',
}: {
    rows: BarRow[];
    empty?: string;
}) {
    const largest = Math.max(1, ...rows.map((r) => r.count));

    if (rows.every((r) => r.count === 0)) {
        return <p className="py-4 text-sm text-gray-400">{empty}</p>;
    }

    return (
        <ul className="space-y-3">
            {rows.map((row) => {
                // The people who have not filled their PDS in yet get a grey bar, so they are not read as a group.
                const unknown = row.label === 'Not filled in yet';

                return (
                    <li key={row.label}>
                        <div className="mb-1 flex items-baseline justify-between gap-3 text-sm">
                            <span
                                className={
                                    unknown
                                        ? 'text-gray-500'
                                        : 'font-medium text-gray-800'
                                }
                            >
                                {row.label}
                            </span>
                            <span className="font-bold text-gray-900 tabular-nums">
                                {row.count.toLocaleString()}
                            </span>
                        </div>
                        <div className="h-2 overflow-hidden rounded-full bg-gray-100">
                            <div
                                className={`h-full rounded-full ${unknown ? 'bg-gray-300' : 'bg-green-600'}`}
                                style={{
                                    width: `${(row.count / largest) * 100}%`,
                                }}
                            />
                        </div>
                    </li>
                );
            })}
        </ul>
    );
}
