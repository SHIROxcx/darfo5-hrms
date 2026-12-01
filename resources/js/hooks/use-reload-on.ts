import { router } from '@inertiajs/react';
import { useEffect } from 'react';

/** Reloads just the named page props when one of these window events fires (the top bar turns live broadcasts into them). */
export function useReloadOn(events: string[], only: string[]): void {
    const eventList = events.join(' ');
    const propList = only.join(' ');

    useEffect(() => {
        const names = eventList.split(' ');
        const reload = () => router.reload({ only: propList.split(' ') });
        names.forEach((name) => window.addEventListener(name, reload));

        return () =>
            names.forEach((name) => window.removeEventListener(name, reload));
    }, [eventList, propList]);
}
