<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Models\Announcement;
use App\Models\Memo;
use App\Models\User;
use App\Notifications\AnnouncementEmailNotification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

// What employees read: one list of memos and announcements, and a page for each announcement.

beforeEach(fn () => Storage::fake('public'));

function readableAnnouncement(array $attributes = []): Announcement
{
    Storage::disk('public')->put('announcements/attachments/abc/Flu shots.pdf', 'file');

    return Announcement::create(array_merge([
        'title' => 'Flu shots', 'date' => '2026-12-02', 'tag' => 'General', 'created_by' => memoAdmin()->id,
        'attachments' => ['announcements/attachments/abc/Flu shots.pdf'],
    ], $attributes));
}

test('the list shows both kinds and filters by type, search and year', function () {
    $employee = memoAdmin('employee');
    $memo = Memo::factory()->published()->create(['subject' => 'Office hours', 'memo_date' => '2026-12-01']);
    $notice = readableAnnouncement();
    readableAnnouncement(['title' => 'Not yet', 'publish_at' => now()->addDay()]);

    $this->actingAs($employee)->get('/memos')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Memos/Index')
        ->has('posts.data', 2)
        ->where('posts.data.0.type', 'announcement')
        ->where('posts.data.0.id', $notice->id)
        ->where('posts.data.0.file_name', 'Flu shots.pdf')
        ->where('posts.data.0.file_url', Storage::url('announcements/attachments/abc/Flu shots.pdf'))
        ->where('posts.data.1.type', 'memo')
        ->where('posts.data.1.id', $memo->id)
        ->where('years', [2026]));

    $this->actingAs($employee)->get('/memos?type=memo')->assertInertia(fn (Assert $page) => $page
        ->has('posts.data', 1)->where('posts.data.0.id', $memo->id)->where('filters.type', 'memo'));
    $this->actingAs($employee)->get('/memos?type=announcement&search=flu')->assertInertia(fn (Assert $page) => $page
        ->has('posts.data', 1)->where('posts.data.0.id', $notice->id));
    $this->actingAs($employee)->get('/memos?type=nonsense')->assertInertia(fn (Assert $page) => $page
        ->has('posts.data', 2)->where('filters.type', null));
});

test('an approved employee opens an announcement', function () {
    $notice = readableAnnouncement(['body' => 'Written the old way.']);

    $this->actingAs(memoAdmin('employee'))->get("/announcements/{$notice->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Announcements/Show')
        ->where('announcement.title', 'Flu shots')
        ->where('announcement.date', '2026-12-02')
        ->where('announcement.body', 'Written the old way.')
        ->where('announcement.files', [['name' => 'Flu shots.pdf', 'url' => Storage::url('announcements/attachments/abc/Flu shots.pdf')]]));
});

test('an unapproved account is refused and a guest is sent to login', function () {
    $notice = readableAnnouncement();
    $this->get("/announcements/{$notice->id}")->assertRedirect('/login');

    $pending = User::factory()->create(['is_approved' => false]);
    $pending->assignRole('employee');

    // The sign-out middleware answers first; the controller keeps its own check as a second lock.
    $this->actingAs($pending)->get("/announcements/{$notice->id}")->assertRedirect(route('login'));
    $this->withoutMiddleware(EnsureAccountIsActive::class)->actingAs($pending)->get("/announcements/{$notice->id}")->assertForbidden();
});

test('a waiting or removed announcement is not found', function () {
    $employee = memoAdmin('employee');
    $waiting = readableAnnouncement(['publish_at' => now()->addDay()]);
    $removed = readableAnnouncement();
    $removed->delete();

    $this->actingAs($employee)->get("/announcements/{$waiting->id}")->assertNotFound();
    $this->actingAs($employee)->get("/announcements/{$removed->id}")->assertNotFound();
});

test('the email links to the announcement, and one queued without an id still has a link', function () {
    $employee = memoAdmin('employee');

    $new = (new AnnouncementEmailNotification('Flu shots', null, 'Dec 02, 2026', 7))->toMail($employee);
    $old = (new AnnouncementEmailNotification('Flu shots', null, 'Dec 02, 2026'))->toMail($employee);

    expect($new->actionUrl)->toEndWith('/announcements/7')->and($old->actionUrl)->toEndWith('/dashboard');
});
