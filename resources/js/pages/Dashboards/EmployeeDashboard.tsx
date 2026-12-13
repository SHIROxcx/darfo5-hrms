import { Head, Link } from '@inertiajs/react';
import {
    Ban,
    CalendarDays,
    Check,
    Clock,
    FileText,
    Plus,
    X,
} from 'lucide-react';
import { Panel, PanelEmpty, panelButton } from '@/components/dashboard/panel';
import { StatTile } from '@/components/dashboard/stat-tile';
import { PostPanel } from '@/components/posts/post-panel';
import { Button } from '@/components/ui/button';
import { useReloadOn } from '@/hooks/use-reload-on';
import AppLayout from '@/layouts/app-layout';
import { formatDateRange, formatDays, longToday } from '@/lib/dashboard-format';
import { cn } from '@/lib/utils';
import { apply, my } from '@/routes/leave';
import { index as pdsIndex } from '@/routes/pds';
import type { PostItem } from '@/types/post';

interface LeaveCredit {
    leave_type: string;
    type_code: string;
    total: number;
    used: number;
    pending: number;
    available: number;
}

interface LeaveRow {
    id: number;
    leave_type: string;
    start_date: string;
    end_date: string;
    days: number;
    status: 'pending' | 'approved' | 'denied' | 'cancelled';
}

interface Props {
    year: number;
    /** Permanent employees file CSC Form 6; everyone else files Wellness Leave on My Leave. The server enforces this. */
    canFileCscForm: boolean;
    leaveCredits: LeaveCredit[];
    leaveRequests: LeaveRow[];
    pendingLeave: { count: number; next: LeaveRow | null };
    posts: PostItem[];
}

// Each status has its own icon and words, so color is never the only sign.
const STATUS = {
    pending: {
        label: 'Waiting for HR',
        icon: Clock,
        style: 'border-gold-200 bg-gold-50 text-gold-800',
    },
    approved: {
        label: 'Approved',
        icon: Check,
        style: 'border-green-100 bg-green-100 text-green-800',
    },
    denied: {
        label: 'Denied',
        icon: X,
        style: 'border-red-200 bg-red-50 text-red-700',
    },
    cancelled: {
        label: 'Cancelled',
        icon: Ban,
        style: 'border-gray-200 bg-gray-100 text-gray-600',
    },
};

function Status({ status }: { status: LeaveRow['status'] }) {
    const { label, icon: Icon, style } = STATUS[status];

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-sm font-bold whitespace-nowrap',
                style,
            )}
        >
            <Icon className="size-3.5" aria-hidden />
            {label}
        </span>
    );
}

