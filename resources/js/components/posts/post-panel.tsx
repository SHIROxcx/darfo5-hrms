import { Link } from '@inertiajs/react';
import { Megaphone } from 'lucide-react';
import { DateBlock } from '@/components/dashboard/date-block';
import { Panel, PanelEmpty, panelButton } from '@/components/dashboard/panel';
import { edit as editAnnouncement } from '@/routes/admin/announcements';
import { index as hrIndex, show as hrShowMemo } from '@/routes/admin/memos';
import { show as showAnnouncement } from '@/routes/announcements';
import { index as myIndex, show as myShowMemo } from '@/routes/memos';
import { POST_TYPE_LABELS, type PostItem } from '@/types/post';

/** The newest memos and announcements on a dashboard. HR's rows open the pages where they can be managed. */
export function PostPanel({
    posts,
    forHr = false,
}: {
    posts: PostItem[];
    forHr?: boolean;
}) {
    const list = forHr ? hrIndex() : myIndex();
    const open = (post: PostItem) => {
        if (post.type === 'announcement')
            return forHr
                ? editAnnouncement(post.id)
                : showAnnouncement(post.id);

        return forHr ? hrShowMemo(post.id) : myShowMemo(post.id);
    };

    return (
        <Panel
            title="Memos & announcements"
            icon={Megaphone}
            action={
                <Link href={list} className={panelButton}>
                    View all
                </Link>
            }
        >
            {posts.length === 0 ? (
                <PanelEmpty>Nothing posted yet.</PanelEmpty>
            ) : (
                <ul className="divide-y divide-gray-200">
                    {posts.map((post) => (
                        <li key={`${post.type}-${post.id}`}>
                            <Link
                                href={open(post)}
                                className="flex items-center gap-3 px-4 py-3 hover:bg-gray-50"
                            >
                                <DateBlock
                                    date={new Date(`${post.date}T00:00:00`)}
                                />
                                <span className="min-w-0">
                                    <span className="block font-bold break-words text-green-700">
                                        {post.title}
                                    </span>
                                    <span className="text-sm text-gray-500">
                                        {POST_TYPE_LABELS[post.type]}
                                    </span>
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </Panel>
    );
}
