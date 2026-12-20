import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import Swal from 'sweetalert2';
import JobDetail from '@/components/jobs/job-detail';
import { PageBody } from '@/components/page-body';
import { StatusDot } from '@/components/status-dot';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { apply, index, withdraw } from '@/routes/applicant/jobs';
import { APPLICATION_STATUS_LABELS, placeText } from '@/types/job';
import type { JobDetails } from '@/types/job';

export default function ApplicantJobShow({ job }: { job: JobDetails }) {
    const send = () =>
        router.post(
            apply(job.id).url,
            {},
            {
                preserveScroll: true,
                onSuccess: () =>
                    Swal.fire({
                        icon: 'success',
                        text: 'You applied. HR can now see your application.',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 2500,
                    }),
                onError: (errors) =>
                    Swal.fire({
                        icon: 'error',
                        text: Object.values(errors)[0],
                    }),
            },
        );

    const takeBack = async () => {
        const answer = await Swal.fire({
            title: 'Withdraw your application?',
            text: job.title,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Withdraw',
        });
        if (answer.isConfirmed) {
            router.delete(withdraw(job.id).url, { preserveScroll: true });
        }
    };

    return (
        <AppLayout title={job.title} subtitle={placeText(job) || 'Job opening'}>
            <Head title={job.title} />

            <PageBody narrow>
                <Link
                    href={index()}
                    className="inline-flex items-center gap-1 text-sm text-gray-600 hover:text-gray-900"
                >
                    <ArrowLeft className="size-4" aria-hidden />
                    All job openings
                </Link>

                <JobDetail job={job} />

                <div className="sticky bottom-4 z-10 flex justify-center">
                    <div className="flex items-center gap-3 rounded-full border border-gray-200 bg-white/95 px-3 py-2 shadow-lg backdrop-blur">
                        {job.my_status ? (
                            <>
                                <StatusDot
                                    tone={
                                        job.my_status === 'shortlisted'
                                            ? 'green'
                                            : job.my_status === 'not_selected'
                                              ? 'gray'
                                              : 'amber'
                                    }
                                >
                                    You applied:{' '}
                                    {APPLICATION_STATUS_LABELS[job.my_status]}
                                </StatusDot>
                                {job.my_status === 'received' && (
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        className="rounded-full"
                                        onClick={takeBack}
                                    >
                                        Withdraw
                                    </Button>
                                )}
                            </>
                        ) : job.accepting ? (
                            <Button
                                size="lg"
                                className="rounded-full px-8 font-bold"
                                onClick={send}
                            >
                                Apply for this job
                            </Button>
                        ) : (
                            <StatusDot tone="gray">
                                This job is closed
                            </StatusDot>
                        )}
                    </div>
                </div>
            </PageBody>
        </AppLayout>
    );
}
