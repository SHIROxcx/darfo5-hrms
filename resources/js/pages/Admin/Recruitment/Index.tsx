import { Head, Link } from '@inertiajs/react';
import { Briefcase, ClipboardCheck, FileText, Users } from 'lucide-react';
import type { ReactNode } from 'react';
import { StatTile } from '@/components/dashboard/stat-tile';
import { PageBody } from '@/components/page-body';
import BarList from '@/components/recruitment/bar-list';
import type { BarRow } from '@/components/recruitment/bar-list';
import RecruitmentTabs from '@/components/recruitment/recruitment-tabs';
import AppLayout from '@/layouts/app-layout';
import { index as applicants } from '@/routes/admin/applicants';
import { index as jobs, show as jobShow } from '@/routes/admin/jobs';

interface Stats {
    totals: {
        applicants: number;
        verified: number;
        new_this_week: number;
        jobs_open: number;
        jobs_closed: number;
        applications: number;
        applications_this_week: number;
        shortlisted: number;
        pds_filled: number;
    };
    by_type: BarRow[];
    past_status: BarRow[];
    sex: BarRow[];
    age: BarRow[];
    eligibility: { with_any: number; without: number; top: BarRow[] };
    wanted: BarRow[];
    per_job: {
        id: number;
        title: string;
        accepting: boolean;
        applications: number;
        received: number;
        shortlisted: number;
        not_selected: number;
    }[];
}

function Card({
    title,
    note,
    children,
    className = '',
}: {
    title: string;
    note?: string;
    children: ReactNode;
    className?: string;
}) {
    return (
        <section
            className={`rounded-lg border border-gray-200 bg-white p-5 shadow-sm ${className}`}
        >
            <h2 className="text-sm font-bold tracking-wide text-gray-800 uppercase">
                {title}
            </h2>
            {note && <p className="mt-1 text-xs text-gray-500">{note}</p>}
            <div className="mt-4">{children}</div>
        </section>
    );
}

export default function RecruitmentIndex({ stats }: { stats: Stats }) {
    const t = stats.totals;
    const filled = `${t.pds_filled.toLocaleString()} of ${t.applicants.toLocaleString()} applicants have filled in their PDS. Age, sex and eligibility come from it.`;

    return (
        <AppLayout
            title="Recruitment"
            subtitle="Applicants and job postings at a glance"
        >
            <Head title="Recruitment" />

            <PageBody>
                <RecruitmentTabs current="overview" />

                <div className="grid grid-cols-2 gap-3 md:gap-4 xl:grid-cols-4">
                    <StatTile
                        label="Open jobs"
                        value={t.jobs_open}
                        note={`${t.jobs_closed} closed`}
                        icon={Briefcase}
                        href={jobs()}
                    />
                    <StatTile
                        label="Applicants"
                        value={t.applicants}
                        note={`${t.verified.toLocaleString()} confirmed email · ${t.new_this_week.toLocaleString()} new this week`}
                        icon={Users}
                        href={applicants()}
                    />
                    <StatTile
                        label="Applications"
                        value={t.applications}
                        note={`${t.applications_this_week.toLocaleString()} in the last 7 days`}
                        icon={FileText}
                        href={jobs()}
                    />
                    <StatTile
                        label="Shortlisted"
                        value={t.shortlisted}
                        note="across all jobs"
                        icon={ClipboardCheck}
                        href={jobs()}
                    />
                </div>

                <Card
                    title="Applications per job"
                    note="Received, shortlisted and not selected, for every job posted."
                >
                    {stats.per_job.length === 0 ? (
                        <p className="text-sm text-gray-400">
                            No job has been posted yet.{' '}
                            <Link
                                href={jobs()}
                                className="font-medium text-green-700 hover:underline"
                            >
                                Post a job
                            </Link>
                        </p>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead className="text-xs tracking-wider text-gray-500 uppercase">
                                    <tr>
                                        <th className="py-2 pr-4 text-left">
                                            Job
                                        </th>
                                        <th className="py-2 pr-4 text-left">
                                            Status
                                        </th>
                                        <th className="py-2 pr-4 text-right">
                                            Applied
                                        </th>
                                        <th className="py-2 pr-4 text-right">
                                            Received
                                        </th>
                                        <th className="py-2 pr-4 text-right">
                                            Shortlisted
                                        </th>
                                        <th className="py-2 text-right">
                                            Not selected
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100">
                                    {stats.per_job.map((job) => (
                                        <tr key={job.id}>
                                            <td className="py-2 pr-4 font-medium">
                                                <Link
                                                    href={jobShow(job.id)}
                                                    className="text-green-800 hover:underline"
                                                >
                                                    {job.title}
                                                </Link>
                                            </td>
                                            <td className="py-2 pr-4 text-gray-600">
                                                {job.accepting
                                                    ? 'Open'
                                                    : 'Closed'}
                                            </td>
                                            <td className="py-2 pr-4 text-right font-bold tabular-nums">
                                                {job.applications}
                                            </td>
                                            <td className="py-2 pr-4 text-right tabular-nums">
                                                {job.received}
                                            </td>
                                            <td className="py-2 pr-4 text-right tabular-nums">
                                                {job.shortlisted}
                                            </td>
                                            <td className="py-2 text-right tabular-nums">
                                                {job.not_selected}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </Card>

                <p className="rounded-lg bg-gray-50 px-4 py-3 text-sm text-gray-600">
                    {filled}
                </p>

                <div className="grid gap-4 md:grid-cols-2">
                    <Card title="Who is applying">
                        <BarList rows={stats.by_type} />
                    </Card>
                    <Card
                        title="Past employees were"
                        note="Their employment status at DA."
                    >
                        <BarList
                            rows={stats.past_status}
                            empty="No past employee has signed up yet."
                        />
                    </Card>
                    <Card title="Sex">
                        <BarList rows={stats.sex} />
                    </Card>
                    <Card title="Age">
                        <BarList rows={stats.age} />
                    </Card>
                    <Card
                        title="Eligibility"
                        note={`${stats.eligibility.with_any.toLocaleString()} applicants listed at least one in their PDS, ${stats.eligibility.without.toLocaleString()} did not. The most common:`}
                    >
                        <BarList
                            rows={stats.eligibility.top}
                            empty="No eligibility listed yet."
                        />
                    </Card>
                    <Card
                        title="Positions applicants want"
                        note="From the desired positions past employees chose."
                    >
                        <BarList
                            rows={stats.wanted}
                            empty="No desired position chosen yet."
                        />
                    </Card>
                </div>
            </PageBody>
        </AppLayout>
    );
}
