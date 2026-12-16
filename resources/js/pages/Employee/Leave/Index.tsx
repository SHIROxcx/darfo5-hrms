import { Head, router } from '@inertiajs/react';
import {
    Calendar,
    Clock,
    CheckCircle2,
    XCircle,
    Plus,
    X,
    Edit2,
    Ban,
    FileText,
    AlertCircle,
    Download,
    HeartPulse,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import Swal from 'sweetalert2';
import {
    CalendarPicker,
    countWorkingDays,
    fmt,
} from '@/components/leave/calendar-picker';
import AppLayout from '@/layouts/app-layout';
import { apply, pdf } from '@/routes/leave';
import { edit as editApplication } from '@/routes/leave/apply';

// ─── Types ───────────────────────────────────────────────────────────────────

interface LeaveRequest {
    id: number;
    /** 'csc6' = CSC Form 6 (Application for Leave); 'simple' = Wellness Leave modal. */
    form_type: 'simple' | 'csc6';
    leave_type: string;
    type_code: string;
    start_date: string;
    end_date: string;
    days: number;
    reason: string | null;
    status: 'pending' | 'approved' | 'denied' | 'cancelled';
    remarks: string | null;
    created_at: string;
}

interface LeaveCredit {
    leave_type: string;
    type_code: string;
    total: number;
    used: number;
    pending: number;
    available: number;
}

interface LeaveType {
    id: number;
    name: string;
    code: string;
}

interface Props {
    requests: LeaveRequest[];
    credits: LeaveCredit[];
    leaveTypes: LeaveType[];
    stats: { pending: number; approved: number; denied: number };
    year: number;
    /** Permanent employees file CSC Form 6. The server enforces this too. */
    canFileCscForm: boolean;
}

// ─── Constants ───────────────────────────────────────────────────────────────

const TYPE_COLORS: Record<string, string> = {
    VL: 'bg-amber-400',
    SL: 'bg-sky-400',
    ML: 'bg-pink-400',
    PAT: 'bg-blue-400',
    PL: 'bg-indigo-400',
    WL: 'bg-purple-400',
    SPL: 'bg-emerald-400',
    SOLO: 'bg-orange-400',
    STUDY: 'bg-teal-400',
    VAWC: 'bg-red-500',
    RL: 'bg-lime-400',
    SLW: 'bg-fuchsia-400',
    CL: 'bg-cyan-400',
    AL: 'bg-rose-400',
    FL: 'bg-yellow-400',
    OTH: 'bg-slate-400',
};

const STATUS_STYLE: Record<string, string> = {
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

// ─── Leave Request Modal ───────────────────────────────────────────────────────

interface ModalProps {
    leaveTypes: LeaveType[];
    editing?: LeaveRequest;
    onClose: () => void;
}

function LeaveModal({ leaveTypes, editing, onClose }: ModalProps) {
    const isEdit = !!editing;

    const [typeId, setTypeId] = useState<string>(
        editing ? String(editing.leave_type) : '',
    );
    const [startDate, setStartDate] = useState(editing?.start_date ?? '');
    const [endDate, setEndDate] = useState(editing?.end_date ?? '');
    const [reason, setReason] = useState(editing?.reason ?? '');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [saving, setSaving] = useState(false);

    // Find leave type id for editing
    const editTypeId = editing
        ? (leaveTypes.find((t) => t.name === editing.leave_type)?.id ?? '')
        : '';
    // The modal only files Wellness Leave (every CSC leave type goes through
    // the Application for Leave form), so a single option is pre-selected.
    const [leaveTypeId, setLeaveTypeId] = useState<string>(
        editTypeId
            ? String(editTypeId)
            : leaveTypes.length === 1
              ? String(leaveTypes[0].id)
              : '',
    );

    const workingDays = countWorkingDays(startDate, endDate);
    const selectedType = leaveTypes.find((t) => String(t.id) === leaveTypeId);
    const isWellness = selectedType?.code === 'WL';

    function validate() {
        const e: Record<string, string> = {};
        if (!leaveTypeId) e.leave_type_id = 'Please select a leave type.';
        if (!startDate) e.start_date = 'Start date is required.';
        if (!endDate) e.end_date = 'End date is required.';
        if (workingDays < 1) e.days = 'Please select at least 1 working day.';
        // Mirrors LeaveService's server-side rule so the employee sees this
        // instantly instead of after a round trip — the server still enforces
        // it authoritatively (along with the holiday-adjacency rule, which
        // needs the admin-managed holiday calendar to check and so can only
        // be validated server-side).
        else if (isWellness && workingDays > 3)
            e.days =
                'Wellness Leave is limited to a maximum of 3 consecutive days.';
        return e;
    }

    function handleSubmit() {
        const e = validate();
        if (Object.keys(e).length) {
            setErrors(e);
            return;
        }
        setSaving(true);

        const payload = {
            leave_type_id: leaveTypeId,
            start_date: startDate,
            end_date: endDate,
            reason,
        };

        if (isEdit) {
            router.put(`/my-leave/${editing!.id}`, payload, {
                preserveScroll: true,
                onSuccess: onClose,
                onError: (errs) => {
                    setErrors(errs as Record<string, string>);
                    setSaving(false);
                },
            });
        } else {
            router.post('/my-leave', payload, {
                preserveScroll: true,
                onSuccess: onClose,
                onError: (errs) => {
                    setErrors(errs as Record<string, string>);
                    setSaving(false);
                },
            });
        }
    }

    const inputCls =
        'w-full rounded-lg border border-gray-200 px-3 py-2 text-sm outline-none focus:border-green-600 focus:ring-1 focus:ring-green-600';

    return (
        <div
            className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4"
            onClick={(e) => {
                if (e.target === e.currentTarget) onClose();
            }}
        >
            <div className="flex max-h-[96vh] w-full max-w-lg flex-col rounded-2xl bg-white shadow-2xl">
                <div className="flex shrink-0 items-center justify-between border-b border-gray-100 px-6 py-4">
                    <h3 className="flex items-center gap-2 text-sm font-semibold text-green-800">
                        <Calendar className="h-4 w-4" />
                        {isEdit
                            ? 'Edit Wellness Leave Request'
                            : 'Wellness Leave Application'}
                    </h3>
                    <button
                        onClick={onClose}
                        className="cursor-pointer text-gray-400 transition hover:text-gray-600"
                    >
                        <X className="h-5 w-5" />
                    </button>
                </div>

                <div className="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                    {/* Leave type */}
                    <div>
                        <label className="mb-1 block text-xs font-medium text-gray-500">
                            Leave Type
                        </label>
                        <select
                            value={leaveTypeId}
                            onChange={(e) => {
                                setLeaveTypeId(e.target.value);
                                setErrors((p) => ({ ...p, leave_type_id: '' }));
                            }}
                            className={inputCls}
                        >
                            <option value="">Select leave type</option>
                            {leaveTypes.map((t) => (
                                <option key={t.id} value={t.id}>
                                    {t.name} ({t.code})
                                </option>
                            ))}
                        </select>
                        {errors.leave_type_id && (
                            <p className="mt-1 text-xs text-red-500">
                                {errors.leave_type_id}
                            </p>
                        )}
                        {isWellness && (
                            <p className="mt-1 text-xs text-gray-400">
                                Max 3 consecutive days, and can't start or end
                                right before or after a holiday.
                            </p>
                        )}
                    </div>

                    {/* Calendar */}
                    <div className="rounded-xl border border-gray-200 p-4">
                        <CalendarPicker
                            startDate={startDate}
                            endDate={endDate}
                            onSelect={(s, e) => {
                                setStartDate(s);
                                setEndDate(e);
                                setErrors((p) => ({
                                    ...p,
                                    start_date: '',
                                    end_date: '',
                                    days: '',
                                }));
                            }}
                        />
                    </div>

                    {/* Summary */}
                    {startDate && endDate && (
                        <div
                            className={`flex items-center gap-3 rounded-xl px-4 py-3 ${workingDays > 0 ? 'border border-green-100 bg-green-50' : 'border border-red-100 bg-red-50'}`}
                        >
                            <Calendar
                                className={`h-5 w-5 shrink-0 ${workingDays > 0 ? 'text-green-600' : 'text-red-400'}`}
                            />
                            <div>
                                <p
                                    className={`text-sm font-bold ${workingDays > 0 ? 'text-green-700' : 'text-red-600'}`}
                                >
                                    {workingDays} working day
                                    {workingDays !== 1 ? 's' : ''}
                                </p>
                                <p className="text-xs text-gray-500">
                                    {fmt(startDate, {
                                        month: 'long',
                                        day: 'numeric',
                                    })}{' '}
                                    →{' '}
                                    {endDate
                                        ? fmt(endDate, {
                                              month: 'long',
                                              day: 'numeric',
                                              year: 'numeric',
                                          })
                                        : '—'}
                                </p>
                            </div>
                        </div>
                    )}
                    {errors.days && (
                        <p className="text-xs text-red-500">{errors.days}</p>
                    )}

                    {/* Reason */}
                    <div>
                        <label className="mb-1 block text-xs font-medium text-gray-500">
                            Reason{' '}
                            <span className="font-normal text-gray-400">
                                (optional)
                            </span>
                        </label>
                        <textarea
                            value={reason}
                            onChange={(e) => setReason(e.target.value)}
                            rows={3}
                            className={`${inputCls} resize-none`}
                            placeholder="Briefly describe the reason for your leave…"
                        />
                    </div>

                    {errors.days && (
                        <div className="flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2">
                            <AlertCircle className="mt-0.5 h-4 w-4 shrink-0 text-red-500" />
                            <p className="text-xs text-red-600">
                                {errors.days}
                            </p>
                        </div>
                    )}
                </div>

                <div className="flex shrink-0 justify-end gap-2 border-t px-6 py-4">
                    <button
                        onClick={onClose}
                        className="cursor-pointer rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-50"
                    >
                        Cancel
                    </button>
                    <button
                        onClick={handleSubmit}
                        disabled={saving}
                        className="flex cursor-pointer items-center gap-2 rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-green-700 disabled:opacity-60"
                    >
                        {saving ? (
                            <>
                                <svg
                                    className="h-4 w-4 animate-spin"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                >
                                    <circle
                                        className="opacity-25"
                                        cx="12"
                                        cy="12"
                                        r="10"
                                        stroke="currentColor"
                                        strokeWidth="4"
                                    />
                                    <path
                                        className="opacity-75"
                                        fill="currentColor"
                                        d="M4 12a8 8 0 018-8v8H4z"
                                    />
                                </svg>
                                {isEdit ? 'Saving…' : 'Submitting…'}
                            </>
                        ) : isEdit ? (
                            'Save Changes'
                        ) : (
                            'Submit Request'
                        )}
                    </button>
                </div>
            </div>
        </div>
    );
}

// ─── Credit Bar ───────────────────────────────────────────────────────────────

function CreditBar({ credit }: { credit: LeaveCredit }) {
    const color = TYPE_COLORS[credit.type_code] ?? 'bg-gray-400';
    const usedPct =
        credit.total > 0
            ? Math.min(100, (credit.used / credit.total) * 100)
            : 0;
    const pendingPct =
        credit.total > 0
            ? Math.min(100 - usedPct, (credit.pending / credit.total) * 100)
            : 0;

    return (
        <div className="rounded-xl border border-gray-200 bg-white p-3">
            <div className="mb-1.5 flex items-center justify-between">
                <div className="flex items-center gap-1.5">
                    <span className={`h-2 w-2 rounded-full ${color}`} />
                    <span className="text-xs font-semibold text-gray-700">
                        {credit.leave_type}
                    </span>
                </div>
                <span className="text-xs font-bold text-green-700">
                    {credit.available}{' '}
                    <span className="font-normal text-gray-400">
                        / {credit.total}
                    </span>
                </span>
            </div>
            {/* Bar */}
            <div className="flex h-1.5 overflow-hidden rounded-full bg-gray-100">
                <div
                    className={`h-full ${color} transition-all`}
                    style={{ width: `${usedPct}%` }}
                />
                <div
                    className="h-full bg-amber-300 transition-all"
                    style={{ width: `${pendingPct}%` }}
                />
            </div>
            <div className="mt-1 flex gap-3">
                <span className="text-[10px] text-gray-400">
                    Used: <strong>{credit.used}</strong>
                </span>
                {credit.pending > 0 && (
                    <span className="text-[10px] text-amber-500">
                        Pending: <strong>{credit.pending}</strong>
                    </span>
                )}
            </div>
        </div>
    );
}

// ─── Main Page ────────────────────────────────────────────────────────────────

export default function EmployeeLeaveIndex({
    requests,
    credits,
    leaveTypes,
    stats,
    year,
    canFileCscForm,
}: Props) {
    const [showModal, setShowModal] = useState(false);
    const [editing, setEditing] = useState<LeaveRequest | undefined>(undefined);
    const [filter, setFilter] = useState<string>('all');

    // Kept in local state (rather than read straight from the `requests`/`credits`
    // props) so a `notif:leave-request-reviewed` broadcast — fired the instant an
    // admin approves/denies one of this employee's requests — can patch the
    // status badge, remarks and credit bar live, without an Inertia round-trip.
    // Server-driven changes (any full page visit) simply overwrite it via the
    // effects below, which stay authoritative.
    const [localRequests, setLocalRequests] =
        useState<LeaveRequest[]>(requests);
    const [localCredits, setLocalCredits] = useState<LeaveCredit[]>(credits);

    useEffect(() => {
        setLocalRequests(requests);
    }, [requests]);
    useEffect(() => {
        setLocalCredits(credits);
    }, [credits]);

    useEffect(() => {
        function onLeaveReviewed(e: Event) {
            const { request, credit } = (
                e as CustomEvent<{
                    request: {
                        id: number;
                        status: LeaveRequest['status'];
                        remarks: string | null;
                        leave_type: string;
                        type_code: string;
                    };
                    // null for leave types that don't track credits
                    credit: LeaveCredit | null;
                }>
            ).detail;

            setLocalRequests((prev) =>
                prev.map((r) =>
                    r.id === request.id
                        ? {
                              ...r,
                              status: request.status,
                              remarks: request.remarks,
                          }
                        : r,
                ),
            );
            if (!credit) return;
            setLocalCredits((prev) =>
                prev.some((c) => c.type_code === credit.type_code)
                    ? prev.map((c) =>
                          c.type_code === credit.type_code ? credit : c,
                      )
                    : [...prev, credit],
            );
        }
        window.addEventListener(
            'notif:leave-request-reviewed',
            onLeaveReviewed,
        );
        return () =>
            window.removeEventListener(
                'notif:leave-request-reviewed',
                onLeaveReviewed,
            );
    }, []);

    const filtered =
        filter === 'all'
            ? localRequests
            : localRequests.filter((r) => r.status === filter);

    // Permanent employees apply on CSC Form 6 (a full page); everyone else
    // (JO/COS/Pakyaw) files Wellness Leave in the modal.
    function openCreate() {
        if (canFileCscForm) {
            router.visit(apply().url);
            return;
        }
        openWellness();
    }
    function openWellness() {
        setEditing(undefined);
        setShowModal(true);
    }
    function openEdit(req: LeaveRequest) {
        if (req.form_type === 'csc6') {
            router.visit(editApplication.url(req.id));
            return;
        }
        setEditing(req);
        setShowModal(true);
    }

    function handleCancel(req: LeaveRequest) {
        Swal.fire({
            title: 'Cancel Leave Request?',
            html: `Cancel your <strong>${req.leave_type}</strong> request (${fmt(req.start_date, { month: 'short', day: 'numeric' })} – ${fmt(req.end_date, { month: 'short', day: 'numeric' })})?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#16a34a',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, cancel it',
        }).then((result) => {
            if (result.isConfirmed) {
                router.post(
                    `/my-leave/${req.id}/cancel`,
                    {},
                    { preserveScroll: true },
                );
            }
        });
    }

    return (
        <AppLayout>
            <Head title="My Leave" />

            {showModal && (
                <LeaveModal
                    leaveTypes={leaveTypes}
                    editing={editing}
                    onClose={() => {
                        setShowModal(false);
                        setEditing(undefined);
                    }}
                />
            )}

            <div className="w-full px-4 py-6 sm:px-6 lg:px-8">
                {/* Header */}
                <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-bold text-green-700">
                            My Leave — {year}
                        </h1>
                        <p className="mt-0.5 text-sm text-gray-500">
                            Manage your leave requests and track your credits
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <button
                            onClick={openCreate}
                            className="flex cursor-pointer items-center gap-2 rounded-xl bg-green-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-green-700"
                        >
                            <Plus className="h-4 w-4" />
                            Apply for Leave
                        </button>
                        {canFileCscForm && (
                            <button
                                onClick={openWellness}
                                className="flex cursor-pointer items-center gap-2 rounded-xl border border-green-600 bg-white px-4 py-2.5 text-sm font-semibold text-green-700 shadow-sm transition hover:bg-green-50"
                            >
                                <HeartPulse className="h-4 w-4" />
                                Wellness Leave
                            </button>
                        )}
                        <button className="flex cursor-pointer items-center gap-2 rounded-xl bg-green-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-green-700">
                            <Download className="h-4 w-4" />
                            Download Leave History
                        </button>
                    </div>
                </div>

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-4">
                    {/* Left — Requests */}
                    <div className="space-y-4 lg:col-span-3">
                        {/* Stat chips */}
                        {/* <div className="grid grid-cols-3 gap-4">
                            {[
                                { label: 'Pending',  val: stats.pending,  icon: <Clock className="h-6 w-6" /> },
                                { label: 'Approved', val: stats.approved, icon: <CheckCircle2 className="h-6 w-6" /> },
                                { label: 'Denied',   val: stats.denied,   icon: <XCircle className="h-6 w-6" /> },
                            ].map(s => (
                                <div key={s.label} className="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 flex items-center gap-4">
                                    <div className="h-12 w-12 rounded-full flex items-center justify-center shrink-0 border border-green-200 bg-green-50 text-green-600">
                                        {s.icon}
                                    </div>
                                    <div>
                                        <p className="text-2xl font-bold text-gray-900">{s.val}</p>
                                        <p className="text-sm text-gray-500">{s.label}</p>
                                    </div>
                                </div>
                            ))}
                        </div> */}

                        {/* Filter tabs */}
                        <div className="flex gap-1 rounded-xl bg-gray-100 p-1">
                            {[
                                'all',
                                'pending',
                                'approved',
                                'denied',
                                'cancelled',
                            ].map((f) => (
                                <button
                                    key={f}
                                    onClick={() => setFilter(f)}
                                    className={`flex-1 cursor-pointer rounded-lg py-1.5 text-xs font-medium capitalize transition ${filter === f ? 'bg-white text-green-700 shadow-sm' : 'text-gray-500 hover:text-gray-700'}`}
                                >
                                    {f}
                                </button>
                            ))}
                        </div>

                        {/* Requests list */}
                        <div className="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                            {filtered.length === 0 ? (
                                <div className="flex flex-col items-center justify-center gap-2 py-14 text-gray-400">
                                    <FileText className="h-8 w-8 opacity-30" />
                                    <p className="text-sm italic">
                                        No {filter !== 'all' ? filter : ''}{' '}
                                        leave requests.
                                    </p>
                                    {filter === 'all' && (
                                        <button
                                            onClick={openCreate}
                                            className="mt-2 flex cursor-pointer items-center gap-1 text-xs font-semibold text-green-600 hover:underline"
                                        >
                                            Apply for your first leave
                                        </button>
                                    )}
                                </div>
                            ) : (
                                <ul>
                                    {filtered.map((req) => {
                                        const color =
                                            TYPE_COLORS[req.type_code] ??
                                            'bg-gray-400';
                                        return (
                                            <li
                                                key={req.id}
                                                className="group flex items-start gap-3 border-b border-gray-100 px-5 py-4 transition last:border-0 hover:bg-gray-50/50"
                                            >
                                                {/* Color stripe */}
                                                <div
                                                    className={`mt-1 h-10 w-1 shrink-0 rounded-full ${color}`}
                                                />

                                                <div className="min-w-0 flex-1">
                                                    <div className="flex items-start justify-between gap-2">
                                                        <div>
                                                            <p className="text-sm font-semibold text-gray-800">
                                                                {req.leave_type}
                                                            </p>
                                                            <p className="mt-0.5 text-xs text-gray-500">
                                                                {fmt(
                                                                    req.start_date,
                                                                    {
                                                                        month: 'short',
                                                                        day: 'numeric',
                                                                    },
                                                                )}{' '}
                                                                –{' '}
                                                                {fmt(
                                                                    req.end_date,
                                                                    {
                                                                        month: 'short',
                                                                        day: 'numeric',
                                                                        year: 'numeric',
                                                                    },
                                                                )}
                                                                <span className="mx-1.5 text-gray-300">
                                                                    ·
                                                                </span>
                                                                <strong>
                                                                    {req.days}
                                                                </strong>{' '}
                                                                working days
                                                            </p>
                                                        </div>
                                                        <span
                                                            className={`inline-flex shrink-0 items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-semibold ${STATUS_STYLE[req.status]}`}
                                                        >
                                                            {
                                                                STATUS_ICON[
                                                                    req.status
                                                                ]
                                                            }
                                                            {req.status
                                                                .charAt(0)
                                                                .toUpperCase() +
                                                                req.status.slice(
                                                                    1,
                                                                )}
                                                        </span>
                                                    </div>
                                                    {req.reason && (
                                                        <p className="mt-1 truncate text-xs text-gray-400">
                                                            {req.reason}
                                                        </p>
                                                    )}
                                                    {req.remarks && (
                                                        <p className="mt-1 text-xs text-amber-600 italic">
                                                            HR: {req.remarks}
                                                        </p>
                                                    )}
                                                    {req.form_type ===
                                                        'csc6' && (
                                                        <a
                                                            href={pdf.url(
                                                                req.id,
                                                            )}
                                                            target="_blank"
                                                            rel="noreferrer"
                                                            className="mt-1.5 inline-flex items-center gap-1 text-xs font-medium text-green-700 hover:underline"
                                                        >
                                                            <FileText className="h-3.5 w-3.5" />
                                                            View Application for
                                                            Leave (CSC Form 6)
                                                        </a>
                                                    )}
                                                </div>

                                                {/* Actions — only pending. Always visible on touch screens (no hover to
                                                    reveal them with), and a little larger there for the fingertip. */}
                                                {req.status === 'pending' && (
                                                    <div className="flex shrink-0 gap-1 transition md:opacity-0 md:group-hover:opacity-100">
                                                        <button
                                                            onClick={() =>
                                                                openEdit(req)
                                                            }
                                                            className="rounded-lg border border-green-200 bg-green-50 p-2 text-green-600 transition hover:bg-green-100 md:p-1.5"
                                                            aria-label="Edit request"
                                                        >
                                                            <Edit2 className="h-4 w-4 md:h-3.5 md:w-3.5" />
                                                        </button>
                                                        <button
                                                            onClick={() =>
                                                                handleCancel(
                                                                    req,
                                                                )
                                                            }
                                                            className="rounded-lg border border-red-200 bg-red-50 p-2 text-red-500 transition hover:bg-red-100 md:p-1.5"
                                                            aria-label="Cancel request"
                                                        >
                                                            <Ban className="h-4 w-4 md:h-3.5 md:w-3.5" />
                                                        </button>
                                                    </div>
                                                )}
                                            </li>
                                        );
                                    })}
                                </ul>
                            )}
                        </div>
                    </div>

                    {/* Right — Credits */}
                    <div className="lg:col-span-1">
                        <div className="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                            <div className="flex items-center gap-2 border-b border-gray-100 bg-gray-50 px-5 py-4">
                                <Calendar className="h-4 w-4 text-green-700" />
                                <h2 className="text-sm font-semibold text-green-800">
                                    Leave Credits — {year}
                                </h2>
                            </div>
                            <div className="space-y-2 p-4">
                                {localCredits.length === 0 ? (
                                    <p className="py-4 text-center text-xs text-gray-400 italic">
                                        No credits allocated yet.
                                    </p>
                                ) : (
                                    localCredits.map((c) => (
                                        <CreditBar
                                            key={c.type_code}
                                            credit={c}
                                        />
                                    ))
                                )}
                            </div>
                            {/* Legend */}
                            <div className="flex gap-3 border-t border-gray-100 px-4 pt-2 pb-4">
                                <span className="flex items-center gap-1 text-[10px] text-gray-400">
                                    <span className="h-2 w-3 rounded-sm bg-green-400" />{' '}
                                    Used
                                </span>
                                <span className="flex items-center gap-1 text-[10px] text-gray-400">
                                    <span className="h-2 w-3 rounded-sm bg-amber-300" />{' '}
                                    Pending
                                </span>
                                <span className="flex items-center gap-1 text-[10px] text-gray-400">
                                    <span className="h-2 w-3 rounded-sm border bg-gray-100" />{' '}
                                    Available
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
