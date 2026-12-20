import { Head, Link } from '@inertiajs/react';
import { ClipboardList, FileText } from 'lucide-react';
import JobBoard from '@/components/jobs/job-board';
import { PageBody } from '@/components/page-body';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { edit as myApplication } from '@/routes/applicant/application';
import { show } from '@/routes/applicant/jobs';
import { index as pdsIndex } from '@/routes/pds';
import type { JobCard } from '@/types/job';

export default function ApplicantJobs({ postings }: { postings: JobCard[] }) {
    return (
        <AppLayout
            title="Job openings"
            subtitle="Positions DA RFO 5 is hiring for"
        >
            <Head title="Job openings" />

            <PageBody>
                <JobBoard
                    postings={postings}
                    href={show}
                    notice={
                        <div className="mx-auto flex w-full max-w-5xl flex-wrap items-center justify-between gap-3 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-900">
                            <p>
                                Before you apply, fill in your Personal Data
                                Sheet and My Application, so HR can see them.
                            </p>
                            <div className="flex flex-wrap gap-2">
                                <Button asChild size="sm" variant="outline">
                                    <Link href={pdsIndex()}>
                                        <FileText
                                            className="size-4"
                                            aria-hidden
                                        />
                                        My PDS
                                    </Link>
                                </Button>
                                <Button asChild size="sm" variant="outline">
                                    <Link href={myApplication()}>
                                        <ClipboardList
                                            className="size-4"
                                            aria-hidden
                                        />
                                        My Application
                                    </Link>
                                </Button>
                            </div>
                        </div>
                    }
                />
            </PageBody>
        </AppLayout>
    );
}
