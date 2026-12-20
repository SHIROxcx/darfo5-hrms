import JobText from '@/components/jobs/job-text';
import { dayText } from '@/types/job';
import type { JobDetails } from '@/types/job';

function Fact({ label, value }: { label: string; value: string | null }) {
    return (
        <div>
            <dt className="text-xs tracking-wide text-gray-500 uppercase">
                {label}
            </dt>
            <dd className="mt-1 text-sm font-medium text-gray-900">
                {value || '—'}
            </dd>
        </div>
    );
}

/** The job's facts and its text: what the applicant's details page and the public one (no login) both show. */
export default function JobDetail({ job }: { job: JobDetails }) {
    return (
        <>
            <section className="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <p className="text-sm text-gray-500">
                    {job.division ?? 'DA RFO 5'}
                </p>
                <h2 className="mt-1 text-3xl font-semibold tracking-tight text-gray-900">
                    {job.title}
                </h2>
                <dl className="mt-6 grid grid-cols-2 gap-5 border-t border-gray-100 pt-5 md:grid-cols-3">
                    <Fact label="Position" value={job.title} />
                    <Fact label="Division" value={job.division} />
                    <Fact label="Unit" value={job.unit} />
                    <Fact
                        label="Salary grade"
                        value={
                            job.salary_grade ? String(job.salary_grade) : null
                        }
                    />
                    <Fact label="Slots" value={String(job.slots)} />
                    <Fact
                        label="Apply until"
                        value={
                            job.closes_on
                                ? dayText(job.closes_on)
                                : 'Open until filled'
                        }
                    />
                </dl>
            </section>

            <section className="rounded-xl border border-gray-200 bg-white p-6 shadow-sm md:p-8">
                {job.description || job.duties || job.qualifications ? (
                    <JobText
                        description={job.description}
                        duties={job.duties}
                        qualifications={job.qualifications}
                    />
                ) : (
                    <p className="text-sm text-gray-500">
                        HR has not added more details for this job yet.
                    </p>
                )}
            </section>
        </>
    );
}
