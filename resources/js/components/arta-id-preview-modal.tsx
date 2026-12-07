import { Download, Printer, SquareUser, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { download, preview } from '@/routes/admin/arta-id';

/** HR's full-screen view of one person's ARTA ID, with Print and Download. */
export default function ArtaIdPreviewModal({
    userToken,
    onClose,
}: {
    userToken: string;
    onClose: () => void;
}) {
    const [loaded, setLoaded] = useState(false);
    const iframeRef = useRef<HTMLIFrameElement>(null);

    useEffect(() => {
        const handler = (e: KeyboardEvent) => {
            if (e.key === 'Escape') onClose();
        };
        document.addEventListener('keydown', handler);
        document.body.style.overflow = 'hidden';
        return () => {
            document.removeEventListener('keydown', handler);
            document.body.style.overflow = '';
        };
    }, [onClose]);

    const handlePrint = () => {
        iframeRef.current?.contentWindow?.print();
    };

    return (
        <div
            className="fixed inset-0 z-200 flex flex-col bg-black/80"
            onClick={onClose}
        >
            <div
                className="flex shrink-0 items-center justify-between bg-gray-900 px-5 py-3"
                onClick={(e) => e.stopPropagation()}
            >
                <div className="flex items-center gap-3">
                    <SquareUser className="h-5 w-5 text-green-400" />
                    <span className="text-sm font-semibold text-white">
                        ARTA ID Preview
                    </span>
                </div>
                <div className="flex items-center gap-2">
                    <button
                        type="button"
                        onClick={handlePrint}
                        disabled={!loaded}
                        className="flex cursor-pointer items-center gap-1.5 rounded-lg bg-white/10 px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-white/20 disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        <Printer className="h-3.5 w-3.5" /> Print
                    </button>
                    <a
                        href={download(userToken).url}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="flex items-center gap-1.5 rounded-lg bg-green-600 px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-green-700"
                    >
                        <Download className="h-3.5 w-3.5" /> Download
                    </a>
                    <button
                        type="button"
                        onClick={onClose}
                        aria-label="Close preview"
                        className="flex h-8 w-8 cursor-pointer items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/20"
                    >
                        <X className="h-4 w-4" />
                    </button>
                </div>
            </div>

            <div
                className="relative flex-1 overflow-hidden"
                onClick={(e) => e.stopPropagation()}
            >
                {!loaded && (
                    <div className="absolute inset-0 flex flex-col items-center justify-center gap-3 bg-gray-800">
                        <div className="h-10 w-10 animate-spin rounded-full border-4 border-green-500 border-t-transparent" />
                        <p className="text-sm text-gray-300">
                            Generating ARTA ID preview
                        </p>
                    </div>
                )}
                <iframe
                    ref={iframeRef}
                    src={preview(userToken).url}
                    className="h-full w-full border-0"
                    style={{ display: loaded ? 'block' : 'none' }}
                    onLoad={() => setLoaded(true)}
                    title="ARTA ID Preview"
                />
            </div>
        </div>
    );
}
