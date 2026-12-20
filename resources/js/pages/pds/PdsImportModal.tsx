import axios from 'axios';
import { FileSpreadsheet, Upload } from 'lucide-react';
import { useRef, useState } from 'react';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    mergeImport,
    type ImportDraft,
    type ImportResult,
} from '@/lib/pds-import';
import { importMethod } from '@/routes/pds';
import type { PdsData } from '@/types/pds';

interface Props {
    open: boolean;
    onClose: () => void;
    /** What is saved now: the import never replaces it. */
    saved: PdsData;
    /** Called when the person chooses to start checking what was read. */
    onApply: (draft: ImportDraft, notes: string[]) => void;
}

const PART_LABELS: Record<string, string> = {
    personal: 'Personal information',
    family: 'Family background',
    children: 'Children',
    education: 'Education',
    eligibilities: 'Eligibility',
    work_experience: 'Work experience',
    trainings: 'Learning and development',
    voluntary_work: 'Voluntary work',
    other_info: 'Other information',
    questions: 'Legal declarations',
    references: 'References',
    government_id: 'Government ID',
};

const label = (key: string) => PART_LABELS[key] ?? key;

/** What to tell the person when the file cannot be read. */
function failureMessage(error: unknown): string {
    if (!axios.isAxiosError(error) || !error.response) {
        return 'Could not reach the server. Check your internet connection and try again.';
    }
    const errors = error.response.data?.errors as
        | Record<string, string[]>
        | undefined;

    return (
        errors?.file?.[0] ??
        error.response.data?.message ??
        'The file could not be read. Please try again.'
    );
}

export default function PdsImportModal({
    open,
    onClose,
    saved,
    onApply,
}: Props) {
    const input = useRef<HTMLInputElement>(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [result, setResult] = useState<
        (ImportResult & { skipped: string[]; fresh: ImportDraft }) | null
    >(null);

    const close = () => {
        setError(null);
        setResult(null);
        onClose();
    };

    const read = async (file: File) => {
        setBusy(true);
        setError(null);
        setResult(null);
        try {
            const body = new FormData();
            body.append('file', file);
            const { data } = await axios.post<ImportResult>(
                importMethod.url(),
                body,
            );
            const { draft, skipped } = mergeImport(saved, data.draft);
            setResult({ ...data, skipped, fresh: draft });
        } catch (e) {
            setError(failureMessage(e));
        } finally {
            setBusy(false);
            if (input.current) input.current.value = '';
        }
    };

    const found = result
        ? Object.keys(result.fresh).filter((key) => key !== 'children')
        : [];

    return (
        <Dialog open={open} onOpenChange={(next) => !next && close()}>
            <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle className="flex items-center gap-2">
                        <FileSpreadsheet className="h-5 w-5 text-green-600" />
                        Import from Excel
                    </DialogTitle>
                    <DialogDescription>
                        Choose your filled-in CS Form No. 212 (Revised 2026)
                        Excel file. Only the 2026 form works.
                    </DialogDescription>
                </DialogHeader>

                {!result && (
                    <div className="space-y-3 text-sm text-gray-700">
                        <ul className="list-disc space-y-1 pl-5">
                            <li>
                                The system reads the file and fills the boxes
                                for you. Nothing is saved until you check each
                                section and save it.
                            </li>
                            <li>
                                It can miss or misread things. Always check
                                every box against your own records.
                            </li>
                            <li>
                                What you already saved is never replaced. Only
                                empty boxes and empty lists are filled.
                            </li>
                            <li>
                                Your Excel file is not kept. Photos and
                                signatures are not read.
                            </li>
                        </ul>

                        <input
                            ref={input}
                            type="file"
                            accept=".xlsx"
                            className="hidden"
                            onChange={(e) => {
                                const file = e.target.files?.[0];
                                if (file) void read(file);
                            }}
                        />
                        <button
                            type="button"
                            disabled={busy}
                            onClick={() => input.current?.click()}
                            className="flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-green-600 px-4 py-3 text-sm font-semibold text-white transition-colors hover:bg-green-700 disabled:cursor-wait disabled:opacity-60"
                        >
                            <Upload className="h-4 w-4" />
                            {busy ? 'Reading the file…' : 'Choose Excel file'}
                        </button>

                        {error && (
                            <p
                                role="alert"
                                className="rounded-lg border border-red-200 bg-red-50 p-3 text-red-700"
                            >
                                {error}
                            </p>
                        )}
                    </div>
                )}

                {result && (
                    <div className="space-y-3 text-sm text-gray-700">
                        {found.length > 0 ? (
                            <>
                                <p>
                                    These were read from your file. They are{' '}
                                    <strong>not saved yet</strong>:
                                </p>
                                <ul className="space-y-1">
                                    {found.map((key) => {
                                        const value = (
                                            result.fresh as Record<
                                                string,
                                                unknown
                                            >
                                        )[key];

                                        return (
                                            <li
                                                key={key}
                                                className="flex justify-between rounded bg-green-50 px-3 py-1.5"
                                            >
                                                <span>{label(key)}</span>
                                                <span className="font-semibold text-green-700">
                                                    {Array.isArray(value)
                                                        ? `${value.length} row${value.length === 1 ? '' : 's'}`
                                                        : 'filled'}
                                                </span>
                                            </li>
                                        );
                                    })}
                                </ul>
                            </>
                        ) : (
                            <p className="rounded-lg border border-amber-200 bg-amber-50 p-3 text-amber-900">
                                Nothing new was found to fill in. Either the
                                file is empty, or everything it holds is already
                                saved.
                            </p>
                        )}

                        {result.skipped.length > 0 && (
                            <p className="rounded-lg border border-amber-200 bg-amber-50 p-3 text-amber-900">
                                Left alone because you already saved rows there:{' '}
                                {result.skipped.map(label).join(', ')}.
                            </p>
                        )}

                        {result.notes.length > 0 && (
                            <div>
                                <p className="font-semibold">
                                    Please check ({result.notes.length}):
                                </p>
                                <ul className="mt-1 max-h-40 list-disc space-y-1 overflow-y-auto pl-5 text-xs text-gray-600">
                                    {result.notes.map((note, i) => (
                                        <li key={i}>{note}</li>
                                    ))}
                                </ul>
                            </div>
                        )}
                    </div>
                )}

                <DialogFooter>
                    <button
                        type="button"
                        onClick={close}
                        className="cursor-pointer rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                    >
                        {result ? 'Throw away' : 'Cancel'}
                    </button>
                    {result && found.length > 0 && (
                        <button
                            type="button"
                            onClick={() => {
                                onApply(result.fresh, result.notes);
                                close();
                            }}
                            className="cursor-pointer rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700"
                        >
                            Start checking
                        </button>
                    )}
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
