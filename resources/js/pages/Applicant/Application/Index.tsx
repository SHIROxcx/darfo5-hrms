import { Form, Head, router } from '@inertiajs/react';
import { ExternalLink, Trash2, Upload } from 'lucide-react';
import { useState } from 'react';
import Swal from 'sweetalert2';
import { Field, inputCls } from '@/components/applicant/form-field';
import MainDocuments, {
    formatBytes,
} from '@/components/applicant/main-documents';
import {
    ChoiceLists,
    PastEmployeeDetails,
    PastPositionsList,
} from '@/components/applicant/past-employee-fields';
import { PageBody } from '@/components/page-body';
import { Spinner } from '@/components/ui/spinner';
import AppLayout from '@/layouts/app-layout';
import { update } from '@/routes/applicant/application';
import { destroy, show, store } from '@/routes/applicant/documents';
import { APPLICANT_TYPE_LABELS, DOCUMENT_TYPE_LABELS } from '@/types/applicant';
import type {
    ApplicantChoices,
    ApplicantDocumentItem,
    ApplicantType,
    ApplicationDetails,
    ListedDocumentType,
} from '@/types/applicant';

interface Props extends ApplicantChoices {
    application: ApplicationDetails;
    documents: ApplicantDocumentItem[];
    limits: { documents: number; desired: number };
}

type Tab = 'details' | 'positions' | 'documents';

const primaryBtn =
    'inline-flex cursor-pointer items-center justify-center gap-2 rounded-lg bg-green-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-green-700 disabled:cursor-not-allowed disabled:opacity-60';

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

const formatDate = (day: string | null) =>
    day
        ? new Date(`${day}T00:00:00`).toLocaleDateString('en-GB', {
              day: 'numeric',
              month: 'short',
              year: 'numeric',
          })
        : null;

