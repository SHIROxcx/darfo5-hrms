import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import JobText from '@/components/jobs/job-text';
import { PageBody } from '@/components/page-body';
import PageLinks from '@/components/page-links';
import { StatusDot } from '@/components/status-dot';
import AppLayout from '@/layouts/app-layout';
import { show as applicantShow } from '@/routes/admin/applicants';
import { index } from '@/routes/admin/jobs';
import { update as updateApplication } from '@/routes/admin/jobs/applications';
import { APPLICANT_TYPE_LABELS } from '@/types/applicant';
import type { ApplicantType } from '@/types/applicant';
import {
    APPLICATION_STATUS_LABELS,
    dayText,
    placeText,
    timeStampDay,
} from '@/types/job';
import type { ApplicationStatus, JobItem } from '@/types/job';
import type { PageLink } from '@/types/memo';

interface Application {
    id: number;
    applicant_id: number;
    name: string;
    email: string;
    type: ApplicantType | null;
    applied_at: string;
    status: ApplicationStatus;
}

interface Props {
    posting: JobItem & { accepting: boolean };
    applications: {
        data: Application[];
        total: number;
        links: PageLink[];
    };
}

export default function JobShow({ posting, applications }: Props) {
    const changeStatus = (application: Application, status: string) =>
        router.put(
            updateApplication({
                jobPosting: posting.id,
                application: application.id,
            }).url,
            { status },
            { preserveScroll: true },
        );

    return (
        <AppLayout
            title={posting.title}
            subtitle={`${applications.total.toLocaleString()} applicant${applications.total !== 1 ? 's' : ''}`}
        >
            <Head title={`Job: ${posting.title}`} />

            <PageBody>
                <Link
                    href={index()}
                    className="inline-flex items-center gap-1.5 self-start text-sm font-medium text-gray-600 transition hover:text-green-700"
                >
                    <ArrowLeft className="h-4 w-4" aria-hidden /> All job
                    openings
                </Link>

                <section className="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                    <div className="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-gray-700">
                        {posting.accepting ? (
                            <StatusDot tone="green">Open</StatusDot>
                        ) : (
                            <StatusDot tone="gray">Closed</StatusDot>
                        )}
                        {placeText(posting) && (
                            <span>{placeText(posting)}</span>
                        )}
                        {posting.salary_grade && (
                            <span>Salary grade {posting.salary_grade}</span>
                        )}
                        <span>
                            {posting.slots}{' '}
                            {posting.slots === 1 ? 'slot' : 'slots'}
                        </span>
                        <span>
                            {posting.closes_on
                                ? `Closes ${dayText(posting.closes_on)}`
                                : 'Open until closed'}
                        </span>
                    </div>
                    <div className="mt-6">
                        <JobText
                            description={posting.description}
                            duties={posting.duties}
                            qualifications={posting.qualifications}
                        />
                    </div>
                </section>

                <div className="overflow-x-auto rounded-lg border border-gray-200 bg-white shadow-sm">
                    <table className="w-full text-sm">
                        <thead className="bg-gray-50 text-xs tracking-wider text-gray-600 uppercase max-md:sr-only">
                            <tr>
                                <th className="px-4 py-3 text-left">
                                    Applicant
                                </th>
                                <th className="px-4 py-3 text-left">Type</th>
                                <th className="px-4 py-3 text-left">Applied</th>
                                <th className="px-4 py-3 text-left">Status</th>
                                <th className="px-4 py-3 text-left">Profile</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100">
                            {applications.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="py-12 text-center text-gray-500"
                                    >
                                        Nobody applied to this job yet.
                                    </td>
                                </tr>
                            ) : (
                                applications.data.map((application) => (
                                    <tr
                                        key={application.id}
                                        className="transition hover:bg-gray-50 max-md:flex max-md:flex-col max-md:items-start max-md:gap-1 max-md:px-4 max-md:py-3"
                                    >
                                        <td className="px-4 py-3 max-md:w-full max-md:px-0 max-md:py-0">
                                            <p className="font-medium text-gray-900">
                                                {application.name}
                                            </p>
                                            <p className="text-xs break-all text-gray-500">
                                                {application.email}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3 text-gray-700 max-md:w-full max-md:px-0 max-md:py-0">
                                            {application.type
                                                ? APPLICANT_TYPE_LABELS[
                                                      application.type
                                                  ]
                                                : '—'}
                                        </td>
                                        <td className="px-4 py-3 text-gray-700 max-md:w-full max-md:px-0 max-md:py-0">
                                            {timeStampDay(
                                                application.applied_at,
                                            )}
                                        </td>
                                        <td className="px-4 py-3 max-md:w-full max-md:px-0 max-md:py-0">
                                            <select
                                                aria-label={`Status of ${application.name}`}
                                                value={application.status}
                                                onChange={(e) =>
                                                    changeStatus(
                                                        application,
                                                        e.target.value,
                                                    )
                                                }
                                                className="rounded-lg border border-gray-300 bg-white px-2 py-1.5 text-sm focus:ring-2 focus:ring-green-500 focus:outline-none"
                                            >
                                                {(
                                                    Object.keys(
                                                        APPLICATION_STATUS_LABELS,
                                                    ) as ApplicationStatus[]
                                                ).map((status) => (
                                                    <option
                                                        key={status}
                                                        value={status}
                                                    >
                                                        {
                                                            APPLICATION_STATUS_LABELS[
                                                                status
                                                            ]
                                                        }
                                                    </option>
                                                ))}
                                            </select>
                                        </td>
                                        <td className="px-4 py-3 max-md:w-full max-md:px-0 max-md:py-0">
                                            <Link
                                                href={applicantShow(
                                                    application.applicant_id,
                                                )}
                                                className="font-medium text-green-700 hover:underline"
                                            >
                                                View application
                                            </Link>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                <PageLinks links={applications.links} />
            </PageBody>
        </AppLayout>
    );
}
