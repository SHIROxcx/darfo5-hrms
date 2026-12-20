import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

/**
 * Chats waiting for this person, for the badge on the Messages menu item. Starts from the server's count and grows
 * when the top bar announces a new unread chat (`chat:unread-bump`); a new page load brings the server's count back.
 */
export function useChatUnread(): number {
    const { unreadChatCount } = usePage<{ unreadChatCount?: number }>().props;
    const fromServer = unreadChatCount ?? 0;
    const [count, setCount] = useState(fromServer);
    const [seen, setSeen] = useState(fromServer);

    if (seen !== fromServer) {
        setSeen(fromServer);
        setCount(fromServer);
    }

    useEffect(() => {
        const bump = () => setCount((c) => c + 1);
        window.addEventListener('chat:unread-bump', bump);

        return () => window.removeEventListener('chat:unread-bump', bump);
    }, []);

    return count;
}
