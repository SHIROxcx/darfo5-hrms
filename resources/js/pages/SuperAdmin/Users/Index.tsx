import { Head, router } from '@inertiajs/react';
import { Search, ShieldCheck, Trash2, UserCheck, UserX, X } from 'lucide-react';
import { useState } from 'react';
import Swal from 'sweetalert2';
import AppLayout from '@/layouts/app-layout';

// Types

interface Role {
    id: number;
    name: string;
}

interface User {
    id: number;
    first_name: string | null;
    last_name: string | null;
    middle_name: string | null;
    name_ext: string | null;
    email: string;
    photo: string | null;
    is_approved: boolean;
    email_verified_at: string | null;
    roles: Role[];
}

interface PaginatedUsers {
    data: User[];
    current_page: number;
    last_page: number;
    total: number;
    next_page_url: string | null;
    prev_page_url: string | null;
}

interface Props {
    users: PaginatedUsers;
    roles: Role[];
    filters: { search?: string; role?: string };
}

// Helpers

function getFullName(user: User): string {
    return (
        [user.first_name, user.middle_name, user.last_name, user.name_ext]
            .filter(Boolean)
            .join(' ') || user.email
    );
}

function getInitials(user: User): string {
    return (
        `${user.first_name?.[0] ?? ''}${user.last_name?.[0] ?? ''}`.toUpperCase() ||
        '??'
    );
}

const roleBadgeColor: Record<string, string> = {
    admin: 'bg-green-50 text-green-700',
    employee: 'bg-blue-50 text-[#116ebb] dark:text-blue-300',
};

// SweetAlert Toast

const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 1500,
    timerProgressBar: true,
});

// Role Assignment Modal

interface RoleModalProps {
    user: User;
    roles: Role[];
    onClose: () => void;
}

function RoleModal({ user, roles, onClose }: RoleModalProps) {
    const currentRole = user.roles[0]?.name ?? '';
    const [selected, setSelected] = useState(currentRole);
    const [processing, setProcessing] = useState(false);

    const submit = () => {
        if (selected === currentRole) {
            onClose();
            return;
        }
        setProcessing(true);
        router.post(
            `/superadmin/users/${user.id}/role`,
            { role: selected },
            {
                onSuccess: () => {
                    setProcessing(false);
                    onClose();
                    Toast.fire({
                        icon: 'success',
                        title: `Role updated to '${selected}'.`,
                    });
                },
                onError: () => {
                    setProcessing(false);
                    Toast.fire({
                        icon: 'error',
                        title: 'Something went wrong.',
                    });
                },
            },
        );
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4">
            <div className="w-full max-w-md rounded-2xl bg-white shadow-xl">
                {/* Header */}
                <div className="flex items-center justify-between border-b px-6 py-4">
                    <div className="flex items-center gap-3">
                        {user.photo ? (
                            <img
                                src={`/storage/${user.photo}`}
                                className="h-10 w-10 rounded-full border object-cover"
                                alt={getFullName(user)}
                            />
                        ) : (
                            <div className="flex h-10 w-10 items-center justify-center rounded-full bg-green-600 text-sm font-semibold text-white/90">
                                {getInitials(user)}
                            </div>
                        )}
                        <div>
                            <p className="font-semibold text-gray-900">
                                {getFullName(user)}
                            </p>
                            <p className="text-xs text-gray-400">
                                {user.email}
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

                {/* Body */}
                <div className="px-6 py-5">
                    <p className="mb-4 text-sm text-gray-500">
                        Select the <strong>Role</strong> to assign to this user.
                        This will replace their current role immediately.
                    </p>
                    <div className="space-y-3">
                        {roles.map((role) => (
                            <label
                                key={role.id}
                                className={`flex cursor-pointer items-center gap-4 rounded-xl border-2 p-4 transition ${
                                    selected === role.name
                                        ? 'border-green-500 bg-green-50'
                                        : 'border-gray-200 hover:border-gray-300'
                                }`}
                            >
                                <input
                                    type="radio"
                                    name="role"
                                    value={role.name}
                                    checked={selected === role.name}
                                    onChange={() => setSelected(role.name)}
                                    className="accent-green-600"
                                />
                                <div>
                                    <p className="font-semibold text-gray-900 capitalize">
                                        {role.name}
                                    </p>
                                    <p className="text-xs text-gray-500">
                                        {role.name === 'admin'
                                            ? 'Admins — can manage employees, payroll, and leave requests.'
                                            : 'Regular user — self-service access only'}
                                    </p>
                                </div>
                                {selected === role.name && (
                                    <ShieldCheck className="ml-auto h-5 w-5 shrink-0 text-green-600" />
                                )}
                            </label>
                        ))}
                    </div>
                </div>

                {/* Footer */}
                <div className="flex justify-end gap-3 border-t px-6 py-4">
                    <button
                        onClick={onClose}
                        className="cursor-pointer rounded-lg border px-4 py-2 text-sm text-gray-600 transition hover:bg-gray-50"
                    >
                        Cancel
                    </button>
                    <button
                        onClick={submit}
                        disabled={processing}
                        className="cursor-pointer rounded-lg bg-green-600 px-4 py-2 text-sm text-white transition hover:bg-green-700 disabled:opacity-50"
                    >
                        {processing ? 'Saving...' : 'Save Role'}
                    </button>
                </div>
            </div>
        </div>
    );
}

