import { usePage } from '@inertiajs/react';
import { Bell, Moon, Sun } from 'lucide-react';
import { useEffect, useState, type ReactNode } from 'react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { NotificationDrawer } from '@/components/notification-drawer';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { UserMenuContent } from '@/components/user-menu-content';
import echo from '@/echo';
import { useAppearance } from '@/hooks/use-appearance';
import { useInitials } from '@/hooks/use-initials';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';
import type { ChatMessagePush } from '@/types/chat';
import type { PendingUser } from '@/types/notification';

type Announcement = {
    id: number;
    title: string;
    body: string | null;
    date: string;
    tag: string;
    tagColor: string;
};

interface AuthUser {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    roles: string[];
}

interface PageProps {
    auth: { user: AuthUser };
    unreadNotificationsCount: number;
    [key: string]: unknown;
}

export function AppSidebarHeader({
    breadcrumbs = [],
    title,
    subtitle,
    actions,
}: {
    breadcrumbs?: BreadcrumbItemType[];
    title?: string;
    subtitle?: string;
    actions?: ReactNode;
}) {
    const { auth, unreadNotificationsCount } = usePage<PageProps>().props;
    const user = auth?.user;
    const roles = Array.isArray(user?.roles) ? user.roles : [];
    const userId = user?.id;
    const isAdmin = roles.includes('admin') || roles.includes('superadmin');
    // Pending approvals are HR admin business; superadmins can subscribe to the channel but have no pending list.
    const canApprove = roles.includes('admin');
    // An applicant is refused on the memos channel by the server, so do not ask (one 403 per page load per applicant).
    const isApplicant = roles.includes('applicant');

    const getInitials = useInitials();
    const { resolvedAppearance, updateAppearance } = useAppearance();
    const isDark = resolvedAppearance === 'dark';
    const themeLabel = isDark ? 'Switch to light mode' : 'Switch to dark mode';

    const [drawerOpen, setDrawerOpen] = useState(false);
    const [unreadCount, setUnreadCount] = useState<number>(
        unreadNotificationsCount ?? 0,
    );

    // ── Existing notification channels ────────────────────────────────────────
    useEffect(() => {
        if (!userId) return;

        // A chat message. Open chat pages reload their own messages. A new unread chat also gets a bell entry and a
        // menu badge, but only for the side that received it (not the sender's other tabs), and not when the person
        // is looking at that very chat (it is read as it arrives).
        const onChatMessage = (push: ChatMessagePush) => {
            window.dispatchEvent(
                new CustomEvent('chat:message', { detail: push }),
            );

            if (push.from === (isAdmin ? 'hr' : 'employee') || !push.new_unread)
                return;

            const entry = isAdmin ? push.for_hr : push.for_employee;
            if (
                document.visibilityState === 'visible' &&
                window.location.pathname === entry.url
            )
                return;

            setUnreadCount((prev) => prev + 1);
            window.dispatchEvent(new CustomEvent('chat:unread-bump'));
            window.dispatchEvent(
                new CustomEvent('notif:new-notification', { detail: entry }),
            );
        };

        if (isAdmin) {
            echo.private('admin.notifications')
                .listen('.new-user-registered', function (data: PendingUser) {
                    if (!canApprove) return;
                    setUnreadCount(function (prev) {
                        return prev + 1;
                    });
                    window.dispatchEvent(
                        new CustomEvent('notif:new-pending', { detail: data }),
                    );
                    window.dispatchEvent(
                        new CustomEvent('notif:employee-added', {
                            detail: data,
                        }),
                    );
                })
                // Pure data-sync signal (no badge/drawer entry) — lets the Employee
                // Management table's Approval column and action icons update live
                // across every admin tab the instant anyone approves or revokes
                // access, from any entry point (the table, its detail modal, the
                // notification drawer, or the SuperAdmin Users page).
                .listen(
                    '.employee-approval-updated',
                    function (data: {
                        id: number;
                        is_approved: boolean;
                        access_revoked_at: string | null;
                    }) {
                        window.dispatchEvent(
                            new CustomEvent('notif:employee-approval-updated', {
                                detail: data,
                            }),
                        );
                    },
                )
                // Pure data-sync signal (no badge/drawer entry) — lets the leave
                // calendar patch itself live across every admin tab whenever an
                // approved leave starts/stops occupying its date range.
                .listen(
                    '.leave-calendar-updated',
                    function (data: {
                        action: 'added' | 'removed';
                        dates: string[];
                        entry: {
                            id: number;
                            employee: string;
                            photo: string | null;
                            leave_type: string;
                            type_code: string;
                        };
                    }) {
                        window.dispatchEvent(
                            new CustomEvent('notif:leave-calendar-updated', {
                                detail: data,
                            }),
                        );
                    },
                )
                // New leave request — drawer entry + badge, plus the full activity
                // row so AdminLeaveIndex.tsx can prepend it without a reload.
                .listen(
                    '.leave-request-submitted',
                    function (data: {
                        message: string;
                        url: string;
                        row: Record<string, unknown>;
                    }) {
                        setUnreadCount(function (prev) {
                            return prev + 1;
                        });
                        window.dispatchEvent(
                            new CustomEvent('notif:new-notification', {
                                detail: {
                                    message: data.message,
                                    url: data.url,
                                },
                            }),
                        );
                        window.dispatchEvent(
                            new CustomEvent('notif:leave-request-submitted', {
                                detail: data.row,
                            }),
                        );
                    },
                )
                // A leave request was reviewed by (possibly) another admin — pure
                // data-sync signal so every admin tab's scoreboard/activity table
                // stay in sync. No badge/drawer entry here (that only goes to the
                // employee themself, below).
                .listen(
                    '.leave-request-reviewed',
                    function (data: {
                        request: {
                            id: number;
                            status: string;
                            remarks: string | null;
                        };
                    }) {
                        window.dispatchEvent(
                            new CustomEvent(
                                'notif:leave-request-reviewed-admin',
                                { detail: data.request },
                            ),
                        );
                    },
                )
                // Employee cancelled their own request — pure data-sync signal so
                // every admin tab flips the row to "cancelled" immediately. This is
                // what stops an admin from approving/denying a request the employee
                // just pulled back out from under them.
                .listen(
                    '.leave-request-cancelled',
                    function (data: {
                        id: number;
                        previous_status: 'pending' | 'approved';
                        employee: string;
                    }) {
                        window.dispatchEvent(
                            new CustomEvent('notif:leave-request-cancelled', {
                                detail: data,
                            }),
                        );
                    },
                )
                .listen('.chat-message', onChatMessage);
        }

        echo.private('user.' + userId)
            .listen(
                '.account-approved',
                function (data: { message: string; url: string }) {
                    setUnreadCount(function (prev) {
                        return prev + 1;
                    });
                    window.dispatchEvent(
                        new CustomEvent('notif:new-notification', {
                            detail: data,
                        }),
                    );
                },
            )
            // A leave request of mine was approved/denied — drawer entry + badge,
            // plus the updated request/credit so EmployeeLeaveIndex.tsx can patch
            // its status badge, remarks and credit bar live.
            .listen(
                '.leave-request-reviewed',
                function (data: {
                    message: string;
                    url: string;
                    request: {
                        id: number;
                        status: string;
                        remarks: string | null;
                        leave_type: string;
                        type_code: string;
                    };
                    credit: {
                        type_code: string;
                        total: number;
                        used: number;
                        pending: number;
                        available: number;
                    } | null;
                }) {
                    setUnreadCount(function (prev) {
                        return prev + 1;
                    });
                    window.dispatchEvent(
                        new CustomEvent('notif:new-notification', {
                            detail: { message: data.message, url: data.url },
                        }),
                    );
                    window.dispatchEvent(
                        new CustomEvent('notif:leave-request-reviewed', {
                            detail: data,
                        }),
                    );
                },
            )
            // An ID request was sent (to HR) or moved on (to the employee) — drawer entry + badge, and the
            // ID pages reload their own lists.
            .listen(
                '.id-request-updated',
                function (data: { message: string; url: string }) {
                    setUnreadCount(function (prev) {
                        return prev + 1;
                    });
                    window.dispatchEvent(
                        new CustomEvent('notif:new-notification', {
                            detail: data,
                        }),
                    );
                    window.dispatchEvent(
                        new CustomEvent('notif:id-request-updated'),
                    );
                },
            )
            .listen('.chat-message', onChatMessage);

        return function () {
            if (isAdmin) echo.leave('admin.notifications');
            echo.leave('user.' + userId);
        };
    }, [userId, isAdmin, canApprove]);

    // Memos and announcements. A published memo gives a drawer entry + badge (the payload is only {message, url}; the memo is
    // read on its own page). Announcements also tell open pages to refresh. Everyone signed in listens; the server lets
    // only approved, verified accounts and HR join the channel.
    useEffect(() => {
        if (!userId || isApplicant) return;

        echo.private('memos')
            .listen(
                '.memo-published',
                function (data: { message: string; url: string }) {
                    setUnreadCount(function (prev) {
                        return prev + 1;
                    });
                    window.dispatchEvent(
                        new CustomEvent('notif:new-notification', {
                            detail: { message: data.message, url: data.url },
                        }),
                    );
                },
            )
            .listen(
                '.AnnouncementPosted',
                function (data: {
                    announcement: {
                        id: number;
                        title: string;
                        body: string | null;
                        date: string;
                        tag: string;
                        tagColor: string;
                    };
                }) {
                    // Update dashboard lists
                    window.dispatchEvent(
                        new CustomEvent('announcement:new', {
                            detail: data.announcement,
                        }),
                    );

                    // Push a notification into the drawer + bump the badge
                    setUnreadCount(function (prev) {
                        return prev + 1;
                    });
                    window.dispatchEvent(
                        new CustomEvent('notif:new-announcement', {
                            detail: data.announcement,
                        }),
                    );
                },
            )
            .listen('.AnnouncementDeleted', function (data: { id: number }) {
                window.dispatchEvent(
                    new CustomEvent('announcement:deleted', {
                        detail: { id: data.id },
                    }),
                );
            })
            .listen('.announcement.updated', (e: { payload: Announcement }) => {
                window.dispatchEvent(
                    new CustomEvent('announcement:updated', {
                        detail: e.payload,
                    }),
                );
            });

        return function () {
            echo.leave('memos');
        };
    }, [userId, isApplicant]);

    useEffect(() => {
        function onDecrement() {
            setUnreadCount(function (prev) {
                return Math.max(0, prev - 1);
            });
        }
        window.addEventListener('notif:decrement', onDecrement);
        return function () {
            window.removeEventListener('notif:decrement', onDecrement);
        };
    }, []);

    return (
        <>
            <NotificationDrawer
                open={drawerOpen}
                onClose={() => setDrawerOpen(false)}
                onUnreadChange={setUnreadCount}
            />

            <header className="sticky top-0 z-30 flex min-h-16 shrink-0 items-center gap-3 border-b border-gray-200 bg-white px-4 py-2 md:px-6">
                <SidebarTrigger className="-ml-1 cursor-pointer text-gray-600" />

                {title && (
                    <div className="min-w-0">
                        <h1 className="truncate text-xl leading-tight font-bold text-gray-900 md:text-2xl">
                            {title}
                        </h1>
                        {subtitle && (
                            <p className="text-xs leading-tight text-gray-500 sm:text-sm">
                                {subtitle}
                            </p>
                        )}
                    </div>
                )}

                <div className="ml-auto flex items-center gap-2 md:gap-3">
                    {actions}

                    {/* Phones switch from the account menu: a third button here would cut off the page title. */}
                    <button
                        type="button"
                        onClick={() =>
                            updateAppearance(isDark ? 'light' : 'dark')
                        }
                        aria-label={themeLabel}
                        title={themeLabel}
                        className="hidden size-10 shrink-0 cursor-pointer items-center justify-center rounded-md border border-gray-200 text-gray-700 transition hover:border-gray-400 sm:flex"
                    >
                        {isDark ? (
                            <Sun className="size-5" aria-hidden />
                        ) : (
                            <Moon className="size-5" aria-hidden />
                        )}
                    </button>

                    <button
                        type="button"
                        onClick={() => setDrawerOpen(true)}
                        aria-label={
                            unreadCount > 0
                                ? `Notifications, ${unreadCount} unread`
                                : 'Notifications'
                        }
                        className="relative flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-md border border-gray-200 text-gray-700 transition hover:border-gray-400 md:size-10"
                    >
                        <Bell className="size-5" aria-hidden />
                        {unreadCount > 0 && (
                            <span className="absolute -top-2 -right-2 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-700 px-1 text-xs font-bold text-white">
                                {unreadCount > 9 ? '9+' : unreadCount}
                            </span>
                        )}
                    </button>

                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <button
                                type="button"
                                aria-label="Account menu"
                                className="flex min-h-11 shrink-0 cursor-pointer items-center gap-2 rounded-md md:min-h-10"
                            >
                                <Avatar className="size-9">
                                    <AvatarImage src={user?.avatar} alt="" />
                                    <AvatarFallback className="bg-green-100 text-xs font-bold text-green-900">
                                        {getInitials(user?.name ?? '')}
                                    </AvatarFallback>
                                </Avatar>
                                <span className="hidden max-w-40 truncate text-sm font-bold text-gray-900 xl:block">
                                    {user?.name}
                                </span>
                            </button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent className="w-56" align="end">
                            <UserMenuContent user={user} />
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </header>

            {breadcrumbs.length > 1 && (
                <div className="flex w-full border-b border-sidebar-border/50 bg-white px-6 py-2">
                    <Breadcrumbs breadcrumbs={breadcrumbs} />
                </div>
            )}
        </>
    );
}
