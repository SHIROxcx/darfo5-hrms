// A memo or announcement file shown right on the page, so nobody has to open or download it first. PDFs and pictures can
// be shown by the browser (memo files are sent "inline" by MemoFileController); other kinds can only be downloaded.

export const PREVIEWABLE_EXTENSIONS = ['pdf', 'png', 'jpg', 'jpeg', 'gif'];

interface Props {
    url: string;
    fileName: string | null;
    subject: string;
}

export default function MemoFilePreview({ url, fileName, subject }: Props) {
    const extension = fileName?.split('.').pop()?.toLowerCase() ?? '';

    if (extension === 'pdf') {
        return (
            <iframe
                // No thumbnail side panel, and the page fitted to the width of the box. The viewer's own toolbar still
                // offers zoom, print and download.
                src={`${url}#navpanes=0&view=FitH`}
                title={`File: ${subject}`}
                className="h-[80vh] w-full rounded-lg border border-gray-200 bg-gray-100"
            />
        );
    }

    if (PREVIEWABLE_EXTENSIONS.includes(extension)) {
        return (
            <img
                src={url}
                alt={`File: ${subject}`}
                className="max-h-[80vh] w-full rounded-lg border border-gray-200 bg-gray-50 object-contain"
            />
        );
    }

    return (
        <p className="rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-600">
            This kind of file cannot be shown on the page. Open it with the
            button to download and read it.
        </p>
    );
}