function DocumentsPanel({
    documents: all,
    limit,
}: {
    documents: ApplicantDocumentItem[];
    limit: number;
}) {
    // The resume and letter of intent have their own box; the list below is the trainings and certificates.
    const documents = all.filter((d) => d.type in DOCUMENT_TYPE_LABELS);
    const full = documents.length >= limit;

    const remove = async (item: ApplicantDocumentItem) => {
        const { isConfirmed } = await Swal.fire({
            title: 'Remove this item?',
            text: `"${item.title}" and its file will be deleted.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Remove',
        });

        if (isConfirmed) {
            router.delete(destroy.url(item.id), { preserveScroll: true });
        }
    };

    return (
        <div className="space-y-6">
            <MainDocuments documents={all} onDone={toast} />

            <p className="text-sm text-gray-600">
                Add your trainings, seminars and certificates, with a copy of
                the certificate if you have one (PDF, JPG or PNG, up to 5 MB).
                HR can see these when you apply. You can keep up to {limit}{' '}
                items.
            </p>

            <Form
                {...store.form()}
                resetOnSuccess
                options={{ preserveScroll: true }}
                onSuccess={() => toast('Item added.')}
                className="rounded-lg border border-gray-200 bg-white p-5 shadow-sm"
            >
                {({ errors, processing }) => (
                    <>
                        <h2 className="mb-4 text-sm font-bold tracking-wide text-gray-800 uppercase">
                            Add a training or certificate
                        </h2>
                        <div className="grid grid-cols-1 gap-x-6 gap-y-4 md:grid-cols-2">
                            <Field
                                id="doc-title"
                                label="Title"
                                required
                                error={errors.title}
                            >
                                <input
                                    id="doc-title"
                                    name="title"
                                    maxLength={255}
                                    required
                                    className={inputCls(errors.title)}
                                />
                            </Field>
                            <Field
                                id="doc-type"
                                label="Kind"
                                required
                                error={errors.type}
                            >
                                <select
                                    id="doc-type"
                                    name="type"
                                    defaultValue="training"
                                    className={inputCls(errors.type)}
                                >
                                    {Object.entries(DOCUMENT_TYPE_LABELS).map(
                                        ([value, label]) => (
                                            <option key={value} value={value}>
                                                {label}
                                            </option>
                                        ),
                                    )}
                                </select>
                            </Field>
                            <Field
                                id="doc-issuer"
                                label="Conducted or issued by"
                                error={errors.issuer}
                            >
                                <input
                                    id="doc-issuer"
                                    name="issuer"
                                    maxLength={255}
                                    className={inputCls(errors.issuer)}
                                />
                            </Field>
                            <Field
                                id="doc-date"
                                label="Date"
                                error={errors.issued_on}
                            >
                                <input
                                    id="doc-date"
                                    name="issued_on"
                                    type="date"
                                    className={inputCls(errors.issued_on)}
                                />
                            </Field>
                            <Field
                                id="doc-hours"
                                label="Number of hours (optional)"
                                error={errors.hours}
                            >
                                <input
                                    id="doc-hours"
                                    name="hours"
                                    type="number"
                                    min={1}
                                    max={9999}
                                    className={inputCls(errors.hours)}
                                />
                            </Field>
                            <Field
                                id="doc-file"
                                label="File (optional)"
                                error={errors.file}
                                hint="PDF, JPG or PNG, up to 5 MB."
                            >
                                <input
                                    id="doc-file"
                                    name="file"
                                    type="file"
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    className="w-full text-sm text-gray-600 file:mr-3 file:cursor-pointer file:rounded-lg file:border file:border-gray-300 file:bg-white file:px-3 file:py-2 file:text-sm"
                                />
                            </Field>
                        </div>
                        <div className="mt-5">
                            <button
                                type="submit"
                                disabled={processing || full}
                                className={primaryBtn}
                            >
                                {processing ? (
                                    <Spinner />
                                ) : (
                                    <Upload className="size-4" aria-hidden />
                                )}
                                Add
                            </button>
                            {full && (
                                <p className="mt-2 text-xs text-gray-500">
                                    You have reached {limit} items. Remove one
                                    to add another.
                                </p>
                            )}
                        </div>
                    </>
                )}
            </Form>

            <div className="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                {documents.length === 0 ? (
                    <p className="py-10 text-center text-sm text-gray-400">
                        Nothing added yet.
                    </p>
                ) : (
                    <ul className="divide-y divide-gray-100">
                        {documents.map((item) => (
                            <li
                                key={item.id}
                                className="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
                            >
                                <div className="min-w-0">
                                    <p className="font-medium text-gray-900">
                                        {item.title}
                                    </p>
                                    <p className="text-xs text-gray-500">
                                        {[
                                            DOCUMENT_TYPE_LABELS[
                                                item.type as ListedDocumentType
                                            ],
                                            item.issuer,
                                            formatDate(item.issued_on),
                                            item.hours
                                                ? `${item.hours} hours`
                                                : null,
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </p>
                                </div>
                                <div className="flex items-center gap-4 text-sm">
                                    {item.has_file && (
                                        <a
                                            href={show.url(item.id)}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            className="inline-flex items-center gap-1 font-medium text-green-700 hover:underline"
                                        >
                                            <ExternalLink
                                                className="size-3.5"
                                                aria-hidden
                                            />
                                            {item.original_name ?? 'Open file'}{' '}
                                            <span className="font-normal text-gray-400">
                                                {formatBytes(item.size)}
                                            </span>
                                        </a>
                                    )}
                                    <button
                                        type="button"
                                        onClick={() => remove(item)}
                                        className="inline-flex cursor-pointer items-center gap-1 text-red-600 hover:underline"
                                    >
                                        <Trash2
                                            className="size-3.5"
                                            aria-hidden
                                        />
                                        Remove
                                    </button>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </div>
    );
}

export default function ApplicationIndex({
    application,
    documents,
    limits,
    divisions,
    positions,
}: Props) {
    // Documents come first: the answers below were given at sign-up and are only a copy to correct. Someone who never
    // picked a type (an older account) starts on the answers instead, because they have to choose one.
    const [tab, setTab] = useState<Tab>(
        application.applicant_type ? 'documents' : 'details',
    );
    const [type, setType] = useState<ApplicantType | ''>(
        application.applicant_type ?? '',
    );
    const choices = { divisions, positions };
    const isPast = type === 'past_employee';

    const tabs: { id: Tab; label: string }[] = [
        { id: 'documents', label: 'Documents' },
        { id: 'details', label: 'My answers' },
        ...(isPast
            ? [{ id: 'positions' as const, label: 'Positions held at DA' }]
            : []),
    ];

    return (
        <AppLayout
            title="My Application"
            subtitle="What HR sees when you apply for a position"
        >
            <Head title="My Application" />

            <PageBody narrow>
                {/* A new applicant has nothing to correct, only the type to change, so no tabs. */}
                {!isPast && (
                    <p className="mb-5 text-sm text-gray-600">
                        {tab === 'documents' ? (
                            <>
                                You signed up as a new applicant.{' '}
                                <button
                                    type="button"
                                    onClick={() => setTab('details')}
                                    className="cursor-pointer font-medium text-green-700 hover:underline"
                                >
                                    Change
                                </button>
                            </>
                        ) : (
                            application.applicant_type && (
                                <button
                                    type="button"
                                    onClick={() => setTab('documents')}
                                    className="cursor-pointer font-medium text-green-700 hover:underline"
                                >
                                    Back to documents
                                </button>
                            )
                        )}
                    </p>
                )}

                <div
                    role="tablist"
                    aria-label="My Application"
                    className={`mb-5 flex flex-wrap gap-1 border-b border-gray-200 ${
                        isPast ? '' : 'hidden'
                    }`}
                >
                    {tabs.map((t) => (
                        <button
                            key={t.id}
                            type="button"
                            role="tab"
                            aria-selected={tab === t.id}
                            onClick={() => setTab(t.id)}
                            className={`-mb-px cursor-pointer border-b-2 px-4 py-2 text-sm font-medium transition ${
                                tab === t.id
                                    ? 'border-green-600 text-green-700'
                                    : 'border-transparent text-gray-500 hover:text-gray-800'
                            }`}
                        >
                            {t.label}
                        </button>
                    ))}
                </div>

                <Form
                    {...update.form()}
                    options={{ preserveScroll: true }}
                    onSuccess={() => toast('Your application was saved.')}
                    onError={(errors) =>
                        setTab(
                            Object.keys(errors).every((k) =>
                                k.startsWith('past_positions'),
                            )
                                ? 'positions'
                                : 'details',
                        )
                    }
                    className={`rounded-lg border border-gray-200 bg-white p-5 shadow-sm ${
                        tab === 'documents' ? 'hidden' : ''
                    }`}
                >
                    {({ errors, processing }) => (
                        <>
                            <ChoiceLists choices={choices} />

                            <div className={tab === 'details' ? '' : 'hidden'}>
                                <fieldset className="mb-6">
                                    <legend className="mb-2 text-sm font-medium text-gray-700">
                                        I am a{' '}
                                        <span className="text-red-500">*</span>
                                    </legend>
                                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        {(
                                            Object.keys(
                                                APPLICANT_TYPE_LABELS,
                                            ) as ApplicantType[]
                                        ).map((value) => (
                                            <label
                                                key={value}
                                                className="flex cursor-pointer items-center gap-3 rounded-lg border border-gray-300 p-3 text-sm has-checked:border-green-500 has-checked:bg-green-50"
                                            >
                                                <input
                                                    type="radio"
                                                    name="applicant_type"
                                                    value={value}
                                                    checked={type === value}
                                                    onChange={() =>
                                                        setType(value)
                                                    }
                                                    required
                                                    className="accent-green-600"
                                                />
                                                <span className="font-medium text-gray-800">
                                                    {
                                                        APPLICANT_TYPE_LABELS[
                                                            value
                                                        ]
                                                    }
                                                </span>
                                            </label>
                                        ))}
                                    </div>
                                    {errors.applicant_type && (
                                        <p
                                            role="alert"
                                            className="mt-1 text-xs text-red-500"
                                        >
                                            {errors.applicant_type}
                                        </p>
                                    )}
                                </fieldset>

                                {isPast ? (
                                    <PastEmployeeDetails
                                        initial={application}
                                        choices={choices}
                                        errors={errors}
                                    />
                                ) : (
                                    <p className="rounded-lg bg-gray-50 p-4 text-sm text-gray-600">
                                        There are no more questions for a new
                                        applicant. Add your trainings and
                                        certificates, and fill in your Personal
                                        Data Sheet, so HR has your details when
                                        job openings are posted.
                                    </p>
                                )}
                            </div>

                            {isPast && (
                                <div
                                    className={
                                        tab === 'positions' ? '' : 'hidden'
                                    }
                                >
                                    <PastPositionsList
                                        initial={application.past_positions}
                                        choices={choices}
                                        errors={errors}
                                    />
                                </div>
                            )}

                            <div className="mt-6 border-t border-gray-100 pt-5">
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className={primaryBtn}
                                >
                                    {processing && <Spinner />}
                                    Save
                                </button>
                            </div>
                        </>
                    )}
                </Form>

                {tab === 'documents' && (
                    <DocumentsPanel
                        documents={documents}
                        limit={limits.documents}
                    />
                )}
            </PageBody>
        </AppLayout>
    );
}
