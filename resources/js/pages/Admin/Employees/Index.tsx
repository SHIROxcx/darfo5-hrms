import { Head, router } from '@inertiajs/react';
import axios from 'axios';
import {
    Ban,
    Check,
    Lock,
    ExternalLink,
    FileDown,
    RotateCcw,
    Upload,
    Search,
    Trash2,
    UserCheck,
    UserX,
    X,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import Swal from 'sweetalert2';
import { StatusDot } from '@/components/status-dot';
import { Spinner } from '@/components/ui/spinner';
import AppLayout from '@/layouts/app-layout';
import { employmentTypeLabel } from '@/lib/employment-type';
import EmployeeFilters, { type FilterValues } from './EmployeeFilters';
import ServiceRecordImportModal from './ServiceRecordImportModal';

// Types

interface EmployeeProfile {
    employee_number: string | null;
    position: string | null;
    salary_grade: string | null;
    place_assign: string | null;
    division: string | null;
    section: string | null;
    employment_type: string | null;
    is_active: boolean;
}

interface Employee {
    id: number;
    public_token: string;
    first_name: string | null;
    last_name: string | null;
    name_ext: string | null;
    email: string;
    photo: string | null;
    is_approved: boolean;
    access_revoked_at: string | null;
    email_verified_at: string | null;
    employee_profile: EmployeeProfile | null;
}

interface Props {
    employees: Employee[];
    divisions: string[];
    divisionAbbreviations: Record<string, string>;
}

// Helpers

function getFullName(emp: Employee): string {
    return (
        [emp.first_name, emp.last_name, emp.name_ext]
            .filter(Boolean)
            .join(' ') || emp.email
    );
}

function getInitials(emp: Employee): string {
    return (
        `${emp.first_name?.[0] ?? ''}${emp.last_name?.[0] ?? ''}`.toUpperCase() ||
        '??'
    );
}

// Both a never-yet-approved registrant and a revoked employee share
// is_approved === false — access_revoked_at is what tells them apart, so
// every "Approval" display/filter should go through this instead of reading
// is_approved directly.
type ApprovalStatus = 'approved' | 'pending' | 'revoked';

function getApprovalStatus(
    emp: Pick<Employee, 'is_approved' | 'access_revoked_at'>,
): ApprovalStatus {
    if (emp.is_approved) return 'approved';
    return emp.access_revoked_at ? 'revoked' : 'pending';
}

const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 1500,
    timerProgressBar: true,
});

function firstErrorMessage(
    errors: Record<string, string>,
    fallback: string,
): string {
    const values = Object.values(errors);
    return values.length > 0 ? values[0] : fallback;
}

// Detail Modal

interface DetailModalProps {
    employee: Employee;
    divisionAbbreviations: Record<string, string>;
    onClose: () => void;
    onApprove: (emp: Employee) => void;
}

