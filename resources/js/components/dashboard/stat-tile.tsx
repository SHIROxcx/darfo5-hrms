import { Link, type InertiaLinkProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import { cn } from '@/lib/utils';

interface StatTileProps {
    label: string;
    value: number;
    suffix?: string;
    note: string;
    icon: LucideIcon;
    /** A "#section" scrolls on this page; anything else opens that page. */
    href: string | NonNullable<InertiaLinkProps['href']>;
    /** Gold: something here is waiting for someone. */
    waiting?: boolean;
    meter?: { used: number; pending: number; total: number };
}

export function StatTile({
    label,
    value,
    suffix,
    note,
    icon: Icon,
    href,
    waiting = false,
    meter,
}: StatTileProps) {
    const className = cn(
        'flex min-w-0 flex-col rounded-lg border bg-white p-3 shadow-sm transition md:px-4 md:py-3.5',
        waiting
            ? 'border-gold-200 bg-gold-50 hover:border-gold-500'
            : 'border-gray-200 hover:border-green-600',
    );
    const share = (part: number) =>
        `${meter && meter.total > 0 ? Math.min(100, (part / meter.total) * 100) : 0}%`;

    const body = (
        <>
            <span className="flex items-start justify-between gap-2">
                <span className="text-sm font-bold text-gray-900">{label}</span>
                <span
                    className={cn(
                        'hidden size-9 shrink-0 items-center justify-center rounded-lg sm:flex',
                        waiting
                            ? 'bg-gold-500 text-(--color-gray-900)'
                            : 'bg-green-100 text-green-900',
                    )}
                >
                    <Icon className="size-5" aria-hidden />
                </span>
            </span>
            <span
                className={cn(
                    'mt-1 text-4xl leading-tight font-bold tabular-nums',
                    waiting ? 'text-gold-800' : 'text-gray-900',
                )}
            >
                {value.toLocaleString()}
                {suffix && (
                    <span className="block text-sm font-normal text-gray-500 sm:ml-2 sm:inline">
                        {suffix}
                    </span>
                )}
            </span>
            {meter && (
                <span
                    role="img"
                    aria-label={`${meter.used} used and ${meter.pending} waiting out of ${meter.total} days`}
                    className="my-1.5 flex h-2 overflow-hidden rounded bg-gray-100"
                >
                    <span
                        className="h-full bg-green-900 dark:bg-green-500"
                        style={{ width: share(meter.used) }}
                    />
                    <span
                        className="h-full bg-gold-500"
                        style={{
                            width: share(meter.pending),
                            backgroundImage:
                                'repeating-linear-gradient(45deg, transparent 0 4px, rgb(255 255 255 / 0.55) 4px 8px)',
                        }}
                    />
                </span>
            )}
            <span
                className={cn(
                    'text-sm',
                    waiting ? 'text-gold-800' : 'text-gray-500',
                )}
            >
                {note}
            </span>
        </>
    );

    return typeof href === 'string' && href.startsWith('#') ? (
        <a href={href} className={className}>
            {body}
        </a>
    ) : (
        <Link href={href} className={className}>
            {body}
        </Link>
    );
}
