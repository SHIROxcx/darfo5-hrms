<?php

use App\Events\AnnouncementDeleted;
use App\Events\AnnouncementPosted;
use App\Events\AnnouncementUpdated;
use App\Models\Announcement;
use App\Notifications\AnnouncementEmailNotification;
use App\Services\PostFeedService;
use App\Support\PublishTime;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

// An announcement with a `publish_at` is waiting: nobody but HR knows about it until that time.

beforeEach(function () {
    Notification::fake();
    Event::fake([AnnouncementPosted::class, AnnouncementUpdated::class, AnnouncementDeleted::class]);
    Storage::fake('public');
    Storage::fake('local');
    // 10 December 2026, 09:00 in Manila.
    $this->travelTo('2026-12-10 01:00:00');
});

function noticeFile(): UploadedFile
{
    return UploadedFile::fake()->create('Office closure notice.pdf', 100, 'application/pdf');
}

/** Posted by HR to go out at 15:00 Manila the same day. */
function waitingAnnouncement($admin): Announcement
{
    test()->actingAs($admin)->post('/announcements', ['file' => noticeFile(), 'publish_at' => '2026-12-10T15:00'])->assertSessionHasNoErrors();

    return Announcement::latest('id')->firstOrFail();
}

test('a waiting announcement is not listed and tells nobody', function () {
    memoAdmin('employee');
    $announcement = waitingAnnouncement(memoAdmin());

    expect($announcement->isScheduled())->toBeTrue()
        ->and(PublishTime::local($announcement->publish_at))->toBe('2026-12-10T15:00')
        ->and(app(PostFeedService::class)->latest(5, true))->toBe([]);
    Notification::assertNothingSent();
    Event::assertNotDispatched(AnnouncementPosted::class);
});

test('editing a waiting announcement sends nothing to employees', function () {
    memoAdmin('employee');
    $admin = memoAdmin();
    $announcement = waitingAnnouncement($admin);

    $this->actingAs($admin)->put("/announcements/{$announcement->id}", ['title' => 'Better title', 'publish_at' => '2026-12-11T08:00'])
        ->assertSessionHasNoErrors();

    expect($announcement->fresh()->title)->toBe('Better title')
        ->and(PublishTime::local($announcement->fresh()->publish_at))->toBe('2026-12-11T08:00');
    Notification::assertNothingSent();
    Event::assertNotDispatched(AnnouncementUpdated::class);
});

test('the minute job publishes a due announcement once', function () {
    $employee = memoAdmin('employee');
    $announcement = waitingAnnouncement(memoAdmin());

    $this->artisan('posts:publish-due')->assertSuccessful();
    expect($announcement->fresh()->isScheduled())->toBeTrue();

    // 11 December, 00:30 in Manila: dated the Manila day it went out.
    $this->travelTo('2026-12-10 16:30:00');
    $this->artisan('posts:publish-due')->assertSuccessful();
    $this->artisan('posts:publish-due')->assertSuccessful();

    $announcement->refresh();
    expect($announcement->publish_at)->toBeNull()->and(substr((string) $announcement->date, 0, 10))->toBe('2026-12-11');
    Notification::assertSentToTimes($employee, AnnouncementEmailNotification::class, 1);
    Event::assertDispatchedTimes(AnnouncementPosted::class, 1);
});

test('clearing the time on a waiting announcement publishes it now', function () {
    $employee = memoAdmin('employee');
    $admin = memoAdmin();
    $announcement = waitingAnnouncement($admin);

    $this->actingAs($admin)->put("/announcements/{$announcement->id}", ['publish_at' => ''])->assertSessionHasNoErrors();

    expect($announcement->fresh()->isScheduled())->toBeFalse();
    Notification::assertSentTo($employee, AnnouncementEmailNotification::class);
});

