import { Head, router } from '@inertiajs/react';
import {
    Search,
    ChevronLeft,
    ChevronRight,
    Check,
    X,
    Clock,
    CheckCircle2,
    XCircle,
    Ban,
    CalendarDays,
    FileText,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import Swal from 'sweetalert2';
import { PageBody } from '@/components/page-body';
import AppLayout from '@/layouts/app-layout';
import { review } from '@/routes/admin/leave';

// ─── Types ───────────────────────────────────────────────────────────────────

interface LeaveTypeOption {
    id: number;
    name: string;
    code: string;
}

interface TodayStats {
    on_leave_today: number;
}

interface Scoreboard {
    pending: number;
    approved: number;
    completed: number;
    denied: number;
}

interface DayLeaveEntry {
    id: number;
    employee: string;
    photo: string | null;
    leave_type: string;
    type_code: string;
}

interface CalendarData {
    month: string;
    monthLabel: string;
    leavesByDate: Record<string, DayLeaveEntry[]>;
    holidays: Record<string, string>;
}

interface UpcomingLeave {
    id: number;
    employee: string;
    photo: string | null;
    leave_type: string;
    type_code: string;
    start_date: string;
    end_date: string;
}

type LeaveStatus = 'pending' | 'approved' | 'denied' | 'cancelled';

interface ActivityRow {
    id: number;
    employee: string;
    email: string;
    photo: string | null;
    employee_number: string | null;
    job_title: string | null;
    leave_type_id: number;
    leave_type: string;
    type_code: string;
    /** 'csc6' rows are reviewed on their own page (section 7), never in the modal or in bulk. */
    form_type: 'simple' | 'csc6';
    submit_date: string;
    start_date: string;
    end_date: string;
    days: number;
    reason: string | null;
    remarks: string | null;
    status: LeaveStatus;
}

interface Props {
    stats: TodayStats;
    scoreboard: Scoreboard;
    calendar: CalendarData;
    upcomingLeaves: UpcomingLeave[];
    activity: ActivityRow[];
    leaveTypes: LeaveTypeOption[];
    totalEmployees: number;
}

// ─── Constants ───────────────────────────────────────────────────────────────

const TYPE_COLORS: Record<string, { bar: string; label: string; dot: string }> =
    {
        VL: {
            bar: 'bg-green-500',
            label: 'text-green-700',
            dot: 'bg-green-500',
        },
        SL: { bar: 'bg-sky-400', label: 'text-sky-700', dot: 'bg-sky-400' },
        ML: { bar: 'bg-pink-400', label: 'text-pink-700', dot: 'bg-pink-400' },
        PAT: { bar: 'bg-blue-400', label: 'text-blue-700', dot: 'bg-blue-400' },
        SPL: {
            bar: 'bg-emerald-400',
            label: 'text-emerald-700',
            dot: 'bg-emerald-400',
        },
        OTH: {
            bar: 'bg-slate-400',
            label: 'text-slate-700',
            dot: 'bg-slate-400',
        },
        PL: {
            bar: 'bg-amber-400',
            label: 'text-amber-700',
            dot: 'bg-amber-400',
        },
        WL: {
            bar: 'bg-purple-400',
            label: 'text-purple-700',
            dot: 'bg-purple-400',
        },
        SOLO: {
            bar: 'bg-orange-400',
            label: 'text-orange-700',
            dot: 'bg-orange-400',
        },
        STUDY: {
            bar: 'bg-teal-400',
            label: 'text-teal-700',
            dot: 'bg-teal-400',
        },
        VAWC: { bar: 'bg-red-400', label: 'text-red-700', dot: 'bg-red-400' },
        RL: { bar: 'bg-lime-400', label: 'text-lime-700', dot: 'bg-lime-400' },
        SLW: {
            bar: 'bg-fuchsia-400',
            label: 'text-fuchsia-700',
            dot: 'bg-fuchsia-400',
        },
        CL: { bar: 'bg-cyan-400', label: 'text-cyan-700', dot: 'bg-cyan-400' },
        AL: { bar: 'bg-rose-400', label: 'text-rose-700', dot: 'bg-rose-400' },
        FL: {
            bar: 'bg-yellow-400',
            label: 'text-yellow-700',
            dot: 'bg-yellow-400',
        },
    };
const DEFAULT_COLOR = {
    bar: 'bg-gray-400',
    label: 'text-gray-700',
    dot: 'bg-gray-400',
};

const STATUS_BADGE: Record<string, string> = {
    pending: 'bg-amber-50 text-amber-600 border-amber-200',
    approved: 'bg-green-50 text-green-600 border-green-200',
    denied: 'bg-red-50 text-red-600 border-red-200',
    cancelled: 'bg-gray-100 text-gray-500 border-gray-200',
};

const STATUS_ICON: Record<string, React.ReactNode> = {
    pending: <Clock className="h-3 w-3" />,
    approved: <CheckCircle2 className="h-3 w-3" />,
    denied: <XCircle className="h-3 w-3" />,
    cancelled: <Ban className="h-3 w-3" />,
};

const STATUS_PILL: Record<string, string> = {
    approved: 'bg-green-600 text-white',
    denied: 'bg-red-500 text-white',
    cancelled: 'bg-gray-200 text-gray-600',
};

const STATUS_LABEL: Record<string, string> = {
    approved: 'Approved',
    denied: 'Denied',
    cancelled: 'Cancelled',
    pending: 'Pending',
};

const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 1800,
    timerProgressBar: true,
});

// ─── Helpers ─────────────────────────────────────────────────────────────────

function initials(name: string): string {
    const parts = name.trim().split(/\s+/);
    return ((parts[0]?.[0] ?? '') + (parts[1]?.[0] ?? '')).toUpperCase() || '?';
}

