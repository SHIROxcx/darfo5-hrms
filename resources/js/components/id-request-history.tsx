import IdRequestStatusLabel from '@/components/id-request-status';
import {
    ID_REQUEST_REASON_LABELS,
    type IdRequestHistoryRow,
} from '@/types/id-request';

const dateText = (value: string | null) =>
    value
        ? new Date(`${value}T00:00:00`).toLocaleDateString('en-GB', {
              day: 'numeric',
              month: 'short',
              year: 'numeric',
          })
        : '—';

const dash = <span className="text-gray-400">—</span>;

/**
 * A person's ID requests, newest first. The same table is used on My ID and in the HR history dialog, so the two can
 * never drift apart. Mobile stacks the cells, like the other tables in the app.
 */
export default function IdRequestHistoryTable({
    rows,
}: {
    rows: IdRequestHistoryRow[];
}) {
    return (
        <table className="w-full text-left text-sm">
            <thead className="max-md:sr-only">
                <tr className="border-b border-gray-200 text-gray-500">
                    <th className="px-4 py-2.5">Sent</th>
                    <th className="px-4 py-2.5">Reason</th>
                    <th className="px-4 py-2.5">Status</th>
                    <th className="px-4 py-2.5">Handled</th>
                    <th className="px-4 py-2.5">Note</th>
                </tr>
            </thead>
            <tbody>
                {rows.map((row, i) => (
                    <tr
                        key={`${row.requested_at}-${row.status}-${i}`}
                        className="border-b border-gray-200 last:border-0 hover:bg-gray-50 max-md:flex max-md:flex-col max-md:items-start max-md:gap-1 max-md:py-3"
                    >
                        <td className="px-4 py-2.5 whitespace-nowrap text-gray-900 max-md:py-0">
                            {dateText(row.requested_at)}
                        </td>
                        <td className="px-4 py-2.5 text-gray-700 max-md:py-0">
                            {row.reason ? (
                                <>
                                    <span className="block">
                                        {ID_REQUEST_REASON_LABELS[row.reason]}
                                    </span>
                                    {row.employee_note && (
                                        <span className="block text-gray-500">
                                            {row.employee_note}
                                        </span>
                                    )}
                                </>
                            ) : (
                                dash
                            )}
                        </td>
                        <td className="px-4 py-2.5 max-md:py-0">
                            <IdRequestStatusLabel status={row.status} />
                        </td>
                        <td className="px-4 py-2.5 whitespace-nowrap text-gray-700 max-md:py-0">
                            {dateText(row.handled_at)}
                        </td>
                        <td className="max-w-xs px-4 py-2.5 text-gray-700 max-md:py-0">
                            {row.hr_note ?? dash}
                        </td>
                    </tr>
                ))}
            </tbody>
        </table>
    );
}
