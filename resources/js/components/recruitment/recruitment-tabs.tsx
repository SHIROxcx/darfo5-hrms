import { Link } from '@inertiajs/react';
import { index as applicants } from '@/routes/admin/applicants';
import { index as jobs } from '@/routes/admin/jobs';
import { index as overview } from '@/routes/admin/recruitment';

export type RecruitmentTab = 'overview' | 'jobs' | 'applicants';

const TABS = [
    { id: 'overview', label: 'Overview', href: overview },
    { id: 'jobs', label: 'Job postings', href: jobs },
    { id: 'applicants', label: 'Applicants', href: applicants },
] as const;

/** The three views of HR's Recruitment: the numbers, the job postings and the applicants. One menu item, three tabs. */
export default function RecruitmentTabs({
    current,
}: {
    current: RecruitmentTab;
}) {
    return (
        <nav
            aria-label="Recruitment"
            className="flex flex-wrap gap-1 border-b border-gray-200"
        >
            {TABS.map((tab) => (
                <Link
                    key={tab.id}
                    href={tab.href()}
                    aria-current={current === tab.id ? 'page' : undefined}
                    className={`-mb-px border-b-2 px-4 py-2 text-sm font-medium transition ${
                        current === tab.id
                            ? 'border-green-600 text-green-700'
                            : 'border-transparent text-gray-500 hover:text-gray-800'
                    }`}
                >
                    {tab.label}
                </Link>
            ))}
        </nav>
    );
}
