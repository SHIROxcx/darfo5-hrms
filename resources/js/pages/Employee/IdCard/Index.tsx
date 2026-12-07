import { Head, Link, useForm } from '@inertiajs/react';
import { ClipboardCheck, History, IdCard, Send } from 'lucide-react';
import type { ReactNode } from 'react';
import Swal from 'sweetalert2';
import { Panel, PanelEmpty, panelButton } from '@/components/dashboard/panel';
import IdRequestHistoryTable from '@/components/id-request-history';
import IdRequestStatusLabel from '@/components/id-request-status';
import InputError from '@/components/input-error';
import PageLinks from '@/components/page-links';
import { StatusDot } from '@/components/status-dot';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { useReloadOn } from '@/hooks/use-reload-on';
import AppLayout from '@/layouts/app-layout';
import { preview, store } from '@/routes/id-requests';
import { index as pdsIndex } from '@/routes/pds';
import { show as profileShow } from '@/routes/profile';
import {
    ID_REQUEST_REASONS,
    type IdRequestHistoryRow,
    type IdRequestReason,
    type IdRequestStatus,
} from '@/types/id-request';
import type { PageLink } from '@/types/memo';

interface Props {
    card: {
        employee_number: string | null;
        name: string;
        position: string | null;
        office: string | null;
    };
    missing: {
        label: string;
        fix: 'pds' | 'profile' | 'hr';
        section: string | null;
    }[];
    idRequest: {
        status: IdRequestStatus;
        reason: IdRequestReason | null;
        employee_note: string | null;
        hr_note: string | null;
        requested_at: string;
    } | null;
    history: { data: IdRequestHistoryRow[]; links: PageLink[] };
}

const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 2500,
    timerProgressBar: true,
});

// What the person reads for each status.
const STATUS_TEXT: Record<IdRequestStatus, string> = {
    pending: 'HR will check your details and print your ID.',
    ready: 'Your ID is printed. Please claim it from HR in person.',
    returned: 'Correct the details below, then send your request again.',
    claimed: 'You claimed this ID. You can ask for a new one below.',
};

// These two are the labels the server gives in `missing`, so a row can tell whether its detail is there.
const PHOTO = 'Profile photo';
const SIGNATURE = 'Signature';

const dateText = (value: string) =>
    new Date(`${value}T00:00:00`).toLocaleDateString('en-GB', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });

const field =
    'min-h-11 w-full rounded-md border border-gray-300 bg-white px-3 text-sm text-gray-900 outline-none focus:ring-2 focus:ring-green-500 md:min-h-10';

