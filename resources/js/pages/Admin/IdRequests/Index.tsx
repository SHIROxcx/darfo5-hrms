import { Head, router } from '@inertiajs/react';
import { IdCard } from 'lucide-react';
import { useState } from 'react';
import Swal from 'sweetalert2';
import ArtaIdPreviewModal from '@/components/arta-id-preview-modal';
import { Panel, PanelEmpty } from '@/components/dashboard/panel';
import IdRequestHistoryTable from '@/components/id-request-history';
import IdRequestStatusLabel from '@/components/id-request-status';
import PageLinks from '@/components/page-links';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useReloadOn } from '@/hooks/use-reload-on';
import AppLayout from '@/layouts/app-layout';
import { index, update } from '@/routes/admin/id-requests';
import {
    ID_REQUEST_REASON_LABELS,
    type IdRequestHistoryRow,
    type IdRequestReason,
    type IdRequestStatus,
} from '@/types/id-request';
import type { PageLink } from '@/types/memo';

interface Row {
    id: number;
    name: string;
    employee_number: string | null;
    public_token: string;
    status: IdRequestStatus;
    reason: IdRequestReason | null;
    employee_note: string | null;
    hr_note: string | null;
    requested_at: string;
    history: IdRequestHistoryRow[];
}

interface Props {
    requests: { data: Row[]; links: PageLink[] };
    status: IdRequestStatus;
    counts: Record<IdRequestStatus, number>;
}

const TABS: { key: IdRequestStatus; label: string }[] = [
    { key: 'pending', label: 'Waiting for HR' },
    { key: 'returned', label: 'Needs correction' },
    { key: 'ready', label: 'Ready for pickup' },
    { key: 'claimed', label: 'Claimed' },
];

const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 2500,
    timerProgressBar: true,
});

// What HR is asked before each change. A note goes to the employee; sending back needs one.
const CHANGES = {
    ready: {
        title: 'Mark this ID ready for pickup?',
        text: 'Have you checked the details and printed the ID? The employee is told to claim it from HR.',
        label: 'Note for the employee (optional), such as where to claim it',
        button: 'Yes, it is ready',
    },
    returned: {
        title: 'Send this request back?',
        text: 'The employee is told to correct their details and send the request again.',
        label: 'What should the employee correct?',
        button: 'Send back',
    },
    claimed: {
        title: 'Mark this ID as claimed?',
        text: 'Only do this once the employee has the ID in hand.',
        label: undefined,
        button: 'Yes, claimed',
    },
} as const;

const dateText = (value: string) =>
    new Date(`${value}T00:00:00`).toLocaleDateString('en-GB', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });

const reasonText = (reason: IdRequestReason | null) =>
    reason ? ID_REQUEST_REASON_LABELS[reason] : '—';

// "3 requests since 4 January 2025 · last claimed 12 March 2026" — rows arrive newest first.
const summaryText = (rows: IdRequestHistoryRow[]) => {
    const count = `${rows.length} ${rows.length === 1 ? 'request' : 'requests'}`;
    const oldest = rows.at(-1)?.requested_at;
    const claimed = rows.find((row) => row.status === 'claimed')?.handled_at;

    return [
        oldest ? `${count} since ${dateText(oldest)}` : count,
        claimed ? `last claimed ${dateText(claimed)}` : null,
    ]
        .filter(Boolean)
        .join(' · ');
};

const smallButton =
    'inline-flex min-h-11 cursor-pointer items-center rounded-md border px-3 text-sm font-bold transition md:min-h-9';
const neutralButton = `${smallButton} border-gray-200 bg-white text-gray-900 hover:border-gray-400`;
const mainButton = `${smallButton} border-green-600 text-green-700 hover:border-green-700 hover:bg-green-50`;

