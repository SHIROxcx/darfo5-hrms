import { ExternalLink } from 'lucide-react';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

/** A file shown in a window on top of the page (a PDF or an image), with a link to open it in its own tab. Mounted only while open. */
export default function FilePreviewDialog({
    title,
    url,
    onClose,
}: {
    title: string;
    url: string;
    onClose: () => void;
}) {
    return (
        <Dialog open onOpenChange={(next) => !next && onClose()}>
            <DialogContent className="flex h-[90dvh] flex-col gap-3 sm:max-w-5xl">
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>
                        <a
                            href={url}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="inline-flex items-center gap-1 font-medium text-green-700 hover:underline"
                        >
                            <ExternalLink className="size-3.5" aria-hidden />
                            Open in a new tab
                        </a>
                    </DialogDescription>
                </DialogHeader>
                <iframe
                    title={title}
                    src={url}
                    className="min-h-0 w-full flex-1 rounded-md border border-gray-200 bg-gray-50"
                />
            </DialogContent>
        </Dialog>
    );
}
