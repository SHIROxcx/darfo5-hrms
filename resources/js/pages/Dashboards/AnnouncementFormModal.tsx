import { router } from '@inertiajs/react';
import { Paperclip, Upload, X } from 'lucide-react';
import { useRef, useState } from 'react';
import { fileIcon } from '@/components/announcements/file-icon';
import type { Announcement } from '@/types/announcement';

const MAX_FILE_MB = 10; // the same as the server rule
const FILE_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png', 'gif', 'zip'];

// Local (not UTC) YYYY-MM-DD for today + offsetDays — matches the <input type="date"> format.
function localDateStr(offsetDays = 0): string {
    const d = new Date();
    d.setDate(d.getDate() + offsetDays);
    const offset = d.getTimezoneOffset() * 60000;
    return new Date(d.getTime() - offset).toISOString().slice(0, 10);
}

// An announcement is only a file. The server names the file box `file` and the removal date `delete_after`, and a message
// nobody has a spot for still has to be seen: without this, a refused post looked like nothing had happened.
function readServerErrors(errs: Record<string, string>): Record<string, string> {
    const spots: Record<string, string> = { file: 'file', delete_after: 'deleteAfter' };
    const out: Record<string, string> = {};
    for (const [key, message] of Object.entries(errs)) {
        const spot = spots[key] ?? 'form';
        if (!out[spot]) out[spot] = message;
        else if (!out[spot].includes(message)) out[spot] += ` ${message}`;
    }
    return out;
}

interface ModalProps {
    editing?: Announcement;
    onClose: () => void;
}

