import { Head, Link, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useEffect, useState } from 'react';
import MemoFilePreview from '@/components/memo-file-preview';
import PageLinks from '@/components/page-links';
import AppLayout from '@/layouts/app-layout';
import { formatMemoDate } from '@/lib/memo-format';
import { show as showAnnouncement } from '@/routes/announcements';
import { index, show } from '@/routes/memos';
import type { BreadcrumbItem } from '@/types';
import type { PageLink } from '@/types/memo';
import {
    POST_TYPE_LABELS,
    type PostFilters,
    type PostRow,
    type PostType,
} from '@/types/post';

interface Props {
    posts: { data: PostRow[]; links: PageLink[]; total: number };
    filters: PostFilters;
    years: number[];
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Memos & Announcements', href: index().url },
];

// A memo and an announcement can have the same number.
const keyOf = (post: PostRow) => `${post.type}-${post.id}`;
const pageOf = (post: PostRow) =>
    post.type === 'memo' ? show(post.id).url : showAnnouncement(post.id).url;

const selectCls =
    'min-h-11 rounded-md border border-gray-300 bg-white px-3 text-sm outline-none focus:ring-2 focus:ring-green-500 md:min-h-10';

export default function MemosIndex({ posts, filters, years }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    // The one shown beside the list: the one picked, otherwise the newest on this page (also after a search or a new page).
    const [picked, setPicked] = useState<string | null>(null);
    const preview =
        posts.data.find((post) => keyOf(post) === picked) ?? posts.data[0];

    // Search as you type, a moment after you stop. Nothing is sent when the box already matches the list on screen: that covers
    // the first render, and React runs effects twice in development, so a "first render" flag cannot be trusted here.
    useEffect(() => {
        const wanted = search.trim();
        if (wanted === (filters.search ?? '')) return;
        const timer = setTimeout(() => go({ search: wanted || null }), 350);
        return () => clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    const go = (change: Partial<PostFilters>) => {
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

    return (
        <AppLayout
            breadcrumbs={breadcrumbs}
            title="Memos & Announcements"
            subtitle="Official memos and notices from HR."
        >
            <Head title="Memos & Announcements" />

            <div className="flex w-full flex-col gap-4 p-3 md:p-5">
                <div className="flex flex-wrap items-center gap-3">
                    <select
                        aria-label="Filter by type"
                        value={filters.type ?? ''}
                        onChange={(e) =>
                            go({
                                type: (e.target.value ||
                                    null) as PostType | null,
                            })
                        }
                        className={selectCls}
                    >
                        <option value="">All types</option>
                        <option value="memo">Memos</option>
                        <option value="announcement">Announcements</option>
                    </select>

                    <select
                        aria-label="Filter by year"
                        value={filters.year ?? ''}
                        onChange={(e) =>
                            go({
                                year: e.target.value
                                    ? Number(e.target.value)
                                    : null,
                            })
                        }
                        className={selectCls}
                    >
                        <option value="">All years</option>
                        {years.map((year) => (
                            <option key={year} value={year}>
                                {year}
                            </option>
                        ))}
                    </select>

                    <div className="relative w-full max-w-xs">
                        <Search
                            className="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400"
                            aria-hidden
                        />
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Search by title..."
                            aria-label="Search by title"
                            className="min-h-11 w-full rounded-md border border-gray-300 bg-white pr-4 pl-10 text-sm focus:ring-2 focus:ring-green-500 focus:outline-none md:min-h-10"
                        />
                    </div>
                </div>

                {/* Wide screens: the list on the left, the chosen file on the right. Narrow ones: the list only. */}
                <div className="grid items-start gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
                    <div className="min-w-0">
                        <div className="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                            <div className="overflow-auto">
                                <table className="w-full text-sm">
                                    <thead className="border-b border-gray-200 bg-gray-50 text-gray-500">
                                        <tr>
                                            <th className="px-4 py-2.5 text-left">
                                                Title
                                            </th>
                                            <th className="px-4 py-2.5 text-left">
                                                Date
                                            </th>
                                            <th className="hidden px-4 py-2.5 text-right lg:table-cell">
                                                Preview
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-gray-200">
                                        {posts.data.length === 0 ? (
                                            <tr>
                                                <td
                                                    colSpan={3}
                                                    className="py-12 text-center text-gray-500"
                                                >
                                                    Nothing found.
                                                </td>
                                            </tr>
                                        ) : (
                                            posts.data.map((post) => {
                                                const shown =
                                                    preview &&
                                                    keyOf(post) ===
                                                        keyOf(preview);

                                                return (
                                                    <tr
                                                        key={keyOf(post)}
                                                        className={`hover:bg-gray-50 ${shown ? 'lg:bg-green-50' : ''}`}
                                                    >
                                                        <td className="px-4 py-3">
                                                            <Link
                                                                href={pageOf(
                                                                    post,
                                                                )}
                                                                className="font-bold break-words text-green-700 hover:underline"
                                                            >
                                                                {post.title}
                                                            </Link>
                                                            <span className="block text-gray-500">
                                                                {
                                                                    POST_TYPE_LABELS[
                                                                        post
                                                                            .type
                                                                    ]
                                                                }
                                                            </span>
                                                        </td>
                                                        <td className="px-4 py-3 whitespace-nowrap text-gray-700">
                                                            {formatMemoDate(
                                                                post.date,
                                                            )}
                                                        </td>
                                                        <td className="hidden px-4 py-3 text-right lg:table-cell">
                                                            <button
                                                                type="button"
                                                                onClick={() =>
                                                                    setPicked(
                                                                        keyOf(
                                                                            post,
                                                                        ),
                                                                    )
                                                                }
                                                                aria-pressed={
                                                                    !!shown
                                                                }
                                                                aria-label={`Preview ${post.title}`}
                                                                className={`min-h-9 cursor-pointer rounded-md border px-3 text-sm font-bold transition ${
                                                                    shown
                                                                        ? 'border-green-600 bg-green-600 text-white'
                                                                        : 'border-gray-200 text-gray-900 hover:border-gray-400'
                                                                }`}
                                                            >
                                                                {shown
                                                                    ? 'Showing'
                                                                    : 'Show'}
                                                            </button>
                                                        </td>
                                                    </tr>
                                                );
                                            })
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <PageLinks links={posts.links} />
                    </div>

                    {preview && (
                        <section
                            aria-label="Preview"
                            className="sticky top-20 hidden min-w-0 rounded-lg border border-gray-200 bg-white p-4 shadow-sm lg:block"
                        >
                            <div className="mb-3 flex flex-wrap items-start justify-between gap-3">
                                <div className="min-w-0">
                                    <h2 className="text-base font-bold break-words text-gray-900">
                                        {preview.title}
                                    </h2>
                                    <p className="text-sm text-gray-500">
                                        {POST_TYPE_LABELS[preview.type]},{' '}
                                        {formatMemoDate(preview.date)}
                                    </p>
                                </div>
                                <Link
                                    href={pageOf(preview)}
                                    className="shrink-0 text-sm font-bold text-green-700 hover:underline"
                                >
                                    Open
                                </Link>
                            </div>
                            {preview.file_url ? (
                                // Keyed, so the viewer loads afresh when another one is picked.
                                <MemoFilePreview
                                    key={keyOf(preview)}
                                    url={preview.file_url}
                                    fileName={preview.file_name}
                                    subject={preview.title}
                                />
                            ) : (
                                <p className="rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-600">
                                    This one has no file.
                                </p>
                            )}
                        </section>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
