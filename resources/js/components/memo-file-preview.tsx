// A memo's file shown right on the page, so nobody has to open or download it first. PDFs and pictures can be shown by
// the browser (App\Http\Controllers\MemoFileController sends them "inline"); Word files can only be downloaded.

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
                title={`Memo file: ${subject}`}
                className="h-[80vh] w-full rounded-lg border border-gray-200 bg-gray-100"
            />
        );
    }

    if (['png', 'jpg', 'jpeg'].includes(extension)) {
        return (
            <img
                src={url}
                alt={`Memo file: ${subject}`}
                className="max-h-[80vh] w-full rounded-lg border border-gray-200 bg-gray-50 object-contain"
            />
        );
    }

    return (
        <p className="rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-600">
            This kind of file cannot be shown on the page. Open it with the button to download and read it.
        </p>
    );
}