export default function EmployeeDashboard({
    year,
    canFileCscForm,
    leaveCredits,
    leaveRequests,
    pendingLeave,
    posts,
}: Props) {
    useReloadOn(
        [
            'notif:leave-request-reviewed',
            'notif:new-notification',
            'announcement:new',
            'announcement:updated',
            'announcement:deleted',
        ],
        ['leaveCredits', 'leaveRequests', 'pendingLeave', 'posts'],
    );

    const fileLabel = canFileCscForm
        ? 'Apply for leave'
        : 'File wellness leave';

    return (
        <AppLayout
            title="Dashboard"
            subtitle={longToday()}
            actions={
                <Button asChild className="h-11 font-bold md:h-10">
                    <Link
                        href={canFileCscForm ? apply() : my()}
                        aria-label={fileLabel}
                    >
                        <Plus />
                        <span className="hidden sm:inline">{fileLabel}</span>
                    </Link>
                </Button>
            }
        >
            <Head title="Employee Dashboard" />

            <div className="flex w-full flex-col gap-4 p-3 md:p-5">
                <div className="grid grid-cols-2 gap-3 md:gap-4 xl:grid-cols-4">
                    {leaveCredits.map((credit) => (
                        <StatTile
                            key={credit.type_code}
                            label={credit.leave_type}
                            value={credit.available}
                            suffix={`of ${credit.total} days left`}
                            note={
                                [
                                    Number(credit.used) > 0 &&
                                        `${Number(credit.used)} used`,
                                    Number(credit.pending) > 0 &&
                                        `${Number(credit.pending)} waiting`,
                                ]
                                    .filter(Boolean)
                                    .join(', ') || 'None used'
                            }
                            icon={CalendarDays}
                            href={my()}
                            meter={{
                                used: Number(credit.used),
                                pending: Number(credit.pending),
                                total: Number(credit.total),
                            }}
                        />
                    ))}
                    <StatTile
                        label="Waiting for HR"
                        value={pendingLeave.count}
                        note={
                            pendingLeave.next
                                ? `${pendingLeave.next.leave_type}, ${formatDateRange(pendingLeave.next.start_date, pendingLeave.next.end_date)}`
                                : 'Nothing waiting'
                        }
                        icon={Clock}
                        href={my()}
                        waiting={pendingLeave.count > 0}
                    />
                </div>

                <div className="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_22rem]">
                    <div className="flex min-w-0 flex-col gap-4">
                        <Panel
                            title="My leave requests"
                            icon={CalendarDays}
                            action={
                                <Link href={my()} className={panelButton}>
                                    View all requests
                                </Link>
                            }
                            footer={`Balances for ${year} count only leave filed in this system. Ask HR if a number looks wrong.`}
                        >
                            {leaveRequests.length === 0 ? (
                                <PanelEmpty>
                                    You have not filed any leave yet.
                                </PanelEmpty>
                            ) : (
                                <table className="w-full text-left text-sm">
                                    <thead className="max-md:sr-only">
                                        <tr className="border-b border-gray-200 text-gray-500">
                                            <th className="px-4 py-2.5">
                                                Dates
                                            </th>
                                            <th className="px-4 py-2.5">
                                                Leave type
                                            </th>
                                            <th className="px-4 py-2.5">
                                                Days
                                            </th>
                                            <th className="px-4 py-2.5">
                                                Status
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {leaveRequests.map((request) => (
                                            <tr
                                                key={request.id}
                                                className="border-b border-gray-200 last:border-0 hover:bg-gray-50 max-md:flex max-md:flex-col max-md:items-start max-md:gap-1 max-md:py-3"
                                            >
                                                <td className="px-4 py-3 max-md:py-0 max-md:font-bold">
                                                    {formatDateRange(
                                                        request.start_date,
                                                        request.end_date,
                                                    )}
                                                </td>
                                                <td className="px-4 py-3 max-md:py-0">
                                                    {request.leave_type}
                                                </td>
                                                <td className="px-4 py-3 max-md:py-0">
                                                    <span className="max-md:hidden">
                                                        {request.days}
                                                    </span>
                                                    <span className="md:hidden">
                                                        {formatDays(
                                                            request.days,
                                                        )}
                                                    </span>
                                                </td>
                                                <td className="px-4 py-3 max-md:py-0">
                                                    <Status
                                                        status={request.status}
                                                    />
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            )}
                        </Panel>

                        <Panel title="My records" icon={FileText}>
                            <div className="flex flex-wrap gap-2.5 p-4">
                                <Link
                                    href={pdsIndex()}
                                    className={`${panelButton} border-green-600 text-green-700 hover:border-green-700 hover:bg-green-50`}
                                >
                                    <FileText className="size-4" aria-hidden />{' '}
                                    Open my Personal Data Sheet
                                </Link>
                                <Link href={my()} className={panelButton}>
                                    <CalendarDays
                                        className="size-4"
                                        aria-hidden
                                    />{' '}
                                    Open My Leave
                                </Link>
                            </div>
                        </Panel>
                    </div>

                    <div className="flex min-w-0 flex-col gap-4">
                        <PostPanel posts={posts} />
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
