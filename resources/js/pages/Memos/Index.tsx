import { Head, Link, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useEffect, useState } from 'react';
import MemoFilePreview from '@/components/memo-file-preview';
import PageLinks from '@/components/page-links';
import AppLayout from '@/layouts/app-layout';
import { formatMemoDate } from '@/lib/memo-format';
import { index, show } from '@/routes/memos';
import type { BreadcrumbItem } from '@/types';
import type {
    EmployeeMemoFilters,
    EmployeeMemoRow,
    PageLink,
} from '@/types/memo';

interface Props {
    memos: { data: EmployeeMemoRow[]; links: PageLink[]; total: number };
    filters: EmployeeMemoFilters;
    years: number[];
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Memos', href: index().url }];

export default function MemosIndex({ memos, filters, years }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    // The memo shown beside the list: the one picked, otherwise the newest on this page (also after a search or a new page).
    const [pickedId, setPickedId] = useState<number | null>(null);
    const preview =
        memos.data.find((memo) => memo.id === pickedId) ?? memos.data[0];

    // Search as you type, a moment after you stop. Nothing is sent when the box already matches the list on screen: that covers
    // the first render, and React runs effects twice in development, so a "first render" flag cannot be trusted here.
    useEffect(() => {
        const wanted = search.trim();
        if (wanted === (filters.search ?? '')) return;
        const timer = setTimeout(() => go({ search: wanted || null }), 350);
        return () => clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    const go = (change: Partial<EmployeeMemoFilters>) => {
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
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Memos" />

            <div className="mx-auto w-full px-4 py-6 sm:px-6 lg:px-8">
                <div className="mb-6">
                    <h1 className="text-2xl font-bold text-gray-900">Memos</h1>
                    <p className="mt-1 text-sm text-gray-500">
                        Official memos from HR.
                    </p>
                </div>

                <div className="mb-4 flex flex-wrap items-center gap-3">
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
                        className="rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-green-500"
                    >
                        <option value="">All years</option>
                        {years.map((year) => (
                            <option key={year} value={year}>
                                {year}
                            </option>
                        ))}
                    </select>

                    <div className="relative w-full max-w-xs">
                        <Search className="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400" />
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Search by subject..."
                            aria-label="Search memos by subject"
                            className="w-full rounded-lg border border-gray-300 py-2 pr-4 pl-10 text-sm focus:ring-2 focus:ring-green-500 focus:outline-none"
                        />
                    </div>
                </div>

                {/* Wide screens: the list on the left, the chosen memo's file on the right. Narrow ones: the list only. */}
                <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
                    <div className="min-w-0">
                        <div className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                            <div className="overflow-auto">
                                <table className="w-full text-sm">
                                    <thead className="sticky top-0 z-10 border-b border-gray-100 bg-gray-50 text-xs tracking-wider text-gray-600 uppercase">
                                        <tr>
                                            <th className="px-4 py-5 text-left">
                                                Subject
                                            </th>
                                            <th className="px-4 py-5 text-left">
                                                Date
                                            </th>
                                            <th className="hidden px-4 py-5 text-right lg:table-cell">
                                                Preview
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-gray-100">
                                        {memos.data.length === 0 ? (
                                            <tr>
                                                <td
                                                    colSpan={3}
                                                    className="py-12 text-center text-gray-400 italic"
                                                >
                                                    No memos found.
                                                </td>
                                            </tr>
                                        ) : (
                                            memos.data.map((memo) => (
                                                <tr
                                                    key={memo.id}
                                                    className={`transition hover:bg-gray-50 ${memo.id === preview?.id ? 'lg:bg-green-50' : ''}`}
                                                >
                                                    <td className="px-4 py-3">
                                                        <Link
                                                            href={
                                                                show(memo.id)
                                                                    .url
                                                            }
                                                            className="font-medium text-gray-800 hover:text-green-700 hover:underline"
                                                        >
                                                            {memo.subject}
                                                        </Link>
                                                    </td>
                                                    <td className="px-4 py-3 whitespace-nowrap text-gray-700">
                                                        {formatMemoDate(
                                                            memo.memo_date,
                                                        )}
                                                    </td>
                                                    <td className="hidden px-4 py-3 text-right lg:table-cell">
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                setPickedId(
                                                                    memo.id,
                                                                )
                                                            }
                                                            aria-pressed={
                                                                memo.id ===
                                                                preview?.id
                                                            }
                                                            aria-label={`Preview ${memo.subject}`}
                                                            className={`cursor-pointer rounded-lg border px-3 py-1 text-xs font-medium transition ${
                                                                memo.id ===
                                                                preview?.id
                                                                    ? 'border-green-600 bg-green-600 text-white'
                                                                    : 'border-gray-300 text-gray-700 hover:bg-gray-50'
                                                            }`}
                                                        >
                                                            {memo.id ===
                                                            preview?.id
                                                                ? 'Showing'
                                                                : 'Show'}
                                                        </button>
                                                    </td>
                                                </tr>
                                            ))
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <PageLinks links={memos.links} />
                    </div>

                    {preview && (
                        <section
                            aria-label="Memo preview"
                            className="sticky top-4 hidden min-w-0 rounded-xl border border-gray-200 bg-white p-4 shadow-sm lg:block"
                        >
                            <div className="mb-3 flex flex-wrap items-start justify-between gap-3">
                                <div className="min-w-0">
                                    <h2 className="text-base font-semibold break-words text-gray-900">
                                        {preview.subject}
                                    </h2>
                                    <p className="text-sm text-gray-500">
                                        {formatMemoDate(preview.memo_date)}
                                    </p>
                                </div>
                                <Link
                                    href={show(preview.id).url}
                                    className="shrink-0 text-sm font-medium text-green-700 hover:underline"
                                >
                                    Open memo
                                </Link>
                            </div>
                            {preview.file_url ? (
                                // Keyed on the memo, so the viewer loads afresh when another one is picked.
                                <MemoFilePreview
                                    key={preview.id}
                                    url={preview.file_url}
                                    fileName={preview.file_name}
                                    subject={preview.subject}
                                />
                            ) : (
                                <p className="rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-600">
                                    This memo has no file.
                                </p>
                            )}
                        </section>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