test('a time for an announcement that has already gone out is refused and nothing changes', function () {
    $admin = memoAdmin();
    $this->actingAs($admin)->post('/announcements', ['file' => noticeFile()]);
    $announcement = Announcement::firstOrFail();

    $this->actingAs($admin)->put("/announcements/{$announcement->id}", ['title' => 'Changed', 'publish_at' => '2026-12-12T08:00'])
        ->assertSessionHasErrors(['form' => 'This announcement has already gone out, so your changes were not saved.']);

    expect($announcement->fresh()->publish_at)->toBeNull()->and($announcement->fresh()->title)->toBe('Office closure notice');
});

/** The minute job publishes the announcement just after a request has loaded it. */
function publishAfterLoading(Announcement $announcement): void
{
    Announcement::retrieved(fn () => DB::table('announcements')->where('id', $announcement->id)->update(['publish_at' => null]));
}

test('moving the time just as the job publishes does not hide it again', function () {
    $admin = memoAdmin();
    $announcement = waitingAnnouncement($admin);
    publishAfterLoading($announcement);

    $this->actingAs($admin)->put("/announcements/{$announcement->id}", ['publish_at' => '2026-12-11T08:00'])->assertSessionHasErrors('form');

    expect(DB::table('announcements')->where('id', $announcement->id)->value('publish_at'))->toBeNull();
});

test('removing one just as the job publishes it still takes it off open screens', function () {
    $admin = memoAdmin();
    $announcement = waitingAnnouncement($admin);
    publishAfterLoading($announcement);

    $this->actingAs($admin)->delete("/announcements/{$announcement->id}")->assertRedirect(route('admin.memos.index'));

    Event::assertDispatched(AnnouncementDeleted::class);
});

test('a time more than a year ahead is refused', function () {
    $this->actingAs(memoAdmin())->post('/announcements', ['file' => noticeFile(), 'publish_at' => '2096-12-10T15:00'])
        ->assertSessionHasErrors(['publish_at' => 'Choose a time within the next year.']);

    expect(Announcement::count())->toBe(0);
});

test('a past time is refused and nothing is posted', function () {
    $this->actingAs(memoAdmin())->post('/announcements', ['file' => noticeFile(), 'publish_at' => '2026-12-10T08:00'])
        ->assertSessionHasErrors(['publish_at' => 'Choose a time that is still ahead.']);

    expect(Announcement::count())->toBe(0);
});

test('auto-delete before the publish day is refused', function () {
    $this->actingAs(memoAdmin())->post('/announcements', [
        'file' => noticeFile(), 'publish_at' => '2026-12-20T08:00', 'auto_delete' => '1', 'delete_after' => '2026-12-20',
    ])->assertSessionHasErrors(['delete_after' => 'The auto-delete date must be after the publish date.']);

    expect(Announcement::count())->toBe(0);
});

test('dates are judged in Manila time', function () {
    $admin = memoAdmin();
    // 10 December 01:00 in Manila, still the 9th in UTC.
    $this->travelTo('2026-12-09 17:00:00');

    $this->actingAs($admin)->post('/announcements', ['file' => noticeFile(), 'auto_delete' => '1', 'delete_after' => '2026-12-10'])
        ->assertSessionHasErrors('delete_after');

    $due = Announcement::create([
        'title' => 'Ends today', 'date' => '2026-12-01', 'tag' => 'General', 'created_by' => $admin->id,
        'auto_delete' => true, 'delete_after' => '2026-12-10',
    ]);
    $this->artisan('announcements:delete-expired')->assertSuccessful();

    expect($due->fresh()->trashed())->toBeTrue();
});

test('an employee cannot schedule an announcement', function () {
    $this->actingAs(memoAdmin('employee'))->post('/announcements', ['file' => noticeFile(), 'publish_at' => '2026-12-10T15:00'])
        ->assertForbidden();

    expect(Announcement::count())->toBe(0);
});

test('announcement events use the private memos channel', function () {
    foreach ([new AnnouncementPosted([]), new AnnouncementUpdated([]), new AnnouncementDeleted(1)] as $event) {
        expect($event->broadcastOn()[0]->name)->toBe('private-memos');
    }
});