function fmtDate(dateStr: string): string {
    return new Date(dateStr + 'T00:00:00').toLocaleDateString('en-GB', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
}

function fmtDateShort(dateStr: string): string {
    return new Date(dateStr + 'T00:00:00').toLocaleDateString('en-GB', {
        day: 'numeric',
        month: 'short',
    });
}

function fmtPeriod(start: string, end: string): string {
    if (start === end) return fmtDate(start);
    const s = new Date(start + 'T00:00:00');
    const e = new Date(end + 'T00:00:00');
    const sameMonth =
        s.getMonth() === e.getMonth() && s.getFullYear() === e.getFullYear();
    if (sameMonth) {
        return `${s.getDate()}–${e.getDate()} ${e.toLocaleDateString('en-GB', { month: 'short' })} ${e.getFullYear()}`;
    }
    return `${fmtDateShort(start)} – ${fmtDate(end)}`;
}

function buildQuery(month: string): Record<string, string> {
    return { month };
}

function getMonthGrid(monthStr: string): (string | null)[] {
    const [year, month] = monthStr.split('-').map(Number);
    const firstDay = new Date(year, month - 1, 1);
    const daysInMonth = new Date(year, month, 0).getDate();
    const cells: (string | null)[] = [];
    for (let i = 0; i < firstDay.getDay(); i++) cells.push(null);
    for (let d = 1; d <= daysInMonth; d++) {
        cells.push(
            `${year}-${String(month).padStart(2, '0')}-${String(d).padStart(2, '0')}`,
        );
    }
    return cells;
}

function todayStr(): string {
    return new Date().toISOString().slice(0, 10);
}

// ─── Avatar ─────────────────────────────────────────────────────────────────

function Avatar({
    name,
    photo,
    className = 'h-9 w-9 text-[11px]',
}: {
    name: string;
    photo?: string | null;
    className?: string;
}) {
    if (photo) {
        return (
            <img
                src={`/storage/${photo}`}
                alt={name}
                className={`${className} shrink-0 rounded-full border border-gray-200 object-cover`}
            />
        );
    }
    return (
        <div
            className={`${className} flex shrink-0 items-center justify-center rounded-full bg-green-700 font-semibold text-white`}
        >
            {initials(name)}
        </div>
    );
}

// ─── Leave requests scoreboard ──────────────────────────────────────────────

function LeaveScoreboard({
    stats,
    scoreboard,
    totalEmployees,
}: {
    stats: TodayStats;
    scoreboard: Scoreboard;
    totalEmployees: number;
}) {
    const requestTotal =
        scoreboard.pending +
        scoreboard.approved +
        scoreboard.completed +
        scoreboard.denied;
    const requestTotalSafe = requestTotal || 1;
    const onLeavePct =
        totalEmployees > 0
            ? Math.round((stats.on_leave_today / totalEmployees) * 100)
            : 0;

    const tiles = [
        {
            key: 'on_leave_today',
            label: 'On Leave Today',
            value: stats.on_leave_today,
            pct: onLeavePct,
        },
        {
            key: 'pending',
            label: 'Pending',
            value: scoreboard.pending,
            pct: Math.round((scoreboard.pending / requestTotalSafe) * 100),
        },
        {
            key: 'approved',
            label: 'Approved',
            value: scoreboard.approved,
            pct: Math.round((scoreboard.approved / requestTotalSafe) * 100),
        },
        {
            key: 'completed',
            label: 'Completed',
            value: scoreboard.completed,
            pct: Math.round((scoreboard.completed / requestTotalSafe) * 100),
        },
        {
            key: 'denied',
            label: 'Denied',
            value: scoreboard.denied,
            pct: Math.round((scoreboard.denied / requestTotalSafe) * 100),
        },
    ];

    return (
        <section aria-label="Leave requests" className="space-y-2">
            <p className="text-sm text-gray-500">
                {requestTotal.toLocaleString()} leave requests in all
            </p>
            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                {tiles.map((t) => {
                    const waiting = t.key === 'pending' && t.value > 0;

                    return (
                        <div
                            key={t.key}
                            className={`flex min-w-0 flex-col rounded-lg border p-3 shadow-sm md:px-4 md:py-3.5 ${
                                waiting
                                    ? 'border-gold-200 bg-gold-50'
                                    : 'border-gray-200 bg-white'
                            }`}
                        >
                            <span className="text-sm font-bold text-gray-900">
                                {t.label}
                            </span>
                            <span
                                className={`mt-1 text-4xl leading-tight font-bold tabular-nums ${
                                    waiting ? 'text-gold-800' : 'text-gray-900'
                                }`}
                            >
                                {t.value.toLocaleString()}
                            </span>
                            <span
                                className={`text-sm ${waiting ? 'text-gold-800' : 'text-gray-500'}`}
                            >
                                {t.pct}%
                            </span>
                        </div>
                    );
                })}
            </div>
        </section>
    );
}

// ─── Day popover ────────────────────────────────────────────────────────────

const DAY_POPOVER_MAX = 5;

function DayPopover({
    date,
    entries,
    holidayName,
    align,
    onClose,
    innerRef,
}: {
    date: string;
    entries: DayLeaveEntry[];
    holidayName: string | null;
    align: 'left' | 'center' | 'right';
    onClose: () => void;
    innerRef: React.RefObject<HTMLDivElement | null>;
}) {
    const visible = entries.slice(0, DAY_POPOVER_MAX);
    const extra = entries.length - visible.length;
    const label = new Date(date + 'T00:00:00').toLocaleDateString('en-US', {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
    });

    // Anchor to whichever edge keeps the popover inside the card instead of
    // always centering, which overflows into neighboring cards near the sides.
    const position =
        align === 'left'
            ? 'left-0'
            : align === 'right'
              ? 'right-0'
              : 'left-1/2 -translate-x-1/2';

    return (
        <div
            ref={innerRef}
            className={`absolute top-full z-20 mt-1.5 ${position} w-56 rounded-lg border border-gray-200 bg-white p-3 text-left shadow-lg`}
            onClick={(e) => e.stopPropagation()}
        >
            <div className="mb-2 flex items-center justify-between">
                <p className="text-xs font-semibold text-gray-700">{label}</p>
                <button
                    type="button"
                    onClick={onClose}
                    className="cursor-pointer text-gray-400 transition hover:text-gray-600"
                >
                    <X className="h-3.5 w-3.5" />
                </button>
            </div>
            {holidayName && (
                <div className="mb-2 flex items-center gap-1.5 rounded-lg border border-orange-100 bg-orange-50 px-2 py-1.5">
                    <span className="h-1.5 w-1.5 shrink-0 rounded-full bg-orange-500" />
                    <p className="truncate text-xs font-medium text-orange-700">
                        {holidayName}
                    </p>
                </div>
            )}
            {entries.length > 0 && (
                <ul className="space-y-2">
                    {visible.map((e) => {
                        const color = TYPE_COLORS[e.type_code] ?? DEFAULT_COLOR;
                        return (
                            <li key={e.id} className="flex items-center gap-2">
                                <Avatar
                                    name={e.employee}
                                    photo={e.photo}
                                    className="h-6 w-6 text-[9px]"
                                />
                                <div className="min-w-0">
                                    <p className="truncate text-xs font-medium text-gray-800">
                                        {e.employee}
                                    </p>
                                    <p
                                        className={`truncate text-[10px] ${color.label}`}
                                    >
                                        {e.leave_type}
                                    </p>
                                </div>
                            </li>
                        );
                    })}
                </ul>
            )}
            {extra > 0 && (
                <p className="mt-2 text-[10px] text-gray-400">+{extra} more</p>
            )}
        </div>
    );
}

// ─── Month calendar ─────────────────────────────────────────────────────────

function MonthCalendar({
    calendar,
    onNavigate,
    isNavigating,
}: {
    calendar: CalendarData;
    onNavigate: (dir: 'prev' | 'next') => void;
    isNavigating: boolean;
}) {
    const cells = getMonthGrid(calendar.month);
    const today = todayStr();
    const [openDate, setOpenDate] = useState<string | null>(null);
    // Attached to whichever DayPopover is currently open (only one at a time),
    // so the outside-click check below is scoped to the popup itself — not the
    // whole calendar card — and closes it on any click that isn't inside it.
    const popoverRef = useRef<HTMLDivElement>(null);

    const [renderedMonth, setRenderedMonth] = useState(calendar.month);
    if (calendar.month !== renderedMonth) {
        setRenderedMonth(calendar.month);
        setOpenDate(null);
    }

    useEffect(() => {
        function onDocClick(e: MouseEvent) {
            if (
                popoverRef.current &&
                !popoverRef.current.contains(e.target as Node)
            ) {
                setOpenDate(null);
            }
        }
        document.addEventListener('mousedown', onDocClick);
        return () => document.removeEventListener('mousedown', onDocClick);
    }, []);

    return (
        <div className="flex flex-col rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
            <div className="mb-3 flex items-center justify-between">
                <p className="text-sm font-semibold text-gray-800">
                    {calendar.monthLabel}
                </p>
                <div className="flex items-center gap-1">
                    <button
                        disabled={isNavigating}
                        onClick={() => onNavigate('prev')}
                        className="flex h-6 w-6 cursor-pointer items-center justify-center rounded-md border border-gray-200 transition hover:bg-gray-50 disabled:cursor-default disabled:opacity-50"
                    >
                        <ChevronLeft className="h-3.5 w-3.5" />
                    </button>
                    <button
                        disabled={isNavigating}
                        onClick={() => onNavigate('next')}
                        className="flex h-6 w-6 cursor-pointer items-center justify-center rounded-md border border-gray-200 transition hover:bg-gray-50 disabled:cursor-default disabled:opacity-50"
                    >
                        <ChevronRight className="h-3.5 w-3.5" />
                    </button>
                </div>
            </div>
            <div className="grid grid-cols-7 gap-1.5 text-center sm:gap-2">
                {['S', 'M', 'T', 'W', 'T', 'F', 'S'].map((d, i) => (
                    <span
                        key={i}
                        className="text-[10px] font-semibold text-gray-400 sm:text-xs lg:text-sm"
                    >
                        {d}
                    </span>
                ))}
                {cells.map((date, i) => {
                    if (!date) return <span key={i} />;
                    const day = Number(date.slice(-2));
                    const isToday = date === today;
                    const entries = calendar.leavesByDate[date] ?? [];
                    const hasLeave = entries.length > 0;
                    const holidayName = calendar.holidays[date] ?? null;
                    const isHoliday = holidayName !== null;
                    const isClickable = hasLeave || isHoliday;
                    const isOpen = openDate === date;
                    const col = i % 7;
                    const isWeekend = col === 0 || col === 6;
                    const align =
                        col <= 1 ? 'left' : col >= 5 ? 'right' : 'center';
                    return (
                        <div
                            key={date}
                            className="relative flex flex-col items-center gap-0.5 py-0.5 sm:gap-1"
                        >
                            <button
                                type="button"
                                onClick={() =>
                                    isClickable &&
                                    setOpenDate(isOpen ? null : date)
                                }
                                aria-label={[
                                    String(day),
                                    holidayName,
                                    hasLeave
                                        ? `${entries.length} on leave`
                                        : null,
                                ]
                                    .filter(Boolean)
                                    .join(', ')}
                                className={`flex aspect-square w-full max-w-9 items-center justify-center rounded-full text-xs transition sm:max-w-10 sm:text-sm lg:max-w-11 xl:max-w-12 ${isToday ? 'bg-green-600 font-bold text-white' : isHoliday ? 'font-semibold text-orange-600' : 'text-gray-600'} ${isClickable && !isToday ? 'cursor-pointer hover:bg-gray-100' : isClickable ? 'cursor-pointer' : 'cursor-default'}`}
                            >
                                {day}
                            </button>
                            <span className="flex h-1.5 items-center gap-0.5 sm:h-2">
                                <span
                                    className={`h-1.5 w-1.5 rounded-full sm:h-2 sm:w-2 ${hasLeave && !isToday && !isWeekend ? 'bg-green-500' : 'bg-transparent'}`}
                                />
                                <span
                                    className={`h-1.5 w-1.5 rounded-full sm:h-2 sm:w-2 ${isHoliday && !isToday ? 'bg-orange-500' : 'bg-transparent'}`}
                                />
                            </span>
                            {isOpen && (
                                <DayPopover
                                    date={date}
                                    entries={entries}
                                    holidayName={holidayName}
                                    align={align}
                                    onClose={() => setOpenDate(null)}
                                    innerRef={popoverRef}
                                />
                            )}
                        </div>
                    );
                })}
            </div>
            <div className="mt-3 flex items-center gap-4 border-t border-gray-100 pt-3 text-xs text-gray-500">
                <span className="flex items-center gap-1.5">
                    <span className="h-1.5 w-1.5 rounded-full bg-green-500 sm:h-2 sm:w-2" />{' '}
                    On leave
                </span>
                <span className="flex items-center gap-1.5">
                    <span className="h-1.5 w-1.5 rounded-full bg-orange-500 sm:h-2 sm:w-2" />{' '}
                    Holiday
                </span>
                <span className="text-gray-400">— tap a date for details</span>
            </div>
        </div>
    );
}

// ─── Upcoming leaves ────────────────────────────────────────────────────────

function UpcomingLeavesCard({ items }: { items: UpcomingLeave[] }) {
    return (
        <div className="flex flex-col overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
            <div className="border-b border-gray-100 px-5 py-4">
                <p className="py-3 text-xs font-semibold tracking-wide text-gray-400 uppercase">
                    Employee Leaves
                </p>
            </div>
            <ul className="max-h-96 min-h-0 flex-1 divide-y divide-gray-50 overflow-y-auto">
                {items.length === 0 ? (
                    <li className="px-5 py-8 text-center text-xs text-gray-400 italic">
                        No upcoming leave.
                    </li>
                ) : (
                    items.map((it) => {
                        const color =
                            TYPE_COLORS[it.type_code] ?? DEFAULT_COLOR;
                        return (
                            <li
                                key={it.id}
                                className="flex items-center gap-3 px-5 py-2.5"
                            >
                                <Avatar name={it.employee} photo={it.photo} />
                                <div className="min-w-0 flex-1">
                                    <p className="truncate text-sm font-medium text-gray-800">
                                        {it.employee}
                                    </p>
                                    <p
                                        className={`truncate text-xs ${color.label}`}
                                    >
                                        {it.leave_type} ·{' '}
                                        {fmtPeriod(it.start_date, it.end_date)}
                                    </p>
                                </div>
                            </li>
                        );
                    })
                )}
            </ul>
        </div>
    );
}

// ─── Detail modal ───────────────────────────────────────────────────────────

function DetailModal({
    leave,
    onClose,
    onApprove,
    onDeny,
}: {
    leave: ActivityRow;
    onClose: () => void;
    onApprove: (id: number, remarks: string) => void;
    onDeny: (id: number, remarks: string) => void;
}) {
    const [remarks, setRemarks] = useState('');
    const [acting, setActing] = useState<'approve' | 'deny' | null>(null);
    const color = TYPE_COLORS[leave.type_code] ?? DEFAULT_COLOR;

    function handleApprove() {
        setActing('approve');
        onApprove(leave.id, remarks);
    }
    function handleDeny() {
        setActing('deny');
        onDeny(leave.id, remarks);
    }

    return (
        <div
            className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4"
            onClick={(e) => {
                if (e.target === e.currentTarget) onClose();
            }}
        >
            <div className="flex w-full max-w-md flex-col rounded-2xl bg-white shadow-2xl">
                <div className="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                    <div className="flex items-center gap-2">
                        <span
                            className={`h-2.5 w-2.5 shrink-0 rounded-full ${color.dot}`}
                        />
                        <h3 className="text-sm font-semibold text-green-800">
                            {leave.leave_type}
                        </h3>
                    </div>
                    <button
                        onClick={onClose}
                        className="cursor-pointer text-gray-400 transition hover:text-gray-600"
                    >
                        <X className="h-5 w-5" />
                    </button>
                </div>

                <div className="space-y-4 px-6 py-5">
                    <div className="flex items-center gap-3 rounded-xl border border-gray-100 bg-gray-50 p-3">
                        <Avatar
                            name={leave.employee}
                            photo={leave.photo}
                            className="h-9 w-9 text-sm"
                        />
                        <div className="min-w-0">
                            <p className="truncate text-sm font-semibold text-gray-800">
                                {leave.employee}
                            </p>
                            <p className="truncate text-xs text-gray-500">
                                {leave.job_title ?? leave.email}
                            </p>
                        </div>
                    </div>

                    <div className="grid grid-cols-3 gap-3 text-center">
                        <div className="rounded-xl border border-gray-100 bg-gray-50 p-3">
                            <p className="mb-0.5 text-[10px] tracking-wide text-gray-400 uppercase">
                                From
                            </p>
                            <p className="text-sm font-bold text-gray-800">
                                {fmtDateShort(leave.start_date)}
                            </p>
                        </div>
                        <div className="flex flex-col items-center justify-center rounded-xl border border-green-100 bg-green-50 p-3">
                            <p className="text-xl font-bold text-green-700">
                                {leave.days}
                            </p>
                            <p className="text-[10px] text-green-600">
                                day{leave.days === 1 ? '' : 's'}
                            </p>
                        </div>
                        <div className="rounded-xl border border-gray-100 bg-gray-50 p-3">
                            <p className="mb-0.5 text-[10px] tracking-wide text-gray-400 uppercase">
                                To
                            </p>
                            <p className="text-sm font-bold text-gray-800">
                                {fmtDateShort(leave.end_date)}
                            </p>
                        </div>
                    </div>

                    <div className="flex items-center gap-2">
                        <span
                            className={`inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold ${STATUS_BADGE[leave.status]}`}
                        >
                            {STATUS_ICON[leave.status]}
                            {STATUS_LABEL[leave.status]}
                        </span>
                        <span className="text-xs text-gray-400">
                            Filed: {fmtDate(leave.submit_date)}
                        </span>
                    </div>

                    {leave.reason && (
                        <div>
                            <p className="mb-1 text-xs font-semibold tracking-wide text-gray-400 uppercase">
                                Reason
                            </p>
                            <p className="text-sm leading-relaxed text-gray-700">
                                {leave.reason}
                            </p>
                        </div>
                    )}

                    {leave.remarks && (
                        <div className="rounded-xl border border-amber-100 bg-amber-50 px-4 py-3">
                            <p className="mb-0.5 text-xs font-semibold text-amber-600">
                                HR Remarks
                            </p>
                            <p className="text-sm text-amber-800">
                                {leave.remarks}
                            </p>
                        </div>
                    )}

                    {leave.status === 'pending' && (
                        <div>
                            <label className="mb-1 block text-xs font-medium text-gray-500">
                                Remarks{' '}
                                <span className="font-normal text-gray-400">
                                    (optional)
                                </span>
                            </label>
                            <textarea
                                value={remarks}
                                onChange={(e) => setRemarks(e.target.value)}
                                rows={2}
                                className="w-full resize-none rounded-lg border border-gray-200 px-3 py-2 text-sm outline-none focus:border-green-600 focus:ring-1 focus:ring-green-600"
                                placeholder="Add a note for the employee…"
                            />
                        </div>
                    )}
                </div>

                {leave.status === 'pending' && (
                    <div className="flex justify-end gap-2 border-t px-6 py-4">
                        <button
                            disabled={acting !== null}
                            onClick={handleDeny}
                            className="flex cursor-pointer items-center gap-1.5 rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-100 disabled:opacity-50"
                        >
                            <XCircle className="h-3.5 w-3.5" />
                            {acting === 'deny' ? 'Denying…' : 'Deny'}
                        </button>
                        <button
                            disabled={acting !== null}
                            onClick={handleApprove}
                            className="flex cursor-pointer items-center gap-1.5 rounded-lg bg-green-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-green-700 disabled:opacity-50"
                        >
                            <Check className="h-3.5 w-3.5" />
                            {acting === 'approve' ? 'Approving…' : 'Approve'}
                        </button>
                    </div>
                )}
            </div>
        </div>
    );
}

// ─── Main page ───────────────────────────────────────────────────────────────

export default function AdminLeaveIndex({
    stats,
    scoreboard,
    calendar,
    upcomingLeaves,
    activity,
    leaveTypes,
    totalEmployees,
}: Props) {
    const [search, setSearch] = useState('');
    const [typeId, setTypeId] = useState('');
    const [status, setStatus] = useState('');
    const [sort, setSort] = useState('newest');
    const [viewing, setViewing] = useState<ActivityRow | null>(null);
    const [selected, setSelected] = useState<number[]>([]);
    const [bulkBusy, setBulkBusy] = useState(false);
    const [isNavigatingMonth, setIsNavigatingMonth] = useState(false);

    // CSC Form 6 applications open their review page (section 7 has to be
    // filled there); Wellness Leave requests open the quick-review modal.
    function openRow(row: ActivityRow) {
        if (row.form_type === 'csc6') router.visit(review.url(row.id));
        else setViewing(row);
    }

    // Kept in local state (rather than read straight from the `calendar` prop)
    // so a `notif:leave-calendar-updated` broadcast — fired for every admin tab
    // whenever anyone approves or cancels an approved leave — can patch it live,
    // without an Inertia round-trip. Server-driven changes (month navigation,
    // any other full page visit) simply overwrite it via the effect below,
    // which stays authoritative.
    const [localCalendar, setLocalCalendar] = useState<CalendarData>(calendar);

    // Same idea as `localCalendar` above, but for the scoreboard tiles and the
    // activity table: kept in local state so a new submission or a review (by
    // this admin in another tab, or by a different admin altogether) can patch
    // them live via broadcasts, without an Inertia round-trip.
    const [localScoreboard, setLocalScoreboard] =
        useState<Scoreboard>(scoreboard);
    const [localActivity, setLocalActivity] = useState<ActivityRow[]>(activity);

    useEffect(() => {
        setLocalCalendar(calendar);
    }, [calendar]);

    useEffect(() => {
        setLocalScoreboard(scoreboard);
    }, [scoreboard]);

    useEffect(() => {
        setLocalActivity(activity);
    }, [activity]);

    useEffect(() => {
        function onLeaveCalendarUpdated(e: Event) {
            const { action, dates, entry } = (
                e as CustomEvent<{
                    action: 'added' | 'removed';
                    dates: string[];
                    entry: DayLeaveEntry;
                }>
            ).detail;

            setLocalCalendar((prev) => {
                const relevantDates = dates.filter((d) =>
                    d.startsWith(prev.month),
                );
                if (relevantDates.length === 0) return prev;

                const leavesByDate = { ...prev.leavesByDate };
                for (const date of relevantDates) {
                    const existing = leavesByDate[date] ?? [];
                    if (action === 'added') {
                        if (existing.some((entr) => entr.id === entry.id))
                            continue;
                        leavesByDate[date] = [...existing, entry];
                    } else {
                        leavesByDate[date] = existing.filter(
                            (entr) => entr.id !== entry.id,
                        );
                    }
                }
                return { ...prev, leavesByDate };
            });
        }
        window.addEventListener(
            'notif:leave-calendar-updated',
            onLeaveCalendarUpdated,
        );
        return () =>
            window.removeEventListener(
                'notif:leave-calendar-updated',
                onLeaveCalendarUpdated,
            );
    }, []);

    // New leave request submitted (any employee, any tab) — prepend to the
    // activity table and bump the pending tile.
    useEffect(() => {
        function onSubmitted(e: Event) {
            const row = (e as CustomEvent<ActivityRow>).detail;
            setLocalActivity((prev) =>
                prev.some((r) => r.id === row.id) ? prev : [row, ...prev],
            );
            setLocalScoreboard((prev) => ({
                ...prev,
                pending: prev.pending + 1,
            }));
        }
        window.addEventListener('notif:leave-request-submitted', onSubmitted);
        return () =>
            window.removeEventListener(
                'notif:leave-request-submitted',
                onSubmitted,
            );
    }, []);

    // A leave request was reviewed (by this admin or another) — patch its row's
    // status/remarks in place and move it out of the pending tile.
    useEffect(() => {
        function onReviewed(e: Event) {
            const {
                id,
                status: newStatus,
                remarks,
            } = (
                e as CustomEvent<{
                    id: number;
                    status: LeaveStatus;
                    remarks: string | null;
                }>
            ).detail;

            setLocalActivity((prev) =>
                prev.map((r) =>
                    r.id === id ? { ...r, status: newStatus, remarks } : r,
                ),
            );
            setLocalScoreboard((prev) => {
                const next = {
                    ...prev,
                    pending: Math.max(0, prev.pending - 1),
                };
                if (newStatus === 'approved') next.approved += 1;
                else if (newStatus === 'denied') next.denied += 1;
                return next;
            });
        }
        window.addEventListener(
            'notif:leave-request-reviewed-admin',
            onReviewed,
        );
        return () =>
            window.removeEventListener(
                'notif:leave-request-reviewed-admin',
                onReviewed,
            );
    }, []);

    // Employee cancelled their own request — flip its row to "cancelled" in
    // place (so it drops out of the pending tile and its Approve/Deny buttons
    // disappear), and if an admin is mid-review of that exact request, patch
    // the open modal too so it can't be approved/denied out from under the
    // employee. This is the guard the real-time wiring exists for.
    useEffect(() => {
        function onCancelled(e: Event) {
            const { id, previous_status, employee } = (
                e as CustomEvent<{
                    id: number;
                    previous_status: 'pending' | 'approved';
                    employee: string;
                }>
            ).detail;

            setLocalActivity((prev) =>
                prev.map((r) =>
                    r.id === id ? { ...r, status: 'cancelled' } : r,
                ),
            );
            setLocalScoreboard((prev) => {
                const next = { ...prev };
                if (previous_status === 'pending')
                    next.pending = Math.max(0, prev.pending - 1);
                else next.approved = Math.max(0, prev.approved - 1);
                return next;
            });

            setViewing((prev) => {
                if (!prev || prev.id !== id) return prev;
                Toast.fire({
                    icon: 'warning',
                    title: `${employee} just cancelled this request.`,
                });
                return { ...prev, status: 'cancelled' };
            });
        }
        window.addEventListener('notif:leave-request-cancelled', onCancelled);
        return () =>
            window.removeEventListener(
                'notif:leave-request-cancelled',
                onCancelled,
            );
    }, []);

    // Deep link from a "new leave request" notification: /admin/leave?highlight={id}
    // opens the review modal for that request straight away.
    useEffect(() => {
        const id = Number(
            new URLSearchParams(window.location.search).get('highlight'),
        );
        if (!id) return;
        const row = localActivity.find((r) => r.id === id);
        if (row) openRow(row);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    // Pure client-side search/filter/sort over the full `activity` list — same
    // instant, no-debounce, no-reload pattern as the employee registry and the
    // reference-data tables. `activity` already arrives newest-first from the
    // server, so "Newest first" needs no re-sort.
    const filteredActivity = localActivity.filter((row) => {
        const term = search.trim().toLowerCase();
        const matchesSearch =
            !term ||
            row.employee.toLowerCase().includes(term) ||
            (row.employee_number ?? '').toLowerCase().includes(term);
        const matchesType = !typeId || row.leave_type_id === Number(typeId);
        const matchesStatus = !status || row.status === status;
        return matchesSearch && matchesType && matchesStatus;
    });
    const sortedActivity = (() => {
        switch (sort) {
            case 'oldest':
                return [...filteredActivity].reverse();
            case 'duration':
                return [...filteredActivity].sort((a, b) => b.days - a.days);
            case 'name':
                return [...filteredActivity].sort((a, b) =>
                    a.employee.localeCompare(b.employee),
                );
            default:
                return filteredActivity;
        }
    })();

    function navigateMonth(direction: 'prev' | 'next') {
        const [year, month] = calendar.month.split('-').map(Number);
        const d = new Date(
            year,
            month - 1 + (direction === 'next' ? 1 : -1),
            1,
        );
        const newMonth = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
        router.get('/admin/leave', buildQuery(newMonth), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            // Only the calendar prop changes when switching months — everything else
            // on this page (scoreboard, activity table, etc.) is wrapped in a closure
            // on the backend, so Inertia skips those queries entirely for this request.
            only: ['calendar'],
            // Suppress the global top-loading bar; a small in-place spinner over just
            // the calendar (below) gives feedback without implying a full page reload.
            showProgress: false,
            onStart: () => setIsNavigatingMonth(true),
            onFinish: () => setIsNavigatingMonth(false),
        });
    }

    function handleApprove(id: number, remarks: string) {
        router.post(
            `/admin/leave/${id}/approve`,
            { remarks },
            { preserveScroll: true, onSuccess: () => setViewing(null) },
        );
    }
    function handleDeny(id: number, remarks: string) {
        router.post(
            `/admin/leave/${id}/deny`,
            { remarks },
            { preserveScroll: true, onSuccess: () => setViewing(null) },
        );
    }

    // Bulk approve/deny only covers Wellness Leave: a CSC Form 6 application
    // needs its section 7 filled on the review page (the server rejects it too).
    const pendingIdsVisible = sortedActivity
        .filter((r) => r.status === 'pending' && r.form_type !== 'csc6')
        .map((r) => r.id);
    const allPendingSelected =
        pendingIdsVisible.length > 0 &&
        pendingIdsVisible.every((id) => selected.includes(id));

    function toggleSelectAll() {
        setSelected(allPendingSelected ? [] : pendingIdsVisible);
    }
    function toggleRow(id: number) {
        setSelected((prev) =>
            prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id],
        );
    }

    async function bulkAct(action: 'approve' | 'deny') {
        setBulkBusy(true);
        for (const id of selected) {
            await new Promise<void>((resolve) => {
                router.post(
                    `/admin/leave/${id}/${action}`,
                    {},
                    {
                        preserveScroll: true,
                        preserveState: true,
                        onFinish: () => resolve(),
                    },
                );
            });
        }
        setSelected([]);
        setBulkBusy(false);
        Toast.fire({
            icon: 'success',
            title:
                action === 'approve'
                    ? 'Selected requests approved'
                    : 'Selected requests denied',
        });
    }

    return (
        <AppLayout
            title="Leave management"
            subtitle="See who's out today and review requests."
        >
            <Head title="Leave Management" />

            {viewing && (
                <DetailModal
                    leave={viewing}
                    onClose={() => setViewing(null)}
                    onApprove={handleApprove}
                    onDeny={handleDeny}
                />
            )}

            <PageBody>
                {/* Today's snapshot */}
                <LeaveScoreboard
                    stats={stats}
                    scoreboard={localScoreboard}
                    totalEmployees={totalEmployees}
                />

                {/* Calendar + upcoming */}
                <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <MonthCalendar
                        calendar={localCalendar}
                        onNavigate={navigateMonth}
                        isNavigating={isNavigatingMonth}
                    />
                    <UpcomingLeavesCard items={upcomingLeaves} />
                </div>

                {/* Leave activity */}
                <div className="rounded-lg border border-gray-200 bg-white shadow-sm">
                    <div className="flex flex-wrap items-center gap-3 border-b border-gray-100 px-5 py-4">
                        <p className="mr-auto flex items-center gap-2 text-sm font-semibold text-gray-800">
                            <CalendarDays className="h-4 w-4 text-green-700" />{' '}
                            Leave Activity
                        </p>

                        <div className="relative">
                            <Search className="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400" />
                            <input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Search employee, ID…"
                                className="w-48 rounded-lg border border-gray-200 py-2 pr-3 pl-9 text-sm outline-none focus:border-green-600 focus:ring-1 focus:ring-green-600"
                            />
                        </div>

                        <select
                            value={typeId}
                            onChange={(e) => setTypeId(e.target.value)}
                            className="rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm outline-none focus:border-green-600 focus:ring-1 focus:ring-green-600"
                        >
                            <option value="">All Types</option>
                            {leaveTypes.map((t) => (
                                <option key={t.id} value={t.id}>
                                    {t.name}
                                </option>
                            ))}
                        </select>

                        <select
                            value={status}
                            onChange={(e) => setStatus(e.target.value)}
                            className="rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm outline-none focus:border-green-600 focus:ring-1 focus:ring-green-600"
                        >
                            <option value="">All Statuses</option>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="denied">Denied</option>
                        </select>

                        <select
                            value={sort}
                            onChange={(e) => setSort(e.target.value)}
                            className="rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm outline-none focus:border-green-600 focus:ring-1 focus:ring-green-600"
                        >
                            <option value="newest">Newest first</option>
                            <option value="oldest">Oldest first</option>
                            <option value="duration">Longest duration</option>
                            <option value="name">Name (A–Z)</option>
                        </select>
                    </div>

                    {selected.length > 0 && (
                        <div className="flex items-center justify-between border-b border-green-100 bg-green-50 px-5 py-2.5">
                            <p className="text-sm font-medium text-green-800">
                                {selected.length} request
                                {selected.length === 1 ? '' : 's'} selected
                            </p>
                            <div className="flex gap-2">
                                <button
                                    disabled={bulkBusy}
                                    onClick={() => bulkAct('deny')}
                                    className="cursor-pointer rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-semibold text-red-600 transition hover:bg-red-50 disabled:opacity-50"
                                >
                                    Deny selected
                                </button>
                                <button
                                    disabled={bulkBusy}
                                    onClick={() => bulkAct('approve')}
                                    className="cursor-pointer rounded-lg bg-green-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-green-700 disabled:opacity-50"
                                >
                                    {bulkBusy ? 'Working…' : 'Approve selected'}
                                </button>
                            </div>
                        </div>
                    )}

                    <div className="max-h-72 overflow-x-auto overflow-y-auto">
                        <table className="w-full text-sm">
                            <thead className="sticky top-0 z-10 bg-white">
                                <tr className="border-b border-gray-100 text-left text-[11px] tracking-wide text-gray-400 uppercase">
                                    <th className="w-8 py-2.5 pr-2 pl-5 font-semibold">
                                        <input
                                            type="checkbox"
                                            checked={allPendingSelected}
                                            onChange={toggleSelectAll}
                                            disabled={
                                                pendingIdsVisible.length === 0
                                            }
                                            className="h-3.5 w-3.5 cursor-pointer rounded border-gray-300 text-green-600 focus:ring-green-500 disabled:opacity-30"
                                        />
                                    </th>
                                    <th className="px-3 py-2.5 font-semibold">
                                        Name
                                    </th>
                                    <th className="px-3 py-2.5 font-semibold">
                                        Job Title
                                    </th>
                                    <th className="px-3 py-2.5 font-semibold">
                                        Type
                                    </th>
                                    <th className="px-3 py-2.5 font-semibold">
                                        Submit Date
                                    </th>
                                    <th className="px-3 py-2.5 font-semibold">
                                        Period
                                    </th>
                                    <th className="px-3 py-2.5 font-semibold">
                                        Duration
                                    </th>
                                    <th className="px-3 py-2.5 font-semibold">
                                        Reason
                                    </th>
                                    <th className="px-5 py-2.5 text-right font-semibold">
                                        Status
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {sortedActivity.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={9}
                                            className="px-5 py-12 text-center text-sm text-gray-400 italic"
                                        >
                                            No leave requests match these
                                            filters.
                                        </td>
                                    </tr>
                                ) : (
                                    sortedActivity.map((row) => {
                                        const color =
                                            TYPE_COLORS[row.type_code] ??
                                            DEFAULT_COLOR;
                                        const isPending =
                                            row.status === 'pending';
                                        return (
                                            <tr
                                                key={row.id}
                                                className={`border-t border-gray-50 transition-colors hover:bg-gray-50/60 ${selected.includes(row.id) ? 'bg-green-50/40' : ''}`}
                                            >
                                                <td className="py-2.5 pr-2 pl-5">
                                                    <input
                                                        type="checkbox"
                                                        checked={selected.includes(
                                                            row.id,
                                                        )}
                                                        onChange={() =>
                                                            toggleRow(row.id)
                                                        }
                                                        disabled={
                                                            !isPending ||
                                                            row.form_type ===
                                                                'csc6'
                                                        }
                                                        title={
                                                            row.form_type ===
                                                            'csc6'
                                                                ? 'Review this Application for Leave on its own page'
                                                                : undefined
                                                        }
                                                        className="h-3.5 w-3.5 cursor-pointer rounded border-gray-300 text-green-600 focus:ring-green-500 disabled:opacity-20"
                                                    />
                                                </td>
                                                <td
                                                    className="cursor-pointer px-3 py-2.5"
                                                    onClick={() => openRow(row)}
                                                >
                                                    <div className="flex items-center gap-2.5">
                                                        <Avatar
                                                            name={row.employee}
                                                            photo={row.photo}
                                                            className="h-8 w-8 text-[10px]"
                                                        />
                                                        <div className="min-w-0">
                                                            <p className="truncate font-medium text-gray-800">
                                                                {row.employee}
                                                            </p>
                                                            {row.employee_number && (
                                                                <p className="text-[11px] text-gray-400">
                                                                    {
                                                                        row.employee_number
                                                                    }
                                                                </p>
                                                            )}
                                                        </div>
                                                    </div>
                                                </td>
                                                <td
                                                    className="cursor-pointer px-3 py-2.5 whitespace-nowrap text-gray-500"
                                                    onClick={() => openRow(row)}
                                                >
                                                    {row.job_title ?? '—'}
                                                </td>
                                                <td
                                                    className="cursor-pointer px-3 py-2.5 whitespace-nowrap"
                                                    onClick={() => openRow(row)}
                                                >
                                                    <span
                                                        className={`inline-flex items-center gap-1.5 text-xs font-medium ${color.label}`}
                                                    >
                                                        <span
                                                            className={`h-2 w-2 rounded-full ${color.dot}`}
                                                        />
                                                        {row.leave_type}
                                                    </span>
                                                </td>
                                                <td
                                                    className="cursor-pointer px-3 py-2.5 whitespace-nowrap text-gray-500"
                                                    onClick={() => openRow(row)}
                                                >
                                                    {fmtDate(row.submit_date)}
                                                </td>
                                                <td
                                                    className="cursor-pointer px-3 py-2.5 whitespace-nowrap text-gray-500"
                                                    onClick={() => openRow(row)}
                                                >
                                                    {fmtPeriod(
                                                        row.start_date,
                                                        row.end_date,
                                                    )}
                                                </td>
                                                <td
                                                    className="cursor-pointer px-3 py-2.5 whitespace-nowrap text-gray-500"
                                                    onClick={() => openRow(row)}
                                                >
                                                    {row.days} Day
                                                    {row.days === 1 ? '' : 's'}
                                                </td>
                                                <td
                                                    className="max-w-40 cursor-pointer truncate px-3 py-2.5 text-gray-500"
                                                    onClick={() => openRow(row)}
                                                >
                                                    {row.reason ?? '—'}
                                                </td>
                                                <td className="px-5 py-2.5">
                                                    {isPending &&
                                                    row.form_type === 'csc6' ? (
                                                        <div className="flex justify-end">
                                                            <button
                                                                onClick={() =>
                                                                    openRow(row)
                                                                }
                                                                title="Review the Application for Leave and fill section 7"
                                                                className="flex cursor-pointer items-center gap-1 rounded-full border border-green-300 bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-700 transition hover:bg-green-600 hover:text-white"
                                                            >
                                                                <FileText className="h-3 w-3" />{' '}
                                                                Review form
                                                            </button>
                                                        </div>
                                                    ) : isPending ? (
                                                        <div className="flex items-center justify-end gap-1.5">
                                                            <button
                                                                onClick={() =>
                                                                    openRow(row)
                                                                }
                                                                title="Review to deny"
                                                                className="flex h-6 w-6 cursor-pointer items-center justify-center rounded-full border border-red-200 bg-white text-red-500 transition hover:bg-red-500 hover:text-white"
                                                            >
                                                                <X className="h-3.5 w-3.5" />
                                                            </button>
                                                            <button
                                                                onClick={() =>
                                                                    openRow(row)
                                                                }
                                                                title="Review to approve"
                                                                className="flex cursor-pointer items-center gap-1 rounded-full border border-green-300 bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-700 transition hover:bg-green-600 hover:text-white"
                                                            >
                                                                <Check className="h-3 w-3" />{' '}
                                                                Approve
                                                            </button>
                                                        </div>
                                                    ) : (
                                                        <div className="flex justify-end">
                                                            <span
                                                                className={`rounded-full px-2.5 py-1 text-xs font-semibold ${STATUS_PILL[row.status]}`}
                                                            >
                                                                {
                                                                    STATUS_LABEL[
                                                                        row
                                                                            .status
                                                                    ]
                                                                }
                                                            </span>
                                                        </div>
                                                    )}
                                                </td>
                                            </tr>
                                        );
                                    })
                                )}
                            </tbody>
                        </table>
                    </div>

                    {sortedActivity.length > 0 && (
                        <div className="border-t border-gray-100 px-5 py-3.5 text-sm text-gray-500">
                            <p>
                                {sortedActivity.length} request
                                {sortedActivity.length === 1 ? '' : 's'}
                            </p>
                        </div>
                    )}
                </div>
            </PageBody>
        </AppLayout>
    );
}
