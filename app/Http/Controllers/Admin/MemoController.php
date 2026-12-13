<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ReadsQueryText;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMemoRequest;
use App\Http\Requests\Admin\UpdateMemoRequest;
use App\Models\Memo;
use App\Models\User;
use App\Services\MemoService;
use App\Services\PostFeedService;
use App\Support\MemoEventLabels;
use App\Support\MemoFiles;
use App\Support\PublishTime;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/** Memos for HR: upload a memo file as a draft, replace it, delete it, publish it, withdraw it and bring it back. */
class MemoController extends Controller
{
    use ReadsQueryText;

    public function __construct(private MemoService $memos) {}

    /** HR's one list of memos and announcements. */
    public function index(Request $request, PostFeedService $feed): Response
    {
        $status = $this->queryText($request, 'status');
        $search = $this->queryText($request, 'search');
        $statuses = ['draft', 'scheduled', 'published', 'withdrawn'];

        $query = $feed->all()->when(in_array($status, $statuses, true), fn ($posts) => $posts->where('status', $status));
        if ($search !== '') {
            PostFeedService::titleContains($query, $search);
        }
        $page = $query->paginate(15)->withQueryString();

        $names = User::whereIn('id', $page->getCollection()->pluck('created_by')->filter())->pluck('name', 'id');
        $page->through(fn (object $post) => [
            'type' => $post->type,
            'id' => (int) $post->id,
            'title' => $post->title,
            'date' => $post->date,
            'status' => $post->status,
            'publish_at' => $post->publish_at ? Carbon::parse($post->publish_at, 'UTC')->toIso8601String() : null,
            'created_by_name' => $names[$post->created_by] ?? null,
        ]);

        $counts = $feed->all()->reorder()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return Inertia::render('Admin/Memos/Index', [
            'posts' => $page,
            'filters' => [
                'status' => $status !== '' ? $status : null,
                'search' => $search !== '' ? $search : null,
            ],
            'counts' => collect($statuses)->mapWithKeys(fn (string $name) => [$name => (int) ($counts[$name] ?? 0)])->all(),
        ]);
    }

    /** The new post screen. `?type=announcement` opens it on that kind; anything else opens it on a memo. */
    public function create(Request $request): Response
    {
        return Inertia::render('Admin/Memos/Create', [
            'type' => $this->queryText($request, 'type') === 'announcement' ? 'announcement' : 'memo',
        ]);
    }

    public function store(StoreMemoRequest $request): RedirectResponse
    {
        $memo = $this->memos->saveDraft($request->file('file'), $request->user(), title: $request->validated('title'));

        return $this->sendOut($request, $memo) ?? redirect()->route('admin.memos.edit', $memo)->with('success', 'Draft saved.');
    }

    /** One memo as saved, its history, and what HR may do with it now. */
    public function show(Request $request, Memo $memo): Response
    {
        $memo->load('publisher:id,name');
        $isHr = (bool) $request->user()->hasAnyRole(['admin', 'superadmin']);

        return Inertia::render('Admin/Memos/Show', [
            'memo' => [
                'id' => $memo->id,
                'status' => $memo->status,
                'subject' => $memo->subject,
                'memo_date' => $memo->memo_date->toDateString(),
                'file_name' => $memo->file_name,
                'has_file' => MemoFiles::fileOf($memo) !== null,
                'publish_at' => $memo->isScheduled() ? $memo->publish_at->toIso8601String() : null,
                'published_at' => $memo->published_at?->toIso8601String(),
                'published_by_name' => $memo->publisher?->name,
                'withdrawn_reason' => $memo->withdrawn_reason,
            ],
            'events' => $memo->events()
                ->with('user:id,name')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get()
                ->map(fn ($event) => [
                    'id' => $event->id,
                    'action' => $event->action,
                    'label' => MemoEventLabels::for($event),
                    'user_name' => $event->user?->name,
                    'created_at' => $event->created_at->toIso8601String(),
                    'details' => $event->details,
                ])->all(),
            'can' => [
                'edit' => $isHr && $memo->isDraft(),
                'publish' => $isHr && $memo->isDraft(),
                'withdraw' => $isHr && $memo->isPublished(),
                'restore' => $isHr && $memo->isWithdrawn(),
                'delete' => $isHr && $memo->isDraft(),
            ],
        ]);
    }

    public function edit(Memo $memo): Response
    {
        abort_unless($memo->isDraft(), 403, 'Only a draft can be edited.');

        // The same shape the announcement edit screen sends (AnnouncementController::edit).
        return Inertia::render('Admin/Memos/Edit', [
            'post' => [
                'type' => 'memo',
                'id' => $memo->id,
                'title' => $memo->subject,
                'file_name' => $memo->file_name,
                'file_url' => MemoFiles::fileOf($memo) !== null ? route('admin.memos.file', $memo, false) : null,
                'publish_at' => PublishTime::local($memo->publish_at),
                'status' => $memo->isScheduled() ? 'scheduled' : 'draft',
                'auto_delete' => false,
                'delete_after' => null,
            ],
        ]);
    }

    public function update(UpdateMemoRequest $request, Memo $memo): RedirectResponse
    {
        $memo = $this->memos->saveDraft($request->file('file'), $request->user(), $memo, $request->validated('title'));

        return $this->sendOut($request, $memo) ?? back()->with('success', 'Draft saved.');
    }

    public function destroy(Request $request, Memo $memo): RedirectResponse
    {
        abort_unless($memo->isDraft(), 403, 'Only a draft can be deleted.');

        $this->memos->deleteDraft($memo, $request->user());

        // Not back(): from the memo's own page that would point at the memo that was just deleted.
        return redirect()->route('admin.memos.index')->with('success', 'Draft deleted.');
    }

    /** Publish a draft. A draft with no file comes back as a plain message. */
    public function publish(Request $request, Memo $memo): RedirectResponse
    {
        $this->memos->publish($memo, $request->user());

        // The draft's edit page is closed once it is published, so go to the memo's own page.
        return redirect()->route('admin.memos.show', $memo)->with('success', 'Memo published. Employees have been notified.');
    }

    public function withdraw(Request $request, Memo $memo): RedirectResponse
    {
        $reason = $request->input('reason');

        $this->memos->withdraw($memo, $request->user(), is_string($reason) ? $reason : '');

        return back()->with('success', 'Memo withdrawn. Employees can no longer see it.');
    }

    public function restore(Request $request, Memo $memo): RedirectResponse
    {
        $this->memos->restore($memo, $request->user());

        return back()->with('success', 'Memo restored. Employees can see it again.');
    }

    /** What the form asked for after saving: publish now, or set or clear the time. Null when it stays a plain draft. */
    private function sendOut(Request $request, Memo $memo): ?RedirectResponse
    {
        if ($request->boolean('publish_now')) {
            $this->memos->publish($memo, $request->user());

            return redirect()->route('admin.memos.show', $memo)->with('success', 'Memo published. Employees have been notified.');
        }

        if ($request->has('publish_at') && $this->memos->schedule($memo, PublishTime::parse($request->input('publish_at')), $request->user())->isScheduled()) {
            return redirect()->route('admin.memos.show', $memo)->with('success', 'Memo scheduled.');
        }

        return null;
    }
}
