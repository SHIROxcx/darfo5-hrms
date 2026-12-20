import { Head } from '@inertiajs/react';
import JobBoard from '@/components/jobs/job-board';
import PublicLayout from '@/layouts/public-layout';
import { show } from '@/routes/public/jobs';
import type { JobCard } from '@/types/job';

/** The job openings anyone can read without logging in. */
export default function PublicJobs({ postings }: { postings: JobCard[] }) {
    return (
        <PublicLayout>
            <Head title="Job openings" />
            <JobBoard postings={postings} href={show} />
        </PublicLayout>
    );
}
