import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, ExternalLink, Pencil, Trash2 } from 'lucide-react';
import { useState } from 'react';
import Swal from 'sweetalert2';
import MemoFilePreview from '@/components/memo-file-preview';
import { PageBody } from '@/components/page-body';
import AppLayout from '@/layouts/app-layout';
import { formatMemoDate, formatMemoDateTime } from '@/lib/memo-format';
import { MEMO_MAX } from '@/lib/memo-limits';
import {
    destroy,
    edit,
    file,
    index,
    publish,
    restore,
    show,
    withdraw,
} from '@/routes/admin/memos';
import type { BreadcrumbItem } from '@/types';
import type { MemoCan, MemoDetail, MemoEvent } from '@/types/memo';
import StatusBadge from './StatusBadge';

interface Props {
    memo: MemoDetail;
    events: MemoEvent[];
    can: MemoCan;
}

function toast(text: string) {
    Swal.fire({
        icon: 'success',
        text,
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 2500,
        timerProgressBar: true,
    });
}

const secondaryBtn =
    'inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-60';
const primaryBtn =
    'inline-flex items-center gap-1.5 rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-green-700 disabled:cursor-not-allowed disabled:opacity-60';

export default function MemosShow({ memo, events, can }: Props) {
    const [busy, setBusy] = useState(false);
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Memos & Announcements', href: index().url },
        { title: memo.subject, href: show(memo.id).url },
    ];

    // One place for every action: show the server's plain messages when it refuses, a toast when it works.
    const send = (
        run: (options: Parameters<typeof router.post>[2]) => void,
        failTitle: string,
        done: string,
    ) => {
        setBusy(true);
        run({
            preserveScroll: true,
            onSuccess: () => toast(done),
            onError: (errs) =>
                Swal.fire({
                    icon: 'error',
                    title: failTitle,
                    text: Object.values(errs).join(' '),
                    confirmButtonColor: '#dc2626',
                }),
            onFinish: () => setBusy(false),
        });
    };

    const publishMemo = async () => {
        const result = await Swal.fire({
            icon: 'question',
            title: memo.publish_at
                ? 'Publish this memo now?'
                : 'Publish this memo?',
            text: 'Employees are told by a bell notice and an email. After publishing it cannot be edited: to correct it, withdraw it and publish a new memo.',
            showCancelButton: true,
            confirmButtonColor: '#16a34a',
            cancelButtonColor: '#6b7280',
            confirmButtonText: memo.publish_at ? 'Publish now' : 'Publish',
        });
        if (!result.isConfirmed) return;
        send(
            (options) => router.post(publish(memo.id).url, {}, options),
            'Could not publish',
            'Memo published. Employees have been notified.',
        );
    };

    const withdrawMemo = async () => {
        const result = await Swal.fire({
            icon: 'warning',
            title: 'Withdraw this memo?',
            text: 'Employees will no longer see it and its notices are removed. HR keeps it and can restore it later.',
            input: 'textarea',
            inputLabel: 'Why is it being withdrawn?',
            inputAttributes: {
                maxlength: String(MEMO_MAX.withdraw_reason),
                'aria-label': 'Reason for withdrawing',
            },
            inputValidator: (value) =>
                value.trim() ? undefined : 'Please say why.',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Withdraw',
        });
        if (!result.isConfirmed) return;
        send(
            (options) =>
                router.post(
                    withdraw(memo.id).url,
                    { reason: result.value },
                    options,
                ),
            'Could not withdraw',
            'Memo withdrawn.',
        );
    };

    const restoreMemo = async () => {
        const result = await Swal.fire({
            icon: 'question',
            title: 'Restore this memo?',
            text: 'Employees can see it again. They are not notified a second time.',
            showCancelButton: true,
            confirmButtonColor: '#16a34a',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Restore',
        });
        if (!result.isConfirmed) return;
        send(
            (options) => router.post(restore(memo.id).url, {}, options),
            'Could not restore',
            'Memo restored.',
        );
    };

    const deleteDraft = async () => {
        const result = await Swal.fire({
            icon: 'warning',
            title: 'Delete this draft?',
            text: 'Its file is removed. The history keeps a line saying it was deleted.',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Delete',
        });
        if (!result.isConfirmed) return;
        setBusy(true);
        router.delete(destroy(memo.id).url, {
            onSuccess: () => toast('Draft deleted.'),
            onError: (errs) =>
                Swal.fire({
                    icon: 'error',
                    title: 'Could not delete',
                    text: Object.values(errs).join(' '),
                    confirmButtonColor: '#dc2626',
                }),
            onFinish: () => setBusy(false),
        });
    };

    return (
        <AppLayout
            breadcrumbs={breadcrumbs}
            title="Memo or announcement"
            subtitle="Details, file and history."
        >
            <Head title={memo.subject} />

            <PageBody className="mx-auto max-w-5xl">
                <Link
                    href={index().url}
                    className="inline-flex items-center gap-1.5 self-start text-sm font-medium text-gray-600 transition hover:text-green-700"
                >
                    <ArrowLeft className="h-4 w-4" /> Back to all posts
                </Link>

                <div className="mb-6 flex flex-wrap items-start justify-between gap-4">
                    <div className="min-w-0">
                        <div className="flex flex-wrap items-center gap-2">
                            <StatusBadge
                                status={
                                    memo.publish_at ? 'scheduled' : memo.status
                                }
                            />
                        </div>
                        <h2 className="mt-2 text-2xl font-bold break-words text-gray-900">
                            {memo.subject}
                        </h2>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        {can.edit && (
                            <Link
                                href={edit(memo.id).url}
                                className={secondaryBtn}
                            >
                                <Pencil className="h-4 w-4" /> Edit
                            </Link>
                        )}
                        {memo.has_file && (
                            <a
                                href={file(memo.id).url}
                                target="_blank"
                                rel="noopener noreferrer"
                                className={secondaryBtn}
                            >
                                <ExternalLink className="h-4 w-4" /> View file
                            </a>
                        )}
                        {can.publish && (
                            <button
                                type="button"
                                onClick={publishMemo}
                                disabled={busy}
                                className={`cursor-pointer ${primaryBtn}`}
                            >
                                {memo.publish_at ? 'Publish now' : 'Publish'}
                            </button>
                        )}
                        {can.restore && (
                            <button
                                type="button"
                                onClick={restoreMemo}
                                disabled={busy}
                                className={`cursor-pointer ${primaryBtn}`}
                            >
                                Restore
                            </button>
                        )}
                        {can.withdraw && (
                            <button
                                type="button"
                                onClick={withdrawMemo}
                                disabled={busy}
                                className="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-red-300 px-4 py-2 text-sm font-medium text-red-600 transition hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                Withdraw
                            </button>
                        )}
                        {can.delete && (
                            <button
                                type="button"
                                onClick={deleteDraft}
                                disabled={busy}
                                aria-label="Delete draft"
                                title="Delete draft"
                                className="cursor-pointer rounded-lg p-2 text-red-500 transition hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <Trash2 className="h-4 w-4" />
                            </button>
                        )}
                    </div>
                </div>

                {memo.publish_at && (
                    <div
                        role="status"
                        className="mb-6 rounded-lg border border-gray-200 bg-blue-50 px-4 py-3 text-sm text-blue-700"
                    >
                        <p className="font-semibold">
                            Scheduled to publish on{' '}
                            {formatMemoDateTime(memo.publish_at)}.
                        </p>
                        <p className="mt-0.5">Employees cannot see it yet.</p>
                    </div>
                )}

                {memo.status === 'withdrawn' && (
                    <div
                        role="status"
                        className="mb-6 rounded-xl border border-orange-200 bg-orange-50 px-4 py-3 text-sm text-orange-800"
                    >
                        <p className="font-semibold">
                            Withdrawn. Employees cannot see this memo.
                        </p>
                        {memo.withdrawn_reason && (
                            <p className="mt-0.5 break-words">
                                Reason: {memo.withdrawn_reason}
                            </p>
                        )}
                    </div>
                )}

                <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                    <div className="space-y-6">
                        <section
                            className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm"
                            aria-label="Memo"
                        >
                            <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm">
                                <dt className="font-semibold text-gray-600">
                                    Date:
                                </dt>
                                <dd className="text-gray-800">
                                    {formatMemoDate(memo.memo_date)}
                                </dd>
                                {memo.published_at && (
                                    <>
                                        <dt className="font-semibold text-gray-600">
                                            Published:
                                        </dt>
                                        <dd className="text-gray-800">
                                            {formatMemoDateTime(
                                                memo.published_at,
                                            )}
                                            {memo.published_by_name && (
                                                <>
                                                    {' '}
                                                    by {memo.published_by_name}
                                                </>
                                            )}
                                        </dd>
                                    </>
                                )}
                                <dt className="font-semibold text-gray-600">
                                    File:
                                </dt>
                                <dd className="break-all text-gray-800">
                                    {memo.file_name ?? (
                                        <span className="text-gray-400 italic">
                                            None yet
                                        </span>
                                    )}
                                </dd>
                            </dl>

                            {memo.has_file && (
                                <div className="mt-5">
                                    <MemoFilePreview
                                        url={file(memo.id).url}
                                        fileName={memo.file_name}
                                        subject={memo.subject}
                                    />
                                </div>
                            )}
                        </section>
                    </div>

                    <section
                        className="h-fit rounded-lg border border-gray-200 bg-white p-6 shadow-sm"
                        aria-label="History"
                    >
                        <h2 className="mb-4 text-xs font-semibold tracking-wider text-gray-600 uppercase">
                            History
                        </h2>
                        {events.length === 0 ? (
                            <p className="text-sm text-gray-400 italic">
                                No history yet.
                            </p>
                        ) : (
                            <ol className="space-y-4 border-l-2 border-gray-100 pl-4">
                                {events.map((event) => (
                                    <li
                                        key={event.id}
                                        className="relative text-sm"
                                    >
                                        <span
                                            className="absolute top-1.5 -left-[1.4rem] h-2 w-2 rounded-full bg-green-500"
                                            aria-hidden="true"
                                        />
                                        <p className="font-medium break-words text-gray-800">
                                            {event.label}
                                        </p>
                                        <p className="text-xs text-gray-500">
                                            {event.user_name ?? 'System'} ·{' '}
                                            {formatMemoDateTime(
                                                event.created_at,
                                            )}
                                        </p>
                                    </li>
                                ))}
                            </ol>
                        )}
                    </section>
                </div>
            </PageBody>
        </AppLayout>
    );
}
