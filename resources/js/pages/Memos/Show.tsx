import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, ExternalLink } from 'lucide-react';
import MemoFilePreview from '@/components/memo-file-preview';
import { PageBody } from '@/components/page-body';
import AppLayout from '@/layouts/app-layout';
import { formatMemoDate } from '@/lib/memo-format';
import { index, show } from '@/routes/memos';
import type { BreadcrumbItem } from '@/types';
import type { EmployeeMemoDetail } from '@/types/memo';

interface Props {
    memo: EmployeeMemoDetail;
    file_url: string | null;
}

export default function MemosShow({ memo, file_url }: Props) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Memos & Announcements', href: index().url },
        { title: memo.subject, href: show(memo.id).url },
    ];

    return (
        <AppLayout
            breadcrumbs={breadcrumbs}
            title="Memo"
            subtitle={formatMemoDate(memo.memo_date)}
        >
            <Head title={memo.subject} />

            <PageBody narrow>
                <Link
                    href={index().url}
                    className="inline-flex items-center gap-1.5 self-start text-sm font-medium text-gray-600 transition hover:text-green-700"
                >
                    <ArrowLeft className="h-4 w-4" /> Back to the list
                </Link>

                <article className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm sm:p-8">
                    <h2 className="text-2xl font-bold break-words text-gray-900">
                        {memo.subject}
                    </h2>

                    <dl className="mt-4 grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm">
                        <dt className="font-semibold text-gray-600">Date:</dt>
                        <dd className="text-gray-800">
                            {formatMemoDate(memo.memo_date)}
                        </dd>
                    </dl>

                    {file_url && (
                        <div className="mt-5 flex flex-wrap items-center gap-3 border-t border-gray-100 pt-5">
                            <a
                                href={file_url}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex items-center gap-1.5 rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-green-700"
                            >
                                <ExternalLink className="h-4 w-4" /> View /
                                Download
                            </a>
                            {memo.file_name && (
                                <span className="text-sm break-all text-gray-500">
                                    {memo.file_name}
                                </span>
                            )}
                        </div>
                    )}

                    {file_url && (
                        <div className="mt-5">
                            <MemoFilePreview
                                url={file_url}
                                fileName={memo.file_name}
                                subject={memo.subject}
                            />
                        </div>
                    )}
                </article>
            </PageBody>
        </AppLayout>
    );
}
