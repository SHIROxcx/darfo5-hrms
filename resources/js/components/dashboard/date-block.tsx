/** The small day-and-month square beside an announcement or memo. */
export function DateBlock({ date }: { date: Date }) {
    return (
        <span className="flex size-12 shrink-0 flex-col items-center justify-center rounded-md border border-gray-200 bg-gray-50 leading-tight">
            <span className="text-lg font-bold text-gray-900">
                {date.getDate()}
            </span>
            <span className="text-xs text-gray-500">
                {date.toLocaleDateString('en-GB', { month: 'short' })}
            </span>
        </span>
    );
}
