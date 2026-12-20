import { Head, router, usePage } from '@inertiajs/react';
import { MessagesSquare } from 'lucide-react';
import { ChatThread } from '@/components/chat/chat-thread';
import { Panel } from '@/components/dashboard/panel';
import { PageBody } from '@/components/page-body';
import { useChatLive } from '@/hooks/use-chat-live';
import AppLayout from '@/layouts/app-layout';
import { show, store } from '@/routes/chat';
import type { ChatMessage } from '@/types/chat';

interface Props {
    messages: ChatMessage[];
    hasMore: boolean;
    limit: number;
    auth: { user: { id: number; roles?: string[] } };
    [key: string]: unknown;
}

const RELOAD = ['messages', 'hasMore', 'limit', 'unreadChatCount'];

export default function EmployeeChat() {
    const { messages, hasMore, limit, auth } = usePage<Props>().props;

    useChatLive(() => RELOAD);

    return (
        <AppLayout
            title="Messages"
            subtitle={
                auth.user.roles?.includes('applicant')
                    ? 'Talk with HR about your application and questions.'
                    : 'Talk with HR about your records, requests and questions.'
            }
        >
            <Head title="Messages" />

            <PageBody narrow>
                <Panel
                    title="HR"
                    icon={MessagesSquare}
                    className="flex h-[calc(100dvh-9rem)] min-h-[28rem] flex-col"
                >
                    <ChatThread
                        messages={messages}
                        hasMore={hasMore}
                        viewer="employee"
                        myId={auth.user.id}
                        postUrl={store().url}
                        onShowEarlier={() =>
                            router.get(
                                show().url,
                                { limit: limit + 50 },
                                {
                                    only: RELOAD,
                                    preserveState: true,
                                    preserveScroll: true,
                                    replace: true,
                                },
                            )
                        }
                        emptyText="No messages yet. Write to HR below."
                        notice="HR staff can read this chat. Do not send passwords."
                    />
                </Panel>
            </PageBody>
        </AppLayout>
    );
}
