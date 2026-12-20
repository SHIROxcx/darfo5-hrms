import { Head, Link, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import { PageBody } from '@/components/page-body';
import RecruitmentTabs from '@/components/recruitment/recruitment-tabs';
import AppLayout from '@/layouts/app-layout';
import { index, show } from '@/routes/admin/applicants';
import { APPLICANT_TYPE_LABELS } from '@/types/applicant';
import type { ApplicantType } from '@/types/applicant';

interface Applicant {
    id: number;
    name: string;
    email: string;
    mobile: string | null;
    type: ApplicantType | null;
    verified: boolean;
    registered_at: string;
}

interface Props {
    applicants: {
        data: Applicant[];
        current_page: number;
        last_page: number;
        total: number;
        next_page_url: string | null;
        prev_page_url: string | null;
    };
    filters: { search?: string; type?: string };
}

const formatDate = (iso: string) =>
    new Date(iso).toLocaleDateString('en-GB', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });

export default function Applicants({ applicants, filters }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [type, setType] = useState(filters.type ?? '');

    const applySearch = (nextType = type) =>
        router.get(
            index.url(),
            { search, type: nextType },
            { preserveState: true, replace: true },
        );

    return (
        <AppLayout
            title="Recruitment"
            subtitle={`Applicants: ${applicants.total.toLocaleString()}`}
        >
            <Head title="Recruitment: applicants" />

            <PageBody>
                <RecruitmentTabs current="applicants" />

                <div className="mb-4 flex flex-wrap gap-3">
                    <div className="relative min-w-50 flex-1">
                        <Search
                            className="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400"
                            aria-hidden
                        />
                        <input
                            type="text"
                            aria-label="Search applicants"
                            placeholder="Search name or email..."
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) =>
                                e.key === 'Enter' && applySearch()
                            }
                            className="w-full rounded-lg border border-gray-300 py-2 pr-4 pl-10 text-sm focus:ring-2 focus:ring-green-500 focus:outline-none"
                        />
                    </div>
                    <select
                        aria-label="Filter by applicant type"
                        value={type}
                        onChange={(e) => {
                            setType(e.target.value);
                            applySearch(e.target.value);
                        }}
                        className="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:ring-2 focus:ring-green-500 focus:outline-none"
                    >
                        <option value="">All types</option>
                        <option value="new">New applicants</option>
                        <option value="past_employee">Past employees</option>
                    </select>
                    <button
                        onClick={() => applySearch()}
                        className="cursor-pointer rounded-lg bg-green-600 px-4 py-2 text-sm text-white transition hover:bg-green-700"
                    >
                        Search
                    </button>
                </div>

                {/* Scrolls sideways as a fallback, and stacks into one block per applicant on phones. */}
                <div className="overflow-x-auto rounded-lg border border-gray-200 bg-white shadow-sm">
                    <table className="w-full text-sm">
                        <thead className="bg-gray-50 text-xs tracking-wider text-gray-600 uppercase max-md:sr-only">
                            <tr>
                                <th className="px-4 py-3 text-left">
                                    Applicant
                                </th>
                                <th className="px-4 py-3 text-left">Type</th>
                                <th className="px-4 py-3 text-left">
                                    Mobile No.
                                </th>
                                <th className="px-4 py-3 text-left">
                                    Registered
                                </th>
                                <th className="px-4 py-3 text-center">Email</th>
                                <th className="px-4 py-3 text-center">
                                    Profile
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100">
                            {applicants.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={6}
                                        className="py-12 text-center text-gray-400"
                                    >
                                        No applicants found.
                                    </td>
                                </tr>
                            ) : (
                                applicants.data.map((applicant) => (
                                    <tr
                                        key={applicant.id}
                                        className="transition hover:bg-gray-50 max-md:flex max-md:flex-col max-md:items-start max-md:gap-1 max-md:px-4 max-md:py-3"
                                    >
                                        <td className="px-4 py-3 max-md:w-full max-md:px-0 max-md:py-0">
                                            <p className="font-medium text-gray-900">
                                                {applicant.name}
                                            </p>
                                            <p className="text-xs break-all text-gray-400">
                                                {applicant.email}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3 text-gray-700 max-md:w-full max-md:px-0 max-md:py-0">
                                            {applicant.type
                                                ? APPLICANT_TYPE_LABELS[
                                                      applicant.type
                                                  ]
                                                : '—'}
                                        </td>
                                        <td className="px-4 py-3 text-gray-700 max-md:w-full max-md:px-0 max-md:py-0">
                                            {applicant.mobile ?? '—'}
                                        </td>
                                        <td className="px-4 py-3 text-gray-700 max-md:w-full max-md:px-0 max-md:py-0">
                                            {formatDate(
                                                applicant.registered_at,
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-center max-md:w-full max-md:px-0 max-md:py-0 max-md:text-left">
                                            {applicant.verified ? (
                                                <span className="rounded-full bg-green-50 px-2 py-0.5 text-xs font-medium text-green-700">
                                                    Verified
                                                </span>
                                            ) : (
                                                <span className="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-500">
                                                    Unverified
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-center max-md:w-full max-md:px-0 max-md:py-0 max-md:text-left">
                                            <Link
                                                href={show(applicant.id)}
                                                className="text-sm font-medium text-green-700 hover:underline"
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

                {applicants.last_page > 1 && (
                    <div className="mt-4 flex items-center justify-between text-sm text-gray-500">
                        <p>
                            Page {applicants.current_page} of{' '}
                            {applicants.last_page}
                        </p>
                        <div className="flex gap-2">
                            {applicants.prev_page_url && (
                                <Link
                                    href={applicants.prev_page_url}
                                    className="rounded-lg border px-3 py-1.5 transition hover:bg-gray-50"
                                >
                                    Previous
                                </Link>
                            )}
                            {applicants.next_page_url && (
                                <Link
                                    href={applicants.next_page_url}
                                    className="rounded-lg border px-3 py-1.5 transition hover:bg-gray-50"
                                >
                                    Next
                                </Link>
                            )}
                        </div>
                    </div>
                )}
            </PageBody>
        </AppLayout>
    );
}