// Main Page

export default function Index({ users, roles, filters }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [roleFilter, setRoleFilter] = useState(filters.role ?? '');
    const [roleModal, setRoleModal] = useState<User | null>(null); // ← only modal left

    const applyFilters = () => {
        router.get(
            '/superadmin/users',
            { search, role: roleFilter },
            {
                preserveState: true,
                replace: true,
            },
        );
    };

    // SweetAlert: Toggle Approval
    const toggleApproval = (user: User) => {
        const isRevoking = user.is_approved;
        Swal.fire({
            title: isRevoking ? 'Revoke Access?' : 'Approve Account?',
            html: isRevoking
                ? `This will <strong>revoke access</strong> for <strong>${getFullName(user)}</strong>. They will no longer be able to log in.`
                : `This will <strong>grant access</strong> to <strong>${getFullName(user)}</strong>.`,
            icon: isRevoking ? 'warning' : 'question',
            showCancelButton: true,
            confirmButtonColor: isRevoking ? '#d97706' : '#16a34a',
            cancelButtonColor: '#6b7280',
            confirmButtonText: isRevoking ? 'Yes, Revoke' : 'Yes, Approve',
            cancelButtonText: 'Cancel',
        }).then((result) => {
            if (result.isConfirmed) {
                router.post(
                    `/superadmin/users/${user.id}/toggle-approval`,
                    {},
                    {
                        preserveScroll: true,
                        onSuccess: () =>
                            Toast.fire({
                                icon: 'success',
                                title: isRevoking
                                    ? `Access revoked for ${getFullName(user)}.`
                                    : `${getFullName(user)} has been approved.`,
                            }),
                        onError: () =>
                            Toast.fire({
                                icon: 'error',
                                title: 'Something went wrong.',
                            }),
                    },
                );
            }
        });
    };

    // SweetAlert: Delete
    const deleteUser = (user: User) => {
        Swal.fire({
            title: 'Delete User?',
            html: `Permanently delete <strong>${getFullName(user)}</strong>? This cannot be undone.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, Delete',
            cancelButtonText: 'Cancel',
        }).then((result) => {
            if (result.isConfirmed) {
                router.delete(`/superadmin/users/${user.id}`, {
                    preserveScroll: true,
                    onSuccess: () =>
                        Toast.fire({
                            icon: 'success',
                            title: `${getFullName(user)} has been deleted.`,
                        }),
                    onError: () =>
                        Toast.fire({
                            icon: 'error',
                            title: 'Something went wrong.',
                        }),
                });
            }
        });
    };

    return (
        <AppLayout>
            <Head title="User Management" />

            {roleModal && (
                <RoleModal
                    user={roleModal}
                    roles={roles}
                    onClose={() => setRoleModal(null)}
                />
            )}

            <div className="mx-auto w-full px-4 py-6 sm:px-6 lg:px-8">
                {/* Header */}
                <div className="mb-6">
                    <h1 className="text-2xl font-bold text-gray-900">
                        User Management
                    </h1>
                    <p className="mt-1 text-sm text-gray-500">
                        {users.total} user{users.total !== 1 ? 's' : ''}{' '}
                        (excluding superadmin)
                    </p>
                </div>

                {/* Filters */}
                <div className="mb-4 flex flex-wrap gap-3">
                    <div className="relative min-w-50 flex-1">
                        <Search className="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400" />
                        <input
                            type="text"
                            placeholder="Search name or email..."
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) =>
                                e.key === 'Enter' && applyFilters()
                            }
                            className="w-full rounded-lg border border-gray-300 py-2 pr-4 pl-10 text-sm focus:ring-2 focus:ring-green-500 focus:outline-none"
                        />
                    </div>
                    <select
                        value={roleFilter}
                        onChange={(e) => setRoleFilter(e.target.value)}
                        className="rounded-lg border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-green-500 focus:outline-none"
                    >
                        <option value="">All Roles</option>
                        <option value="admin">Admin</option>
                        <option value="employee">Employee</option>
                    </select>
                    <button
                        onClick={applyFilters}
                        className="cursor-pointer rounded-lg bg-green-600 px-4 py-2 text-sm text-white transition hover:bg-green-700"
                    >
                        Search
                    </button>
                </div>

                {/* Table — scrolls sideways as a fallback, and stacks into one block per user on phones. */}
                <div className="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                    <table className="w-full text-sm">
                        <thead className="bg-gray-50 text-xs tracking-wider text-gray-600 uppercase max-md:sr-only">
                            <tr>
                                <th className="px-4 py-3 text-left">User</th>
                                <th className="px-4 py-3 text-left">Role</th>
                                <th className="px-4 py-3 text-center">
                                    Email Verified
                                </th>
                                <th className="px-4 py-3 text-center">
                                    Account Status
                                </th>
                                <th className="px-4 py-3 text-center">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100">
                            {users.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="py-12 text-center text-gray-400"
                                    >
                                        No users found.
                                    </td>
                                </tr>
                            ) : (
                                users.data.map((user) => (
                                    <tr
                                        key={user.id}
                                        onClick={() => setRoleModal(user)}
                                        className="cursor-pointer transition hover:bg-gray-50 max-md:flex max-md:flex-col max-md:items-start max-md:gap-1 max-md:px-4 max-md:py-3"
                                    >
                                        {/* User Info */}
                                        <td className="px-4 py-3 max-md:w-full max-md:px-0 max-md:py-0">
                                            <div className="flex items-center gap-3">
                                                {user.photo ? (
                                                    <img
                                                        src={`/storage/${user.photo}`}
                                                        className="h-9 w-9 rounded-full border object-cover"
                                                        alt={getFullName(user)}
                                                    />
                                                ) : (
                                                    <div className="flex h-9 w-9 items-center justify-center rounded-full bg-green-600 text-xs font-semibold text-white/90">
                                                        {getInitials(user)}
                                                    </div>
                                                )}
                                                <div className="min-w-0">
                                                    <p className="font-medium text-gray-900">
                                                        {getFullName(user)}
                                                    </p>
                                                    <p className="text-xs break-all text-gray-400">
                                                        {user.email}
                                                    </p>
                                                </div>
                                            </div>
                                        </td>

                                        {/* Role Badge */}
                                        <td className="px-4 py-3 max-md:w-full max-md:px-0 max-md:py-0">
                                            {user.roles[0] ? (
                                                <span
                                                    className={`rounded-full px-2 py-0.5 text-xs font-medium capitalize ${roleBadgeColor[user.roles[0].name] ?? 'bg-gray-100 text-gray-600'}`}
                                                >
                                                    {user.roles[0].name}
                                                </span>
                                            ) : (
                                                <span className="text-xs text-gray-300 italic">
                                                    No role
                                                </span>
                                            )}
                                        </td>

                                        {/* Email Verified */}
                                        <td className="px-4 py-3 text-center max-md:w-full max-md:px-0 max-md:py-0 max-md:text-left">
                                            {user.email_verified_at ? (
                                                <span className="rounded-full bg-green-50 px-2 py-0.5 text-xs font-medium text-green-700">
                                                    Verified
                                                </span>
                                            ) : (
                                                <span className="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-500">
                                                    Unverified
                                                </span>
                                            )}
                                        </td>

                                        {/* Approval Status */}
                                        <td className="px-4 py-3 text-center max-md:w-full max-md:px-0 max-md:py-0 max-md:text-left">
                                            {user.is_approved ? (
                                                <span className="rounded-full bg-green-50 px-2 py-0.5 text-xs font-medium text-green-700">
                                                    Approved
                                                </span>
                                            ) : (
                                                <span className="rounded-full bg-yellow-50 px-2 py-0.5 text-xs font-medium text-yellow-700">
                                                    Pending
                                                </span>
                                            )}
                                        </td>

                                        {/* Actions */}
                                        <td
                                            className="px-4 py-3 text-center max-md:w-full max-md:px-0 max-md:py-0 max-md:text-left"
                                            onClick={(e) => e.stopPropagation()}
                                        >
                                            <div className="flex items-center justify-center gap-2 max-md:justify-start">
                                                <button
                                                    onClick={() =>
                                                        toggleApproval(user)
                                                    }
                                                    className={`cursor-pointer rounded-lg p-2 transition md:p-1.5 ${
                                                        user.is_approved
                                                            ? 'text-yellow-600 hover:bg-yellow-50'
                                                            : 'text-green-600 hover:bg-green-50'
                                                    }`}
                                                    aria-label={
                                                        user.is_approved
                                                            ? 'Revoke access'
                                                            : 'Approve account'
                                                    }
                                                    title={
                                                        user.is_approved
                                                            ? 'Revoke Access'
                                                            : 'Approve Account'
                                                    }
                                                >
                                                    {user.is_approved ? (
                                                        <UserX className="h-4 w-4" />
                                                    ) : (
                                                        <UserCheck className="h-4 w-4" />
                                                    )}
                                                </button>

                                                <button
                                                    onClick={() =>
                                                        deleteUser(user)
                                                    }
                                                    className="cursor-pointer rounded-lg p-2 text-red-500 transition hover:bg-red-50 md:p-1.5"
                                                    aria-label="Delete user"
                                                    title="Delete User"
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

                {/* Pagination */}
                {users.last_page > 1 && (
                    <div className="mt-4 flex items-center justify-between text-sm text-gray-500">
                        <p>
                            Page {users.current_page} of {users.last_page}
                        </p>
                        <div className="flex gap-2">
                            {users.prev_page_url && (
                                <a
                                    href={users.prev_page_url}
                                    className="rounded-lg border px-3 py-1.5 transition hover:bg-gray-50"
                                >
                                    Previous
                                </a>
                            )}
                            {users.next_page_url && (
                                <a
                                    href={users.next_page_url}
                                    className="rounded-lg border px-3 py-1.5 transition hover:bg-gray-50"
                                >
                                    Next
                                </a>
                            )}
                        </div>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
