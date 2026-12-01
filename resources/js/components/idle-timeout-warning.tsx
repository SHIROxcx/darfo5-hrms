import { router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { idleLogout, keepAlive } from '@/routes/session';

// Warns before an idle session ends, and signs the person out when the time runs out.
//
// "Idle" means no real input (click, key, scroll, touch). The server session only renews when a request is made, so while the
// person is active a small keep-alive request goes out now and then. Time is always compared with Date.now(): background tabs
// slow their timers down, so counting ticks would drift.
const WARN_MINUTES = 5; // the warning appears this long before the session ends
const PING_MINUTES = 10; // while active, renew the server session at most this often
const MINUTE = 60_000;
const STORAGE_KEY = 'hris.lastInput'; // shared by every tab, so a person active in one tab is never signed out from another
const INPUT_EVENTS = [
    'pointerdown',
    'keydown',
    'scroll',
    'touchstart',
] as const;

// Storage can be blocked (private mode, browser settings): then this tab simply uses its own clock.
function readSharedInput(): number {
    try {
        return Number(localStorage.getItem(STORAGE_KEY)) || 0;
    } catch {
        return 0;
    }
}

function writeSharedInput(time: number): void {
    try {
        localStorage.setItem(STORAGE_KEY, String(time));
    } catch {
        // ignored on purpose, see above
    }
}

function xsrfToken(): string {
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

function clock(ms: number): string {
    const seconds = Math.max(0, Math.ceil(ms / 1000));

    return `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
}

export default function IdleTimeoutWarning() {
    const { sessionLifetime } = usePage<{ sessionLifetime: number }>().props;
    const [msLeft, setMsLeft] = useState<number | null>(null); // null = the warning is hidden
    // Set to the real time when the effect starts (reading the clock while rendering is not allowed).
    const lastInput = useRef(0);
    const lastPing = useRef(0);
    const warningShown = useRef(false);
    const signingOut = useRef(false);

    useEffect(() => {
        if (!sessionLifetime || sessionLifetime <= 0) {
            return;
        }

        const lifetimeMs = sessionLifetime * MINUTE;
        const warnMs = Math.min(WARN_MINUTES, sessionLifetime / 2) * MINUTE;

        const ping = () => {
            lastPing.current = Date.now();
            fetch(keepAlive().url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': xsrfToken(),
                },
            })
                .then((response) => {
                    // The account lost access or the session is gone already: go to the login page.
                    if (response.status === 401 || response.status === 419) {
                        window.location.assign('/login');
                    }
                })
                .catch(() => {
                    // Offline for a moment: the next ping or the countdown deals with it.
                });
        };

        const signOut = () => {
            if (signingOut.current) {
                return;
            }
            signingOut.current = true;
            // If it fails (offline), the next tick tries again.
            router.post(
                idleLogout().url,
                {},
                {
                    onFinish: () => {
                        signingOut.current = false;
                    },
                },
            );
        };

        const onInput = () => {
            const now = Date.now();

            // Scrolling fires many events a second; one record a second is plenty for a limit measured in minutes.
            if (!warningShown.current && now - lastInput.current < 1000) {
                return;
            }

            lastInput.current = now;
            writeSharedInput(now);

            // While the warning is up, renew at once (but not on every key repeat). Otherwise the tick below does it.
            if (warningShown.current && now - lastPing.current >= 5000) {
                ping();
            }
        };

        // Short enough for a small session lifetime too.
        const pingMs = Math.min(PING_MINUTES, sessionLifetime / 4) * MINUTE;

        const tick = () => {
            const latest = Math.max(lastInput.current, readSharedInput());
            const left = lifetimeMs - (Date.now() - latest);

            if (left <= 0) {
                signOut();

                return;
            }

            // The server counts from its last request, this countdown from the last input. So one request must follow
            // the last input, or the server session ends while "Stay signed in" is still on screen.
            if (
                latest > lastPing.current &&
                Date.now() - lastPing.current >= pingMs
            ) {
                ping();
            }

            warningShown.current = left <= warnMs;
            setMsLeft(warningShown.current ? left : null);
        };

        const start = Date.now();
        lastInput.current = start;
        lastPing.current = start;
        writeSharedInput(start);
        INPUT_EVENTS.forEach((name) =>
            window.addEventListener(name, onInput, {
                passive: true,
                capture: true,
            }),
        );
        // Every Inertia visit is a request, so it renews the server session by itself.
        const stopListening = router.on('finish', () => {
            lastPing.current = Date.now();
        });
        const timer = window.setInterval(tick, 1000);

        return () => {
            INPUT_EVENTS.forEach((name) =>
                window.removeEventListener(name, onInput, { capture: true }),
            );
            stopListening();
            window.clearInterval(timer);
        };
    }, [sessionLifetime]);

    // Any click, key press or scroll counts as "still here" and closes the warning on the next tick, so staying signed in
    // is: press the button, press Escape, or just carry on working.
    const stay = () => {
        const now = Date.now();
        lastInput.current = now;
        writeSharedInput(now);
        warningShown.current = false;
        setMsLeft(null);
    };

    return (
        <Dialog open={msLeft !== null} onOpenChange={(open) => !open && stay()}>
            <DialogContent>
                <DialogTitle>Are you still there?</DialogTitle>
                <DialogDescription>
                    For your security you will be signed out in{' '}
                    {clock(msLeft ?? 0)} because there has been no activity.
                </DialogDescription>
                <DialogFooter className="gap-2">
                    <Button
                        variant="secondary"
                        onClick={() => router.post(idleLogout().url)}
                    >
                        Log out now
                    </Button>
                    <Button onClick={stay}>Stay signed in</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
