export interface AttachmentFile {
    path: string;
    url: string;
    name: string;
}

export interface Announcement {
    id: number;
    title: string;
    /** Text of an announcement written before announcements became files; null for a file-only one. */
    body: string | null;
    date: string;
    tag: string;
    tagColor: string;
    attachments: AttachmentFile[];
    auto_delete: boolean;
    delete_after: string | null;
}