function DetailModal({
    employee,
    divisionAbbreviations,
    onClose,
    onApprove,
}: DetailModalProps) {
    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4">
            <div className="w-full max-w-lg rounded-lg border border-gray-200 bg-white">
                <div className="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div className="flex items-center gap-3">
                        {employee.photo ? (
                            <img
                                src={'/storage/' + employee.photo}
                                className="h-11 w-11 rounded-full border border-gray-200 object-cover"
                                alt={getFullName(employee)}
                            />
                        ) : (
                            <div className="flex h-11 w-11 items-center justify-center rounded-full bg-green-700 text-sm font-semibold text-white">
                                {getInitials(employee)}
                            </div>
                        )}
                        <div>
                            <p className="font-medium text-gray-900">
                                {getFullName(employee)}
                            </p>
                            <p className="text-xs text-gray-500">
                                {employee.email}
                            </p>
                        </div>
                    </div>
                    <button
                        onClick={onClose}
                        className="cursor-pointer text-gray-400 transition hover:text-gray-600"
                    >
                        <X className="h-5 w-5" />
                    </button>
                </div>

                <div className="space-y-5 px-6 py-5">
                    <div className="grid grid-cols-3 divide-x divide-gray-200 rounded-md border border-gray-200">
                        <div className="p-3 text-center">
                            <p className="mb-1.5 text-xs text-gray-500">
                                Email
                            </p>
                            {employee.email_verified_at ? (
                                <span className="text-xs font-semibold text-green-700">
                                    Verified
                                </span>
                            ) : (
                                <span className="text-xs font-semibold text-gray-700">
                                    Unverified
                                </span>
                            )}
                        </div>
                        <div className="p-3 text-center">
                            <p className="mb-1.5 text-xs text-gray-500">
                                Account
                            </p>
                            {getApprovalStatus(employee) === 'approved' ? (
                                <span className="text-xs font-semibold text-green-700">
                                    Approved
                                </span>
                            ) : getApprovalStatus(employee) === 'revoked' ? (
                                <span className="text-xs font-semibold text-red-600">
                                    Revoked
                                </span>
                            ) : (
                                <span className="text-xs font-semibold text-amber-600">
                                    Pending
                                </span>
                            )}
                        </div>
                        <div className="p-3 text-center">
                            <p className="mb-1.5 text-xs text-gray-500">
                                Employment
                            </p>
                            {employee.employee_profile?.is_active ? (
                                <span className="text-xs font-semibold text-green-700">
                                    Active
                                </span>
                            ) : (
                                <span className="text-xs font-semibold text-gray-700">
                                    Inactive
                                </span>
                            )}
                        </div>
                    </div>

                    <div className="grid grid-cols-2 gap-4 text-sm">
                        <div>
                            <p className="text-xs text-gray-500">
                                Employee No.
                            </p>
                            <p className="font-medium text-gray-900 tabular-nums">
                                {employee.employee_profile?.employee_number ?? (
                                    <span className="font-normal text-gray-400 italic">
                                        Not set
                                    </span>
                                )}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs text-gray-500">
                                Employment Type
                            </p>
                            <p className="font-medium text-gray-900">
                                {employee.employee_profile?.employment_type ? (
                                    employmentTypeLabel(
                                        employee.employee_profile
                                            .employment_type,
                                    )
                                ) : (
                                    <span className="font-normal text-gray-400 italic">
                                        Not set
                                    </span>
                                )}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs text-gray-500">Position</p>
                            <p className="font-medium text-gray-900">
                                {employee.employee_profile?.position ?? (
                                    <span className="font-normal text-gray-400 italic">
                                        Not set
                                    </span>
                                )}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs text-gray-500">
                                Salary Grade
                            </p>
                            <p className="font-medium text-gray-900 tabular-nums">
                                {employee.employee_profile?.salary_grade ?? (
                                    <span className="font-normal text-gray-400 italic">
                                        Not set
                                    </span>
                                )}
                            </p>
                        </div>
                        <div className="col-span-2">
                            <p className="text-xs text-gray-500">Agency</p>
                            <p className="font-medium text-gray-900">
                                {employee.employee_profile?.place_assign ?? (
                                    <span className="font-normal text-gray-400 italic">
                                        Not set
                                    </span>
                                )}
                            </p>
                        </div>
                        <div className="col-span-2">
                            <p className="text-xs text-gray-500">Division</p>
                            <p className="font-medium text-gray-900">
                                {employee.employee_profile?.division ?? (
                                    <span className="text-gray-400 italic">
                                        Not set
                                    </span>
                                )}
                            </p>
                        </div>
                        <div className="col-span-2">
                            <p className="text-xs text-gray-500">
                                Section/Unit
                            </p>
                            <p className="font-medium text-gray-900">
                                {employee.employee_profile?.section ?? (
                                    <span className="font-normal text-gray-400 italic">
                                        Not set
                                    </span>
                                )}
                            </p>
                        </div>
                    </div>
                </div>

                {/* Footer — shows View Profile for approved, Approve for pending */}
                <div className="flex items-center justify-end gap-2 border-t border-gray-200 px-6 py-4">
                    {/* Left side: approve button only if pending + verified */}
                    <div>
                        {employee.email_verified_at &&
                            !employee.is_approved && (
                                <button
                                    onClick={() => {
                                        onApprove(employee);
                                        onClose();
                                    }}
                                    className="flex cursor-pointer items-center gap-2 rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white transition hover:bg-green-800"
                                >
                                    <Check className="h-4 w-4" />
                                    Approve Account
                                </button>
                            )}
                    </div>

                    {/* Right side: View Profile always visible for approved employees */}
                    {employee.is_approved && (
                        <button
                            onClick={() => {
                                onClose();
                                router.visit(
                                    `/admin/employees/${employee.id}/view`,
                                );
                            }}
                            className="ml-auto flex cursor-pointer items-center gap-2 rounded-md border border-green-700 px-4 py-2 text-sm font-medium text-green-800 transition hover:bg-green-50"
                        >
                            <ExternalLink className="h-4 w-4" />
                            View Profile
                        </button>
                    )}
                </div>
            </div>
        </div>
    );
}

