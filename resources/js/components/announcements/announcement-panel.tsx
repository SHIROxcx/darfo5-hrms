import { ExternalLink, Megaphone, Paperclip, Trash2 } from 'lucide-react';
import { useEffect, useState, type ReactNode } from 'react';
import { fileIcon } from '@/components/announcements/file-icon';
import { DateBlock } from '@/components/dashboard/date-block';
import { Panel, PanelEmpty } from '@/components/dashboard/panel';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import type { Announcement } from '@/types/announcement';

const PREVIEW = 3;

interface Props {
    announcements: Announcement[];
    /** Button in the panel's title bar. */
    action?: ReactNode;
    /** Given only on the HR dashboard; the server checks the role again. */
    onEdit?: (announcement: Announcement) => void;
    onDelete?: (announcement: Announcement) => void;
}

function Tag({ announcement }: { announcement: Announcement }) {
    return announcement.tag === 'General' ? null : (
        <span
            className={`rounded-full px-2 text-xs font-bold ${announcement.tagColor}`}
        >
            {announcement.tag}
        </span>
    );
}

export function AnnouncementPanel({
    announcements: initial,
    action,
    onEdit,
    onDelete,
}: Props) {
    const [announcements, setAnnouncements] = useState(initial);
    const [expanded, setExpanded] = useState(false);
    const [viewingId, setViewingId] = useState<number | null>(null);
    const viewing = announcements.find((a) => a.id === viewingId);

    // Fresh props (after posting, editing or deleting) win over what the live events built up.
    const [fromServer, setFromServer] = useState(initial);
    if (fromServer !== initial) {
        setFromServer(initial);
        setAnnouncements(initial);
    }

    useEffect(() => {
        const added = (e: Event) => {
            const next = (e as CustomEvent<Announcement>).detail;
            setAnnouncements((list) =>
                list.some((a) => a.id === next.id) ? list : [next, ...list],
            );
        };
        const removed = (e: Event) => {
            const { id } = (e as CustomEvent<{ id: number }>).detail;
            setAnnouncements((list) => list.filter((a) => a.id !== id));
        };
        const changed = (e: Event) => {
            const next = (e as CustomEvent<Announcement>).detail;
            setAnnouncements((list) =>
                list.map((a) => (a.id === next.id ? next : a)),
            );
        };
        window.addEventListener('announcement:new', added);
        window.addEventListener('announcement:deleted', removed);
        window.addEventListener('announcement:updated', changed);

        return () => {
            window.removeEventListener('announcement:new', added);
            window.removeEventListener('announcement:deleted', removed);
            window.removeEventListener('announcement:updated', changed);
        };
    }, []);

    // The notification drawer links to this panel.
    useEffect(() => {
        if (window.location.hash !== '#announcements-panel') return;
        const timer = setTimeout(
            () =>
                document
                    .getElementById('announcements-panel')
                    ?.scrollIntoView({ behavior: 'smooth', block: 'start' }),
            300,
        );

        return () => clearTimeout(timer);
    }, []);

    return (
        <>
            <Panel
                id="announcements-panel"
                title="Announcements"
                icon={Megaphone}
                action={action}
            >
                {announcements.length === 0 ? (
                    <PanelEmpty>No announcements posted.</PanelEmpty>
                ) : (
                    <ul className="divide-y divide-gray-200">
                        {(expanded
                            ? announcements
                            : announcements.slice(0, PREVIEW)
                        ).map((a) => (
                            <li key={a.id}>
                                <button
                                    type="button"
                                    onClick={() => setViewingId(a.id)}
                                    className="flex w-full cursor-pointer items-center gap-3 px-4 py-3 text-left hover:bg-gray-50"
                                >
                                    <DateBlock date={new Date(a.date)} />
                                    <span className="min-w-0">
                                        <span className="block font-bold break-words text-green-700">
                                            {a.title}
                                        </span>
                                        <span className="flex flex-wrap items-center gap-2 text-sm text-gray-500">
                                            <Tag announcement={a} />
                                            {a.attachments.length > 0 &&
                                                `${a.attachments.length} ${a.attachments.length === 1 ? 'file' : 'files'}`}
                                        </span>
                                    </span>
                                </button>
                            </li>
                        ))}
                    </ul>
                )}
                {announcements.length > PREVIEW && (
                    <div className="border-t border-gray-200 text-center">
                        <button
                            type="button"
                            onClick={() => setExpanded((open) => !open)}
                            className="min-h-11 w-full cursor-pointer text-sm font-bold text-green-700 hover:underline"
                        >
                            {expanded
                                ? 'Show less'
                                : `View all ${announcements.length} announcements`}
                        </button>
                    </div>
                )}
            </Panel>

            <Dialog
                open={viewing !== undefined}
                onOpenChange={(open) => !open && setViewingId(null)}
            >
                {viewing && (
                    <DialogContent className="max-h-[90vh] overflow-y-auto bg-white">
                        <div className="pr-6">
                            <DialogTitle className="leading-snug break-words text-green-900">
                                {viewing.title}
                            </DialogTitle>
                            <DialogDescription className="mt-1">
                                Posted {viewing.date}
                            </DialogDescription>
                            <div className="mt-1">
                                <Tag announcement={viewing} />
                            </div>
                            {onEdit &&
                                viewing.auto_delete &&
                                viewing.delete_after && (
                                    <p className="mt-1 text-sm text-gold-800">
                                        Will be removed on{' '}
                                        {viewing.delete_after}
                                    </p>
                                )}
                        </div>

                        {viewing.body && (
                            <p className="text-sm leading-relaxed break-words whitespace-pre-wrap">
                                {viewing.body}
                            </p>
                        )}

                        {viewing.attachments.length > 0 && (
                            <div className="space-y-2">
                                <p className="flex items-center gap-1.5 text-sm font-bold">
                                    <Paperclip className="size-4" aria-hidden />{' '}
                                    {viewing.attachments.length === 1
                                        ? 'File'
                                        : 'Files'}
                                </p>
                                {viewing.attachments.map((file) => (
                                    <a
                                        key={file.url}
                                        href={file.url}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="flex min-h-11 items-center gap-2 rounded-md border border-gray-200 px-3 py-2 text-sm hover:border-green-600 hover:bg-green-50"
                                    >
                                        <span className="shrink-0 text-green-700">
                                            {fileIcon(file.name)}
                                        </span>
                                        <span className="flex-1 truncate">
                                            {file.name}
                                        </span>
                                        <ExternalLink
                                            className="size-4 shrink-0 text-gray-500"
                                            aria-hidden
                                        />
                                    </a>
                                ))}
                            </div>
                        )}

                        {(onEdit || onDelete) && (
                            <div className="flex justify-end gap-2 border-t border-gray-200 pt-4">
                                {onDelete && (
                                    <Button
                                        variant="outline"
                                        className="bg-white text-red-700 hover:bg-red-50 hover:text-red-700"
                                        onClick={() => {
                                            setViewingId(null);
                                            // After this window is gone: opened sooner, the confirm box leaves the page
                                            // marked hidden from screen readers.
                                            setTimeout(() => onDelete(viewing));
                                        }}
                                    >
                                        <Trash2 /> Delete
                                    </Button>
                                )}
                                {onEdit && (
                                    <Button
                                        onClick={() => {
                                            setViewingId(null);
                                            onEdit(viewing);
                                        }}
                                    >
                                        Edit announcement
                                    </Button>
                                )}
                            </div>
                        )}
                    </DialogContent>
                )}
            </Dialog>
        </>
    );
}
