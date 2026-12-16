import type { PostStatus } from '@/types/post';

const STYLES: Record<PostStatus, string> = {
    draft: 'bg-gray-100 text-gray-600',
    scheduled: 'bg-blue-100 text-blue-700',
    published: 'bg-green-100 text-green-700',
    withdrawn: 'bg-orange-100 text-orange-700',
};

const LABELS: Record<PostStatus, string> = {
    draft: 'Draft',
    scheduled: 'Scheduled',
    published: 'Published',
    withdrawn: 'Withdrawn',
};

export default function StatusBadge({ status }: { status: PostStatus }) {
    return (
        <span
            className={`rounded-full px-2 py-0.5 text-xs font-semibold ${STYLES[status]}`}
        >
            {LABELS[status]}
        </span>
    );
}
