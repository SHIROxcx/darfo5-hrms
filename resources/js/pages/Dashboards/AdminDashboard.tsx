import { Head, Link, router } from '@inertiajs/react';
import {
    CalendarDays,
    Clock,
    History,
    Megaphone,
    UserPlus,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import Swal from 'sweetalert2';
import { AnnouncementPanel } from '@/components/announcements/announcement-panel';
import {
    BarList,
    ColumnChart,
    type CountRow,
} from '@/components/dashboard/charts';
import { Panel, PanelEmpty, panelButton } from '@/components/dashboard/panel';
import { StatTile } from '@/components/dashboard/stat-tile';
import { Button } from '@/components/ui/button';
import { useInitials } from '@/hooks/use-initials';
import { useReloadOn } from '@/hooks/use-reload-on';
import AppLayout from '@/layouts/app-layout';
import {
    formatDateRange,
    formatDay,
    formatDays,
    formatWaiting,
    longToday,
} from '@/lib/dashboard-format';
import { history as announcementHistory } from '@/routes/admin/announcements';
import { index as employeesIndex } from '@/routes/admin/employees';
import { index as leaveIndex } from '@/routes/admin/leave';
import type { Announcement } from '@/types/announcement';
import AnnouncementFormModal from './AnnouncementFormModal';

interface LeaveRow {
    id: number;
    employee: string;
    leave_type: string;
    start_date: string;
    end_date: string;
    days: number;
}

type WaitingItem = { url: string; filed: string; waiting_days: number } & (
    | ({ kind: 'leave' } & LeaveRow)
    | { kind: 'account'; id: number; employee: string }
);

interface Props {
    waiting: {
        accountCount: number;
        leaveCount: number;
        oldestAccountDays: number | null;
        oldestLeaveDays: number | null;
        items: WaitingItem[];
    };
    onLeaveToday: LeaveRow[];
    workforce: {
        total: number;
        types: CountRow[];
        sex: CountRow[];
        age: CountRow[];
    };
    announcements: Announcement[];
}

function Person({ name }: { name: string }) {
    const initials = useInitials();

    return (
        <span className="flex items-center gap-2.5">
            <span
                aria-hidden
                className="flex size-9 shrink-0 items-center justify-center rounded-full bg-green-100 text-xs font-bold text-green-900"
            >
                {initials(name)}
            </span>
            <span className="font-bold break-words">{name}</span>
        </span>
    );
}

function WaitingPanel({ waiting }: { waiting: Props['waiting'] }) {
    const total = waiting.accountCount + waiting.leaveCount;
    const shown = waiting.items.length;

    return (
        <Panel
            id="waiting"
            title="Waiting for you"
            icon={Clock}
            count={total}
            action={
                <Link href={leaveIndex()} className={panelButton}>
                    Open leave management
                </Link>
            }
            footer={
                total > shown
                    ? `Showing the ${shown} oldest of ${total}. The rest are in Leave Management and Employee Management.`
                    : total > 0
                      ? 'Oldest requests are listed first.'
                      : undefined
            }
        >
            {total === 0 ? (
                <PanelEmpty>No requests are waiting.</PanelEmpty>
            ) : (
                <table className="w-full text-left text-sm">
                    <thead className="max-md:sr-only">
                        <tr className="border-b border-gray-200 text-gray-500">
                            <th className="px-4 py-2.5">Employee</th>
                            <th className="px-4 py-2.5">Request</th>
                            <th className="px-4 py-2.5">Waiting</th>
                            <th className="px-4 py-2.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        {waiting.items.map((item) => (
                            <tr
                                key={`${item.kind}-${item.id}`}
                                className="border-b border-gray-200 last:border-0 hover:bg-gray-50 max-md:flex max-md:flex-col max-md:items-start max-md:gap-1 max-md:py-3"
                            >
                                <td className="px-4 py-2.5 max-md:py-0">
                                    <Person name={item.employee} />
                                </td>
                                <td className="px-4 py-2.5 max-md:py-0">
                                    {item.kind === 'account'
                                        ? 'New account'
                                        : `${item.leave_type}, ${formatDays(item.days)}`}
                                    <span className="block text-gray-500">
                                        {item.kind === 'account'
                                            ? `Registered ${formatDay(item.filed)}`
                                            : formatDateRange(
                                                  item.start_date,
                                                  item.end_date,
                                              )}
                                    </span>
                                </td>
                                <td className="px-4 py-2.5 max-md:py-0">
                                    <span className="text-gray-500 md:hidden">
                                        Waiting:{' '}
                                    </span>
                                    {formatWaiting(item.waiting_days)}
                                </td>
                                <td className="px-4 py-2.5 text-right max-md:py-0">
                                    <Link
                                        href={item.url}
                                        className={`${panelButton} border-green-600 text-green-700 hover:border-green-700 hover:bg-green-50`}
                                    >
                                        {item.kind === 'account'
                                            ? 'Review account'
                                            : 'Review leave'}
                                    </Link>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            )}
        </Panel>
    );
}

const oldest = (days: number | null) =>
    days === null
        ? 'Nothing waiting'
        : days === 0
          ? 'Filed today'
          : `Oldest has waited ${formatDays(days)}`;

export default function AdminDashboard({
    waiting,
    onLeaveToday,
    workforce,
    announcements,
}: Props) {
    // undefined: closed. null: posting a new one.
    const [editing, setEditing] = useState<Announcement | null | undefined>(
        undefined,
    );
    const withoutType = workforce.types.find((row) => row.missing)?.value ?? 0;

    useReloadOn(
        [
            'notif:new-pending',
            'notif:employee-approval-updated',
            'notif:leave-request-submitted',
            'notif:leave-request-reviewed-admin',
            'notif:leave-request-cancelled',
            'notif:leave-calendar-updated',
        ],
        ['waiting', 'onLeaveToday', 'workforce'],
    );

    function remove(announcement: Announcement) {
        const text = document.createElement('p');
        text.textContent = `You are about to delete: ${announcement.title}`;
        Swal.fire({
            title: 'Delete this announcement?',
            html: text,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#b91c1c',
            cancelButtonColor: '#555c57',
            confirmButtonText: 'Delete',
        }).then((result) => {
            if (result.isConfirmed)
                router.delete(`/announcements/${announcement.id}`, {
                    preserveScroll: true,
                });
        });
    }

    return (
        <AppLayout
            title="Dashboard"
            subtitle={longToday()}
            actions={
                <Button
                    onClick={() => setEditing(null)}
                    className="h-11 cursor-pointer font-bold md:h-10"
                    aria-label="Post announcement"
                >
                    <Megaphone />
                    <span className="hidden sm:inline">Post announcement</span>
                </Button>
            }
        >
            <Head title="HR Admin Dashboard" />

            {editing !== undefined && (
                <AnnouncementFormModal
                    editing={editing ?? undefined}
                    onClose={() => setEditing(undefined)}
                />
            )}

            <div className="flex w-full flex-col gap-4 p-3 md:p-5">
                <div className="grid grid-cols-2 gap-3 md:gap-4 xl:grid-cols-4">
                    <StatTile
                        label="Leave requests waiting"
                        value={waiting.leaveCount}
                        note={oldest(waiting.oldestLeaveDays)}
                        icon={Clock}
                        href={
                            waiting.leaveCount > 0 ? '#waiting' : leaveIndex()
                        }
                        waiting={waiting.leaveCount > 0}
                    />
                    <StatTile
                        label="Accounts to approve"
                        value={waiting.accountCount}
                        note={oldest(waiting.oldestAccountDays)}
                        icon={UserPlus}
                        href={
                            waiting.accountCount > 0
                                ? '#waiting'
                                : employeesIndex()
                        }
                        waiting={waiting.accountCount > 0}
                    />
                    <StatTile
                        label="On leave today"
                        value={onLeaveToday.length}
                        note={
                            onLeaveToday.length === 0
                                ? 'No approved leave today'
                                : 'Approved leave covering today'
                        }
                        icon={CalendarDays}
                        href="#on-leave"
                    />
                    <StatTile
                        label="Employees"
                        value={workforce.total}
                        note={
                            withoutType > 0
                                ? `${withoutType} without an employment type`
                                : 'All have an employment type'
                        }
                        icon={Users}
                        href="#workforce"
                    />
                </div>

                <div className="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_22rem]">
                    <WaitingPanel waiting={waiting} />

                    <div className="flex min-w-0 flex-col gap-4">
                        <Panel
                            id="on-leave"
                            title="On leave today"
                            icon={CalendarDays}
                        >
                            {onLeaveToday.length === 0 ? (
                                <PanelEmpty>
                                    No approved leave today.
                                </PanelEmpty>
                            ) : (
                                <ul className="max-h-80 divide-y divide-gray-200 overflow-y-auto">
                                    {onLeaveToday.map((leave) => (
                                        <li
                                            key={leave.id}
                                            className="px-4 py-3 text-sm"
                                        >
                                            <Person name={leave.employee} />
                                            <span className="mt-0.5 block pl-11.5 text-gray-500">
                                                {leave.leave_type}, until{' '}
                                                {formatDay(leave.end_date)}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </Panel>

                        <AnnouncementPanel
                            announcements={announcements}
                            onEdit={setEditing}
                            onDelete={remove}
                            action={
                                <Link
                                    href={announcementHistory()}
                                    className={panelButton}
                                >
                                    <History className="size-4" aria-hidden />{' '}
                                    History
                                </Link>
                            }
                        />
                    </div>
                </div>

                <div
                    id="workforce"
                    className="grid scroll-mt-20 gap-4 md:grid-cols-2 xl:grid-cols-[1.4fr_1fr_1fr]"
                >
                    <Panel
                        title="Employment type"
                        icon={Users}
                        className="md:col-span-2 xl:col-span-1"
                        action={
                            <Link
                                href={employeesIndex()}
                                className={panelButton}
                            >
                                View all
                            </Link>
                        }
                    >
                        <BarList
                            rows={workforce.types}
                            total={workforce.total}
                        />
                    </Panel>
                    <Panel title="Employees by sex">
                        <BarList rows={workforce.sex} total={workforce.total} />
                    </Panel>
                    <Panel title="Employees by age">
                        <ColumnChart
                            rows={workforce.age}
                            total={workforce.total}
                        />
                    </Panel>
                </div>
            </div>
        </AppLayout>
    );
}
