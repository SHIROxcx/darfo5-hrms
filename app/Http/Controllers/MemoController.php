<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ReadsQueryText;
use App\Models\Announcement;
use App\Models\Memo;
use App\Services\PostFeedService;
use App\Support\MemoFiles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The employee side: one read-only list of memos and announcements, and one memo. Everyone here sees published ones only,
 * HR included; HR sees the rest on the admin list.
 */
class MemoController extends Controller
{
    use ReadsQueryText;

    public function index(Request $request, PostFeedService $feed): Response
    {
        Gate::authorize('viewAny', Memo::class);

        $search = $this->queryText($request, 'search');
        $year = $this->year($request);
        $type = $this->queryText($request, 'type');
        $type = in_array($type, ['memo', 'announcement'], true) ? $type : null;

        $posts = $feed->published()
            ->when($type, fn ($query) => $query->where('type', $type))
            ->when($search !== '', fn ($query) => PostFeedService::titleContains($query, $search))
            ->when($year !== null, fn ($query) => $query->whereYear('date', $year))
            ->paginate(15)
            ->withQueryString();

        // The files for the preview beside the list, read once for the rows on this page.
        $ids = collect($posts->items())->groupBy('type')->map->pluck('id');
        $memos = Memo::findMany($ids->get('memo', []))->keyBy('id');
        $announcements = Announcement::findMany($ids->get('announcement', []))->keyBy('id');

        $posts->through(function (object $post) use ($memos, $announcements) {
            if ($post->type === 'memo') {
                $memo = $memos[$post->id];
                // Only the address that checks access: the stored path stays on the server.
                $file = ['file_name' => $memo->file_name, 'file_url' => MemoFiles::fileOf($memo) !== null ? route('memos.file', $memo, false) : null];
            } else {
                $path = $announcements[$post->id]->attachments[0] ?? null;
                $file = ['file_name' => $path ? basename($path) : null, 'file_url' => $path ? Storage::url($path) : null];
            }

            return ['type' => $post->type, 'id' => (int) $post->id, 'title' => $post->title, 'date' => $post->date, ...$file];
        });

        return Inertia::render('Memos/Index', [
            'posts' => $posts,
            'filters' => ['type' => $type, 'search' => $search !== '' ? $search : null, 'year' => $year],
            'years' => $feed->published()->pluck('date')->map(fn (string $date) => (int) substr($date, 0, 4))->unique()->sortDesc()->values()->all(),
        ]);
    }

    public function show(Memo $memo): Response
    {
        Gate::authorize('viewAny', Memo::class);
        abort_unless($memo->isPublished(), 404);

        $hasFile = MemoFiles::fileOf($memo) !== null;

        return Inertia::render('Memos/Show', [
            'memo' => [
                'id' => $memo->id,
                'subject' => $memo->subject,
                'memo_date' => $memo->memo_date->toDateString(),
                'file_name' => $memo->file_name,
                'has_file' => $hasFile,
            ],
            'file_url' => $hasFile ? route('memos.file', $memo, false) : null,
        ]);
    }

    private function year(Request $request): ?int
    {
        $value = $this->queryText($request, 'year');

        return preg_match('/^\d{4}$/', $value) ? (int) $value : null;
    }
}
