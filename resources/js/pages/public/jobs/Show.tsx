import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import JobDetail from '@/components/jobs/job-detail';
import { Button } from '@/components/ui/button';
import PublicLayout from '@/layouts/public-layout';
import { register } from '@/routes';
import { apply, index } from '@/routes/public/jobs';
import type { JobDetails } from '@/types/job';

interface Page {
    auth: { user: { roles?: string[] } | null };
    [key: string]: unknown;
}

/** One open job in full, for people who are not logged in. Apply goes to the login page and comes back to the job. */
export default function PublicJobShow({ job }: { job: JobDetails }) {
    const { auth } = usePage<Page>().props;
    // Only an applicant account can apply; HR and employees just read.
    const canApply = !auth.user || auth.user.roles?.includes('applicant');

    return (
        <PublicLayout>
            <Head title={job.title} />

            <div className="mx-auto flex w-full max-w-4xl flex-col gap-4">
                <Link
                    href={index()}
                    className="inline-flex items-center gap-1 text-sm text-gray-600 hover:text-gray-900"
                >
                    <ArrowLeft className="size-4" aria-hidden />
                    All job openings
                </Link>

                <JobDetail job={job} />

                {canApply && (
                    <div className="sticky bottom-4 z-10 flex justify-center">
                        <div className="flex flex-wrap items-center justify-center gap-x-4 gap-y-1 rounded-full border border-gray-200 bg-white/95 px-3 py-2 shadow-lg backdrop-blur">
                            <Button
                                asChild
                                size="lg"
                                className="rounded-full px-8 font-bold"
                            >
                                <Link href={apply(job.id)}>
                                    {auth.user
                                        ? 'Apply for this job'
                                        : 'Log in to apply'}
                                </Link>
                            </Button>
                            {!auth.user && (
                                <span className="pr-2 text-sm text-gray-600">
                                    No account yet?{' '}
                                    <Link
                                        href={register()}
                                        className="font-semibold text-green-700 hover:underline"
                                    >
                                        Create one
                                    </Link>
                                </span>
                            )}
                        </div>
                    </div>
                )}
            </div>
        </PublicLayout>
    );
}
