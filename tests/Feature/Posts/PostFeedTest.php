<?php

use App\Models\Announcement;
use App\Models\Memo;
use App\Services\PostFeedService;
use Inertia\Testing\AssertableInertia as Assert;

// Memos and announcements read as one list.

function feedAnnouncement(array $attributes = []): Announcement
{
    return Announcement::create(array_merge([
        'title' => 'Notice', 'date' => '2026-12-01', 'tag' => 'General', 'created_by' => memoAdmin()->id,
    ], $attributes));
}

function feedTitles(bool $withMemos = true): array
{
    return array_column(app(PostFeedService::class)->latest(10, $withMemos), 'title');
}

test('the feed mixes both, newest first', function () {
    Memo::factory()->published()->create(['subject' => 'Old memo', 'memo_date' => '2026-12-01']);
    feedAnnouncement(['title' => 'Newer notice', 'date' => '2026-12-02']);
    $newest = Memo::factory()->published()->create(['subject' => 'Newest memo', 'memo_date' => '2026-12-03']);

    expect(feedTitles())->toBe(['Newest memo', 'Newer notice', 'Old memo'])
        ->and(app(PostFeedService::class)->latest(1, true))->toBe([['type' => 'memo', 'id' => $newest->id, 'title' => 'Newest memo', 'date' => '2026-12-03']]);
});

test('on the same day the one that went out last comes first, whichever kind it is', function () {
    $this->travelTo('2026-12-02 01:00:00');
    Memo::factory()->published()->create(['subject' => 'Morning memo', 'memo_date' => '2026-12-02']);
    $this->travelTo('2026-12-02 05:00:00');
    feedAnnouncement(['title' => 'Afternoon notice', 'date' => '2026-12-02']);

    expect(feedTitles())->toBe(['Afternoon notice', 'Morning memo']);
});

test('drafts, withdrawn, waiting and removed posts are left out', function () {
    Memo::factory()->create(['subject' => 'Draft']);
    Memo::factory()->create(['subject' => 'Scheduled memo', 'publish_at' => now()->addDay()]);
    Memo::factory()->withdrawn()->create(['subject' => 'Withdrawn']);
    Memo::factory()->published()->create(['subject' => 'Deleted memo'])->delete();
    feedAnnouncement(['title' => 'Waiting notice', 'publish_at' => now()->addDay()]);
    feedAnnouncement(['title' => 'Removed notice'])->delete();
    feedAnnouncement(['title' => 'Live notice']);

    expect(feedTitles())->toBe(['Live notice']);
});

test('without memo access only announcements show', function () {
    Memo::factory()->published()->create();
    feedAnnouncement(['title' => 'Notice for all']);

    expect(feedTitles(withMemos: false))->toBe(['Notice for all']);
});

test('both dashboards get the five newest posts', function (string $role) {
    foreach (range(1, 4) as $day) {
        Memo::factory()->published()->create(['subject' => "Memo {$day}", 'memo_date' => "2026-11-0{$day}"]);
        feedAnnouncement(['title' => "Notice {$day}", 'date' => "2026-12-0{$day}"]);
    }

    $this->actingAs(memoAdmin($role))->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->has('posts', 5)
        ->where('posts.0.title', 'Notice 4')
        ->where('posts.4.title', 'Memo 4')
        ->missing('announcements'));
})->with(['admin', 'employee']);

test('HR sees both kinds with their statuses and counts', function () {
    $hr = memoAdmin();
    $this->travelTo('2026-12-09 01:00:00');
    Memo::factory()->create(['subject' => 'Draft memo', 'memo_date' => '2026-12-01']);
    Memo::factory()->create(['subject' => 'Later memo', 'memo_date' => '2026-12-02', 'publish_at' => '2026-12-20 00:00:00']);
    Memo::factory()->published()->create(['subject' => 'Live memo', 'memo_date' => '2026-12-03']);
    Memo::factory()->withdrawn()->create(['subject' => 'Pulled memo', 'memo_date' => '2026-12-04']);
    $waiting = feedAnnouncement(['title' => 'Later notice', 'date' => '2026-12-05', 'publish_at' => '2026-12-21 00:30:00', 'created_by' => $hr->id]);
    feedAnnouncement(['title' => 'Live notice', 'date' => '2026-12-06']);
    feedAnnouncement(['title' => 'Removed notice'])->delete();

    $this->actingAs($hr)->get('/admin/memos')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Memos/Index')
        ->where('posts.total', 6)
        ->where('counts', ['draft' => 1, 'scheduled' => 2, 'published' => 2, 'withdrawn' => 1])
        ->where('posts.data', fn ($rows) => $rows->map(fn ($row) => "{$row['type']} {$row['status']} {$row['title']}")->all() === [
            'announcement published Live notice',
            'announcement scheduled Later notice',
            'memo withdrawn Pulled memo',
            'memo published Live memo',
            'memo scheduled Later memo',
            'memo draft Draft memo',
        ])
        ->where('posts.data.1', [
            'type' => 'announcement',
            'id' => $waiting->id,
            'title' => 'Later notice',
            'date' => '2026-12-05',
            'status' => 'scheduled',
            'publish_at' => '2026-12-21T00:30:00+00:00',
            'created_by_name' => $hr->name,
        ]));

    $this->actingAs($hr)->get('/admin/memos?status=scheduled&search=notice')->assertInertia(fn (Assert $page) => $page
        ->has('posts.data', 1)
        ->where('posts.data.0.title', 'Later notice')
        ->where('filters', ['status' => 'scheduled', 'search' => 'notice']));
});
