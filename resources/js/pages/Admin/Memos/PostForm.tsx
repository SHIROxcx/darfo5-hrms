import { Link, router } from '@inertiajs/react';
import { Eye, FileText, Megaphone, Upload } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import Swal from 'sweetalert2';
import { Panel, PanelEmpty, panelButton } from '@/components/dashboard/panel';
import InputError from '@/components/input-error';
import MemoFilePreview, {
    PREVIEWABLE_EXTENSIONS,
} from '@/components/memo-file-preview';
import { Button } from '@/components/ui/button';
import {
    ANNOUNCEMENT_FILE_EXTENSIONS,
    ANNOUNCEMENT_FILE_MAX_MB,
    MEMO_FILE_EXTENSIONS,
    MEMO_FILE_MAX_MB,
} from '@/lib/memo-limits';
import {
    index,
    store as storeMemo,
    update as updateMemo,
} from '@/routes/admin/memos';
import {
    destroy as destroyAnnouncement,
    store as storeAnnouncement,
    update as updateAnnouncement,
} from '@/routes/announcements';
import {
    POST_TYPE_LABELS,
    type PostFormData,
    type PostType,
} from '@/types/post';

const FILE_RULES: Record<
    PostType,
    { extensions: string[]; maxMb: number; kinds: string }
> = {
    memo: {
        extensions: MEMO_FILE_EXTENSIONS,
        maxMb: MEMO_FILE_MAX_MB,
        kinds: 'PDF, Word document or picture',
    },
    announcement: {
        extensions: ANNOUNCEMENT_FILE_EXTENSIONS,
        maxMb: ANNOUNCEMENT_FILE_MAX_MB,
        kinds: 'PDF, Word, Excel, PowerPoint, picture or ZIP file',
    },
};

const TYPE_HINTS: Record<PostType, string> = {
    memo: 'Official, kept for good',
    announcement: 'Short notice',
};

/** Errors shown beside their own field; anything else the server says is shown above the buttons. */
const FIELDS = ['file', 'title', 'publish_at', 'delete_after', 'auto_delete'];

const labelCls = 'mb-1.5 block text-sm font-bold text-gray-900';
const inputCls =
    'min-h-11 rounded-md border border-gray-300 bg-white px-3 text-sm text-gray-900 focus:ring-2 focus:ring-green-500 focus:outline-none md:min-h-10';
const choiceCls =
    'flex min-h-11 cursor-pointer items-center gap-2 text-sm text-gray-900 md:min-h-9';
const buttonCls = 'h-11 cursor-pointer font-bold md:h-10';

type Action = 'draft' | 'publish' | 'schedule' | 'save';

const extensionOf = (name: string) =>
    name.split('.').pop()?.toLowerCase() ?? '';

/** The title the server gives a file when none is typed (app/Support/FileTitle.php). */
const titleFromFile = (name: string) =>
    name
        .replace(/\.[^.]*$/, '')
        .replace(/_/g, ' ')
        .replace(/\s+/g, ' ')
        .trim()
        .slice(0, 255);

const sizeText = (bytes: number) =>
    bytes < 1024 * 1024
        ? `${Math.max(1, Math.round(bytes / 1024))} KB`
        : `${(bytes / 1024 / 1024).toFixed(1)} MB`;

const toast = (text: string) =>
    Swal.fire({
        icon: 'success',
        text,
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 2500,
        timerProgressBar: true,
    });

const ask = async (
    title: string,
    text: string,
    confirmButtonText: string,
    confirmButtonColor = '#16a34a',
) =>
    (
        await Swal.fire({
            icon: 'question',
            title,
            text,
            showCancelButton: true,
            confirmButtonText,
            confirmButtonColor,
            cancelButtonColor: '#6b7280',
        })
    ).isConfirmed;

interface Props {
    /** The memo draft or announcement being changed; absent for a new post. */
    post?: PostFormData;
    /** The kind a new post starts as. */
    type?: PostType;
}

