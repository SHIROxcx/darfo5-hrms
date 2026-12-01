import { useEffect, useRef, useState } from 'react';
import InputError from '@/components/input-error';

// Google reCAPTCHA v2, the "I'm not a robot" box (used when CAPTCHA_DRIVER=recaptcha). Google's script runs the box and
// hands back a one-time answer; it is sent as the "captcha" field and checked by App\Support\Captcha::passesRecaptcha.

interface Recaptcha {
    render(
        element: HTMLElement,
        options: {
            sitekey: string;
            callback: (answer: string) => void;
            'expired-callback': () => void;
        },
    ): number;
    reset(widget: number): void;
}

declare global {
    interface Window {
        grecaptcha?: Recaptcha;
        hrisRecaptchaReady?: () => void;
    }
}

let loading: Promise<Recaptcha> | null = null;

/** Adds Google's script once for the whole app; a failed load can be tried again. */
function loadRecaptcha(): Promise<Recaptcha> {
    loading ??= new Promise((resolve, reject) => {
        window.hrisRecaptchaReady = () => resolve(window.grecaptcha!);

        const script = document.createElement('script');
        script.src =
            'https://www.google.com/recaptcha/api.js?onload=hrisRecaptchaReady&render=explicit';
        script.async = true;
        script.onerror = () => {
            loading = null;
            script.remove();
            reject(new Error('reCAPTCHA could not be loaded'));
        };
        document.head.appendChild(script);
    });

    return loading;
}

interface Props {
    siteKey: string;
    error?: string;
    /** The form's "sending" flag. An answer works once, so the box is cleared when a send finishes. */
    processing?: boolean;
    value?: string;
    onChange?: (value: string) => void;
}

export default function RecaptchaBox({
    siteKey,
    error,
    processing = false,
    value,
    onChange,
}: Props) {
    const box = useRef<HTMLDivElement>(null);
    const widget = useRef<number | null>(null);
    const wasProcessing = useRef(false);
    const [answer, setAnswer] = useState('');
    const [failed, setFailed] = useState(false);
    const [attempt, setAttempt] = useState(0);

    // Google keeps the callbacks it was first given, so they go through a ref that always points at the newest setter.
    const set = useRef<(next: string) => void>(setAnswer);
    useEffect(() => {
        set.current = onChange ?? setAnswer;
    }, [onChange]);

    useEffect(() => {
        let cancelled = false;

        loadRecaptcha()
            .then((recaptcha) => {
                if (cancelled || !box.current || widget.current !== null) {
                    return;
                }
                set.current(''); // a new, unticked box: forget any answer the form still holds
                widget.current = recaptcha.render(box.current, {
                    sitekey: siteKey,
                    callback: (next) => set.current(next),
                    'expired-callback': () => set.current(''),
                });
            })
            .catch(() => {
                if (!cancelled) {
                    setFailed(true);
                }
            });

        return () => {
            cancelled = true;
        };
    }, [siteKey, attempt]);

    useEffect(() => {
        if (wasProcessing.current && !processing && widget.current !== null) {
            window.grecaptcha?.reset(widget.current);
            set.current('');
        }
        wasProcessing.current = processing;
    }, [processing]);

    return (
        <div>
            <span className="mb-1 block text-sm font-medium text-gray-700">
                Security check
            </span>
            <div ref={box} />
            {failed && (
                <p className="text-xs text-gray-600" role="alert">
                    The &ldquo;I&rsquo;m not a robot&rdquo; box could not be
                    loaded. Check the internet connection, then{' '}
                    <button
                        type="button"
                        className="cursor-pointer font-medium text-green-700 underline"
                        onClick={() => {
                            setFailed(false);
                            setAttempt((n) => n + 1);
                        }}
                    >
                        try again
                    </button>
                    .
                </p>
            )}
            <input type="hidden" name="captcha" value={value ?? answer} />
            <InputError message={error} className="mt-1 text-xs" role="alert" />
        </div>
    );
}
