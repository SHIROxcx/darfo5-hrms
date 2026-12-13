// Memos and announcements read as one list.

import type { MemoStatus } from './memo';

export type PostType = 'memo' | 'announcement';

export const POST_TYPE_LABELS: Record<PostType, string> = {
    memo: 'Memo',
    announcement: 'Announcement',
};

export interface PostFilters {
    type: PostType | null;
    search: string | null;
    year: number | null;
}

export type PostStatus = MemoStatus | 'scheduled';

/** One line of HR's list. `publish_at` is set only while the post is waiting for its time. */
export interface ManagedPost extends PostItem {
    status: PostStatus;
    publish_at: string | null;
    created_by_name: string | null;
}

/** A memo draft or an announcement as the edit screen receives it. `publish_at` is "YYYY-MM-DDTHH:mm" in Manila time. */
export interface PostFormData {
    type: PostType;
    id: number;
    title: string;
    file_name: string | null;
    file_url: string | null;
    publish_at: string | null;
    status: PostStatus;
    auto_delete: boolean;
    delete_after: string | null;
}

export interface ManagedFilters {
    status: PostStatus | null;
    search: string | null;
}

/** One line of the dashboard panel. `date` is Y-m-d. */
export interface PostItem {
    type: PostType;
    id: number;
    title: string;
    date: string;
}

/** One line of the employee list, with the file its preview loads. */
export interface PostRow extends PostItem {
    file_name: string | null;
    file_url: string | null;
}
