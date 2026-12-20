import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, ExternalLink } from 'lucide-react';
import { fileIcon } from '@/components/announcements/file-icon';
import MemoFilePreview from '@/components/memo-file-preview';
import { PageBody } from '@/components/page-body';
import AppLayout from '@/layouts/app-layout';
import { formatMemoDate } from '@/lib/memo-format';
import { show } from '@/routes/announcements';
import { index } from '@/routes/memos';
import type { BreadcrumbItem } from '@/types';

interface Props {
    announcement: {
        id: number;
        title: string;
        date: string;
        /** Text of an announcement written before they became files. */
        body: string | null;
        files: { name: string; url: string }[];
    };
}

export default function AnnouncementShow({ announcement }: Props) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Memos & Announcements', href: index().url },
        { title: announcement.title, href: show(announcement.id).url },
    ];
    const first = announcement.files[0];

    return (
        <AppLayout
            breadcrumbs={breadcrumbs}
            title="Announcement"
            subtitle={formatMemoDate(announcement.date)}
        >
            <Head title={announcement.title} />

            <PageBody narrow>
                <Link
                    href={index().url}
                    className="inline-flex items-center gap-1.5 self-start text-sm font-medium text-gray-600 transition hover:text-green-700"
                >
                    <ArrowLeft className="h-4 w-4" aria-hidden /> Back to the
                    list
                </Link>

                <article className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm sm:p-8">
                    <h2 className="text-2xl font-bold break-words text-gray-900">
                        {announcement.title}
                    </h2>
                    <p className="mt-1 text-sm text-gray-500">
                        Announcement, {formatMemoDate(announcement.date)}
                    </p>

                    {announcement.body && (
                        <p className="mt-4 text-sm leading-relaxed break-words whitespace-pre-wrap text-gray-800">
                            {announcement.body}
                        </p>
                    )}

                    {announcement.files.length > 0 && (
                        <ul className="mt-5 space-y-2 border-t border-gray-100 pt-5">
                            {announcement.files.map((file) => (
                                <li key={file.url}>
                                    <a
                                        href={file.url}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="flex min-h-11 items-center gap-2 rounded-md border border-gray-200 px-3 py-2 text-sm hover:border-green-600 hover:bg-green-50"
                                    >
                                        <span className="shrink-0 text-green-700">
                                            {fileIcon(file.name)}
                                        </span>
                                        <span className="min-w-0 flex-1 break-all">
                                            {file.name}
                                        </span>
                                        <ExternalLink
                                            className="size-4 shrink-0 text-gray-500"
                                            aria-hidden
                                        />
                                    </a>
                                </li>
                            ))}
                        </ul>
                    )}

                    {first && (
                        <div className="mt-5">
                            <MemoFilePreview
                                url={first.url}
                                fileName={first.name}
                                subject={announcement.title}
                            />
                        </div>
                    )}
                </article>
            </PageBody>
        </AppLayout>
    );
}
