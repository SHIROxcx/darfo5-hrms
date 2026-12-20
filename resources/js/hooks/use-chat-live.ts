import { router } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import type { ChatMessagePush } from '@/types/chat';

/**
 * Reloads the named page props when a chat message arrives (the top bar turns the live push into the `chat:message`
 * window event). `propsFor` says which props to reload for the employee the message belongs to. A hidden tab waits until
 * it is shown again, because reloading a chat page is what marks it read.
 */
export function useChatLive(propsFor: (employeeId: number) => string[]): void {
    const latest = useRef(propsFor);

    useEffect(() => {
        latest.current = propsFor;
    });

    useEffect(() => {
        const pending = new Set<string>();
        let timer: ReturnType<typeof setTimeout> | undefined;

        function flush() {
            if (document.visibilityState !== 'visible' || pending.size === 0)
                return;
            const only = [...pending];
            pending.clear();
            router.reload({ only });
        }

        function onMessage(event: Event) {
            const push = (event as CustomEvent<ChatMessagePush>).detail;
            latest.current(push.employee_id).forEach((p) => pending.add(p));
            clearTimeout(timer);
            timer = setTimeout(flush, 200);
        }

        window.addEventListener('chat:message', onMessage);
        document.addEventListener('visibilitychange', flush);

        return () => {
            clearTimeout(timer);
            window.removeEventListener('chat:message', onMessage);
            document.removeEventListener('visibilitychange', flush);
        };
    }, []);
}