// ── Main Page

export default function Index({
    employees,
    divisions,
    divisionAbbreviations,
}: Props) {
    const [search, setSearch] = useState('');
    const [filterValues, setFilterValues] = useState<FilterValues>({
        status: '',
        employment_type: '',
        division: '',
    });
    const [detailModal, setDetailModal] = useState<Employee | null>(null);
    const [importOpen, setImportOpen] = useState(false);
    const [selectedIds, setSelectedIds] = useState<Set<number>>(new Set());
    const [generatingPdf, setGeneratingPdf] = useState(false);

    const [localEmployees, setLocalEmployees] = useState<Employee[]>(employees);

    useEffect(() => {
        setLocalEmployees(employees);
    }, [employees]);

    // Deep link from the dashboard: /admin/employees?review={id} opens that account straight away.
    useEffect(() => {
        const id = Number(
            new URLSearchParams(window.location.search).get('review'),
        );
        if (id) setDetailModal(employees.find((e) => e.id === id) ?? null);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    useEffect(() => {
        function onEmployeeAdded(e: Event) {
            const data = (e as CustomEvent<Employee>).detail;
            setLocalEmployees((prev) =>
                prev.some((emp) => emp.id === data.id) ? prev : [data, ...prev],
            );
        }
        function onEmployeeApproved(e: Event) {
            const { id } = (e as CustomEvent<{ id: number }>).detail;
            setLocalEmployees((prev) =>
                prev.map((emp) =>
                    emp.id === id
                        ? { ...emp, is_approved: true, access_revoked_at: null }
                        : emp,
                ),
            );
            setDetailModal((prev) =>
                prev && prev.id === id
                    ? { ...prev, is_approved: true, access_revoked_at: null }
                    : prev,
            );
        }
        function onEmployeeRemoved(e: Event) {
            const { id } = (e as CustomEvent<{ id: number }>).detail;
            setLocalEmployees((prev) => prev.filter((emp) => emp.id !== id));
            setDetailModal((prev) => (prev && prev.id === id ? null : prev));
        }
        // Real, cross-tab sync: fires for every admin viewing this page whenever
        // anyone approves or revokes access, from any entry point (this table,
        // the detail modal, the notification drawer, or the SuperAdmin Users
        // page) — not just the tab that performed the action.
        function onEmployeeApprovalUpdated(e: Event) {
            const { id, is_approved, access_revoked_at } = (
                e as CustomEvent<{
                    id: number;
                    is_approved: boolean;
                    access_revoked_at: string | null;
                }>
            ).detail;
            setLocalEmployees((prev) =>
                prev.map((emp) =>
                    emp.id === id
                        ? { ...emp, is_approved, access_revoked_at }
                        : emp,
                ),
            );
            setDetailModal((prev) =>
                prev && prev.id === id
                    ? { ...prev, is_approved, access_revoked_at }
                    : prev,
            );
        }
        window.addEventListener('notif:employee-added', onEmployeeAdded);
        window.addEventListener('notif:employee-approved', onEmployeeApproved);
        window.addEventListener('notif:employee-removed', onEmployeeRemoved);
        window.addEventListener(
            'notif:employee-approval-updated',
            onEmployeeApprovalUpdated,
        );
        return () => {
            window.removeEventListener('notif:employee-added', onEmployeeAdded);
            window.removeEventListener(
                'notif:employee-approved',
                onEmployeeApproved,
            );
            window.removeEventListener(
                'notif:employee-removed',
                onEmployeeRemoved,
            );
            window.removeEventListener(
                'notif:employee-approval-updated',
                onEmployeeApprovalUpdated,
            );
        };
    }, []);

    // Pure client-side filter, same pattern as LookupCrudTable's `filtered`:
    // derived from state already in memory, recomputed on every render, no
    // server round-trip and no debounce — results update per keystroke.
    const filteredEmployees = localEmployees.filter((emp) => {
        const term = search.trim().toLowerCase();
        const matchesSearch =
            !term ||
            [
                emp.first_name,
                emp.last_name,
                emp.email,
                emp.employee_profile?.employee_number,
                emp.employee_profile?.position,
            ].some((v) =>
                String(v ?? '')
                    .toLowerCase()
                    .includes(term),
            );

        const matchesStatus =
            !filterValues.status ||
            (filterValues.status === 'active'
                ? emp.employee_profile?.is_active === true
                : filterValues.status === 'inactive'
                  ? emp.employee_profile?.is_active === false
                  : filterValues.status === 'pending'
                    ? getApprovalStatus(emp) === 'pending'
                    : filterValues.status === 'revoked'
                      ? getApprovalStatus(emp) === 'revoked'
                      : true);

        const matchesType =
            !filterValues.employment_type ||
            emp.employee_profile?.employment_type ===
                filterValues.employment_type;
        const matchesDivision =
            !filterValues.division ||
            emp.employee_profile?.division === filterValues.division;

        return matchesSearch && matchesStatus && matchesType && matchesDivision;
    });

    function handleFilterChange(patch: Partial<FilterValues>) {
        setFilterValues((prev) => ({ ...prev, ...patch }));
    }

    function toggleSelected(id: number) {
        setSelectedIds((prev) => {
            const next = new Set(prev);
            if (next.has(id)) next.delete(id);
            else next.add(id);
            return next;
        });
    }

    const allOnPageSelected =
        filteredEmployees.length > 0 &&
        filteredEmployees.every((e) => selectedIds.has(e.id));

    function toggleSelectAllOnPage() {
        setSelectedIds((prev) => {
            const next = new Set(prev);
            if (allOnPageSelected) {
                filteredEmployees.forEach((e) => next.delete(e.id));
            } else {
                filteredEmployees.forEach((e) => next.add(e.id));
            }
            return next;
        });
    }

    async function generateBulkPdf() {
        if (selectedIds.size === 0 || generatingPdf) return;
        setGeneratingPdf(true);
        try {
            const tokenById = Object.fromEntries(
                localEmployees.map((e) => [e.id, e.public_token]),
            );
            const userTokens = Array.from(selectedIds)
                .map((id) => tokenById[id])
                .filter((token): token is string => Boolean(token));
            const response = await axios.post(
                '/admin/service-records/pdf/bulk',
                { user_tokens: userTokens },
                { responseType: 'blob' },
            );
            const blob = new Blob([response.data], { type: 'application/zip' });
            const url = window.URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = `Service_Records_${new Date().toISOString().slice(0, 10)}.zip`;
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.URL.revokeObjectURL(url);
            Toast.fire({
                icon: 'success',
                title: `Generated ${selectedIds.size} Service Record PDF${selectedIds.size !== 1 ? 's' : ''}.`,
            });
            setSelectedIds(new Set());
        } catch (err) {
            let message = 'Failed to generate Service Record PDFs.';
            if (axios.isAxiosError(err) && err.response?.data instanceof Blob) {
                try {
                    const json = JSON.parse(await err.response.data.text());
                    message =
                        json.message ??
                        firstErrorMessage(json.errors ?? {}, message);
                } catch {}
            }
            Toast.fire({ icon: 'error', title: message });
        } finally {
            setGeneratingPdf(false);
        }
    }

    const approve = (emp: Employee) => {
        Swal.fire({
            title: 'Approve Account?',
            html:
                'Approve <strong>' +
                getFullName(emp) +
                '</strong>? They will receive an email notification.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#15803d',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, Approve',
            cancelButtonText: 'Cancel',
        }).then((result) => {
            if (result.isConfirmed) {
                router.post(
                    '/admin/employees/' + emp.id + '/approve',
                    {},
                    {
                        preserveScroll: true,
                        preserveState: true,
                        showProgress: false,
                        onSuccess: () => {
                            setLocalEmployees((prev) =>
                                prev.map((e) =>
                                    e.id === emp.id
                                        ? {
                                              ...e,
                                              is_approved: true,
                                              access_revoked_at: null,
                                          }
                                        : e,
                                ),
                            );
                            Toast.fire({
                                icon: 'success',
                                title: getFullName(emp) + ' has been approved.',
                            });
                        },
                        onError: (errors) =>
                            Toast.fire({
                                icon: 'error',
                                title: firstErrorMessage(
                                    errors,
                                    'Something went wrong.',
                                ),
                            }),
                    },
                );
            }
        });
    };

    const toggleApproval = (emp: Employee) => {
        const isRevoking = emp.is_approved;
        Swal.fire({
            title: isRevoking ? 'Revoke Access?' : 'Approve Account?',
            html: isRevoking
                ? 'This will <strong>revoke access</strong> for <strong>' +
                  getFullName(emp) +
                  '</strong>.'
                : 'This will <strong>grant access</strong> to <strong>' +
                  getFullName(emp) +
                  '</strong>.',
            icon: isRevoking ? 'warning' : 'question',
            showCancelButton: true,
            confirmButtonColor: isRevoking ? '#d97706' : '#15803d',
            cancelButtonColor: '#6b7280',
            confirmButtonText: isRevoking ? 'Yes, Revoke' : 'Yes, Approve',
            cancelButtonText: 'Cancel',
        }).then((result) => {
            if (result.isConfirmed) {
                router.post(
                    '/admin/employees/' + emp.id + '/toggle-approval',
                    {},
                    {
                        preserveScroll: true,
                        preserveState: true,
                        showProgress: false,
                        onSuccess: () => {
                            // Assign the target state (captured at click time) rather than
                            // toggling whatever's currently in state — the real-time
                            // `notif:employee-approval-updated` broadcast can land before
                            // this callback runs (it's a separate, independent round-trip),
                            // and toggling an already-correct value here would flip it right
                            // back.
                            setLocalEmployees((prev) =>
                                prev.map((e) =>
                                    e.id === emp.id
                                        ? {
                                              ...e,
                                              is_approved: !isRevoking,
                                              access_revoked_at: isRevoking
                                                  ? new Date().toISOString()
                                                  : null,
                                          }
                                        : e,
                                ),
                            );
                            Toast.fire({
                                icon: 'success',
                                title: isRevoking
                                    ? 'Access revoked for ' +
                                      getFullName(emp) +
                                      '.'
                                    : getFullName(emp) + ' has been approved.',
                            });
                        },
                        onError: (errors) =>
                            Toast.fire({
                                icon: 'error',
                                title: firstErrorMessage(
                                    errors,
                                    'Something went wrong.',
                                ),
                            }),
                    },
                );
            }
        });
    };

    const toggleActive = (emp: Employee) => {
        if (!emp.employee_profile) return;
        const isDeactivating = emp.employee_profile.is_active;
        Swal.fire({
            title: isDeactivating ? 'Mark as Inactive?' : 'Mark as Active?',
            html: isDeactivating
                ? 'This marks <strong>' +
                  getFullName(emp) +
                  '</strong> as <strong>inactive</strong> (no longer working / retired). They will no longer be able to log in.'
                : 'This reactivates <strong>' +
                  getFullName(emp) +
                  "</strong>'s employment status, allowing them to log in again.",
            icon: isDeactivating ? 'warning' : 'question',
            showCancelButton: true,
            confirmButtonColor: isDeactivating ? '#d97706' : '#15803d',
            cancelButtonColor: '#6b7280',
            confirmButtonText: isDeactivating
                ? 'Yes, Mark Inactive'
                : 'Yes, Reactivate',
            cancelButtonText: 'Cancel',
        }).then((result) => {
            if (result.isConfirmed) {
                router.post(
                    '/admin/employees/' + emp.id + '/toggle-active',
                    {},
                    {
                        preserveScroll: true,
                        preserveState: true,
                        showProgress: false,
                        onSuccess: () => {
                            setLocalEmployees((prev) =>
                                prev.map((e) =>
                                    e.id === emp.id && e.employee_profile
                                        ? {
                                              ...e,
                                              employee_profile: {
                                                  ...e.employee_profile,
                                                  is_active: !isDeactivating,
                                              },
                                          }
                                        : e,
                                ),
                            );
                            Toast.fire({
                                icon: 'success',
                                title: isDeactivating
                                    ? getFullName(emp) +
                                      ' has been marked inactive.'
                                    : getFullName(emp) +
                                      ' has been reactivated.',
                            });
                        },
                        onError: (errors) =>
                            Toast.fire({
                                icon: 'error',
                                title: firstErrorMessage(
                                    errors,
                                    'Something went wrong.',
                                ),
                            }),
                    },
                );
            }
        });
    };

    const deleteEmployee = (emp: Employee) => {
        Swal.fire({
            title: 'Delete Employee?',
            html:
                'This will permanently delete <strong>' +
                getFullName(emp) +
                '</strong> and all their records.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, Delete',
            cancelButtonText: 'Cancel',
        }).then((result) => {
            if (result.isConfirmed) {
                router.delete('/admin/employees/' + emp.id, {
                    preserveScroll: true,
                    preserveState: true,
                    showProgress: false,
                    onSuccess: () => {
                        setLocalEmployees((prev) =>
                            prev.filter((e) => e.id !== emp.id),
                        );
                        Toast.fire({
                            icon: 'success',
                            title: getFullName(emp) + ' has been deleted.',
                        });
                    },
                    onError: () =>
                        Toast.fire({
                            icon: 'error',
                            title: 'Something went wrong.',
                        }),
                });
            }
        });
    };

    const selectionActive = selectedIds.size > 0;

    return (
        <AppLayout>
            <Head title="Employee Management" />

            {detailModal && (
                <DetailModal
                    employee={detailModal}
                    divisionAbbreviations={divisionAbbreviations}
                    onClose={() => setDetailModal(null)}
                    onApprove={approve}
                />
            )}

            {importOpen && (
                <ServiceRecordImportModal
                    onClose={() => setImportOpen(false)}
                    onImported={() => router.reload({ only: ['employees'] })}
                />
            )}

            <div className="mx-auto w-full px-4 py-6 sm:px-6 lg:px-8">
                <div className="mb-5 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h1 className="text-xl font-semibold text-gray-900">
                            Employees
                        </h1>
                        <p className="mt-0.5 text-sm text-gray-500">
                            {localEmployees.length} on record
                        </p>
                    </div>
                    <button
                        onClick={() => setImportOpen(true)}
                        className="flex w-full shrink-0 cursor-pointer items-center justify-center gap-1.5 rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 md:w-auto"
                    >
                        <Upload className="h-4 w-4" /> Import Service Records
                    </button>
                </div>

                {/* Registry */}
                <div className="overflow-hidden rounded-lg border border-gray-200 bg-white">
                    {/* Toolbar — search/filters normally; swaps to a contextual bar once rows are selected */}
                    <div className="flex flex-wrap items-center gap-3 border-b border-gray-200 px-4 py-3">
                        {selectionActive ? (
                            <>
                                <p className="text-sm font-medium text-gray-700">
                                    {selectedIds.size} selected
                                </p>
                                <div className="ml-auto flex items-center gap-3">
                                    <button
                                        onClick={generateBulkPdf}
                                        disabled={generatingPdf}
                                        className="flex cursor-pointer items-center justify-center gap-1.5 rounded-md bg-green-700 px-3.5 py-1.5 text-sm font-medium text-white transition hover:bg-green-800 disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        {generatingPdf ? (
                                            <Spinner className="h-4 w-4" />
                                        ) : (
                                            <FileDown className="h-4 w-4" />
                                        )}
                                        Generate Service Records
                                    </button>
                                    <button
                                        onClick={() =>
                                            setSelectedIds(new Set())
                                        }
                                        className="cursor-pointer text-sm text-gray-500 transition hover:text-gray-700"
                                    >
                                        Clear
                                    </button>
                                </div>
                            </>
                        ) : (
                            <>
                                <div className="relative min-w-50 flex-1">
                                    <Search className="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400" />
                                    <input
                                        type="text"
                                        placeholder="Search name, email, employee no., position..."
                                        value={search}
                                        onChange={(e) =>
                                            setSearch(e.target.value)
                                        }
                                        className="w-full rounded-md border border-gray-300 py-2 pr-4 pl-10 text-sm focus:border-green-700 focus:ring-2 focus:ring-green-700/30 focus:outline-none"
                                    />
                                </div>
                                <EmployeeFilters
                                    values={filterValues}
                                    divisions={divisions}
                                    onChange={handleFilterChange}
                                />
                            </>
                        )}
                    </div>

                    {/* Table */}
                    <div className="relative overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead className="border-b border-gray-200 bg-gray-50 text-xs text-gray-500">
                                <tr>
                                    <th className="w-10 px-4 py-3 text-left">
                                        <input
                                            type="checkbox"
                                            checked={allOnPageSelected}
                                            onChange={toggleSelectAllOnPage}
                                            className="h-4 w-4 cursor-pointer rounded border-gray-300 accent-green-600 focus:ring-green-600"
                                            aria-label="Select all visible employees"
                                        />
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium">
                                        Employee
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium">
                                        Employee No.
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium">
                                        Position
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium">
                                        Division
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium">
                                        Type
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium">
                                        Employment
                                    </th>
                                    <th className="px-4 py-3 text-left font-medium">
                                        Account
                                    </th>
                                    <th className="px-4 py-3 text-center font-medium">
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {filteredEmployees.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={9}
                                            className="py-12 text-center text-gray-400 italic"
                                        >
                                            No employees found.
                                        </td>
                                    </tr>
                                ) : (
                                    filteredEmployees.map((emp) => (
                                        <tr
                                            key={emp.id}
                                            onClick={() => setDetailModal(emp)}
                                            className="cursor-pointer transition hover:bg-gray-50"
                                        >
                                            <td
                                                className="px-4 py-3"
                                                onClick={(e) =>
                                                    e.stopPropagation()
                                                }
                                            >
                                                <input
                                                    type="checkbox"
                                                    checked={selectedIds.has(
                                                        emp.id,
                                                    )}
                                                    onChange={() =>
                                                        toggleSelected(emp.id)
                                                    }
                                                    className="h-4 w-4 cursor-pointer rounded border-gray-300 accent-green-600 focus:ring-green-600"
                                                    aria-label={`Select ${getFullName(emp)}`}
                                                />
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="flex items-center gap-3">
                                                    {emp.photo ? (
                                                        <img
                                                            src={
                                                                '/storage/' +
                                                                emp.photo
                                                            }
                                                            alt={getFullName(
                                                                emp,
                                                            )}
                                                            className="h-9 w-9 rounded-full border border-gray-200 object-cover"
                                                        />
                                                    ) : (
                                                        <div className="flex h-9 w-9 items-center justify-center rounded-full bg-green-700 text-xs font-medium text-white">
                                                            {getInitials(emp)}
                                                        </div>
                                                    )}
                                                    <div>
                                                        <p className="font-medium text-gray-900">
                                                            {getFullName(emp)}
                                                        </p>
                                                        <p className="text-xs text-gray-500">
                                                            {emp.email}
                                                        </p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 text-gray-700 tabular-nums">
                                                {emp.employee_profile
                                                    ?.employee_number ?? (
                                                    <span className="text-gray-400 italic">
                                                        Not set
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-gray-700">
                                                {emp.employee_profile
                                                    ?.position ?? (
                                                    <span className="text-gray-400 italic">
                                                        Not set
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-gray-700">
                                                {emp.employee_profile
                                                    ?.division ? (
                                                    (divisionAbbreviations[
                                                        emp.employee_profile
                                                            .division
                                                    ] ??
                                                    emp.employee_profile
                                                        .division)
                                                ) : (
                                                    <span className="font-normal text-gray-400 italic">
                                                        Not set
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3">
                                                {emp.employee_profile
                                                    ?.employment_type ? (
                                                    <span className="rounded-md border border-gray-200 px-2 py-0.5 text-xs text-gray-600">
                                                        {employmentTypeLabel(
                                                            emp.employee_profile
                                                                .employment_type,
                                                        )}
                                                    </span>
                                                ) : (
                                                    <span className="text-xs text-gray-400 italic">
                                                        Not set
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3">
                                                {emp.employee_profile ? (
                                                    emp.employee_profile
                                                        .is_active ? (
                                                        <span className="text-xs font-medium text-green-800">
                                                            Active
                                                        </span>
                                                    ) : (
                                                        <span className="text-xs font-medium text-gray-500">
                                                            Inactive
                                                        </span>
                                                    )
                                                ) : (
                                                    <span className="text-gray-300">
                                                        —
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3">
                                                {getApprovalStatus(emp) ===
                                                'approved' ? (
                                                    <span className="text-xs font-medium text-green-800">
                                                        Approved
                                                    </span>
                                                ) : getApprovalStatus(emp) ===
                                                  'revoked' ? (
                                                    <span className="text-xs font-medium text-red-600">
                                                        Revoked
                                                    </span>
                                                ) : (
                                                    <span className="text-xs font-medium text-amber-600">
                                                        Pending
                                                    </span>
                                                )}
                                            </td>
                                            <td
                                                className="px-4 py-3 text-center"
                                                onClick={(e) =>
                                                    e.stopPropagation()
                                                }
                                            >
                                                <div className="flex items-center justify-center gap-1">
                                                    {emp.email_verified_at ? (
                                                        <button
                                                            onClick={() =>
                                                                toggleApproval(
                                                                    emp,
                                                                )
                                                            }
                                                            className={
                                                                'cursor-pointer rounded-md p-1.5 transition ' +
                                                                (emp.is_approved
                                                                    ? 'text-amber-600 hover:bg-amber-50'
                                                                    : 'text-green-700 hover:bg-green-50')
                                                            }
                                                            title={
                                                                emp.is_approved
                                                                    ? 'Revoke Access'
                                                                    : 'Approve Account'
                                                            }
                                                        >
                                                            {emp.is_approved ? (
                                                                <UserX className="h-4 w-4" />
                                                            ) : (
                                                                <UserCheck className="h-4 w-4" />
                                                            )}
                                                        </button>
                                                    ) : (
                                                        <span
                                                            className="cursor-not-allowed p-1.5 text-gray-300"
                                                            title="Email not yet verified"
                                                        >
                                                            <Lock className="h-4 w-4" />
                                                        </span>
                                                    )}
                                                    {emp.employee_profile && (
                                                        <button
                                                            onClick={() =>
                                                                toggleActive(
                                                                    emp,
                                                                )
                                                            }
                                                            className={
                                                                'cursor-pointer rounded-md p-1.5 transition ' +
                                                                (emp
                                                                    .employee_profile
                                                                    .is_active
                                                                    ? 'text-amber-600 hover:bg-amber-50'
                                                                    : 'text-green-700 hover:bg-green-50')
                                                            }
                                                            title={
                                                                emp
                                                                    .employee_profile
                                                                    .is_active
                                                                    ? 'Mark Inactive (Retired / No Longer Working)'
                                                                    : 'Reactivate Employment'
                                                            }
                                                        >
                                                            {emp
                                                                .employee_profile
                                                                .is_active ? (
                                                                <Ban className="h-4 w-4" />
                                                            ) : (
                                                                <RotateCcw className="h-4 w-4" />
                                                            )}
                                                        </button>
                                                    )}
                                                    <button
                                                        onClick={() =>
                                                            deleteEmployee(emp)
                                                        }
                                                        className="cursor-pointer rounded-md p-1.5 text-red-600 transition hover:bg-red-50"
                                                        title="Delete Employee"
                                                    >
                                                        <Trash2 className="h-4 w-4" />
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
