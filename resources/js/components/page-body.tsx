import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

/** Size of a button in a page's top bar, so every page's main action looks the same. */
export const pageAction = 'h-11 font-bold md:h-10';

/**
 * The area under the top bar on every signed-in page. The title, subtitle and main action go in the top bar
 * (`AppLayout title subtitle actions`), never in a heading of their own here.
 * `narrow` keeps a form or a reading page from stretching across a wide screen.
 */
export function PageBody({
    children,
    narrow = false,
    className,
}: {
    children: ReactNode;
    narrow?: boolean;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'flex w-full flex-col gap-4 p-3 md:p-5',
                narrow && 'mx-auto max-w-4xl',
                className,
            )}
        >
            {children}
        </div>
    );
}
