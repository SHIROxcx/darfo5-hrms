<?php

namespace App\Services;

use App\Models\Memo;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Memos and announcements read as one list. Each keeps its own table and rules; only reading is joined. Newest first: by the
 * day on the post, then by the moment it went out.
 */
class PostFeedService
{
    /** What employees may read. Columns: type, id, title, date, sorted_at. */
    public function published(bool $withMemos = true): Builder
    {
        $feed = DB::table('announcements')
            ->whereNull('deleted_at')
            ->whereNull('publish_at')
            ->selectRaw("'announcement' as type, id, title, date(date) as date, created_at as sorted_at");

        if ($withMemos) {
            $feed->unionAll(DB::table('memos')
                ->whereNull('deleted_at')
                ->where('status', Memo::STATUS_PUBLISHED)
                ->selectRaw("'memo' as type, id, subject as title, date(memo_date) as date, published_at as sorted_at"));
        }

        return $this->newestFirst($feed);
    }

    /** Everything HR manages. Also: status (draft, scheduled, published or withdrawn), publish_at, created_by. */
    public function all(): Builder
    {
        $memos = DB::table('memos')
            ->whereNull('deleted_at')
            ->selectRaw("'memo' as type, id, subject as title, date(memo_date) as date, coalesce(published_at, created_at) as sorted_at")
            ->selectRaw("case when status = 'draft' and publish_at is not null then 'scheduled' else status end as status, publish_at, created_by");

        return $this->newestFirst(DB::table('announcements')
            ->whereNull('deleted_at')
            ->selectRaw("'announcement' as type, id, title, date(date) as date, created_at as sorted_at")
            ->selectRaw("case when publish_at is null then 'published' else 'scheduled' end as status, publish_at, created_by")
            ->unionAll($memos));
    }

    /** Posts whose title contains the text. "%" and "_" in the text are plain characters, not wildcards. */
    public static function titleContains(Builder $query, string $text): Builder
    {
        return $query->whereRaw("title like ? escape '!'", ['%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text).'%']);
    }

    /** @return list<array{type: string, id: int, title: string, date: string}> */
    public function latest(int $limit, bool $withMemos): array
    {
        return $this->published($withMemos)->limit($limit)->get()->map(fn (object $post) => [
            'type' => $post->type,
            'id' => (int) $post->id,
            'title' => $post->title,
            'date' => $post->date,
        ])->all();
    }

    private function newestFirst(Builder $union): Builder
    {
        return DB::query()->fromSub($union, 'posts')->orderByDesc('date')->orderByDesc('sorted_at')->orderByDesc('id');
    }
}
