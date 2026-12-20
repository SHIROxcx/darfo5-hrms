import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft, MessagesSquare, User } from 'lucide-react';
import { useEffect, useState } from 'react';
import { ChatThread } from '@/components/chat/chat-thread';
import { Panel, PanelEmpty, panelButton } from '@/components/dashboard/panel';
import { PageBody } from '@/components/page-body';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Input } from '@/components/ui/input';
import { useChatLive } from '@/hooks/use-chat-live';
import { useInitials } from '@/hooks/use-initials';
import { useDebouncedValue } from '@/hooks/useDebouncedValue';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { show as applicantShow } from '@/routes/admin/applicants';
import { index, show, store } from '@/routes/admin/chat';
import { user as profileOf } from '@/routes/profile/show';
import type { ChatMessage } from '@/types/chat';

interface Thread {
    employee_id: number;
    name: string;
    photo: string | null;
    preview: string | null;
    applicant: boolean;
    last_from_employee: boolean;
    last_message_at: string | null;
    unread: boolean;
}

interface Active {
    employee: {
        id: number;
        name: string;
        photo: string | null;
        applicant: boolean;
        position: string | null;
        division: string | null;
    };
    messages: ChatMessage[];
    hasMore: boolean;
    limit: number;
}

interface Person {
    id: number;
    name: string;
    photo: string | null;
    applicant: boolean;
}

interface Props {
    threads: Thread[];
    /** Employees and applicants matching the search who have no chat yet; `detail` helps HR pick the right one. */
    people: (Person & { detail: string; note: string | null })[];
    pagination: { page: number; lastPage: number; total: number };
    q: string;
    active: Active | null;
    unreadChatCount: number;
    auth: { user: { id: number } };
    [key: string]: unknown;
}

const LIST_PROPS = ['threads', 'people', 'pagination', 'q', 'unreadChatCount'];

function shortTime(iso: string | null): string {
    if (!iso) return '';
    const date = new Date(iso);

    return date.toDateString() === new Date().toDateString()
        ? date.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' })
        : date.toLocaleDateString([], { month: 'short', day: 'numeric' });
}

function PersonAvatar({
    name,
    photo,
    className,
}: {
    name: string;
    photo: string | null;
    className?: string;
}) {
    const getInitials = useInitials();

    return (
        <Avatar className={cn('size-10', className)}>
            <AvatarImage src={photo ? `/storage/${photo}` : undefined} alt="" />
            <AvatarFallback className="bg-green-100 text-xs font-bold text-green-900">
                {getInitials(name)}
            </AvatarFallback>
        </Avatar>
    );
}

/** Marks a chat or search result as an applicant (not yet an employee). */
function ApplicantTag() {
    return (
        <span className="ml-2 rounded-full bg-gray-100 px-2 py-0.5 text-xs font-bold text-gray-700">
            Applicant
        </span>
    );
}

function SectionLabel({ children }: { children: string }) {
    return (
        <h3 className="border-y border-gray-200 bg-gray-50 px-3 py-1.5 text-xs font-bold text-gray-500">
            {children}
        </h3>
    );
}

