import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

/** Style for the small button in a panel's title bar. */
export const panelButton =
    'inline-flex min-h-11 items-center gap-2 rounded-md border border-gray-200 bg-white px-3 text-sm font-bold text-gray-900 transition hover:border-gray-400 md:min-h-9';

interface PanelProps {
    id?: string;
    title: string;
    icon?: LucideIcon;
    /** A number of things waiting, shown beside the title. */
    count?: number;
    action?: ReactNode;
    footer?: ReactNode;
    className?: string;
    children: ReactNode;
}

export function Panel({
    id,
    title,
    icon: Icon,
    count,
    action,
    footer,
    className,
    children,
}: PanelProps) {
    return (
        <section
            id={id}
            aria-label={title}
            className={cn(
                'min-w-0 scroll-mt-20 overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm',
                className,
            )}
        >
            <header className="flex min-h-14 flex-wrap items-center justify-between gap-2 border-b border-gray-200 bg-gray-50 px-4 py-2">
                <div className="flex items-center gap-2.5 text-green-900 dark:text-foreground">
                    {Icon && <Icon className="size-5 shrink-0" aria-hidden />}
                    <h2 className="text-base leading-tight font-bold">
                        {title}
                    </h2>
                    {!!count && (
                        <span className="rounded-full bg-gold-500 px-2 text-sm font-bold text-(--color-gray-900)">
                            {count}
                        </span>
                    )}
                </div>
                {action}
            </header>
            {children}
            {footer && (
                <p className="border-t border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-500">
                    {footer}
                </p>
            )}
        </section>
    );
}

export function PanelEmpty({ children }: { children: ReactNode }) {
    return (
        <p className="px-4 py-8 text-center text-sm text-gray-500">
            {children}
        </p>
    );
}
