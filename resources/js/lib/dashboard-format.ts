// Plain "YYYY-MM-DD" is read as local time, so a date never shifts by a day.
const parse = (value: string) => new Date(`${value}T00:00:00`);

export const formatDay = (value: string): string =>
    parse(value).toLocaleDateString('en-GB', { day: 'numeric', month: 'long' });

/** "9 November", "14 to 16 December" or "30 December to 2 January". */
export function formatDateRange(start: string, end: string): string {
    if (start === end) return formatDay(start);
    const from =
        start.slice(0, 7) === end.slice(0, 7)
            ? String(parse(start).getDate())
            : formatDay(start);

    return `${from} to ${formatDay(end)}`;
}

export const formatDays = (days: number): string =>
    `${days} ${days === 1 ? 'day' : 'days'}`;

export const formatWaiting = (days: number): string =>
    days <= 0 ? 'Since today' : formatDays(days);

export const longToday = (): string =>
    new Date().toLocaleDateString('en-GB', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
