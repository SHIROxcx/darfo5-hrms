import { Form, router } from '@inertiajs/react';
import { ExternalLink, FileText, Trash2, Upload } from 'lucide-react';
import Swal from 'sweetalert2';
import { Spinner } from '@/components/ui/spinner';
import { destroy, show, store } from '@/routes/applicant/documents';
import { MAIN_DOCUMENT_LABELS } from '@/types/applicant';
import type {
    ApplicantDocumentItem,
    MainDocumentType,
} from '@/types/applicant';

export const formatBytes = (bytes: number | null) =>
    bytes === null
        ? ''
        : bytes < 1024 * 1024
          ? `${Math.max(1, Math.round(bytes / 1024))} KB`
          : `${(bytes / 1024 / 1024).toFixed(1)} MB`;

const HINTS: Record<MainDocumentType, string> = {
    resume: 'Your latest resume or CV.',
    letter_of_intent: 'A short letter saying which position you want and why.',
};

function Slot({
    type,
    current,
    onDone,
}: {
    type: MainDocumentType;
    current: ApplicantDocumentItem | undefined;
    onDone: (text: string) => void;
}) {
    const remove = async () => {
        const { isConfirmed } = await Swal.fire({
            title: `Remove your ${MAIN_DOCUMENT_LABELS[type].toLowerCase()}?`,
            text: 'The file will be deleted.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Remove',
        });

        if (isConfirmed && current) {
            router.delete(destroy.url(current.id), { preserveScroll: true });
        }
    };

    return (
        <div className="rounded-lg border border-gray-200 bg-gray-50/60 p-4">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p className="font-semibold text-gray-900">
                        {MAIN_DOCUMENT_LABELS[type]}
                    </p>
                    <p className="text-xs text-gray-500">{HINTS[type]}</p>
                </div>
                {current && (
                    <div className="flex items-center gap-4 text-sm">
                        <a
                            href={show.url(current.id)}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="inline-flex items-center gap-1 font-medium text-green-700 hover:underline"
                        >
                            <ExternalLink className="size-3.5" aria-hidden />
                            {current.original_name ?? 'Open file'}{' '}
                            <span className="font-normal text-gray-400">
                                {formatBytes(current.size)}
                            </span>
                        </a>
                        <button
                            type="button"
                            onClick={remove}
                            className="inline-flex cursor-pointer items-center gap-1 text-red-600 hover:underline"
                        >
                            <Trash2 className="size-3.5" aria-hidden />
                            Remove
                        </button>
                    </div>
                )}
            </div>

            <Form
                {...store.form()}
                resetOnSuccess
                options={{ preserveScroll: true }}
                onSuccess={() =>
                    onDone(`${MAIN_DOCUMENT_LABELS[type]} uploaded.`)
                }
                className="mt-3 flex flex-wrap items-center gap-3"
            >
                {({ errors, processing }) => (
                    <>
                        <input type="hidden" name="type" value={type} />
                        <input
                            name="file"
                            type="file"
                            required
                            aria-label={`${MAIN_DOCUMENT_LABELS[type]} file`}
                            accept=".pdf,.jpg,.jpeg,.png"
                            className="min-w-0 flex-1 text-sm text-gray-600 file:mr-3 file:cursor-pointer file:rounded-lg file:border file:border-gray-300 file:bg-white file:px-3 file:py-2 file:text-sm"
                        />
                        <button
                            type="submit"
                            disabled={processing}
                            className="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-green-700 disabled:opacity-60"
                        >
                            {processing ? (
                                <Spinner />
                            ) : (
                                <Upload className="size-4" aria-hidden />
                            )}
                            {current ? 'Replace' : 'Upload'}
                        </button>
                        {(errors.file || errors.type) && (
                            <p
                                role="alert"
                                className="w-full text-xs text-red-500"
                            >
                                {errors.file ?? errors.type}
                            </p>
                        )}
                    </>
                )}
            </Form>
        </div>
    );
}

/** The two files HR reads first, next to the PDS: a resume and a letter of intent. One copy of each. */
export default function MainDocuments({
    documents,
    onDone,
}: {
    documents: ApplicantDocumentItem[];
    onDone: (text: string) => void;
}) {
    return (
        <section className="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
            <h2 className="mb-1 flex items-center gap-2 text-sm font-bold tracking-wide text-gray-800 uppercase">
                <FileText className="size-4 text-green-700" aria-hidden />
                Documents for HR
            </h2>
            <p className="mb-4 text-sm text-gray-600">
                Upload one copy of each (PDF, JPG or PNG, up to 5 MB). A new
                file replaces the old one. HR opens them beside your Personal
                Data Sheet.
            </p>
            <div className="space-y-3">
                {(Object.keys(MAIN_DOCUMENT_LABELS) as MainDocumentType[]).map(
                    (type) => (
                        <Slot
                            key={type}
                            type={type}
                            current={documents.find((d) => d.type === type)}
                            onDone={onDone}
                        />
                    ),
                )}
            </div>
        </section>
    );
}