export default function AdminChat() {
    const {
        threads,
        // A page still open from before this existed has no people yet.
        people = [],
        pagination,
        q,
        active,
        unreadChatCount,
        auth,
    } = usePage<Props>().props;
    const hasPeople = people.length > 0;

    const [search, setSearch] = useState(q);
    const debounced = useDebouncedValue(search, 300);

    useEffect(() => {
        if (debounced === q) return;
        router.get(
            window.location.pathname,
            debounced ? { q: debounced } : {},
            { only: LIST_PROPS, preserveState: true, replace: true },
        );
    }, [debounced, q]);

    useChatLive((employeeId) =>
        employeeId === active?.employee.id
            ? [...LIST_PROPS, 'active']
            : LIST_PROPS,
    );

    function goToPage(page: number) {
        router.get(
            window.location.pathname,
            { ...(q ? { q } : {}), page },
            { only: LIST_PROPS, preserveState: true, preserveScroll: true },
        );
    }

    const panelHeight = 'flex h-[calc(100dvh-9rem)] min-h-[28rem] flex-col';

    return (
        <AppLayout
            title="Messages"
            subtitle="Chats with employees and applicants. Every HR staff member sees the same chats."
        >
            <Head title="Messages" />

            <PageBody>
                <div className="grid gap-4 md:grid-cols-[22rem_minmax(0,1fr)]">
                    <Panel
                        title="Chats"
                        icon={MessagesSquare}
                        count={unreadChatCount}
                        className={cn(panelHeight, active && 'hidden md:flex')}
                        footer={
                            pagination.lastPage > 1 ? (
                                <span className="flex items-center justify-between">
                                    <button
                                        type="button"
                                        disabled={pagination.page <= 1}
                                        onClick={() =>
                                            goToPage(pagination.page - 1)
                                        }
                                        className="min-h-9 cursor-pointer font-bold text-green-800 hover:underline disabled:cursor-not-allowed disabled:text-gray-400 disabled:no-underline"
                                    >
                                        Previous
                                    </button>
                                    Page {pagination.page} of{' '}
                                    {pagination.lastPage}
                                    <button
                                        type="button"
                                        disabled={
                                            pagination.page >=
                                            pagination.lastPage
                                        }
                                        onClick={() =>
                                            goToPage(pagination.page + 1)
                                        }
                                        className="min-h-9 cursor-pointer font-bold text-green-800 hover:underline disabled:cursor-not-allowed disabled:text-gray-400 disabled:no-underline"
                                    >
                                        Next
                                    </button>
                                </span>
                            ) : undefined
                        }
                    >
                        <div className="border-b border-gray-200 p-3">
                            <Input
                                type="search"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Search chats or find a person"
                                aria-label="Search chats, or find an employee or applicant to start a new chat"
                                className="h-11 md:h-10"
                            />
                        </div>
                        <div className="min-h-0 flex-1 overflow-y-auto">
                            {threads.length === 0 && !hasPeople && (
                                <PanelEmpty>
                                    {q
                                        ? 'No chat or employee matches that name.'
                                        : 'No chats yet. Search for an employee or applicant above to start one.'}
                                </PanelEmpty>
                            )}
                            {threads.length > 0 && (
                                <>
                                    {hasPeople && (
                                        <SectionLabel>Chats</SectionLabel>
                                    )}
                                    <ul className="divide-y divide-gray-100">
                                        {threads.map((thread) => {
                                            const open =
                                                active?.employee.id ===
                                                thread.employee_id;

                                            return (
                                                <li key={thread.employee_id}>
                                                    <Link
                                                        href={
                                                            show(
                                                                thread.employee_id,
                                                                {
                                                                    query: q
                                                                        ? { q }
                                                                        : undefined,
                                                                },
                                                            ).url
                                                        }
                                                        aria-current={
                                                            open
                                                                ? 'page'
                                                                : undefined
                                                        }
                                                        className={cn(
                                                            'flex min-h-16 items-center gap-3 px-3 py-2.5 transition hover:bg-gray-50',
                                                            open &&
                                                                'bg-green-50',
                                                        )}
                                                    >
                                                        <PersonAvatar
                                                            name={thread.name}
                                                            photo={thread.photo}
                                                        />
                                                        <span className="min-w-0 flex-1">
                                                            <span className="flex items-baseline justify-between gap-2">
                                                                <span
                                                                    className={cn(
                                                                        'truncate text-sm text-gray-900',
                                                                        thread.unread
                                                                            ? 'font-bold'
                                                                            : 'font-medium',
                                                                    )}
                                                                >
                                                                    {
                                                                        thread.name
                                                                    }
                                                                    {thread.applicant && (
                                                                        <ApplicantTag />
                                                                    )}
                                                                </span>
                                                                <span className="shrink-0 text-xs text-gray-500">
                                                                    {shortTime(
                                                                        thread.last_message_at,
                                                                    )}
                                                                </span>
                                                            </span>
                                                            <span className="flex items-center gap-2">
                                                                <span
                                                                    className={cn(
                                                                        'min-w-0 flex-1 truncate text-sm',
                                                                        thread.unread
                                                                            ? 'font-bold text-gray-900'
                                                                            : 'text-gray-500',
                                                                    )}
                                                                >
                                                                    {!thread.last_from_employee &&
                                                                        'HR: '}
                                                                    {
                                                                        thread.preview
                                                                    }
                                                                </span>
                                                                {thread.unread && (
                                                                    <span
                                                                        className="size-2.5 shrink-0 rounded-full bg-red-700"
                                                                        role="img"
                                                                        aria-label="Unread"
                                                                    />
                                                                )}
                                                            </span>
                                                        </span>
                                                    </Link>
                                                </li>
                                            );
                                        })}
                                    </ul>
                                </>
                            )}
                            {people.length > 0 && (
                                <>
                                    <SectionLabel>
                                        Start a new chat
                                    </SectionLabel>
                                    <ul className="divide-y divide-gray-100">
                                        {people.map((person) => (
                                            <li key={person.id}>
                                                <Link
                                                    href={
                                                        show(person.id, {
                                                            query: { q },
                                                        }).url
                                                    }
                                                    className={cn(
                                                        'flex min-h-16 items-center gap-3 px-3 py-2.5 transition hover:bg-gray-50',
                                                        active?.employee.id ===
                                                            person.id &&
                                                            'bg-green-50',
                                                    )}
                                                >
                                                    <PersonAvatar
                                                        name={person.name}
                                                        photo={person.photo}
                                                    />
                                                    <span className="min-w-0 flex-1">
                                                        <span className="block truncate text-sm font-medium text-gray-900">
                                                            {person.name}
                                                            {person.applicant && (
                                                                <ApplicantTag />
                                                            )}
                                                        </span>
                                                        <span className="block truncate text-sm text-gray-500">
                                                            {person.detail}
                                                        </span>
                                                        {person.note && (
                                                            <span className="block truncate text-xs font-medium text-amber-800">
                                                                {person.note}
                                                            </span>
                                                        )}
                                                    </span>
                                                </Link>
                                            </li>
                                        ))}
                                    </ul>
                                </>
                            )}
                        </div>
                    </Panel>

                    {active ? (
                        <Panel
                            title={active.employee.name}
                            icon={MessagesSquare}
                            className={panelHeight}
                            action={
                                <span className="flex items-center gap-2">
                                    <Link
                                        href={
                                            index({
                                                query: q ? { q } : undefined,
                                            }).url
                                        }
                                        className={cn(panelButton, 'md:hidden')}
                                    >
                                        <ArrowLeft
                                            className="size-4"
                                            aria-hidden
                                        />
                                        All chats
                                    </Link>
                                    <Link
                                        href={
                                            active.employee.applicant
                                                ? applicantShow(
                                                      active.employee.id,
                                                  ).url
                                                : profileOf(active.employee.id)
                                                      .url
                                        }
                                        className={panelButton}
                                    >
                                        <User className="size-4" aria-hidden />
                                        Profile
                                    </Link>
                                </span>
                            }
                        >
                            {(active.employee.applicant ||
                                active.employee.position ||
                                active.employee.division) && (
                                <p className="border-b border-gray-200 px-4 py-2 text-sm text-gray-500">
                                    {active.employee.applicant
                                        ? 'Applicant'
                                        : [
                                              active.employee.position,
                                              active.employee.division,
                                          ]
                                              .filter(Boolean)
                                              .join(' · ')}
                                </p>
                            )}
                            <ChatThread
                                key={active.employee.id}
                                messages={active.messages}
                                hasMore={active.hasMore}
                                viewer="hr"
                                myId={auth.user.id}
                                postUrl={store(active.employee.id).url}
                                onShowEarlier={() =>
                                    router.get(
                                        window.location.pathname,
                                        {
                                            ...(q ? { q } : {}),
                                            limit: active.limit + 50,
                                        },
                                        {
                                            only: ['active'],
                                            preserveState: true,
                                            preserveScroll: true,
                                            replace: true,
                                        },
                                    )
                                }
                                emptyText={`No messages yet. Write to ${active.employee.name} below.`}
                                notice="Every HR staff member can read and answer this chat. Do not send passwords."
                            />
                        </Panel>
                    ) : (
                        <Panel
                            title="Pick a chat"
                            icon={MessagesSquare}
                            className={cn(panelHeight, 'hidden md:flex')}
                        >
                            <PanelEmpty>
                                Choose a chat on the left to read it and answer.
                            </PanelEmpty>
                        </Panel>
                    )}
                </div>
            </PageBody>
        </AppLayout>
    );
}
