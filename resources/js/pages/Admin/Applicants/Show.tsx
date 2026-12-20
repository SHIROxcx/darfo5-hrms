import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Eye, MessagesSquare, UserCheck } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import FilePreviewDialog from '@/components/applicant/file-preview-dialog';
import { PageBody, pageAction } from '@/components/page-body';
import { StatusDot } from '@/components/status-dot';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import {
    index,
    pds as pdsPreview,
    summary as summaryPreview,
} from '@/routes/admin/applicants';
import { show as documentShow } from '@/routes/admin/applicants/documents';
import { show as chatWith } from '@/routes/admin/chat';
import { show as pdsShow } from '@/routes/admin/employees';
import { show as jobShow } from '@/routes/admin/jobs';
import {
    APPLICANT_TYPE_LABELS,
    DOCUMENT_TYPE_LABELS,
    MAIN_DOCUMENT_LABELS,
    STAY_LABELS,
} from '@/types/applicant';
import type {
    ApplicantDocumentItem,
    ApplicationDetails,
    ListedDocumentType,
    MainDocumentType,
} from '@/types/applicant';
import { APPLICATION_STATUS_LABELS, timeStampDay } from '@/types/job';
import type { ApplicationStatus } from '@/types/job';
import HireApplicantModal from './HireApplicantModal';
import type { AppliedJob } from './HireApplicantModal';

interface Props {
    applicant: {
        id: number;
        name: string;
        email: string;
        mobile: string | null;
        verified: boolean;
        registered_at: string;
    };
    application: ApplicationDetails;
    documents: ApplicantDocumentItem[];
    job_applications: {
        id: number;
        job_id: number;
        title: string;
        status: ApplicationStatus;
        applied_at: string;
    }[];
    /** True once HR hired them: they are an employee now, and Hire is not offered again. */
    hired: boolean;
    jobs: AppliedJob[];
    positions: { title: string; salary_grade: number | null }[];
    divisions: string[];
}

const formatDate = (day: string) =>
    new Date(day.length === 10 ? `${day}T00:00:00` : day).toLocaleDateString(
        'en-GB',
        { day: 'numeric', month: 'short', year: 'numeric' },
    );

const formatMonth = (month: string) =>
    new Date(`${month}-01T00:00:00`).toLocaleDateString('en-GB', {
        month: 'long',
        year: 'numeric',
    });

const formatPeso = (amount: string) =>
    Number(amount).toLocaleString('en-PH', {
        style: 'currency',
        currency: 'PHP',
    });

function Card({ title, children }: { title: string; children: ReactNode }) {
    return (
        <section className="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
            <h2 className="mb-4 text-sm font-bold tracking-wide text-gray-800 uppercase">
                {title}
            </h2>
            {children}
        </section>
    );
}

function Row({ label, value }: { label: string; value: ReactNode }) {
    return (
        <div className="grid grid-cols-1 gap-1 py-2 sm:grid-cols-3 sm:gap-4">
            <dt className="text-sm text-gray-500">{label}</dt>
            <dd className="text-sm text-gray-900 sm:col-span-2">
                {value || '—'}
            </dd>
        </div>
    );
}

