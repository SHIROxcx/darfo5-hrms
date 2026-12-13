import { Head } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { create, index } from '@/routes/admin/memos';
import type { BreadcrumbItem } from '@/types';
import type { PostType } from '@/types/post';
import PostForm from './PostForm';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Memos & Announcements', href: index().url },
    { title: 'New post', href: create().url },
];

export default function CreatePost({ type }: { type: PostType }) {
    return (
        <AppLayout
            breadcrumbs={breadcrumbs}
            title="New post"
            subtitle="Upload a memo or an announcement for employees."
        >
            <Head title="New post" />

            <PostForm type={type} />
        </AppLayout>
    );
}
