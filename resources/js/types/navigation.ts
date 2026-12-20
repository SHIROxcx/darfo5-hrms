import type { InertiaLinkProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';

export type BreadcrumbItem = {
    title: string;
    href: string;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon | null;
    isActive?: boolean;
    /** Pages under these paths also mark this item as the current one (an item with several tabs). */
    activePrefixes?: string[];
    items?: NavItem[];
    /** A count shown at the end of the row (unread chats). Hidden when 0. */
    badge?: number;
    /** Do not load the page when the pointer rests on the link: opening the page is what marks it read. */
    noPrefetch?: boolean;
};