export default function IdCardIndex({
    card,
    missing,
    idRequest,
    history,
}: Props) {
    useReloadOn(['notif:id-request-updated'], ['idRequest', 'history']);

    // A returned request keeps what the person wrote, so sending it again only needs a fix, not the whole form again.
    const form = useForm({
        confirmed: false,
        reason: (idRequest?.reason ?? '') as IdRequestReason | '',
        employee_note: idRequest?.employee_note ?? '',
    });
    // The server also refuses with a "request" message (details missing, or one already open).
    const errors: Record<string, string | undefined> = form.errors;
    const open =
        idRequest?.status === 'pending' || idRequest?.status === 'ready';
    const sendAgain = idRequest?.status === 'returned';

    const send = () =>
        form.post(store().url, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                Toast.fire({
                    icon: 'success',
                    title: 'Your ID request was sent.',
                });
            },
        });

    const gap = (label: string) => missing.find((item) => item.label === label);

    // One row per thing on the card. `checked: false` means the server does not require it, so it shows no status.
    const rows: {
        label: string;
        value: string | null;
        hint: string;
        checked?: boolean;
    }[] = [
        {
            label: 'Employee number',
            value: card.employee_number,
            hint: 'From your PDS, section I. Personal Information.',
        },
        {
            label: 'Name',
            value: card.name,
            hint: 'From your account.',
            checked: false,
        },
        {
            label: 'Position',
            value: card.position,
            hint: 'Set by HR on your employee record.',
        },
        {
            label: 'Office',
            value: card.office,
            hint: 'Set by HR on your employee record.',
        },
        {
            label: PHOTO,
            value: gap(PHOTO) ? null : 'Added',
            hint: 'The ID prints your profile photo. The passport-size photo in your PDS is only used on the PDS form.',
        },
        {
            label: SIGNATURE,
            value: gap(SIGNATURE) ? null : 'Added',
            hint: 'From your PDS, section X. References & ID.',
        },
    ];

    // What the person can do about a row. Nothing while HR has the request: the card must stay as HR checks it.
    const action = (label: string): ReactNode => {
        if (open) return null;

        const item = gap(label);

        if (label === PHOTO) {
            return (
                <Link href={profileShow()} className={panelButton}>
                    {item ? 'Add photo' : 'Change photo'}
                </Link>
            );
        }

        if (item?.fix === 'pds') {
            return (
                <Link
                    href={pdsIndex({
                        query: { section: item.section ?? 'personal' },
                    })}
                    className={panelButton}
                >
                    Add in PDS
                </Link>
            );
        }

        if (item?.fix === 'hr') {
            return (
                <span className="text-sm text-gray-500">Ask HR to set it.</span>
            );
        }

        return null;
    };

    return (
        <AppLayout
            title="My ID"
            subtitle="Check the details on your ID, then ask HR to print it."
        >
            <Head title="My ID" />

            <div className="flex w-full flex-col gap-4 p-3 md:p-5">
                {idRequest && (
                    <Panel title="My request" icon={Send}>
                        <div className="flex flex-col gap-2 px-4 py-4 text-sm">
                            <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <IdRequestStatusLabel
                                    status={idRequest.status}
                                />
                                <span className="text-gray-500">
                                    Sent on {dateText(idRequest.requested_at)}
                                </span>
                            </div>
                            <p className="text-gray-700">
                                {STATUS_TEXT[idRequest.status]}
                            </p>
                            <p className="text-gray-700">
                                <span className="font-bold">Reason:</span>{' '}
                                {idRequest.reason
                                    ? ID_REQUEST_REASONS.find(
                                          (item) =>
                                              item.value === idRequest.reason,
                                      )?.label
                                    : '—'}
                                {idRequest.employee_note && (
                                    <span className="text-gray-500">
                                        {' — '}
                                        {idRequest.employee_note}
                                    </span>
                                )}
                            </p>
                            {idRequest.hr_note && (
                                <p className="rounded-md border border-gold-200 bg-gold-50 px-3 py-2 text-gray-900">
                                    <span className="font-bold">
                                        Note from HR:
                                    </span>{' '}
                                    {idRequest.hr_note}
                                </p>
                            )}
                        </div>
                    </Panel>
                )}

                <div className="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_24rem]">
                    <Panel
                        title="Details on your ID"
                        icon={ClipboardCheck}
                        footer={
                            open
                                ? undefined
                                : 'These come from your profile and PDS. Fix a wrong detail there before you send the request.'
                        }
                    >
                        <ul className="divide-y divide-gray-200">
                            {rows.map((row) => (
                                <li
                                    key={row.label}
                                    className="grid items-center gap-x-4 gap-y-1 px-4 py-3 sm:grid-cols-[8rem_minmax(0,1fr)_5rem_8.5rem]"
                                >
                                    <p className="text-sm text-gray-500">
                                        {row.label}
                                    </p>
                                    <div className="min-w-0">
                                        <p className="font-bold break-words text-gray-900">
                                            {row.value ?? (
                                                <span className="font-normal text-gray-500">
                                                    —
                                                </span>
                                            )}
                                        </p>
                                        <p className="text-sm text-gray-500">
                                            {row.hint}
                                        </p>
                                    </div>
                                    <div>
                                        {row.checked !== false && (
                                            <StatusDot
                                                tone={
                                                    gap(row.label)
                                                        ? 'red'
                                                        : 'green'
                                                }
                                            >
                                                {gap(row.label)
                                                    ? 'Missing'
                                                    : 'Ready'}
                                            </StatusDot>
                                        )}
                                    </div>
                                    <div className="sm:text-right">
                                        {action(row.label)}
                                    </div>
                                </li>
                            ))}
                        </ul>

                        {!open && (
                            <div className="flex flex-col gap-3 border-t border-gray-200 px-4 py-4">
                                {missing.length > 0 ? (
                                    <p
                                        role="alert"
                                        className="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
                                    >
                                        <span className="font-bold">
                                            Your ID cannot be requested yet.
                                        </span>{' '}
                                        Fix the items marked Missing above.
                                    </p>
                                ) : (
                                    <>
                                        <div className="flex flex-col gap-1.5">
                                            <label
                                                htmlFor="reason"
                                                className="text-sm font-bold text-gray-900"
                                            >
                                                Why do you need an ID?
                                            </label>
                                            <select
                                                id="reason"
                                                value={form.data.reason}
                                                onChange={(e) =>
                                                    form.setData(
                                                        'reason',
                                                        e.target
                                                            .value as IdRequestReason,
                                                    )
                                                }
                                                className={field}
                                            >
                                                <option value="" disabled>
                                                    Choose a reason
                                                </option>
                                                {ID_REQUEST_REASONS.map(
                                                    (item) => (
                                                        <option
                                                            key={item.value}
                                                            value={item.value}
                                                        >
                                                            {item.label}
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                            <InputError
                                                message={errors.reason}
                                            />
                                        </div>

                                        <div className="flex flex-col gap-1.5">
                                            <label
                                                htmlFor="employee_note"
                                                className="text-sm font-bold text-gray-900"
                                            >
                                                Anything HR should know?{' '}
                                                <span className="font-normal text-gray-500">
                                                    (optional)
                                                </span>
                                            </label>
                                            <textarea
                                                id="employee_note"
                                                rows={2}
                                                maxLength={200}
                                                value={form.data.employee_note}
                                                onChange={(e) =>
                                                    form.setData(
                                                        'employee_note',
                                                        e.target.value,
                                                    )
                                                }
                                                placeholder="For example: lost it at the field office."
                                                className={`${field} py-2`}
                                            />
                                            <InputError
                                                message={errors.employee_note}
                                            />
                                        </div>

                                        <label className="flex min-h-11 items-start gap-3 text-sm text-gray-900">
                                            <Checkbox
                                                checked={form.data.confirmed}
                                                onCheckedChange={(checked) =>
                                                    form.setData(
                                                        'confirmed',
                                                        checked === true,
                                                    )
                                                }
                                                className="mt-0.5"
                                            />
                                            <span>
                                                I checked the card and these
                                                details, and they are correct.
                                            </span>
                                        </label>
                                        <InputError
                                            message={
                                                errors.confirmed ??
                                                errors.request
                                            }
                                        />
                                        <Button
                                            type="button"
                                            onClick={send}
                                            disabled={
                                                form.processing ||
                                                !form.data.confirmed ||
                                                !form.data.reason
                                            }
                                            className="h-11 w-fit font-bold md:h-10"
                                        >
                                            {sendAgain
                                                ? 'Send request again'
                                                : 'Send request'}
                                        </Button>
                                    </>
                                )}
                            </div>
                        )}
                    </Panel>

                    <Panel title="Your ID card" icon={IdCard}>
                        {missing.length === 0 ? (
                            <iframe
                                src={preview().url}
                                title="Preview of your ID card"
                                className="block h-[35rem] w-full bg-gray-50"
                            />
                        ) : (
                            <PanelEmpty>
                                Your card appears here once nothing is missing.
                            </PanelEmpty>
                        )}
                    </Panel>
                </div>

                <Panel
                    title="Request history"
                    icon={History}
                    footer="Earlier requests, newest first."
                >
                    {history.data.length === 0 ? (
                        <PanelEmpty>No earlier requests.</PanelEmpty>
                    ) : (
                        <>
                            <IdRequestHistoryTable rows={history.data} />
                            <div className="px-4 pb-4">
                                <PageLinks links={history.links} />
                            </div>
                        </>
                    )}
                </Panel>
            </div>
        </AppLayout>
    );
}