export default function IdRequestsIndex({ requests, status, counts }: Props) {
    useReloadOn(
        ['notif:id-request-updated', 'notif:new-notification'],
        ['requests', 'counts'],
    );

    const [printing, setPrinting] = useState<string | null>(null);
    const [historyOf, setHistoryOf] = useState<Row | null>(null);

    const showTab = (key: IdRequestStatus) =>
        router.get(
            index().url,
            { status: key },
            { preserveScroll: true, preserveState: true, replace: true },
        );

    const change = (row: Row, next: keyof typeof CHANGES) => {
        const copy = CHANGES[next];

        Swal.fire({
            title: copy.title,
            text: copy.text,
            icon: 'question',
            input: copy.label ? 'textarea' : undefined,
            inputLabel: copy.label,
            inputAttributes: { maxlength: '500' },
            inputValidator:
                next === 'returned'
                    ? (value: string) =>
                          value.trim() ? undefined : 'Write a note first.'
                    : undefined,
            showCancelButton: true,
            confirmButtonColor: '#15803d',
            cancelButtonColor: '#6b7280',
            confirmButtonText: copy.button,
        }).then((result) => {
            if (!result.isConfirmed) return;

            router.put(
                update(row.id).url,
                {
                    status: next,
                    note: copy.label
                        ? String(result.value ?? '').trim() || null
                        : null,
                },
                {
                    preserveScroll: true,
                    onSuccess: () =>
                        Toast.fire({
                            icon: 'success',
                            title: 'ID request updated.',
                        }),
                    onError: (errors) =>
                        Toast.fire({
                            icon: 'error',
                            title:
                                Object.values(errors)[0] ??
                                'Something went wrong.',
                        }),
                },
            );
        });
    };

    return (
        <AppLayout
            title="ID Requests"
            subtitle="Check each request, print the ID, then mark it ready."
        >
            <Head title="ID Requests" />

            {printing && (
                <ArtaIdPreviewModal
                    userToken={printing}
                    onClose={() => setPrinting(null)}
                />
            )}

            <div className="flex w-full flex-col gap-4 p-3 md:p-5">
                <div
                    role="tablist"
                    aria-label="Request status"
                    className="flex flex-wrap gap-1.5"
                >
                    {TABS.map((tab) => {
                        const active = status === tab.key;

                        return (
                            <button
                                key={tab.key}
                                type="button"
                                role="tab"
                                aria-selected={active}
                                onClick={() => showTab(tab.key)}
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
                                    {counts[tab.key]}
                                </span>
                            </button>
                        );
                    })}
                </div>

                <Panel
                    title="ID requests"
                    icon={IdCard}
                    footer={
                        status === 'pending'
                            ? 'Oldest requests are listed first.'
                            : undefined
                    }
                >
                    {requests.data.length === 0 ? (
                        <PanelEmpty>No requests here.</PanelEmpty>
                    ) : (
                        <table className="w-full text-left text-sm">
                            <thead className="max-md:sr-only">
                                <tr className="border-b border-gray-200 text-gray-500">
                                    <th className="px-4 py-2.5">Employee</th>
                                    <th className="px-4 py-2.5">Sent</th>
                                    <th className="px-4 py-2.5">Status</th>
                                    <th className="px-4 py-2.5">Note</th>
                                    <th className="px-4 py-2.5 text-right">
                                        Action
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {requests.data.map((row) => (
                                    <tr
                                        key={row.id}
                                        className="border-b border-gray-200 last:border-0 hover:bg-gray-50 max-md:flex max-md:flex-col max-md:items-start max-md:gap-1 max-md:py-3"
                                    >
                                        <td className="px-4 py-2.5 max-md:py-0">
                                            <span className="font-bold text-gray-900">
                                                {row.name}
                                            </span>
                                            <span className="block text-gray-500">
                                                {row.employee_number ??
                                                    'No employee number'}
                                            </span>
                                            {row.reason && (
                                                <span className="block text-gray-500">
                                                    {reasonText(row.reason)}
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-4 py-2.5 whitespace-nowrap max-md:py-0">
                                            {dateText(row.requested_at)}
                                        </td>
                                        <td className="px-4 py-2.5 max-md:py-0">
                                            <IdRequestStatusLabel
                                                status={row.status}
                                            />
                                        </td>
                                        <td className="max-w-xs px-4 py-2.5 text-gray-700 max-md:py-0">
                                            {row.hr_note ?? (
                                                <span className="text-gray-400">
                                                    —
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-4 py-2.5 max-md:py-0">
                                            <div className="flex flex-wrap justify-end gap-2 max-md:justify-start">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        setHistoryOf(row)
                                                    }
                                                    className={neutralButton}
                                                >
                                                    History
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        setPrinting(
                                                            row.public_token,
                                                        )
                                                    }
                                                    className={
                                                        row.status === 'pending'
                                                            ? mainButton
                                                            : neutralButton
                                                    }
                                                >
                                                    Check and print
                                                </button>
                                                {row.status === 'pending' && (
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            change(row, 'ready')
                                                        }
                                                        className={mainButton}
                                                    >
                                                        Ready for pickup
                                                    </button>
                                                )}
                                                {row.status === 'ready' && (
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            change(
                                                                row,
                                                                'claimed',
                                                            )
                                                        }
                                                        className={mainButton}
                                                    >
                                                        Mark claimed
                                                    </button>
                                                )}
                                                {(row.status === 'pending' ||
                                                    row.status === 'ready') && (
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            change(
                                                                row,
                                                                'returned',
                                                            )
                                                        }
                                                        className={
                                                            neutralButton
                                                        }
                                                    >
                                                        Send back
                                                    </button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </Panel>

                <PageLinks links={requests.links} />
            </div>

            <Dialog
                open={historyOf !== null}
                onOpenChange={(open) => {
                    if (!open) setHistoryOf(null);
                }}
            >
                <DialogContent className="max-h-[85vh] overflow-y-auto sm:max-w-3xl">
                    <DialogHeader>
                        <DialogTitle>
                            ID history — {historyOf?.name}
                        </DialogTitle>
                        <DialogDescription>
                            {historyOf
                                ? summaryText(historyOf.history)
                                : 'Everything this employee asked for.'}
                        </DialogDescription>
                    </DialogHeader>
                    {historyOf && (
                        <div className="-mx-6">
                            <IdRequestHistoryTable rows={historyOf.history} />
                        </div>
                    )}
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
