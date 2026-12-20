import { Head, Link, router } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import Swal from 'sweetalert2';
import { PageBody, pageAction } from '@/components/page-body';
import RecruitmentTabs from '@/components/recruitment/recruitment-tabs';
import { StatusDot } from '@/components/status-dot';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { destroy, show, update } from '@/routes/admin/jobs';
import { dayText, placeText } from '@/types/job';
import type { JobItem } from '@/types/job';
import JobFormModal from './JobFormModal';

interface Posting extends JobItem {
    applications_count: number;
    accepting: boolean;
}

interface Props {
    postings: Posting[];
    positions: { title: string; salary_grade: number | null }[];
    divisions: string[];
}

export default function JobsIndex({ postings, positions, divisions }: Props) {
    // undefined = window closed, null = posting a new job, a job = editing it.
    const [editing, setEditing] = useState<JobItem | null | undefined>(
        undefined,
    );

    const setStatus = (job: Posting, status: 'open' | 'closed') =>
        router.put(
            update(job.id).url,
            {
                title: job.title,
                division: job.division ?? '',
                unit: job.unit ?? '',
                salary_grade: job.salary_grade ?? '',
                slots: job.slots,
                closes_on: job.closes_on?.slice(0, 10) ?? '',
                description: job.description ?? '',
                duties: job.duties ?? '',
                qualifications: job.qualifications ?? '',
                status,
            },
            { preserveScroll: true },
        );

    const remove = async (job: Posting) => {
        const answer = await Swal.fire({
            title: 'Delete this job?',
            text: job.title,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Delete',
        });
        if (!answer.isConfirmed) return;
        router.delete(destroy(job.id).url, {
            preserveScroll: true,
            onError: (errors) =>
                Swal.fire({ icon: 'error', text: errors.delete }),
        });
    };

    return (
        <AppLayout
            title="Recruitment"
            subtitle={`Job postings: ${postings.length} posted`}
            actions={
                <Button className={pageAction} onClick={() => setEditing(null)}>
                    <Plus /> Post a job
                </Button>
            }
        >
            <Head title="Recruitment: job postings" />

            {editing !== undefined && (
                <JobFormModal
                    posting={editing}
                    positions={positions}
                    divisions={divisions}
                    onClose={() => setEditing(undefined)}
                />
            )}

            <PageBody>
                <RecruitmentTabs current="jobs" />

                <div className="overflow-x-auto rounded-lg border border-gray-200 bg-white shadow-sm">
                    <table className="w-full text-sm">
                        <thead className="bg-gray-50 text-xs tracking-wider text-gray-600 uppercase max-md:sr-only">
                            <tr>
                                <th className="px-4 py-3 text-left">
                                    Position
                                </th>
                                <th className="px-4 py-3 text-left">Slots</th>
                                <th className="px-4 py-3 text-left">Closes</th>
                                <th className="px-4 py-3 text-left">Status</th>
                                <th className="px-4 py-3 text-left">
                                    Applicants
                                </th>
                                <th className="px-4 py-3 text-right">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100">
                            {postings.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={6}
                                        className="py-12 text-center text-gray-500"
                                    >
                                        No jobs posted yet. Press “Post a job”
                                        to add the first one.
                                    </td>
                                </tr>
                            ) : (
                                postings.map((job) => (
                                    <tr
                                        key={job.id}
                                        className="transition hover:bg-gray-50 max-md:flex max-md:flex-col max-md:items-start max-md:gap-1 max-md:px-4 max-md:py-3"
                                    >
                                        <td className="px-4 py-3 max-md:w-full max-md:px-0 max-md:py-0">
                                            <p className="font-medium text-gray-900">
                                                {job.title}
                                                {job.salary_grade
                                                    ? ` (SG ${job.salary_grade})`
                                                    : ''}
                                            </p>
                                            <p className="text-xs text-gray-500">
                                                {placeText(job) || '—'}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3 text-gray-700 max-md:w-full max-md:px-0 max-md:py-0">
                                            {job.slots}
                                        </td>
                                        <td className="px-4 py-3 text-gray-700 max-md:w-full max-md:px-0 max-md:py-0">
                                            {job.closes_on
                                                ? dayText(job.closes_on)
                                                : 'Until closed'}
                                        </td>
                                        <td className="px-4 py-3 max-md:w-full max-md:px-0 max-md:py-0">
                                            {job.accepting ? (
                                                <StatusDot tone="green">
                                                    Open
                                                </StatusDot>
                                            ) : (
                                                <StatusDot tone="gray">
                                                    {job.status === 'open'
                                                        ? 'Past closing date'
                                                        : 'Closed'}
                                                </StatusDot>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 max-md:w-full max-md:px-0 max-md:py-0">
                                            <Link
                                                href={show(job.id)}
                                                className="font-medium text-green-700 hover:underline"
                                            >
                                                {job.applications_count}{' '}
                                                {job.applications_count === 1
                                                    ? 'applicant'
                                                    : 'applicants'}
                                            </Link>
                                        </td>
                                        <td className="px-4 py-3 text-right max-md:w-full max-md:px-0 max-md:py-0 max-md:text-left">
                                            <div className="flex flex-wrap justify-end gap-2 max-md:justify-start">
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        setEditing(job)
                                                    }
                                                >
                                                    Edit
                                                </Button>
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        setStatus(
                                                            job,
                                                            job.status ===
                                                                'open'
                                                                ? 'closed'
                                                                : 'open',
                                                        )
                                                    }
                                                >
                                                    {job.status === 'open'
                                                        ? 'Close'
                                                        : 'Reopen'}
                                                </Button>
                                                {job.applications_count ===
                                                    0 && (
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        className="text-red-700"
                                                        onClick={() =>
                                                            remove(job)
                                                        }
                                                    >
                                                        Delete
                                                    </Button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            </PageBody>
        </AppLayout>
    );
}