export default function ApplicantShow({
    applicant,
    application,
    documents,
    job_applications,
    hired,
    jobs,
    positions,
    divisions,
}: Props) {
    const [hiring, setHiring] = useState(false);
    const [preview, setPreview] = useState<{
        title: string;
        url: string;
    } | null>(null);
    // The resume and letter of intent have their own rows; this list is the trainings and certificates.
    const listed = documents.filter((d) => d.type in DOCUMENT_TYPE_LABELS);
    const isPast = application.applicant_type === 'past_employee';
    const years = application.years_in_da;

    return (
        <AppLayout
            title={applicant.name}
            subtitle={hired ? 'Hired · now an employee' : 'Applicant'}
            actions={
                <>
                    <Button variant="outline" className={pageAction} asChild>
                        <Link href={chatWith(applicant.id).url}>
                            <MessagesSquare className="size-4" aria-hidden />
                            Message
                        </Link>
                    </Button>
                    {!hired && (
                        <Button
                            className={pageAction}
                            disabled={!applicant.verified}
                            title={
                                applicant.verified
                                    ? undefined
                                    : 'This person has not confirmed their email yet.'
                            }
                            onClick={() => setHiring(true)}
                        >
                            <UserCheck className="size-4" aria-hidden />
                            Hire
                        </Button>
                    )}
                </>
            }
        >
            <Head title={`Applicant: ${applicant.name}`} />

            {hiring && (
                <HireApplicantModal
                    applicantId={applicant.id}
                    applicantName={applicant.name}
                    application={application}
                    jobs={jobs}
                    positions={positions}
                    divisions={divisions}
                    onClose={() => setHiring(false)}
                />
            )}

            {preview && (
                <FilePreviewDialog
                    title={preview.title}
                    url={preview.url}
                    onClose={() => setPreview(null)}
                />
            )}

            <PageBody narrow>
                {hired && (
                    <p className="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">
                        This person was hired and now has an employee account.
                        Their application stays here for reference. Their
                        employee record is under Employees.
                    </p>
                )}

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <Link
                        href={index()}
                        className="inline-flex items-center gap-1 text-sm text-gray-600 hover:text-gray-900"
                    >
                        <ArrowLeft className="size-4" aria-hidden />
                        All applicants
                    </Link>
                    <Link
                        href={pdsShow(applicant.id)}
                        className="text-sm font-medium text-green-700 hover:underline"
                    >
                        Open Personal Data Sheet
                    </Link>
                </div>

                <Card title="Applicant">
                    <dl className="divide-y divide-gray-100">
                        <Row
                            label="Type"
                            value={
                                application.applicant_type
                                    ? APPLICANT_TYPE_LABELS[
                                          application.applicant_type
                                      ]
                                    : 'Not set'
                            }
                        />
                        <Row label="Email" value={applicant.email} />
                        <Row label="Mobile No." value={applicant.mobile} />
                        <Row
                            label="Email confirmed"
                            value={applicant.verified ? 'Yes' : 'Not yet'}
                        />
                        <Row
                            label="Registered"
                            value={formatDate(applicant.registered_at)}
                        />
                    </dl>
                </Card>

                {isPast ? (
                    <>
                        <Card title="Time at DA">
                            <dl className="divide-y divide-gray-100">
                                <Row
                                    label="Employment status"
                                    value={application.employment_status}
                                />
                                <Row
                                    label="Present position"
                                    value={application.present_position}
                                />
                                <Row
                                    label="Present division / unit"
                                    value={[
                                        application.present_division,
                                        application.present_unit,
                                    ]
                                        .filter(Boolean)
                                        .join(' — ')}
                                />
                                <Row
                                    label="Monthly salary / rate"
                                    value={
                                        application.monthly_rate
                                            ? formatPeso(
                                                  application.monthly_rate,
                                              )
                                            : null
                                    }
                                />
                                <Row
                                    label="First hired at DA"
                                    value={
                                        application.first_hired_on
                                            ? `${formatMonth(application.first_hired_on)}${
                                                  years !== null
                                                      ? ` (about ${years} year${years === 1 ? '' : 's'})`
                                                      : ''
                                              }`
                                            : null
                                    }
                                />
                                <Row
                                    label="Wants to stay?"
                                    value={
                                        application.stay_preference
                                            ? STAY_LABELS[
                                                  application.stay_preference
                                              ]
                                            : null
                                    }
                                />
                                <Row
                                    label="Positions wanted"
                                    value={
                                        application.desired_positions.length >
                                        0 ? (
                                            <ol className="list-inside list-decimal">
                                                {application.desired_positions.map(
                                                    (p) => (
                                                        <li key={p}>{p}</li>
                                                    ),
                                                )}
                                            </ol>
                                        ) : null
                                    }
                                />
                            </dl>
                        </Card>

                        <Card title="Positions held at DA">
                            {application.past_positions.length === 0 ? (
                                <p className="text-sm text-gray-400">
                                    None listed.
                                </p>
                            ) : (
                                <div className="overflow-x-auto">
                                    <table className="w-full text-sm">
                                        <thead className="text-xs tracking-wider text-gray-500 uppercase">
                                            <tr>
                                                <th className="py-2 pr-4 text-left">
                                                    Position
                                                </th>
                                                <th className="py-2 pr-4 text-left">
                                                    Division
                                                </th>
                                                <th className="py-2 pr-4 text-left">
                                                    Unit
                                                </th>
                                                <th className="py-2 text-left">
                                                    Years
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-gray-100">
                                            {application.past_positions.map(
                                                (p, i) => (
                                                    <tr key={i}>
                                                        <td className="py-2 pr-4">
                                                            {p.position}
                                                        </td>
                                                        <td className="py-2 pr-4">
                                                            {p.division ?? '—'}
                                                        </td>
                                                        <td className="py-2 pr-4">
                                                            {p.unit ?? '—'}
                                                        </td>
                                                        <td className="py-2">
                                                            {p.year_from ?? '?'}
                                                            {' – '}
                                                            {p.year_to ??
                                                                'present'}
                                                        </td>
                                                    </tr>
                                                ),
                                            )}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </Card>
                    </>
                ) : (
                    <p className="rounded-lg bg-gray-50 p-4 text-sm text-gray-600">
                        New applicant: no past DA employment to show.
                    </p>
                )}

                <Card title="Documents for HR">
                    <ul className="divide-y divide-gray-100">
                        <li className="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div>
                                <p className="font-medium text-gray-900">
                                    Personal Data Sheet
                                </p>
                                <p className="text-xs text-gray-500">
                                    Built from what the applicant filled in
                                </p>
                            </div>
                            <Button
                                size="sm"
                                variant="outline"
                                onClick={() =>
                                    setPreview({
                                        title: `Personal Data Sheet: ${applicant.name}`,
                                        url: pdsPreview(applicant.id).url,
                                    })
                                }
                            >
                                <Eye className="size-4" aria-hidden />
                                Preview
                            </Button>
                        </li>
                        <li className="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div>
                                <p className="font-medium text-gray-900">
                                    Profile summary
                                </p>
                                <p className="text-xs text-gray-500">
                                    One page: personal details, education, work,
                                    trainings and references
                                </p>
                            </div>
                            <Button
                                size="sm"
                                variant="outline"
                                onClick={() =>
                                    setPreview({
                                        title: `Profile summary: ${applicant.name}`,
                                        url: summaryPreview(applicant.id).url,
                                    })
                                }
                            >
                                <Eye className="size-4" aria-hidden />
                                Preview
                            </Button>
                        </li>
                        {(
                            Object.keys(
                                MAIN_DOCUMENT_LABELS,
                            ) as MainDocumentType[]
                        ).map((type) => {
                            const item = documents.find((d) => d.type === type);

                            return (
                                <li
                                    key={type}
                                    className="flex flex-wrap items-center justify-between gap-3 py-3"
                                >
                                    <div>
                                        <p className="font-medium text-gray-900">
                                            {MAIN_DOCUMENT_LABELS[type]}
                                        </p>
                                        <p className="text-xs text-gray-500">
                                            {item
                                                ? item.original_name
                                                : 'Not uploaded yet'}
                                        </p>
                                    </div>
                                    {item?.has_file && (
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={() =>
                                                setPreview({
                                                    title: `${MAIN_DOCUMENT_LABELS[type]}: ${applicant.name}`,
                                                    url: documentShow({
                                                        applicant: applicant.id,
                                                        document: item.id,
                                                    }).url,
                                                })
                                            }
                                        >
                                            <Eye
                                                className="size-4"
                                                aria-hidden
                                            />
                                            Preview
                                        </Button>
                                    )}
                                </li>
                            );
                        })}
                    </ul>
                </Card>

                <Card title="Job applications">
                    {job_applications.length === 0 ? (
                        <p className="text-sm text-gray-400">
                            Has not applied to a job yet.
                        </p>
                    ) : (
                        <ul className="divide-y divide-gray-100">
                            {job_applications.map((item) => (
                                <li
                                    key={item.id}
                                    className="flex flex-wrap items-center justify-between gap-3 py-3"
                                >
                                    <div>
                                        <Link
                                            href={jobShow(item.job_id)}
                                            className="font-medium text-green-800 hover:underline"
                                        >
                                            {item.title}
                                        </Link>
                                        <p className="text-xs text-gray-500">
                                            Applied{' '}
                                            {timeStampDay(item.applied_at)}
                                        </p>
                                    </div>
                                    <StatusDot
                                        tone={
                                            item.status === 'shortlisted'
                                                ? 'green'
                                                : item.status === 'not_selected'
                                                  ? 'gray'
                                                  : 'amber'
                                        }
                                    >
                                        {APPLICATION_STATUS_LABELS[item.status]}
                                    </StatusDot>
                                </li>
                            ))}
                        </ul>
                    )}
                </Card>

                <Card title="Trainings & certificates">
                    {listed.length === 0 ? (
                        <p className="text-sm text-gray-400">Nothing added.</p>
                    ) : (
                        <ul className="divide-y divide-gray-100">
                            {listed.map((item) => (
                                <li
                                    key={item.id}
                                    className="flex flex-wrap items-center justify-between gap-3 py-3"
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
                                                item.issued_on
                                                    ? formatDate(item.issued_on)
                                                    : null,
                                                item.hours
                                                    ? `${item.hours} hours`
                                                    : null,
                                            ]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </p>
                                    </div>
                                    {item.has_file && (
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setPreview({
                                                    title: item.title,
                                                    url: documentShow({
                                                        applicant: applicant.id,
                                                        document: item.id,
                                                    }).url,
                                                })
                                            }
                                            className="inline-flex cursor-pointer items-center gap-1 text-sm font-medium text-green-700 hover:underline"
                                        >
                                            <Eye
                                                className="size-3.5"
                                                aria-hidden
                                            />
                                            {item.original_name ?? 'Preview'}
                                        </button>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                </Card>
            </PageBody>
        </AppLayout>
    );
}