export default function AnnouncementFormModal({ editing, onClose }: ModalProps) {
    const isEdit = editing !== undefined;

    const [file,        setFile]        = useState<File | null>(null);
    const [autoDelete,  setAutoDelete]  = useState(editing?.auto_delete ?? false);
    const [deleteAfter, setDeleteAfter] = useState(
        editing?.delete_after
            ? (() => {
                const d = new Date(editing.delete_after!);
                const offset = d.getTimezoneOffset() * 60000;
                return new Date(d.getTime() - offset).toISOString().slice(0, 10);
            })()
            : ''
    );
    const [saving, setSaving] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const fileInputRef = useRef<HTMLInputElement>(null);

    const inputCls     = 'w-full rounded-lg border border-gray-200 px-3 py-2 text-sm outline-none focus:border-green-600 focus:ring-1 focus:ring-green-600';
    const savedFiles   = editing?.attachments ?? [];
    const hasFile      = file !== null || savedFiles.length > 0;

    function pickFile(chosen: File) {
        const extension = chosen.name.split('.').pop()?.toLowerCase() ?? '';
        if (!FILE_EXTENSIONS.includes(extension)) {
            setErrors(p => ({ ...p, file: 'That file type is not allowed. Attach a PDF, Word, Excel, PowerPoint, image or ZIP file.' }));
            return;
        }
        if (chosen.size > MAX_FILE_MB * 1024 * 1024) {
            setErrors(p => ({ ...p, file: `The file is too large (maximum ${MAX_FILE_MB} MB).` }));
            return;
        }
        setErrors(p => ({ ...p, file: '' }));
        setFile(chosen);
    }

    function validate() {
        const e: Record<string, string> = {};
        if (!hasFile) e.file = 'Attach the announcement file.';
        if (autoDelete && !deleteAfter) {
            e.deleteAfter = 'Please specify the delete-after date.';
        } else if (autoDelete && deleteAfter <= localDateStr()) {
            e.deleteAfter = 'The auto-delete date must be a future date — today or a past date is not allowed.';
        }
        return e;
    }

    function handleSubmit() {
        const e = validate();
        if (Object.keys(e).length) { setErrors(e); return; }
        setErrors({});
        setSaving(true);

        const formData = new FormData();
        if (file) formData.append('file', file);
        formData.append('auto_delete', autoDelete ? '1' : '0');
        if (autoDelete && deleteAfter) formData.append('delete_after', deleteAfter);
        if (isEdit) formData.append('_method', 'PUT');

        const url = isEdit ? `/announcements/${editing!.id}` : '/announcements';

        router.post(url, formData, {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => {
                setSaving(false);
                onClose();
                router.reload({ only: ['announcements'] });
            },
            onError: (errs) => {
                setErrors(readServerErrors(errs as Record<string, string>));
                setSaving(false);
            },
        });
    }

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4"
            onClick={e => { if (e.target === e.currentTarget) onClose(); }}>
            <div className="w-full max-w-lg rounded-2xl bg-white shadow-2xl flex flex-col max-h-[92vh]">

                <div className="flex items-center justify-between border-b border-gray-100 px-6 py-4 shrink-0">
                    <h3 className="font-semibold text-green-800 text-sm">{isEdit ? 'Edit Announcement' : 'Post Announcement'}</h3>
                    <button onClick={onClose} aria-label="Close" className="cursor-pointer text-gray-400 hover:text-gray-600 transition"><X className="h-5 w-5" /></button>
                </div>

                <div className="overflow-y-auto flex-1 px-6 py-5 space-y-4">

                    <div>
                        <span className="mb-1.5 flex items-center gap-1.5 text-xs font-medium text-gray-500">
                            <Paperclip className="h-3.5 w-3.5" /> Announcement file <span className="text-red-500">*</span>
                        </span>

                        <div className={`rounded-xl border-2 border-dashed p-4 ${errors.file ? 'border-red-400 bg-red-50' : 'border-gray-200'}`}>
                            {file ? (
                                <div className="flex items-center gap-2 px-3 py-1.5 rounded-lg bg-green-50 border border-green-200 text-xs text-gray-700">
                                    <span className="text-green-600">{fileIcon(file.name)}</span>
                                    <span className="truncate flex-1">{file.name}</span>
                                    <button type="button" onClick={() => setFile(null)} aria-label="Remove the chosen file"
                                        className="cursor-pointer text-red-400 hover:text-red-600 transition shrink-0"><X className="h-3.5 w-3.5" /></button>
                                </div>
                            ) : savedFiles.length > 0 ? (
                                <div className="space-y-1">
                                    {savedFiles.map(f => (
                                        <div key={f.path} className="flex items-center gap-2 px-3 py-1.5 rounded-lg bg-gray-50 border border-gray-200 text-xs text-gray-700">
                                            <span className="text-green-600">{fileIcon(f.name)}</span>
                                            <span className="truncate flex-1">{f.name}</span>
                                        </div>
                                    ))}
                                    {savedFiles.length > 1 && (
                                        <p className="text-[10px] text-gray-400">Choosing a new file replaces all of these.</p>
                                    )}
                                </div>
                            ) : (
                                <p className="text-sm text-gray-400">No file chosen yet.</p>
                            )}

                            <button type="button" onClick={() => fileInputRef.current?.click()}
                                className="mt-3 flex cursor-pointer items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-green-700 transition hover:bg-green-50">
                                <Upload className="h-3.5 w-3.5" /> {hasFile ? 'Choose a different file' : 'Choose file'}
                            </button>
                            <input
                                ref={fileInputRef}
                                type="file"
                                className="hidden"
                                accept={FILE_EXTENSIONS.map(ext => `.${ext}`).join(',')}
                                onChange={e => {
                                    const chosen = e.target.files?.[0];
                                    e.target.value = '';
                                    if (chosen) pickFile(chosen);
                                }}
                            />
                        </div>
                        <p className="mt-1 text-[10px] text-gray-400">
                            PDF, Word, Excel, PowerPoint, image or ZIP, up to {MAX_FILE_MB} MB. The announcement is titled with the file's name, so name the file the way you want it to read.
                        </p>
                        {errors.file && <p role="alert" className="mt-1 text-xs text-red-500">{errors.file}</p>}
                    </div>

                    <div className="rounded-lg border border-gray-200 px-4 py-3 space-y-2">
                        <label className="flex items-center gap-2 cursor-pointer select-none">
                            <input type="checkbox" checked={autoDelete}
                                onChange={e => { setAutoDelete(e.target.checked); if (!e.target.checked) setDeleteAfter(''); }}
                                className="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500 cursor-pointer" />
                            <span className="text-xs font-medium text-gray-700">Auto-delete after specified date</span>
                        </label>
                        {autoDelete && (
                            <div>
                                <input type="date" value={deleteAfter} min={localDateStr(1)} aria-label="Auto-delete date"
                                    onChange={e => { setDeleteAfter(e.target.value); setErrors(p => ({ ...p, deleteAfter: '' })); }}
                                    className={inputCls} />
                                {errors.deleteAfter && <p className="mt-1 text-xs text-red-500">{errors.deleteAfter}</p>}
                                <p className="mt-1 text-[10px] text-orange-500">The announcement will be automatically removed on this date.</p>
                            </div>
                        )}
                    </div>

                </div>

                <div className="flex justify-end gap-2 border-t px-6 py-4 shrink-0">
                    {errors.form && (
                        <p role="alert" className="mr-auto min-w-0 self-center text-xs text-red-500">{errors.form}</p>
                    )}
                    <button onClick={onClose}
                        className="shrink-0 cursor-pointer rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-50 transition">
                        Cancel
                    </button>
                    <button onClick={handleSubmit} disabled={saving}
                        className="flex shrink-0 cursor-pointer items-center gap-2 whitespace-nowrap rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700 transition disabled:opacity-60">
                        {saving ? (
                            <><svg className="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
                                <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4"/>
                                <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
                            </svg>{isEdit ? 'Saving…' : 'Posting…'}</>
                        ) : (isEdit ? 'Save Changes' : 'Post Announcement')}
                    </button>
                </div>
            </div>
        </div>
    );
}
