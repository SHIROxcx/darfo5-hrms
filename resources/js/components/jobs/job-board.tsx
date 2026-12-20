import { Link } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useMemo, useState } from 'react';
import type { ComponentProps, ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { APPLICATION_STATUS_LABELS, dayText } from '@/types/job';
import type { JobCard } from '@/types/job';

// Soft card colours, picked by the job's number so a card keeps its colour while the list is filtered.
const TINTS = ['bg-white', 'bg-rose-50', 'bg-green-50', 'bg-sky-50'];

const filterCls =
    'w-full border-0 border-b border-gray-300 bg-transparent px-1 py-2 text-sm text-gray-800 focus:border-green-600 focus:ring-0 focus:outline-none';

const unique = (values: (string | null)[]) =>
    [...new Set(values.filter((v): v is string => !!v))].sort();

type Href = ComponentProps<typeof Link>['href'];

function Card({ job, href }: { job: JobCard; href: Href }) {
    const chips = [
        job.unit,
        job.salary_grade ? `Salary grade ${job.salary_grade}` : null,
        `${job.slots} ${job.slots === 1 ? 'slot' : 'slots'}`,
    ].filter(Boolean);

    return (
        <article
            className={`flex flex-col rounded-xl border border-gray-200 p-5 shadow-sm transition hover:shadow-md ${TINTS[job.id % TINTS.length]}`}
        >
            <div className="flex items-center justify-between gap-3">
                <span className="flex size-8 items-center justify-center rounded-full bg-green-100 text-sm font-bold text-green-800">
                    {job.title.charAt(0).toUpperCase()}
                </span>
                <span className="text-xs text-gray-500">
                    {!job.accepting
                        ? 'Closed'
                        : job.closes_on
                          ? `Apply until ${dayText(job.closes_on)}`
                          : 'Now hiring'}
                </span>
            </div>

            <p className="mt-5 text-xs text-gray-500">
                {job.division ?? 'DA RFO 5'}
            </p>
            <h3 className="mt-1 text-xl leading-snug font-medium text-gray-900">
                {job.title}
            </h3>

            <div className="mt-5 flex flex-wrap gap-2">
                {chips.map((chip) => (
                    <span
                        key={chip}
                        className="rounded-full bg-white/80 px-3 py-1 text-xs text-gray-700 ring-1 ring-gray-200"
                    >
                        {chip}
                    </span>
                ))}
            </div>

            <div className="mt-auto flex items-center justify-between gap-3 pt-6">
                <span className="text-sm font-semibold text-gray-900">
                    {job.my_status
                        ? `Applied · ${APPLICATION_STATUS_LABELS[job.my_status]}`
                        : job.accepting
                          ? 'Hiring'
                          : 'Closed'}
                </span>
                <Button asChild className="rounded-full px-5 font-bold">
                    <Link href={href}>Details</Link>
                </Button>
            </div>
        </article>
    );
}

/**
 * The heading, search, filters and cards of the job board. The applicant's board and the public one (no login) are
 * this same component; `href` gives each card's Details address and `notice` is a strip under the filters.
 */
export default function JobBoard({
    postings,
    href,
    notice,
}: {
    postings: JobCard[];
    href: (id: number) => Href;
    notice?: ReactNode;
}) {
    const [search, setSearch] = useState('');
    const [division, setDivision] = useState('');
    const [position, setPosition] = useState('');
    const [unit, setUnit] = useState('');

    const divisions = useMemo(
        () => unique(postings.map((p) => p.division)),
        [postings],
    );
    const positions = useMemo(
        () => unique(postings.map((p) => p.title)),
        [postings],
    );
    const units = useMemo(
        () => unique(postings.map((p) => p.unit)),
        [postings],
    );

    const shown = postings.filter(
        (job) =>
            (!division || job.division === division) &&
            (!position || job.title === position) &&
            (!unit || job.unit === unit) &&
            (!search ||
                `${job.title} ${job.division ?? ''} ${job.unit ?? ''}`
                    .toLowerCase()
                    .includes(search.trim().toLowerCase())),
    );

    return (
        <>
            <div className="pt-2 pb-2 text-center">
                <p className="text-sm text-gray-500">Your next job</p>
                <h2 className="mt-1 text-3xl leading-tight font-semibold tracking-tight text-gray-900 md:text-5xl">
                    Explore and find
                    <br />
                    your DA role
                </h2>
            </div>

            <div className="mx-auto grid w-full max-w-5xl gap-x-6 gap-y-2 md:grid-cols-4">
                <label className="relative block">
                    <span className="sr-only">Search for a job</span>
                    <Search
                        className="pointer-events-none absolute top-3 right-1 size-4 text-gray-400"
                        aria-hidden
                    />
                    <input
                        type="search"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Search for a job"
                        className={filterCls}
                    />
                </label>
                <label>
                    <span className="sr-only">Division</span>
                    <select
                        value={division}
                        onChange={(e) => setDivision(e.target.value)}
                        className={filterCls}
                    >
                        <option value="">All divisions</option>
                        {divisions.map((v) => (
                            <option key={v}>{v}</option>
                        ))}
                    </select>
                </label>
                <label>
                    <span className="sr-only">Position</span>
                    <select
                        value={position}
                        onChange={(e) => setPosition(e.target.value)}
                        className={filterCls}
                    >
                        <option value="">All positions</option>
                        {positions.map((v) => (
                            <option key={v}>{v}</option>
                        ))}
                    </select>
                </label>
                <label>
                    <span className="sr-only">Unit</span>
                    <select
                        value={unit}
                        onChange={(e) => setUnit(e.target.value)}
                        className={filterCls}
                    >
                        <option value="">All units</option>
                        {units.map((v) => (
                            <option key={v}>{v}</option>
                        ))}
                    </select>
                </label>
            </div>

            {notice}

            {postings.length === 0 ? (
                <p className="py-16 text-center text-gray-500">
                    No job openings right now. Check back here.
                </p>
            ) : shown.length === 0 ? (
                <p className="py-16 text-center text-gray-500">
                    No job matches. Clear a filter to see more.
                </p>
            ) : (
                <div className="mx-auto grid w-full max-w-5xl gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {shown.map((job) => (
                        <Card key={job.id} job={job} href={href(job.id)} />
                    ))}
                </div>
            )}
        </>
    );
}
