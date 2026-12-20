import { useForm } from '@inertiajs/react';
import { Lock, Send } from 'lucide-react';
import {
    useLayoutEffect,
    useRef,
    type FormEvent,
    type KeyboardEvent,
} from 'react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import type { ChatMessage } from '@/types/chat';

const MAX_LENGTH = 2000;

function dayLabel(iso: string): string {
    const day = new Date(iso);
    const today = new Date();
    const yesterday = new Date();
    yesterday.setDate(today.getDate() - 1);

    if (day.toDateString() === today.toDateString()) return 'Today';
    if (day.toDateString() === yesterday.toDateString()) return 'Yesterday';

    return day.toLocaleDateString(undefined, {
        weekday: 'long',
        month: 'long',
        day: 'numeric',
        year: day.getFullYear() === today.getFullYear() ? undefined : 'numeric',
    });
}

/**
 * The messages of one chat and the box to answer in. Used by the employee's page and by HR's inbox.
 * Mount it with `key` set to the chat, so opening another chat starts at the bottom again.
 */
export function ChatThread({
    messages,
    hasMore,
    viewer,
    myId,
    postUrl,
    onShowEarlier,
    emptyText,
    notice,
}: {
    messages: ChatMessage[];
    hasMore: boolean;
    /** Which side is looking: the employee, or an HR staff member (`myId` tells HR colleagues apart). */
    viewer: 'employee' | 'hr';
    myId: number;
    postUrl: string;
    onShowEarlier: () => void;
    emptyText: string;
    notice: string;
}) {
    const form = useForm({ body: '' });
    const listRef = useRef<HTMLDivElement>(null);
    // Follow new messages only while the person is at the bottom (or has just sent one); reading older ones stays put.
    const stick = useRef(true);
    const lastId = messages.length ? messages[messages.length - 1].id : 0;

    useLayoutEffect(() => {
        const list = listRef.current;
        if (list && stick.current) list.scrollTop = list.scrollHeight;
    }, [lastId]);

    function send(event?: FormEvent) {
        event?.preventDefault();
        if (!form.data.body.trim() || form.processing) return;

        stick.current = true;
        form.post(postUrl, {
            preserveScroll: true,
            onSuccess: () => form.reset('body'),
        });
    }

    function onKeyDown(event: KeyboardEvent<HTMLTextAreaElement>) {
        if (
            event.key === 'Enter' &&
            !event.shiftKey &&
            !event.nativeEvent.isComposing
        ) {
            event.preventDefault();
            send();
        }
    }

    return (
        <div className="flex min-h-0 flex-1 flex-col">
            <p className="flex items-center gap-1.5 border-b border-gray-200 px-4 py-2 text-xs text-gray-500">
                <Lock className="size-3.5 shrink-0" aria-hidden />
                {notice}
            </p>

            <div
                ref={listRef}
                onScroll={(event) => {
                    const list = event.currentTarget;
                    stick.current =
                        list.scrollHeight - list.scrollTop - list.clientHeight <
                        120;
                }}
                role="log"
                aria-label="Messages"
                className="min-h-0 flex-1 space-y-1.5 overflow-y-auto bg-gray-50 px-3 py-4 md:px-5"
            >
                {hasMore && (
                    <div className="pb-2 text-center">
                        <button
                            type="button"
                            onClick={onShowEarlier}
                            className="min-h-11 cursor-pointer rounded-md px-3 text-sm font-bold text-green-800 hover:underline md:min-h-9"
                        >
                            Show earlier messages
                        </button>
                    </div>
                )}

                {messages.length === 0 && (
                    <p className="py-10 text-center text-sm text-gray-500">
                        {emptyText}
                    </p>
                )}

                {messages.map((message, index) => {
                    const day = dayLabel(message.created_at);
                    const showDay =
                        index === 0 ||
                        day !== dayLabel(messages[index - 1].created_at);
                    const mine = message.from === viewer;
                    // An employee sees which HR staff member wrote; HR sees "You" or the colleague's name.
                    const label =
                        message.from === 'hr' &&
                        (viewer === 'employee' || message.sender_id !== myId)
                            ? (message.sender_name ?? 'HR')
                            : message.from === 'hr'
                              ? 'You'
                              : null;

                    return (
                        <div key={message.id}>
                            {showDay && (
                                <p className="py-2 text-center text-xs font-bold text-gray-500">
                                    {day}
                                </p>
                            )}
                            <div
                                className={cn(
                                    'flex flex-col',
                                    mine ? 'items-end' : 'items-start',
                                )}
                            >
                                {label && (
                                    <span className="px-1 text-xs text-gray-500">
                                        {label}
                                    </span>
                                )}
                                <div
                                    className={cn(
                                        'max-w-[85%] rounded-2xl px-3.5 py-2 text-sm leading-relaxed break-words whitespace-pre-wrap md:max-w-[70%]',
                                        mine
                                            ? 'rounded-br-sm bg-green-700 text-white'
                                            : 'rounded-bl-sm border border-gray-200 bg-white text-gray-900',
                                    )}
                                >
                                    {message.body}
                                </div>
                                <span className="px-1 text-[11px] text-gray-500">
                                    {new Date(
                                        message.created_at,
                                    ).toLocaleTimeString([], {
                                        hour: 'numeric',
                                        minute: '2-digit',
                                    })}
                                </span>
                            </div>
                        </div>
                    );
                })}
            </div>

            <form
                onSubmit={send}
                className="border-t border-gray-200 bg-white p-3"
            >
                <label htmlFor="chat-body" className="sr-only">
                    Write a message
                </label>
                <textarea
                    id="chat-body"
                    value={form.data.body}
                    onChange={(event) =>
                        form.setData('body', event.target.value)
                    }
                    onKeyDown={onKeyDown}
                    maxLength={MAX_LENGTH}
                    rows={2}
                    placeholder="Write a message. Enter sends, Shift+Enter starts a new line."
                    className="w-full resize-none rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-900 focus:border-green-700 focus:ring-2 focus:ring-green-700/30 focus:outline-none"
                />
                {form.errors.body && (
                    <p role="alert" className="mt-1 text-sm text-red-700">
                        {form.errors.body}
                    </p>
                )}
                <div className="mt-2 flex items-center justify-between gap-3">
                    <span className="text-xs text-gray-500">
                        {form.data.body.length > MAX_LENGTH - 200 &&
                            `${form.data.body.length} / ${MAX_LENGTH}`}
                    </span>
                    <Button
                        type="submit"
                        disabled={!form.data.body.trim() || form.processing}
                        className="h-11 gap-2 font-bold md:h-10"
                    >
                        {form.processing ? (
                            <Spinner />
                        ) : (
                            <Send className="size-4" aria-hidden />
                        )}
                        Send
                    </Button>
                </div>
            </form>
        </div>
    );
}
