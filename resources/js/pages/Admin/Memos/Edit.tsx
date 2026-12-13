import { Head } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { edit as editAnnouncement } from '@/routes/admin/announcements';
import { edit as editMemo, index } from '@/routes/admin/memos';
import type { BreadcrumbItem } from '@/types';
import type { PostFormData } from '@/types/post';
import PostForm from './PostForm';

/** What this post is now, said under the title. */
const stateOf = (post: PostFormData) => {
    if (post.status === 'scheduled')
        return 'Scheduled. Employees cannot see it yet.';

    return post.type === 'memo'
        ? 'A draft. Employees cannot see it yet.'
        : 'Employees can see it. Saving does not notify them again.';
};

export default function EditPost({ post }: { post: PostFormData }) {
    const heading = post.type === 'memo' ? 'Edit memo' : 'Edit announcement';
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Memos & Announcements', href: index().url },
        {
            title: heading,
            href:
                post.type === 'memo'
                    ? editMemo(post.id).url
                    : editAnnouncement(post.id).url,
        },
    ];

    return (
        <AppLayout
            breadcrumbs={breadcrumbs}
            title={heading}
            subtitle={stateOf(post)}
        >
            <Head title={heading} />

            <PostForm key={`${post.type}-${post.id}`} post={post} />
        </AppLayout>
    );
}
