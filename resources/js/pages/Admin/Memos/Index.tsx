import { Head, Link, router } from '@inertiajs/react';
import { Megaphone, Plus, Search } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Panel, PanelEmpty, panelButton } from '@/components/dashboard/panel';
import PageLinks from '@/components/page-links';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatMemoDate, formatMemoDateTime } from '@/lib/memo-format';
import {
    edit as editAnnouncement,
    history as removedAnnouncements,
} from '@/routes/admin/announcements';
import { create, edit, index, show } from '@/routes/admin/memos';
import type { PageLink } from '@/types/memo';
import {
    POST_TYPE_LABELS,
    type ManagedFilters,
    type ManagedPost,
    type PostStatus,
} from '@/types/post';
import StatusBadge from './StatusBadge';

interface Props {
    posts: { data: ManagedPost[]; links: PageLink[]; total: number };
    filters: ManagedFilters;
    counts: Record<PostStatus, number>;
}

const TABS: { key: PostStatus | null; label: string }[] = [
    { key: null, label: 'All' },
    { key: 'draft', label: 'Drafts' },
    { key: 'scheduled', label: 'Scheduled' },
    { key: 'published', label: 'Published' },
    { key: 'withdrawn', label: 'Withdrawn' },
];

/** The page a row's title opens: a memo's own page with its history, or an announcement's edit screen. */
const pageOf = (post: ManagedPost) =>
    post.type === 'memo' ? show(post.id) : editAnnouncement(post.id);

/** Where "Edit" goes. A published or withdrawn memo cannot be changed. */
const editOf = (post: ManagedPost) => {
    if (post.type === 'announcement') return editAnnouncement(post.id);

    return post.status === 'draft' || post.status === 'scheduled'
        ? edit(post.id)
        : null;
};

export default function PostsIndex({ posts, filters, counts }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');

    // Search as you type, a moment after you stop. Nothing is sent when the box already matches the list on screen: that covers
    // the first render, and React runs effects twice in development, so a "first render" flag cannot be trusted here.
    useEffect(() => {
        const wanted = search.trim();
        if (wanted === (filters.search ?? '')) return;
        const timer = setTimeout(() => go({ search: wanted || null }), 350);
        return () => clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    const go = (change: Partial<ManagedFilters>) => {
        const next = { ...filters, ...change };
        const query = Object.fromEntries(
            Object.entries(next).filter(([, value]) => value),
        );
        router.get(index().url, query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const countFor = (key: PostStatus | null) =>
        key === null
            ? Object.values(counts).reduce((sum, count) => sum + count, 0)
            : counts[key];

    return (
        <AppLayout
            title="Memos & Announcements"
            subtitle="Post memos and notices for employees."
            actions={
                <Button asChild className="h-11 font-bold md:h-10">
                    <Link href={create()} aria-label="New post">
                        <Plus />
                        <span className="hidden sm:inline">New post</span>
                    </Link>
                </Button>
            }
        >
            <Head title="Memos & Announcements" />

            <div className="flex w-full flex-col gap-4 p-3 md:p-5">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div
                        role="tablist"
                        aria-label="Status"
                        className="flex flex-wrap gap-1.5"
                    >
                        {TABS.map((tab) => {
                            const active = (filters.status ?? null) === tab.key;

                            return (
                                <button
                                    key={tab.label}
                                    type="button"
                                    role="tab"
                                    aria-selected={active}
                                    onClick={() => go({ status: tab.key })}
                                    className={`min-h-11 cursor-pointer rounded-full px-4 text-sm font-bold transition md:min-h-9 ${
                                        active
                                            ? 'bg-green-700 text-white'
                                            : 'border border-gray-200 bg-white text-gray-900 hover:border-gray-400'
                                    }`}
                                >
                                    {tab.label}{' '}
                                    <span
                                        className={
                                            active
                                                ? 'text-green-100'
                                                : 'text-gray-500'
                                        }
                                    >
                                        {countFor(tab.key)}
                                    </span>
                                </button>
                            );
                        })}
                    </div>

                    <div className="relative w-full max-w-xs">
                        <Search
                            className="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400"
                            aria-hidden
                        />
                        <input
                            type="search"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Search by title..."
                            aria-label="Search by title"
                            className="min-h-11 w-full rounded-lg border border-gray-300 bg-white py-2 pr-4 pl-10 text-sm focus:ring-2 focus:ring-green-500 focus:outline-none md:min-h-9"
                        />
                    </div>
                </div>

                <Panel
                    title="All posts"
                    icon={Megaphone}
                    action={
                        <Link
                            href={removedAnnouncements()}
                            className={panelButton}
                        >
                            Removed announcements
                        </Link>
                    }
                >
                    {posts.data.length === 0 ? (
                        <PanelEmpty>Nothing here.</PanelEmpty>
                    ) : (
                        <table className="w-full text-left text-sm">
                            <thead className="max-md:sr-only">
                                <tr className="border-b border-gray-200 text-gray-500">
                                    <th className="px-4 py-2.5">Title</th>
                                    <th className="px-4 py-2.5">Type</th>
                                    <th className="px-4 py-2.5">Date</th>
                                    <th className="px-4 py-2.5">Status</th>
                                    <th className="px-4 py-2.5">Made by</th>
                                    <th className="px-4 py-2.5 text-right">
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {posts.data.map((post) => {
                                    const change = editOf(post);

                                    return (
                                        <tr
                                            key={`${post.type}-${post.id}`}
                                            className="border-b border-gray-200 last:border-0 hover:bg-gray-50 max-md:flex max-md:flex-col max-md:items-start max-md:gap-1 max-md:py-3"
                                        >
                                            <td className="px-4 py-2.5 font-bold break-words max-md:py-0">
                                                <Link
                                                    href={pageOf(post)}
                                                    className="text-green-700 hover:underline"
                                                >
                                                    {post.title}
                                                </Link>
                                            </td>
                                            <td className="px-4 py-2.5 text-gray-700 max-md:py-0">
                                                {POST_TYPE_LABELS[post.type]}
                                            </td>
                                            <td className="px-4 py-2.5 whitespace-nowrap text-gray-700 max-md:py-0">
                                                {formatMemoDate(post.date)}
                                            </td>
                                            <td className="px-4 py-2.5 max-md:py-0">
                                                <StatusBadge
                                                    status={post.status}
                                                />
                                                {post.publish_at && (
                                                    <span className="mt-1 block text-xs text-gray-500">
                                                        {formatMemoDateTime(
                                                            post.publish_at,
                                                        )}
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-2.5 text-gray-700 max-md:py-0">
                                                {post.created_by_name ?? (
                                                    <span className="text-gray-400">
                                                        —
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-2.5 max-md:py-0">
                                                <div className="flex flex-wrap justify-end gap-2 max-md:justify-start">
                                                    {change && (
                                                        <Link
                                                            href={change}
                                                            className={
                                                                panelButton
                                                            }
                                                            aria-label={`Edit ${post.title}`}
                                                        >
                                                            Edit
                                                        </Link>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    )}
                </Panel>

                <PageLinks links={posts.links} />
            </div>
        </AppLayout>
    );
}
