<?php

use App\Http\Controllers\AnnouncementController;
use App\Models\Announcement;
use App\Models\Memo;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

// The one screen for a new post and for changing one.

beforeEach(fn () => Storage::fake('public'));

function formAnnouncement(array $attributes = []): Announcement
{
    Storage::disk('public')->put('announcements/attachments/abc/Flu shots.pdf', 'file');

    return Announcement::create(array_merge([
        'title' => 'Flu shots', 'date' => '2026-12-02', 'tag' => 'General', 'created_by' => memoAdmin()->id,
        'attachments' => ['announcements/attachments/abc/Flu shots.pdf'],
    ], $attributes));
}

test('HR opens the new post screen for each type', function () {
    $hr = memoAdmin();

    foreach (['' => 'memo', '?type=announcement' => 'announcement', '?type=nonsense' => 'memo', '?type[]=announcement' => 'memo'] as $query => $type) {
        $this->actingAs($hr)->get("/admin/memos/create{$query}")->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Memos/Create')->where('type', $type));
    }
});

test('HR edits an announcement and sees its Manila publish time', function () {
    $hr = memoAdmin();
    $waiting = formAnnouncement(['publish_at' => '2026-12-21 00:30:00', 'auto_delete' => true, 'delete_after' => '2026-12-31']);
    $live = formAnnouncement();
    $url = Storage::url('announcements/attachments/abc/Flu shots.pdf');

    $this->actingAs($hr)->get("/admin/announcements/{$waiting->id}/edit")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Memos/Edit')
        ->where('post', [
            'type' => 'announcement', 'id' => $waiting->id, 'title' => 'Flu shots', 'file_name' => 'Flu shots.pdf', 'file_url' => $url,
            'publish_at' => '2026-12-21T08:30', 'status' => 'scheduled', 'auto_delete' => true, 'delete_after' => '2026-12-31',
        ]));

    $this->actingAs($hr)->get("/admin/announcements/{$live->id}/edit")->assertInertia(fn (Assert $page) => $page
        ->where('post.status', 'published')
        ->where('post.publish_at', null)
        ->where('post.auto_delete', false)
        ->where('post.delete_after', null));
});

test('a scheduled memo opens with its Manila publish time', function () {
    $memo = Memo::factory()->create(['subject' => 'Later', 'publish_at' => '2026-12-21 00:30:00']);

    $this->actingAs(memoAdmin())->get("/admin/memos/{$memo->id}/edit")->assertInertia(fn (Assert $page) => $page
        ->where('post.type', 'memo')
        ->where('post.status', 'scheduled')
        ->where('post.publish_at', '2026-12-21T08:30'));
});

test('an employee cannot open the edit screen', function () {
    $notice = formAnnouncement();
    $this->get("/admin/announcements/{$notice->id}/edit")->assertRedirect('/login');
    $this->actingAs(memoAdmin('employee'))->get("/admin/announcements/{$notice->id}/edit")->assertForbidden();
});

test('deleting an announcement returns to the list', function () {
    $notice = formAnnouncement();

    $this->actingAs(memoAdmin())->from("/admin/announcements/{$notice->id}/edit")->delete("/announcements/{$notice->id}")
        ->assertRedirect(route('admin.memos.index'));

    expect(Announcement::find($notice->id))->toBeNull();
});

test('the browser file limits for announcements match the server', function () {
    $file = file_get_contents(base_path('resources/js/lib/memo-limits.ts'));

    expect($file)->toContain('ANNOUNCEMENT_FILE_MAX_MB = '.intdiv(AnnouncementController::MAX_FILE_KB, 1024).';')
        ->toContain("ANNOUNCEMENT_FILE_EXTENSIONS = ['".implode("', '", explode(',', AnnouncementController::FILE_TYPES))."'];");
});