/** One screen to write or change a memo or an announcement: the file, its title, when it goes out, and how it will look. */
export default function PostForm({ post, type: startType = 'memo' }: Props) {
    const [type, setType] = useState<PostType>(post?.type ?? startType);
    const [file, setFile] = useState<File | null>(null);
    const [title, setTitle] = useState(post?.title ?? '');
    // A title HR typed stays when another file is chosen; one that came from the file name follows the new file.
    const [typed, setTyped] = useState(
        post ? post.title !== titleFromFile(post.file_name ?? '') : false,
    );
    const [later, setLater] = useState(Boolean(post?.publish_at));
    const [publishAt, setPublishAt] = useState(post?.publish_at ?? '');
    const [autoDelete, setAutoDelete] = useState(post?.auto_delete ?? false);
    const [deleteAfter, setDeleteAfter] = useState(post?.delete_after ?? '');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [busy, setBusy] = useState(false);
    const [dragging, setDragging] = useState(false);
    const input = useRef<HTMLInputElement>(null);

    const isMemo = type === 'memo';
    // Only an announcement gets here already published: a published memo cannot be edited.
    const published = post?.status === 'published';
    const rules = FILE_RULES[type];

    // Why the chosen file cannot be sent as this kind of post. Worked out on each render, so changing the type rechecks it.
    let refused = '';
    if (file && !rules.extensions.includes(extensionOf(file.name)))
        refused = `Choose a ${rules.kinds}.`;
    else if (file && file.size > rules.maxMb * 1024 * 1024)
        refused = `The file must not be larger than ${rules.maxMb} MB.`;

    // The preview is made here in the browser, so the file is seen before anything is uploaded.
    const localUrl = useMemo(
        () => (file ? URL.createObjectURL(file) : null),
        [file],
    );
    useEffect(
        () => () => {
            if (localUrl) URL.revokeObjectURL(localUrl);
        },
        [localUrl],
    );
    const previewUrl = localUrl ?? post?.file_url ?? null;
    const previewName = file?.name ?? post?.file_name ?? null;

    const choose = (chosen: File | undefined) => {
        if (!chosen) return;
        setFile(chosen);
        setErrors({});
        if (!typed) setTitle(titleFromFile(chosen.name));
    };

    const submit = async (action: Action) => {
        if (!post && !file) return setErrors({ file: 'Choose a file.' });
        if (action === 'schedule' && !publishAt)
            return setErrors({ publish_at: 'Choose a date and a time.' });
        if (refused) return;
        if (action === 'publish') {
            const text = isMemo
                ? 'Employees will be notified. A published memo cannot be edited.'
                : 'Employees will be notified.';
            if (!(await ask('Publish now?', text, 'Publish'))) return;
        }

        const data = new FormData();
        if (file) data.append('file', file);
        data.append('title', title.trim());
        if (isMemo) {
            // An empty time keeps it a plain draft.
            if (action === 'publish') data.append('publish_now', '1');
            else
                data.append(
                    'publish_at',
                    action === 'schedule' ? publishAt : '',
                );
        } else {
            // An empty time means "now". A published announcement sends none.
            if (action !== 'save')
                data.append(
                    'publish_at',
                    action === 'schedule' ? publishAt : '',
                );
            data.append('auto_delete', autoDelete ? '1' : '0');
            data.append('delete_after', autoDelete ? deleteAfter : '');
        }
        if (post) data.append('_method', 'put');

        let url = isMemo ? storeMemo().url : storeAnnouncement().url;
        if (post)
            url = isMemo
                ? updateMemo(post.id).url
                : updateAnnouncement(post.id).url;

        const done: Record<Action, string> = {
            draft: 'Draft saved.',
            publish: `${POST_TYPE_LABELS[type]} published. Employees have been notified.`,
            schedule: `${POST_TYPE_LABELS[type]} scheduled.`,
            save: 'Changes saved.',
        };

        setBusy(true);
        setErrors({});
        router.post(url, data, {
            preserveScroll: true,
            onSuccess: () => {
                setFile(null);
                toast(done[action]);
            },
            onError: (messages) => setErrors(messages),
            onFinish: () => setBusy(false),
        });
    };

    const remove = async () => {
        if (!post) return;
        if (
            !(await ask(
                'Delete this announcement?',
                'Employees will no longer see it. It is kept under Removed announcements.',
                'Delete',
                '#dc2626',
            ))
        )
            return;
        setBusy(true);
        router.delete(destroyAnnouncement(post.id).url, {
            onSuccess: () => toast('Announcement deleted.'),
            onFinish: () => setBusy(false),
        });
    };

    const otherErrors = Object.entries(errors)
        .filter(([field]) => !FIELDS.includes(field))
        .map(([, message]) => message);

    return (
        <form
            noValidate
            onSubmit={(e) => {
                e.preventDefault();
                submit(published ? 'save' : later ? 'schedule' : 'publish');
            }}
            className="grid w-full gap-4 p-3 md:p-5 lg:grid-cols-2 lg:items-start"
        >
            <Panel
                title={`${POST_TYPE_LABELS[type]} details`}
                icon={isMemo ? FileText : Megaphone}
            >
                <div className="flex flex-col gap-5 p-4">
                    {!post && (
                        <fieldset>
                            <legend className={labelCls}>Type</legend>
                            <div className="grid gap-2 sm:grid-cols-2">
                                {(['memo', 'announcement'] as const).map(
                                    (choice) => (
                                        <label
                                            key={choice}
                                            className={`flex cursor-pointer items-start gap-2 rounded-md border p-3 ${type === choice ? 'border-green-700' : 'border-gray-200'}`}
                                        >
                                            <input
                                                type="radio"
                                                name="type"
                                                checked={type === choice}
                                                onChange={() => setType(choice)}
                                                className="mt-1 accent-green-700"
                                            />
                                            <span>
                                                <span className="block text-sm font-bold text-gray-900">
                                                    {POST_TYPE_LABELS[choice]}
                                                </span>
                                                <span className="block text-sm text-gray-500">
                                                    {TYPE_HINTS[choice]}
                                                </span>
                                            </span>
                                        </label>
                                    ),
                                )}
                            </div>
                        </fieldset>
                    )}

                    <div>
                        <span className={labelCls}>File</span>
                        <div
                            onDragOver={(e) => {
                                e.preventDefault();
                                setDragging(true);
                            }}
                            onDragLeave={(e) => {
                                if (
                                    !e.currentTarget.contains(
                                        e.relatedTarget as Node | null,
                                    )
                                )
                                    setDragging(false);
                            }}
                            onDrop={(e) => {
                                e.preventDefault();
                                setDragging(false);
                                choose(e.dataTransfer.files[0]);
                            }}
                            className={`flex flex-col items-center gap-2 rounded-md border-2 border-dashed px-4 py-6 text-center ${dragging ? 'border-green-700 bg-gray-50' : 'border-gray-300'}`}
                        >
                            <Upload
                                className="size-6 text-gray-400"
                                aria-hidden
                            />
                            <p className="text-sm text-gray-700">
                                Drop a file here, or choose one
                            </p>
                            <button
                                type="button"
                                onClick={() => input.current?.click()}
                                className={`cursor-pointer ${panelButton}`}
                            >
                                {previewName
                                    ? 'Choose a different file'
                                    : 'Choose file'}
                            </button>
                            {previewName && (
                                <p className="text-sm font-bold break-all text-gray-900">
                                    {previewName}
                                </p>
                            )}
                            <input
                                ref={input}
                                type="file"
                                className="hidden"
                                accept={rules.extensions
                                    .map((extension) => `.${extension}`)
                                    .join(',')}
                                onChange={(e) => {
                                    const chosen = e.target.files?.[0];
                                    e.target.value = '';
                                    choose(chosen);
                                }}
                            />
                        </div>
                        <p className="mt-1 text-sm text-gray-500">
                            {rules.kinds}, up to {rules.maxMb} MB.
                        </p>
                        <InputError
                            role="alert"
                            message={refused || errors.file}
                        />
                    </div>

                    <div>
                        <label htmlFor="post-title" className={labelCls}>
                            Title
                        </label>
                        <input
                            id="post-title"
                            value={title}
                            maxLength={255}
                            onChange={(e) => {
                                setTitle(e.target.value);
                                setTyped(e.target.value.trim() !== '');
                            }}
                            className={`w-full ${inputCls}`}
                        />
                        <p className="mt-1 text-sm text-gray-500">
                            Filled from the file name. Change it if it should
                            read differently.
                        </p>
                        <InputError role="alert" message={errors.title} />
                    </div>

                    {!published && (
                        <fieldset>
                            <legend className={labelCls}>When</legend>
                            <div className="flex flex-wrap items-center gap-x-5 gap-y-2">
                                <label className={choiceCls}>
                                    <input
                                        type="radio"
                                        name="when"
                                        checked={!later}
                                        onChange={() => setLater(false)}
                                        className="accent-green-700"
                                    />{' '}
                                    Now
                                </label>
                                <label className={choiceCls}>
                                    <input
                                        type="radio"
                                        name="when"
                                        checked={later}
                                        onChange={() => setLater(true)}
                                        className="accent-green-700"
                                    />{' '}
                                    Later
                                </label>
                                {later && (
                                    <input
                                        type="datetime-local"
                                        aria-label="Publish date and time"
                                        value={publishAt}
                                        onChange={(e) =>
                                            setPublishAt(e.target.value)
                                        }
                                        className={inputCls}
                                    />
                                )}
                            </div>
                            {later && (
                                <p className="mt-1 text-sm text-gray-500">
                                    Philippine time.
                                </p>
                            )}
                            <InputError
                                role="alert"
                                message={errors.publish_at}
                            />
                        </fieldset>
                    )}

                    {!isMemo && (
                        <div>
                            <div className="flex flex-wrap items-center gap-x-4 gap-y-2">
                                <label className={choiceCls}>
                                    <input
                                        type="checkbox"
                                        checked={autoDelete}
                                        onChange={(e) =>
                                            setAutoDelete(e.target.checked)
                                        }
                                        className="size-4 accent-green-700"
                                    />
                                    Remove automatically on a date
                                </label>
                                {autoDelete && (
                                    <input
                                        type="date"
                                        aria-label="Remove on"
                                        value={deleteAfter}
                                        onChange={(e) =>
                                            setDeleteAfter(e.target.value)
                                        }
                                        className={inputCls}
                                    />
                                )}
                            </div>
                            <InputError
                                role="alert"
                                message={
                                    errors.delete_after ?? errors.auto_delete
                                }
                            />
                        </div>
                    )}

                    <InputError
                        role="alert"
                        message={otherErrors.join(' ') || undefined}
                    />

                    <div className="flex flex-wrap items-center justify-end gap-2 border-t border-gray-200 pt-4">
                        {post?.type === 'announcement' && (
                            <Button
                                type="button"
                                variant="ghost"
                                onClick={remove}
                                disabled={busy}
                                className={`mr-auto text-red-600 ${buttonCls}`}
                            >
                                Delete announcement
                            </Button>
                        )}
                        <Button asChild variant="outline" className={buttonCls}>
                            <Link href={index()}>Cancel</Link>
                        </Button>
                        {/* Only beside "Now", so saving can never cancel a schedule by surprise. */}
                        {isMemo && !later && (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => submit('draft')}
                                disabled={busy}
                                className={buttonCls}
                            >
                                Save draft
                            </Button>
                        )}
                        <Button
                            type="submit"
                            disabled={busy}
                            className={buttonCls}
                        >
                            {published
                                ? 'Save changes'
                                : later
                                  ? 'Schedule'
                                  : 'Publish'}
                        </Button>
                    </div>
                </div>
            </Panel>

            <Panel title="Preview" icon={Eye} className="lg:sticky lg:top-20">
                {!previewName || !previewUrl ? (
                    <PanelEmpty>The file you choose is shown here.</PanelEmpty>
                ) : PREVIEWABLE_EXTENSIONS.includes(
                      extensionOf(previewName),
                  ) ? (
                    <div className="p-3">
                        <MemoFilePreview
                            url={previewUrl}
                            fileName={previewName}
                            subject={title || previewName}
                        />
                    </div>
                ) : (
                    <PanelEmpty>
                        This kind of file cannot be previewed. {previewName}
                        {file && ` (${sizeText(file.size)})`}
                    </PanelEmpty>
                )}
            </Panel>
        </form>
    );
}
