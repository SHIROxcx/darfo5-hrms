import { Head, router, usePage } from '@inertiajs/react';
import { Mail } from 'lucide-react';
import { useState } from 'react';
import { Panel } from '@/components/dashboard/panel';
import { PageBody } from '@/components/page-body';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { update } from '@/routes/admin/settings/chat';

interface Props {
    /** Email an employee who still has unread messages from HR. */
    emailAlerts: boolean;
    [key: string]: unknown;
}

export default function ChatSettings() {
    const { emailAlerts } = usePage<Props>().props;
    const [saving, setSaving] = useState(false);

    return (
        <AppLayout
            title="Chat Email Alerts"
            subtitle="Choose whether employees get an email when they have unread messages from HR."
        >
            <Head title="Chat Email Alerts" />

            <PageBody narrow>
                <Panel
                    title="Email employees about unread messages"
                    icon={Mail}
                >
                    <div className="flex flex-wrap items-center gap-4 px-4 py-4">
                        <p
                            id="chat-email-label"
                            className="min-w-0 flex-1 text-sm text-gray-700"
                        >
                            {emailAlerts
                                ? 'On. An employee who has not read your messages after about 10 minutes gets one email, like “You have 3 unread messages from HR”. The email never shows the messages.'
                                : 'Off. Employees see your messages only in the system and on the bell.'}
                        </p>
                        <button
                            type="button"
                            role="switch"
                            aria-checked={emailAlerts}
                            aria-labelledby="chat-email-label"
                            disabled={saving}
                            onClick={() =>
                                router.put(
                                    update().url,
                                    { enabled: !emailAlerts },
                                    {
                                        preserveScroll: true,
                                        onStart: () => setSaving(true),
                                        onFinish: () => setSaving(false),
                                    },
                                )
                            }
                            className={cn(
                                'relative h-7 w-12 shrink-0 cursor-pointer rounded-full transition disabled:cursor-wait disabled:opacity-60',
                                emailAlerts ? 'bg-green-700' : 'bg-gray-300',
                            )}
                        >
                            <span
                                aria-hidden
                                className={cn(
                                    'absolute top-0.5 left-0.5 size-6 rounded-full bg-white shadow transition-transform',
                                    emailAlerts && 'translate-x-5',
                                )}
                            />
                        </button>
                    </div>
                </Panel>
            </PageBody>
        </AppLayout>
    );
}
