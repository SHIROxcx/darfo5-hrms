import { router } from '@inertiajs/react';
import { Check, ExternalLink, Trash2, Upload } from 'lucide-react';
import { useState } from 'react';
import Swal from 'sweetalert2';
import { formatBytes } from '@/components/applicant/main-documents';
import { Separator } from '@/components/ui/separator';
import { Spinner } from '@/components/ui/spinner';
import { destroy, show, store } from '@/routes/new-hire-files';
import { timeStampDay } from '@/types/job';

export interface NewHireItem {
    key: string;
    label: string;
    group: 'Medical' | 'Documents';
    required: boolean;
    note: string | null;
    file: {
        id: number;
        original_name: string | null;
        size: number | null;
        sent_at: string;
    } | null;
}

/** What the profile page gets for a person hired from the applicants into a nonpermanent post (UserProfileController). */
export interface NewHire {
    position: string | null;
    hired_on: string | null;
    items: NewHireItem[];
    required_total: number;
    required_done: number;
}

const linkBtn =
    'inline-flex cursor-pointer items-center gap-1 rounded-md border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 transition hover:bg-gray-50';

/** The checklist of scanned requirements. The owner uploads and removes; HR only opens the files. */
export default function RequirementsSection({
    newHire,
    isOwn,
}: {
    newHire: NewHire;
    isOwn: boolean;
}) {
    const [sending, setSending] = useState<string | null>(null);

    const send = (item: NewHireItem, file: File | undefined) => {
        if (!file) return;
        setSending(item.key);
        router.post(
            store(item.key).url,
            { file },
            {
                forceFormData: true,
                preserveScroll: true,
                onError: (errors) =>
                    Swal.fire({
                        icon: 'error',
                        text: errors.file ?? 'The file could not be uploaded.',
                    }),
                onFinish: () => setSending(null),
            },
        );
    };

    const remove = async (item: NewHireItem) => {
        if (!item.file) return;
        const answer = await Swal.fire({
            title: 'Remove this file?',
            text: item.label,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Remove',
        });
        if (answer.isConfirmed) {
            router.delete(destroy(item.file.id).url, { preserveScroll: true });
        }
    };

    return (
        <div className="space-y-6">
            <div>
                <h2 className="text-base font-semibold text-green-800">
                    Requirements for new hires
                </h2>
                <p className="mt-1 text-sm text-gray-600">
                    {isOwn
                        ? 'Scan each requirement and upload it here (PDF, JPG or PNG, up to 5 MB each).'
                        : 'The scans this employee has uploaded.'}{' '}
                    <strong>
                        {newHire.required_done} of {newHire.required_total}
                    </strong>{' '}
                    required files sent.
                </p>
            </div>

            {(['Medical', 'Documents'] as const).map((group) => (
                <section key={group}>
                    <h3 className="text-sm font-semibold tracking-wide text-gray-500 uppercase">
                        {group === 'Medical' ? 'Medical' : 'Documentary'}
                    </h3>
                    <Separator className="my-2" />
                    <ul className="divide-y divide-gray-100">
                        {newHire.items
                            .filter((item) => item.group === group)
                            .map((item) => (
                                <li
                                    key={item.key}
                                    className="flex flex-wrap items-center justify-between gap-3 py-3"
                                >
                                    <div className="min-w-0">
                                        <p className="text-sm font-medium text-gray-900">
                                            {item.label}{' '}
                                            <span className="text-xs font-normal text-gray-500">
                                                {item.required
                                                    ? ''
                                                    : '(optional)'}
                                            </span>
                                        </p>
                                        {item.note && (
                                            <p className="text-xs text-gray-500">
                                                {item.note}
                                            </p>
                                        )}
                                        {item.file && (
                                            <p className="mt-1 inline-flex items-center gap-1 text-xs text-green-700">
                                                <Check
                                                    className="size-3.5"
                                                    aria-hidden
                                                />
                                                Sent{' '}
                                                {timeStampDay(
                                                    item.file.sent_at,
                                                )}
                                                {item.file.original_name &&
                                                    ` · ${item.file.original_name}`}
                                                {item.file.size
                                                    ? ` · ${formatBytes(item.file.size)}`
                                                    : ''}
                                            </p>
                                        )}
                                    </div>

                                    <div className="flex shrink-0 items-center gap-2">
                                        {item.file ? (
                                            <a
                                                href={show(item.file.id).url}
                                                target="_blank"
                                                rel="noreferrer"
                                                className={linkBtn}
                                            >
                                                <ExternalLink
                                                    className="size-3.5"
                                                    aria-hidden
                                                />
                                                View
                                            </a>
                                        ) : (
                                            !isOwn && (
                                                <span className="text-xs text-gray-400">
                                                    Not sent yet
                                                </span>
                                            )
                                        )}
                                        {isOwn && (
                                            <label className={linkBtn}>
                                                {sending === item.key ? (
                                                    <Spinner />
                                                ) : (
                                                    <Upload
                                                        className="size-3.5"
                                                        aria-hidden
                                                    />
                                                )}
                                                {item.file
                                                    ? 'Replace'
                                                    : 'Upload'}
                                                <input
                                                    type="file"
                                                    accept=".pdf,.jpg,.jpeg,.png"
                                                    className="sr-only"
                                                    disabled={sending !== null}
                                                    onChange={(e) => {
                                                        send(
                                                            item,
                                                            e.target.files?.[0],
                                                        );
                                                        e.target.value = '';
                                                    }}
                                                />
                                            </label>
                                        )}
                                        {isOwn && item.file && (
                                            <button
                                                type="button"
                                                onClick={() => remove(item)}
                                                className={`${linkBtn} text-red-600`}
                                                aria-label={`Remove ${item.label}`}
                                            >
                                                <Trash2
                                                    className="size-3.5"
                                                    aria-hidden
                                                />
                                            </button>
                                        )}
                                    </div>
                                </li>
                            ))}
                    </ul>
                </section>
            ))}
        </div>
    );
}
